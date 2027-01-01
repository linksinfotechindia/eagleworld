<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "db/mysql.php";
include "adminprotect.php";

if (!isset($conn)) {
    die("Database connection not available.");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2);
}

function qtyFormat($value) {
    return number_format((float)$value, 0);
}

function normalizeKey($value) {
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

function yn($value) {
    return strtoupper(trim((string)$value)) === 'Y';
}

function dateOnly($value) {
    $value = trim((string)$value);
    if ($value === '') return '';
    return substr($value, 0, 10);
}

/**
 * Pick the newest ACTIVE rate which is actually valid on this AWB date.
 * $rateRows must already be ordered newest effective_from/id first.
 */
function pickEffectiveRate(array $rateRows, $awbDate) {
    $awbDate = dateOnly($awbDate);
    if ($awbDate === '') return null;

    foreach ($rateRows as $rate) {
        $from = dateOnly($rate['effective_from'] ?? '');
        $to   = dateOnly($rate['effective_to'] ?? '');

        if ($from !== '' && $awbDate < $from) continue;
        if ($to !== '' && $awbDate > $to) continue;
        return $rate;
    }
    return null;
}

/*
|--------------------------------------------------------------------------
| IMPORTANT BILLING ASSUMPTIONS
|--------------------------------------------------------------------------
| 1. Month filter uses tbl_movement_details.awb_date.
| 2. E/L is applied when EITHER From state OR To state has el_status = Y. If both are E/L, charge is still applied only once.
| 3. ODA is applied if pickup branch OR destination branch has oda_type = Y.
| 4. Rate matching is customer + movement category + billing asset category.
| 5. Freight per unit = unit_rate. Total Amount is calculated for one quantity; Net Amount = Total Amount × quantity.
| 6. Fuel = max(freight * fuel_percentage / 100, fuel_minimum).
| 7. FOV/Risk = max(asset_value * fov_percentage / 100, fov_minimum).
| 8. FOV/Risk charge is included in gross and net billing amount.
|--------------------------------------------------------------------------
*/

$customers = [];
$q = $conn->query("SELECT id, customer_name FROM customer_master ORDER BY customer_name ASC");
if ($q) {
    while ($r = $q->fetch_assoc()) {
        $customers[] = $r;
    }
}

$selectedCustomerId = intval($_GET['customer_id'] ?? 0);
$selectedFromDate = trim($_GET['from_date'] ?? date('Y-m-01'));
$selectedToDate = trim($_GET['to_date'] ?? date('Y-m-t'));
$selectedInitiatedBy = isset($_GET['initiated_by']) ? (array)$_GET['initiated_by'] : [];
$selectedInitiatedBy = array_values(array_unique(array_filter(array_map('trim', $selectedInitiatedBy), function($v){ return $v !== ''; })));
$selectedCustomerName = '';
$initiatedByOptions = [];

foreach ($customers as $c) {
    if ((int)$c['id'] === $selectedCustomerId) {
        $selectedCustomerName = $c['customer_name'];
        break;
    }
}

if ($selectedCustomerId > 0) {
    $stmtInitiated = $conn->prepare("
        SELECT DISTINCT TRIM(inititated_by) AS inititated_by
        FROM tbl_movement_details
        WHERE customer_id = ?
          AND inititated_by IS NOT NULL
          AND TRIM(inititated_by) <> ''
        ORDER BY TRIM(inititated_by) ASC
    ");
    if ($stmtInitiated) {
        $stmtInitiated->bind_param('i', $selectedCustomerId);
        $stmtInitiated->execute();
        $initiatedResult = $stmtInitiated->get_result();
        while ($r = $initiatedResult->fetch_assoc()) {
            $initiatedByOptions[] = $r['inititated_by'];
        }
        $stmtInitiated->close();
    }
}

$rows = [];
$summary = [
    'count' => 0,
    'qty' => 0,
    'freight' => 0,
    'fuel' => 0,
    'el' => 0,
    'oda' => 0,
    'asset_value' => 0,
    'fov' => 0,
    'discount' => 0,
    'total' => 0,
    'net' => 0
];

$error = '';

if ($selectedCustomerId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedFromDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedToDate)) {
    $dateStart = $selectedFromDate;
    $dateEndExclusive = date('Y-m-d', strtotime($selectedToDate . ' +1 day'));

    if ($selectedFromDate > $selectedToDate) {
        $error = 'From Date cannot be greater than To Date.';
    }

    /*
     * Load billing movement categories.
     * We keep both movement_type and specification available for display/matching.
     */
    $movementMap = [];
    $res = $conn->query("
        SELECT id, movement_type, specification
        FROM billing_movement_types
        ORDER BY id
    ");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $movementMap[(int)$r['id']] = $r;
        }
    }

    /*
     * Load billing asset categories using the new client-wise logic.
     * Each asset type is mapped through billing_asset_category_items and only
     * categories belonging to the selected customer are considered.
     */
    $assetMap = [];
    $assetTypeToCategoryId = [];
    $mainBillToCategoryId = [];
    $stmtAsset = $conn->prepare("
        SELECT c.id, c.category_name, i.asset_type_id, TRIM(atm.main_bill_category) AS main_bill_category
        FROM billing_asset_categories c
        INNER JOIN billing_asset_category_items i ON i.category_id = c.id
        INNER JOIN asset_type_master atm ON atm.id = i.asset_type_id
        WHERE c.customer_id = ?
          AND c.isactive = 1
        ORDER BY c.category_name ASC, i.asset_type_id ASC
    ");
    if (!$stmtAsset) {
        $error = "Unable to prepare billing asset category query: " . $conn->error;
    } else {
        $stmtAsset->bind_param('i', $selectedCustomerId);
        $stmtAsset->execute();
        $assetResult = $stmtAsset->get_result();
        while ($r = $assetResult->fetch_assoc()) {
            $categoryId = (int)$r['id'];
            $assetTypeId = (int)$r['asset_type_id'];
            $assetMap[$categoryId] = [
                'id' => $categoryId,
                'category_name' => $r['category_name']
            ];
            $assetTypeToCategoryId[$assetTypeId] = $categoryId;

            // Important fallback: Billing Asset Master groups assets by main_bill_category.
            // This also handles an asset type created later under an already configured main bill category.
            $mainBillKey = normalizeKey($r['main_bill_category'] ?? '');
            if ($mainBillKey !== '') {
                $mainBillToCategoryId[$mainBillKey] = $categoryId;
            }
        }
        $stmtAsset->close();
    }

    /*
     * Load ALL active rate rows for the selected customer.
     * Do NOT keep only MAX(id): an older row can be the correct row for an older AWB date.
     * Rows are ordered so pickEffectiveRate() returns the most recent valid contract first.
     */
    $ratesByKey = [];
    $stmt = $conn->prepare("
        SELECT br.*
        FROM billing_rate_master br
        WHERE br.customer_id = ?
          AND br.is_active = 1
        ORDER BY
            br.movement_category_id ASC,
            br.billing_asset_category_id ASC,
            CASE WHEN br.effective_from IS NULL THEN 0 ELSE 1 END DESC,
            br.effective_from DESC,
            br.id DESC
    ");
    if (!$stmt) {
        $error = "Unable to prepare rate query: " . $conn->error;
    } else {
        $stmt->bind_param('i', $selectedCustomerId);
        $stmt->execute();
        $rateResult = $stmt->get_result();
        while ($r = $rateResult->fetch_assoc()) {
            $key = (int)$r['movement_category_id'] . '_' . (int)$r['billing_asset_category_id'];
            if (!isset($ratesByKey[$key])) {
                $ratesByKey[$key] = [];
            }
            $ratesByKey[$key][] = $r;
        }
        $stmt->close();
    }

    /*
     * Build a normalized movement-name map.
     * Primary match uses tbl_movement_details.movement_category.
     * Fallback uses tbl_movement_details.movement_type.
     */
    $movementNameToId = [];
    foreach ($movementMap as $id => $m) {
        $movementTypeKey = normalizeKey($m['movement_type']);
        $specKey = normalizeKey($m['specification'] ?? '');

        // Keep direct movement-type mapping only when it is not already mapped.
        // This avoids later rows with the same movement type overwriting earlier ones.
        if ($movementTypeKey !== '' && !isset($movementNameToId[$movementTypeKey])) {
            $movementNameToId[$movementTypeKey] = $id;
        }

        if ($specKey !== '') {
            $movementNameToId[normalizeKey($m['movement_type'] . ' ' . $m['specification'])] = $id;
            $movementNameToId[normalizeKey($m['movement_type'] . ' - ' . $m['specification'])] = $id;
            $movementNameToId[$specKey] = $id;
        }
    }

    if ($error === '') {
        /*
         * We use LEFT JOINs for branch/state data so a missing master record does
         * not remove the movement from the annexure.
         *
         * Branch matching:
         *   branch_master.customer_id + branch_code
         *
         * State matching:
         *   destination branch state first, then movement destination state.
         */
        $sql = "
            SELECT
                md.id,
                md.awb_no,
                md.awb_date,
                md.customer_id,
                md.customer_name,
                md.inititated_by,
                md.movement_category,
                md.movement_type,
                md.assets_type,
                md.asset_qty,
                md.asset_value,
                md.pickup_from_branch_code,
                md.pickup_from_branch_name,
                md.from_branch_city,
                md.from_branch_state,
                md.to_branch_code,
                md.to_branch_name,
                md.to_branch_city,
                md.to_branch_state,

                COALESCE(fs.statename, md.from_branch_state) AS from_state_name,
                COALESCE(ts.statename, md.to_branch_state) AS to_state_name,
                COALESCE(atm.asset_name, md.assets_type) AS asset_name,
                TRIM(atm.main_bill_category) AS asset_main_bill_category,

                fb.oda_type AS from_oda_type,
                tb.oda_type AS to_oda_type,

                COALESCE(fs.el_status, 'N') AS from_el_status,
                COALESCE(ts.el_status, 'N') AS to_el_status

            FROM tbl_movement_details md

            LEFT JOIN branch_master fb
                ON fb.customer_id = md.customer_id
               AND fb.branch_code = md.pickup_from_branch_code

            LEFT JOIN branch_master tb
                ON tb.customer_id = md.customer_id
               AND tb.branch_code = md.to_branch_code

            LEFT JOIN state_master fs
                ON (
                       CAST(fs.id AS CHAR) = TRIM(CAST(NULLIF(fb.state_id, '') AS CHAR))
                    OR CAST(fs.id AS CHAR) = TRIM(CAST(NULLIF(md.from_branch_state, '') AS CHAR))
                    OR LOWER(TRIM(fs.statename)) = LOWER(TRIM(COALESCE(md.from_branch_state, '')))
                )

            LEFT JOIN state_master ts
                ON (
                       CAST(ts.id AS CHAR) = TRIM(CAST(NULLIF(tb.state_id, '') AS CHAR))
                    OR CAST(ts.id AS CHAR) = TRIM(CAST(NULLIF(md.to_branch_state, '') AS CHAR))
                    OR LOWER(TRIM(ts.statename)) = LOWER(TRIM(COALESCE(md.to_branch_state, '')))
                )

            LEFT JOIN asset_type_master atm
                ON CAST(atm.id AS CHAR) = CAST(md.assets_type AS CHAR)

            WHERE md.customer_id = ?
              AND md.awb_date >= ?
              AND md.awb_date < ?
        ";

        if (!empty($selectedInitiatedBy)) {
            $placeholders = implode(',', array_fill(0, count($selectedInitiatedBy), '?'));
            $sql .= " AND TRIM(md.inititated_by) IN ($placeholders) ";
        }

        $sql .= " ORDER BY md.awb_date ASC, md.awb_no ASC ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $error = "Unable to prepare movement query: " . $conn->error;
        } else {
            if (!empty($selectedInitiatedBy)) {
                $types = 'iss' . str_repeat('s', count($selectedInitiatedBy));
                $params = array_merge([$selectedCustomerId, $dateStart, $dateEndExclusive], $selectedInitiatedBy);
                $bind = [$types];
                foreach ($params as $k => $v) {
                    $bind[] = &$params[$k];
                }
                call_user_func_array([$stmt, 'bind_param'], $bind);
            } else {
                $stmt->bind_param('iss', $selectedCustomerId, $dateStart, $dateEndExclusive);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            while ($md = $result->fetch_assoc()) {
                $movementText = trim((string)($md['movement_category'] ?? ''));
                $movementTypeText = trim((string)($md['movement_type'] ?? ''));
                $assetText = trim((string)($md['asset_name'] ?? $md['assets_type'] ?? ''));

                $movementId = 0;
                $movementNorm = normalizeKey($movementText);
                $movementTypeNorm = normalizeKey($movementTypeText);
                $combinedNorm = normalizeKey($movementText . ' ' . $movementTypeText);

                // If movement_category stores the billing movement type ID, use it directly.
                if (ctype_digit($movementText) && isset($movementMap[(int)$movementText])) {
                    $movementId = (int)$movementText;
                }

                // Prefer rows where both movement type and specification match.
                if ($movementId === 0) {
                    foreach ($movementMap as $mid => $m) {
                        $configuredType = normalizeKey($m['movement_type'] ?? '');
                        $configuredSpec = normalizeKey($m['specification'] ?? '');
                        $typeMatched = $configuredType !== '' && (
                            strpos($movementNorm, $configuredType) !== false ||
                            strpos($movementTypeNorm, $configuredType) !== false ||
                            strpos($combinedNorm, $configuredType) !== false
                        );
                        $specMatched = $configuredSpec === '' ||
                            strpos($movementNorm, $configuredSpec) !== false ||
                            strpos($movementTypeNorm, $configuredSpec) !== false ||
                            strpos($combinedNorm, $configuredSpec) !== false;

                        if ($typeMatched && $specMatched) {
                            $movementId = $mid;
                            break;
                        }
                    }
                }

                if ($movementId === 0) {
                    $movementCandidates = [
                        $movementNorm,
                        $movementTypeNorm,
                        $combinedNorm,
                        normalizeKey($movementTypeText . ' ' . $movementText)
                    ];
                    foreach ($movementCandidates as $candidate) {
                        if ($candidate !== '' && isset($movementNameToId[$candidate])) {
                            $movementId = $movementNameToId[$candidate];
                            break;
                        }
                    }
                }

                // Last fallback: match only the configured movement type.
                if ($movementId === 0) {
                    foreach ($movementMap as $mid => $m) {
                        $configured = normalizeKey($m['movement_type'] ?? '');
                        if ($configured !== '' && (
                            strpos($movementNorm, $configured) !== false ||
                            strpos($movementTypeNorm, $configured) !== false ||
                            strpos($combinedNorm, $configured) !== false
                        )) {
                            $movementId = $mid;
                            break;
                        }
                    }
                }

                // Customer-wise billing asset category resolution.
                // 1) Exact asset_type_id mapping.
                // 2) Fallback by main_bill_category, matching Billing Asset Master's grouping logic.
                $movementAssetTypeId = (int)($md['assets_type'] ?? 0);
                $assetId = $assetTypeToCategoryId[$movementAssetTypeId] ?? 0;

                if ($assetId <= 0) {
                    $movementMainBillKey = normalizeKey($md['asset_main_bill_category'] ?? '');
                    if ($movementMainBillKey !== '' && isset($mainBillToCategoryId[$movementMainBillKey])) {
                        $assetId = (int)$mainBillToCategoryId[$movementMainBillKey];
                    }
                }

                $billingAssetCategoryName = ($assetId > 0 && isset($assetMap[$assetId]))
                    ? $assetMap[$assetId]['category_name']
                    : '';

                $rateKey = $movementId . '_' . $assetId;
                $awbDateOnly = dateOnly($md['awb_date'] ?? '');
                $rateCandidates = $ratesByKey[$rateKey] ?? [];
                $rate = pickEffectiveRate($rateCandidates, $awbDateOnly);

                $qty = max(1, (float)($md['asset_qty'] ?? 1));
                $assetValue = max(0, (float)($md['asset_value'] ?? 0));

                $unitRate = $rate ? (float)$rate['unit_rate'] : 0;
                $fuelPct = $rate ? (float)$rate['fuel_percentage'] : 0;
                $fuelMin = $rate ? (float)$rate['fuel_minimum'] : 0;
                $elRate = $rate ? (float)$rate['el_charge'] : 0;
                $odaRate = $rate ? (float)$rate['oda_charge'] : 0;
                $discountPct = $rate ? (float)$rate['discount_percentage'] : 0;
                $fovPct = $rate ? (float)$rate['fov_percentage'] : 0;
                $fovMin = $rate ? (float)$rate['fov_minimum'] : 0;

                // The selected row is already effective for the date because pickEffectiveRate()
                // checks effective_from/effective_to using date-only values.
                $rateEffective = $rate ? true : false;

                $rateMissingReason = '';
                if (!$rate) {
                    if ($movementId <= 0) {
                        $rateMissingReason = 'Movement category not mapped';
                    } elseif ($assetId <= 0) {
                        $rateMissingReason = 'Billing asset category not mapped';
                    } elseif (!empty($rateCandidates)) {
                        $rateMissingReason = 'Rate exists, but not for AWB date ' . $awbDateOnly;
                    } else {
                        $rateMissingReason = 'Rate not configured for movement/category combination';
                    }
                }

                // Calculate the configured charges for one quantity first.
                $freight = $unitRate;
                $fuel = $rate ? max(($freight * $fuelPct / 100), $fuelMin) : 0;

                // E/L applies when either From state OR To state is marked as E/L.
                // If both states are E/L, the configured E/L charge is still applied only once.
                $elApplicable = yn($md['from_el_status'] ?? 'N') || yn($md['to_el_status'] ?? 'N');
                $odaApplicable = yn($md['from_oda_type'] ?? 'N') || yn($md['to_oda_type'] ?? 'N');

                $elCharge = $elApplicable ? $elRate : 0;
                $odaCharge = $odaApplicable ? $odaRate : 0;

                // Apply the configured FOV minimum even when the AWB asset value is zero or missing.
                $fovCharge = $rate
                    ? max(($assetValue * $fovPct / 100), $fovMin)
                    : 0;

                $gross = $freight + $fuel + $elCharge + $odaCharge + $fovCharge;
                $discount = $gross * ($discountPct / 100);
                $totalAmount = $gross - $discount;
                $netAmount = $totalAmount * $qty;

                $rows[] = [
                    'movement' => $md,
                    'movement_id' => $movementId,
                    'asset_id' => $assetId,
                    'billing_asset_category_name' => $billingAssetCategoryName,
                    'rate_found' => $rate ? true : false,
                    'rate_effective' => $rateEffective,
                    'rate_missing_reason' => $rateMissingReason,
                    'unit_rate' => $unitRate,
                    'qty' => $qty,
                    'freight' => $freight,
                    'fuel_pct' => $fuelPct,
                    'fuel_min' => $fuelMin,
                    'fuel' => $fuel,
                    'el_applicable' => $elApplicable,
                    'el_charge' => $elCharge,
                    'oda_applicable' => $odaApplicable,
                    'oda_charge' => $odaCharge,
                    'asset_value' => $assetValue,
                    'fov_pct' => $fovPct,
                    'fov_min' => $fovMin,
                    'fov_charge' => $fovCharge,
                    'discount_pct' => $discountPct,
                    'discount' => $discount,
                    'total' => $totalAmount,
                    'net' => $netAmount
                ];

                $summary['count']++;
                $summary['qty'] += $qty;
                $summary['freight'] += $freight;
                $summary['fuel'] += $fuel;
                $summary['el'] += $elCharge;
                $summary['oda'] += $odaCharge;
                $summary['asset_value'] += $assetValue;
                $summary['fov'] += $fovCharge;
                $summary['discount'] += $discount;
                $summary['total'] += $totalAmount;
                $summary['net'] += $netAmount;
            }

            $stmt->close();
        }
    }
}

/*
 * Excel download - exports the generated annexure as an Excel-readable .xls file.
 */
if (isset($_GET['export']) && $_GET['export'] === 'excel' && $selectedCustomerId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedFromDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedToDate)) {
    $safeCustomer = preg_replace('/[^A-Za-z0-9_-]+/', '_', $selectedCustomerName ?: 'Customer');
    $filename = 'Billing_Annexure_' . $safeCustomer . '_' . $selectedFromDate . '_to_' . $selectedToDate . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr><th colspan='28'>Billing Annexure - " . e($selectedCustomerName) . " - " . e(date('d-m-Y', strtotime($selectedFromDate))) . " to " . e(date('d-m-Y', strtotime($selectedToDate))) . (!empty($selectedInitiatedBy) ? " - Initiated By: " . e(implode(', ', $selectedInitiatedBy)) : '') . "</th></tr>";
    echo "<tr>
        <th>#</th><th>AWB Date</th><th>AWB No</th><th>Initiated By</th><th>From Branch</th><th>From State</th>
        <th>To Branch</th><th>To State</th><th>Movement Category</th><th>Asset</th><th>Billing Asset Category</th><th>Qty</th>
        <th>Asset Value</th><th>Unit Rate</th><th>Freight</th><th>Fuel %</th><th>Fuel Charge</th>
        <th>E/L?</th><th>E/L Charge</th><th>ODA?</th><th>ODA Charge</th><th>FOV / Risk %</th>
        <th>FOV / Risk Charge</th><th>Discount %</th><th>Discount</th><th>Total Amount</th><th>Net Amount</th><th>Rate Status</th>
    </tr>";

    foreach ($rows as $i => $r) {
        $m = $r['movement'];
        echo '<tr>';
        echo '<td>' . ($i + 1) . '</td>';
        echo '<td>' . e(date('d-m-Y', strtotime($m['awb_date']))) . '</td>';
        echo '<td>' . e($m['awb_no']) . '</td>';
        echo '<td>' . e($m['inititated_by'] ?? '') . '</td>';
        echo '<td>' . e(($m['pickup_from_branch_code'] ?? '') . ' - ' . ($m['pickup_from_branch_name'] ?? '')) . '</td>';
        echo '<td>' . e($m['from_state_name'] ?? $m['from_branch_state'] ?? '') . '</td>';
        echo '<td>' . e(($m['to_branch_code'] ?? '') . ' - ' . ($m['to_branch_name'] ?? '')) . '</td>';
        echo '<td>' . e($m['to_state_name'] ?? $m['to_branch_state'] ?? '') . '</td>';
        echo '<td>' . e($m['movement_category'] ?? '') . '</td>';
        echo '<td>' . e($m['asset_name'] ?? $m['assets_type'] ?? '') . '</td>';
        echo '<td>' . e($r['billing_asset_category_name'] ?: 'Not Mapped') . '</td>';
        echo '<td>' . qtyFormat($r['qty']) . '</td>';
        echo '<td>' . money($r['asset_value']) . '</td>';
        echo '<td>' . money($r['unit_rate']) . '</td>';
        echo '<td>' . money($r['freight']) . '</td>';
        echo '<td>' . money($r['fuel_pct']) . '</td>';
        echo '<td>' . money($r['fuel']) . '</td>';
        echo '<td>' . ($r['el_applicable'] ? 'YES' : 'NO') . '</td>';
        echo '<td>' . money($r['el_charge']) . '</td>';
        echo '<td>' . ($r['oda_applicable'] ? 'YES' : 'NO') . '</td>';
        echo '<td>' . money($r['oda_charge']) . '</td>';
        echo '<td>' . money($r['fov_pct']) . '</td>';
        echo '<td>' . money($r['fov_charge']) . '</td>';
        echo '<td>' . money($r['discount_pct']) . '</td>';
        echo '<td>' . money($r['discount']) . '</td>';
        echo '<td>' . money($r['total']) . '</td>';
        echo '<td>' . money($r['net']) . '</td>';
        echo '<td>' . ($r['rate_found'] ? 'Rate Found' : 'Rate Missing - ' . e($r['rate_missing_reason'] ?? '')) . '</td>';
        echo '</tr>';
    }

    echo '<tr>';
    echo '<th colspan="11">TOTAL</th>';
    echo '<th>' . qtyFormat($summary['qty']) . '</th>';
    echo '<th>' . money($summary['asset_value']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['freight']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['fuel']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['el']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['oda']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['fov']) . '</th>';
    echo '<th></th>';
    echo '<th>' . money($summary['discount']) . '</th>';
    echo '<th>' . money($summary['total']) . '</th>';
    echo '<th>' . money($summary['net']) . '</th>';
    echo '<th></th>';
    echo '</tr>';
    echo '</table>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Billing Annexure</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--navy:#0f2742;--soft:#f4f7fb;--line:#dce3ec;--green:#198754;--red:#b42318}
body{background:var(--soft);font-size:13px;color:#24364b}
.page-shell{max-width:1900px;margin:0 auto;padding:22px}
.hero{background:linear-gradient(135deg,#0f2742,#183b60);color:#fff;border-radius:18px;padding:22px 26px;box-shadow:0 12px 35px rgba(15,39,66,.18)}
.hero h3{font-weight:800;margin:0}
.card{border:0;border-radius:16px;box-shadow:0 5px 22px rgba(15,39,66,.07)}
.card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:16px 20px;font-weight:800;color:var(--navy)}
.form-label{font-weight:700;font-size:12px}
.form-control,.form-select{min-height:41px;font-size:13px}
.annexure-wrap{overflow:auto}
.annexure-table{min-width:1900px;margin:0}
.annexure-table th{background:var(--navy);color:#fff;font-size:11px;white-space:nowrap;vertical-align:middle}
.annexure-table td{font-size:11px;vertical-align:middle;white-space:nowrap}
.money{text-align:right;font-variant-numeric:tabular-nums}
.flag-yes{color:var(--green);font-weight:800}
.flag-no{color:#6c757d}
.rate-missing{background:#fff2f0!important}
.summary-card{border-left:4px solid var(--navy)}
.summary-value{font-size:19px;font-weight:800;color:var(--navy)}
.print-title{display:none}
@media print{
    @page{size:A4 landscape;margin:8mm}
    body{background:#fff;font-size:9px}
    .no-print,.hero,.filter-card{display:none!important}
    .page-shell{max-width:none;padding:0}
    .card{box-shadow:none;border:0}
    .print-title{display:block;text-align:center;margin-bottom:12px}
    .annexure-wrap{overflow:visible}
    .annexure-table{min-width:0;width:100%;font-size:7px}
    .annexure-table th,.annexure-table td{font-size:7px;padding:3px;white-space:normal}
    .summary-row{page-break-inside:avoid}
}
</style>
</head>
<body>
<div class="page-shell">

    <div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h3><i class="bi bi-receipt-cutoff me-2"></i>Customer Billing Annexure</h3>
            <div class="opacity-75 mt-1">Generate date-wise annexure from AWB movements and customer rate contract.</div>
        </div>
        <?php if ($selectedCustomerId > 0 && !empty($rows)): ?>
        <?php $excelQuery = http_build_query(['customer_id'=>$selectedCustomerId,'from_date'=>$selectedFromDate,'to_date'=>$selectedToDate,'initiated_by'=>$selectedInitiatedBy,'export'=>'excel']); ?>
        <a class="btn btn-light no-print" href="?<?= e($excelQuery) ?>">
            <i class="bi bi-file-earmark-excel me-1"></i> Download Excel
        </a>
        <?php endif; ?>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card mb-4 filter-card">
        <div class="card-header"><i class="bi bi-funnel me-2"></i>Generate Annexure</div>
        <div class="card-body">
            <form method="get" id="annexureFilterForm" class="row g-3 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select" required onchange="document.getElementById('annexureFilterForm').submit()">
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= (int)$customer['id'] ?>" <?= (int)$customer['id'] === $selectedCustomerId ? 'selected' : '' ?>>
                                <?= e($customer['customer_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label">From Date <span class="text-danger">*</span></label>
                    <input type="date" name="from_date" class="form-control" value="<?= e($selectedFromDate) ?>" required>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label">To Date <span class="text-danger">*</span></label>
                    <input type="date" name="to_date" class="form-control" value="<?= e($selectedToDate) ?>" required>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label">Initiated By</label>
                    <select name="initiated_by[]" class="form-select" multiple size="4" <?= $selectedCustomerId <= 0 ? 'disabled' : '' ?>>
                        <?php foreach ($initiatedByOptions as $initiatedBy): ?>
                            <option value="<?= e($initiatedBy) ?>" <?= in_array($initiatedBy, $selectedInitiatedBy, true) ? 'selected' : '' ?>><?= e($initiatedBy) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Hold Ctrl/Cmd to select multiple. Leave blank for all.</div>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-file-earmark-text me-1"></i> Generate Annexure
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selectedCustomerId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedFromDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedToDate)): ?>

    <div class="print-title">
        <h4 class="mb-1">Billing Annexure</h4>
        <strong><?= e($selectedCustomerName) ?></strong><br>
        <?= e(date('d-m-Y', strtotime($selectedFromDate))) ?> to <?= e(date('d-m-Y', strtotime($selectedToDate))) ?><?= !empty($selectedInitiatedBy) ? ' | Initiated By: ' . e(implode(', ', $selectedInitiatedBy)) : '' ?>
    </div>

    <div class="row g-3 mb-4 summary-row">
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">AWBs</div>
                <div class="summary-value"><?= (int)$summary['count'] ?></div>
            </div></div>
        </div>
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">Total Qty</div>
                <div class="summary-value"><?= qtyFormat($summary['qty']) ?></div>
            </div></div>
        </div>
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">Freight</div>
                <div class="summary-value">₹<?= money($summary['freight']) ?></div>
            </div></div>
        </div>
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">Fuel</div>
                <div class="summary-value">₹<?= money($summary['fuel']) ?></div>
            </div></div>
        </div>
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">E/L + ODA + FOV</div>
                <div class="summary-value">₹<?= money($summary['el'] + $summary['oda'] + $summary['fov']) ?></div>
            </div></div>
        </div>
        <div class="col-md-2">
            <div class="card summary-card h-100"><div class="card-body">
                <div class="text-muted small">Net Amount</div>
                <div class="summary-value">₹<?= money($summary['net']) ?></div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>
                <i class="bi bi-table me-2"></i>
                Annexure — <?= e($selectedCustomerName) ?> — <?= e(date('d-m-Y', strtotime($selectedFromDate))) ?> to <?= e(date('d-m-Y', strtotime($selectedToDate))) ?><?= !empty($selectedInitiatedBy) ? ' | Initiated By: ' . e(implode(', ', $selectedInitiatedBy)) : '' ?>
            </span>
            <span class="text-muted fw-normal"><?= count($rows) ?> movement(s)</span>
        </div>

        <?php if (empty($rows)): ?>
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No AWB records found for the selected customer and search criteria.
            </div>
        <?php else: ?>

        <div class="annexure-wrap">
            <table class="table table-bordered table-striped annexure-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>AWB Date</th>
                        <th>AWB No</th>
                        <th>Initiated By</th>
                        <th>From Branch</th>
                        <th>From State</th>
                        <th>To Branch</th>
                        <th>To State</th>
                        <th>Movement Category</th>
                        <th>Asset</th>
                        <th>Billing Asset Category</th>
                        <th class="money">Qty</th>
                        <th class="money">Asset Value</th>
                        <th class="money">Unit Rate</th>
                        <th class="money">Freight</th>
                        <th class="money">Fuel %</th>
                        <th class="money">Fuel Charge</th>
                        <th>E/L?</th>
                        <th class="money">E/L Charge</th>
                        <th>ODA?</th>
                        <th class="money">ODA Charge</th>
                        <th class="money">FOV / Risk %</th>
                        <th class="money">FOV / Risk Charge</th>
                        <th class="money">Discount %</th>
                        <th class="money">Discount</th>
                        <th class="money">Total Amount</th>
                        <th class="money">Net Amount</th>
                        <th>Rate Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $r):
                    $m = $r['movement'];
                ?>
                    <tr class="<?= !$r['rate_found'] ? 'rate-missing' : '' ?>">
                        <td><?= $i + 1 ?></td>
                        <td><?= e(date('d-m-Y', strtotime($m['awb_date']))) ?></td>
                        <td><strong><?= e($m['awb_no']) ?></strong></td>
                        <td><?= e($m['inititated_by'] ?? '') ?></td>
                        <td><?= e(($m['pickup_from_branch_code'] ?? '') . ' - ' . ($m['pickup_from_branch_name'] ?? '')) ?></td>
                        <td><?= e($m['from_state_name'] ?? $m['from_branch_state'] ?? '') ?></td>
                        <td><?= e(($m['to_branch_code'] ?? '') . ' - ' . ($m['to_branch_name'] ?? '')) ?></td>
                        <td><?= e($m['to_state_name'] ?? $m['to_branch_state'] ?? '') ?></td>
                        <td>
                            <?= e($m['movement_category'] ?? '') ?>
                            <?php if (!empty($m['movement_type'])): ?>
                                <div class="text-muted"><?= e($m['movement_type']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($m['asset_name'] ?? $m['assets_type'] ?? '') ?></td>
                        <td><?= e($r['billing_asset_category_name'] ?: 'Not Mapped') ?></td>
                        <td class="money"><?= qtyFormat($r['qty']) ?></td>
                        <td class="money">₹<?= money($r['asset_value']) ?></td>
                        <td class="money">₹<?= money($r['unit_rate']) ?></td>
                        <td class="money">₹<?= money($r['freight']) ?></td>
                        <td class="money"><?= money($r['fuel_pct']) ?>%</td>
                        <td class="money">₹<?= money($r['fuel']) ?></td>
                        <td class="<?= $r['el_applicable'] ? 'flag-yes' : 'flag-no' ?>">
                            <?= $r['el_applicable'] ? 'YES' : 'NO' ?>
                        </td>
                        <td class="money">₹<?= money($r['el_charge']) ?></td>
                        <td class="<?= $r['oda_applicable'] ? 'flag-yes' : 'flag-no' ?>">
                            <?= $r['oda_applicable'] ? 'YES' : 'NO' ?>
                        </td>
                        <td class="money">₹<?= money($r['oda_charge']) ?></td>
                        <td class="money"><?= money($r['fov_pct']) ?>%</td>
                        <td class="money">₹<?= money($r['fov_charge']) ?></td>
                        <td class="money"><?= money($r['discount_pct']) ?>%</td>
                        <td class="money">₹<?= money($r['discount']) ?></td>
                        <td class="money">₹<?= money($r['total']) ?></td>
                        <td class="money"><strong>₹<?= money($r['net']) ?></strong></td>
                        <td>
                            <?php if ($r['rate_found']): ?>
                                <span class="badge text-bg-success">Rate Found</span>
                            <?php else: ?>
                                <span class="badge text-bg-danger">Rate Missing</span>
                                <?php if (!empty($r['rate_missing_reason'])): ?>
                                    <div class="small text-danger mt-1"><?= e($r['rate_missing_reason']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-dark">
                        <th colspan="11" class="text-end">TOTAL</th>
                        <th class="money"><?= qtyFormat($summary['qty']) ?></th>
                        <th class="money">₹<?= money($summary['asset_value']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['freight']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['fuel']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['el']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['oda']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['fov']) ?></th>
                        <th></th>
                        <th class="money">₹<?= money($summary['discount']) ?></th>
                        <th class="money">₹<?= money($summary['total']) ?></th>
                        <th class="money">₹<?= money($summary['net']) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="card-body border-top">
            <div class="small text-muted">
                <strong>Billing logic:</strong>
                AWB date range is based on <code>tbl_movement_details.awb_date</code>.
                E/L is applied when either From state's or To state's <code>el_status = 'Y'</code>; if both are E/L, the charge is applied only once.
                ODA is applied when either pickup or destination branch has <code>oda_type = 'Y'</code>.
                FOV/Risk charge is calculated as <code>max(asset_value × fov_percentage / 100, fov_minimum)</code>.
                Rows highlighted in light red do not have a matching active rate card.
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

</div>
</body>
</html>

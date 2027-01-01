<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "db/mysql.php";
include "adminprotect.php";

if (!isset($conn)) {
    die("Database connection not available.");
}

/* =========================================================
   ENSURE PROPOSAL / RATE UPDATE AUDIT TABLES EXIST
   Keeps this page working even if the SQL setup file was not run.
   ========================================================= */
$proposalTableSql = "CREATE TABLE IF NOT EXISTS billing_customer_proposals (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_by VARCHAR(100) DEFAULT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    rate_update_enabled TINYINT(1) NOT NULL DEFAULT 0,
    rate_update_enabled_by VARCHAR(100) DEFAULT NULL,
    rate_update_enabled_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_bcp_customer_id (customer_id),
    KEY idx_bcp_customer_uploaded (customer_id, uploaded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$rateUpdateLogTableSql = "CREATE TABLE IF NOT EXISTS billing_rate_update_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    proposal_id INT UNSIGNED NOT NULL,
    user_id VARCHAR(100) DEFAULT NULL,
    reason VARCHAR(1000) NOT NULL,
    enabled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_brul_customer_id (customer_id),
    KEY idx_brul_proposal_id (proposal_id),
    KEY idx_brul_enabled_at (enabled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!$conn->query($proposalTableSql)) {
    die('Unable to initialize billing_customer_proposals table: ' . htmlspecialchars($conn->error));
}
if (!$conn->query($rateUpdateLogTableSql)) {
    die('Unable to initialize billing_rate_update_logs table: ' . htmlspecialchars($conn->error));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function clean($value) {
    return trim((string)$value);
}

function redirectWithMessage($customerId, $message, $type = 'success') {
    $url = 'billing_rate_master.php?customer_id=' . intval($customerId)
         . '&msg=' . urlencode($message)
         . '&type=' . urlencode($type);
    header('Location: ' . $url);
    exit;
}

$customers = [];
$res = $conn->query("SELECT id, customer_name FROM customer_master ORDER BY customer_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $customers[] = $row;
    }
}

$movementCategories = [];
$res = $conn->query("SELECT id, movement_type, specification FROM billing_movement_types ORDER BY movement_type ASC, specification ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $movementCategories[] = $row;
    }
}

$selectedCustomerId = intval($_GET['customer_id'] ?? $_POST['customer_id'] ?? 0);
$selectedCustomerName = '';
foreach ($customers as $c) {
    if (intval($c['id']) === $selectedCustomerId) {
        $selectedCustomerName = $c['customer_name'];
        break;
    }
}

/* =========================================================
   LOAD BILLING ASSET CATEGORIES FOR SELECTED CUSTOMER ONLY
   ========================================================= */
$assetCategories = [];
if ($selectedCustomerId > 0) {
    $assetStmt = $conn->prepare("
        SELECT id, category_name
        FROM billing_asset_categories
        WHERE customer_id = ?
          AND isactive = 1
        ORDER BY category_name ASC
    ");
    if (!$assetStmt) {
        die('Unable to load customer billing asset categories: ' . e($conn->error));
    }
    $assetStmt->bind_param('i', $selectedCustomerId);
    $assetStmt->execute();
    $assetResult = $assetStmt->get_result();
    while ($row = $assetResult->fetch_assoc()) {
        $assetCategories[] = $row;
    }
    $assetStmt->close();
}


/* =========================================================
   CUSTOMER PROPOSAL / RATE CARD LOCK STATUS
   ========================================================= */
$proposalInfo = null;
$proposalUploaded = false;
$rateUpdateEnabled = false;

if ($selectedCustomerId > 0) {
    $proposalStmt = $conn->prepare("SELECT * FROM billing_customer_proposals WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    if (!$proposalStmt) {
        die('Unable to load proposal status: ' . e($conn->error));
    }
    $proposalStmt->bind_param('i', $selectedCustomerId);
    $proposalStmt->execute();
    $proposalInfo = $proposalStmt->get_result()->fetch_assoc();

    if ($proposalInfo) {
        $proposalUploaded = true;
        $rateUpdateEnabled = intval($proposalInfo['rate_update_enabled'] ?? 0) === 1;
    }
}

/* =========================================================
   ENABLE RATE CARD UPDATE WITH AUDIT REASON
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enable_rate_update') {
    $customerId = intval($_POST['customer_id'] ?? 0);
    $reason = clean($_POST['enable_reason'] ?? '');
    $userId = (string)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? '');

    $customerName = '';
    foreach ($customers as $c) {
        if (intval($c['id']) === $customerId) {
            $customerName = $c['customer_name'];
            break;
        }
    }

    if ($customerId <= 0 || $customerName === '') {
        redirectWithMessage($customerId, 'Invalid customer selected.', 'danger');
    }
    if ($reason === '') {
        redirectWithMessage($customerId, 'Please enter the reason for enabling rate card update.', 'danger');
    }

    $proposalStmt = $conn->prepare("SELECT id FROM billing_customer_proposals WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    $proposalStmt->bind_param('i', $customerId);
    $proposalStmt->execute();
    $proposal = $proposalStmt->get_result()->fetch_assoc();
    if (!$proposal) {
        redirectWithMessage($customerId, 'Upload the customer proposal PDF before enabling rate card update.', 'danger');
    }

    $conn->begin_transaction();
    try {
        $proposalId = intval($proposal['id']);
        $unlockStmt = $conn->prepare("UPDATE billing_customer_proposals SET rate_update_enabled = 1, rate_update_enabled_by = ?, rate_update_enabled_at = NOW() WHERE id = ?");
        $unlockStmt->bind_param('si', $userId, $proposalId);
        if (!$unlockStmt->execute()) {
            throw new Exception($unlockStmt->error);
        }

        $logStmt = $conn->prepare("INSERT INTO billing_rate_update_logs (customer_id, customer_name, proposal_id, user_id, reason, enabled_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $logStmt->bind_param('isiss', $customerId, $customerName, $proposalId, $userId, $reason);
        if (!$logStmt->execute()) {
            throw new Exception($logStmt->error);
        }

        $conn->commit();
        redirectWithMessage($customerId, 'Rate card update enabled. You can now modify and save the rate contract.');
    } catch (Throwable $ex) {
        $conn->rollback();
        redirectWithMessage($customerId, 'Unable to enable rate card update: ' . $ex->getMessage(), 'danger');
    }
}

/* =========================================================
   BULK SAVE MATRIX
   Fuel percentage and minimum charge are editable per rate row.
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_matrix') {
    $customerId = intval($_POST['customer_id'] ?? 0);
    $effectiveFrom = clean($_POST['effective_from'] ?? '');
    $effectiveTo = clean($_POST['effective_to'] ?? '');
    $rows = $_POST['rates'] ?? [];
    //$userId = intval($_SESSION['user_id'] ?? 0);
	$userId = intval($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);

    // Server-side protection: once a proposal is uploaded, rates can only be
    // saved after an audited unlock action.
    $lockStmt = $conn->prepare("SELECT id, rate_update_enabled FROM billing_customer_proposals WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    if (!$lockStmt) {
        redirectWithMessage($customerId, 'Unable to verify proposal lock: ' . $conn->error, 'danger');
    }
    $lockStmt->bind_param('i', $customerId);
    $lockStmt->execute();
    $lockInfo = $lockStmt->get_result()->fetch_assoc();
    if ($lockInfo && intval($lockInfo['rate_update_enabled']) !== 1) {
        redirectWithMessage($customerId, 'Rate contract is locked because a customer proposal has been uploaded. Use Enable Update Rate Card and enter a reason first.', 'danger');
    }

    if ($customerId <= 0) {
        redirectWithMessage(0, 'Please select a customer.', 'danger');
    }

    if (!is_array($rows) || empty($rows)) {
        redirectWithMessage($customerId, 'No rate rows were received.', 'danger');
    }

    $conn->begin_transaction();

    try {
        $findStmt = $conn->prepare("\n            SELECT id\n            FROM billing_rate_master\n            WHERE customer_id = ?\n              AND movement_category_id = ?\n              AND billing_asset_category_id = ?\n              AND (effective_from <=> NULLIF(?, ''))\n            LIMIT 1\n        ");

        $insertStmt = $conn->prepare("\n            INSERT INTO billing_rate_master\n            (\n                customer_id, movement_category_id, billing_asset_category_id,\n                unit_rate, fuel_percentage, fuel_minimum,\n                el_charge, oda_charge,\n                fov_percentage, fov_minimum, discount_percentage,\n                transit_time, effective_from, effective_to,\n                is_active, created_by, created_at\n            )\n            VALUES\n            (\n                ?, ?, ?,\n                ?, ?, ?,\n                ?, ?,\n                ?, ?, ?,\n                ?, NULLIF(?, ''), NULLIF(?, ''),\n                ?, ?, NOW()\n            )\n        ");

        $updateStmt = $conn->prepare("\n            UPDATE billing_rate_master SET\n                unit_rate = ?,\n                fuel_percentage = ?,\n                fuel_minimum = ?,\n                el_charge = ?,\n                oda_charge = ?,\n                fov_percentage = ?,\n                fov_minimum = ?,\n                discount_percentage = ?,\n                transit_time = ?,\n                effective_to = NULLIF(?, ''),\n                is_active = ?,\n                updated_by = ?,\n                updated_at = NOW()\n            WHERE id = ?\n        ");

        foreach ($rows as $row) {
            $movementId = intval($row['movement_category_id'] ?? 0);
            $assetId = intval($row['billing_asset_category_id'] ?? 0);
            $unitRate = max(0, floatval($row['unit_rate'] ?? 0));
            $fuelPercentage = max(0, floatval($row['fuel_percentage'] ?? 15));
            $fuelMinimum = max(0, floatval($row['fuel_minimum'] ?? 150));
            $elCharge = max(0, floatval($row['el_charge'] ?? 0));
            $odaCharge = max(0, floatval($row['oda_charge'] ?? 0));
            $fovPercentage = max(0, floatval($row['fov_percentage'] ?? 2));
            $fovMinimum = max(0, floatval($row['fov_minimum'] ?? 250));
            $discountPercentage = floatval($row['discount_percentage'] ?? 0);
            $transitTime = clean($row['transit_time'] ?? '');
            $isActive = isset($row['is_active']) ? 1 : 0;

            if ($movementId <= 0 || $assetId <= 0) {
                continue;
            }

            // Security/data-integrity check: the submitted billing asset
            // category must belong to the selected customer.
            $assetOwnerStmt = $conn->prepare("SELECT id FROM billing_asset_categories WHERE id = ? AND customer_id = ? AND isactive = 1 LIMIT 1");
            if (!$assetOwnerStmt) {
                throw new Exception('Unable to validate billing asset category: ' . $conn->error);
            }
            $assetOwnerStmt->bind_param('ii', $assetId, $customerId);
            $assetOwnerStmt->execute();
            $assetOwnerStmt->store_result();
            $assetBelongsToCustomer = $assetOwnerStmt->num_rows > 0;
            $assetOwnerStmt->close();
            if (!$assetBelongsToCustomer) {
                throw new Exception('Invalid billing asset category selected for this customer.');
            }

            if ($discountPercentage < 0 || $discountPercentage > 100) {
                throw new Exception('Discount must be between 0% and 100%.');
            }

            $findStmt->bind_param('iiis', $customerId, $movementId, $assetId, $effectiveFrom);
            $findStmt->execute();
            $existing = $findStmt->get_result()->fetch_assoc();

            if ($existing) {
                $existingId = intval($existing['id']);
                $updateStmt->bind_param(
                    'ddddddddssiii',
                    $unitRate,
                    $fuelPercentage,
                    $fuelMinimum,
                    $elCharge,
                    $odaCharge,
                    $fovPercentage,
                    $fovMinimum,
                    $discountPercentage,
                    $transitTime,
                    $effectiveTo,
                    $isActive,
                    $userId,
                    $existingId
                );
                if (!$updateStmt->execute()) {
                    throw new Exception($updateStmt->error);
                }
            } else {
                $insertStmt->bind_param(
                    'iiiddddddddsssii',
                    $customerId,
                    $movementId,
                    $assetId,
                    $unitRate,
                    $fuelPercentage,
                    $fuelMinimum,
                    $elCharge,
                    $odaCharge,
                    $fovPercentage,
                    $fovMinimum,
                    $discountPercentage,
                    $transitTime,
                    $effectiveFrom,
                    $effectiveTo,
                    $isActive,
                    $userId
                );
                if (!$insertStmt->execute()) {
                    throw new Exception($insertStmt->error);
                }
            }
        }

        // Re-lock after every successful save when a proposal exists. This
        // forces a fresh reason/audit entry for the next modification.
        if (!empty($lockInfo['id'])) {
            $proposalIdToLock = intval($lockInfo['id']);
            $relockStmt = $conn->prepare("UPDATE billing_customer_proposals SET rate_update_enabled = 0 WHERE id = ?");
            $relockStmt->bind_param('i', $proposalIdToLock);
            if (!$relockStmt->execute()) {
                throw new Exception($relockStmt->error);
            }
        }

        $conn->commit();
        redirectWithMessage($customerId, 'Billing rate matrix saved successfully. Rate card is locked again.');
    } catch (Throwable $ex) {
        $conn->rollback();
        redirectWithMessage($customerId, 'Unable to save rates: ' . $ex->getMessage(), 'danger');
    }
}

/* =========================================================
   LOAD EXISTING RATES FOR SELECTED CUSTOMER
   Latest matching record per movement + asset is used.
   ========================================================= */
$existingRates = [];
$contractEffectiveFrom = '';
$contractEffectiveTo = '';

if ($selectedCustomerId > 0) {
    $stmt = $conn->prepare("\n        SELECT br.*\n        FROM billing_rate_master br\n        INNER JOIN (\n            SELECT movement_category_id, billing_asset_category_id, MAX(id) AS max_id\n            FROM billing_rate_master\n            WHERE customer_id = ?\n            GROUP BY movement_category_id, billing_asset_category_id\n        ) x ON x.max_id = br.id\n        WHERE br.customer_id = ?\n    ");
    $stmt->bind_param('ii', $selectedCustomerId, $selectedCustomerId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $key = intval($row['movement_category_id']) . '_' . intval($row['billing_asset_category_id']);
        $existingRates[$key] = $row;
        if ($contractEffectiveFrom === '' && !empty($row['effective_from'])) {
            $contractEffectiveFrom = $row['effective_from'];
        }
        if ($contractEffectiveTo === '' && !empty($row['effective_to'])) {
            $contractEffectiveTo = $row['effective_to'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eagle World Express - Customer Billing Rate Contract</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--navy:#0f2742;--wine:#8f342c;--soft:#f4f7fb;--line:#dce3ec;}
body{background:var(--soft);font-size:13px;color:#24364b;}
.page-shell{max-width:1900px;margin:0 auto;padding:22px;}
.hero{background:linear-gradient(135deg,#0f2742,#183b60);color:#fff;border-radius:18px;padding:24px 28px;box-shadow:0 12px 35px rgba(15,39,66,.18);}
.hero h3{font-weight:800;margin:0}.hero small{opacity:.8}.hero .badge{background:rgba(255,255,255,.12);font-size:12px;padding:10px 13px;}
.card{border:0;border-radius:16px;box-shadow:0 5px 22px rgba(15,39,66,.07);}
.card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:17px 20px;font-weight:800;color:var(--navy);}
.form-label{font-weight:700;font-size:12px}.form-control,.form-select{min-height:41px;font-size:13px;}
.matrix-wrap{max-height:68vh;overflow:auto;border-radius:0 0 16px 16px;}
.rate-table{min-width:1450px;margin:0;}
.rate-table thead th{position:sticky;top:0;z-index:5;background:var(--navy);color:#fff;font-size:11px;letter-spacing:.2px;white-space:nowrap;padding:10px 8px;border-color:#2e4761;}
.rate-table td{padding:7px;vertical-align:middle;border-color:#e5eaf0;}
.rate-table .sticky-movement{position:sticky;left:0;z-index:3;background:#fff;min-width:240px;max-width:240px;}
.rate-table thead .sticky-movement{z-index:7;background:var(--navy);}
.rate-table tbody tr.rate-row:nth-child(even) .sticky-movement{background:#fafbfd;}
.asset-category-heading td{background:#eaf0f7!important;color:var(--navy);font-size:14px;font-weight:800;padding:11px 12px;border-top:3px solid #aeb9c5;border-bottom:1px solid #cfd8e3;}
.asset-category-heading .category-label{display:flex;align-items:center;gap:8px;}
.rate-input{min-width:105px;text-align:right}.transit-input{min-width:280px}.small-input{min-width:88px;text-align:right}
.rule-box{background:#fff7e7;border:1px solid #ffe1a3;border-radius:12px;padding:12px 14px;color:#725115;}
.legend-dot{width:8px;height:8px;border-radius:50%;display:inline-block;background:#198754;margin-right:5px;}
.action-bar{position:sticky;bottom:0;background:rgba(244,247,251,.96);backdrop-filter:blur(8px);padding:12px 0;z-index:10;}
.btn-primary{background:var(--navy);border-color:var(--navy)}.btn-danger-soft{background:#fbecea;color:var(--wine);border:1px solid #f3c9c5;}
 .proposal-status{border-radius:12px;padding:13px 15px}.proposal-locked{background:#fff2f1;border:1px solid #f3c9c5;color:#7d2d27}.proposal-open{background:#edf8f1;border:1px solid #bfe2ca;color:#176b36}
.group-start td{border-top:3px solid #aeb9c5;}
@media(max-width:991px){.page-shell{padding:12px}.hero{padding:18px}.matrix-wrap{max-height:none}.rate-table{min-width:1450px}}
</style>
</head>
<body>
<div class="page-shell">
    <div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h3><i class="bi bi-file-earmark-spreadsheet me-2"></i>Customer Billing Rate Contract</h3>
            <small>Configure all movement category × billing asset category rates from one screen.</small>
        </div>
        
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-<?= e($_GET['type'] ?? 'success') ?> alert-dismissible fade show">
            <?= e($_GET['msg']) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-building me-2"></i>Select Customer</div>
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-lg-7 col-xl-6">
                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= intval($customer['id']) ?>" <?= intval($customer['id']) === $selectedCustomerId ? 'selected' : '' ?>><?= e($customer['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary px-4"><i class="bi bi-grid-3x3-gap me-1"></i> Load Rate Matrix</button>
                </div>
                <?php if ($selectedCustomerId > 0): ?>
                <div class="col-auto ms-lg-auto">
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-dark px-4" target="_blank" href="billing_rate_proposal.php?customer_id=<?= $selectedCustomerId ?>">
                            <i class="bi bi-printer me-1"></i> Generate Rate Contract / Proposal
                        </a>
                        <a class="btn btn-outline-primary px-4" href="billing_customer_proposal_upload.php?customer_id=<?= $selectedCustomerId ?>">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Upload Customer Proposal
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($selectedCustomerId > 0): ?>
    <form method="post" id="rateMatrixForm">
        <input type="hidden" name="action" value="save_matrix">
        <input type="hidden" name="customer_id" value="<?= $selectedCustomerId ?>">

        <?php if ($proposalUploaded): ?>
        <div class="proposal-status mb-4 <?= $rateUpdateEnabled ? 'proposal-open' : 'proposal-locked' ?>">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <strong><i class="bi <?= $rateUpdateEnabled ? 'bi-unlock' : 'bi-lock-fill' ?> me-1"></i><?= $rateUpdateEnabled ? 'Rate card update enabled' : 'Rate card locked after proposal upload' ?></strong>
                    <div class="small mt-1">Proposal: <?= e($proposalInfo['original_file_name'] ?? '') ?><?= !empty($proposalInfo['uploaded_at']) ? ' • Uploaded ' . e($proposalInfo['uploaded_at']) : '' ?></div>
                </div>
                <?php if (!empty($proposalInfo['file_path'])): ?>
                    <a class="btn btn-sm btn-outline-dark" target="_blank" href="<?= e($proposalInfo['file_path']) ?>"><i class="bi bi-eye me-1"></i>View Proposal</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-sliders me-2"></i>Contract Settings — <?= e($selectedCustomerName) ?></span>
                <span class="text-muted fw-normal"><span class="legend-dot"></span>Checked rows will be active for billing</span>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Effective From</label>
                        <input type="date" name="effective_from" class="form-control" value="<?= e($contractEffectiveFrom) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Effective To</label>
                        <input type="date" name="effective_to" class="form-control" value="<?= e($contractEffectiveTo) ?>">
                    </div>
                    <div class="col-md-6">
                        
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-table me-2"></i>Rate Matrix</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="toggleAll(true)">Activate All</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll(false)">Deactivate All</button>
                </div>
            </div>
            <?php if (empty($assetCategories)): ?>
                <div class="alert alert-warning m-3 mb-0">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    No billing asset categories are configured for <strong><?= e($selectedCustomerName) ?></strong>.
                    Please create customer-wise categories in Billing Asset Category Master first.
                </div>
            <?php endif; ?>
            <div class="matrix-wrap">
                <table class="table table-striped rate-table">
                    <thead>
                        <tr>
                            <th class="sticky-movement">Movement Category</th>
                            <th>Unit / Freight Rate (₹)</th>
                            <th>Fuel %</th>
                            <th>Fuel Minimum (₹)</th>
                            <th>E/L Charge (₹)</th>
                            <th>ODA Charge (₹)</th>
                            <th>FOV / Risk %</th>
                            <th>FOV Minimum (₹)</th>
                            <th>Discount %</th>
                            <th>Indicative Transit Time</th>
                            <th>Active</th>
                            <th>Billing Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $index = 0;
                    foreach ($assetCategories as $assetIndex => $asset):
                    ?>
                        <tr class="asset-category-heading">
                            <td colspan="12">
                                <div class="category-label">
                                    <i class="bi bi-box-seam"></i>
                                    Billing Asset Category: <?= e($asset['category_name']) ?>
                                </div>
                            </td>
                        </tr>
                    <?php
                        foreach ($movementCategories as $movement):
                            $key = intval($movement['id']) . '_' . intval($asset['id']);
                            $rate = $existingRates[$key] ?? [];
                            $unitRate = $rate['unit_rate'] ?? '0.00';
                            $fuelPct = $rate['fuel_percentage'] ?? '15.00';
                            $fuelMin = $rate['fuel_minimum'] ?? '150.00';
                            $elCharge = $rate['el_charge'] ?? '0.00';
                            $odaCharge = $rate['oda_charge'] ?? '0.00';
                            $fovPct = $rate['fov_percentage'] ?? '2.00';
                            $fovMin = $rate['fov_minimum'] ?? '250.00';
                            $discount = $rate['discount_percentage'] ?? '0.00';
                            $transit = $rate['transit_time'] ?? '';
                            $active = !empty($rate) ? intval($rate['is_active'] ?? 1) === 1 : true;
                            $isFirstRateRow = ($index === 0);
                    ?>
                        <tr class="rate-row" data-rate-index="<?= $index ?>">
                            <td class="sticky-movement">
                                <strong><?= e($movement['movement_type']) ?></strong>
                                <?php if (!empty($movement['specification'])): ?><div class="text-muted small mt-1"><?= e($movement['specification']) ?></div><?php endif; ?>
                                <input type="hidden" name="rates[<?= $index ?>][movement_category_id]" value="<?= intval($movement['id']) ?>">
                                <input type="hidden" name="rates[<?= $index ?>][billing_asset_category_id]" value="<?= intval($asset['id']) ?>">
                            </td>
                            <td><input type="text" class="form-control rate-input js-unit" name="rates[<?= $index ?>][unit_rate]" value="<?= e($unitRate) ?>" oninput="calculateRow(this)"></td>
                            <td><input type="text" class="form-control small-input js-fuel-pct<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-fuel-pct" name="rates[<?= $index ?>][fuel_percentage]" value="<?= e($fuelPct) ?>" oninput="copyFirstRowValue(this);calculateRow(this)"></td>
                            <td><input type="text" class="form-control rate-input js-fuel-min<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-fuel-min" name="rates[<?= $index ?>][fuel_minimum]" value="<?= e($fuelMin) ?>" oninput="copyFirstRowValue(this);calculateRow(this)"></td>
                            <td><input type="text" class="form-control rate-input js-el<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-el" name="rates[<?= $index ?>][el_charge]" value="<?= e($elCharge) ?>" oninput="copyFirstRowValue(this);calculateRow(this)"></td>
                            <td><input type="text" class="form-control rate-input js-oda<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-oda" name="rates[<?= $index ?>][oda_charge]" value="<?= e($odaCharge) ?>" oninput="copyFirstRowValue(this);calculateRow(this)"></td>
                            <td><input type="text" class="form-control small-input js-fov<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-fov" name="rates[<?= $index ?>][fov_percentage]" value="<?= e($fovPct) ?>" oninput="copyFirstRowValue(this)"></td>
                            <td><input type="text" class="form-control rate-input js-fov-min<?= $isFirstRateRow ? ' js-copy-source' : '' ?>" data-copy-class="js-fov-min" name="rates[<?= $index ?>][fov_minimum]" value="<?= e($fovMin) ?>" oninput="copyFirstRowValue(this)"></td>
                            <td><input type="text" class="form-control small-input js-discount" name="rates[<?= $index ?>][discount_percentage]" value="<?= e($discount) ?>" oninput="calculateRow(this)"></td>
                            <td><input type="text" class="form-control transit-input" name="rates[<?= $index ?>][transit_time]" value="<?= e($transit) ?>" placeholder="e.g. 2 to 4 days except rural; 4 to 8 days for rural"></td>
                            <td class="text-center"><input class="form-check-input js-active" type="checkbox" name="rates[<?= $index ?>][is_active]" value="1" <?= $active ? 'checked' : '' ?>></td>
                            <td><div class="small text-muted">Freight + Fuel + E/L + ODA</div><strong class="js-preview text-success">₹0.00</strong><div class="small text-muted js-fuel-preview">Fuel ₹0.00</div></td>
                        </tr>
                    <?php
                            $index++;
                        endforeach;
                    endforeach;
                    ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="action-bar d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="text-muted"><i class="bi bi-info-circle me-1"></i><?= count($movementCategories) ?> movement categories × <?= count($assetCategories) ?> asset categories = <strong><?= $index ?></strong> rate combinations.</div>
            <div class="d-flex gap-2">
                <a href="billing_rate_master.php" class="btn btn-light border px-4">Cancel</a>
                <button class="btn btn-primary px-5" type="submit" <?= (($proposalUploaded && !$rateUpdateEnabled) || empty($assetCategories)) ? 'disabled' : '' ?>>
                    <i class="bi bi-check2-circle me-1"></i> Save Complete Rate Contract
                </button>
                <?php if ($proposalUploaded && !$rateUpdateEnabled): ?>
                    <button class="btn btn-warning px-4" type="button" data-bs-toggle="modal" data-bs-target="#enableRateUpdateModal">
                        <i class="bi bi-unlock me-1"></i> Enable Update Rate Card
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </form>
    <?php else: ?>
        <div class="card"><div class="card-body text-center py-5 text-muted"><i class="bi bi-arrow-up-circle fs-1 d-block mb-3"></i>Select a customer above to display the complete billing rate matrix.</div></div>
    <?php endif; ?>
</div>

<?php if ($selectedCustomerId > 0 && $proposalUploaded && !$rateUpdateEnabled): ?>
<div class="modal fade" id="enableRateUpdateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="post">
                <input type="hidden" name="action" value="enable_rate_update">
                <input type="hidden" name="customer_id" value="<?= $selectedCustomerId ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-unlock me-2"></i>Enable Update Rate Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        Customer: <strong><?= e($selectedCustomerName) ?></strong><br>
                        This action will be recorded with your user ID, date/time, customer name and reason.
                    </div>
                    <label class="form-label">Reason for enabling rate card update <span class="text-danger">*</span></label>
                    <textarea name="enable_reason" class="form-control" rows="4" maxlength="1000" required placeholder="Enter a clear reason for changing the approved/proposed rate card..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-unlock me-1"></i>Enable Rate Card Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
function num(el){const v=parseFloat(el.value);return isNaN(v)?0:v;}
function calculateRow(source){
    const row=source.closest('.rate-row');
    if(!row)return;
    const freight=num(row.querySelector('.js-unit'));
    const fuelPct=num(row.querySelector('.js-fuel-pct'));
    const fuelMin=num(row.querySelector('.js-fuel-min'));
    const fuel=Math.max(freight*(fuelPct/100),fuelMin);
    const el=num(row.querySelector('.js-el'));
    const oda=num(row.querySelector('.js-oda'));
    const discount=num(row.querySelector('.js-discount'));
    const gross=freight+fuel+el+oda;
    const net=gross-(gross*discount/100);
    row.querySelector('.js-preview').textContent=money(net);
    row.querySelector('.js-fuel-preview').textContent='Fuel '+money(fuel);
}
function copyFirstRowValue(source){
    const firstRow=document.querySelector('.rate-row');
    if(!firstRow || !firstRow.contains(source)) return;

    const copyClass=source.dataset.copyClass;
    if(!copyClass) return;

    document.querySelectorAll('.rate-row').forEach((row,index)=>{
        if(index===0) return;
        const target=row.querySelector('.'+copyClass);
        if(target){
            target.value=source.value;
            calculateRow(target);
        }
    });
}
function toggleAll(state){document.querySelectorAll('.js-active').forEach(x=>x.checked=state);}
document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('.rate-row').forEach(r=>calculateRow(r.querySelector('.js-unit'))));
</script>
</body>
</html>

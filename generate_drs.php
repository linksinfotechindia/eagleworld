<?php
/*
|--------------------------------------------------------------------------
| generate_drs.php
|--------------------------------------------------------------------------
| Purpose:
| 1. Select a date which has bulk movements.
| 2. Show only From Branch -> To Branch routes having more than 1 movement
|    on that date.
| 3. Display all movements for the selected route.
| 4. Generate a printable DRS.
|
| IMPORTANT:
| The page currently treats tbl_movement_details.initate_date as the
| movement date. If your DRS should be generated on pickup_date / awb_date,
| change only the $movementDateColumn value below.
|--------------------------------------------------------------------------
*/

include "db/mysql.php";
include "adminprotect.php";

// -------------------------------------------------------------------------
// CONFIGURATION
// -------------------------------------------------------------------------
$movementDateColumn = 'initate_date'; // Change to pickup_date / awb_date if required
$companyName        = 'LP Cartridge Pvt. Ltd.';
$documentTitle      = 'DELIVERY RUN SHEET (DRS)';

// -------------------------------------------------------------------------
// HELPERS
// -------------------------------------------------------------------------
function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDateDRS($date)
{
    if (empty($date) || $date === '0000-00-00') {
        return '';
    }
    return date('d-m-Y', strtotime($date));
}

function safeInt($value)
{
    return (int)$value;
}

function dbQueryOrFail($conn, $sql)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        http_response_code(500);
        die('Database Error: ' . h(mysqli_error($conn)));
    }
    return $result;
}

function branchDisplayName($code, $name)
{
    $code = trim((string)$code);
    $name = trim((string)$name);

    if ($name !== '' && $code !== '') {
        return $code . ' - ' . $name;
    }
    return $name !== '' ? $name : $code;
}

// -------------------------------------------------------------------------
// AJAX: LOAD ROUTES FOR SELECTED DATE
// -------------------------------------------------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] === 'routes') {
    header('Content-Type: application/json; charset=utf-8');

    $selectedDate = trim($_GET['date'] ?? '');

    if ($selectedDate === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Please select a date.',
            'routes'  => []
        ]);
        exit;
    }

    /*
     * customer_id is included in grouping because branch_code may repeat
     * for different customers.
     *
     * Route is available only when there are 2 or more movements.
     */
    $sql = "
        SELECT
            customer_id,
            pickup_from_branch_code,
            MAX(pickup_from_branch_name) AS pickup_from_branch_name,
            to_branch_code,
            MAX(to_branch_name) AS to_branch_name,
            COUNT(*) AS total_movements
        FROM tbl_movement_details
        WHERE {$movementDateColumn} = ?
          AND pickup_from_branch_code IS NOT NULL
          AND pickup_from_branch_code <> ''
          AND to_branch_code IS NOT NULL
          AND to_branch_code <> ''
        GROUP BY
            customer_id,
            pickup_from_branch_code,
            to_branch_code
        HAVING COUNT(*) > 1
        ORDER BY
            pickup_from_branch_name,
            to_branch_name
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => mysqli_error($conn),
            'routes'  => []
        ]);
        exit;
    }

    mysqli_stmt_bind_param($stmt, 's', $selectedDate);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $routes = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $routes[] = [
            'customer_id'      => safeInt($row['customer_id']),
            'from_code'        => $row['pickup_from_branch_code'],
            'from_name'        => $row['pickup_from_branch_name'],
            'to_code'          => $row['to_branch_code'],
            'to_name'          => $row['to_branch_name'],
            'total_movements'  => safeInt($row['total_movements'])
        ];
    }

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => true,
        'routes'  => $routes
    ]);
    exit;
}

// -------------------------------------------------------------------------
// AJAX: PREVIEW MOVEMENTS FOR SELECTED ROUTE
// -------------------------------------------------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] === 'movements') {
    header('Content-Type: application/json; charset=utf-8');

    $selectedDate = trim($_GET['date'] ?? '');
    $customerId   = safeInt($_GET['customer_id'] ?? 0);
    $fromCode     = trim($_GET['from_code'] ?? '');
    $toCode       = trim($_GET['to_code'] ?? '');

    if ($selectedDate === '' || $customerId <= 0 || $fromCode === '' || $toCode === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid route selection.',
            'movements' => []
        ]);
        exit;
    }

    $sql = "
        SELECT
            id,
            awb_no,
            pickup_id_ref_no,
            customer_call_id,
            asset_serial_no,
            asset_type,
            asset_qty,
            movement_type,
            movement_category,
            current_status,
            pickup_from_branch_code,
            pickup_from_branch_name,
            from_branch_city,
            from_branch_state,
            from_branch_pincode,
            to_branch_code,
            to_branch_name,
            to_branch_city,
            to_branch_state,
            to_branch_pincode
        FROM tbl_movement_details
        WHERE {$movementDateColumn} = ?
          AND customer_id = ?
          AND pickup_from_branch_code = ?
          AND to_branch_code = ?
        ORDER BY id ASC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => mysqli_error($conn),
            'movements' => []
        ]);
        exit;
    }

    mysqli_stmt_bind_param($stmt, 'siss', $selectedDate, $customerId, $fromCode, $toCode);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $movements = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $movements[] = $row;
    }

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => true,
        'movements' => $movements
    ]);
    exit;
}

// -------------------------------------------------------------------------
// DATE DROPDOWN - ONLY DATES HAVING AT LEAST ONE BULK ROUTE
// -------------------------------------------------------------------------
$dateSql = "
    SELECT movement_date
    FROM (
        SELECT
            {$movementDateColumn} AS movement_date,
            customer_id,
            pickup_from_branch_code,
            to_branch_code,
            COUNT(*) AS total_movements
        FROM tbl_movement_details
        WHERE {$movementDateColumn} IS NOT NULL
          AND {$movementDateColumn} <> ''
          AND {$movementDateColumn} <> '0000-00-00'
          AND pickup_from_branch_code IS NOT NULL
          AND pickup_from_branch_code <> ''
          AND to_branch_code IS NOT NULL
          AND to_branch_code <> ''
        GROUP BY
            {$movementDateColumn},
            customer_id,
            pickup_from_branch_code,
            to_branch_code
        HAVING COUNT(*) > 1
    ) x
    GROUP BY movement_date
    ORDER BY movement_date DESC
";

$dateResult = dbQueryOrFail($conn, $dateSql);

// -------------------------------------------------------------------------
// GENERATE DRS
// -------------------------------------------------------------------------
$generateDRS  = isset($_POST['generate_drs']);
$drsMovements = [];
$drsInfo      = null;
$errorMessage = '';

if ($generateDRS) {
    $selectedDate = trim($_POST['movement_date'] ?? '');
    $routeValue   = trim($_POST['route'] ?? '');

    $routeParts = explode('|', $routeValue);

    if ($selectedDate === '' || count($routeParts) !== 3) {
        $errorMessage = 'Please select date and branch route.';
    } else {
        $customerId = safeInt($routeParts[0]);
        $fromCode   = trim($routeParts[1]);
        $toCode     = trim($routeParts[2]);

        $sql = "
            SELECT
                t.*,
                cm.customer_name,
                bm_from.branch_name AS master_from_branch_name,
                bm_from.pin_code AS master_from_pincode,
                bm_to.branch_name AS master_to_branch_name,
                bm_to.pin_code AS master_to_pincode
            FROM tbl_movement_details t

            LEFT JOIN customer_master cm
                ON cm.id = t.customer_id

            LEFT JOIN branch_master bm_from
                ON bm_from.customer_id = t.customer_id
               AND bm_from.branch_code = t.pickup_from_branch_code

            LEFT JOIN branch_master bm_to
                ON bm_to.customer_id = t.customer_id
               AND bm_to.branch_code = t.to_branch_code

            WHERE t.{$movementDateColumn} = ?
              AND t.customer_id = ?
              AND t.pickup_from_branch_code = ?
              AND t.to_branch_code = ?

            ORDER BY t.id ASC
        ";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            $errorMessage = mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, 'siss', $selectedDate, $customerId, $fromCode, $toCode);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($result)) {
                $drsMovements[] = $row;
            }

            mysqli_stmt_close($stmt);

            if (count($drsMovements) < 2) {
                $errorMessage = 'DRS can be generated only when two or more movements exist for the selected route.';
                $drsMovements = [];
            } else {
                $first = $drsMovements[0];

                $fromName = $first['pickup_from_branch_name']
                    ?: ($first['master_from_branch_name'] ?? '');

                $toName = $first['to_branch_name']
                    ?: ($first['master_to_branch_name'] ?? '');

                $drsNo = 'DRS-' .
                    date('Ymd', strtotime($selectedDate)) . '-' .
                    preg_replace('/[^A-Za-z0-9]/', '', $fromCode) . '-' .
                    preg_replace('/[^A-Za-z0-9]/', '', $toCode);

                $drsInfo = [
                    'drs_no'        => $drsNo,
                    'date'          => $selectedDate,
                    'customer_name' => $first['customer_name'] ?? '',
                    'from_code'     => $fromCode,
                    'from_name'     => $fromName,
                    'from_city'     => $first['from_branch_city'] ?? '',
                    'from_state'    => $first['from_branch_state'] ?? '',
                    'from_pincode'  => $first['from_branch_pincode']
                        ?: ($first['master_from_pincode'] ?? ''),
                    'to_code'       => $toCode,
                    'to_name'       => $toName,
                    'to_city'       => $first['to_branch_city'] ?? '',
                    'to_state'      => $first['to_branch_state'] ?? '',
                    'to_pincode'    => $first['to_branch_pincode']
                        ?: ($first['master_to_pincode'] ?? '')
                ];
            }
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Generate DRS</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
    :root {
        --primary: #17365d;
        --primary2: #244f7f;
        --border: #cfd7e3;
        --light: #f4f7fb;
        --text: #1e293b;
    }

    * {
        box-sizing: border-box;
    }

    body {
        background: #eef2f7;
        color: var(--text);
        font-family: Arial, Helvetica, sans-serif;
        font-size: 13px;
    }

    .page-wrap {
        max-width: 1450px;
        margin: 20px auto;
        padding: 0 15px;
    }

    .page-card {
        background: #fff;
        border: 1px solid #dfe5ec;
        border-radius: 12px;
        box-shadow: 0 5px 22px rgba(15, 23, 42, .06);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .page-card-header {
        padding: 14px 18px;
        background: linear-gradient(135deg, var(--primary), var(--primary2));
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .page-card-header h4 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
    }

    .page-card-body {
        padding: 18px;
    }

    .form-label {
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 6px;
        color: #374151;
    }

    .form-select,
    .form-control {
        min-height: 40px;
        font-size: 13px;
        border-radius: 7px;
    }

    .btn {
        font-size: 13px;
        font-weight: 600;
        border-radius: 7px;
        min-height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    .movement-preview {
        display: none;
        margin-top: 18px;
    }

    .movement-preview .table {
        margin-bottom: 0;
        font-size: 12px;
    }

    .movement-preview th {
        background: #eef3f8;
        color: #334155;
        white-space: nowrap;
    }

    .empty-state {
        padding: 20px;
        text-align: center;
        color: #64748b;
    }

    .route-count {
        display: inline-block;
        min-width: 24px;
        padding: 2px 7px;
        margin-left: 5px;
        border-radius: 20px;
        background: #e8f0fb;
        color: #17365d;
        font-size: 11px;
        font-weight: 700;
    }

    /* ------------------------------------------------------------------ */
    /* DRS PRINT AREA                                                     */
    /* ------------------------------------------------------------------ */
    .drs-sheet {
        background: #fff;
        width: 100%;
        border: 1px solid #222;
        color: #111;
    }

    .drs-top {
        display: grid;
        grid-template-columns: 1fr 1.5fr 1fr;
        border-bottom: 1px solid #222;
        min-height: 75px;
    }

    .drs-top > div {
        padding: 10px;
        border-right: 1px solid #222;
    }

    .drs-top > div:last-child {
        border-right: 0;
    }

    .drs-company {
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .drs-title {
        text-align: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .drs-title h2 {
        font-size: 20px;
        margin: 0 0 5px;
        font-weight: 800;
        letter-spacing: .4px;
    }

    .drs-title div {
        font-size: 12px;
    }

    .drs-number {
        font-size: 12px;
        line-height: 1.8;
    }

    .drs-route {
        display: grid;
        grid-template-columns: 1fr 1fr;
        border-bottom: 1px solid #222;
    }

    .drs-route-box {
        min-height: 110px;
        padding: 10px;
        border-right: 1px solid #222;
    }

    .drs-route-box:last-child {
        border-right: 0;
    }

    .drs-route-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .7px;
        font-weight: 700;
        color: #555;
        margin-bottom: 5px;
    }

    .drs-route-name {
        font-size: 15px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .drs-route-address {
        font-size: 12px;
        line-height: 1.55;
    }

    .drs-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 10px;
    }

    .drs-table th,
    .drs-table td {
        border: 1px solid #222;
        padding: 5px 4px;
        vertical-align: middle;
        word-wrap: break-word;
    }

    .drs-table th {
        background: #ededed;
        text-align: center;
        font-size: 9px;
        font-weight: 700;
    }

    .drs-table td.center {
        text-align: center;
    }

    .drs-summary {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        border-top: 0;
    }

    .drs-summary > div {
        border-right: 1px solid #222;
        padding: 10px;
        min-height: 65px;
    }

    .drs-summary > div:last-child {
        border-right: 0;
    }

    .drs-signatures {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        border-top: 1px solid #222;
    }

    .drs-signatures > div {
        min-height: 105px;
        padding: 10px;
        border-right: 1px solid #222;
        position: relative;
    }

    .drs-signatures > div:last-child {
        border-right: 0;
    }

    .signature-title {
        position: absolute;
        left: 10px;
        right: 10px;
        bottom: 10px;
        border-top: 1px solid #555;
        padding-top: 5px;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
    }

    .no-print {
        display: block;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        body {
            background: #fff !important;
            margin: 0;
            padding: 0;
        }

        body * {
            visibility: hidden;
        }

        #printArea,
        #printArea * {
            visibility: visible;
        }

        #printArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }

        .no-print {
            display: none !important;
        }

        .page-card {
            box-shadow: none;
            border: none;
            margin: 0;
        }

        .page-card-body {
            padding: 0;
        }

        .drs-sheet {
            border: 1px solid #000;
        }

        .drs-table {
            font-size: 9px;
        }

        .drs-table th {
            font-size: 8px;
        }
    }
</style>
</head>

<body>

<div class="page-wrap">

    <!-- FILTER SECTION -->
    <div class="page-card no-print">
        <div class="page-card-header">
            <h4><i class="fa-solid fa-file-lines"></i> Generate DRS</h4>
            <span>Bulk Movement Delivery Run Sheet</span>
        </div>

        <div class="page-card-body">

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger py-2">
                    <?= h($errorMessage) ?>
                </div>
            <?php endif; ?>

            <form method="post" id="drsForm">
                <div class="row g-3 align-items-end">

                    <div class="col-md-3">
                        <label class="form-label">Movement Date</label>
                        <select name="movement_date" id="movement_date" class="form-select" required>
                            <option value="">Select Date</option>
                            <?php while ($dateRow = mysqli_fetch_assoc($dateResult)): ?>
                                <option
                                    value="<?= h($dateRow['movement_date']) ?>"
                                    <?= (($selectedDate ?? '') === $dateRow['movement_date']) ? 'selected' : '' ?>
                                >
                                    <?= h(formatDateDRS($dateRow['movement_date'])) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">From Branch → To Branch</label>
                        <select name="route" id="route" class="form-select" required disabled>
                            <option value="">Select date first</option>
                        </select>
                        <div class="form-text">
                            Only branch routes having 2 or more movements will appear.
                        </div>
                    </div>

                    <div class="col-md-3 d-grid">
                        <button type="submit" name="generate_drs" value="1" class="btn btn-primary">
                            <i class="fa-solid fa-file-circle-check"></i>
                            Generate DRS
                        </button>
                    </div>

                </div>
            </form>

            <div id="movementPreview" class="movement-preview">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Movement Preview</strong>
                    <span id="movementCount" class="badge text-bg-primary"></span>
                </div>

                <div class="table-responsive border rounded">
                    <table class="table table-bordered table-hover align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>AWB No.</th>
                                <th>Pickup Ref.</th>
                                <th>Customer Call ID</th>
                                <th>Asset Serial No.</th>
                                <th>Asset Qty</th>
                                <th>Movement Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="movementPreviewBody"></tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- GENERATED DRS -->
    <?php if ($drsInfo && count($drsMovements) > 1): ?>

        <div class="d-flex justify-content-end gap-2 mb-3 no-print">
            <button type="button" class="btn btn-dark" onclick="window.print()">
                <i class="fa-solid fa-print"></i>
                Print DRS
            </button>
        </div>

        <div class="page-card">
            <div class="page-card-body">

                <div id="printArea">
                    <div class="drs-sheet">

                        <div class="drs-top">
                            <div class="drs-company">
                                <?= h($companyName) ?>
                            </div>

                            <div class="drs-title">
                                <h2><?= h($documentTitle) ?></h2>
                                <div>Bulk Movement DRS</div>
                            </div>

                            <div class="drs-number">
                                <strong>DRS No.:</strong> <?= h($drsInfo['drs_no']) ?><br>
                                <strong>Date:</strong> <?= h(formatDateDRS($drsInfo['date'])) ?><br>
                                <strong>Total Movement:</strong> <?= count($drsMovements) ?>
                            </div>
                        </div>

                        <div class="drs-route">

                            <div class="drs-route-box">
                                <div class="drs-route-label">From Branch / Origin</div>

                                <div class="drs-route-name">
                                    <?= h(branchDisplayName(
                                        $drsInfo['from_code'],
                                        $drsInfo['from_name']
                                    )) ?>
                                </div>

                                <div class="drs-route-address">
                                    <?php if ($drsInfo['customer_name'] !== ''): ?>
                                        <strong><?= h($drsInfo['customer_name']) ?></strong><br>
                                    <?php endif; ?>

                                    <?= h($drsInfo['from_city']) ?>
                                    <?= $drsInfo['from_state'] !== '' ? ', ' . h($drsInfo['from_state']) : '' ?>
                                    <?= $drsInfo['from_pincode'] !== '' ? ' - ' . h($drsInfo['from_pincode']) : '' ?>
                                </div>
                            </div>

                            <div class="drs-route-box">
                                <div class="drs-route-label">To Branch / Destination</div>

                                <div class="drs-route-name">
                                    <?= h(branchDisplayName(
                                        $drsInfo['to_code'],
                                        $drsInfo['to_name']
                                    )) ?>
                                </div>

                                <div class="drs-route-address">
                                    <?php if ($drsInfo['customer_name'] !== ''): ?>
                                        <strong><?= h($drsInfo['customer_name']) ?></strong><br>
                                    <?php endif; ?>

                                    <?= h($drsInfo['to_city']) ?>
                                    <?= $drsInfo['to_state'] !== '' ? ', ' . h($drsInfo['to_state']) : '' ?>
                                    <?= $drsInfo['to_pincode'] !== '' ? ' - ' . h($drsInfo['to_pincode']) : '' ?>
                                </div>
                            </div>

                        </div>

                        <table class="drs-table">
                            <colgroup>
                                <col style="width:4%">
                                <col style="width:10%">
                                <col style="width:10%">
                                <col style="width:11%">
                                <col style="width:13%">
                                <col style="width:8%">
                                <col style="width:9%">
                                <col style="width:9%">
                                <col style="width:13%">
                                <col style="width:13%">
                            </colgroup>

                            <thead>
                                <tr>
                                    <th>Sr.</th>
                                    <th>AWB No.</th>
                                    <th>Pickup Ref. No.</th>
                                    <th>Customer Call ID</th>
                                    <th>Asset Serial No.</th>
                                    <th>Asset Qty</th>
                                    <th>Movement Type</th>
                                    <th>Category</th>
                                    <th>Current Status</th>
                                    <th>Receiver Remark / Sign</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $totalQty = 0;
                                foreach ($drsMovements as $index => $movement):
                                    $qty = (int)($movement['asset_qty'] ?? 0);
                                    $totalQty += $qty;
                                ?>
                                    <tr>
                                        <td class="center"><?= $index + 1 ?></td>
                                        <td><?= h($movement['awb_no'] ?? '') ?></td>
                                        <td><?= h($movement['pickup_id_ref_no'] ?? '') ?></td>
                                        <td><?= h($movement['customer_call_id'] ?? '') ?></td>
                                        <td><?= h($movement['asset_serial_no'] ?? '') ?></td>
                                        <td class="center"><?= h($movement['asset_qty'] ?? '') ?></td>
                                        <td><?= h($movement['movement_type'] ?? '') ?></td>
                                        <td><?= h($movement['movement_category'] ?? '') ?></td>
                                        <td><?= h($movement['current_status'] ?? '') ?></td>
                                        <td style="height:38px;"></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <div class="drs-summary">
                            <div>
                                <strong>Total Movements:</strong><br>
                                <?= count($drsMovements) ?>
                            </div>

                            <div>
                                <strong>Total Asset Qty:</strong><br>
                                <?= $totalQty ?>
                            </div>

                            <div>
                                <strong>DRS Date:</strong><br>
                                <?= h(formatDateDRS($drsInfo['date'])) ?>
                            </div>
                        </div>

                        <div class="drs-signatures">
                            <div>
                                <div class="signature-title">
                                    Prepared By
                                </div>
                            </div>

                            <div>
                                <div class="signature-title">
                                    Transporter / Delivery Person
                                </div>
                            </div>

                            <div>
                                <div class="signature-title">
                                    Receiver Name, Sign & Stamp
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

    <?php endif; ?>

</div>

<script>
(function () {

    const dateSelect = document.getElementById('movement_date');
    const routeSelect = document.getElementById('route');
    const previewBox = document.getElementById('movementPreview');
    const previewBody = document.getElementById('movementPreviewBody');
    const movementCount = document.getElementById('movementCount');

    const postedRoute = <?= json_encode($routeValue ?? '') ?>;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function resetPreview() {
        previewBody.innerHTML = '';
        movementCount.textContent = '';
        previewBox.style.display = 'none';
    }

    function resetRoutes(message = 'Select date first') {
        routeSelect.innerHTML = '<option value="">' + escapeHtml(message) + '</option>';
        routeSelect.disabled = true;
        resetPreview();
    }

    async function loadRoutes(autoSelectPostedRoute = false) {

        const selectedDate = dateSelect.value;

        if (!selectedDate) {
            resetRoutes();
            return;
        }

        routeSelect.disabled = true;
        routeSelect.innerHTML = '<option value="">Loading routes...</option>';
        resetPreview();

        try {
            const response = await fetch(
                'generate_drs.php?ajax=routes&date=' + encodeURIComponent(selectedDate),
                { cache: 'no-store' }
            );

            const data = await response.json();

            if (!data.success) {
                resetRoutes(data.message || 'Unable to load routes');
                return;
            }

            routeSelect.innerHTML = '<option value="">Select From Branch → To Branch</option>';

            if (!data.routes.length) {
                resetRoutes('No bulk movement route found');
                return;
            }

            data.routes.forEach(function (route) {

                const option = document.createElement('option');

                option.value =
                    route.customer_id + '|' +
                    route.from_code + '|' +
                    route.to_code;

                option.textContent =
                    (route.from_code || '') +
                    (route.from_name ? ' - ' + route.from_name : '') +
                    '  →  ' +
                    (route.to_code || '') +
                    (route.to_name ? ' - ' + route.to_name : '') +
                    '  (' + route.total_movements + ' movements)';

                routeSelect.appendChild(option);
            });

            routeSelect.disabled = false;

            if (autoSelectPostedRoute && postedRoute) {
                routeSelect.value = postedRoute;

                if (routeSelect.value) {
                    loadMovementPreview();
                }
            }

        } catch (error) {
            console.error(error);
            resetRoutes('Error loading routes');
        }
    }

    async function loadMovementPreview() {

        resetPreview();

        const selectedDate = dateSelect.value;
        const routeValue = routeSelect.value;

        if (!selectedDate || !routeValue) {
            return;
        }

        const routeParts = routeValue.split('|');

        if (routeParts.length !== 3) {
            return;
        }

        const params = new URLSearchParams({
            ajax: 'movements',
            date: selectedDate,
            customer_id: routeParts[0],
            from_code: routeParts[1],
            to_code: routeParts[2]
        });

        try {
            const response = await fetch(
                'generate_drs.php?' + params.toString(),
                { cache: 'no-store' }
            );

            const data = await response.json();

            if (!data.success) {
                return;
            }

            movementCount.textContent = data.movements.length + ' Movements';

            if (!data.movements.length) {
                previewBody.innerHTML =
                    '<tr><td colspan="8" class="empty-state">No movement found.</td></tr>';
                previewBox.style.display = 'block';
                return;
            }

            let html = '';

            data.movements.forEach(function (movement, index) {
                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${escapeHtml(movement.awb_no)}</td>
                        <td>${escapeHtml(movement.pickup_id_ref_no)}</td>
                        <td>${escapeHtml(movement.customer_call_id)}</td>
                        <td>${escapeHtml(movement.asset_serial_no)}</td>
                        <td>${escapeHtml(movement.asset_qty)}</td>
                        <td>${escapeHtml(movement.movement_type)}</td>
                        <td>${escapeHtml(movement.current_status)}</td>
                    </tr>
                `;
            });

            previewBody.innerHTML = html;
            previewBox.style.display = 'block';

        } catch (error) {
            console.error(error);
        }
    }

    dateSelect.addEventListener('change', function () {
        loadRoutes(false);
    });

    routeSelect.addEventListener('change', loadMovementPreview);

    // Restore route after DRS generation / page reload.
    if (dateSelect.value) {
        loadRoutes(true);
    }

})();
</script>

</body>
</html>

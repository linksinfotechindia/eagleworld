<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';

if ($itype == '3' || $itype == '5') {
    header('Location: index.php');
    exit;
}

/* ============================================================
   HELPER
   ============================================================ */
function mfv_h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function mfv_date($date)
{
    if (empty($date)) {
        return '-';
    }

    $time = strtotime($date);

    if ($time === false) {
        return mfv_h($date);
    }

    return date('d-m-Y', $time);
}


/* ============================================================
   MANIFEST ID
   ============================================================ */
$manifest_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($manifest_id <= 0) {
    die('Invalid Manifest ID.');
}


/* ============================================================
   FETCH MANIFEST HEADER
   ============================================================ */
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM operation_manifest
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $manifest_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$manifest = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$manifest) {
    die('Manifest not found.');
}


/* ============================================================
   FETCH MANIFEST ITEMS

   This is intentionally kept as a direct query because the
   same query was tested and confirmed to return all records
   with correct data.
   ============================================================ */
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM operation_manifest_items
     WHERE manifest_id = ?
     ORDER BY id ASC"
);

mysqli_stmt_bind_param($stmt, "i", $manifest_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = array();

while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
}

mysqli_stmt_close($stmt);


/* ============================================================
   TOTALS
   ============================================================ */
$total_dockets = count($items);
$total_qty = 0;
$total_weight = 0;

foreach ($items as $item) {

    $total_qty += isset($item['quantity'])
        ? (float)$item['quantity']
        : 0;

    $total_weight += isset($item['actual_weight'])
        ? (float)$item['actual_weight']
        : 0;
}


/* ============================================================
   FIRST ITEM - FALLBACK VALUES
   ============================================================ */
$first_item = !empty($items) ? $items[0] : array();


/* ============================================================
   MANIFEST NUMBER
   ============================================================ */
$manifest_no = '';

if (!empty($manifest['manifest_no'])) {

    $manifest_no = $manifest['manifest_no'];

} elseif (!empty($first_item['manifest_no'])) {

    $manifest_no = $first_item['manifest_no'];
}


/* ============================================================
   MANIFEST DATE
   ============================================================ */
$manifest_date = '';

if (!empty($manifest['manifest_date'])) {

    $manifest_date = $manifest['manifest_date'];

} elseif (!empty($first_item['manifest_date'])) {

    $manifest_date = $first_item['manifest_date'];
}


/* ============================================================
   THROUGH
   ============================================================ */
$through = '';

if (!empty($manifest['co_courier'])) {

    $through = $manifest['co_courier'];

} elseif (!empty($first_item['co_courier'])) {

    $through = $first_item['co_courier'];
}


/* ============================================================
   MODE
   ============================================================ */
$mode = '';

if (!empty($manifest['shipping_mode'])) {

    $mode = $manifest['shipping_mode'];

} elseif (!empty($first_item['mode'])) {

    $mode = $first_item['mode'];
}


/* ============================================================
   VENDOR / TO PARTY
   ============================================================ */
$to_party = '';

if (!empty($manifest['vendor_id'])) {

    $vendor_id = $manifest['vendor_id'];

    /*
     * Find vendor name dynamically because vendor_master
     * may use vendor_name / vendorname / name.
     */
    $vendor_name_column = '';

    $candidate_columns = array(
        'vendor_name',
        'vendorname',
        'name'
    );

    foreach ($candidate_columns as $column) {

        $column = mysqli_real_escape_string($conn, $column);

        $check = mysqli_query(
            $conn,
            "SHOW COLUMNS
             FROM vendor_master
             LIKE '{$column}'"
        );

        if ($check && mysqli_num_rows($check) > 0) {
            $vendor_name_column = $column;
            break;
        }
    }

    if ($vendor_name_column != '') {

        $vendor_id_column = 'id';

        $checkId = mysqli_query(
            $conn,
            "SHOW COLUMNS
             FROM vendor_master
             LIKE 'id'"
        );

        if (!$checkId || mysqli_num_rows($checkId) == 0) {
            $vendor_id_column = 'vendor_id';
        }

        $sqlVendor =
            "SELECT `" . $vendor_name_column . "` AS vendor_name
             FROM vendor_master
             WHERE `" . $vendor_id_column . "` = ?
             LIMIT 1";

        $stmtVendor = mysqli_prepare($conn, $sqlVendor);

        if ($stmtVendor) {

            mysqli_stmt_bind_param(
                $stmtVendor,
                "s",
                $vendor_id
            );

            mysqli_stmt_execute($stmtVendor);

            $vendorResult =
                mysqli_stmt_get_result($stmtVendor);

            $vendorRow =
                mysqli_fetch_assoc($vendorResult);

            if ($vendorRow) {
                $to_party = $vendorRow['vendor_name'];
            }

            mysqli_stmt_close($stmtVendor);
        }
    }
}


/* Fallback */
if ($to_party == '') {
    $to_party = $through;
}


/* ============================================================
   PREPARED BY
   ============================================================ */
$prepared_by = '';

if (!empty($manifest['added_by'])) {
    $prepared_by = $manifest['added_by'];
}


/* ============================================================
   OPTIONAL EMPLOYEE NAME

   If employee_id contains a numeric ID and you later want
   employee name instead, that can be mapped separately.
   ============================================================ */

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>
    Manifest <?php echo mfv_h($manifest_no); ?>
</title>

<?php include "adminscripts.php"; ?>

<style>

/* ============================================================
   SCREEN
   ============================================================ */

.manifest-page-container {
    width: 100%;
}

.manifest-toolbar {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto 15px auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.manifest-document {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
    background: #ffffff;
    color: #111111;
    border: 1px solid #cccccc;
    padding: 25px 30px;
    box-sizing: border-box;
    font-family: Arial, Helvetica, sans-serif;
}


/* ============================================================
   HEADER
   ============================================================ */

.manifest-header-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.manifest-header-table td {
    border: 0;
    vertical-align: top;
    padding: 3px 5px;
}

.manifest-label-box {
    border: 2px solid #333333;
    width: 125px;
    padding: 20px 10px;
    text-align: center;
    font-size: 18px;
    font-weight: 700;
}

.company-title {
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    margin-bottom: 3px;
}

.company-subtitle {
    text-align: center;
    font-size: 12px;
    letter-spacing: 3px;
    font-weight: 600;
}

.company-address {
    font-size: 11px;
    line-height: 1.6;
}


/* ============================================================
   DETAILS
   ============================================================ */

.manifest-details {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    margin-bottom: 15px;
}

.manifest-details td {
    border: 0;
    padding: 4px 5px;
    font-size: 12px;
}

.detail-label {
    width: 105px;
    font-weight: 700;
}


/* ============================================================
   IMPORTANT:
   COMPLETELY NORMAL TABLE STRUCTURE
   No display:block
   No fixed tbody height
   No overflow
   No row clipping
   ============================================================ */

.manifest-items {
    width: 100%;
    border-collapse: collapse;
    border-spacing: 0;
    margin: 0;
    padding: 0;
    font-size: 12px;
}

.manifest-items thead th {
    padding: 8px 6px;
    border-top: 1px solid #555555;
    border-bottom: 1px solid #555555;
    background: #f7f7f7;
    font-weight: 700;
    text-align: left;
}

.manifest-items tbody td {
    padding: 9px 6px;
    border-bottom: 1px solid #dddddd;
    vertical-align: middle;
    background: #ffffff;
    color: #111111;
}

.manifest-items tbody tr {
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow: visible !important;
}

.manifest-items tbody {
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
}

.col-sr {
    width: 45px;
    text-align: center !important;
}

.col-awb {
    width: 180px;
}

.col-destination {
    width: auto;
}

.col-qty {
    width: 70px;
    text-align: right !important;
}

.col-weight {
    width: 100px;
    text-align: right !important;
}

.col-ref {
    width: 170px;
}

.awb-text {
    font-weight: 700;
}


/* ============================================================
   TOTAL
   ============================================================ */

.manifest-total-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    border-top: 1px solid #555555;
}

.manifest-total-table td {
    border: 0;
    padding: 10px 5px;
    font-size: 12px;
}

.total-center {
    text-align: center;
}

.total-right {
    text-align: right;
}


/* ============================================================
   SIGNATURE
   ============================================================ */

.signature-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 65px;
}

.signature-table td {
    border: 0;
    padding: 5px;
    font-size: 12px;
}

.signature-right {
    text-align: right;
}


/* ============================================================
   RESPONSIVE
   ============================================================ */

@media screen and (max-width: 800px) {

    .manifest-document {
        padding: 15px;
    }

    .manifest-toolbar {
        padding: 0 10px;
    }

    .manifest-items {
        font-size: 11px;
    }

}


/* ============================================================
   PRINT
   ============================================================ */

@media print {

    @page {
        size: A4 portrait;
        margin: 8mm;
    }

    body {
        background: #ffffff !important;
    }

    .manifest-toolbar,
    .navbar,
    .sidebar,
    .breadcrumb,
    footer,
    .scroll-to-top,
    .modal,
    .card-header {
        display: none !important;
    }

    .content-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
    }

    .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
    }

    .card {
        border: 0 !important;
        margin: 0 !important;
    }

    .card-body {
        padding: 0 !important;
    }

    .manifest-document {
        width: 100% !important;
        max-width: none !important;
        border: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .manifest-items {
        width: 100% !important;
    }

    .manifest-items thead {
        display: table-header-group !important;
    }

    .manifest-items tbody {
        display: table-row-group !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    .manifest-items tr {
        display: table-row !important;
        page-break-inside: avoid;
        break-inside: avoid;
        height: auto !important;
    }

    .manifest-items td,
    .manifest-items th {
        display: table-cell !important;
    }

}

</style>

</head>


<body class="fixed-nav sticky-footer bg-dark"
      id="page-top">

<?php include "leftpanel.php"; ?>


<div class="content-wrapper">

<div class="container-fluid">


<?php

$mainTitleLink = "operation_dashboard.php";
$mainTitle = "Operation Dashboard";

$subTitleLink =
    "operation_dashboard_records.php?view=manifest_created";

$subTitle = "Manifest View";

include "operation_breadcrumb.php";

?>


<div class="manifest-page-container">


<!-- ========================================================
     TOOLBAR
     ======================================================== -->

<div class="manifest-toolbar">

    <a href="operation_dashboard_records.php?view=manifest_created"
       class="btn btn-secondary">

        <i class="fa fa-arrow-left"></i>
        Back

    </a>


    <button type="button"
            class="btn btn-primary"
            onclick="window.print();">

        <i class="fa fa-print"></i>
        Print Manifest

    </button>

</div>



<div class="card mb-3">

<div class="card-header">

    <i class="fa fa-file-text-o"></i>

    Manifest:

    <strong>
        <?php echo mfv_h($manifest_no); ?>
    </strong>

</div>


<div class="card-body">


<div class="manifest-document">


<!-- ========================================================
     HEADER
     ======================================================== -->

<table class="manifest-header-table">

<tr>

<td style="width:160px;">

    <div class="manifest-label-box">
        MANIFEST
    </div>

</td>


<td>

    <div class="company-title">
        Eagle World Express
    </div>

    <div class="company-subtitle">
        LOGISTICS
    </div>

</td>


<td style="width:280px;">

    <div class="company-address">

        <strong>
            Eagle World Express
        </strong>

        <br>

        B-31, Giriraj Industrial Estate

        <br>

        Mahakali Caves Road,
        Andheri (East)

        <br>

        Mumbai - 400093

    </div>

</td>

</tr>

</table>



<!-- ========================================================
     MANIFEST DETAILS
     ======================================================== -->

<table class="manifest-details">

<tr>

<td class="detail-label">
    Manifest No:
</td>

<td>
    <strong>
        <?php echo mfv_h($manifest_no); ?>
    </strong>
</td>


<td class="detail-label">
    To Party:
</td>

<td>
    <?php echo mfv_h($to_party); ?>
</td>

</tr>


<tr>

<td class="detail-label">
    Date:
</td>

<td>
    <?php echo mfv_date($manifest_date); ?>
</td>


<td class="detail-label">
    Through:
</td>

<td>
    <?php echo mfv_h($through); ?>
</td>

</tr>


<tr>

<td></td>
<td></td>

<td class="detail-label">
    Mode:
</td>

<td>
    <?php echo mfv_h($mode); ?>
</td>

</tr>

</table>



<!-- ========================================================
     ITEM TABLE

     IMPORTANT:
     Each $items record produces exactly ONE <tr>.
     ======================================================== -->

<table class="manifest-items">

<thead>

<tr>

<th class="col-sr">
    Sr.
</th>

<th class="col-awb">
    AWB-No
</th>

<th class="col-destination">
    Destination
</th>

<th class="col-qty">
    Qty
</th>

<th class="col-weight">
    Weight
</th>

<th class="col-ref">
    Ref no
</th>

</tr>

</thead>


<tbody>

<?php if (empty($items)): ?>

<tr>

<td colspan="6"
    style="text-align:center;padding:25px;">

    No records found for this Manifest.

</td>

</tr>

<?php else: ?>


<?php
$sr = 1;

foreach ($items as $item):

    $awb =
        isset($item['awb_no'])
        ? trim((string)$item['awb_no'])
        : '';

    $destination =
        isset($item['destination'])
        ? trim((string)$item['destination'])
        : '';

    $quantity =
        isset($item['quantity'])
        ? $item['quantity']
        : 0;

    $weight =
        isset($item['actual_weight'])
        ? $item['actual_weight']
        : 0;

    $forwarding =
        isset($item['forwarding_no'])
        ? trim((string)$item['forwarding_no'])
        : '';
?>


<tr>

<td class="col-sr">

    <?php echo $sr; ?>

</td>


<td class="col-awb">

    <span class="awb-text">

        <?php
        echo $awb !== ''
            ? mfv_h($awb)
            : '-';
        ?>

    </span>

</td>


<td class="col-destination">

    <?php
    echo $destination !== ''
        ? mfv_h($destination)
        : '-';
    ?>

</td>


<td class="col-qty">

    <?php
    echo mfv_h($quantity);
    ?>

</td>


<td class="col-weight">

    <?php
    echo number_format(
        (float)$weight,
        3
    );
    ?>

</td>


<td class="col-ref">

    <?php
    echo $forwarding !== ''
        ? mfv_h($forwarding)
        : '-';
    ?>

</td>

</tr>


<?php
$sr++;

endforeach;
?>


<?php endif; ?>

</tbody>

</table>



<!-- ========================================================
     TOTALS
     ======================================================== -->

<table class="manifest-total-table">

<tr>

<td>

    Total Dockets:

    <strong>
        <?php echo $total_dockets; ?>
    </strong>

</td>


<td class="total-center">

    Total Qty:

    <strong>
        <?php echo mfv_h($total_qty); ?>
    </strong>

</td>


<td class="total-right">

    Total Weight:

    <strong>

        <?php
        echo number_format(
            $total_weight,
            3
        );
        ?>

        Kg

    </strong>

</td>

</tr>

</table>



<!-- ========================================================
     SIGNATURE
     ======================================================== -->

<table class="signature-table">

<tr>

<td>

    Prepared By:

    <strong>
        <?php echo mfv_h($prepared_by); ?>
    </strong>

</td>


<td class="signature-right">

    ______________________________

    <br><br>

    Authorized Signatory

</td>

</tr>

</table>


</div>

</div>

</div>


</div>

</div>

</div>


<?php include "adminfooter.php"; ?>

<a class="scroll-to-top rounded"
   href="#page-top">

    <i class="fa fa-angle-up"></i>

</a>

<?php include "logoutpopup.php"; ?>

<?php include "bottomscript.php"; ?>


</body>

</html>
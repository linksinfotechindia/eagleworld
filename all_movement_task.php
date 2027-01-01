<?php
include "db/mysql.php";
include "adminprotect.php";

// ==========================
// BASIC VARIABLES
// ==========================
$loginid     = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype       = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";
$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : "";

$tblName = "tbl_movement_details";

$id       = isset($_REQUEST['id']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['id'])) : "";
$custid   = isset($_REQUEST['custid']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['custid'])) : "";
$category = isset($_REQUEST['category']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['category'])) : "";

// ==========================
// SEARCH FILTERS
// ==========================
$filter_initiate_date              = isset($_GET['filter_initiate_date']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_initiate_date'])) : "";
$filter_initiated_by               = isset($_GET['filter_initiated_by']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_initiated_by'])) : "";
$filter_asset                      = isset($_GET['filter_asset']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_asset'])) : "";
$filter_awb                        = isset($_GET['filter_awb']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_awb'])) : "";
$filter_callid                     = isset($_GET['filter_callid']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_callid'])) : "";
$filter_customer                   = isset($_GET['filter_customer']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_customer'])) : "";
$filter_from                       = isset($_GET['filter_from']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_from'])) : "";
$filter_to                         = isset($_GET['filter_to']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_to'])) : "";
$filter_vendor                     = isset($_GET['filter_vendor']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_vendor'])) : "";
$filter_status                     = isset($_GET['filter_status']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_status'])) : "";
$filter_from_code                  = isset($_GET['filter_from_code']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_from_code'])) : "";
$filter_to_code                    = isset($_GET['filter_to_code']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_to_code'])) : "";
$filter_asset_serial               = isset($_GET['filter_asset_serial']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_asset_serial'])) : "";
$filter_pickup_confirmation_date   = isset($_GET['filter_pickup_confirmation_date']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_pickup_confirmation_date'])) : "";

// ==========================
// ACCESS FILTER
// ==========================
$assignedCustomerCondition = "";

if ($loginid != '1') {
    if ($user_clients != "") {
        $assignedCustomerCondition = " AND a.customer_id IN ($user_clients)";
    } else {
        $assignedCustomerCondition = " AND 1=0 ";
    }
}

// ==========================
// STATUS / CUSTOMER FILTERS
// ==========================
$wherecondition = "";

if ($id) {
    $wherecondition .= " AND a.current_status='" . $id . "' ";
} elseif ($category) {
    $wherecondition .= "
        AND a.current_status IN (
            SELECT statusname
            FROM status_master
            WHERE status_category='" . $category . "'
        )
    ";
}

$wherecondition1 = "";

if ($custid) {
    $wherecondition1 .= " AND a.customer_id='" . $custid . "' ";
}

// ==========================
// SEARCH CONDITIONS
// ==========================
$searchCondition = "";

if ($filter_initiate_date != "") {
    $searchCondition .= " AND DATE(a.initate_date)='$filter_initiate_date' ";
}

if ($filter_initiated_by != "") {
    $searchCondition .= " AND a.inititated_by LIKE '%$filter_initiated_by%' ";
}

if ($filter_awb != "") {
    $searchCondition .= " AND a.awb_no LIKE '%$filter_awb%' ";
}

if ($filter_callid != "") {
    $searchCondition .= " AND a.customer_call_id LIKE '%$filter_callid%' ";
}

if ($filter_customer != "") {
    $searchCondition .= "
        AND a.customer_id IN (
            SELECT id
            FROM customer_master
            WHERE customer_name LIKE '%$filter_customer%'
        )
    ";
}

if ($filter_asset != "") {
    $searchCondition .= "
        AND a.assets_type IN (
            SELECT id
            FROM asset_type_master
            WHERE asset_name LIKE '%$filter_asset%'
        )
    ";
}

if ($filter_from != "") {
    $searchCondition .= " AND a.pickup_from_branch_name LIKE '%$filter_from%' ";
}

if ($filter_to != "") {
    $searchCondition .= " AND a.to_branch_name LIKE '%$filter_to%' ";
}

if ($filter_vendor != "") {
    $searchCondition .= "
        AND a.pickup_vendor_name IN (
            SELECT id
            FROM vendor_master
            WHERE vendor_name LIKE '%$filter_vendor%'
        )
    ";
}

if ($filter_status != "") {
    $searchCondition .= " AND a.current_status LIKE '%$filter_status%' ";
}

if ($filter_from_code != "") {
    $searchCondition .= " AND a.pickup_from_branch_code LIKE '%$filter_from_code%' ";
}

if ($filter_to_code != "") {
    $searchCondition .= " AND a.to_branch_code LIKE '%$filter_to_code%' ";
}

if ($filter_asset_serial != "") {
    $searchCondition .= " AND a.asset_sr_no LIKE '%$filter_asset_serial%' ";
}

if ($filter_pickup_confirmation_date != "") {
    $searchCondition .= " AND DATE(a.pickup_confirmation_date_user)='$filter_pickup_confirmation_date' ";
}

// ==========================
// PAGINATION
// ==========================
$limit  = 20;
$page   = (isset($_GET['page']) && is_numeric($_GET['page']) && (int)$_GET['page'] > 0) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ==========================
// COUNT QUERY
// ==========================
$countSql = "
SELECT COUNT(*) AS total
FROM $tblName a
WHERE a.current_status IS NOT NULL
$wherecondition
$wherecondition1
$assignedCustomerCondition
$searchCondition
";

$countRes = mysqli_query($conn, $countSql);

if (!$countRes) {
    die("Count query failed: " . mysqli_error($conn));
}

$totalRow     = mysqli_fetch_assoc($countRes);
$totalRecords = isset($totalRow['total']) ? (int)$totalRow['total'] : 0;
$totalPages   = max(1, (int)ceil($totalRecords / $limit));

if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $limit;
}

// ==========================
// MAIN QUERY
// ==========================
$sql = "
SELECT
    a.*,
    (
        SELECT COUNT(*)
        FROM tbl_movement_details b
        WHERE DATE(b.initate_date)=DATE(a.initate_date)
          AND b.customer_id=a.customer_id
          AND b.pickup_from_branch_code=a.pickup_from_branch_code
          AND b.to_branch_code=a.to_branch_code
    ) AS movement_count
FROM $tblName a
WHERE a.current_status IS NOT NULL
$wherecondition
$wherecondition1
$assignedCustomerCondition
$searchCondition
ORDER BY a.Id DESC
LIMIT $offset,$limit
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Movement query failed: " . mysqli_error($conn));
}

// ==========================
// STATUS LIST
// ==========================
$statusList = array();
$sqlStatus = "
SELECT id,statusname,status_order
FROM status_master
ORDER BY status_order ASC
";
$resStatus = mysqli_query($conn, $sqlStatus);

while ($statusRow = mysqli_fetch_assoc($resStatus)) {
    $statusList[] = $statusRow;
}

// ==========================
// VENDOR LIST
// ==========================
$vendorList = array();
$sqlVendor = "
SELECT id,vendor_name
FROM vendor_master
ORDER BY vendor_name ASC
";
$resVendor = mysqli_query($conn, $sqlVendor);

while ($vendorRow = mysqli_fetch_assoc($resVendor)) {
    $vendorList[] = $vendorRow;
}

// ==========================
// EXPORT QUERY
// ==========================
$sqlExcel = "
SELECT
    a.*,
    (
        SELECT COUNT(*)
        FROM tbl_movement_details b
        WHERE DATE(b.initate_date)=DATE(a.initate_date)
          AND b.customer_id=a.customer_id
          AND b.pickup_from_branch_code=a.pickup_from_branch_code
          AND b.to_branch_code=a.to_branch_code
    ) AS movement_count
FROM $tblName a
WHERE a.current_status IS NOT NULL
$wherecondition
$wherecondition1
$assignedCustomerCondition
$searchCondition
ORDER BY a.Id DESC
";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>List Movements</title>
<?php include "adminscripts.php"; ?>

<style>
.table td,
.table th {
    padding: .30rem !important;
    font-size: 12px;
    vertical-align: middle;
}

.table thead th {
    white-space: nowrap;
}

.form-control-sm,
.btn-sm {
    font-size: 11px;
}

.pagination-container {
    padding: 10px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

.action-btn {
    min-width: 84px;
    border-radius: 8px;
    font-weight: 600;
}

/* Modal */
#movementUpdateModal .modal-dialog {
    max-width: 650px;
}

#movementUpdateModal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 24px 70px rgba(0,0,0,.30);
    transform: translateY(18px) scale(.98);
    opacity: 0;
    transition: all .25s ease;
}

#movementUpdateModal.show .modal-content {
    transform: translateY(0) scale(1);
    opacity: 1;
}

#movementUpdateModal .modal-header {
    border: 0;
    padding: 14px 18px;
    background: linear-gradient(135deg, #17345f, #0a68c7);
    color: #fff;
}

#movementUpdateModal .modal-title {
    font-weight: 700;
    margin-bottom: 2px;
    text-decoration: none !important;
}

#movementUpdateModal,
#movementUpdateModal *,
#movementUpdateModal *::before,
#movementUpdateModal *::after,
#movementUpdateModal a,
#movementUpdateModal label,
#movementUpdateModal span,
#movementUpdateModal div,
#movementUpdateModal p,
#movementUpdateModal h1,
#movementUpdateModal h2,
#movementUpdateModal h3,
#movementUpdateModal h4,
#movementUpdateModal h5,
#movementUpdateModal h6,
#movementUpdateModal small,
#movementUpdateModal option {
    text-decoration: none !important;
    text-underline-offset: 0 !important;
}

#movementUpdateModal .modal-body {
    padding: 15px;
    background: #f6f8fc;
    max-height: 70vh;
    overflow-y: auto;
}

#movementUpdateModal .modal-footer {
    padding: 12px 15px 15px;
    border: 0;
    background: #f6f8fc;
}

.modal-section {
    background: #fff;
    border: 1px solid #e2e8f1;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 10px;
}

#movementUpdateModal .form-group {
    margin-bottom: 11px;
}

#movementUpdateModal .form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #344767;
    margin-bottom: 5px;
}

#movementUpdateModal .form-control {
    min-height: 36px;
    border-radius: 9px;
    border: 1px solid #d7e0ed;
    box-shadow: none;
    font-size: 12px;
}

#movementUpdateModal select.form-control,
#movementUpdateModal select.form-control option {
    font-size: 11px !important;
}

#movementUpdateModal .form-control:focus {
    border-color: #0a68c7;
    box-shadow: 0 0 0 3px rgba(10,104,199,.12);
}

.status-extra-field {
    display: none;
}

.modal-action-btn {
    border-radius: 8px;
    font-weight: 600;
    padding: 7px 15px;
}

@media (max-width: 767px) {
    #movementUpdateModal .modal-dialog {
        margin: 10px;
    }
}
</style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
<div class="container-fluid">

<div class="card mb-3">
<div class="card-body">

<div class="table-responsive">

<form method="GET" id="searchForm">

<table class="table table-bordered" width="100%">

<tr class="bg-light">
<td>
<input type="date"
name="filter_initiate_date"
value="<?php echo htmlspecialchars($filter_initiate_date); ?>"
class="form-control form-control-sm"
onchange="autoSearch()">
</td>

<td>
<input type="text"
name="filter_awb"
value="<?php echo htmlspecialchars($filter_awb); ?>"
class="form-control form-control-sm"
placeholder="Search AWB"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_callid"
value="<?php echo htmlspecialchars($filter_callid); ?>"
class="form-control form-control-sm"
placeholder="Search Call ID"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_customer"
value="<?php echo htmlspecialchars($filter_customer); ?>"
class="form-control form-control-sm"
placeholder="Search Customer"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_initiated_by"
value="<?php echo htmlspecialchars($filter_initiated_by); ?>"
class="form-control form-control-sm"
placeholder="Initiated By"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_from_code"
value="<?php echo htmlspecialchars($filter_from_code); ?>"
class="form-control form-control-sm"
placeholder="From Code"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_from"
value="<?php echo htmlspecialchars($filter_from); ?>"
class="form-control form-control-sm"
placeholder="Search From"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_to_code"
value="<?php echo htmlspecialchars($filter_to_code); ?>"
class="form-control form-control-sm"
placeholder="To Code"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_to"
value="<?php echo htmlspecialchars($filter_to); ?>"
class="form-control form-control-sm"
placeholder="Search To"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_asset"
value="<?php echo htmlspecialchars($filter_asset); ?>"
class="form-control form-control-sm"
placeholder="Asset"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_asset_serial"
value="<?php echo htmlspecialchars($filter_asset_serial); ?>"
class="form-control form-control-sm"
placeholder="Asset SR No"
onkeyup="autoSearch()">
</td>

<td></td>
<td></td>

<td>
<input type="text"
name="filter_vendor"
value="<?php echo htmlspecialchars($filter_vendor); ?>"
class="form-control form-control-sm"
placeholder="Search Vendor"
onkeyup="autoSearch()">
</td>

<td>
<input type="text"
name="filter_status"
value="<?php echo htmlspecialchars($filter_status); ?>"
class="form-control form-control-sm"
placeholder="Search Status"
onkeyup="autoSearch()">
</td>

<td></td>

<td>
<input type="date"
name="filter_pickup_confirmation_date"
value="<?php echo htmlspecialchars($filter_pickup_confirmation_date); ?>"
class="form-control form-control-sm"
title="Pickup Confirmation Date"
onchange="autoSearch()">
</td>

<td></td>

<td>
<a href="all_movement_task.php" class="btn btn-secondary btn-sm">Reset</a>
</td>
</tr>

<thead>
<tr>
<th>Initiate Date</th>
<th>AWB No</th>
<th>Call ID</th>
<th>Customer</th>
<th>Initiated By</th>
<th>From Branch Code</th>
<th>From Branch City</th>
<th>To Branch Code</th>
<th>To Branch City</th>
<th>Asset</th>
<th>Asset Sr No</th>
<th>Qty</th>
<th>Pickup</th>
<th>Vendor</th>
<th>Status</th>
<th>Priority</th>
<th>Pickup Confirmation Date</th>
<th>Current Status Age</th>
<th>Action</th>
</tr>
</thead>

<tbody>
<?php while ($row = mysqli_fetch_assoc($result)) { ?>
<tr>

<td nowrap>
<?php
if (!empty($row['initate_date']) && $row['initate_date'] != '0000-00-00') {
    echo date('d-M-Y', strtotime($row['initate_date']));
}
?>
<br>
<?php echo htmlspecialchars($row['initiate_time']); ?>
</td>

<td nowrap>
<a href="view_movement_details_data.php?hdnId=<?php echo (int)$row['Id']; ?>" target="_blank">
<?php echo htmlspecialchars($row['awb_no']); ?>
</a>
</td>

<td><?php echo htmlspecialchars($row['customer_call_id']); ?></td>

<td nowrap><?php echo htmlspecialchars(getcustomername($conn, $row['customer_id'])); ?></td>

<td><?php echo htmlspecialchars($row['inititated_by']); ?></td>

<td nowrap><?php echo htmlspecialchars($row['pickup_from_branch_code']); ?></td>

<td nowrap><?php echo htmlspecialchars($row['pickup_from_branch_name']); ?></td>

<td nowrap><?php echo htmlspecialchars($row['to_branch_code']); ?></td>

<td nowrap><?php echo htmlspecialchars($row['to_branch_name']); ?></td>

<td nowrap><?php echo htmlspecialchars(getassetname($conn, $row['assets_type'])); ?></td>

<td nowrap><?php echo htmlspecialchars(strtoupper($row['asset_sr_no'])); ?></td>

<td><?php echo htmlspecialchars($row['asset_qty']); ?></td>

<td><?php echo (int)$row['movement_count']; ?></td>

<td nowrap><?php echo htmlspecialchars(getvendorname($conn, $row['pickup_vendor_name'])); ?></td>

<td nowrap><?php echo htmlspecialchars($row['current_status']); ?></td>

<td nowrap><?php echo htmlspecialchars($row['priority_type']); ?></td>

<td nowrap>
<?php
if (!empty($row['pickup_confirmation_date_user']) &&
    $row['pickup_confirmation_date_user'] != '0000-00-00' &&
    $row['pickup_confirmation_date_user'] != '0000-00-00 00:00:00') {
    echo date('d-M-Y', strtotime($row['pickup_confirmation_date_user']));
} else {
    echo "-";
}
?>
</td>

<td nowrap>
<?php
$statusAge = "";

if (!empty($row['current_status_date']) &&
    $row['current_status_date'] != '0000-00-00' &&
    $row['current_status_date'] != '0000-00-00 00:00:00') {

    try {
        $statusDate = new DateTime($row['current_status_date']);
        $today      = new DateTime();
        $statusAge  = $statusDate->diff($today)->days;
    } catch (Exception $e) {
        $statusAge = "";
    }
}

echo $statusAge;
?>
</td>

<td class="text-center">
<button type="button"
class="btn btn-primary btn-sm action-btn open-update-modal"

data-id="<?php echo (int)$row['Id']; ?>"
data-awb="<?php echo htmlspecialchars($row['awb_no'], ENT_QUOTES); ?>"
data-callid="<?php echo htmlspecialchars($row['customer_call_id'], ENT_QUOTES); ?>"

data-vendor-id="<?php echo htmlspecialchars($row['pickup_vendor_name'], ENT_QUOTES); ?>"

data-pickup-confirmation-date="<?php
echo (!empty($row['pickup_confirmation_date_user']) &&
      $row['pickup_confirmation_date_user'] != '0000-00-00' &&
      $row['pickup_confirmation_date_user'] != '0000-00-00 00:00:00')
      ? date('Y-m-d', strtotime($row['pickup_confirmation_date_user']))
      : '';
?>"

data-align-date="<?php
echo (!empty($row['pickup_vendor_align_date']) &&
      $row['pickup_vendor_align_date'] != '0000-00-00' &&
      $row['pickup_vendor_align_date'] != '0000-00-00 00:00:00')
      ? date('Y-m-d', strtotime($row['pickup_vendor_align_date']))
      : '';
?>"

data-forward-vendor-id="<?php echo htmlspecialchars($row['dispatched_through_vendor'], ENT_QUOTES); ?>"

data-forwarding-no="<?php echo htmlspecialchars($row['dispatched_through_vendor_fwd_awb_no'], ENT_QUOTES); ?>"

data-forwarding-date="<?php
echo (!empty($row['forwarding_date']) &&
      $row['forwarding_date'] != '0000-00-00' &&
      $row['forwarding_date'] != '0000-00-00 00:00:00')
      ? date('Y-m-d', strtotime($row['forwarding_date']))
      : '';
?>"

data-delivered-vendor-id="<?php
echo isset($row['delivered_vendor_id']) ? htmlspecialchars($row['delivered_vendor_id'], ENT_QUOTES) : '';
?>"

data-delivered-date="<?php
echo (!empty($row['delivered_date']) &&
      $row['delivered_date'] != '0000-00-00' &&
      $row['delivered_date'] != '0000-00-00 00:00:00')
      ? date('Y-m-d', strtotime($row['delivered_date']))
      : '';
?>"

data-pickup-date="<?php
echo (!empty($row['pickup_date']) &&
      $row['pickup_date'] != '0000-00-00' &&
      $row['pickup_date'] != '0000-00-00 00:00:00')
      ? date('Y-m-d', strtotime($row['pickup_date']))
      : '';
?>">

<i class="fa fa-edit"></i> Update
</button>
</td>

</tr>
<?php } ?>

<?php if ($totalRecords == 0) { ?>
<tr>
<td colspan="19" class="text-center text-muted">No records found.</td>
</tr>
<?php } ?>

</tbody>
</table>
</form>

</div>

<div class="pagination-container d-flex justify-content-between align-items-center">

<div>
<?php if ($totalRecords > 0) { ?>
Showing <?php echo ($offset + 1); ?>
to <?php echo min($offset + $limit, $totalRecords); ?>
of <?php echo $totalRecords; ?> entries
<?php } else { ?>
Showing 0 entries
<?php } ?>
</div>

<nav>
<ul class="pagination mb-0">

<li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, array('page' => max(1, $page - 1)))); ?>">
Previous
</a>
</li>

<?php
$start = max(1, $page - 2);
$end   = min($totalPages, $page + 2);

for ($i = $start; $i <= $end; $i++) {
?>
<li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, array('page' => $i))); ?>">
<?php echo $i; ?>
</a>
</li>
<?php } ?>

<li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, array('page' => min($totalPages, $page + 1)))); ?>">
Next
</a>
</li>

</ul>
</nav>
</div>

<div class="mt-3 text-center">
<form action="excel_list_movements_status.php" method="POST">
<input type="hidden" name="sqlquery" value="<?php echo htmlspecialchars($sqlExcel, ENT_QUOTES); ?>">
<input type="submit" value="Export To Excel" class="btn btn-success">
</form>
</div>

</div>
</div>
</div>

<?php include "bottomscript.php"; ?>

</div>

<!-- ========================== -->
<!-- SINGLE REUSABLE MODAL -->
<!-- ========================== -->
<div class="modal fade"
id="movementUpdateModal"
tabindex="-1"
role="dialog"
aria-labelledby="movementUpdateModalLabel"
aria-hidden="true">

<div class="modal-dialog modal-dialog-centered" role="document">
<div class="modal-content">

<form action="save_change_status.php"
method="POST"
id="movementUpdateForm">

<input type="hidden"
name="hidden_modal_id"
id="hidden_modal_id"
value="">

<input type="hidden"
name="return_url"
value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES); ?>">

<div class="modal-header">
<div>
<h5 class="modal-title" id="movementUpdateModalLabel">
Update Movement Status
</h5>
<small>
AWB: <span id="modal_awb">-</span>
&nbsp; | &nbsp;
Call ID: <span id="modal_callid">-</span>
</small>
</div>

<button type="button"
class="close text-white"
data-dismiss="modal"
aria-label="Close">
<span aria-hidden="true">&times;</span>
</button>
</div>

<div class="modal-body">

<div class="modal-section">
<div class="row">

<div class="col-md-6">
<div class="form-group">
<label>Status <span class="text-danger">*</span></label>

<select name="movement_status"
id="movement_status"
class="form-control"
required>

<option value="">Select Status</option>

<?php foreach ($statusList as $statusRow) { ?>
<option
value="<?php echo $statusRow['id'] . '|' . $statusRow['status_order']; ?>"
data-status-name="<?php echo htmlspecialchars($statusRow['statusname'], ENT_QUOTES); ?>">
<?php echo htmlspecialchars($statusRow['statusname']); ?>
</option>
<?php } ?>

</select>
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Status Remark <span class="text-danger">*</span></label>

<input type="text"
name="status_remarks"
id="status_remarks"
class="form-control"
placeholder="Enter status remark"
required>
</div>
</div>

</div>
</div>

<div class="modal-section" id="extraFieldsSection" style="display:none;">
<div class="row">

<div class="col-md-6 status-extra-field field-vendor">
<div class="form-group">
<label>Select Vendor</label>

<select name="vendor_id"
id="vendor_id"
class="form-control">

<option value="">Select Vendor Name</option>

<?php foreach ($vendorList as $vendorRow) { ?>
<option value="<?php echo $vendorRow['id']; ?>">
<?php echo htmlspecialchars($vendorRow['vendor_name']); ?>
</option>
<?php } ?>

</select>
</div>
</div>

<div class="col-md-6 status-extra-field field-pickup-confirmation">
<div class="form-group">
<label>Pickup Confirmation Date</label>

<input type="date"
name="pickup_confirmation_date"
id="pickup_confirmation_date"
class="form-control">
</div>
</div>

<div class="col-md-6 status-extra-field field-align-date">
<div class="form-group">
<label>Align Date</label>

<input type="date"
name="align_date"
id="align_date"
class="form-control">
</div>
</div>

<div class="col-md-6 status-extra-field field-forward-vendor">
<div class="form-group">
<label>Forward Through Vendor</label>

<select name="forwarding_vendor_id"
id="forwarding_vendor_id"
class="form-control">

<option value="">Select Vendor Name</option>

<?php foreach ($vendorList as $vendorRow) { ?>
<option value="<?php echo $vendorRow['id']; ?>">
<?php echo htmlspecialchars($vendorRow['vendor_name']); ?>
</option>
<?php } ?>

</select>
</div>
</div>

<div class="col-md-6 status-extra-field field-forwarding-no">
<div class="form-group">
<label>Forwarding No.</label>

<input type="text"
name="forwarding_no"
id="forwarding_no"
class="form-control"
placeholder="Enter forwarding number">
</div>
</div>

<div class="col-md-6 status-extra-field field-forwarding-date">
<div class="form-group">
<label>Forwarding Date</label>

<input type="date"
name="forwarding_date"
id="forwarding_date"
class="form-control">
</div>
</div>

<div class="col-md-6 status-extra-field field-delivered-vendor">
<div class="form-group">
<label>Delivered Vendor Name</label>

<select name="delivered_vendor_id"
id="delivered_vendor_id"
class="form-control">

<option value="">Select Delivered Vendor</option>

<?php foreach ($vendorList as $vendorRow) { ?>
<option value="<?php echo $vendorRow['id']; ?>">
<?php echo htmlspecialchars($vendorRow['vendor_name']); ?>
</option>
<?php } ?>

</select>
</div>
</div>

<div class="col-md-6 status-extra-field field-delivered-date">
<div class="form-group">
<label>Delivered Date</label>

<input type="date"
name="delivered_date"
id="delivered_date"
class="form-control">
</div>
</div>

<div class="col-md-6 status-extra-field field-pickup-date">
<div class="form-group">
<label>Pickup Date</label>

<input type="date"
name="pickup_date"
id="pickup_date"
class="form-control">
</div>
</div>

</div>
</div>

</div>

<div class="modal-footer">
<button type="button"
class="btn btn-light modal-action-btn"
data-dismiss="modal">
Cancel
</button>

<button type="submit"
name="btnSubmit"
class="btn btn-success modal-action-btn">
<i class="fa fa-check"></i> Save Update
</button>
</div>

</form>

</div>
</div>
</div>

<script>
let typingTimer;

function autoSearch()
{
    clearTimeout(typingTimer);

    typingTimer = setTimeout(function(){
        document.getElementById("searchForm").submit();
    }, 500);
}

function resetConditionalFields()
{
    $(".status-extra-field").hide();

    $(".status-extra-field input, .status-extra-field select")
        .prop("required", false);

    $("#extraFieldsSection").hide();
}

function showConditionalField(selector)
{
    $(selector).show();
    $("#extraFieldsSection").show();
}

function requireOnlyWhenBlank(selector)
{
    var field = $(selector);

    if ($.trim(field.val()) === "") {
        field.prop("required", true);
    } else {
        field.prop("required", false);
    }
}

$(document).on("click", ".open-update-modal", function(){

    var button = $(this);

    $("#movementUpdateForm")[0].reset();

    resetConditionalFields();

    $("#hidden_modal_id").val(button.data("id"));
    $("#modal_awb").text(button.data("awb") || "-");
    $("#modal_callid").text(button.data("callid") || "-");

    $("#vendor_id").val(String(button.data("vendor-id") || ""));
    $("#pickup_confirmation_date").val(button.attr("data-pickup-confirmation-date") || "");
    $("#align_date").val(button.attr("data-align-date") || "");

    $("#forwarding_vendor_id").val(String(button.data("forward-vendor-id") || ""));
    $("#forwarding_no").val(button.attr("data-forwarding-no") || "");
    $("#forwarding_date").val(button.attr("data-forwarding-date") || "");

    $("#delivered_vendor_id").val(String(button.data("delivered-vendor-id") || ""));
    $("#delivered_date").val(button.attr("data-delivered-date") || "");
    $("#pickup_date").val(button.attr("data-pickup-date") || "");

    $("#movementUpdateModal").modal("show");
});

$(document).on("change", "#movement_status", function(){

    resetConditionalFields();

    var selectedValue = $(this).val();

    if (!selectedValue) {
        return;
    }

    var selectedOption = $(this).find("option:selected");
    var statusId = String(selectedValue).split("|")[0];
    var statusName = $.trim(selectedOption.data("status-name") || selectedOption.text());
    var normalizedStatusName = statusName.toLowerCase().replace(/\s+/g, " ");

    if (normalizedStatusName === "need to align") {
        showConditionalField(".field-pickup-confirmation");
        showConditionalField(".field-align-date");

        requireOnlyWhenBlank("#pickup_confirmation_date");
        requireOnlyWhenBlank("#align_date");
        return;
    }

    if (statusId === "26") {
        showConditionalField(".field-vendor");
        showConditionalField(".field-pickup-confirmation");

        requireOnlyWhenBlank("#vendor_id");
        requireOnlyWhenBlank("#pickup_confirmation_date");
    }

    if (statusId === "27" || statusId === "29") {
        showConditionalField(".field-vendor");
        showConditionalField(".field-pickup-confirmation");
        showConditionalField(".field-align-date");

        requireOnlyWhenBlank("#vendor_id");
        requireOnlyWhenBlank("#pickup_confirmation_date");
        requireOnlyWhenBlank("#align_date");
    }

    if (statusId === "30") {
        showConditionalField(".field-pickup-date");
        requireOnlyWhenBlank("#pickup_date");
    }

    if (statusId === "31") {
        showConditionalField(".field-forward-vendor");
        showConditionalField(".field-forwarding-no");
        showConditionalField(".field-forwarding-date");
        showConditionalField(".field-pickup-date");

        requireOnlyWhenBlank("#forwarding_vendor_id");
        requireOnlyWhenBlank("#forwarding_no");
        requireOnlyWhenBlank("#forwarding_date");
        requireOnlyWhenBlank("#pickup_date");
    }

    var deliveredStatusNames = [
        "delivered",
        "delivered but required delivery proof",
        "delivered_confirm on call",
        "delivered_confirm on pod/drs",
        "delivered_mail 1",
        "delivered_mail 2",
        "delivered_final remainder",
        "delivered_online status",
		"Delivered_Confirm On Whatsapp"
    ];

    if (deliveredStatusNames.indexOf(normalizedStatusName) !== -1) {
        showConditionalField(".field-delivered-vendor");
        showConditionalField(".field-delivered-date");

        requireOnlyWhenBlank("#delivered_vendor_id");
        requireOnlyWhenBlank("#delivered_date");
    }
});

$("#movementUpdateModal").on("hidden.bs.modal", function(){

    $("#movementUpdateForm")[0].reset();

    $("#hidden_modal_id").val("");
    $("#modal_awb").text("-");
    $("#modal_callid").text("-");

    resetConditionalFields();
});
</script>

</body>
</html>

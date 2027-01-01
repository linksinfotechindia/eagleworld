<?php 
include "db/mysql.php";
include "adminprotect.php";

// ==========================
// BASIC VARIABLES
// ==========================
$loginid      = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype        = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";
$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : "";

$tblName      = "tbl_outbound_cs_data"; 
$msg          = isset($_GET['msg']) ? mysqli_real_escape_string($conn, $_GET['msg']) : "";

// ==========================
// SEARCH FILTERS
// ==========================
$filter_awb      = isset($_GET['filter_awb']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_awb'])) : "";
$filter_callid   = isset($_GET['filter_callid']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_callid'])) : "";
$filter_customer = isset($_GET['filter_customer']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_customer'])) : "";
$filter_from     = isset($_GET['filter_from']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_from'])) : "";
$filter_to       = isset($_GET['filter_to']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_to'])) : "";
$filter_status   = isset($_GET['filter_status']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_status'])) : "";

$filter_contact_person = isset($_GET['filter_contact_person']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_contact_person'])) : "";
$filter_contact_number = isset($_GET['filter_contact_number']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_contact_number'])) : "";
$filter_state          = isset($_GET['filter_state']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_state'])) : "";
$filter_pin            = isset($_GET['filter_pin']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_pin'])) : "";

$filter_vendor        = isset($_GET['filter_vendor']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_vendor'])) : "";
$filter_branch_code   = isset($_GET['filter_branch_code']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_branch_code'])) : "";
$filter_mode          = isset($_GET['filter_mode']) ? trim(mysqli_real_escape_string($conn,$_GET['filter_mode'])) : "";

// ==========================
// ASSIGNED CUSTOMER FILTER
// ==========================
$assignedCustomerCondition = "";
if($loginid != '1' && $user_clients != "") {
    $assignedCustomerCondition = " AND cs.added_by IN ($user_clients)";
}

// ==========================
// SEARCH CONDITIONS
// ==========================
$searchCondition = "";

if($filter_awb != "")              { $searchCondition .= " AND cs.awb_no LIKE '%$filter_awb%' "; }
if($filter_callid != "")           { $searchCondition .= " AND cm.challan_no LIKE '%$filter_callid%' "; }
if($filter_customer != "")         { $searchCondition .= " AND cm.company_name LIKE '%$filter_customer%' "; }
if($filter_from != "")             { $searchCondition .= " AND cs.forwarding_no LIKE '%$filter_from%' "; }
if($filter_status != "")           { $searchCondition .= " AND cm.movement_status LIKE '%$filter_status%' "; }

if($filter_contact_person != "")   { $searchCondition .= " AND cm.contact_person_name LIKE '%$filter_contact_person%' "; }
if($filter_contact_number != "")   { $searchCondition .= " AND cm.contact_number LIKE '%$filter_contact_number%' "; }
if($filter_state != "")            { $searchCondition .= " AND cm.state LIKE '%$filter_state%' "; }
if($filter_pin != "")              { $searchCondition .= " AND cm.pin_code LIKE '%$filter_pin%' "; }

if($filter_vendor != "")
{
    $searchCondition .= " AND (
        CAST(cm.dispatched_through_vendor AS CHAR) LIKE '%$filter_vendor%'
        OR md.pickup_vendor_name LIKE '%$filter_vendor%'
    ) ";
}

if($filter_branch_code != "")
{
    $searchCondition .= " AND cm.branch_code LIKE '%$filter_branch_code%' ";
}

if($filter_mode != "")
{
    $searchCondition .= " AND cs.mode LIKE '%$filter_mode%' ";
}

$searchCondition .= " AND cs.isdeleted='0' ";

// ==========================
// PAGINATION
// ==========================
$limit  = 20;
$page   = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ==========================
// COUNT QUERY
// ==========================
$countSql = "
    SELECT COUNT(*) as total
    FROM $tblName cs
    LEFT JOIN lp_cartridge_movements cm ON cs.awb_no = cm.awb_no
    WHERE cs.id IS NOT NULL 
    $assignedCustomerCondition 
    $searchCondition
";
$countRes     = mysqli_query($conn, $countSql);
$totalRow     = mysqli_fetch_assoc($countRes);
$totalRecords = $totalRow['total'] ?? 0;
$totalPages   = ceil($totalRecords / $limit);

// ==========================
// SELECT SQL (REQUESTED FIELDS ONLY)
// ==========================
$sql = "
    SELECT 
    cs.id as cs_id,
    cs.awb_no,
    cs.shipment_date,
    cs.forwarding_no,
    cs.mode,
    cs.pcs,

    COALESCE(cm.challan_no, md.customer_call_id) AS challan_no,

    COALESCE(cm.dispatched_date, md.dispatched_date, md.delivered_date) AS dispatched_date,

    COALESCE(cm.dispatched_through_vendor, md.pickup_vendor_name) AS vendor_name,

    COALESCE(cm.company_name, md.customer_name) AS company_name,

    COALESCE(cm.branch_code, md.pickup_from_branch_code) AS branch_code,

    COALESCE(cm.state, md.to_branch_state) AS state,

    COALESCE(cm.pin_code, md.to_branch_pincode) AS pin_code,
	
	COALESCE(cm.contact_person_name,'') AS contact_person_name,

	COALESCE(cm.contact_number,'') AS contact_number,

    COALESCE(cm.item_description, md.assets_type) AS item_description,

    COALESCE(cm.qty, md.asset_qty) AS qty,

    COALESCE(cm.movement_status, md.current_status) AS movement_status,

    COALESCE(cm.current_status_date, md.current_status_date) AS current_status_date,

    md.asset_qty AS md_asset_qty,
    md.current_status AS md_status,
    md.current_status_date AS md_status_date,
    md.movement_category AS md_movement_category

FROM tbl_outbound_cs_data cs

LEFT JOIN lp_cartridge_movements cm 
    ON cs.awb_no = cm.awb_no

LEFT JOIN tbl_movement_details md 
    ON cs.awb_no = md.awb_no

WHERE cs.id IS NOT NULL
$assignedCustomerCondition
$searchCondition

ORDER BY cs.id DESC
    LIMIT $offset, $limit
";

//echo $sql;

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage CS Matrix</title>
<?php include "adminscripts.php"; ?>

<style>
.table td, .table th {
    padding: 0.40rem !important;
    font-size: 11px;
    vertical-align: middle;
}
.pagination-container {
    padding: 10px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
}
.form-control-sm {
    font-size: 11px;
    padding: 2px 4px;
    height: calc(1.8125rem + 2px);
}
.data-block {
    line-height: 1.5;
}
.data-label {
    font-weight: 600;
    color: #6c757d;
}
</style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
<div class="container-fluid">
<div class="card mb-3">
<div class="card-body">

<?php if($msg == "success"){ ?>
    <div class="alert alert-success py-2">Operational changes updated successfully.</div>
<?php } ?>

<div class="table-responsive">
<form method="GET" id="searchForm">
<table class="table table-bordered" width="100%">
<tr class="bg-light">

<td>
<input type="text" name="filter_awb"
value="<?php echo htmlspecialchars($filter_awb); ?>"
class="form-control form-control-sm"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_callid"
value="<?php echo htmlspecialchars($filter_callid); ?>"
class="form-control form-control-sm"
onkeyup="autoSearch()">
</td>

<td></td>

<td>
<input type="text" name="filter_from"
value="<?php echo htmlspecialchars($filter_from); ?>"
class="form-control form-control-sm"
onkeyup="autoSearch()">
</td>

<td></td>

<td>
<input type="text" name="filter_vendor"
value="<?php echo htmlspecialchars($filter_vendor); ?>"
class="form-control form-control-sm"
placeholder="Vendor"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_customer"
value="<?php echo htmlspecialchars($filter_customer); ?>"
class="form-control form-control-sm"
placeholder="Company"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_branch_code"
value="<?php echo htmlspecialchars($filter_branch_code); ?>"
class="form-control form-control-sm"
placeholder="Branch"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_contact_person"
value="<?php echo htmlspecialchars($filter_contact_person); ?>"
class="form-control form-control-sm"
placeholder="Contact Person"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_contact_number"
value="<?php echo htmlspecialchars($filter_contact_number); ?>"
class="form-control form-control-sm"
placeholder="Contact No"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_state"
value="<?php echo htmlspecialchars($filter_state); ?>"
class="form-control form-control-sm"
placeholder="State"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_pin"
value="<?php echo htmlspecialchars($filter_pin); ?>"
class="form-control form-control-sm"
placeholder="Pin"
onkeyup="autoSearch()">
</td>

<td>
<input type="text" name="filter_mode"
value="<?php echo htmlspecialchars($filter_mode); ?>"
class="form-control form-control-sm"
placeholder="Mode"
onkeyup="autoSearch()">
</td>

<td></td>
<td></td>

<td>
<input type="text" name="filter_status"
value="<?php echo htmlspecialchars($filter_status); ?>"
class="form-control form-control-sm"
placeholder="Status"
onkeyup="autoSearch()">
</td>

<td></td>

<td>
<a href="manage_cs_data.php"
class="btn btn-secondary btn-sm">
Reset
</a>
</td>

</tr>

<thead>
    <tr class="bg-secondary text-white">

<th nowrap>AWB No</th>
<th nowrap>Challan No</th>
<th nowrap>Shipment Date</th>
<th nowrap>Forwarding No</th>
<th nowrap>Dispatch Date</th>
<th nowrap>Vendor Name</th>
<th nowrap>Company Name</th>
<th nowrap>Branch Code</th>
<th nowrap>Contact Person</th>
<th nowrap>Contact Number</th>
<th nowrap>State</th>
<th nowrap>Pin Code</th>
<th nowrap>Mode</th>
<th nowrap>Qty</th>
<th nowrap>Item Description</th>
<th nowrap>Current Status</th>
<th nowrap>Status Date</th>
<th width="680px" nowrap>Update Operations</th>

</tr>
</thead>

<tbody>

<?php 
if(mysqli_num_rows($result) > 0) {

    while($row = mysqli_fetch_array($result)) {

        $useCM = !empty($row['challan_no']);
?>

<tr>

<!-- AWB -->
<td>
<a href="view_cs_awb_details.php?awb_no=<?php echo urlencode($row['awb_no']); ?>" target="_blank">
    <?php echo htmlspecialchars($row['awb_no']); ?>
</a>
</td>

<!-- Challan -->
<td>
<?php 
echo $useCM 
    ? htmlspecialchars($row['challan_no'] ?? 'N/A')
    : htmlspecialchars($row['md_status'] ?? 'N/A');
?>
</td>

<!-- Shipment Date -->
<td>
<?php echo !empty($row['shipment_date']) ? date('d-M-Y', strtotime($row['shipment_date'])) : 'N/A'; ?>
</td>

<!-- Forwarding -->
<td><?php echo htmlspecialchars($row['forwarding_no'] ?? 'N/A'); ?></td>

<!-- Dispatch Date -->
<td>
<?php 
$date = $useCM ? $row['dispatched_date'] : $row['md_status_date'];
echo !empty($date) ? date('d-M-Y', strtotime($date)) : 'N/A';
?>
</td>

<!-- Vendor -->
<td>
<?php 
echo $useCM 
    ? htmlspecialchars($row['vendor_name'] ?? 'N/A')
    : htmlspecialchars($row['customer_name'] ?? 'N/A');
?>
</td>

<!-- Company -->
<td><?php echo htmlspecialchars($row['company_name'] ?? 'N/A'); ?></td>

<!-- Branch -->
<td><?php echo htmlspecialchars($row['branch_code'] ?? 'N/A'); ?></td>

<!-- State Pin -->
<td>
<?php echo htmlspecialchars($row['contact_person_name'] ?? ''); ?>
</td>

<td>
<?php echo htmlspecialchars($row['contact_number'] ?? ''); ?>
</td>

<td>
<?php echo htmlspecialchars($row['state'] ?? 'N/A'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['pin_code'] ?? 'N/A'); ?>
</td>

<!-- Mode -->
<td><?php echo htmlspecialchars($row['mode'] ?? 'N/A'); ?></td>

<!-- Qty -->
<td>
<?php echo $row['qty'] ?? $row['md_asset_qty'] ?? 0; ?>
</td>

<!-- Item -->
<td>
<?php echo htmlspecialchars($row['item_description'] ?? $row['movement_category'] ?? 'N/A'); ?>
</td>

<!-- Status -->
<td>
<span class="badge badge-info">
<?php echo $row['movement_status'] ?? $row['md_status'] ?? 'N/A'; ?>
</span>
</td>

<!-- Status Date -->
<td>
<?php 
$date = $row['current_status_date'] ?? $row['md_status_date'];
echo !empty($date) ? date('d-M-Y', strtotime($date)) : 'N/A';
?>
</td>
</form>
<td style="min-width: 560px; width: 560px; white-space: nowrap; vertical-align: middle;">
    <form action="save_complaint.php" method="POST"
          style="display: inline-block; white-space: nowrap; margin: 0; padding: 0; vertical-align: middle;">

	<input type="hidden" name="awb_no" value="<?php echo htmlspecialchars($row['awb_no']); ?>">
	<input type="hidden" name="forwarding_no" value="<?php echo htmlspecialchars($row['forwarding_no'] ?? 'N/A'); ?>">
		
	
        <select name="status"
            style="display: inline-block; width: 95px; font-size: 11px; vertical-align: middle;"
            class="form-control form-control-sm mr-1">
            <option value="">Status</option>
            <option value="Pending">Pending</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
            <option value="Closed">Closed</option>
        </select>

        <select name="sub_status"
            style="display: inline-block; width: 105px; font-size: 11px; vertical-align: middle;"
            class="form-control form-control-sm mr-1">
            <option value="">Sub</option>
            <option value="Call Pending">Call Pending</option>
            <option value="Follow Up">Follow Up</option>
            <option value="Complaint Raised">Complaint Raised</option>
        </select>

        <input type="text" name="complaint_id"
            style="display: inline-block; width: 90px; font-size: 11px; vertical-align: middle;"
            class="form-control form-control-sm mr-1"
            placeholder="CID">

        <input type="date" name="complaint_date"
            style="display: inline-block; width: 125px; font-size: 11px; vertical-align: middle;"
            class="form-control form-control-sm mr-1">

        <input type="text" name="remark"
            style="display: inline-block; width: 110px; font-size: 11px; vertical-align: middle;"
            class="form-control form-control-sm mr-1"
            placeholder="Remark">

        <button type="submit"
            style="display: inline-block; font-size: 11px; padding: 3px 8px; white-space: nowrap; vertical-align: middle;"
            class="btn btn-success btn-sm">
            Save
        </button>

    </form>
</td>

</tr>

<?php 
    }
} else {
?>
<tr>
<td colspan="18" class="text-center text-danger font-weight-bold">
No records found
</td>
</tr>
<?php } ?>

</tbody>
</table>

</div>

<!-- PAGINATION INTERFACE -->
<div class="pagination-container d-flex justify-content-between align-items-center">
    <div>Showing <?php echo $totalRecords > 0 ? ($offset + 1) : 0; ?> to <?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?> entries</div>
    <nav>
        <ul class="pagination mb-0">
            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
            </li>
            <?php
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);
            for($i = $start; $i <= $end; $i++):
            ?>
            <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>

</div>
</div>
</div>
<?php include "bottomscript.php"; ?>
</div>

<script>
let typingTimer;
function autoSearch() {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(function(){
        document.getElementById("searchForm").submit();
    }, 500);
}

function toggleEddField(statusValue, targetBlockId) {
    var rawId = statusValue.split("|")[0]; 
    if (rawId === "31") {
        $("#" + targetBlockId).slideDown(200);
    } else {
        $("#" + targetBlockId).slideUp(200);
    }
}
</script>
</body>
</html>
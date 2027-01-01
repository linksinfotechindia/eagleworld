<?php 
include "db/mysql.php";
include "adminprotect.php";

// Basic Security & Variable Initialization
$loginid = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";
$tblName = "tbl_movement_details";

// Capture Drill-down Parameters from Dashboard
$vid = isset($_REQUEST['vid']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['vid'])) : "";
$type = isset($_REQUEST['type']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['type'])) : "";
$days_dashboard = isset($_REQUEST['days_db']) ? mysqli_real_escape_string($conn, $_REQUEST['days_db']) : "";

$wherecondition = "";

/**
 * 1. Logic to filter by Vendor and Category Type
 */

/* 
if ($vid && $type) {
    
    if ($type == 'align') {
        $wherecondition = " 
        AND pickup_vendor_name = '$vid' 
        AND current_status in ('Aligned vendor For pickup','Re-Aligned vendor For pickup') ";
    } 
    
    elseif ($type == 'dispatch') {
        $wherecondition = " 
        AND pickup_vendor_name = '$vid' 
        AND current_status = 'PENDING FOR DISPATCH'";
    } 
    
    elseif ($type == 'transit') {
        $wherecondition = " 
        AND dispatched_through_vendor = '$vid' 
        AND current_status = 'Intransit' ";
    }
}
*/


if ($vid && $type) {

    if ($type == 'align') {

        $wherecondition = "
        AND pickup_vendor_name = '$vid'
        AND current_status in ('Aligned vendor For pickup','Re-Aligned vendor For pickup')
        ";
    }

    elseif ($type == 'dispatch') {

        $wherecondition = "
        AND pickup_vendor_name = '$vid'
        AND current_status = 'PENDING FOR DISPATCH'
        ";
    }

    elseif ($type == 'transit') {

        $wherecondition = "
        AND dispatched_through_vendor = '$vid'
        AND current_status = 'Intransit'
        ";
    }

    elseif ($type == 'all') {

        $wherecondition = "
        AND
        (
            (
                pickup_vendor_name = '$vid'
                AND current_status in ('Aligned vendor For pickup','Re-Aligned vendor For pickup')
            )

            OR

            (
                pickup_vendor_name = '$vid'
                AND current_status = 'PENDING FOR DISPATCH'
            )

            OR

            (
                dispatched_through_vendor = '$vid'
                AND current_status = 'Intransit'
            )
        )
        ";
    }
}






/**
 * 2. Aging Filter Logic
 */
$wherecondition2 = "";

if($days_dashboard !== "") {

    if ($days_dashboard == 'all') { 
        
        $wherecondition2 = ""; 
    
    } 
    
    elseif (in_array($days_dashboard, [1,2,3,4,5])) { 
        
        $op = ($days_dashboard == 1) ? "<=" : "=";
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) $op $days_dashboard "; 
    } 
    
    elseif ($days_dashboard == 6) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) BETWEEN 6 AND 7 "; 
    } 
    
    elseif ($days_dashboard == 8) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) BETWEEN 8 AND 10 "; 
    } 
    
    elseif ($days_dashboard == 11) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) BETWEEN 11 AND 15 "; 
    } 
    
    elseif ($days_dashboard == 16) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) BETWEEN 16 AND 30 "; 
    } 
    
    elseif ($days_dashboard == 31) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) BETWEEN 31 AND 90 "; 
    } 
    
    elseif ($days_dashboard == 91) { 
        
        $wherecondition2 = " 
        AND DATEDIFF(CURDATE(), initate_date) > 90 "; 
    }
}

// --- PAGINATION LOGIC ---

$limit = 20;

$page = (isset($_GET['page']) && is_numeric($_GET['page'])) 
? (int)$_GET['page'] 
: 1;

$offset = ($page - 1) * $limit;

// GET TOTAL COUNT

$countSql = "
SELECT COUNT(*) as total 
FROM $tblName 
WHERE 1=1 
$wherecondition 
$wherecondition2
";

$countRes = mysqli_query($conn, $countSql);

$totalRow = mysqli_fetch_assoc($countRes);

$totalRecords = $totalRow['total'];

$totalPages = ceil($totalRecords / $limit);

// FINAL FETCH QUERY

$sql = "
SELECT * 
FROM $tblName 
WHERE 1=1 
$wherecondition 
$wherecondition2 
ORDER BY id DESC 
LIMIT $offset, $limit
";

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">

<title>Vendor Movement List - <?php echo $type; ?></title>

<?php include "adminscripts.php";?>

<style>

.table td,
.table th{
    padding:0.30rem !important;
    font-size:12px;
    vertical-align:middle;
}

.pagination-container{
    padding:10px;
    background:#f8f9fa;
    border-top:1px solid #dee2e6;
}

.filter-row{
    background:#f1f4f9;
}

.form-control-sm{
    font-size:11px;
}

.btn-sm{
    font-size:11px;
}

.table td form{
    margin:0;
}

</style>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php";?>

<div class="content-wrapper">

<div class="container-fluid">

<div class="card mb-3">

<div class="card-header">

<?php
$vendor_name = "";

if($vid != "")
{
    $vendor_name = getvendorname($conn,$vid);
}
?>

<i class="fa fa-table"></i>

Movement List:
<strong><?php echo strtoupper($type); ?></strong>

| Vendor :
<strong><?php echo $vendor_name; ?></strong>

(
<?php echo $days_dashboard == 'all' ? 'All Days' : 'Aging: '.$days_dashboard.' Days'; ?>
)

</div>



<div class="card-body">

<div class="table-responsive">

<table class="table table-bordered table-hover" width="100%" cellspacing="0">

<thead>

<tr class="filter-row">

<td></td>

<td></td>

<td>
<input type="text"
id="filter_awb"
class="form-control form-control-sm"
onkeyup="realTimeFilter()"
placeholder="AWB...">
</td>

<td>
<input type="text"
id="filter_callid"
class="form-control form-control-sm"
onkeyup="realTimeFilter()"
placeholder="Call ID...">
</td>

<td>
<input type="text"
id="filter_customer"
class="form-control form-control-sm"
onkeyup="realTimeFilter()"
placeholder="Customer...">
</td>

<td></td>

<td>
<input type="text"
id="filter_from"
class="form-control form-control-sm"
onkeyup="realTimeFilter()"
placeholder="From...">
</td>

<td>
<input type="text"
id="filter_to"
class="form-control form-control-sm"
onkeyup="realTimeFilter()"
placeholder="To...">
</td>

<td></td>

<td></td>

<td></td>

<td></td>

</tr>

<tr>

<th>Initiate Date</th>
<th>AWB No</th>
<th>Call ID</th>
<th>Customer Name</th>
<th>Initiated By</th>
<th>From Branch</th>
<th>To Branch</th>
<th>Asset Type</th>
<th>Qty</th>
<th>Current Status</th>
<th width="260">Update Status</th>

</tr>

</thead>

<tbody id="movementTableBody">

<?php if(mysqli_num_rows($result) > 0): ?>

<?php while($row = mysqli_fetch_array($result)){ ?>

<tr>

<td nowrap>

<?php echo date('d-M-Y', strtotime($row['initate_date']));?>

<br>

<?php echo $row['initiate_time']; ?>

</td>

<td nowrap>

<a href="view_movement_details_data.php?hdnId=<?php echo $row['Id']; ?>"
target="_blank">

<?php echo $row['awb_no']; ?>

</a>

</td>

<td>
<?php echo $row['customer_call_id'];?>
</td>

<td nowrap>
<?php echo getcustomername($conn,$row['customer_id']);?>
</td>

<td>
<?php echo $row['inititated_by'];?>
</td>

<td nowrap>
<?php echo $row['pickup_from_branch_name'];?>
</td>

<td nowrap>
<?php echo $row['to_branch_name'];?>
</td>

<td nowrap>
<?php echo getassetname($conn,$row['assets_type']);?>
</td>

<td>
<?php echo $row['asset_qty'];?>
</td>

<td nowrap>

<span class="badge badge-secondary">

<?php echo $row['current_status'];?>

</span>

</td>

<td style="min-width:250px;">

<form action="save_change_status.php" method="POST">

<input type="hidden"
name="hidden_modal_id"
value="<?php echo $row['Id']; ?>">

<div style="margin-bottom:5px;">

<select name="movement_status"
class="form-control form-control-sm"
required
onchange="getDisplayHiddenField(this.value)">

<option value="">Select Status</option>

<?php
$sqlstatus = "SELECT * FROM status_master ORDER BY status_order ASC";
$resstatus = mysqli_query($conn,$sqlstatus);

while($rstatus = mysqli_fetch_array($resstatus)){
?>

<option value="<?php echo $rstatus['id']; ?>|<?php echo $rstatus['status_order']; ?>">

<?php echo $rstatus['statusname']; ?>

</option>

<?php } ?>

</select>

</div>

<div style="margin-bottom:5px;">

<input type="text"
name="status_remarks"
class="form-control form-control-sm"
placeholder="Remark"
required>

</div>

<table border="0">

<tr id="hideRow" style="display:none;">
<td style="text-align:left;">

Select Vendor <br>

<?php
$sqlheader = "SELECT * FROM vendor_master ";
$resheader = mysqli_query($conn,$sqlheader);
?>

<select name="vendor_id"
id="vendor_id"
class="form-control form-control-sm">

<option value="">Select Vendor Name</option>

<?php while($rheader = mysqli_fetch_array($resheader)){?>

<option value="<?=$rheader['id']?>">

<?=$rheader['vendor_name']?>

</option>

<?php } ?>

</select>

</td>
</tr>

<tr id="hideRow1" style="display:none;">

<td style="text-align:left;">

Pickup Confirmation Date <br>

<input type="date"
name="pickup_confirmation_date"
class="form-control form-control-sm"
value="<?php echo date("Y-m-d");?>" />

</td>

</tr>

<tr id="hideRow1a" style="display:none;">

<td style="text-align:left;">

Align Date <br>

<input type="date"
name="align_date"
class="form-control form-control-sm" />

</td>

</tr>

<tr id="hideRow2" style="display:none;">

<td style="text-align:left;">

Forward Through Vendor <br>

<?php
$sqlheader = "SELECT * FROM vendor_master ";
$resheader = mysqli_query($conn,$sqlheader);
?>

<select name="forwarding_vendor_id"
id="forwarding_vendor_id"
class="form-control form-control-sm">

<option value="">Select Vendor Name</option>

<?php while($rheader = mysqli_fetch_array($resheader)){?>

<option value="<?=$rheader['id']?>">

<?=$rheader['vendor_name']?>

</option>

<?php } ?>

</select>

</td>

</tr>

<tr id="hideRow3" style="display:none;">

<td style="text-align:left;">

Forwarding No <br>

<input type="text"
name="forwarding_no"
class="form-control form-control-sm" />

</td>

</tr>

<tr id="hideRow4" style="display:none;">

<td style="text-align:left;">

Forwarding Date <br>

<input type="date"
name="forwarding_date"
class="form-control form-control-sm"
value="<?php echo date("Y-m-d");?>" />

</td>

</tr>

<tr id="hideRow5" style="display:none;">

<td style="text-align:left;">

Delivered Date <br>

<input type="date"
name="delivered_date"
class="form-control form-control-sm" />

</td>

</tr>

<tr id="hideRow6" style="display:none;">

<td style="text-align:left;">

Pickup Date <br>

<input type="text"
name="pickup_date"
placeholder="YYYY-MM-DD"
class="form-control form-control-sm" />

</td>

</tr>

</table>

<button type="submit"
name="btnSubmit"
class="btn btn-success btn-sm btn-block"
style="width:100px !important;">

Update

</button>

</form>

</td>

</tr>

<?php } ?>

<?php else: ?>

<tr>

<td colspan="11" class="text-center">

No records found for this selection.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<!-- Pagination -->

<div class="pagination-container d-flex justify-content-between align-items-center">

<div>

Showing
<?php echo ($offset + 1); ?>

to

<?php echo min($offset + $limit, $totalRecords); ?>

of

<?php echo $totalRecords; ?>

</div>

<nav>

<ul class="pagination mb-0">

<li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">

<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">

Previous

</a>

</li>

<?php 

$start = max(1, $page - 2);
$end = min($totalPages, $page + 2);

for($i=$start; $i<=$end; $i++): 

?>

<li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">

<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">

<?php echo $i; ?>

</a>

</li>

<?php endfor; ?>

<li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">

<a class="page-link"
href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">

Next

</a>

</li>

</ul>

</nav>

</div>

<!-- Export -->

<div class="mt-3 text-center">

<?php

$exportSql = "
SELECT *
FROM $tblName
WHERE 1=1
$wherecondition
$wherecondition2
ORDER BY id DESC
";

?>

<form action="excel_list_movements_status.php" method="POST">

<input type="hidden"
name="sqlquery"
value="<?php echo htmlspecialchars($exportSql); ?>">

<input type="submit"
value="Export To Excel"
class="btn btn-success">

</form>

</div>

</div>

</div>

</div>

<?php include "adminfooter.php";?>

</div>

<script>

function realTimeFilter()
{
    let awb = document.getElementById('filter_awb').value.toUpperCase();
    let callid = document.getElementById('filter_callid').value.toUpperCase();
    let customer = document.getElementById('filter_customer').value.toUpperCase();
    let fromBranch = document.getElementById('filter_from').value.toUpperCase();
    let toBranch = document.getElementById('filter_to').value.toUpperCase();

    let table = document.getElementById("movementTableBody");

    let tr = table.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {

        let tdAwb = tr[i].getElementsByTagName("td")[1];
        let tdCall = tr[i].getElementsByTagName("td")[2];
        let tdCust = tr[i].getElementsByTagName("td")[3];
        let tdFrom = tr[i].getElementsByTagName("td")[5];
        let tdTo = tr[i].getElementsByTagName("td")[6];

        if (tdAwb && tdCall && tdCust && tdFrom && tdTo) {

            let txtAwb = tdAwb.textContent || tdAwb.innerText;
            let txtCall = tdCall.textContent || tdCall.innerText;
            let txtCust = tdCust.textContent || tdCust.innerText;
            let txtFrom = tdFrom.textContent || tdFrom.innerText;
            let txtTo = tdTo.textContent || tdTo.innerText;

            if (
                txtAwb.toUpperCase().indexOf(awb) > -1 &&
                txtCall.toUpperCase().indexOf(callid) > -1 &&
                txtCust.toUpperCase().indexOf(customer) > -1 &&
                txtFrom.toUpperCase().indexOf(fromBranch) > -1 &&
                txtTo.toUpperCase().indexOf(toBranch) > -1
            ) {
                tr[i].style.display = "";
            } 
            else {
                tr[i].style.display = "none";
            }
        }
    }
}

</script>

<script>

function getDisplayHiddenField(value)
{
    var arr = value.split("|");

    var val = arr[0];

    $("#hideRow").hide();
    $("#hideRow1").hide();
    $("#hideRow1a").hide();
    $("#hideRow2").hide();
    $("#hideRow3").hide();
    $("#hideRow4").hide();
    $("#hideRow5").hide();
    $("#hideRow6").hide();

    if (val=='26')
    {
        $("#hideRow").show();
        $("#hideRow1").show();
        $("#hideRow1a").show();
    }

    if (val=='30')
    {
        $("#hideRow6").show();
    }

    if (val=='31')
    {
        $("#hideRow2").show();
        $("#hideRow3").show();
        $("#hideRow4").show();
        $("#hideRow6").show();
    }

    if (val=='27' || val=='29')
    {
        $("#hideRow").show();
        $("#hideRow1").show();
    }

    if (
        val=='40' ||
        val=='37' ||
        val=='33' ||
        val=='52' ||
        val=='36' ||
        val=='34' ||
        val=='35' ||
        val=='32'
    )
    {
        $("#hideRow5").show();
    }
}

</script>

</body>
</html>
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


function formatDateValue($date)
{
    if(
        empty($date) ||
        $date == '0000-00-00' ||
        $date == '0000-00-00 00:00:00'
    )
    {
        return "-";
    }

    return date('d-M-Y', strtotime($date));
}

include "db/mysql.php";
include "adminprotect.php";

$hdnId = isset($_GET['hdnId']) ? intval($_GET['hdnId']) : 0;

if($hdnId <= 0)
{
    die("Invalid Movement ID");
}

$sqldealer = "SELECT * FROM tbl_movement_details WHERE id='$hdnId'";
$resdealer = mysqli_query($conn,$sqldealer);

if(mysqli_num_rows($resdealer) == 0)
{
    die("Record Not Found");
}

$row = mysqli_fetch_assoc($resdealer);

/* Status and vendor lists used by the update popup */
$statusList = array();
$resStatus = mysqli_query($conn, "SELECT id,statusname,status_order FROM status_master ORDER BY status_order ASC");
if ($resStatus) {
    while ($statusRow = mysqli_fetch_assoc($resStatus)) {
        $statusList[] = $statusRow;
    }
}

$vendorList = array();
$resVendor = mysqli_query($conn, "SELECT id,vendor_name FROM vendor_master ORDER BY vendor_name ASC");
if ($resVendor) {
    while ($vendorRow = mysqli_fetch_assoc($resVendor)) {
        $vendorList[] = $vendorRow;
    }
}

function inputDateValue($date)
{
    if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return '';
    }
    return date('Y-m-d', strtotime($date));
}

$cust_name                         = getcustomername($conn,$row['customer_id']);
$initate_date                      = $row['initate_date'];
$initiate_time                     = $row['initiate_time'];
$awb_no                            = $row['awb_no'];
$awb_date                          = $row['awb_date'];

$pickupref                         = $row['pickup_id_ref_no'];
$customer_call_id                  = $row['customer_call_id'];
$assettype                         = $row['assets_type'];
$currstatus                        = $row['current_status'];
$movement_type                     = $row['movement_type'];

$movement_category                 = $row['movement_category'];
$location_f_and_t                  = $row['location_f_and_t'];
$customer_name                     = $row['customer_name'];



$inititated_by                     = $row['inititated_by'];

$pickup_from_branch_code           = $row['pickup_from_branch_code'];
$pickup_from_branch_name           = $row['pickup_from_branch_name'];
$pickup_from_branch_address        = $row['pickup_from_branch_address'];

$to_branch_code                    = $row['to_branch_code'];
$to_branch_name                    = $row['to_branch_name'];
$to_branch_delivery_address        = $row['to_branch_delivery_address'];

$sub_asset_type                    = $row['sub_asset_type'];
$asset_qty                         = $row['asset_qty'];
$asset_sr_no                       = $row['asset_sr_no'];

$contact_person_name               = $row['contact_person_name'];
$contact_details                   = $row['contact_details'];

$contact_person_name_to            = $row['contact_person_name_to'];
$contact_details_to                = $row['contact_details_to'];

$from_branch_city                  = $row['from_branch_city'];
$from_branch_state                 = $row['from_branch_state'];
$from_branch_pincode               = $row['from_branch_pincode'];

$to_branch_city                    = $row['to_branch_city'];
$to_branch_state                   = $row['to_branch_state'];
$to_branch_pincode                 = $row['to_branch_pincode'];

$current_status                    = $row['current_status'];
$current_status_date               = $row['current_status_date'];


$pickup_confirmation_date_user     = $row['pickup_confirmation_date_user'];

$pickup_date						= $row['pickup_date'];
$pickup_vendor_align_date              = $row['pickup_vendor_align_date'];
$pickup_vendor_name                    = $row['pickup_vendor_name'];

$dispatched_through_vendor             = $row['dispatched_through_vendor'];
$dispatched_through_vendor_fwd_awb_no  = $row['dispatched_through_vendor_fwd_awb_no'];
$dispatched_date                       = $row['dispatched_date'];
$forwarding_date                       = isset($row['forwarding_date']) ? $row['forwarding_date'] : $dispatched_date;

$delivered_date                   	   = $row['delivered_date'];
$delivered_by_vendor                   = isset($row['delivered_by_vendor']) ? $row['delivered_by_vendor'] : '';
$delivered_vendor_id                   = isset($row['delivered_vendor_id']) && $row['delivered_vendor_id'] !== ''
                                            ? $row['delivered_vendor_id']
                                            : $delivered_by_vendor;
$pickup_delivery_exp                   = $row['pickup_delivery_exp'];

$added_by_ewel_employee                = $row['added_by_ewel_employee'];
$added_date_time                	   = $row['added_date_time'];
$remark                	  			   = $row['remark'];

?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>AWB Shipment Details</title>

<?php include "adminscripts.php"; ?>

<style>

body{
    background:#eef2f7;
    font-family:'Segoe UI',sans-serif;
    font-size:13px;
    color:#2d3748;
    margin:0;
    padding:15px;
}

.main-wrapper{
    max-width:1250px;
    margin:auto;
}

.card-box{
    background:#fff;
    border-radius:12px;
    padding:15px 18px;
    margin-bottom:15px;
    border:1px solid #e5e7eb;
    box-shadow:0 2px 10px rgba(0,0,0,0.04);
}

.top-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
}

.top-header h3{
    margin:0;
    font-size:20px;
    font-weight:600;
    color:#111827;
}

.awb-badge{
    background:linear-gradient(135deg,#0f766e,#14b8a6);
    color:#fff;
    padding:6px 15px;
    border-radius:30px;
    font-size:12px;
    font-weight:600;
    letter-spacing:0.5px;
}

.section-title{
    font-size:14px;
    font-weight:600;
    color:#0f172a;
    margin-bottom:14px;
    border-left:4px solid #0ea5e9;
    padding-left:10px;
}

.info-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:10px;
}

.info-box{
    background:#f8fafc;
    border:1px solid #edf2f7;
    border-radius:8px;
    padding:10px;
}

.info-label{
    font-size:11px;
    color:#64748b;
    margin-bottom:3px;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.info-value{
    font-size:13px;
    font-weight:600;
    color:#111827;
    line-height:18px;
}

.branch-wrapper{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
}

.branch-card{
    border:1px solid #e5e7eb;
    border-radius:10px;
    overflow:hidden;
}

.branch-head{
    padding:10px 14px;
    color:#fff;
    font-size:13px;
    font-weight:600;
}

.from-head{
    background:linear-gradient(135deg,#2563eb,#3b82f6);
}

.to-head{
    background:linear-gradient(135deg,#059669,#10b981);
}

.branch-table{
    width:100%;
    border-collapse:collapse;
}

.branch-table tr{
    border-bottom:1px solid #f1f5f9;
}

.branch-table td{
    padding:9px 10px;
    font-size:12px;
    vertical-align:top;
}

.branch-table td:first-child{
    width:38%;
    font-weight:600;
    color:#475569;
    background:#f8fafc;
}

.timeline-table{
    width:100%;
    border-collapse:collapse;
}

.timeline-table thead{
    background:#f8fafc;
}

.timeline-table th{
    padding:10px;
    font-size:11px;
    text-transform:uppercase;
    letter-spacing:0.5px;
    color:#64748b;
    border-bottom:1px solid #e2e8f0;
}

.timeline-table td{
    padding:10px;
    font-size:12px;
    border-bottom:1px solid #f1f5f9;
    color:#334155;
}

.timeline-table tbody tr:hover{
    background:#f8fafc;
}

.status-pill{
    display:inline-block;
    padding:4px 10px;
    border-radius:20px;
    background:#dcfce7;
    color:#166534;
    font-size:11px;
    font-weight:600;
}

.close-btn{
    background:#111827;
    color:#fff;
    border:none;
    border-radius:8px;
    padding:9px 22px;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
    transition:0.3s;
}

.close-btn:hover{
    background:#000;
}

@media(max-width:768px){

.branch-wrapper{
    grid-template-columns:1fr;
}

.top-header{
    flex-direction:column;
    align-items:flex-start;
    gap:10px;
}

}


.update-btn{
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:#fff;
    border:none;
    border-radius:8px;
    padding:9px 18px;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
    margin-right:8px;
}
.update-btn:hover{color:#fff;opacity:.92;}
#movementStatusUpdateCard{scroll-margin-top:20px;}
.update-form-header{background:linear-gradient(135deg,#17345f,#0a68c7);color:#fff;border-radius:10px 10px 0 0;padding:14px 18px;}
.update-form-header h5{margin:0 0 3px;font-size:16px;font-weight:700;}
.update-form-body{background:#f6f8fc;border:1px solid #e2e8f1;border-top:0;padding:15px;border-radius:0 0 10px 10px;}
.modal-section{background:#fff;border:1px solid #e2e8f1;border-radius:10px;padding:12px;margin-bottom:10px;}
#movementStatusUpdateCard label{font-size:12px;font-weight:600;color:#344767;}
#movementStatusUpdateCard .form-control{font-size:12px;min-height:36px;border-radius:8px;}
.update-form-actions{text-align:right;padding-top:5px;}
.update-form-actions .btn{font-size:12px;font-weight:600;border-radius:8px;padding:8px 16px;}
.status-extra-field{display:none;}
.stage-panel{border:1px solid #dbe5f2;border-radius:10px;background:#f8fbff;padding:14px;margin-bottom:12px}.stage-heading{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;color:#17345f}.stage-heading span{color:#64748b;font-size:12px}.stage-row{background:#fff;border:1px solid #dce5ef;border-radius:9px;padding:12px;margin-bottom:10px}.stage-row-title{font-weight:700;color:#17345f;margin-bottom:10px}.stage-row .form-group{margin-bottom:10px}.stage-row label{display:block}.stage-remove{float:right}.stage-row select,.stage-row input{width:100%}

</style>

</head>

<body>

<div class="main-wrapper">

<!-- TOP SECTION -->

<div class="card-box">

<div class="top-header">

<h3>
AWB Shipment Details
</h3>

<div style="display:flex;align-items:center;gap:8px;">
<a href="#movementStatusUpdateCard" class="update-btn">
    <i class="fa fa-edit"></i> Update Status
</a>
<span class="awb-badge">
<?php echo htmlspecialchars($awb_no); ?>
</span>
</div>

</div>

<div class="info-grid">

<div class="info-box">
<div class="info-label">Current Status</div>
<div class="info-value"><?php echo $current_status; ?></div>
</div>

<div class="info-box">
<div class="info-label">Movement Type</div>
<div class="info-value"><?php echo $movement_type; ?></div>
</div>

<div class="info-box">
<div class="info-label">Movement Category</div>
<div class="info-value"><?php echo $movement_category; ?></div>
</div>

<div class="info-box">
<div class="info-label">Initiated Date</div>
<div class="info-value">
<?php
if($initate_date!='')
{
    echo date('d-M-Y',strtotime($initate_date));
}
?>
<?php echo " ".$initiate_time; ?>
</div>
</div>

<div class="info-box">
<div class="info-label">Customer Name</div>
<div class="info-value"><?php echo $cust_name; ?></div>
</div>

<div class="info-box">
<div class="info-label">Initiated By</div>
<div class="info-value"><?php echo $inititated_by; ?></div>
</div>

<div class="info-box">
<div class="info-label">Customer Call ID</div>
<div class="info-value"><?php echo $customer_call_id; ?></div>
</div>

<div class="info-box">
<div class="info-label">Location F & T</div>
<div class="info-value"><?php echo $location_f_and_t; ?></div>
</div>

<div class="info-box">
<div class="info-label">AWB Date</div>
<div class="info-value">
<?php
if($awb_date!='')
{
    echo formatDateValue($awb_date);
}
?>

</div>
</div>


</div>

</div>

<!-- ASSET DETAILS -->

<div class="card-box">

<div class="section-title">
Asset Information
</div>

<div class="info-grid">

<div class="info-box">
<div class="info-label">Asset Type</div>
<div class="info-value">
<?php echo getassetname($conn,$assettype); ?>
</div>
</div>

<div class="info-box">
<div class="info-label">Sub Asset Type</div>
<div class="info-value">
<?php echo $sub_asset_type; ?>
</div>
</div>

<div class="info-box">
<div class="info-label">Quantity</div>
<div class="info-value">
<?php echo $asset_qty; ?>
</div>
</div>

<div class="info-box">
<div class="info-label">Serial Number</div>
<div class="info-value">
<?php echo $asset_sr_no; ?>
</div>
</div>

</div>

</div>

<!-- BRANCH DETAILS -->

<div class="card-box">

<div class="section-title">
Branch Movement Details
</div>

<div class="branch-wrapper">

<!-- FROM -->

<div class="branch-card">

<div class="branch-head from-head">
FROM Branch
</div>

<table class="branch-table">

<tr>
<td>Branch Code</td>
<td><?php echo $pickup_from_branch_code; ?></td>
</tr>

<tr>
<td>Branch Name</td>
<td><?php echo $pickup_from_branch_name; ?></td>
</tr>

<tr>
<td>Address</td>
<td><?php echo $pickup_from_branch_address; ?></td>
</tr>

<tr>
<td>Contact Person</td>
<td><?php echo $contact_person_name; ?></td>
</tr>

<tr>
<td>Contact Number</td>
<td><?php echo $contact_details; ?></td>
</tr>

<tr>
<td>City</td>
<td><?php echo getcityname($conn,$from_branch_city); ?></td>
</tr>

<tr>
<td>State</td>
<td><?php echo getstatename($conn,$from_branch_state); ?></td>
</tr>

<tr>
<td>Pincode</td>
<td><?php echo $from_branch_pincode; ?></td>
</tr>

</table>

</div>

<!-- TO -->

<div class="branch-card">

<div class="branch-head to-head">
TO Branch
</div>

<table class="branch-table">

<tr>
<td>Branch Code</td>
<td><?php echo $to_branch_code; ?></td>
</tr>

<tr>
<td>Branch Name</td>
<td><?php echo $to_branch_name; ?></td>
</tr>

<tr>
<td>Address</td>
<td><?php echo $to_branch_delivery_address; ?></td>
</tr>

<tr>
<td>Contact Person</td>
<td><?php echo $contact_person_name_to; ?></td>
</tr>

<tr>
<td>Contact Number</td>
<td><?php echo $contact_details_to; ?></td>
</tr>

<tr>
<td>City</td>
<td><?php echo getcityname($conn,$to_branch_city); ?></td>
</tr>

<tr>
<td>State</td>
<td><?php echo getstatename($conn,$to_branch_state); ?></td>
</tr>

<tr>
<td>Pincode</td>
<td><?php echo $to_branch_pincode; ?></td>
</tr>

</table>

</div>

</div>

</div>


<!-- VENDOR DETAILS -->

<div class="card-box">
<!--
<div class="section-title">
Vendor Details
</div>
-->

<div class="branch-wrapper">

<!-- PICKUP / ALIGN VENDOR -->

<div class="branch-card">

<div class="branch-head from-head">
Pickup / Align Vendor
</div>

<table class="branch-table">

<tr>
<td>Pickup Confirmation Date</td>
<td>
<?php echo formatDateValue($pickup_confirmation_date_user); ?>
</td>
</tr>



<tr>
<td>Vendor Name</td>
<td>
<?php
if($pickup_vendor_name!='')
{
    echo getvendorname($conn,$pickup_vendor_name);
}
else
{
    echo "-";
}
?>
</td>
</tr>

<tr>
<td>Vendor Align Date</td>
<td>
<?php echo formatDateValue($pickup_vendor_align_date); ?>
</td>
</tr>

<tr>
<td>Pickup Date</td>
<td>
<?php echo formatDateValue($pickup_date); ?>
</td>
</tr>

<tr>
<td>Delivered By Vendor</td>
<td>
<?php
if($delivered_by_vendor!='')
{
    echo getvendorname($conn,$delivered_by_vendor);
}
else
{
    echo "-";
}
?>
</td>
</tr>

</table>

</div>

<!-- DISPATCHED THROUGH -->

<div class="branch-card">

<div class="branch-head to-head">
Dispatch Vendor Details
</div>

<table class="branch-table">

<tr>
<td>Dispatch Vendor</td>
<td>
<?php
if($dispatched_through_vendor!='')
{
    echo getvendorname($conn,$dispatched_through_vendor);
}
else
{
    echo "-";
}
?>
</td>
</tr>

<tr>
<td>Forwarding / AWB No</td>
<td>
<?php
if($dispatched_through_vendor_fwd_awb_no!='')
{
    echo $dispatched_through_vendor_fwd_awb_no;
}
else
{
    echo "-";
}
?>
</td>
</tr>

<tr>
<td>Dispatch Date</td>
<td>
<?php echo formatDateValue($dispatched_date); ?>
</td>
</tr>

<tr>
<td>AWB Date</td>
<td>
<?php echo formatDateValue($awb_date); ?>
</td>
</tr>

<tr>
<td>Delivered Date</td>
<td>
<?php echo formatDateValue($delivered_date); ?>
</td>
</tr>

</table>

</div>

</div>

</div>

<!-- VENDOR-WISE SHIPMENT ROUTING HISTORY -->
<?php
$stageHistory = [];
$stageQuery = mysqli_query($conn, "SHOW TABLES LIKE 'tbl_movement_transhipment_stages'");
if ($stageQuery && mysqli_num_rows($stageQuery) > 0) {
    $stageStmt = mysqli_prepare($conn, "SELECT ts.*, vm.vendor_name FROM tbl_movement_transhipment_stages ts LEFT JOIN vendor_master vm ON vm.id=ts.vendor_id WHERE ts.movement_id=? ORDER BY ts.stage_sequence ASC, ts.id ASC");
    if ($stageStmt) {
        mysqli_stmt_bind_param($stageStmt, 'i', $hdnId);
        mysqli_stmt_execute($stageStmt);
        $stageResult = mysqli_stmt_get_result($stageStmt);
        while ($stageRow = mysqli_fetch_assoc($stageResult)) $stageHistory[] = $stageRow;
        mysqli_stmt_close($stageStmt);
    }
}
?>
<?php if ($stageHistory): ?>
<div class="card-box"><div class="section-title">Vendor-wise Shipment / Transhipment Tracking</div>
<div style="overflow-x:auto"><table class="timeline-table"><thead><tr><th>Stage</th><th>Delivery Type</th><th>Role</th><th>Vendor</th><th>Vendor Service</th><th>Forwarding No.</th><th>Handover</th><th>Stage Status</th><th>Remarks</th></tr></thead><tbody>
<?php foreach ($stageHistory as $st): ?>
<tr><td><?php echo (int)$st['stage_sequence']; ?></td>
<?php foreach (['delivery_type','stage_role','vendor_name','service_type','forwarding_no','handover_date','stage_status','remarks'] as $field): ?>
<td><?php echo htmlspecialchars((string)($st[$field] ?: '-'), ENT_QUOTES, 'UTF-8'); ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>

<!-- TIMELINE -->

<div class="card-box">

<div class="section-title">
Movement Timeline
</div>

<table class="timeline-table">

<thead>

<tr>
<th>Status</th>
<th>Remark</th>
<th>Vendor</th>
<th>Updated By</th>
<th>Date</th>
</tr>

</thead>

<tbody>

<?php

/*
|--------------------------------------------------------------------------
| Movement Timeline
|--------------------------------------------------------------------------
| 1. Display all trail records.
| 2. Display "Movement Received" only once.
| 3. If "Movement Received" exists in trails, use that trail record.
| 4. Otherwise, create it from tbl_movement_details.
| 5. Resolve the username for records coming from the main table.
|--------------------------------------------------------------------------
*/


$timelineRecords = [];
$movementReceivedFound = false;


/*
|--------------------------------------------------------------------------
| Fetch records from status trail table
|--------------------------------------------------------------------------
*/

$sqlremark = "
    SELECT *
    FROM tbl_status_trails
    WHERE movement_id = '" . intval($hdnId) . "'
    ORDER BY added_date ASC, id ASC
";



$resremark = mysqli_query($conn, $sqlremark);

if (!$resremark) {
    die("Timeline query failed: " . mysqli_error($conn));
}



while ($rmkData = mysqli_fetch_assoc($resremark)) {

    $trailStatus = trim($rmkData['new_status']);
	
	

    /*
     * Check whether the initial Movement Received status
     * is already available in the trails table.
     */
    if (
        strcasecmp($trailStatus, 'Movement Received') === 0 ||
        strcasecmp($trailStatus, 'Movement Received Status') === 0
    ) {
        $movementReceivedFound = true;

        /*
         * Always standardise the displayed initial status.
         */
        $trailStatus = 'Movement Received';
    }
	
	

    $updatedBy = '-';



    if (!empty($rmkData['added_by'])) {
		
		

        $employeeName = getempnamefromcode(
            $conn,
            $rmkData['added_by']
        );
		
		

        /*
         * Use employee name when available.
         * Otherwise display the stored username/code.
         */
        if (
            !empty($employeeName) &&
            $employeeName != '-' &&
            strcasecmp($employeeName, 'Not Found') !== 0
        ) {
            $updatedBy = $employeeName;
        } else {
            $updatedBy = $rmkData['added_by'];
        }
    }
	
	
    $vendorName = '-';

    if (
        !empty($rmkData['vendor_id']) &&
        $rmkData['vendor_id'] != '0'
    ) {
        $vendorName = getvendorname(
            $conn,
            $rmkData['vendor_id']
        );
    }

    $timelineRecords[] = [
        'status'     => $trailStatus,
        'remark'     => !empty($rmkData['remark'])
                        ? $rmkData['remark']
                        : '-',
        'vendor'     => $vendorName,
        'updated_by' => $updatedBy,
        'date'       => $rmkData['added_date'],
        'source'     => 'trail'
    ];
}



/*
|--------------------------------------------------------------------------
| Ensure Movement Received is always the first timeline row
|--------------------------------------------------------------------------
*/

usort($timelineRecords, function ($a, $b) {

    $aIsReceived =
        strcasecmp(trim($a['status']), 'Movement Received') === 0;

    $bIsReceived =
        strcasecmp(trim($b['status']), 'Movement Received') === 0;

    if ($aIsReceived && !$bIsReceived) {
        return -1;
    }

    if (!$aIsReceived && $bIsReceived) {
        return 1;
    }

    $aTime = !empty($a['date'])
        ? strtotime($a['date'])
        : 0;

    $bTime = !empty($b['date'])
        ? strtotime($b['date'])
        : 0;

    return $aTime <=> $bTime;
});


/*
|--------------------------------------------------------------------------
| Display timeline
|--------------------------------------------------------------------------
*/

if (!empty($timelineRecords)) {

    foreach ($timelineRecords as $timeline) {
        ?>

        <tr>

            <td>
                <span class="status-pill">
                    <?php
                    echo htmlspecialchars(
                        $timeline['status'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </span>
            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $timeline['remark'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $timeline['vendor'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $timeline['updated_by'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </td>

            <td>
                <?php

                if (
                    !empty($timeline['date']) &&
                    $timeline['date'] != '0000-00-00' &&
                    $timeline['date'] != '0000-00-00 00:00:00' &&
                    strtotime($timeline['date']) !== false
                ) {
                    echo date(
                        'd-M-Y h:i A',
                        strtotime($timeline['date'])
                    );
                } else {
                    echo '-';
                }

                ?>
            </td>

        </tr>

        <?php
    }

} else {
    ?>

    <tr>
        <td colspan="5" style="text-align:center;">
            No movement timeline available.
        </td>
    </tr>

    <?php
}

?>

</tbody>

</table>

</div>

<!-- UPDATE STATUS FORM -->
<div class="card-box" id="movementStatusUpdateCard">
<form action="save_change_status.php" method="POST" id="movementStatusUpdateForm">
<input type="hidden" name="hidden_modal_id" value="<?php echo (int)$hdnId; ?>">

<input type="hidden" name="trail_vendor_id" id="trail_vendor_id" value="">

<input type="hidden" name="return_url"
       value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES); ?>">

<div class="update-form-header">
<h5>Update Movement Status</h5>
<small>
AWB: <?php echo htmlspecialchars($awb_no); ?>
&nbsp; | &nbsp;
Call ID: <?php echo htmlspecialchars($customer_call_id); ?>
</small>
</div>

<div class="update-form-body">
<div class="modal-section">
<div class="row">
<div class="col-md-6">
<div class="form-group">
<label>Status <span class="text-danger">*</span></label>
<select name="movement_status" id="movement_status" class="form-control" required>
<option value="">Select Status</option>
<?php foreach ($statusList as $statusRow) { ?>
<option value="<?php echo $statusRow['id'].'|'.$statusRow['status_order']; ?>"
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
<input type="text" name="status_remarks" id="status_remarks"
       class="form-control" placeholder="Enter status remark" required>
</div>
</div>
</div>
</div>

<div class="modal-section" id="extraFieldsSection" style="display:none;">
<div class="row">

<div class="col-md-6 status-extra-field field-vendor">
<div class="form-group">
<label>Select Vendor</label>
<select name="vendor_id" id="vendor_id" class="form-control" onchange="setTrailVendor(this)">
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
<input type="date" name="pickup_confirmation_date" id="pickup_confirmation_date"
       class="form-control" value="<?php echo inputDateValue($pickup_confirmation_date_user); ?>">
</div>
</div>

<div class="col-md-6 status-extra-field field-align-date">
<div class="form-group">
<label>Align Date</label>
<input type="date" name="align_date" id="align_date"
       class="form-control" value="<?php echo inputDateValue($pickup_vendor_align_date); ?>">
</div>
</div>

<div class="col-md-6 status-extra-field field-forward-vendor">
<div class="form-group">
<label>Forward Through Vendor</label>
<select name="forwarding_vendor_id" id="forwarding_vendor_id" class="form-control" onchange="setTrailVendor(this)">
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
<input type="text" name="forwarding_no" id="forwarding_no" class="form-control"
       value="<?php echo htmlspecialchars($dispatched_through_vendor_fwd_awb_no, ENT_QUOTES); ?>">
</div>
</div>

<div class="col-md-6 status-extra-field field-forwarding-date">
<div class="form-group">
<label>Forwarding Date</label>
<input type="date" name="forwarding_date" id="forwarding_date"
       class="form-control" value="<?php echo inputDateValue($forwarding_date); ?>">
</div>
</div>

<div class="col-md-6 status-extra-field field-delivered-vendor">
<div class="form-group">
<label>Delivered Vendor Name</label>
<select name="delivered_vendor_id" id="delivered_vendor_id" class="form-control" onchange="setTrailVendor(this)">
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
<input type="date" name="delivered_date" id="delivered_date"
       class="form-control" value="<?php echo inputDateValue($delivered_date); ?>">
</div>
</div>

<div class="col-md-6 status-extra-field field-pickup-date">
<div class="form-group">
<label>Pickup Date</label>
<input type="date" name="pickup_date" id="pickup_date"
       class="form-control" value="<?php echo inputDateValue($pickup_date); ?>">
</div>
</div>

</div>
</div>
</div>


<!-- Intransit delivery routing -->
<div class="modal-section" id="deliveryTypeSection" style="display:none;">
  <div class="row"><div class="col-md-6"><div class="form-group">
    <label for="delivery_type">Delivery Type <span class="text-danger">*</span></label>
    <select class="form-control" name="delivery_type" id="delivery_type">
      <option value="">Select Delivery Type</option>
      <option value="direct">Direct Delivery</option>
      <option value="transhipment">Transhipment</option>
    </select>
  </div></div></div>
</div>
<div class="modal-section" id="shipmentStagesSection" style="display:none;">
  <div class="stage-panel">
    <div class="stage-heading"><div><strong>Shipment Vendor Stages</strong><div><span id="stageHint">Add each vendor in handover order.</span></div></div>
      <button type="button" class="btn btn-primary btn-sm" id="addShipmentStage">+ Add Transhipment Stage</button>
    </div>
    <div id="shipmentStageRows"></div>
  </div>
</div>

<div class="update-form-actions">
<button type="reset" class="btn btn-light" id="resetStatusForm">Reset</button>
<button type="submit" name="btnSubmit" class="btn btn-success">
<i class="fa fa-check"></i> Save Update
</button>
</div>
</form>
</div>

<!-- BUTTON -->
<div style="text-align:center; margin-top:20px; margin-bottom:30px;">
<button onclick="window.close();" class="close-btn">Close Window</button>
</div>

</div>

<script>
function setTrailVendor(dropdown)
{
    document.getElementById("trail_vendor_id").value = dropdown.value;
}

function resetConditionalFields()
{
    $(".status-extra-field").hide();
    $(".status-extra-field input, .status-extra-field select").prop("required", false);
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
    field.prop("required", $.trim(field.val()) === "");
}

var eWeVendorOptions = <?php echo json_encode(array_map(function($v){ return array('id'=>(string)$v['id'],'name'=>$v['vendor_name']); },$vendorList), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
var stageCounter=0;
function safeStageText(value){return String(value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function addShipmentStage(){
  stageCounter++;
  var n=stageCounter;
  var vendorOptions='<option value="">Select Vendor</option>'+eWeVendorOptions.map(function(v){return '<option value="'+safeStageText(v.id)+'">'+safeStageText(v.name)+'</option>';}).join('');
  var row=$('<div class="stage-row"></div>');
  row.append('<div class="stage-row-title">Vendor Stage <span class="stage-index"></span> <button type="button" class="btn btn-sm btn-outline-danger stage-remove">Remove</button></div>');
  row.append('<div class="row">'+
    '<div class="col-md-4"><div class="form-group"><label>Stage Role *</label><select class="form-control stage-required" name="shipment_stages['+n+'][role]" required><option value="">Select Role</option><option value="pickup">Pickup</option><option value="intermediate">Intermediate Forwarding</option><option value="final">Final Delivery</option></select></div></div>'+
    '<div class="col-md-4"><div class="form-group"><label>Vendor *</label><select class="form-control stage-required" name="shipment_stages['+n+'][vendor_id]" required>'+vendorOptions+'</select></div></div>'+
    '<div class="col-md-4"><div class="form-group"><label>Vendor Service Type *</label><select class="form-control stage-required" name="shipment_stages['+n+'][service_type]" required><option value="">Select Service</option><option value="only_pickup">Only Pickup</option><option value="pickup_delivery">Pickup and Delivery</option><option value="only_delivery">Only Delivery</option></select></div></div>'+
    '<div class="col-md-4"><div class="form-group"><label>Vendor Forwarding / AWB No.</label><input class="form-control" maxlength="100" name="shipment_stages['+n+'][forwarding_no]" placeholder="Vendor reference"></div></div>'+
    '<div class="col-md-4"><div class="form-group"><label>Handover Date</label><input type="date" class="form-control" name="shipment_stages['+n+'][handover_date]"></div></div>'+
    '<div class="col-md-4"><div class="form-group"><label>Vendor Stage Status *</label><select class="form-control stage-required" name="shipment_stages['+n+'][stage_status]" required><option value="pending">Pending</option><option value="in_transit">In Transit</option><option value="received">Received</option><option value="completed">Completed</option></select></div></div>'+
    '<div class="col-md-12"><div class="form-group"><label>Stage Remarks</label><input class="form-control" maxlength="500" name="shipment_stages['+n+'][remarks]" placeholder="Handover, location or delivery remarks"></div></div></div>');
  $('#shipmentStageRows').append(row);updateStageNumbers();
}
function updateStageNumbers(){
 $('#shipmentStageRows .stage-row').each(function(i){$(this).find('.stage-index').text(i+1);});
}
function updateDeliveryType(){
 var type=$('#delivery_type').val();
 $('#shipmentStagesSection').toggle(!!type);
 $('#addShipmentStage').toggle(type==='transhipment');
 $('#stageHint').text(type==='direct'?'Enter the direct delivery vendor.':'Add each vendor in the exact handover sequence.');
 if(type && !$('#shipmentStageRows .stage-row').length) addShipmentStage();
 if(type==='direct'){$('#shipmentStageRows .stage-row:gt(0)').remove();updateStageNumbers();$('#shipmentStageRows .stage-row:first select[name$="[role]"]').val('final');}
 $('#shipmentStageRows :input').prop('disabled',!type);
}
$(document).on('click','#addShipmentStage',addShipmentStage);
$(document).on('click','.stage-remove',function(){if($('#shipmentStageRows .stage-row').length>1){$(this).closest('.stage-row').remove();updateStageNumbers();}});
$(document).on('change','#delivery_type',updateDeliveryType);
function resetShipmentDelivery(){
 $('#deliveryTypeSection,#shipmentStagesSection').hide();
 $('#delivery_type').val('').prop('required',false);
 $('#shipmentStageRows').empty();
 $('#shipmentStagesSection :input').prop('disabled',true);
}
$(document).on("change", "#movement_status", function(){
    resetConditionalFields();
    resetShipmentDelivery();

    var selectedValue = $(this).val();
    if (!selectedValue) return;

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

    if (normalizedStatusName.replace(/[\s-]+/g,'') === 'intransit' || normalizedStatusName === 'in transit') {
        $('#deliveryTypeSection').show();
        $('#delivery_type').prop('required',true);
        return;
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
		"delivered_confirm on whatsapp"
    ];

    if (deliveredStatusNames.indexOf(normalizedStatusName) !== -1) {
        showConditionalField(".field-delivered-vendor");
        showConditionalField(".field-delivered-date");
        requireOnlyWhenBlank("#delivered_vendor_id");
        requireOnlyWhenBlank("#delivered_date");
    }
});


$(document).on("click", "#resetStatusForm", function(){
    setTimeout(function(){
        $("#movement_status").val("");
        $("#status_remarks").val("");
        resetConditionalFields();
        resetShipmentDelivery();
    }, 0);
});

$(function(){
    resetConditionalFields();
    resetShipmentDelivery();
});

</script>

</body>
</html>
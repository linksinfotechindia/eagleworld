<?php
include "db/mysql.php";
include "adminprotect.php";

$awb_no = isset($_GET['awb_no']) ? mysqli_real_escape_string($conn,$_GET['awb_no']) : '';

if($awb_no == '')
{
	die("Invalid AWB No");
}

/* OUTBOUND DATA */
$sqlOutbound = "
SELECT *
FROM tbl_outbound_cs_data
WHERE awb_no='$awb_no'
LIMIT 1
";
$resOutbound = mysqli_query($conn,$sqlOutbound);
$outbound = mysqli_fetch_assoc($resOutbound);

/* MOVEMENT DATA */
$sqlMovement = "
SELECT *
FROM lp_cartridge_movements
WHERE awb_no='$awb_no'
LIMIT 1
";
$resMovement = mysqli_query($conn,$sqlMovement);
$movement = mysqli_fetch_assoc($resMovement);

/* COMPLAINT TRAILS */
$sqlTrails = "
SELECT *
FROM tbl_complaints
WHERE awb_no='$awb_no'
ORDER BY created_at DESC
";
$resTrails = mysqli_query($conn,$sqlTrails);
$trailCount = mysqli_num_rows($resTrails);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>AWB Details - <?php echo htmlspecialchars($awb_no); ?></title>

<link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">

<style>

body{
	background:#f4f6f9;
}

.main-container{
	max-width:1400px;
	margin:20px auto;
	padding:0 15px;
}

.page-header{
	background:#fff;
	border-radius:10px;
	padding:20px;
	margin-bottom:20px;
	box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.awb-title{
	font-size:30px;
	font-weight:700;
	color:#007bff;
	margin-bottom:5px;
}

.section-card{
	background:#fff;
	border-radius:10px;
	margin-bottom:20px;
	box-shadow:0 2px 10px rgba(0,0,0,.08);
	overflow:hidden;
}

.section-title{
	background:#007bff;
	color:#fff;
	padding:12px 18px;
	font-size:16px;
	font-weight:bold;
}

.detail-table{
	margin-bottom:0;
}

.detail-table td{
	padding:10px;
	font-size:13px;
	vertical-align:middle;
}

.detail-table tr:nth-child(even){
	background:#fafafa;
}

.label{
	font-weight:bold;
	color:#444;
	width:20%;
}

.status-badge{
	background:#28a745;
	color:#fff;
	padding:8px 15px;
	border-radius:20px;
	font-size:12px;
	font-weight:bold;
	display:inline-block;
}

.timeline-table{
	margin-bottom:0;
}

.timeline-table th{
	background:#343a40;
	color:#fff;
	font-size:13px;
}

.timeline-table td{
	font-size:12px;
	vertical-align:middle;
}

.timeline-table tr:hover{
	background:#f8fbff;
}

.no-data{
	text-align:center;
	padding:25px;
	font-weight:bold;
	color:#888;
}

.print-btn{
	float:right;
}

@media print{

	.print-btn{
		display:none;
	}

	body{
		background:#fff;
	}

	.section-card{
		box-shadow:none;
		border:1px solid #ddd;
	}
}

</style>

</head>

<body>

<div class="main-container">

<div class="page-header">

<button
type="button"
class="btn btn-primary print-btn"
onclick="window.print();">
Print
</button>

<div class="awb-title">
AWB : <?php echo htmlspecialchars($awb_no); ?>
</div>

<div>
Complete Shipment Tracking & Complaint Details
</div>

</div>

<!-- OUTBOUND DETAILS -->

<div class="section-card">

<div class="section-title">
Outbound CS Data
</div>

<table class="table table-bordered detail-table">

<tr>
<td class="label">Shipment Date</td>
<td>
<?php
echo !empty($outbound['shipment_date'])
? date('d-M-Y',strtotime($outbound['shipment_date']))
: '';
?>
</td>

<td class="label">Forwarding No</td>
<td><?php echo htmlspecialchars($outbound['forwarding_no']); ?></td>
</tr>

<tr>
<td class="label">Courier Name</td>
<td><?php echo htmlspecialchars($outbound['courier_name']); ?></td>

<td class="label">Destination</td>
<td><?php echo htmlspecialchars($outbound['destination']); ?></td>
</tr>

<tr>
<td class="label">PCS</td>
<td><?php echo htmlspecialchars($outbound['pcs']); ?></td>

<td class="label">Mode</td>
<td><?php echo htmlspecialchars($outbound['mode']); ?></td>
</tr>

<tr>
<td class="label">Actual Weight</td>
<td><?php echo htmlspecialchars($outbound['actual_weight']); ?></td>

<td class="label">Volumetric Weight</td>
<td><?php echo htmlspecialchars($outbound['volumetric_weight']); ?></td>
</tr>

<tr>
<td class="label">Length</td>
<td><?php echo htmlspecialchars($outbound['length']); ?></td>

<td class="label">Width</td>
<td><?php echo htmlspecialchars($outbound['width']); ?></td>
</tr>

<tr>
<td class="label">Height</td>
<td><?php echo htmlspecialchars($outbound['height']); ?></td>

<td class="label">Manifest No</td>
<td><?php echo htmlspecialchars($outbound['manifest_no']); ?></td>
</tr>

<tr>
<td class="label">Amount</td>
<td><?php echo htmlspecialchars($outbound['amount']); ?></td>

<td class="label">Payment Mode</td>
<td><?php echo htmlspecialchars($outbound['payment_mode']); ?></td>
</tr>

<tr>
<td class="label">Co Loader</td>
<td><?php echo htmlspecialchars($outbound['co_loader']); ?></td>

<td class="label">Total Dox</td>
<td><?php echo htmlspecialchars($outbound['total_dox']); ?></td>
</tr>

<tr>
<td class="label">Transhipment</td>
<td><?php echo htmlspecialchars($outbound['transhipment']); ?></td>

<td class="label">RTO</td>
<td><?php echo htmlspecialchars($outbound['rto']); ?></td>
</tr>

<tr>
<td class="label">Remarks</td>
<td colspan="3">
<?php echo nl2br(htmlspecialchars($outbound['remarks'])); ?>
</td>
</tr>

</table>

</div>

<!-- MOVEMENT DETAILS -->

<?php if($movement){ ?>

<div class="section-card">

<div class="section-title">
LP Cartridge Movement Details
</div>

<table class="table table-bordered detail-table">

<tr>
<td class="label">Challan No</td>
<td><?php echo htmlspecialchars($movement['challan_no']); ?></td>

<td class="label">Company</td>
<td><?php echo htmlspecialchars($movement['company_name']); ?></td>
</tr>

<tr>
<td class="label">Branch Code</td>
<td><?php echo htmlspecialchars($movement['branch_code']); ?></td>

<td class="label">Contact Person</td>
<td><?php echo htmlspecialchars($movement['contact_person_name']); ?></td>
</tr>

<tr>
<td class="label">Contact Number</td>
<td><?php echo htmlspecialchars($movement['contact_number']); ?></td>

<td class="label">City</td>
<td><?php echo htmlspecialchars($movement['city']); ?></td>
</tr>

<tr>
<td class="label">State</td>
<td><?php echo htmlspecialchars($movement['state']); ?></td>

<td class="label">Pin Code</td>
<td><?php echo htmlspecialchars($movement['pin_code']); ?></td>
</tr>

<tr>
<td class="label">Item Description</td>
<td><?php echo htmlspecialchars($movement['item_description']); ?></td>

<td class="label">Model No</td>
<td><?php echo htmlspecialchars($movement['model_no']); ?></td>
</tr>

<tr>
<td class="label">Qty</td>
<td><?php echo htmlspecialchars($movement['qty']); ?></td>

<td class="label">Movement Type</td>
<td><?php echo htmlspecialchars($movement['movement_type']); ?></td>
</tr>

<tr>
<td class="label">Current Status</td>
<td>
<span class="status-badge">
<?php echo htmlspecialchars($movement['movement_status']); ?>
</span>
</td>

<td class="label">Status Date</td>
<td>
<?php
echo !empty($movement['current_status_date'])
? date('d-M-Y H:i',strtotime($movement['current_status_date']))
: '';
?>
</td>
</tr>

<tr>
<td class="label">Address</td>
<td colspan="3">
<?php echo nl2br(htmlspecialchars($movement['full_address'])); ?>
</td>
</tr>

<tr>
<td class="label">Remarks</td>
<td colspan="3">
<?php echo nl2br(htmlspecialchars($movement['remark'])); ?>
</td>
</tr>

</table>

</div>

<?php } ?>

<!-- COMPLAINT TRAILS -->

<div class="section-card">

<div class="section-title">
Complaint / Follow-up Trails (<?php echo $trailCount; ?> Records)
</div>

<table class="table table-bordered timeline-table">

<thead>

<tr>
<th>Date Time</th>
<th>Status</th>
<th>Sub Status</th>
<th>Complaint ID</th>
<th>Complaint Date</th>
<th>Remark</th>
<th>Added By</th>
</tr>

</thead>

<tbody>

<?php
if(mysqli_num_rows($resTrails) > 0)
{
	while($trail = mysqli_fetch_assoc($resTrails))
	{
?>
<tr>

<td><?php echo date('d-M-Y H:i',strtotime($trail['created_at'])); ?></td>

<td>
<span class="badge badge-primary">
<?php echo htmlspecialchars($trail['status']); ?>
</span>
</td>

<td><?php echo htmlspecialchars($trail['sub_status']); ?></td>

<td><?php echo htmlspecialchars($trail['complaint_id']); ?></td>

<td>
<?php
echo !empty($trail['complaint_date'])
? date('d-M-Y',strtotime($trail['complaint_date']))
: '';
?>
</td>

<td><?php echo nl2br(htmlspecialchars($trail['remark'])); ?></td>

<td><?php echo htmlspecialchars($trail['added_by']); ?></td>

</tr>

<?php
	}
}
else
{
?>
<tr>
<td colspan="7" class="no-data">
No Complaint Trails Found
</td>
</tr>
<?php
}
?>

</tbody>

</table>

</div>

</div>

<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

</body>
</html>
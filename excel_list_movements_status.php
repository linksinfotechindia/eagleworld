<?php

ob_start();

include "db/mysql.php";

// ==============================
// EXCEL HEADER
// ==============================

$fileName = "Movement_Details_" . date("d_m_Y_H_i_s") . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$fileName\"");
header("Pragma: no-cache");
header("Expires: 0");

// ==============================
// GET SQL QUERY
// ==============================

$sql = isset($_REQUEST['sqlquery']) 
? trim($_REQUEST['sqlquery']) 
: "";

// Security Check

if($sql == "")
{
    die("Invalid Request");
}

// Optional extra safety

$sql_lower = strtolower($sql);

if(strpos($sql_lower, "select") === false)
{
    die("Invalid SQL Query");
}

// ==============================
// EXECUTE QUERY
// ==============================

$result = mysqli_query($conn, $sql);

if(!$result)
{
    die("Query Failed : " . mysqli_error($conn));
}

?>

<html>

<head>

<meta charset="utf-8">

<style>

body{
    font-family:Arial;
    font-size:12px;
}

table{
    border-collapse:collapse;
    width:100%;
}

th{
    background:#4F81BD;
    color:#fff;
    font-weight:bold;
    text-align:center;
    border:1px solid #000;
    padding:6px;
    white-space:nowrap;
}

td{
    border:1px solid #000;
    padding:5px;
    white-space:nowrap;
    vertical-align:middle;
}

.text-center{
    text-align:center;
}

</style>

</head>

<body>

<table>

<thead>

<tr>

<th>Sr No</th>
<th>Initiate Date</th>
<th>Initiate Time</th>
<th>AWB No</th>
<th>Customer Call ID</th>
<th>Customer Name</th>
<th>Initiated By</th>
<th>Pickup From Branch Code</th>
<th>Pickup From Branch Name</th>
<th>From Branch State</th>
<th>To Branch Code</th>
<th>To Branch Name</th>
<th>Asset Type</th>
<th>Qty</th>
<th>Asset SR No</th>
<th>Pickup Confirmation Date</th>
<th>AWB Date</th>
<th>Delivered Date</th>
<th>Current Status</th>
<th>Status Updated Date</th>
<th>Pickup Vendor Align Date</th>
<th>Pickup Vendor Name</th>
<th>Dispatched Through Vendor</th>
<th>Remark</th>

</tr>

</thead>

<tbody>

<?php

$i = 1;

while($row = mysqli_fetch_array($result))
{

?>

<tr>

<td class="text-center">
<?php echo $i; ?>
</td>

<td>
<?php 
if($row['initate_date'] != '0000-00-00')
{
    echo date('d-m-Y', strtotime($row['initate_date']));
}
?>
</td>

<td>
<?php echo $row['initiate_time']; ?>
</td>

<td>
<?php echo $row['awb_no']; ?>
</td>

<td>
<?php echo $row['customer_call_id']; ?>
</td>

<td>
<?php echo getcustomername($conn,$row['customer_id']); ?>
</td>

<td>
<?php echo $row['inititated_by']; ?>
</td>

<td>
<?php echo $row['pickup_from_branch_code']; ?>
</td>

<td>
<?php echo $row['pickup_from_branch_name']; ?>
</td>

<td>
<?php echo getstatename($conn,$row['from_branch_state']); ?>
</td>

<td>
<?php echo $row['to_branch_code']; ?>
</td>

<td>
<?php echo $row['to_branch_name']; ?>
</td>

<td>
<?php echo getassetname($conn,$row['assets_type']); ?>
</td>

<td class="text-center">
<?php echo $row['asset_qty']; ?>
</td>

<td>
<?php echo $row['asset_sr_no']; ?>
</td>

<td>

<?php

if(
    $row['pickup_confirmation_date_user'] != '' &&
    $row['pickup_confirmation_date_user'] != '0000-00-00 00:00:00'
)
{
    echo date(
        'd-m-Y',
        strtotime($row['pickup_confirmation_date_user'])
    );
}

?>

</td>

<td>

<?php

if(
    $row['awb_date'] != '' &&
    $row['awb_date'] != '0000-00-00 00:00:00'
)
{
    echo date(
        'd-m-Y',
        strtotime($row['awb_date'])
    );
}

?>

</td>

<td>

<?php

if(
    $row['delivered_date'] != '' &&
    $row['delivered_date'] != '0000-00-00 00:00:00'
)
{
    echo date(
        'd-m-Y',
        strtotime($row['delivered_date'])
    );
}

?>

</td>

<td>
<?php echo $row['current_status']; ?>
</td>

<td>

<?php

if(
    $row['added_date_time'] != '' &&
    $row['added_date_time'] != '0000-00-00 00:00:00'
)
{
    echo date(
        'd-m-Y H:i',
        strtotime($row['added_date_time'])
    );
}

?>

</td>

<td>

<?php

if(
    $row['pickup_vendor_align_date'] != '' &&
    $row['pickup_vendor_align_date'] != '0000-00-00 00:00:00'
)
{
    echo date(
        'd-m-Y',
        strtotime($row['pickup_vendor_align_date'])
    );
}

?>

</td>

<td>

<?php

if($row['pickup_vendor_name'] != '0')
{
    echo getvendorname(
        $conn,
        $row['pickup_vendor_name']
    );
}

?>

</td>

<td>

<?php

if($row['dispatched_through_vendor'] != '0')
{
    echo getvendorname(
        $conn,
        $row['dispatched_through_vendor']
    );
}

?>

</td>

<td>
<?php echo strip_tags($row['remark']); ?>
</td>

</tr>

<?php

$i++;

}

?>

</tbody>

</table>

</body>

</html>
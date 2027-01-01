<?php
include "db/mysql.php";
include "adminprotect.php";

$user_clients = $_SESSION['user_clients'] ?? "";
$itype        = $_SESSION['itype'] ?? "";

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

$vendor_filter = cleartext($_REQUEST['vendor_id'] ?? "");
$from_date     = cleartext($_REQUEST['from_date'] ?? date('Y-m-01'));
$to_date       = cleartext($_REQUEST['to_date'] ?? date('Y-m-d'));
$report_type   = cleartext($_REQUEST['report_type'] ?? "datewise");

/*
|--------------------------------------------------------------------------
| L3 Status List
|--------------------------------------------------------------------------
| Add all your L3 statuses here
|--------------------------------------------------------------------------
*/

$l3_status = [
    'DELIVERED_Online status',
    'Delivered_Confirm on call',
    'Delivered_Mail 1',
    'Delivered_Mail 2',
    'Delivered_Final remainder',
	'Delivered But Required Delivery Proof',
	'Damage Delivered',
	'Damage Repair And Delivered',
	'Delivered',
	'Rto Delivered',
	'Delivered_confirm on POD/DRS'
];

/*
|--------------------------------------------------------------------------
| Convert array to SQL IN condition
|--------------------------------------------------------------------------
*/

$l3_status_sql = "'" . implode("','", $l3_status) . "'";

/*
|--------------------------------------------------------------------------
| WHERE CONDITION
|--------------------------------------------------------------------------
*/

$where = "";

/*
|--------------------------------------------------------------------------
| Date Filter
|--------------------------------------------------------------------------
*/

$where .= " 
AND DATE(md.initate_date)
BETWEEN '$from_date' AND '$to_date'
";

/*
|--------------------------------------------------------------------------
| Vendor Filter
|--------------------------------------------------------------------------
*/

if ($vendor_filter != "") {

    $where .= "
    AND (
        md.pickup_vendor_name = '$vendor_filter'
        OR md.dispatched_through_vendor = '$vendor_filter'
    )
    ";
}

/*
|--------------------------------------------------------------------------
| Only L3 Status
|--------------------------------------------------------------------------
*/

$where .= "
AND md.current_status IN ($l3_status_sql)
";

/*
|--------------------------------------------------------------------------
| Report SQL
|--------------------------------------------------------------------------
*/

if ($report_type == "monthwise") {

    $sql = "
    SELECT

        vm.vendor_name,

        YEAR(md.initate_date) as report_year,
        MONTH(md.initate_date) as report_month,

        COUNT(md.id) as total_movements,

        SUM(
            CASE
            WHEN md.current_status='Delivered'
            THEN 1 ELSE 0 END
        ) as delivered_count,

        SUM(
            CASE
            WHEN md.current_status='Closed'
            THEN 1 ELSE 0 END
        ) as closed_count

    FROM tbl_movement_details md

    LEFT JOIN vendor_master vm
    ON vm.id = md.pickup_vendor_name

    WHERE 1=1 $where

    GROUP BY
        vm.id,
        YEAR(md.initate_date),
        MONTH(md.initate_date)

    ORDER BY
        report_year DESC,
        report_month DESC,
        total_movements DESC
    ";

} else {

    $sql = "
    SELECT

        vm.vendor_name,

        DATE(md.initate_date) as report_date,

        COUNT(md.id) as total_movements,

        SUM(
            CASE
            WHEN md.current_status='Delivered'
            THEN 1 ELSE 0 END
        ) as delivered_count,

        SUM(
            CASE
            WHEN md.current_status='Closed'
            THEN 1 ELSE 0 END
        ) as closed_count

    FROM tbl_movement_details md

    LEFT JOIN vendor_master vm
    ON vm.id = md.pickup_vendor_name

    WHERE 1=1 $where

    GROUP BY
        vm.id,
        DATE(md.initate_date)

    ORDER BY
        report_date DESC,
        total_movements DESC
    ";
}

$res = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <title><?php echo META_TITLE; ?></title>

    <?php include "adminscripts.php"; ?>

    <style>

        .report-card{
            border:1px solid #ddd;
            border-radius:6px;
            margin-bottom:20px;
        }

        .report-header{
            background:#4e73df;
            color:#fff;
            padding:10px 15px;
            font-size:16px;
            font-weight:600;
            border-radius:6px 6px 0 0;
        }

        .table td,
        .table th{
            padding:7px !important;
            font-size:12px;
            vertical-align:middle;
        }

        .filter-box{
            background:#fff;
            border:1px solid #ddd;
            padding:15px;
            border-radius:5px;
            margin-bottom:20px;
        }

        .total-box{
            background:#f8f9fc;
            border:1px solid #ddd;
            padding:15px;
            border-radius:5px;
            text-align:center;
        }

        .total-box h4{
            margin:0;
            font-size:22px;
            color:#4e73df;
            font-weight:bold;
        }

        .total-box p{
            margin:0;
            color:#555;
            font-size:13px;
        }

    </style>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">

<div class="container-fluid">

<?php include "adminbreadcrumb.php"; ?>

<!-- ========================================================= -->
<!-- FILTER SECTION -->
<!-- ========================================================= -->

<div class="filter-box">

<form method="GET">

<div class="row">

    <div class="col-md-3">

        <label>Vendor</label>

        <select name="vendor_id" class="form-control">

            <option value="">ALL VENDORS</option>

            <?php

            $vqry = mysqli_query(
                $conn,
                "SELECT id,vendor_name
                 FROM vendor_master
                 WHERE isactive='1'
                 ORDER BY vendor_name ASC"
            );

            while($v = mysqli_fetch_assoc($vqry)) {

                $sel = "";

                if($vendor_filter == $v['id']) {
                    $sel = "selected";
                }

                ?>

                <option
                    value="<?php echo $v['id']; ?>"
                    <?php echo $sel; ?>
                >
                    <?php echo $v['vendor_name']; ?>
                </option>

            <?php } ?>

        </select>

    </div>

    <div class="col-md-2">

        <label>From Date</label>

        <input
            type="date"
            name="from_date"
            class="form-control"
            value="<?php echo $from_date; ?>"
        >

    </div>

    <div class="col-md-2">

        <label>To Date</label>

        <input
            type="date"
            name="to_date"
            class="form-control"
            value="<?php echo $to_date; ?>"
        >

    </div>

    <div class="col-md-2">

        <label>Report Type</label>

        <select name="report_type" class="form-control">

            <option
                value="datewise"
                <?php if($report_type=="datewise") echo "selected"; ?>
            >
                Date Wise
            </option>

            <option
                value="monthwise"
                <?php if($report_type=="monthwise") echo "selected"; ?>
            >
                Month Wise
            </option>

        </select>

    </div>

    <div class="col-md-2">

        <label>&nbsp;</label>

        <button class="btn btn-primary btn-block">

            <i class="fa fa-search"></i>
            Search

        </button>

    </div>

</div>

</form>

</div>

<!-- ========================================================= -->
<!-- REPORT TABLE -->
<!-- ========================================================= -->

<div class="report-card">

<div class="report-header">

Vendor Movement Report

</div>

<div class="table-responsive">

<table class="table table-bordered table-striped">

<thead class="thead-dark">

<tr>

    <?php if($report_type=="monthwise"){ ?>

        <th>Month</th>

    <?php } else { ?>

        <th>Date</th>

    <?php } ?>

    <th>Vendor Name</th>

    <th>Total Movement</th>

    <th>Delivered</th>

    <th>Closed</th>

</tr>

</thead>

<tbody>

<?php

$grand_total      = 0;
$grand_delivered  = 0;
$grand_closed     = 0;

if(mysqli_num_rows($res) > 0){

while($row = mysqli_fetch_assoc($res)){

    $grand_total     += $row['total_movements'];
    $grand_delivered += $row['delivered_count'];
    $grand_closed    += $row['closed_count'];

?>

<tr>

    <td>

        <?php

        if($report_type=="monthwise"){

            echo date(
                "F Y",
                strtotime(
                    $row['report_year']
                    ."-".
                    $row['report_month']
                    ."-01"
                )
            );

        } else {

            echo date(
                "d-m-Y",
                strtotime($row['report_date'])
            );

        }

        ?>

    </td>

    <td>

        <?php echo $row['vendor_name']; ?>

    </td>

    <td>

        <strong>

            <?php echo $row['total_movements']; ?>

        </strong>

    </td>

    <td>

        <?php echo $row['delivered_count']; ?>

    </td>

    <td>

        <?php echo $row['closed_count']; ?>

    </td>

</tr>

<?php

}

?>

<tr style="background:#dfe6ff;font-weight:bold;">

    <td colspan="2" align="right">

        GRAND TOTAL

    </td>

    <td>

        <?php echo $grand_total; ?>

    </td>

    <td>

        <?php echo $grand_delivered; ?>

    </td>

    <td>

        <?php echo $grand_closed; ?>

    </td>

</tr>

<?php

} else {

?>

<tr>

    <td colspan="5" align="center">

        No Records Found

    </td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

</div>

<!-- ========================================================= -->
<!-- SUMMARY BOXES -->
<!-- ========================================================= -->

<div class="row">

    <div class="col-md-4">

        <div class="total-box">

            <h4>

                <?php echo $grand_total; ?>

            </h4>

            <p>Total Movements</p>

        </div>

    </div>

    <div class="col-md-4">

        <div class="total-box">

            <h4>

                <?php echo $grand_delivered; ?>

            </h4>

            <p>Total Delivered</p>

        </div>

    </div>

    <div class="col-md-4">

        <div class="total-box">

            <h4>

                <?php echo $grand_closed; ?>

            </h4>

            <p>Total Closed</p>

        </div>

    </div>

</div>

</div>

</div>

<?php include "adminfooter.php"; ?>

</body>

</html>
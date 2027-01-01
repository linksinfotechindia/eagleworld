<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db/mysql.php";
include "adminprotect.php";

/*
|--------------------------------------------------------------------------
| PAGINATION
|--------------------------------------------------------------------------
*/

$limit = 20;

$page = isset($_GET['page'])
            ? (int)$_GET['page']
            : 1;

if($page <= 0){
    $page = 1;
}

$start = ($page - 1) * $limit;

/*
|--------------------------------------------------------------------------
| SEARCH FILTERS
|--------------------------------------------------------------------------
*/

$search_awb         = $_GET['search_awb'] ?? "";
$search_company     = $_GET['search_company'] ?? "";
$search_movement    = $_GET['search_movement'] ?? "";
$search_city        = $_GET['search_city'] ?? "";
$search_state       = $_GET['search_state'] ?? "";
$from_date          = $_GET['from_date'] ?? "";
$to_date            = $_GET['to_date'] ?? "";

/*
|--------------------------------------------------------------------------
| WHERE CONDITIONS
|--------------------------------------------------------------------------
*/

$where = " WHERE 1=1 ";

if($search_awb != ""){

    $where .= " AND awb_no LIKE '%".mysqli_real_escape_string($conn,$search_awb)."%' ";

}

if($search_company != ""){

    $where .= " AND company_name LIKE '%".mysqli_real_escape_string($conn,$search_company)."%' ";

}

if($search_movement != ""){

    $where .= " AND movement_type='".mysqli_real_escape_string($conn,$search_movement)."' ";

}

if($search_city != ""){

    $where .= " AND city='".mysqli_real_escape_string($conn,$search_city)."' ";

}

if($search_state != ""){

    $where .= " AND state='".mysqli_real_escape_string($conn,$search_state)."' ";

}

if($from_date != ""){

    $where .= " AND entry_date >= '".mysqli_real_escape_string($conn,$from_date)."' ";

}

if($to_date != ""){

    $where .= " AND entry_date <= '".mysqli_real_escape_string($conn,$to_date)."' ";

}

/*
|--------------------------------------------------------------------------
| EXPORT TO EXCEL
|--------------------------------------------------------------------------
*/

if(isset($_GET['export'])){

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=lp_movement_report.xls");

    $exportqry = mysqli_query(
                    $conn,
                    "SELECT *
                     FROM lp_cartridge_movements
                     $where
                     ORDER BY id DESC"
                );

    echo "
    <table border='1'>
        <tr>
            
            <th>Entry Date</th>
            <th>Movement Type</th>
            <th>AWB No</th>
            <th>Challan No</th>
            <th>Company Name</th>
            <th>Branch Code</th>
            <th>City</th>
            <th>State</th>
            <th>Pin Code</th>
            <th>Contact Person</th>
            <th>Contact Number</th>
            <th>Item Description</th>
            <th>Model No</th>
            <th>Qty</th>
        </tr>
    ";

    while($row = mysqli_fetch_assoc($exportqry)){

        echo "
        <tr>
           
            <td>".$row['entry_date']."</td>
            <td>".$row['movement_type']."</td>
            <td>".$row['awb_no']."</td>
            <td>".$row['challan_no']."</td>
            <td>".$row['company_name']."</td>
            <td>".$row['branch_code']."</td>
            <td>".$row['city']."</td>
            <td>".$row['state']."</td>
            <td>".$row['pin_code']."</td>
            <td>".$row['contact_person_name']."</td>
            <td>".$row['contact_number']."</td>
            <td>".$row['item_description']."</td>
            <td>".$row['model_no']."</td>
            <td>".$row['qty']."</td>
        </tr>
        ";

    }

    echo "</table>";

    exit;

}

/*
|--------------------------------------------------------------------------
| TOTAL RECORDS
|--------------------------------------------------------------------------
*/

$countqry = mysqli_query(
                $conn,
                "SELECT COUNT(*) as total
                 FROM lp_cartridge_movements
                 $where"
            );

$countdata = mysqli_fetch_assoc($countqry);

$total_records = $countdata['total'];

$total_pages = ceil($total_records / $limit);

/*
|--------------------------------------------------------------------------
| FETCH DATA
|--------------------------------------------------------------------------
*/

$qry = mysqli_query(
            $conn,
            "SELECT *
             FROM lp_cartridge_movements
             $where
             ORDER BY id DESC
             LIMIT $start,$limit"
        );

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">

<title>LP Movement Report</title>

<?php include "adminscripts.php"; ?>

<style>

.filter-box{
    background:#fff;
    padding:20px;
    border-radius:6px;
    border:1px solid #ddd;
    margin-bottom:20px;
}

.table-responsive{
    background:#fff;
    padding:15px;
    border-radius:6px;
    border:1px solid #ddd;
}

.pagination{
    margin-top:20px;
}

</style>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">

<div class="container-fluid">

<?php

$mainTitleLink = "index.php";
$mainTitle     = "Home";
$subTitle      = "LP Cartridge Movement Report";

include "adminbreadcrumb.php";

?>

<!-- ========================================================= -->
<!-- FILTER SECTION -->
<!-- ========================================================= -->

<div class="filter-box">

<form method="get">

<div class="row">

    <div class="col-md-2">

        <label>AWB No</label>

        <input
            type="text"
            name="search_awb"
            class="form-control"
            value="<?php echo $search_awb; ?>"
        >

    </div>

    <div class="col-md-2">

        <label>Company</label>

        <input
            type="text"
            name="search_company"
            class="form-control"
            value="<?php echo $search_company; ?>"
        >

    </div>

    <div class="col-md-2">

        <label>Movement</label>

        <select
            name="search_movement"
            class="form-control"
        >

            <option value="">All</option>

            <option
                value="Inward"
                <?php if($search_movement=="Inward"){ echo "selected"; } ?>
            >
                Inward
            </option>

            <option
                value="Outward"
                <?php if($search_movement=="Outward"){ echo "selected"; } ?>
            >
                Outward
            </option>

        </select>

    </div>

    <div class="col-md-2">

        <label>City</label>

        <input
            type="text"
            name="search_city"
            class="form-control"
            value="<?php echo $search_city; ?>"
        >

    </div>

    <div class="col-md-2">

        <label>State</label>

        <input
            type="text"
            name="search_state"
            class="form-control"
            value="<?php echo $search_state; ?>"
        >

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

</div>

<div class="row mt-3">

    <div class="col-md-2">

        <label>To Date</label>

        <input
            type="date"
            name="to_date"
            class="form-control"
            value="<?php echo $to_date; ?>"
        >

    </div>

    <div class="col-md-10 d-flex align-items-end">

        <button
            type="submit"
            class="btn btn-primary mr-2"
        >
            Search
        </button>

        <a
            href="?"
            class="btn btn-secondary mr-2"
        >
            Reset
        </a>

        <a
            href="?export=1&search_awb=<?php echo $search_awb; ?>&search_company=<?php echo $search_company; ?>&search_movement=<?php echo $search_movement; ?>&search_city=<?php echo $search_city; ?>&search_state=<?php echo $search_state; ?>&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>"
            class="btn btn-success"
        >
            Export Excel
        </a>

    </div>

</div>

</form>

</div>

<!-- ========================================================= -->
<!-- REPORT TABLE -->
<!-- ========================================================= -->

<div class="table-responsive">

<table class="table table-bordered table-striped">

<thead class="thead-dark">

<tr>

   
    <th>Date</th>
    <th>Movement</th>
    <th>AWB No</th>
    <th>Company</th>
    <th>City</th>
    <th>State</th>
    <th>Item</th>
    <th>Model</th>
    <th>Qty</th>

</tr>

</thead>

<tbody>

<?php

if(mysqli_num_rows($qry) > 0){

    while($row = mysqli_fetch_assoc($qry)){

?>

<tr>

 
    <td>
        <?php echo date('d-m-Y',strtotime($row['entry_date'])); ?>
    </td>

    <td><?php echo $row['movement_type']; ?></td>

    <td><?php echo $row['awb_no']; ?></td>

    <td><?php echo $row['company_name']; ?></td>

    <td><?php echo $row['city']; ?></td>

    <td><?php echo $row['state']; ?></td>

    <td><?php echo $row['item_description']; ?></td>

    <td><?php echo $row['model_no']; ?></td>

    <td><?php echo $row['qty']; ?></td>

</tr>

<?php

    }

} else {

?>

<tr>

    <td colspan="10" class="text-center">

        No Records Found

    </td>

</tr>

<?php } ?>

</tbody>

</table>

<!-- ========================================================= -->
<!-- PAGINATION -->
<!-- ========================================================= -->

<nav>

<ul class="pagination">

<?php

for($i=1; $i<=$total_pages; $i++){

?>

<li class="page-item <?php if($page==$i){ echo 'active'; } ?>">

    <a
        class="page-link"
        href="?page=<?php echo $i; ?>
        &search_awb=<?php echo $search_awb; ?>
        &search_company=<?php echo $search_company; ?>
        &search_movement=<?php echo $search_movement; ?>
        &search_city=<?php echo $search_city; ?>
        &search_state=<?php echo $search_state; ?>
        &from_date=<?php echo $from_date; ?>
        &to_date=<?php echo $to_date; ?>"
    >
        <?php echo $i; ?>
    </a>

</li>

<?php } ?>

</ul>

</nav>

</div>

</div>

<?php include "adminfooter.php"; ?>

<a class="scroll-to-top rounded" href="#page-top">
    <i class="fa fa-angle-up"></i>
</a>

<?php include "logoutpopup.php"; ?>
<?php include "bottomscript.php"; ?>

</div>

</body>

</html>
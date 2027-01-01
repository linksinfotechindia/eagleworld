<?php 
include "db/mysql.php";
include "adminprotect.php";

$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : "";
$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if($itype!='1'){
    $clientcondition="and user_clients in ('".$user_clients."')";
}

$userclient="";
if($user_clients){
    $userclient=" and id in ($user_clients) ";
}

$wherecond="";
$client_name = isset($_REQUEST['client_name']) ? cleartext($_REQUEST['client_name']) : "";

if($client_name){
    $wherecond=" and customer_id='".$client_name."' ";
}

if((!$client_name) && ($user_clients)){
    $wherecond=" and customer_id in ($user_clients) ";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title><?php echo META_TITLE;?></title>
<?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
<div class="container-fluid">

<?php 
$mainTitle = "Reports";
$subTitle = "Delivered Ageing Dashboard";
include "adminbreadcrumb.php";
?>

<form name="frmDashboard" method="POST" action="">
<div class="row mb-4">
    <div class="col-xl-2 col-sm-6"></div>
    <div class="col-xl-2 col-sm-6 text-right">Select Client:</div>
    <div class="col-xl-4 col-sm-6">
        <?php
        $sqlheader = "SELECT * FROM customer_master WHERE isactive='1' $userclient";
        $resheader = mysqli_query($conn,$sqlheader);
        ?>
        <select name="client_name" class="form-control" onchange="this.form.submit()">
            <option value="">ALL</option>
            <?php while($rheader = mysqli_fetch_array($resheader)){ ?>
            <option value="<?php echo $rheader['id']; ?>" <?php if($client_name==$rheader['id']){ echo "selected"; }?>>
                <?php echo $rheader['customer_name']; ?>
            </option>
            <?php } ?>
        </select>
    </div>
</div>
</form>

<div class="row">
<div class="col-xl-10 col-sm-10 mb-10 mx-auto">
<div class="card text-black bg-white o-hidden mb-4">
<div class="card-body">
<div class="mr-5"><strong>DELIVERED AGEING REPORT (From Initiate Date)</strong></div>
</div>

<table class="table table-bordered table-sm" style="font-size:12px;">
<thead>
<tr>
<th>0-1 Day</th>
<th>0-2 Days</th>
<th>0-3 Days</th>
<th>0-4 Days</th>
<th>0-5 Days</th>
<th>6-7 Days</th>
<th>8-10 Days</th>
<th>11-15 Days</th>
<th>16-30 Days</th>
<th>31-90 Days</th>
<th>>90 Days</th>
<th>Total</th>
</tr>
</thead>
<tbody>

<?php
$sql = "SELECT 
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 0 AND 1 THEN 1 ELSE 0 END) AS d1,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 0 AND 2 THEN 1 ELSE 0 END) AS d2,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 0 AND 3 THEN 1 ELSE 0 END) AS d3,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 0 AND 4 THEN 1 ELSE 0 END) AS d4,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 0 AND 5 THEN 1 ELSE 0 END) AS d5,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 6 AND 7 THEN 1 ELSE 0 END) AS d6_7,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 8 AND 10 THEN 1 ELSE 0 END) AS d8_10,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 11 AND 15 THEN 1 ELSE 0 END) AS d11_15,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 16 AND 30 THEN 1 ELSE 0 END) AS d16_30,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) BETWEEN 31 AND 90 THEN 1 ELSE 0 END) AS d31_90,
SUM(CASE WHEN DATEDIFF(current_status_date, initate_date) > 90 THEN 1 ELSE 0 END) AS d90_plus,
COUNT(*) as total
FROM tbl_movement_details
WHERE current_status='DELIVERED'
AND initate_date IS NOT NULL
AND current_status_date IS NOT NULL
$wherecond";

$res = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);

echo "<tr>";

$columns = [
'd1'=>1,'d2'=>2,'d3'=>3,'d4'=>4,'d5'=>5,
'd6_7'=>6,'d8_10'=>8,'d11_15'=>11,
'd16_30'=>16,'d31_90'=>31,'d90_plus'=>91
];

foreach($columns as $colKey => $dayVal){
echo "<td>";
if($data[$colKey]==0){
    echo "0";
}else{
    echo "<a href='list_delivered.php?days=$dayVal&custid=".MyEncoder($client_name)."'>".$data[$colKey]."</a>";
}
echo "</td>";
}

echo "<td><a href='list_delivered.php?days=all&custid=".MyEncoder($client_name)."'>".$data['total']."</a></td>";
echo "</tr>";
?>

</tbody>
</table>
</div>
</div>
</div>

</div>
<?php include "adminfooter.php"; ?>
<?php include "bottomscript.php"; ?>
</div>
</body>
</html>
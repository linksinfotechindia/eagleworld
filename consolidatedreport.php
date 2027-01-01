<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "customer_master";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

$pageheading = " View All Data";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title><?php echo META_TITLE ?> </title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
 
 <script type="text/javascript">
function fetch_select(val)
{
 $.ajax({
 type: 'post',
 url: 'fetch_data.php',
 data: {
  get_option:val
 },
 success: function (response) {
  document.getElementById("new_select").innerHTML=response; 
 }
 });
}

</script>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 


$stateid = $_REQUEST['stateid'];
$cityid = $_REQUEST['cityid'];
$statusid = $_REQUEST['statusid'];
$productid = $_REQUEST['productid'];

if($stateid)
{
	$wherecond = "and cust_state=$stateid ";
}
if($cityid)
{
	$wherecond = "and cust_city=$cityid ";
}
if($statusid)
{
	$wherecond = "and current_status=$statusid ";
}
if($productid)
{
	$wherecond = "and product_id=$productid ";
}




 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Consolidated Report";
 include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">

<div class="card-body">
<div class="table-responsive">
<form name="consolidatedreport" method="post" action="consolidatedreport.php">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<th>Customer State</th>
<td><?
$sqlheader = "SELECT * FROM state_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="stateid" class="form-control" onchange="fetch_select(this.value);">
<option value="">ALL</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>" <?if ($stateid==$rheader['id']){?> selected<?}?>><?=$rheader['statename']?></option>
<?}?>
</select></td>
<th>Customer City</th>
<td><select id="new_select" name="cityid" class="form-control">
<option value="">ALL</option>
</select></td>
</tr>

<tr>
<th>Customer Status</th>
<td>
<?
$sqlheader = "SELECT * FROM status_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="statusid" class="form-control">

<option value="">ALL</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>" <?if ($statusid==$rheader['id']){?> selected<?}?>><?=$rheader['statusname']?></option>
<?}?>
</select>
</td></td>
<th>Loan Product</th>
<td><?
$sqlheader = "SELECT * FROM product_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="productid" class="form-control">

<option value="">ALL</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>" <?if ($productid==$rheader['id']){?> selected<?}?>><?=$rheader['product_name']?></option>
<?}?>
</select></td>

</tr>
<tr>
<td></td>
<td>
<input type="submit" value="Run Report" name="runreport">
<td/>

</tr>


</thead>
<tbody>

</table>
</form>


<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>Customer Name</th>
<th>Loan Product</th>
<th>State</th>
<th>City</th>
<th>Total Amount</th>
<th>Outstanding</th>
<th>Current Status</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT * FROM ".$tblName." where id!='' $wherecond order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php echo $row['customer_name'];?></td>
<td><?php echo getprodutname($conn,$row['product_id']); ?></td>
<td><?php echo getstatename($conn,$row['cust_state']); ?></td>
<td><?php echo getcityname($conn,$row['cust_city']); ?></td>
<td><?php echo $row['loan_amount'];?></td>
<td><?php echo $row['total_outstanding'];?></td>
<td><?php echo getstatusname($conn,$row['current_status']);?></td>
</tr>
</tr>
<?php $i++;}?>
</tbody>
</table>
</div>
</div>
</div>
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
</body>
</html>
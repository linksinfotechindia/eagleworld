<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "campaign_details";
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
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Access Data";
 include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">

<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>Status Id</th>
<th>Status</th>
<th>No Of Customer</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT * FROM status_master order by id desc";
$result = mysqli_query($conn,$sql);
while($row = mysqli_fetch_array($result)){
$stsid=$row['id'];
?>	  
<tr>
<td><?=$stsid;?></td>
<td><?php echo $row['statusname'];?></td>
<td><?php 

$sqlcst = "SELECT count(id)ttlcount FROM customer_master where current_status= '".$stsid."' ";
$allcust = mysqli_query($conn,$sqlcst);
$rwtcust=mysqli_fetch_array($allcust);
?>
<a href="custdata-status.php?id=<?=MyEncoder($stsid);?>"><?=$rwtcust['ttlcount'];?></td>
</tr>
<?php $i++;}?>
</tbody>
</table></form>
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
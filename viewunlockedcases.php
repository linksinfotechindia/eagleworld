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
$uid = isset($_REQUEST['uid'])?MyDecoder($_REQUEST['uid']):"";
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
<th>Loan Ac No</th>
<th>Customer Name</th>
<th>Current Status</th>
<th>Unlock Date </th>
<th>View Details</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT *,DATE_FORMAT(unlockdatetime, '%d-%b-%Y')datetime FROM ".$tblName." where unlockby='$uid' order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php echo getloanacno($conn,$row['cust_id']);?></td>
<td><?php echo getcustomername($conn,$row['cust_id']);?></td>
<td><?php echo getstatusname($conn,$row['cust_status']);?></td>
<td><?php echo $row['datetime'];?></td>
<td>
<a href="unlock-details-cust.php?&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-info btn-xs" title="View Details"><i class="fa fa-eye"></i></a>
</td>
</tr>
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
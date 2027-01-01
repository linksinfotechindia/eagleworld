<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$tblName = "campaign_details";
$createtime=date('Y-m-d h:i:s');

if ($id){
$updatecase ="update $tblName set isunlock='1',unlockby='$loginid',	unlockdatetime='$createtime' where id ='".$id."'";
mysqli_query($conn,$updatecase);
}

if(isset($_REQUEST['submit'])){

$createtimen=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());

    $cid = cleartext($_REQUEST['cid']);
	$newstatusid = cleartext($_REQUEST['newstatusid']);
	$hdbremark = $_REQUEST['hdbremark'];
	
$updatenew = "update campaign_details set newstatus='$newstatusid',newremark='$hdbremark',	updatedatetime='$createtimen' where id='$cid'";
$result = mysqli_query($conn,$updatenew);


$_SESSION['msg'] = "Record Updated Sucussfully";
 echo ("<SCRIPT LANGUAGE='JavaScript'>
 window.location.href='statuswisereport.php?&m=".$m."';
 </SCRIPT>");exit;
}


$pageheading = "Update New Case";
$select ="select * from $tblName where id ='".$id."'";
$ressel=mysqli_query($conn,$select);
$rwsel=mysqli_fetch_array($ressel);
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
 <?php include "adminscripts.php";?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
<?php 
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "New Case";
 include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">

<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<input type="hidden" value="<?=$id ?>" name="cid">
<table class="table table-bordered" width="70%" cellspacing="0">
<tbody>
<tr>
<th width="20%">Customer Name</th>
<td width="30%">Ananya Chaudhari</td>
<th width="20%">Loan Type</th>
<td width="30%">Home Loan</td>
</tr>

<tr>
<th>Loan Amount</th>
<td>20000000</td>
<th>Outstanding</th>
<td>200000</td>
</tr>

<tr>
<th>Current Status</th>
<td colspan="3">Payment will be made by next week</td>
</tr>

<tr>
<th colspan="2">Customer last reply date and location</th>
<td colspan="2"><?=$rwsel['cust_status']?></td>
</tr>

<tr>
<th>Customer Status</th>
<td><?php $custstatus=$rwsel['cust_status'];

$sqlstatus = "SELECT * FROM status_master WHERE id='".$custstatus."'";
$resstatus = mysqli_query($conn,$sqlstatus);
$rwselst=mysqli_fetch_array($resstatus);
echo $rwselst['statusname'];

?>	</td>
<th>Customer Remark</th>
<td>
<?php echo $rwsel['cust_remark']?>
</td>
</tr>

<tr>
<th colspan="2">HDB Employee & Case accessed Detail</th>
<td>001- Sachin Chaudhari </td>
<td>2022-03-22 06:34:39 </td>
</tr>
<tr>
<th colspan="4">HDB Stauts and Remark</th>
</tr>
<tr>
<td colspan="2">
</td>
<td colspan="2">
</td>
</tr>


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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$tblName = "campaign_details";
$createtime=date('Y-m-d h:i:s');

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

$selectcd ="select * from $tblName where id ='".$id."'";
$resselcd=mysqli_query($conn,$selectcd);
$rwselcd=mysqli_fetch_array($resselcd);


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
<th width="40%">Loan Ac No</th>
<td width="60%"><?php echo getloanacno($conn,$rwselcd['cust_id']);?></td>
</tr>
<tr>
<th width="40%">Customer Name</th>
<td width="60%"><?php echo getcustomername($conn,$rwselcd['cust_id']);?></td>
</tr>
<!--
<tr>
<th>Loan Type</th>
<td>Home Loan</td>
</tr>

<tr>
<th>Loan Amount</th>
<td>20000000</td>
</tr>

<tr>
<th>Outstanding</th>
<td>200000</td>
</tr>
-->


<tr>
<th>Customer Status Submitted</th>
<td><?php echo getstatusname($conn,$rwselcd['cust_status']);?>	</td>
</tr>

<tr>
<th>Customer Remark</th>
<td>
<?php echo $rwselcd['cust_remark']?>
</td>
</tr>

<tr>
<th>HDB Status</th>
<td>
<?
$sqlheader = "SELECT * FROM status_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="newstatusid" required class="form-control">

<option value="">Select</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id'];?>" <?if ($rheader['id']==$rwselcd['newstatus']){?> selected<?}?>><?=$rheader['statusname']?></option>
<?}?>
</select>
</td>
</tr>

<tr>
<th>HDB Remark</th>
<td>
<textarea class="form-control" name="hdbremark"><?=$rwselcd['newremark'];?></textarea>
</td>
</tr>

<tr>
<th>Last Updated</th>
<td>
<?
$lastupdated=$rwselcd['updatedatetime'];
if ($lastupdated!='0000-00-00 00:00:00'){echo $lastupdated; }
?>

</td>
</tr>


<tr>
<td colspan="2" style="text-align:center;">
<input type="submit" value="Submit Details" name="submit">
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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "status_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$encodeid = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['submit'])){
	$id = MyDecoder($_REQUEST['id']);
	$encodeid = ($_REQUEST['id']);
	$m = ($_REQUEST['m']);
	$title = cleartext($_REQUEST['title']);
	$description = cleartext($_REQUEST['description']);	
	$templateid= cleartext($_REQUEST['templateid']);	
	$statusview = cleartext($_REQUEST['statusview']);
	$status_category = cleartext($_REQUEST['status_category']);
	$status_belongs_to = cleartext($_REQUEST['status_belongs_to']);

	
if(($title=='')){
$_SESSION['msg'] = "Please Enter valid Title";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='editstatus.php?id=".$encodeid."';
</SCRIPT>");exit;
}

	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	if(!$id){ header("location:liststatus.php"); exit;}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());

if($title){
    $insert = "update status_master set statusname='".$title."',statusdetails = '".$description."',status_category = '".$status_category."',status_belongs_to = '".$status_belongs_to."' where id='".$id."'";

//die($insert);
$result = mysqli_query($conn,$insert);

$_SESSION['msg'] = "Record Updated Sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
 window.location.href='liststatus.php?&m=".$m."';
</SCRIPT>");exit;
}
}

$pageheading = "Edit Status";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$select ="select * from status_master where id ='".$id."'";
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
  <title><?php echo META_TITLE; ?> </title>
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
 $subTitle = "Edit Status";

 include "adminbreadcrumb.php";?>
 <div class="card mb-3">
 <div class="card-header">
 <div class="row">
 <div class="col-md-6">
 <i class="fa fa-table"></i> <?php echo $pageheading?>
 </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="addstatus.php"> Add Status</a> |  <a href="liststatus.php"> List Status</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Status Name</td>
<td><input type="text" name="title" placeholder="Enter Status" class="form-control" value="<?php echo $rwsel['statusname'];?>" required /></td>
</tr>

<tr>
<td>Status Description</td><td>
<input type="text" name="description" placeholder="Enter Description" class="form-control" value="<?php echo $rwsel['statusdetails'];?>"/>
</td>
</tr>

<tr>
<td>Status Category</td>
<td>
<select name="status_category" required class="form-control">
<option value="">Select Option</option>
<option value="L1" <?php if($rwsel['status_category']=="L1"){ echo " selected "; } ?> >L1</option>
<option value="L2" <?php if($rwsel['status_category']=="L2"){ echo " selected "; } ?>>L2</option>
<option value="L3" <?php if($rwsel['status_category']=="L3"){ echo " selected "; } ?>>L3</option>
<option value="L4" <?php if($rwsel['status_category']=="L4"){ echo " selected "; } ?>>L4</option>
</select>
</td>
</tr>

<tr>
<td>Status Beongs to </td>
<td>
<select name="status_belongs_to" required class="form-control">
<option value="">Select Option</option>
<option value="EWE" <?php if($rwsel['status_belongs_to']=="EWE"){ echo " selected "; } ?> >EWE</option>
<option value="Client" <?php if($rwsel['status_belongs_to']=="Client"){ echo " selected "; } ?> >Client</option>
</select>
</td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
<input type="hidden" name="id" value="<?php echo $encodeid;?>"/>
<input type="hidden" name="m" value="<?php echo $mode;?>"/>
</td>
</tr>
</thead>
</table>
</form>
</div>
</div>
<div class="card-footer small text-muted"></div>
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

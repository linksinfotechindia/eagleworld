<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "city_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$encodeid = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['submit'])){
	$id = MyDecoder($_REQUEST['id']);
	$encodeid = ($_REQUEST['id']);
	$m = ($_REQUEST['m']);
$title = cleartext($_REQUEST['title']);
$stateid = cleartext($_REQUEST['stateid']);	
$city_grade = cleartext($_REQUEST['city_grade']);	

	
if(($title=='')){
$_SESSION['msg'] = "Please Enter valid Title";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='editsubcategory.php?id=".$encodeid."';
</SCRIPT>");exit;
}

	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	if(!$id){ header("location:listsubcategories.php"); exit;}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());

if($title){
    $insert = "update city_master set state_id='".$stateid."',cityname = '".$title."',city_grade = '".$city_grade."' where id='".$id."'";
$result = mysqli_query($conn,$insert);

$_SESSION['msg'] = "Record Updated Sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
 window.location.href='listcities.php?&m=".$m."';
</SCRIPT>");exit;
}
}

$pageheading = "Edit City";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$select ="select * from city_master where id ='".$id."'";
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
 $subTitle = "Edit City";

 include "adminbreadcrumb.php";?>
 <div class="card mb-3">
 <div class="card-header">
 <div class="row">
 <div class="col-md-6">
 <i class="fa fa-table"></i> <?php echo $pageheading?>
 </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="addcity.php"> Add City</a> |  <a href="listcities.php"> List Cities</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>


<tr>
<td>Select State</td>
<td>
<?
$sqlheader = "SELECT * FROM state_master WHERE isactive='1' ";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="stateid" class="form-control" required>
<option value="">Select</option>
<?php while($rheader = mysqli_fetch_array($resheader)){ ?>
<option value="<?=$rheader['id']?>" <?if ($rwsel['state_id']==$rheader['id']){?> selected<?}?>><?=$rheader['statename']?></option>
<?}?>
</select>
</td>
</tr>

<tr>
<td>Enter City Name</td>
<td><input type="text" name="title" placeholder="Enter City Name" class="form-control" required value="<?php echo $rwsel['cityname'];?>" /></td>
</tr>

<tr>
<td>City Grade</td>
<td>
<select name="city_grade" required class="form-control">
<option value="">Select Option</option>
<option value="Rural" <?php if($rwsel['city_grade']=="Rural") { echo " selected "; } ?>>Rural</option>
<option value="Major City" <?php if($rwsel['city_grade']=="Major City") { echo " selected "; } ?>>Major City</option>
<option value="Remote" <?php if($rwsel['city_grade']=="Remote") { echo " selected "; } ?>>Remote</option>
<option value="Metro" <?php if($rwsel['city_grade']=="Metro") { echo " selected "; } ?>>Metro</option>
<option value="Special Destination" <?php if($rwsel['city_grade']=="Special Destination") { echo " selected "; } ?>>Special Destination</option>
<option value="Non-Metro" <?php if($rwsel['city_grade']=="Non-Metro") { echo " selected "; } ?>>Non-Metro</option>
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

<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "status_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
	$title = cleartext($_REQUEST['title']);
	$description = cleartext($_REQUEST['description']);	
	$templateid= cleartext($_REQUEST['templateid']);	
	$statusview = cleartext($_REQUEST['statusview']);
	$status_category = cleartext($_REQUEST['status_category']);
	$status_belongs_to = cleartext($_REQUEST['status_belongs_to']);
	
		if(($title=='')){
			 $_SESSION['msg'] = "Please Enter valid name/code";
		 echo ("<SCRIPT LANGUAGE='JavaScript'>
    	 window.location.href='addstatus.php';
		</SCRIPT>");exit;
		}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());

if($title){
	$insert = "insert into status_master (statusname,statusdetails,statusview,status_category,status_belongs_to,isactive) values ('$title','$description','$statusview','$status_category','$status_belongs_to','1')"; 
//	die($insert);

$result = mysqli_query($conn,$insert);
$_SESSION['msg'] = "Record Added Sucussfully";
echo ("<SCRIPT LANGUAGE='JavaScript'>
   window.location.href='liststatus.php';
   </SCRIPT>");exit;
}else{
	 $_SESSION['msg'] = "Status Already exists";
	 echo ("<SCRIPT LANGUAGE='JavaScript'>
    window.location.href='liststatus.php';
    </SCRIPT>");exit;
 }
}

$pageheading = " Add Status";
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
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
  <title>Add Status </title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
 <?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
      <?php 
	   $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Add Status";
	  include "adminbreadcrumb.php";?>
      <div class="card mb-3">
      <div class="card-header">
	<div class="row">
	<div class="col-md-6">
    <i class="fa fa-table"></i><?php echo $pageheading?>
  </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="liststatus.php"> List Status</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Status Name</td>
<td><input type="text" name="title" placeholder="Enter Status" class="form-control" required /></td>
</tr>

<tr>
<td>Status Description</td><td>
<input type="text" name="description" placeholder="Enter Description" class="form-control" />
</td>
</tr>

<tr>
<td>Status Category</td>
<td>
<select name="status_category" required class="form-control">
<option value="">Select Option</option>
<option value="L1">L1</option>
<option value="L2">L2</option>
<option value="L3">L3</option>
<option value="L4">L4</option>
</select>
</td>
</tr>

<tr>
<td>Status Beongs to </td>
<td>
<select name="status_belongs_to" required class="form-control">
<option value="">Select Option</option>
<option value="EWE">EWE</option>
<option value="Client">Client</option>
</select>
</td>
</tr>

<!--
<tr>
<td>View Status To</td>
<td>
<select name="statusview" required class="form-control">
<option value="">Select Option</option>
<option value="1">Admin and User</option>
<option value="2">Only Admin</option>
</select>
</td>
</tr>
-->


<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "state_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
	$title = cleartext($_REQUEST['title']);
	
	if(($title=='')){
	$_SESSION['msg'] = "Please Enter valid name/code";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
    window.location.href='addstate.php';
	</SCRIPT>");exit;
		}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());

if($title){
	$insert = "insert into state_master(statename,isactive,isdeleted) 
	 values('$title','1','0')"; 

$result = mysqli_query($conn,$insert);
$_SESSION['msg'] = "Record Added Sucussfully";
echo ("<SCRIPT LANGUAGE='JavaScript'>
   window.location.href='liststates.php';
   </SCRIPT>");exit;
}else{
	 $_SESSION['msg'] = "State Already exists";
	 echo ("<SCRIPT LANGUAGE='JavaScript'>
    window.location.href='addstate.php';
    </SCRIPT>");exit;
 }
}

$pageheading = " Add State";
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
  <title>Add State </title>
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
 $subTitle = "Add State";
	  include "adminbreadcrumb.php";?>
      <div class="card mb-3">
      <div class="card-header">
	<div class="row">
	<div class="col-md-6">
    <i class="fa fa-table"></i><?php echo $pageheading?>
  </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="liststates.php"> List States</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>State Name</td>
<td><input type="text" name="title" placeholder="Enter State Name" class="form-control" required /></td>
</tr>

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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "customer_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
	
	$image = $_FILES['pic']['name'];
	$ispic="";
	$random=rand();
	if($image != "") {
	$image = uploadFileWidthoutResizenew("pic", "images/", $random,"addcustomer.php"); 
	$val = reset($image);
	if($val){
	$ispic = ",image = '".$val."'";
	}
	}
	   
	$client_name = cleartext($_REQUEST['client_name']);
	$client_code = $_REQUEST['client_code'];
	$primary_contact = cleartext($_REQUEST['primary_contact']);
	$billing_address = cleartext($_REQUEST['billing_address']);
	
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	
	if($client_name){ 
	$insert = "insert into $tblName(customer_name,client_code,client_logo,primary_contact,billing_address,isactive,createtime) 
		 values('$client_name','$client_code','$val','$primary_contact','$billing_address','1','$createtime')";
		$result = mysqli_query($conn,$insert);
		
	$_SESSION['msg'] = "Customer added sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='listcustomer.php';
	</SCRIPT>");exit;

	}
}

$pageheading = " Add New Customer";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    
<title>Add Customer Details</title>
<?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?
$catid= $_REQUEST['catid'];
?>
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
      <?php  
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Add Customer";
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
		  </div><div class="col-md-6" style="text-align:right">
		
<i class="fa fa-table"></i><a href="listcustomer.php"> List Customers</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" enctype="multipart/form-data">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>

<tr>
<td>Client Name</td>
<td><input type="text" name="client_name" placeholder="Enter Client Name" class="form-control" required /></td>
</tr>

<tr>
<td style="width:40%">Client Code</td>
<td><input type="text" name="client_code" placeholder="Enter Client Code" maxlength="4" class="form-control" required /></td>
</tr>

<tr>
<td style="width:40%">Attach Logo</td>
<td><input type="file" name="pic" class="form-control" required /></td>
</tr>


<tr>
<td>Primary Contact Person and Details</td>
<td><input type="text" name="primary_contact" placeholder="Enter Contact Person Name" class="form-control" required /></td>
</tr>


<tr>
<td>Primary Billing Address</td>
<td><input type="text" name="billing_address" placeholder="Enter Billing Address" class="form-control" required /></td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
<input type="reset" name="reset" value="Reset"/>
</td>

</tr>
</thead>
</table>
</form>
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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "vendor_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";

     
     
if(isset($_REQUEST['submit'])){
	$vendor_name = cleartext($_REQUEST['vendor_name']);
	$vendor_code = $_REQUEST['vendor_code'];
	$vendor_address = $_REQUEST['vendor_address'];
	$phoneno = cleartext($_REQUEST['phoneno']);
	$emailid = $_REQUEST['emailid'];
	$vendor_type= cleartext($_REQUEST['vendor_type']);

	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	
if($vendor_name){ 
	$insert = "insert into vendor_master (vendor_name,vendor_code,phoneno,vendor_email,address,vendor_type,isactive,createdate) 
	 values('$vendor_name','$vendor_code','$phoneno','$emailid','$vendor_address','$vendor_type','1','$createtime')";
	$result = mysqli_query($conn,$insert);
	
	$_SESSION['msg'] = "Vendor added sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='listvendor.php';
	</SCRIPT>");exit;
}

}

$pageheading = " Add User";

$action = isset($_REQUEST['action'])?MyDecoder($_REQUEST['action']):"";//exit;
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
    
<title>Add User</title>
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
 $subTitle = "Add Vendor";
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
		  </div><div class="col-md-6" style="text-align:right">
		
<i class="fa fa-table"></i><a href="listvendor.php"> List Vendor</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" name="add_vendor">
<input type="hidden" name="userid" value="<?=$userid;?>">
<table class="table table-bordered" id="adduser" width="100%" cellspacing="0">
<thead>


<tr>
<td>Vendor Name * </td>
<td><input type="text" name="vendor_name" placeholder="Enter Vendor Name" class="form-control" required  /></td>
</tr>

<tr>
<td>Vendor Code * </td>
<td><input type="text" name="vendor_code" placeholder="Enter Vendor Code" class="form-control" required /></td>
</tr>

<tr>
<td>Vendor Address * </td>
<td><input type="text" name="vendor_address" placeholder="Enter Vendor Address" class="form-control" required /></td>
</tr>

<tr>
<td>Phone No</td>
<td><input type="text" name="phoneno" placeholder="Enter Phone No" class="form-control" /></td>
</tr>

<tr>
<td>Email ID </td>
<td><input type="text" name="emailid" placeholder="Enter Email ID" class="form-control" required /></td>
</tr>


<tr>
<td>Vendor Type * </td>
<td>
<select name="vendor_type" class="form-control">
<option value="">Select Status</option>
<option value="A">A</option>
<option value="B">B</option>
</select>
</td>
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
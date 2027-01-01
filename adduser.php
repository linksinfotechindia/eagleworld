<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "user_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";

     

if(isset($_REQUEST['submit'])){
	$title = cleartext($_REQUEST['title']);
	$employeecode = $_REQUEST['employeecode'];
	$phoneno = cleartext($_REQUEST['phoneno']);
	$emailid = cleartext($_REQUEST['emailid']);
	$password= cleartext($_REQUEST['password']);
	
$clients = $_POST['cust_id'];
$clientlist='';
foreach ($clients as $a){
    $clientlist= $clientlist."".$a.",";
}

$clientlist=trim($clientlist, ',');


if(($title=='')){
$_SESSION['msg'] = "Please Enter Name";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='adduser.php';
</SCRIPT>");exit;
}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	
if($title){ 
	$insert = "insert into user_master (employeename,employeecode,phoneno,emailid,epassword,user_clients,isactive,type,itype,createdate) 
	 values('$title','$employeecode','$phoneno','$emailid','$password','$clientlist','1','user','2','$createtime')";
	$result = mysqli_query($conn,$insert);
	
	$_SESSION['msg'] = "User added sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='listuser.php';
	</SCRIPT>");exit;
}

 else { // echo "helo123";exit;
$_SESSION['msg'] = "Please Enter valid Title";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='adduser.php';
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
 $subTitle = "Add User";
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
		  </div><div class="col-md-6" style="text-align:right">
		
<i class="fa fa-table"></i><a href="listuser.php"> List User</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" name="add_product">
<input type="hidden" name="userid" value="<?=$userid;?>">
<table class="table table-bordered" id="adduser" width="100%" cellspacing="0">
<thead>


<tr>
<td>Employee Name * </td>
<td><input type="text" name="title" placeholder="Enter Employee Name" class="form-control" required  /></td>
</tr>

<tr>
<td>Employee Code * </td>
<td><input type="text" name="employeecode" placeholder="Enter Employee Code" class="form-control" required /></td>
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
<td>Password * </td>
<td><input type="text" name="password" placeholder="Enter Password" class="form-control" required /></td>
</tr>

<tr>
<td>Customer Name </td>
<td>
<?
$sqlheader = "SELECT * FROM customer_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="cust_id[]" id="cust_id[]" class="form-control" multiple required>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['customer_name']?></option>
<?}?>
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
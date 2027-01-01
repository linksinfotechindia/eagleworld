<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}$tblName = "user_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$encodeid = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['submit'])){
	$id = MyDecoder($_REQUEST['id']);
	$encodeid = ($_REQUEST['id']);
	$m = ($_REQUEST['m']);
	
	$clients = $_POST['cust_id'];
$clientlist='';
foreach ($clients as $a){
    $clientlist= $clientlist."".$a.",";
}

$clientlist=trim($clientlist, ',');


	$title = cleartext($_REQUEST['title']);
	$employeecode = $_REQUEST['employeecode'];
	$phoneno = cleartext($_REQUEST['phoneno']);
	$emailid = cleartext($_REQUEST['emailid']);
	$password= cleartext($_REQUEST['password']);

	
	
if(($title=='')){
$_SESSION['msg'] = "Please Enter valid Name";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='edituser.php?id=".$encodeid."';
</SCRIPT>");exit;
}
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
if(!$id){ header("location:listuser.php"); exit;}
	
	
	$sqchk = "select * from $tblName where id = '".$id."'";
	$reschk = mysqli_query($conn,$sqchk);
	$nr = mysqli_num_rows($reschk);
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());


if($title){
$update = "update $tblName set employeename = '".$title."',employeecode = '".$employeecode."',emailid = '".$emailid."',phoneno = '".$phoneno."', epassword = '".$password."',user_clients='".$clientlist."' where id='".$id."'";
$result = mysqli_query($conn,$update);
	
$_SESSION['msg'] = "Record Updated Sucussfully";
 echo ("<SCRIPT LANGUAGE='JavaScript'>
 window.location.href='listuser.php?&m=".$m."';
 </SCRIPT>");exit;
}
	
}

$pageheading = " Edit User";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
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
  <title><?php echo META_TITLE;?></title>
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
 $subTitle = "Edit User";
	  include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div><div class="col-md-6" style="text-align:right">

<i class="fa fa-table"></i><a href="adduser.php"> Add User</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>

<tr>
<td>Employee Name * </td>
<td><input type="text" name="title" placeholder="Enter Employee Name" class="form-control" value="<?php echo $rwsel['employeename']?>" required  /></td>
</tr>

<tr>
<td>Employee Code * </td>
<td><input type="text" name="employeecode" placeholder="Enter Employee Code" class="form-control" value="<?php echo $rwsel['employeecode']?>" required /></td>
</tr>



<tr>
<td>Phone No</td>
<td><input type="text" name="phoneno" placeholder="Enter Phone No" value="<?php echo $rwsel['phoneno']?>" class="form-control" /></td>
</tr>

<tr>
<td>Email ID </td>
<td><input type="text" name="emailid" placeholder="Enter Email ID" class="form-control"  value="<?php echo $rwsel['emailid']?>" required /></td>
</tr>

<tr>
<td>Password * </td>
<td><input type="text" name="password" placeholder="Enter Password" class="form-control"  value="<?php echo $rwsel['epassword']?>" required /></td>
</tr>


<tr>
<td colspan="2">
<table width="100%">
<tr>
<td width="50%">
<?
$sqlheader = "SELECT * FROM customer_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<input type="checkbox" id="customer_a" name="cust_id[]" value="<?=$rheader['id']?>">&nbsp;<?=$rheader['customer_name']?> <br />
<?}?>
<br>
<input type="button" onclick="addclient('<?php echo $rwsel['employeecode']; ?>');" value="Add Client" >
</td>

<td>
<div id="viewclients">
<?
$sqlclnt = "SELECT * FROM user_master where employeecode='".$rwsel['employeecode']."' ";
$resclient = mysqli_query($conn,$sqlclnt);
while($rclnt = mysqli_fetch_array($resclient)){
$cliendadded=$rclnt['user_clients']; 

$sub_str = explode(",", $cliendadded);
$array = [];
foreach ($sub_str as $string) {
   if($string){ ?>
   <input type="button" value="X" onclick="removecustomer('<?php echo $rwsel['employeecode'];?>','<?php echo $string;?>')">&nbsp;<?php echo getcustname($conn,$string); ?> <br/>
   <?php
   }
}
}
?>
</div>

</td>

</tr></table>

</td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
<input type="reset" name="reset" value="Reset"/>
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
  <script language="JavaScript">
  function addclient(uid)
  {
	  var userid=uid;
	  var array = []
	  var checkboxes = document.querySelectorAll('input[type=checkbox]:checked')
//alert(checkboxes);
var allvalues;
allvalues='';
for (var i = 0; i < checkboxes.length; i++) {
  array.push(checkboxes[i].value)
  a=checkboxes[i].value;
  //alert(a);
  allvalues=allvalues+','+a;
}
//alert(userid);
//alert(allvalues);

q="addclienttouser";

$.ajax({
 type: 'post',
 url: 'dataapi.php',
 data: {
	q:q,	
	userid:userid,	
	allvalues:allvalues
 },
 success: function (data) {
  //alert(data);
	$('#viewclients').html(data);
 }
 });
	  
	  
	  
  }
  
  function removecustomer(a,b)
  {
	 //alert(a);
	 //alert(b);
	 var userid=a;
	 var clientid=b;
	 q="removecustomer";
	$.ajax({
		 type: 'post',
		 url: 'dataapi.php',
		 data: {
			q:q,	
			userid:userid,	
			clientid:clientid
		 },
		 success: function (data) {
		  alert(data);
		  $('#viewclients').html(data);
		  // $("#viewclients").hide();
		 }
		 });
		 //$("#viewclients").show();
	 
  }
  </script>
  
</body>
</html>
<?php
function getcustname($conn,$id){ 
	$sqlc ="select * from customer_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$customer_name = $rows['customer_name'];
	return $customer_name;
}
?>
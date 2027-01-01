<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "branch_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
    $customer_id = cleartext($_REQUEST['customer_id']);
	$branch_code = cleartext($_REQUEST['branch_code']);
	$region = cleartext($_REQUEST['region']);
	$branch_name = cleartext($_REQUEST['branch_name']);
	$branch_address = $_REQUEST['branch_address'];
	$stateid = cleartext($_REQUEST['stateid']);
	$cityid = cleartext($_REQUEST['cityid']);
	$pin_code = $_REQUEST['pin_code'];
	$gst_no = cleartext($_REQUEST['gst_no']);
	$city_grade = cleartext($_REQUEST['city_grade']);
	$branch_type = cleartext($_REQUEST['branch_type']);
	$oda_type = cleartext($_REQUEST['oda_type']);
	
	
	
	if(($customer_id=='')){
	$_SESSION['msg'] = "Please Enter Customer";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='addbranch.php';
	</SCRIPT>");exit;
	}
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
if($customer_id){ 
	$insert = "insert into $tblName(customer_id,branch_type,branch_code,branch_name,branch_address,state_id,city_id,pin_code,gst_no,region,grade_name,oda_type,isactive,isdeleted,added_date) 
	 values('$customer_id','$branch_type','$branch_code','$branch_name','$branch_address','$stateid','$cityid','$pin_code','$gst_no','$region','$city_grade','$oda_type','1','0','$createtime')";
	$result = mysqli_query($conn,$insert);
	//die();
	 $_SESSION['msg'] = "Record Added Sucussfully";
	echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.location.href='listbranches.php';
	</SCRIPT>");exit;
}
else {
	 $_SESSION['msg'] = "Please Enter valid Name";
	 echo ("<SCRIPT LANGUAGE='JavaScript'>
     window.location.href='addbranch.php';
    </SCRIPT>");exit;
 }
}

$pageheading = "Add Branch";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";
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

<script type="text/javascript">
function fetch_select(val)
{
 $.ajax({
 type: 'post',
 url: 'fetch_data.php',
 data: {
  get_option:val
 },
 success: function (response) {
  document.getElementById("new_select").innerHTML=response; 
 }
 });
}


function fetch_city_grade(val)
{
 $.ajax({
 type: 'post',
 url: 'fetch_city_grade.php',
 data: {
  get_id:val
 },
 success: function (response) {
 //document.getElementById("city_grade").innerHTML=response; 
 document.getElementById("city_grade").value = response;
 }
 });
}

</script>

<title><?=META_TITLE;?> </title>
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
 $subTitle = "Add Branch";
 include "adminbreadcrumb.php";?>
<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div><div class="col-md-6" style="text-align:right">
<i class="fa fa-list"></i><a href="upload_bulk_branches.php"> Upload Bulk Branches</a> | 
<i class="fa fa-table"></i><a href="listbranches.php"> List Branches</a> 

</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" name="add_branch">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Customer Name</td>
<td>
<?
$sqlheader = "SELECT * FROM customer_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="customer_id" class="form-control" required>
<option value="">Select Customer</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['customer_name']?></option>
<?}?>
</select>
</td>
</tr>

<tr>
  <td>Branch Code</td>
  <td><input type="text" name="branch_code" placeholder="Enter Branch Code" class="form-control" required /></td>
</tr>

<tr>
  <td>Branch Name</td>
  <td><input type="text" name="branch_name" placeholder="Enter Branch Name" class="form-control" required /></td>
</tr>


<tr>
  <td>Branch Address</td>
  <td><input type="text" name="branch_address" placeholder="Enter Branch Address" class="form-control" required /></td>
</tr>


<tr>
<td style="width:30%">Select Region</td>
<td>
<select name="region" class="form-control" required>
<option value="">Select Region</option>
<option value="East">East</option>
<option value="West">West</option>
<option value="South">South</option>
<option value="North">North</option>

</select>
</td>
</tr>


<tr>
<td style="width:30%">Select State</td>
<td>
<?
$sqlheader = "SELECT * FROM state_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="stateid" class="form-control" onchange="fetch_select(this.value);" required>
<option value="">Select State</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['statename']?></option>
<?}?>
</select>
</td>
</tr>


<tr>
<td>Select City Name</td>
<td>
<select id="new_select" name="cityid" class="form-control" onchange="fetch_city_grade(this.value);" required>
<option>Select City</option>
</select>
</td>
</tr>

<tr>
<td>Grade Name</td>
<td><input type="text" name="city_grade" id="city_grade" class="form-control" readonly ></td>
</tr>

<tr>
  <td>Pin Code</td>
  <td><input type="text" name="pin_code" placeholder="Enter Pin Code" class="form-control" required /></td>
</tr>

<tr>
  <td>GST No</td>
  <td><input type="text" name="gst_no" placeholder="Enter GST No" class="form-control" required /></td>
</tr>


<tr>
<td style="width:30%">ODA Type</td>
<td>
<select name="oda_type" class="form-control" required>
<option value="">Select Type</option>
<option value="Y">ODA</option>
<option value="N">Non ODA</option>
</select>
</td>
</tr>



<tr>
<td style="width:30%">Branch Type</td>
<td>
<select name="branch_type" class="form-control" required>
<option value="">Select Branch Type</option>
<option value="Branch">Branch</option>
<option value="Zone">Zone</option>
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
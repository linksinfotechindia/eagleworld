<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "asset_subtype_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
$asset_id = cleartext($_REQUEST['asset_id']);
$sub_asset_name = cleartext($_REQUEST['sub_asset_name']);	

if(($sub_asset_name=='')){
$_SESSION['msg'] = "Please Enter valid name";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='add_sub_asset_type.php';
</SCRIPT>");exit;
}
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
if($sub_asset_name){
$insert = "insert into asset_subtype_master (asset_id,asset_subtype_name,isactive) values('$asset_id','$sub_asset_name','1')"; 
$result = mysqli_query($conn,$insert);
$_SESSION['msg'] = "Record Added Sucussfully";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='add_sub_asset_type.php';
</SCRIPT>");exit;
}else{
echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='add_sub_asset_type.php';
	</SCRIPT>");exit;
}
}
$pageheading = " Add Asset Sub Type";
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
  
 <title>Manage Asset Sub Type </title>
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
$subTitle = "Add Asset Sub Type";
include "adminbreadcrumb.php";?>
<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>

<tr>
<td>Select Asset Type</td>
<td>
<?
$sqlheader = "SELECT * FROM asset_type_master WHERE isactive='1' ";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="asset_id" class="form-control" required>
<option value="">Select</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['asset_name']?></option>
<?}?>
</select>
</td>
</tr>

<tr>
<td>Enter Sub Asset Name</td>
<td><input type="text" name="sub_asset_name" placeholder="Enter Sub Asset Name" class="form-control" required /></td>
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




<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th >Sr No.</th>
<th>Asset Type</th>
<th>Sub Asset Type</th>

</tr>
</thead>
<tbody>
<?
$sql = "SELECT * FROM ".$tblName." order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php echo $i;?></td>
<td><?php echo getassetname($conn,$row['asset_id']);?></td>
<td><?php echo $row['asset_subtype_name'];?></td>

</tr>
</tr>
<?php $i++;}?>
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
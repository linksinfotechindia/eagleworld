<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
header("location:index.php");exit;

}$tblName = "product_master";

$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$encodeid = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

if(isset($_REQUEST['submit'])){
	$id = MyDecoder($_REQUEST['id']);
	$encodeid = ($_REQUEST['id']);
	$m = ($_REQUEST['m']);
	$title = cleartext($_REQUEST['title']);
	$prcode = cleartext($_REQUEST['prcode']);
	$description = $_REQUEST['description'];	

if($title){
    $insert = "update product_master set product_code='".$prcode."',product_name='".$title."',description = '".$description."' where id='".$id."'";

$result = mysqli_query($conn,$insert);

$_SESSION['msg'] = "Record Updated Sucussfully";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='listloanproduct.php?&m=".$m."';
</SCRIPT>");exit;
}
}
$pageheading = "Edit Loan Products";
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$select ="select * from product_master where id ='".$id."'";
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
$subTitle = "Edit Product";
include "adminbreadcrumb.php";?>
<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i> <?php echo $pageheading?>
</div><div class="col-md-6" style="text-align:right">
<i class="fa fa-table"></i><a href="addloanproduct.php"> Add Product</a> |  <a href="listloanproduct.php"> List Products</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>

<tr>
<td>Product Name</td>
<td><input type="text" name="title" placeholder="Enter Product Name" class="form-control"  value="<?php echo $rwsel['product_name']?>" required /></td>
</tr>
<tr>
<td>Product Code</td>
<td><input type="text" name="prcode" placeholder="Enter Product Code" class="form-control" value="<?php echo $rwsel['product_code']?>" required /></td>
</tr>

<tr>
<td>Product Description</td><td>
<input type="text" name="description" id="description" value="<?php echo $rwsel['description']?>" placeholder="Product Description" class="form-control" />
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
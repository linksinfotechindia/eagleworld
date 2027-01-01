<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}

$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";

if(isset($_POST["submit_file"]))
{
	
$createtime=date('Y-m-d h:i:s');
	
$filename = $_FILES["excel"]["tmp_name"];
$file = fopen($filename, "r");
 $count = 0;
 
//echo "Filename is " . $filename;

while (($csv = fgetcsv($file, 10000, ",")) !== FALSE)
{
  $loanno = $csv[0];
  $crstatus = $csv[1];
  $remark = $csv[2];
   
  $sql="update customer_master set current_status='$crstatus',remark='$remark' where loan_no='$loanno' ";
  mysqli_query($conn,$sql);
 }

echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.location.href='listcustomer.php';
	</SCRIPT>");exit;
 
}




$pageheading = " Import Cutomer Data";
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
  <title>Add Customers</title>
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
 $subTitle = "Import Data";
	  include "adminbreadcrumb.php";?>
      <div class="card mb-3">
      <div class="card-header">
	<div class="row">
	<div class="col-md-6">
    <i class="fa fa-table"></i><?php echo $pageheading?>
  </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="listcustomer.php"> List Customer</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" enctype="multipart/form-data">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Upload Excel File</td>
<td><input type="file" name="excel" class="form-control" required /></td>
</tr>


<tr>
<td></td>
<td>
<input type="submit" name="submit_file" value="Submit"/>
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
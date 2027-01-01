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
  $custname = $csv[1];
  $custmob = $csv[2];
  $custemail = $csv[3];
  $cstate = $csv[4];
  $ccity = $csv[5];
  $cbranch = $csv[6];
  $productid = $csv[7];
  $loanamount = $csv[8];
  $outstanding = $csv[9];
  $crstatus = $csv[10];
  $remark = $csv[11];
   
  $sql="INSERT INTO customer_master (loan_no,customer_name,cust_mobile,cust_email,cust_state,cust_city,cust_branch,product_id,loan_amount,total_outstanding,current_status,remark,isactive,createtime) VALUES ('$loanno','$custname','$custmob','$custemail','$cstate','$ccity','$cbranch','$productid','$loanamount','$outstanding','$crstatus','$remark','1','$createtime')";
 //echo $sql;
 mysqli_query($conn,$sql);
 }

echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.location.href='listcustomer.php';
	</SCRIPT>");exit;
 
}




$pageheading = " Import Cutomer Data";
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";



function writetofile($myFile)
{

        header('HTTP/1.1 200 OK');
        header('Cache-Control: no-cache, must-revalidate');
        header("Pragma: no-cache");
        header("Expires: 0");
        header("Content-type: text/csv");
        header("Content-Disposition: attachment; filename=$myFile");
        readfile($myFile);
        exit;
}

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
<td colspan="2" style="text-align:center;">Upload .csv file <a href="#">(Click here to view file format)</a></td>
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
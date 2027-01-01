<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "customer_master";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

$pageheading = " View All Data";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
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
  <title><?php echo META_TITLE ?> </title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
 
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

</script>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 


$fromdate = $_REQUEST['fromdate'];
$todate = $_REQUEST['todate'];


if($fromdate)
{
$cond = " and unlockdatetime>='$fromdate' ";
}
if($todate)
{
$cond =" and unlockdatetime<='$todate' ";
}


 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Consolidated Report";
 include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">

<div class="card-body">
<div class="table-responsive">
<form name="usercasedetails" method="post" action="usercasedetails.php">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<th>From Date</th>
<td>
<input type="date" name="fromdate" class="form-control">
</td>
<th>To Date</th>
<td>
<input type="date" name="todate" class="form-control">
</td>
</tr>

<tr>
<td colspan="4" style="text-align:center;">
<input type="submit" value="Run Report" name="runreport">
<td/>

</tr>


</thead>
<tbody>

</table>
</form>


<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>User Name</th>
<th>Total Cases</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT unlockby,count(*)ct FROM campaign_details where cust_id!='0' $cond group by unlockby ";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php 
if ($row['unlockby']){
echo getemployeename($conn,$row['unlockby']);
}else
{
	echo "Pending Cases";
}	
?></td>
<td><a href="viewunlockedcases.php?uid=<?=MyEncoder($row['unlockby']);?>"><?php echo $row['ct'];?></a></td>
</tr>
</tr>
<?php $i++;}?>
</tbody>
</table>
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
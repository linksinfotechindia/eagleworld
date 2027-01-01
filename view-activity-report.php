<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "campaign_view_click";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$cmid = isset($_REQUEST['cmid'])?MyDecoder($_REQUEST['cmid']):"";


$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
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
  <title>Campaign Details</title>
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
 $subTitle = getcampaignname($conn,$cmid);
	  include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">
		
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">

<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>Customer Name</th>
<th>Email Status</th>
<th>Response Date Time</th>
<th>Submitted City</th>
<th>Submitted State</th>
</tr>
</thead>
         
<tbody>
<?php
$sql = "SELECT * FROM ".$tblName." where campaign_id='$cmid' order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){?>
<tr>
<td><?php 
$cust_id=$row['cust_id'];

//echo "Cust id is ".$cust_id;

$select ="select * from customer_master where id='$cust_id' ";
$ressel=mysqli_query($conn,$select);
$rwsel=mysqli_fetch_array($ressel);
echo $rwsel['customer_name'];
?></td>
<td><?php
$btnname=$row['action_type'];
if ($btnname=='EMAILRD')
{?>
<a class="btn-warning" href="#" style="border-radius:5px;color:#fff;padding:5px;"> Email Open/ Read </a >	
<?}
if ($btnname=='EMAILPN')
{
?>
<a class="btn-primary" href="#" style="border-radius:5px;color:#fff;padding:5px;">Clicked Pay Now</a>
<?}
if ($btnname=='ST')
{
?>
<a class="btn-success" href="view-customer-reply.php?cmid=<?php echo MyEncoder($cmid);?>" style="border-radius:5px;color:#fff;padding:5px;">Submit Status/ Remark</a>
<?}?>
</td>
<td><?php echo $row['action_date'];?></td>
<td><?php echo $row['cityname'];?></td>
<td><?php echo $row['statename'];?></td>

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
    <script>
	$(document).ready(function() { 
$("#chkall").click(function() {
var ititle = $("#ititle").val();//alert(ititle);
$('.chk').attr('checked', true);


	

});
/*
 $("#files").change(function(){alert("Hfgdfi");
              var $fileUpload = $("#files").val();
			 alert(fileUpload); return false;
        });*/
});
</script>
  </div>
</body>

</html>

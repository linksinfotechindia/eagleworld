<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "campaign_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

$pageheading = " List Customer";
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
  <title>List Campaign</title>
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
 $subTitle = "List Campaign Details";
	  include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">
		
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>Type</th>
<th>Campaign Name</th>
<th>View Response</th>
<th>Customer Status</th>
<th>Template Name</th>
<th>Run Date</th>
</tr>
</thead>
         
<tbody>
<?php
$sql = "SELECT * FROM ".$tblName." where campaigntype='EMAIL' order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){?>
<tr>
<td><?php echo $row['campaigntype'];?></td>
<td><a href="view-activity-report.php?cmid=<?php echo MyEncoder($row['id']);?>"><?php echo $row['campaignname'];?></a></td>
<td><a href="view-customer-reply.php?cmid=<?php echo MyEncoder($row['id']);?>">Cust Responses</td>
<td>
<?php if ($row['statusid']){ echo getstatusname($conn,$row['statusid']); }else {echo "All customers"; }?>
</td>
<td><?php 
$templateid=$row['templateid'];
$selectem ="select * from layout_master where id = '".$templateid."' ";
$resselem=mysqli_query($conn,$selectem);
$rwselem=mysqli_fetch_array($resselem);
echo $rwselem['layout_name'];

?></td>
<td><?php echo $row['rundate'];?></td>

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

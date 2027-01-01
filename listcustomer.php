<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "customer_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";



if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= ""; }
$pageheading = " List Customer";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

if(isset($_REQUEST['action'])&&($_REQUEST['action'])){//exit;
	$action = MyDecoder($action);
	if($action=='trash'){
		$itext = "Pages trashed";
	 $sql1 = "update ".$tblName." set isdeleted='1' where id='".$id."'";//exit;
	$result1 = mysqli_query($conn,$sql1);
	header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='restore'){
			$itext = "Pages restored";
		 $sql1 = "update ".$tblName." set isdeleted='0' where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
	header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='delete'){
			$itext = "Pages deleted";
		 $sql1 = "delete from ".$tblName." where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		$sql1 = "delete from ".$tblName." where parentid='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='changeStatus'){ //exit;
			$itext = "Pages Status changed";
		 if($id){
		$newstat = $_REQUEST['newstatus'];
		  $sql = "update ".$tblName." set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}
	}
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
  <title>List Customer</title>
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
 $subTitle = "List All Customer";
	  include "adminbreadcrumb.php";?>
	  
	  <div class="card mb-3">
        <div class="card-header">
		<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div>

<div class="col-md-6" style="text-align:right">
<span  align="right">
<a href="?&m=trash">Trash</a> | 
<a href="?&m=active">Active</a>
</span> &nbsp;&nbsp;&nbsp;&nbsp;
						
<i class="fa fa-table"></i><a href="addcustomer.php"> Add Customer</a>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>			   
<th>Sr No.</th>
<th>Customer ID</th>
<th>Customer Name</th>
<th>Status</th>
<th>Edit</th>
<th>Delete</th>
</tr>
</thead>
         
<tbody>
<?php
$sql = "SELECT * FROM ".$tblName." order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){?>
<tr>
<td><?php echo $i;?></td>
<td><?php echo $row['id'];?></td>
<td><?php echo $row['customer_name'];?></td>
<td><a href="<?php echo $_SERVER['PHP_SELF'];?>?action=<?php echo MyEncoder('changeStatus');?>&id=<?php echo MyEncoder($row['id']);?>&newstatus=<?php echo ($row['isactive'])? 0 : 1;?>" title="Click to <?php echo ($row['isactive'])? "Deactivte" : "Activate";?> "><img src="images/<?php echo ($row['isactive'])? "on" : "off";?>.png" border="0"/></a></td>
				
<td>
<a href="editcustomer.php?&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode;?>" class="btn btn-info btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
				</td>
				
				<td>
<?php if($row['isdeleted'] == '0'){?>
  <a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('trash');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-danger btn-xs" title="Delete" onclick="return confirm('Are you sure you want to trash this record?')"><i class="fa fa-trash-o"></i></a>
  <?php }else{?>
<a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('restore');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-primary btn-xs" title="Restore" onclick="return confirm('Are you sure you want to Restore this record?')"><i class="fa fa-refresh" aria-hidden="true"></i></a>
<a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('delete');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-info btn-xs" title="Delete" onclick="return confirm('Are you sure you want to Delete this record?')"><i class="fa fa-trash-o"></i></a>
<?php }?>
</td>
</tr>
</tr>
<?php $i++;}?>
</tbody>
</table></form>
</div>
<div style="text-align:center;">
<form name="exportexcel" action="excelcustomerdata.php" method="POST">
<input type="submit" name="submit" value="Export To Excel" class="btn-success" style="border-radius:5px;color:#fff;padding:5px;">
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
    <script>
	$(document).ready(function() { 
$("#chkall").click(function() {
var ititle = $("#ititle").val();//alert(ititle);
$('.chk').attr('checked', true);

});
});
</script>
  </div>
</body>
</html>
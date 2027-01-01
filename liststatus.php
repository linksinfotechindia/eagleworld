<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "status_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";


// Check if the form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_GET['action'])) {
    foreach ($_POST as $key => $value) {
        // Look for keys that start with order_id_
        if (strpos($key, 'order_id_') === 0) {
            // Extract the ID from the field name
            $statusId = str_replace('order_id_', '', $key);
            $newOrder = mysqli_real_escape_string($conn, $value);
            
            // Only update if the value is numeric to prevent errors
            if (is_numeric($newOrder)) {
                $updateSql = "UPDATE " . $tblName . " SET status_order = '$newOrder' WHERE id = '$statusId'";
                mysqli_query($conn, $updateSql);
            }
        }
    }
    // Refresh the page to show updated results
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= " and isactive='1'"; }
$pageheading = " List All Status";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

if(isset($_REQUEST['action'])&&($_REQUEST['action'])){
	$action = MyDecoder($action);
	if($action=='trash'){
	$sql1 = "update ".$tblName." set isdeleted='1' where id='".$id."'";//exit;
	$result1 = mysqli_query($conn,$sql1);
	header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='restore'){
		 $sql1 = "update ".$tblName." set isdeleted='0' where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='delete'){
			$itext = "Jobs deleted";
		 $sql1 = "delete from ".$tblName." where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='changeStatus'){ //exit;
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
  <title><?php echo META_TITLE ?> </title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "List Status";
 include "adminbreadcrumb.php";?>
	  
<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div><div class="col-md-6" style="text-align:right">
		  
<span  align="right">
<a href="?&m=trash">Trash</a> | 
<a href="?&m=active">Active</a>
</span> &nbsp;&nbsp;&nbsp;&nbsp;
										
<i class="fa fa-table"></i><a href="addstatus.php"> Add Status</a>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<th >Status Id.</th>
<th>Status Name</th>
<th>Pending From</th>
<th>Active</th>
<th>Order</th>
<th>Edit</th>
<th>Delete</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT * FROM ".$tblName." order by status_order ";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php echo $row['id'];?></td>
<td><?php echo $row['statusname'];?></td>
<td><?php echo $row['status_belongs_to'];?></td>
<td><a href="<?php echo $_SERVER['PHP_SELF'];?>?action=<?php echo MyEncoder('changeStatus');?>&id=<?php echo MyEncoder($row['id']);?>&newstatus=<?php echo ($row['isactive'])? 0 : 1;?>" title="Click to <?php echo ($row['isactive'])? "Deactivte" : "Activate";?> "><img src="images/<?php echo ($row['isactive'])? "on" : "off";?>.png" border="0"/></a></td>

<td>
    <input type="text" 
           name="order_id_<?php echo $row['id']; ?>" 
           value="<?php echo $row['status_order']; ?>" 
           style="width:70px;" 
           class="form-control">
</td>
<td>
<a href="editstatus.php?&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode;?>" class="btn btn-info btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
</td>
<td>
<?php if($row['isdeleted'] == '0'){?>
<a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('trash');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-danger btn-xs" title="Delete" onclick="return confirm('Are you sure you want to trash this record?')"><i class="fa fa-trash-o"></i></a>
<?php }else{ ?>
<a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('restore');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-primary btn-xs" title="Restore" onclick="return confirm('Are you sure you want to Restore this record?')"><i class="fa fa-refresh" aria-hidden="true"></i></a>
<a href="<?php echo $_SERVER['PHP_SELF'];?>?&action=<?php echo MyEncoder('delete');?>&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-info btn-xs" title="Delete" onclick="return confirm('Are you sure you want to Delete this record?')"><i class="fa fa-trash-o"></i></a>
<?php }?>
</td>
</tr>
<?php $i++;}?>

<tr>
<td colspan="4"></td>
<td colspan="3"><input type="submit" value="Update Order"></td>

</tr>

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
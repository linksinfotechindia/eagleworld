<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "product_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['search'])){
	$mode = $_REQUEST['m'];
	$title = $_REQUEST['title'];
	//$query = "select * from ".$tblName." where id!='0'";
	$condition .= (isset($_REQUEST['title'])&&($_REQUEST['title']))?" And title like '%".$_REQUEST['title']."%'":"";
	//$condition .= (isset($_REQUEST['department'])&&($_REQUEST['department']))?" And ((department ='".$_REQUEST['department']."' )||(subdept ='".$_REQUEST['department']."'))":"";
	$condition .= (isset($_REQUEST['department'])&&($_REQUEST['department']))?" And ((department ='".$_REQUEST['department']."' ))":"";
	$condition .= (isset($_REQUEST['designation'])&&($_REQUEST['designation']))?" And ((designation ='".$_REQUEST['designation']."' ))":"";
   
	 if($mode == 'trash'){
	 $condition .= "and isdeleted='1'";}else{  $condition .=" and isactive='1'";}
}else{
//$query = "select * from ".$tblName." where id!='0'";
  if($mode == 'trash'){
	 $condition .= " and isdeleted='1'";}else{  $condition .=" and isactive='1'";}
}

if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= " and isactive='1'"; }
$pageheading = " List All Products";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['idArr'])){
	$id = $_REQUEST['idArr'];
	 $m = $_REQUEST['m'];
	//print_r($id);
	$idString = implode(",",$id);
	//echo $idString;
	$createtime=date('Y-m-d h:i:s');
	$ip_address = getHostByName(getHostName());
	if($m=="trash"){
		 $sql = "delete from ".$tblName." WHERE id IN ($idString)";
	}else{
		 $sql = "update ".$tblName." set isdeleted='1' WHERE id IN ($idString)";
	} //exit;
	$res = mysqli_query($conn,$sql);
	$insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$loginid','$idString','Multiple updates record deleted','updates','$createtime','$ip_address')";
	$res = mysqli_query($conn,$insert);
	/*	echo ("<SCRIPT LANGUAGE='JavaScript'>
    window.alert('Records deleted')
    window.location.href='listdepartment.php';
    </SCRIPT>");*/
	header("location:".$_SERVER['HTTP_REFERER']);exit;
}
if(isset($_REQUEST['action'])&&($_REQUEST['action'])){//exit;
	$action = MyDecoder($action);
	if($action=='trash'){
		$itext = "Jobs trashed";
	 $sql1 = "update ".$tblName." set isdeleted='1' where id='".$id."'";//exit;
	$result1 = mysqli_query($conn,$sql1);
	 $insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$loginid','$id','$itext','$tblName','$createtime','$ip_address')";
	$res = mysqli_query($conn,$insert);
	header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='restore'){
			$itext = "Jobs restored";
		 $sql1 = "update ".$tblName." set isdeleted='0' where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		$insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$loginid','$id','$itext','$tblName','$createtime','$ip_address')";
		$res = mysqli_query($conn,$insert);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='delete'){
			$itext = "Jobs deleted";
		 $sql1 = "delete from ".$tblName." where id='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		$sql1 = "delete from ".$tblName." where parentid='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		$sql1 = "delete from subdepartment where parentid='".$id."'";//exit;
		$result1 = mysqli_query($conn,$sql1);
		
		$insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$loginid','$id','$itext',,'$tblName','$createtime','$ip_address')";
		$res = mysqli_query($conn,$insert);
		header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='changeStatus'){ //exit;
			$itext = "Jobs Status changed";
		 if($id){
		$newstat = $_REQUEST['newstatus'];
		  $sql = "update ".$tblName." set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$loginid','$id','$itext',,'$tblName','$createtime','$ip_address')";
		$res = mysqli_query($conn,$insert);
		$msg = "Status changed successfully!";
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
 $subTitle = "List Loan Products";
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
										
<i class="fa fa-table"></i><a href="addloanproduct.php"> Add Loan Products</a>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th >Sr No.</th>
<th>Product Code</th>
<th>Product Name</th>
<th>Active</th>
<th>Edit</th>
<th>Delete</th>
</tr>
</thead>
<tbody>
<?
$sql = "SELECT * FROM ".$tblName." ".$wherecond." order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
?><?php 
while($row = mysqli_fetch_array($result)){?>
					  
<tr>
<td><?php echo $i;?></td>
<td><?php echo $row['product_code'];?></td>
<td><?php echo $row['product_name'];?></td>
<td><a href="<?php echo $_SERVER['PHP_SELF'];?>?action=<?php echo MyEncoder('changeStatus');?>&id=<?php echo MyEncoder($row['id']);?>&newstatus=<?php echo ($row['isactive'])? 0 : 1;?>" title="Click to <?php echo ($row['isactive'])? "Deactivte" : "Activate";?> "><img src="images/<?php echo ($row['isactive'])? "on" : "off";?>.png" border="0"/></a></td>
<td>
<a href="editloanproduct.php?&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode;?>" class="btn btn-info btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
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
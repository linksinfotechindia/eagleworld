<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "products";

$page_type = isset($_REQUEST['pageid'])?MyDecoder($_REQUEST['pageid']):"";

$sqlpt = "SELECT * FROM subcategories where id='$page_type' order by id asc";
$resultpt = mysqli_query($conn,$sqlpt);
$rowpt = mysqli_fetch_array($resultpt);
$subcatid=$rowpt['id'];
$showpagetype=$rowpt['page_type'];

$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
if(isset($_REQUEST['search'])){
	$mode = $_REQUEST['m'];
	$title = $_REQUEST['title'];

	$condition .= (isset($_REQUEST['title'])&&($_REQUEST['title']))?" And title like '%".$_REQUEST['title']."%'":"";
	
	$condition .= (isset($_REQUEST['department'])&&($_REQUEST['department']))?" And ((department ='".$_REQUEST['department']."' ))":"";
	$condition .= (isset($_REQUEST['designation'])&&($_REQUEST['designation']))?" And ((designation ='".$_REQUEST['designation']."' ))":"";
   
	 if($mode == 'trash'){
	 $condition .= "and isdeleted='1'";}else{  $condition .=" and isdeleted = '0'";}
}else{

  if($mode == 'trash'){
	 $condition .= " and isdeleted='1'";}else{  $condition .=" and isdeleted = '0'";}
}

if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= " and isdeleted='0'"; }
$pageheading = " List Uploaded Data";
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
	} 
	$res = mysqli_query($conn,$sql);
	
	header("location:".$_SERVER['HTTP_REFERER']);exit;
}
if(isset($_REQUEST['action'])&&($_REQUEST['action'])){//exit;
	$action = MyDecoder($action);
	if($action=='trash'){
	 $itext = "Record trashed";
	 $sql1 = "update ".$tblName." set isdeleted='1' where id='".$id."'";$result1 = mysqli_query($conn,$sql1);
	 header("location:".$_SERVER['HTTP_REFERER']);exit;
	}else if($action=='restore'){
	$itext = "Record restored";
	$sql1 = "update ".$tblName." set isdeleted='0' where id='".$id."'";//exit;
	$result1 = mysqli_query($conn,$sql1);
	header("location:".$_SERVER['HTTP_REFERER']);exit;
	}
	else if($action=='delete'){
	$itext = "Record deleted";
	$sql1 = "delete from ".$tblName." where id='".$id."'";//exit;
	$result1 = mysqli_query($conn,$sql1);
	}
	else if($action=='changeStatus'){ //exit;
	$itext = "Record Status changed";
	if($id){
	$newstat = $_REQUEST['newstatus'];
	$sql = "update ".$tblName." set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
	mysqli_query($conn,$sql);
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
  <!-- Navigation-->
 <?php include "leftpanel.php";?>
  <div class="content-wrapper">
  <div class="container-fluid">
  <?php 
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "List Data";
 include "adminbreadcrumb.php";?>

<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<h4> <?=$rowpt['name'];?> </h4>
</div><div class="col-md-6" style="text-align:right">
  
<span  align="right">
<a href="?&m=trash">Trash</a> | 
<a href="?&m=active">Active</a>
</span> &nbsp;&nbsp;&nbsp;&nbsp;

	
<i class="fa fa-table"></i><a href="add-data.php?pageid=<?=MyEncoder($rowpt['id']);?>"> Upload <?=$rowpt['name'];?></a>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">

<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<thead>
<tr>
<th>Sr No.</th>
<th>Category</th>

<?if ($showpagetype=='1'){?>
<th>File Name</th>
<th>View File</th>
<?}?>


<?if ($showpagetype=='2'){?>
<th>Video Name</th>
<th>Open Video</th>
<?}?>

<?if ($showpagetype=='3'){?>
<th>YouTube Video Title</th>
<th>Open Link</th>
<?}?>

<?if ($showpagetype=='4'){?>
<th>Website Name</th>
<th>Website URL</th>
<?}?>

<?if ($showpagetype=='5'){?>
<th>MS Office File Name</th>
<th>Open File</th>
<?}?>

<th>Status</th>
<th>Delete</th>
</tr>
</thead>
<tbody>
<?
	
include "pagination.php";
if(isset($_GET["page"]))
$page = (int)$_GET["page"];
else
$page = 1;

$setLimit = 15;
$pageLimit = ($page * $setLimit) - $setLimit;
	
$sql = "SELECT * FROM ".$tblName." where subcatid='$subcatid' order by id desc ";
	$result = mysqli_query($conn,$sql);
	$i = $pageLimit +1;
	$srno = 1;
	?><?php 
	while($row = mysqli_fetch_array($result)){?>
	  
<tr>
<td><?php echo $i;?></td>
<td><?php 
$ctitem=$row['catid'];
$select ="select * from categories where id = '".$ctitem."' ";
$ressel=mysqli_query($conn,$select);
$rwsel=mysqli_fetch_array($ressel);
echo $rwsel['name'];
?></td>
<td><?php echo $row['title'];?></td>

<?if ($showpagetype=='1'){?>
<td style="text-align:center;"><a href="./pdf/<?php echo $row['pdf'];?>" target="_blank"><img src="images/pdficon.png"></td>
<?}?>


<?if ($showpagetype=='2'){?>
<td style="text-align:center;"><a href="./video/<?php echo $row['video'];?>" target="_blank"><img src="images/videoicon.png"></td>
<?}?>

<?if ($showpagetype=='3'){?>
<td style="text-align:center;"><a href="<?php echo $row['youtube'];?>" target="_blank"><img src="images/youtubeicon.png"></td>
<?}?>

<?if ($showpagetype=='4'){?>
<td style="text-align:center;"><a href="<?php echo $row['websiteurl'];?>" target="_blank"><img src="images/websiteicon.png"></td>
<?}?>

<?if ($showpagetype=='5'){?>
<td style="text-align:center;"><a href="<?php echo $row['msoffice'];?>" target="_blank"><img src="images/msofficeicon.png"></td>
<?}?>


<td style="text-align:center;"><a href="<?php echo $_SERVER['PHP_SELF'];?>?action=<?php echo MyEncoder('changeStatus');?>&id=<?php echo MyEncoder($row['id']);?>&newstatus=<?php echo ($row['isactive'])? 0 : 1;?>" title="Click to <?php echo ($row['isactive'])? "Deactivte" : "Activate";?> "><img src="images/<?php echo ($row['isactive'])? "on" : "off";?>.png" border="0"/></a></td>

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
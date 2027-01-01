<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

$page_type = isset($_REQUEST['pageid'])?MyDecoder($_REQUEST['pageid']):"";


$sqlpt = "SELECT * FROM subcategories where id='$page_type' order by id asc";
$resultpt = mysqli_query($conn,$sqlpt);
$rowpt = mysqli_fetch_array($resultpt);
$subcatid=$rowpt['id'];
$pagename=$rowpt['name'];
$pagtype=$rowpt['page_type'];



$tblName = "products";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
if(isset($_REQUEST['submit'])){
	$pageid = cleartext($_REQUEST['pageid']);
	$catid = $_REQUEST['catid'];
	$subcatid = $_REQUEST['subcatid'];
    $createtime=date('Y-m-d h:i:s');
    $ip_address = getHostByName(getHostName());
	
if($pageid=='1')
{
	$filename = cleartext($_REQUEST['filename']);
	$pdfname = $_FILES['pdf']['name'];
	
	if ($filename==''){$filename=$pdfname;}
	$targetfolder = "pdf/";
	$targetfolder = $targetfolder . basename( $_FILES['pdf']['name']) ;
	if(move_uploaded_file($_FILES['pdf']['tmp_name'], $targetfolder))
	{
	$insert = "insert into $tblName(catid,subcatid,title,pdf,isactive,createtime,ip_address) 
	 values('$catid','$subcatid','$filename','$pdfname','1','$createtime','$ip_address')";
	$result = mysqli_query($conn,$insert);
	}
}


if($pageid=='2')
{
	$videoname = cleartext($_REQUEST['videoname']);
	$video = $_FILES['video']['name'];
	
	if ($videoname==''){$videoname=$video;}
	$targetfolder = "video/";
	$targetfolder = $targetfolder . basename( $_FILES['video']['name']) ;
	if(move_uploaded_file($_FILES['video']['tmp_name'], $targetfolder))
	{
	$insert = "insert into $tblName(catid,subcatid,title,video,isactive,createtime,ip_address) 
	 values('$catid','$subcatid','$videoname','$video','1','$createtime','$ip_address')";
	$result = mysqli_query($conn,$insert);
	}
}


if($pageid=='3')
{
	$youtubename = cleartext($_REQUEST['youtubename']);
	$youtubelink = cleartext($_REQUEST['youtubelink']);
	
	if($youtubelink)
	{
	$insert = "insert into $tblName(catid,subcatid,title,youtube,isactive,createtime,ip_address) 
	 values('$catid','$subcatid','$youtubename','$youtubelink','1','$createtime','$ip_address')";
	$result = mysqli_query($conn,$insert);
	}
}

$sendpid=MyEncoder($subcatid);

$_SESSION['msg'] = " Record added sucussfully.";
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='add-data.php?pageid=$sendpid';
</SCRIPT>");
exit;
}

$pageheading = " Add ".$pagename;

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
<title><?=META_TITLE;?> </title>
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
 $subTitle = "Add ".$pagename;
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
          <h4><?php echo $pageheading?></h4>
		  </div><div class="col-md-6" style="text-align:right">
		
<i class="fa fa-table"></i><a href="view-data.php?pageid=<?=MyEncoder($page_type);?>"> List <?=$pagename;?></a> 
</div>
		  </div>

<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" enctype="multipart/form-data" name="add_product">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td style="width:30%">Select Category</td>
<td>
<?
$sqlheader = "SELECT * FROM categories WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="catid" required class="form-control">

<option value="">Select</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['name']?></option>
<?}?>
</select>
</td>
</tr>

<input type="hidden" name="pageid" value="<?=$pagtype;?>">
<input type="hidden" name="subcatid" value="<?=$subcatid;?>">
<?if ($pagtype=='1'){?>
<tr>
  <td>File Name</td>
  <td><input type="text" name="filename" placeholder="Enter File Name" class="form-control" /></td>
</tr>

<tr>
  <td>Upload File</td>
  <td><input type="file" name="pdf"  class="form-control" required /></td>
</tr>
<?}?>


<?if ($pagtype=='2'){?>
<tr>
  <td>Video Name</td>
  <td><input type="text" name="videoname" placeholder="Enter File Name" class="form-control" /></td>
</tr>

<tr>
  <td>Upload Video</td>
  <td><input type="file" name="video" required class="form-control"/></td>
</tr>
<?}?>


<?if ($pagtype=='3'){?>
<tr>
  <td>YouTube Video Name</td>
  <td><input type="text" name="youtubename" placeholder="Enter Video Name" class="form-control" required /></td>
</tr>

<tr>
  <td>Youtube Link</td>
  <td><input type="text" name="youtubelink" placeholder="Enter URL" class="form-control" required /></td>
</tr>
<?}?>


<?if ($pagtype=='4'){?>
<tr>
  <td>Website Name</td>
  <td><input type="text" name="title" placeholder="Enter File Name" class="form-control" required /></td>
</tr>

<tr>
  <td>Website URL</td>
  <td><input type="text" name="youtubelink" placeholder="Enter URL" class="form-control" required /></td>
</tr>
<?}?>

<?if ($pagtype=='5'){?>
<tr>
  <td>File Name</td>
  <td><input type="text" name="title" placeholder="Enter File Name" class="form-control" required /></td>
</tr>

<tr>
  <td>Upload PPT/DOC/Excel File</td>
  <td><input type="text" name="youtubelink" placeholder="Enter URL" class="form-control" required /></td>
</tr>
<?}?>


<?if ($pagtype=='6'){?>
<tr>
  <td>Image Name</td>
  <td><input type="text" name="title" placeholder="Enter File Name" class="form-control" required /></td>
</tr>

<tr>
  <td>Upload Image</td>
  <td><input type="text" name="youtubelink" placeholder="Enter URL" class="form-control" required /></td>
</tr>
<?}?>

<!--
<tr>
  <td>Upload File</td>
  <td><input type="file" name="pic1"  class="form-control"/></td>
</tr>

<tr>
  <td>Upload File</td>
  <td><input type="file" name="pic2"  class="form-control"/></td>
</tr>

<tr>
  <td>Upload File</td>
  <td><input type="file" name="pic3"  class="form-control"/></td>
</tr>
-->
<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
<input type="reset" name="reset" value="Reset"/>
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
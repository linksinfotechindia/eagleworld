<?php require_once "db/mysql.php"; 
include "adminprotect.php";
$path =  $_SERVER['HTTP_REFERER']; 
?>
<?
$action = (isset($_REQUEST['action']) && ($_REQUEST['action']))? $_REQUEST['action'] : 0;
$id = (isset($_REQUEST['id']) && ($_REQUEST['id']))? MyDecoder($_REQUEST['id']) : 0;
$pid = (isset($_REQUEST['pid']) && ($_REQUEST['pid']))? $_REQUEST['pid'] : 0;
$col = (isset($_REQUEST['col']) && ($_REQUEST['col']))? $_REQUEST['col'] : 0;
$filename = (isset($_REQUEST['pic']) && ($_REQUEST['pic']))? $_REQUEST['pic'] : 0;
$adminid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$newtime = date("Y/m/d H:i:s");
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
if($action=='trashcat'){
	if($id){
		$sql1 = "update category set isdeleted='1' where id='".$id."'";
		$result1 = mysqli_query($conn,$sql1);
		$insert = "insert into notifications(aid,rowid,itext,tname,createtime,ip_address) values('$adminid','$id','Category Trashed','category','$createtime','$ip_address')";
		$res = mysqli_query($conn,$insert);
	}
}if($action=='restorecat'){
	if($id){
	 $sql1 = "update category set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Restored succussfully!");
	}
}if($action=='deletecat'){
	if($id){
	 $sql1 = "delete from category where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "catstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update category set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashans'){
	if($id){
	 $sql1 = "update quizanswers set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restoreans'){
	if($id){
	 $sql1 = "update quizanswers set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deleteans'){
	if($id){
	 $sql1 = "delete from quizanswers where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}
if($action == "ansstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update quizanswers set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashquiz'){
	if($id){
	 $sql1 = "update quiz set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restorequiz'){
	if($id){
	 $sql1 = "update quiz set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deletequiz'){
	if($id){
	 $sql1 = "delete from quiz where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}
if($action == "quizstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update quiz set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashdist'){
	if($id){
	 $sql1 = "update dictionary set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restoredist'){
	if($id){
	 $sql1 = "update dictionary set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
		
}if($action=='deletedist'){
	if($id){
	 $sql1 = "delete from dictionary where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "diststatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update dictionary set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashnewsl'){
	if($id){
	 $sql1 = "update newsletter set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restorenewsl'){
	if($id){
	 $sql1 = "update newsletter set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deletenewsl'){
	if($id){
	 $sql1 = "delete from newsletter where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "newslstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update newsletter set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashcontact'){
	if($id){
	 $sql1 = "update contactus set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restorecontact'){
	if($id){
	 $sql1 = "update contactus set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deletecontact'){
	if($id){
	 $sql1 = "delete from contactus where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "contactstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update contactus set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashpage'){
	if($id){
	 $sql1 = "update pages set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restorepage'){
	if($id){
	 $sql1 = "update pages set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deletepage'){
	if($id){
	 $sql1 = "delete from pages where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "pagesstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update pages set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action=='trashnews'){
	if($id){
	 $sql1 = "update news set isdeleted='1' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
	}
}if($action=='restorenews'){
	if($id){
	 $sql1 = "update news set isdeleted='0' where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Restored succussfully!");
	}
}if($action=='deletenews'){
	if($id){
	 $sql1 = "delete from news where id='".$id."'";
	$result1 = mysqli_query($conn,$sql1);
		//Alert("Record Deleted succussfully!");
	}
}
if($action == "newsstatus"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update news set isactive = ".$_REQUEST['newstatus']." where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "Status changed successfully!";
	}
}
if($action == "removenewsimage"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update news set ".$col." = '' where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "image removed successfully!";
	}
}


if($action == "removeeventimage"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update event set ".$col." = '' where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "image removed successfully!";
	}
}



if($action == "removeproductimage"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update product set ".$col." = '' where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "image removed successfully!";
	}
}


if($action == "removesubproductimage"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
		 $sql = "update subproduct set ".$col." = '' where id = '".$id."'";
		mysqli_query($conn,$sql);
		$msg = "image removed successfully!";
	}
}


if($action == "removeformpdf"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
        $sql = "update solution set ".$col." = '' where id = '".$id."'"; 
		mysqli_query($conn,$sql);
		$msg = "pdf  removed successfully!";
	}
}

if($action == "removeproductpdf"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
        $sql = "update product set ".$col." = '' where id = '".$id."'"; 
		mysqli_query($conn,$sql);
		$msg = "pdf  removed successfully!";
	}
}

if($action == "removecasestudypdf"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
        $sql = "update casestudy set ".$col." = '' where id = '".$id."'"; 
		mysqli_query($conn,$sql);
		$msg = "pdf  removed successfully!";
	}
}



if($action == "removesubproductpdf"){
	if($id){
		$newstat = $_REQUEST['newstatus'];
        $sql = "update subproduct set ".$col." = '' where id = '".$id."'"; 
		mysqli_query($conn,$sql);
		$msg = "pdf  removed successfully!";
	}
}


?>
<?
echo ("<SCRIPT LANGUAGE='JavaScript'>
  
    window.location.href='".$path."';
    </SCRIPT>");
//header("location:".$_SERVER['HTTP_REFERER']);
exit;
?>
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "tbl_status_trails";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$awb = isset($_REQUEST['awb'])?MyDecoder($_REQUEST['awb']):"";



if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= ""; }
$pageheading = " List Movements";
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
  <title>Movement Tracking</title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>

<style>
.modal-content{
    font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif,"Apple Color Emoji","Segoe UI Emoji","Segoe UI Symbol";
	font-size: 1rem;
	line-height: 1.5;
	color:#212529;
	text-align:left;
	text-decoration: none;
}
.modal-content form-control{
	padding: .25rem .5rem;
    font-size: .875rem;
    line-height: 1.5;
    border-radius: .2rem;
}

.modal-content btn{
background-color: cyan;
}

/* The Modal (background) */
.mymodalbox {
  display: none; 
  position: fixed; /* Stay in place */
  z-index: 1; /* Sit on top */
  padding-top: 10px; /* Location of the box */
  left: 270px;
  top: 40px;
  width: 50%; /* Full width */
  height: 85%; /* Full height */
  overflow: scroll; /* Enable scroll if needed */
  background-color: rgb(0,0,0); /* Fallback color */
  background-color: rgba(255 254 254 / 100%); /* Black w/ opacity */
  border-style: solid;
  border-width:1px;
  overflow-x: hidden;
 
}

</style>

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
 $subTitle = "Movement Tracking Details";
	  include "adminbreadcrumb.php";?>
	  
	  <div class="card mb-3">
        <div class="card-header">
		<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
</div>
</div>
<div class="card-body">
<?php 
$selecttm ="select * from tbl_movement_details where awb_no ='".$awb."'";
$ressel=mysqli_query($conn,$selecttm);
$rwsel=mysqli_fetch_array($ressel);
?>
 

<div class="table-responsive">
<table class="table table-bordered" width="100%" cellspacing="0">
<tr>
<td><strong>Customer Name</strong></td>
<td><?php echo getcustomername($conn,$rwsel['customer_id']);?></td>
</tr>
<tr>
<td><strong>AWB No</strong></td>
<td><?php echo $rwsel['awb_no']?></td>
</tr>
<tr>
<td><strong>Initiate Date</strong></td>
<td><?php  echo date('Y-m-d', strtotime($rwsel['initate_date']));?></td>
</tr>
<tr>
<td><strong>From and To Branch</strong></td>
<td><?php echo $rwsel['pickup_from_branch_name']?> - <?php echo $rwsel['to_branch_name']?></td>
</tr>

</table>

<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" width="100%" cellspacing="0">

<thead>
<tr>
<th>Date</th>
<th>Status</th>
<th>Remark</th>
<th nowrap>Added By</th>
</tr>
</thead>
         
<tbody>

<?php
$sql = "SELECT * FROM ".$tblName." where awb_no='$awb' order by id asc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){
	$data_id=$row['id'];
	?>
<tr>
<td nowrap><?php  echo date('d-m-Y', strtotime($row['change_date']));?></td>
<td><?php echo getstatusname($conn,$row['new_status']);?></td>
<td><?php echo $row['remark'];?></td>
<td><?php echo $row['added_by'];?></td>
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
	
	function getDisplayField(val)
	{
		//alert(val);
		if (val=='9' || val=='11' || val=='13')
		{
			$("#hideRow").show();
		}
		else
		{
			$("#hideRow").hide();
		}
	}

	
	function changeMovementStaus(val)
	{
		var hdnId=val;
		$.ajax({
				url: "show_modal_data.php",
				type: "POST",
				data: {
				hdnId:hdnId
				},
				success: function(data){
				//alert(data);
				//var modal = document.getElementById("ViewActivityData");   
				//modal.style.display = "none";
				var modal = document.getElementById("divStatusChange");
				$('#divStatusChange').html(data);
				modal.style.display = "block"; 
				}
			});
			//span.onclick = function() {
			//modal.style.display = "none";
			//}
	}
	
	
	function closeWinModal() {
			var modal = document.getElementById("divStatusChange"); 
			modal.style.display = "none";
	}

	
$(document).ready(function(){
    $('#myModal').on('show.bs.modal', function (e) {
       // var rowid = $(e.btnClick).data('id');
		var hdnId=$("#btnClick").attr("data-id"); 
		alert(hdnId);
		$.ajax({
            type : 'post',
            url : 'show_modal_data.php', //Here you will fetch records 
            data :  'hdnId='+ hdnId, //Pass $id
            success : function(data){
			//alert(data);
            //$('.fetched-data').html(data);//Show fetched data from database
			$('#fetched-data').html(data);
            }
        });
     });
});

</script>


</div>
</body>
</html>
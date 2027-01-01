<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "tbl_status_trails";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

$wherecondition='';
$employee_code = isset($_REQUEST['employee_code'])?$_REQUEST['employee_code']:"";
$fromdate = isset($_REQUEST['fromdate'])?$_REQUEST['fromdate']:"";
$todate = isset($_REQUEST['todate'])?$_REQUEST['todate']:"";
 
if ($employee_code){ $wherecondition ="and added_by='".$employee_code."' "; }
if ($fromdate){ $wherecondition = $wherecondition ." and added_date >='".$fromdate."' "; }
if ($todate){ $wherecondition = $wherecondition ." and added_date <='".$todate."' "; }


if(($mode == 'trash') && ($loginid =='1')){
	$condition.= " and isdeleted='1'";
}else{ $condition.= ""; }
$pageheading = " List Statuswise Report";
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
  <title>Statuswise Report</title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
<style>
.table td, .table th {
    padding: 0.2rem !important;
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
 $subTitle = "List User Report";
	?>
<div class="card mb-3">
    <div class="card-header">
	<div class="card-body">
	
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
<tr>
<td>Select User</td>
<td>
<?
$sqlheader = "SELECT * FROM user_master where isactive='1' order by id ";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="employee_code" id="employee_code" class="form-control" style="width:300px;">
<option value="">All</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['employeecode']?>" <?php if ($employee_code==$rheader['employeecode']){echo "selected"; }?>><?=$rheader['employeename']?></option>
<?}?>
</select>
</td>
<td>From Date</td>
<td><input type="date" name="fromdate" class="form-control" style="width:150px;" value="<?php echo $fromdate; ?>"></td>
<td>To Date</td>
<td><input type="date" name="todate" class="form-control" style="width:150px;" value="<?php echo $todate; ?>"></td>
<td style="text-align:center;">
<input type="submit" value="Get Data" name="seachdata">
</td>
</tr>
</table>

<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">

<?php
if(isset($_REQUEST['seachdata'])){
?>
<tr>
<td> <strong>Status Name </strong></td>
<td> <strong>Total Count </strong></td>
</tr>

<tr>
<td> New Entry</td>
<?php
$sql_ne = "SELECT count(*) as ttlcountne FROM tbl_movement_details where id<>'' and added_by_ewel_employee='".$employee_code."' ";
$resultne = mysqli_query($conn,$sql_ne);
$rowne = mysqli_fetch_array($resultne);
$ttlcountne=$rowne['ttlcountne'];
?>
<td><?php echo $ttlcountne ;?></td>
</tr>


<?
$sqlheader = "SELECT * FROM status_master order by id ";
$resheader = mysqli_query($conn,$sqlheader);
while($rheader = mysqli_fetch_array($resheader)){?>
<tr>
<td nowrap>
<?=$rheader['statusname']; ?><br/>
</td>
<?php
$sql = "SELECT count(*) as ttlcount FROM ".$tblName." where id<>'' ".$wherecondition." and new_status='".$rheader['id']."' order by id desc";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_array($result);
$ttlcount=$row['ttlcount'];
?>
<td><?php echo $ttlcount ;?></td>
</tr>
<?php } 
} ?>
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
		if (val=='9' || val=='11')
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

function getStatusData()
{
	alert("SAC");
}

</script>


</div>
</body>
</html>
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "tbl_movement_details";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
 $title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";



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
  <title>List Movements</title>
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
 $subTitle = "List In Scan Entries";
	?>
	  
	  <div class="card mb-3">
        <div class="card-header" style="padding: 0.1rem 0.25rem !important;">
		
<div class="card-body">

<form name="searc_edit" method="POST">
<table>
<tr>
<td>AWB No</td>
<td><input type="text" name="awbnumber" value="<?php echo $_REQUEST['awbnumber'];?>"></td>
<td>Customer Call ID</td>
<td><input type="text" name="customercallid" value="<?php echo $_REQUEST['customercallid'];?>"></td>
<td><input type="submit" name="seachdata" value="Search Data"></td>
</tr>

</table>
</form>
<?php
$whrcondition=" where id='0' ";
if(isset($_REQUEST['seachdata'])){
	$awbnumber = $_REQUEST['awbnumber'];
	$customercallid = $_REQUEST['customercallid'];
	$whrcondition=" where id is not null ";
	
	if($awbnumber=='' && $customercallid=='')
	{
		die("AWB Number and Customer Call ID both cannot be blank.");
	}
	
	
	if($awbnumber){$whrcondition .=" and awb_no='".$awbnumber."' "; }
	if($customercallid){$whrcondition .=" and customer_call_id='".$customercallid."' "; }
}	
	
?>
<div class="mymodalbox" id="divStatusChange"></div>
  

<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">
<br><br>
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>


<th nowrap>Change Status</th>
<th nowrap>Initiate Date</th>
<th nowrap>AWB No</th>
<th nowrap>Customer Call_ID</th>
<th nowrap>Customer Name</th>
<th nowrap>Inititated By</th>
<th nowrap>Pickup From Branch Code</th>
<th nowrap>Pickup From Branch Name</th>
<th nowrap>From Branch State</th>
<th nowrap>To Branch Code</th>
<th nowrap>To Branch Name</th>
<th nowrap>Assets Type</th>
<th nowrap>Qty</th>
<th nowrap>Asset SR No#</th>
<th nowrap>Pickup Confirmation Date from User</th>
<th nowrap>AWB_DATE</th>
<th nowrap>Delivered Date</th>
<th nowrap>EWE Status</th>
<th nowrap>EWE Status Date</th>
<th nowrap>Pickup_Vendor_Align_Date</th>
<th nowrap>Pickup_Vendor_name</th>
<th nowrap>Delivered_vendor name</th>
<th nowrap>Remark</th>
<th nowrap>Edit</th>
</tr>
</thead>
         
<tbody>
<?php
$sql = "SELECT * FROM ".$tblName." ".$whrcondition." order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){
	$data_id=$row['Id'];
	?>
<tr>
<td><a href="change_status_data_view.php?hdnId=<?php echo $data_id;?>" class="btn btn-info btn-lg" style="line-height: 0.7 !important;"> Action</a></td>
<td nowrap><?php  echo date('d-m-Y', strtotime($row['initate_date']));?></td>
<td nowrap><?php echo $row['awb_no'];?></td>
<td nowrap><?php echo $row['customer_call_id'];?></td>
<td nowrap><?php echo getcustomername($conn,$row['customer_id']);?></td>
<td nowrap><?php echo $row['inititated_by'];?></td>
<td nowrap><?php echo $row['pickup_from_branch_code'];?></td>
<td nowrap><?php echo $row['pickup_from_branch_name'];?></td>
<td nowrap><?php echo getstatename($conn,$row['from_branch_state']);?></td>
<td nowrap><?php echo $row['to_branch_code'];?></td>
<td nowrap><?php echo $row['to_branch_name'];?></td>
<td nowrap><?php echo getassetname($conn,$row['assets_type']);?></td>
<td nowrap><?php echo $row['asset_qty'];?></td>
<td nowrap><?php echo $row['asset_sr_no'];?></td>
<td nowrap><?php  if ($row['pickup_confirmation_date_user']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['pickup_confirmation_date_user'])); } ?></td>
<td nowrap><?php  if ($row['awb_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['awb_date'])); } ?></td>
<td nowrap><?php  if ($row['delivered_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['delivered_date'])); } ?></td>
<td nowrap><?php echo $row['current_status'];?></td>
<td nowrap><?php echo "DATE";?></td>
<td nowrap><?php  if ($row['pickup_vendor_align_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['pickup_vendor_align_date'])); } ?></td>
<td nowrap><?php  echo getvendorname($conn,$row['pickup_vendor_name']); ?></td>
<td nowrap><?php echo $row['dispatched_through_vendor'];?></td>
<td nowrap><?php echo $row['remark'];?></td>
<td nowrap>
<a href="edit_entry.php?&id=<?php echo MyEncoder($row['id']);?>" class="btn btn-info btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
</td>
				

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
			$("#hideRow").hide();
			$("#hideRow1").hide();
			$("#hideRow1a").hide();
			$("#hideRow2").hide();
			$("#hideRow3").hide();
			$("#hideRow4").hide();
			
		
		if (val=='6' || val=='9' || val=='11' || val=='27')
		{
			$("#hideRow").show();
			$("#hideRow1").show();
			$("#hideRow1a").show();
			
		}
		
		
		if (val=='12' || val=='13')
		{
			$("#hideRow").show();
			$("#hideRow2").show();
		}
		
		
		if (val=='13')
		{
			$("#hideRow3").show();
		}
		
		if (val=='14' || val=='15' || val=='16' || val=='19')
		{
			$("#hideRow4").show();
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
<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$login_name = isset($_SESSION['login_name'])?$_SESSION['login_name']:"";
$tblName = "tbl_movement_details";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$title = isset($_REQUEST['title'])?$_REQUEST['title']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

$user_clients = isset($_SESSION['user_clients'])?$_SESSION['user_clients']:"";
$userclient="";
if($user_clients){
	$userclient=" and id in ($user_clients) ";
}


$wherecondition='';
$client_name = isset($_REQUEST['client_name'])?$_REQUEST['client_name']:"";
//$statusname = isset($_REQUEST['statusname'])?$_REQUEST['statusname']:"";
$statusname = isset($_REQUEST['statusname']) ? $_REQUEST['statusname'] : array();
$fromdate = isset($_REQUEST['fromdate'])?$_REQUEST['fromdate']:"";
$todate = isset($_REQUEST['todate'])?$_REQUEST['todate']:"";
 
//if ($client_name){ $wherecondition ="and customer_id='".$client_name."' "; }

if ($client_name){
    $wherecondition .= " AND customer_id='".$client_name."' ";
}

//if ($statusname){ $wherecondition ="and current_status='".$statusname."' "; }

if(!empty($statusname))
{
    $statusList = array();

    foreach($statusname as $status)
    {
        $statusList[] = "'" . mysqli_real_escape_string($conn,$status) . "'";
    }

    $wherecondition .= " AND current_status IN (".implode(",",$statusList).") ";
}

if ($fromdate){ $wherecondition = $wherecondition ." and initate_date  >='".$fromdate."' "; }
if ($todate){ $wherecondition = $wherecondition ." and initate_date  <='".$todate."' "; }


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
  <title>Datewise Report</title>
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
 $subTitle = "List Statuswise Report";
	?>
<div class="card mb-3">
    <div class="card-header">
	<div class="card-body">
	
<div class="table-responsive">

<?php 
//echo "LOGIN ID IS " .$login_name;
?>

<form action="<?php echo $_SERVER['PHP_SELF']?>" method="get">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">

<tr>
<td>Select Client</td>
<td colspan="3">
<?php
            $sqlheader = "SELECT * FROM customer_master WHERE isactive='1' ".$userclient." ";
            $resheader = mysqli_query($conn, $sqlheader);
            ?>
            <select name="client_name" id="client_name" class="form-control" <?php if ($login_name != 'admin' && !in_array($employee_id, ['BAP', 'ShwetaA', 'sachin'])) {
				  echo 'required'; } ?> >
                <option value="">ALL</option>
                <?php while ($rheader = mysqli_fetch_array($resheader)) { ?>
                    <option value="<?php echo $rheader['id']; ?>" <?php if ($client_name == $rheader['id']) echo "selected"; ?>>
                        <?php echo $rheader['customer_name']; ?>
                    </option>
                <?php } ?>
            </select>
        </td>
	</tr>

<tr>
<td>Select Status</td>
<td>
<?php
$statusname = isset($_REQUEST['statusname']) ? $_REQUEST['statusname'] : array();
?>

<select name="statusname[]" id="statusname" class="form-control" multiple style="width:300px;">
<?php
$sqlheader = "SELECT * FROM status_master ORDER BY id";
$resheader = mysqli_query($conn,$sqlheader);

while($rheader = mysqli_fetch_array($resheader)){
?>
<option value="<?=$rheader['statusname']?>"
<?php
if(in_array($rheader['statusname'],$statusname)){
    echo "selected";
}
?>
>
<?=$rheader['statusname']?>
</option>
<?php } ?>
</select>

<small class="text-muted">
Hold <b>Ctrl</b> (Windows) or <b>Cmd</b> (Mac) to select multiple statuses.
</small>
</td>
<td>From Date</td>
<td><input type="date" name="fromdate" class="form-control" style="width:150px;" value="<?php echo $fromdate; ?>"></td>
<td>To Date</td>
<td><input type="date" name="todate" class="form-control" style="width:150px;" value="<?php echo $todate; ?>"></td>
<td style="text-align:center;">
<input type="submit" value="Get Data" name="seachdata" value="1">
</td>
</tr>
</table>
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">

<?php

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if($page < 1){
    $page = 1;
}

$records_per_page = 50;
$offset = ($page - 1) * $records_per_page;

if(isset($_REQUEST['seachdata'])){

$countSql = "SELECT COUNT(*) AS total
FROM ".$tblName."
WHERE id<>'' ".$wherecondition;

$countResult = mysqli_query($conn,$countSql);
$countRow = mysqli_fetch_assoc($countResult);

$total_records = $countRow['total'];

$records_per_page = 50;

$total_pages = ceil($total_records / $records_per_page);

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if($page < 1){
    $page = 1;
}

if($page > $total_pages && $total_pages > 0){
    $page = $total_pages;
}

$offset = ($page-1) * $records_per_page;

$start_record = ($total_records > 0) ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);

$sql = "SELECT *
FROM ".$tblName."
WHERE id<>'' ".$wherecondition."
ORDER BY id DESC
LIMIT $offset,$records_per_page";

$result = mysqli_query($conn,$sql);

$i = 1;

if(mysqli_num_rows($result)==0){
	echo "No Data Found";
	}
	else
	{
	?>
	<thead>
<tr>
<th nowrap>Initate Date</th>
<th nowrap>AWB_No</th>
<th nowrap>Pickup_ID_ Ref_no#</th>
<th nowrap>Customer_  Call_ID</th>
<th nowrap>Customer_ Name</th>
<th nowrap>Inititated_By</th>
<th nowrap>Pickup_ From_Branch_ Code</th>
<th nowrap>Pickup_ From_Branch_ Name</th>
<th nowrap>Pickup_From_Branch_Address</th>
<th nowrap>Pickup_From_ branch_Contact_Details</th>
<th nowrap>From_Branch_state</th>
<th nowrap>To_Branch_Code</th>
<th nowrap>To_Branch_Name</th>
<th nowrap>TO_Brnach_Delivery_Address</th>
<th nowrap>To_branch_Contact_Details</th>
<th nowrap>To_Branch_State</th>
<th nowrap>Assets_Type</th>
<th nowrap>Qty</th>
<th nowrap>Asset_SR_No#</th>
<th nowrap>Pickup_Confirmation_Date_from_User</th>
<th nowrap>AWB_DATE</th>
<th nowrap>Delivered_Date</th>
<th nowrap>EWE_Status</th>
<th nowrap>EWE_Status_ Date</th>
<th nowrap>Pickup_Vendor_Align_Date</th>
<th nowrap>Pickup_Vendor_name</th>
<th nowrap>Dispatched_Through_Vendor_Name</th>
<th nowrap>Dispatched_Through_Vendor_FWD_AWB_No#</th>
<th nowrap>Dispatched_date</th>
<th nowrap>Delivered_by_vendor</th>
<th nowrap>Remark</th>
</tr>
	</thead>	
<?php
	$srno=1;
	while($row = mysqli_fetch_array($result)){
	$data_id=$row['id'];
	?>
<tr>
<td nowrap><?php  echo date('d-m-Y', strtotime($row['initate_date']));?></td>
<td nowrap><?php echo $row['awb_no'];?></td>
<td nowrap><?php echo $row['pickup_id_ref_no'];?></td>
<td nowrap><?php echo $row['customer_call_id'];?></td>
<td nowrap><?php echo getcustomername($conn,$row['customer_id']);?></td>
<td nowrap><?php echo $row['inititated_by'];?></td>
<td nowrap><?php echo $row['pickup_from_branch_code'];?></td>
<td nowrap><?php echo $row['pickup_from_branch_name'];?></td>
<td nowrap><?php echo $row['pickup_from_branch_address'];?></td>
<td nowrap><?php echo $row['contact_person_name'];?>&nbsp;<?php echo $row['contact_details'];?></td>
<td nowrap><?php echo getstatename($conn,$row['from_branch_state']);?></td>
<td nowrap><?php echo $row['to_branch_code'];?></td>
<td nowrap><?php echo $row['to_branch_name'];?></td>
<td nowrap><?php echo $row['to_branch_delivery_address'];?></td>
<td nowrap><?php echo $row['contact_person_name_to'];?>&nbsp;<?php echo $row['contact_details_to'];?></td>
<td nowrap><?php echo getstatename($conn,$row['to_branch_state']);?></td>
<td nowrap><?php echo getassetname($conn,$row['assets_type']);?></td>
<td nowrap><?php echo $row['asset_qty'];?></td>
<td nowrap><?php echo $row['asset_sr_no'];?></td>
<td nowrap><?php if ($row['pickup_confirmation_date_user']!='0000-00-00 00:00:00') { echo  date('d-m-Y', strtotime($row['pickup_confirmation_date_user'])); } ?></td>
<td nowrap><?php  if ($row['awb_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['awb_date'])); } ?></td>
<td nowrap><?php  if ($row['delivered_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['delivered_date'])); } ?></td>
<td nowrap><?php echo $row['current_status'];?></td>
<td nowrap><?php  if ($row['current_status_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['current_status_date'])); } ?></td>
<td nowrap><?php  if ($row['pickup_vendor_align_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['pickup_vendor_align_date'])); } ?></td>
<td nowrap><?php echo getvendorname($conn,$row['pickup_vendor_name']); ?></td>
<td nowrap><?php echo getvendorname($conn,$row['dispatched_through_vendor']);?></td>
<td nowrap><?php echo $row['dispatched_through_vendor_fwd_awb_no'];?></td>
<td nowrap><?php  if ($row['dispatched_date']!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($row['dispatched_date'])); } ?></td>
<td nowrap><?php echo getvendorname($conn,$row['delivered_by_vendor']);?></td>
<td nowrap><?php echo $row['remark'];?></td>
</tr>
<?php 
$srno=$srno+1;
} 
 }
?>
</tbody>
<?php } ?>
</table></form>

<?php
$query = $_GET;
?>

<div class="row mt-3">

    <div class="col-md-6">
        <strong>
            Total Records :
            <?php echo number_format($total_records); ?>
        </strong>

        <br>

        Showing
        <strong><?php echo $start_record; ?></strong>
        to
        <strong><?php echo $end_record; ?></strong>

    </div>

    <div class="col-md-6 text-right">

        <?php
        if($page>1)
        {
            $query['page']=$page-1;
        ?>
            <a class="btn btn-primary"
               href="?<?php echo http_build_query($query); ?>">
                ← Previous
            </a>
        <?php
        }

        if($page<$total_pages)
        {
            $query['page']=$page+1;
        ?>
            <a class="btn btn-primary"
               href="?<?php echo http_build_query($query); ?>">
                Next →
            </a>
        <?php
        }
        ?>

    </div>

</div>

</div>
<?php if(isset($_REQUEST['seachdata'])){ 

$sqlExcel = "SELECT *
FROM ".$tblName."
WHERE id<>'' ".$wherecondition."
ORDER BY id DESC ";

?>
<center>
<form name="exptoexcel" method="POST" action="excel_datewise_report.php">
<input type="hidden" name="sqlQuery" value="<?php echo $sqlExcel; ?>">
<input type="submit" name="submit" value="Export To Excel" class="btn-success" style="border-radius:5px;color:#fff;padding:5px;">
</form>
</center>
<?php } ?>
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


</script>


</div>
</body>
</html>
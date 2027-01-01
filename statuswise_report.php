<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$login_name = isset($_SESSION['login_name'])?$_SESSION['login_name']:"";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";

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
$condition='';
$client_name = isset($_REQUEST['client_name'])?$_REQUEST['client_name']:"";
//$statusname = isset($_REQUEST['statusname'])?$_REQUEST['statusname']:"";
$statusname = isset($_REQUEST['statusname']) ? $_REQUEST['statusname'] : array();
$fromdate = isset($_REQUEST['fromdate'])?$_REQUEST['fromdate']:"";
$todate = isset($_REQUEST['todate'])?$_REQUEST['todate']:"";
$searchRequested = isset($_REQUEST['seachdata']) || isset($_GET['page']);
$perPage = isset($_REQUEST['per_page']) ? (int)$_REQUEST['per_page'] : 25;
$allowedPerPage = array(10,25,50,100);
if(!in_array($perPage,$allowedPerPage,true)){ $perPage = 25; }
$currentPage = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
 
//if ($client_name){ $wherecondition ="and customer_id='".$client_name."' "; }

// Enforce assigned-client access in the report query as well as the dropdown.
if ($login_name != 'admin' && $user_clients) {
    $allowedClientIds = array_filter(array_map('intval', explode(',', $user_clients)));
    if (!empty($allowedClientIds)) {
        $wherecondition .= " AND customer_id IN (".implode(',', $allowedClientIds).") ";
    }
}

if ($client_name){
    $clientEsc = mysqli_real_escape_string($conn,$client_name);
    $wherecondition .= " AND customer_id='".$clientEsc."' ";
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

if ($fromdate && preg_match('/^\d{4}-\d{2}-\d{2}$/',$fromdate)){
    $wherecondition .= " AND current_status_date >= '".mysqli_real_escape_string($conn,$fromdate)." 00:00:00' ";
}
if ($todate && preg_match('/^\d{4}-\d{2}-\d{2}$/',$todate)){
    $wherecondition .= " AND current_status_date <= '".mysqli_real_escape_string($conn,$todate)." 23:59:59' ";
}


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
 $subTitle = "List Statuswise Report";
	?>
<div class="card mb-3">
    <div class="card-header">
	<div class="card-body">
	
<div class="table-responsive">

<?php 
//echo "LOGIN ID IS " .$login_name;
?>

<form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="get">
<input type="hidden" name="seachdata" value="1">
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">

<tr>
<td>Select Client
<?php // echo "LOGIN NAME IS". $employee_id; ?>
</td>
<td colspan="3">
<?php
            $sqlheader = "SELECT * FROM customer_master WHERE isactive='1' ".$userclient." ";
            $resheader = mysqli_query($conn, $sqlheader);
            ?>
            <select name="client_name" id="client_name" class="form-control" 
			<?php 	if ($login_name != 'admin' && !in_array($employee_id, ['BAP', 'ShwetaA', 'sachin'])) {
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

<select name="statusname[]" id="statusname" class="form-control" multiple size="8" style="width:300px;">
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
Record on per page <br>
<select name="per_page" class="form-control" style="width:90px;display:inline-block;">
<?php foreach(array(10,25,50,100) as $pp){ ?>
<option value="<?php echo $pp; ?>" <?php echo ($perPage==$pp)?'selected':''; ?>><?php echo $pp; ?></option>
<?php } ?>
</select>
<input type="submit" value="Get Data" class="btn btn-primary btn-sm">
</td>
</tr>
</table>
<table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">

<?php
if($searchRequested){

$baseSql = " FROM ".$tblName." WHERE id<>'' ".$wherecondition;
$countSql = "SELECT COUNT(*) AS total ".$baseSql;
$countResult = mysqli_query($conn,$countSql);
$totalRows = 0;
if($countResult){
    $countRow = mysqli_fetch_assoc($countResult);
    $totalRows = (int)$countRow['total'];
}
$totalPages = max(1,(int)ceil($totalRows/$perPage));
if($currentPage > $totalPages){ $currentPage = $totalPages; }
$offset = ($currentPage-1)*$perPage;
$exportSql = "SELECT * ".$baseSql." ORDER BY id DESC";
$sql = $exportSql." LIMIT ".$offset.", ".$perPage;
$result = mysqli_query($conn,$sql);
$i = $offset + 1;

if (!$result || $totalRows === 0){
	echo '<tr><td colspan="31" class="text-center text-muted">No Data Found</td></tr>';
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
	$srno=$offset+1;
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
</div>
<?php if($searchRequested){
    $queryParams = array(
        'seachdata' => 1,
        'client_name' => $client_name,
        'statusname' => $statusname,
        'fromdate' => $fromdate,
        'todate' => $todate,
        'per_page' => $perPage
    );
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mt-3 mb-2">
    <div class="mb-2">
        <strong>Total Records:</strong> <?php echo number_format($totalRows); ?>
        <?php if($totalRows>0){ ?>
        <span class="text-muted"> | Showing <?php echo $offset+1; ?> to <?php echo min($offset+$perPage,$totalRows); ?></span>
        <?php } ?>
    </div>
    <form name="exptoexcel" method="GET" action="excel_statuswise_report.php" class="mb-2">
        <input type="hidden" name="client_name" value="<?php echo htmlspecialchars($client_name); ?>">
        <?php foreach($statusname as $selectedStatus){ ?>
        <input type="hidden" name="statusname[]" value="<?php echo htmlspecialchars($selectedStatus); ?>">
        <?php } ?>
        <input type="hidden" name="fromdate" value="<?php echo htmlspecialchars($fromdate); ?>">
        <input type="hidden" name="todate" value="<?php echo htmlspecialchars($todate); ?>">
        <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-file-excel-o"></i> Export To Excel</button>
    </form>
</div>
<?php if($totalPages>1){ ?>
<nav aria-label="Report pagination">
<ul class="pagination pagination-sm justify-content-center flex-wrap">
<?php
$window=2;
$prevParams=$queryParams; $prevParams['page']=max(1,$currentPage-1);
$nextParams=$queryParams; $nextParams['page']=min($totalPages,$currentPage+1);
?>
<li class="page-item <?php echo ($currentPage<=1)?'disabled':''; ?>">
<a class="page-link" href="?<?php echo http_build_query($prevParams); ?>">Previous</a>
</li>
<?php
$start=max(1,$currentPage-$window);
$end=min($totalPages,$currentPage+$window);
if($start>1){
    $firstParams=$queryParams; $firstParams['page']=1;
    echo '<li class="page-item"><a class="page-link" href="?'.htmlspecialchars(http_build_query($firstParams)).'">1</a></li>';
    if($start>2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
}
for($p=$start;$p<=$end;$p++){
    $pageParams=$queryParams; $pageParams['page']=$p;
    echo '<li class="page-item '.(($p==$currentPage)?'active':'').'"><a class="page-link" href="?'.htmlspecialchars(http_build_query($pageParams)).'">'.$p.'</a></li>';
}
if($end<$totalPages){
    if($end<$totalPages-1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
    $lastParams=$queryParams; $lastParams['page']=$totalPages;
    echo '<li class="page-item"><a class="page-link" href="?'.htmlspecialchars(http_build_query($lastParams)).'">'.$totalPages.'</a></li>';
}
?>
<li class="page-item <?php echo ($currentPage>=$totalPages)?'disabled':''; ?>">
<a class="page-link" href="?<?php echo http_build_query($nextParams); ?>">Next</a>
</li>
</ul>
</nav>
<?php } ?>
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
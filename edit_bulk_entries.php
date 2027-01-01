<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";

if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "tbl_movement_details";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";

        
     
if(isset($_REQUEST['Update'])){
	
$filename = $_FILES["excel"]["tmp_name"];
$file = fopen($filename, "r");
 $count = 0;
 
//echo "Filename is " . $filename;
$createtime=date('Y-m-d h:i:s');
while (($csv = fgetcsv($file, 10000, ",")) !== FALSE)
{
  $awb_no = $csv[0];
  $newstatusname = $csv[1];
  $remark = cleartext(trim($csv[2]));
  $pickup_vendor_name=getvendorid($conn,$csv[3]);
  $pickup_confirmation_date = $csv[4];
  if(!$pickup_confirmation_date){$pickup_confirmation_date="0000-00-00 00:00:00";}
  $pickup_vendor_align_date = $csv[5];
  if(!$pickup_vendor_align_date){$pickup_vendor_align_date="0000-00-00 00:00:00";}
  $dispatched_through_vendor = getvendorid($conn,$csv[6]);;
  $dispatched_through_vendor_fwd_awb_no = $csv[7];
  $dispatched_date = $csv[8];
  if(!$dispatched_date){$dispatched_date="0000-00-00 00:00:00";}
  $delivered_by_vendor = getvendorid($conn,$csv[9]);;
  $delivered_date = $csv[10];
  if(!$delivered_date){$delivered_date="0000-00-00 00:00:00";}
  
  /*
  echo "AWB NO ".$awb_no;
  echo "<br> NEW STATUS".$newstatusname;
  echo "<br> REMARK ".$remark;
  echo "<br> PICKUP CONF DT ".$pickup_confirmation_date;
  */
  
  
  if($awb_no){
	if($awb_no != "awb_no"){
  
	$sql1 = "SELECT * FROM tbl_movement_details where awb_no='".$awb_no."' ";
	$result1 = mysqli_query($conn,$sql1);
	while($rsData1 = mysqli_fetch_array($result1)){
		$hidden_id=$rsData1["Id"];
		$current_status=$rsData1["current_status"];
		$current_status_date=$rsData1["current_status_date"];
		}
  
	
	$update_status_data="";
	if($newstatusname){ 
	$update_status_data= " current_status='$newstatusname', current_status_date='$createtime', remark='$remark'  where awb_date='".$awb_no."' "; 
	}
	
	$updatePickupVendor="";
	if($pickup_vendor_name){ $updatePickupVendor= " ,pickup_vendor_name='".$pickup_vendor_name."' "; }
	
	$updatePickupConfrmDt="";
	if($pickup_confirmation_date!='0000-00-00 00:00:00'){ $updatePickupConfrmDt= " ,pickup_confirmation_date_user='".$pickup_confirmation_date."' ,awb_date='".$pickup_confirmation_date."' "; }
	
	$updatePickupVndAlgnDt="";
	if($pickup_vendor_align_date!='0000-00-00 00:00:00'){ $updatePickupVndAlgnDt= " ,pickup_vendor_align_date='".$pickup_vendor_align_date."' ,awb_date='".$align_date."' "; }
	
	$updateDisptchVendor="";
	if($dispatched_through_vendor){ $updateDisptchVendor= " ,dispatched_through_vendor='".$dispatched_through_vendor."' "; }
	
	$updateDisptchFrdAwbNo="";
	if($dispatched_through_vendor_fwd_awb_no){ $updateDisptchFrdAwbNo= " ,dispatched_through_vendor_fwd_awb_no='".$dispatched_through_vendor_fwd_awb_no."' "; }
	
	$updateDisptchDt="";
	if($dispatched_date!='0000-00-00 00:00:00'){ $updateDisptchDt= " ,dispatched_date='".$dispatched_date."' "; }
	
	$updateDeliveredDate="";
	if($delivered_date!='0000-00-00 00:00:00'){ $updateDeliveredDate= " ,delivered_by_vendor='".$delivered_by_vendor."', delivered_date='".$delivered_date."' "; }
	
	
	$update = "update $tblName set current_status='$newstatusname', current_status_date='$createtime', remark='$remark', added_by_ewel_employee='".$employee_id."' $updatePickupVendor $updatePickupConfrmDt $updatePickupVndAlgnDt $updateDisptchVendor $updateDisptchFrdAwbNo $updateDisptchDt $updateDeliveredDate where id='$hidden_id' ";
	//die($update);
	$result = mysqli_query($conn,$update);
	
	if($pickup_vendor_name){$vendor_id=$pickup_vendor_name; }
	if($dispatched_through_vendor){$vendor_id=$dispatched_through_vendor; }
	if($delivered_by_vendor){$vendor_id=$delivered_by_vendor; }
	
	
	$insert = "insert into tbl_status_trails (movement_id,awb_no,old_status,new_status,old_status_date,remark,vendor_id,added_by,added_date) values ('$hidden_id','$awb_no','$current_status','$newstatusname','$current_status_date','$remark','$vendor_id','$employee_id','$createtime') ";
	$result = mysqli_query($conn,$insert);
		}
	}
 }	
}

$pageheading = " Edit Bulk Details";

$action = isset($_REQUEST['action'])?MyDecoder($_REQUEST['action']):"";//exit;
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
    
<title>Edit Bulk Details</title>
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
 $subTitle = "Edit Bulk Data";
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
		  </div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" enctype="multipart/form-data">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Upload Excel File</td>
<td><input type="file" name="excel" class="form-control" required /></td>
</tr>
<tr>
<td colspan="2" style="text-align:center;">Upload .csv file <a href="bulk_update_upload_file.csv">(Click here to view file format)</a></td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="Update" value="Submit"/>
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
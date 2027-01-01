<?php

//include "db/mysql.php";
 $hdnId = $_GET['hdnId'];
 
 $sqldealer = "select * from tbl_movement_details where id=$hdnId";
 $resdealer = mysqli_query($conn,$sqldealer);
 while($row=mysqli_fetch_array($resdealer))
 {
$cust_name= getcustomername($conn,$row['customer_id']);
$initate_date=$row['initate_date'];
$initiate_time=$row['initiate_time'];
$awb_no=$row['awb_no'];
$pickupref=$row['pickup_id_ref_no'];
$customer_call_id=$row['customer_call_id'];
$assettype=$row['assets_type'];
$currstatus=$row['current_status'];
$movement_type=$row['movement_type'];

$movement_category=$row['movement_category'];
$location_f_and_t=$row['location_f_and_t'];
$customer_id=$row['customer_id'];
$customer_name=$row['customer_name'];
$inititated_by=$row['inititated_by'];
$initiated_email_id=$row['initiated_email_id'];
$pickup_from_branch_code=$row['pickup_from_branch_code'];
$pickup_from_branch_name=$row['pickup_from_branch_name'];
$pickup_from_branch_address=$row['pickup_from_branch_address'];
$pickup_from_branch_contact=$row['pickup_from_branch_contact'];
$from_branch_gstno=$row['from_branch_gstno'];
$from_branch_city=$row['from_branch_city'];
$from_branch_state=$row['from_branch_state'];
$from_branch_pincode=$row['from_branch_pincode'];
$from_branch_zone=$row['from_branch_zone'];
$from_location_type=$row['from_location_type'];
$to_branch_code=$row['to_branch_code'];
$to_branch_name=$row['to_branch_name'];
$to_branch_delivery_address=$row['to_branch_delivery_address'];
$to_branch_contact_details=$row['to_branch_contact_details'];
$to_branch_gst_no=$row['to_branch_gst_no'];
$to_branch_city=$row['to_branch_city'];
$to_branch_state=$row['to_branch_state'];
$to_branch_pincode=$row['to_branch_pincode'];
$to_branch_zone=$row['to_branch_zone'];
$to_location_type=$row['to_location_type'];
$assets_type=$row['assets_type'];
$sub_asset_type=$row['sub_asset_type'];
$asset_qty=$row['asset_qty'];
$asset_sr_no=$row['asset_sr_no'];

$contact_person_name=$row['contact_person_name'];
$contact_details=$row['contact_details'];

$contact_person_name_to=$row['contact_person_name_to'];
$contact_details_to=$row['contact_details_to'];

$pickup_vendor_name=$row['pickup_vendor_name'];
$dispatched_through_vendor=$row['dispatched_through_vendor'];
$dispatched_through_vendor_fwd_awb_no=$row['dispatched_through_vendor_fwd_awb_no'];
$dispatched_date=$row['dispatched_date'];
$delivered_by_vendor=$row['delivered_by_vendor'];
$current_status=$row['current_status'];
$current_status_date=$row['current_status_date'];

$pickup_date=$row['pickup_date'];


}
?>
<div style="text-align:center;">
<div class="modal-header">
<h5>Change Status</h5>
</div>

<form name="frmStatus" action="save_change_status.php" method="POST">
<input type="hidden" value="<?php echo $hdnId;?>" name="hidden_modal_id">

<table border="1" cellpadding="5" width="100%" style="text-align:center;">
<tr>
<td width="33%"><strong>Age From Innitiative</strong></td>
<td width="33%"><strong>Age From Pickup</strong></td>
<td width="33%"><strong>Age From Status</strong></td>
</tr>
<tr>
<td>
<?php
if($initate_date){
$today = new DateTime();  
$initiate = new DateTime($initate_date);
	if($initiate > $today) { echo "0"; }
	else {
	$diff = $today->diff($initiate);
	echo $diff->days;
	}
}
?>
</td>
<td></td>
<td>
<?php
if($initate_date){
$today = new DateTime();  
$current_status_date_1 = new DateTime($current_status_date);
$diff = $today->diff($current_status_date_1);
echo $diff->days;
}
?>
</td>
</tr>

</table>
<br>
		<table border="1" cellpadding="5" width="100%" style="text-align:center;">
		<tr>
		<td style="text-align:left;"><strong>Initiated Date </strong></td>
		<td style="text-align:left;"><?php echo date('d-M-Y', strtotime($initate_date)); ?> <?php echo $initiate_time; ?></td>
		<td style="text-align:left;"><strong>Movement Type </strong></td>
		<td style="text-align:left;"><?php echo $movement_type; ?></td>
		</tr>
		
		<tr>
		<td style="text-align:left;"><strong>AWB_No </strong></td>
		<td style="text-align:left;"><?php echo $awb_no; ?></td>
		<td style="text-align:left;"><strong>Movement Category </strong></td>
		<td style="text-align:left;"><?php echo $movement_category; ?></td>
		</tr>
		
		<tr>
		<td style="text-align:left;"><strong>Customer Call_ID </strong></td>
		<td style="text-align:left;"><?php echo $customer_call_id; ?></td>
		<td style="text-align:left;"><strong>Location (F & T) </strong></td>
		<td style="text-align:left;"><?php echo $location_f_and_t; ?></td>
		</tr>
		
		<tr>
		<td colspan="4"></td>
		</tr>
		
		<tr>
		<td style="text-align:left;"><strong>Asset Type </strong></td><td style="text-align:left;"> <?php echo getassetname($conn,$assettype); ?></td>
		<td style="text-align:left;"><strong>Sub Assets Type </strong></td> <td style="text-align:left;"><?php echo $sub_asset_type; ?></td>
		</tr>
		<tr>
		<td style="text-align:left;"><strong>Qty</strong></td><td style="text-align:left;"> <?php echo $asset_qty; ?></td>
		<td style="text-align:left;"><strong>Asset_SR_No# </strong></td> <td style="text-align:left;"><?php echo $asset_sr_no; ?></td>
		</tr>
		
		
		<tr>
		<td colspan="4"></td>
		</tr>
		
		<tr>
		<td colspan="2"><strong>From</strong></td>
		<td colspan="2"><strong>To</strong></td>
		</tr>
	
		<tr>
		<td style="text-align:left;"><strong>Customer_ Name</strong></td><td style="text-align:left;"> <?php echo $customer_name; ?></td>
		<td style="text-align:left;"><strong>Inititated_By </strong></td> <td style="text-align:left;"><?php echo $inititated_by; ?></td>
		</tr>
		
		<tr>
    <td style="text-align:left;"><strong>Pickup_From_Branch_Code<strong></td>
    <td style="text-align:left;"><?php echo $pickup_from_branch_code; ?></td>
    <td style="text-align:left;"><strong>To_Branch_Code<strong></td>
    <td style="text-align:left;"><?php echo $to_branch_code; ?></td>
  </tr>
  <tr>
    <td style="text-align:left;"><strong>Pickup_From_Branch_Name<strong></td>
    <td style="text-align:left;"><?php echo $pickup_from_branch_name; ?></td>
    <td style="text-align:left;"><strong>To_Branch_Name<strong></td>
    <td style="text-align:left;"><?php echo $to_branch_name; ?></td>
  </tr>
  <tr>
    <td style="text-align:left;"><strong>Pickup_From_Branch_Address<strong></td>
    <td style="text-align:left;"><?php echo $pickup_from_branch_address; ?></td>
    <td style="text-align:left;"><strong>TO_Branch_Delivery_Address<strong></td>
    <td style="text-align:left;"><?php echo $to_branch_delivery_address; ?></td>
  </tr>
  
  <tr>
    <td style="text-align:left;"><strong>From_branch_Contact_number<strong></td>
    <td style="text-align:left;"><?php echo $contact_person_name; ?>-<?php echo $contact_details; ?></td>
    <td style="text-align:left;"><strong>To_branch_Contact_number<strong></td>
    <td style="text-align:left;"><?php echo $contact_person_name_to;?>-<?php echo $contact_details_to;?></td>
  </tr>
  <tr>
    <td style="text-align:left;"><strong>From_Branch_city<strong></td>
    <td style="text-align:left;"><?php echo getcityname($conn,$from_branch_city); ?></td>
    <td style="text-align:left;"><strong>To_Branch_city<strong></td>
    <td style="text-align:left;"><?php echo getcityname($conn,$to_branch_city); ?></td>
  </tr>
  <tr>
    <td style="text-align:left;"><strong>From_Branch_Pincode<strong></td>
    <td style="text-align:left;"><?php echo $from_branch_pincode; ?></td>
    <td style="text-align:left;"><strong>To_Branch_Pincode<strong></td>
    <td style="text-align:left;"><?php echo $to_branch_pincode; ?></td>
  </tr>
  <tr>
    <td style="text-align:left;"><strong>From_Branch_state<strong></td>
    <td style="text-align:left;"><?php echo getstatename($conn,$from_branch_state); ?></td>
    <td style="text-align:left;"><strong>To_Branch_State<strong></td>
    <td style="text-align:left;"><?php echo getstatename($conn,$to_branch_state); ?></td>
  </tr>

	<tr>
		<td style="text-align:left;">Select Status</td>
		<td style="text-align:left;">
		<input type="hidden" name="current_status" value="<?php echo $current_status; ?>">
		<input type="hidden" name="current_status_date" value="<?php echo $current_status_date; ?>">
		<input type="hidden" name="intransit_vendor_name" value="<?php echo $dispatched_through_vendor; ?>">
	
	
	<?php
$sqlstatus = "SELECT * FROM status_master order by status_order asc";
$resstatus = mysqli_query($conn,$sqlstatus);
?>
<select name="movement_status" id="movement_status" class="form-control" onchange="getDisplayHiddenField(this.value)" required >
<option value="">Select Status</option>
<?php while($rheader = mysqli_fetch_array($resstatus)){?>
<option value="<?php echo $rheader['id']; ?>|<?php echo $rheader['status_order']; ?>"><?php echo $rheader['statusname']; ?></option>
<?}?>
</select>
</td>
<td style="text-align:left;">Remark</td>
		<td style="text-align:left;"><input type="text" name="status_remarks" class="form-control" required ></td>


		</tr>
		
		
		<tr id="hideRow" style="display:none;">
		<td style="text-align:left;">Select Vendor</td>
		<td style="text-align:left;">
		
		<?php
$sqlheader = "SELECT * FROM vendor_master ";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="vendor_id" id="vendor_id" class="form-control" >
<option value="">Select Vendor Name</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['vendor_name']?></option>
<?}?>
</select>
</td>
		</tr>
		
		<tr id="hideRow1" style="display:none;">
		<td style="text-align:left;">Pickup Confirmation Date</td>
		<td style="text-align:left;"><input type="date" name="pickup_confirmation_date" class="form-control" value="<?php echo date("Y-m-d");?>" /></td>
		</tr>
		
		<tr id="hideRow1a" style="display:none;">
		<td style="text-align:left;">Align Date</td>
		<td style="text-align:left;"><input type="date" name="align_date" class="form-control" /></td>
		</tr>
		
		
		<tr id="hideRow2" style="display:none;">
		<td style="text-align:left;">Forward Through Vendor</td>
		<td style="text-align:left;">
		<?php
		$sqlheader = "SELECT * FROM vendor_master ";
		$resheader = mysqli_query($conn,$sqlheader);
		?>
		<select name="forwarding_vendor_id" id="forwarding_vendor_id" class="form-control" >
		<option value="">Select Vendor Name</option>
		<? while($rheader = mysqli_fetch_array($resheader)){?>
		<option value="<?=$rheader['id']?>"><?=$rheader['vendor_name']?></option>
		<?}?>
		</select>
		</td>
		</tr>
		
		<tr id="hideRow3" style="display:none;">
		<td style="text-align:left;">Forwarding No</td>
		<td style="text-align:left;"><input type="text" name="forwarding_no" class="form-control" /></td>
		</tr>
		
		
		<tr id="hideRow4" style="display:none;">
		<td style="text-align:left;">Forwarding Date</td>
		<td style="text-align:left;"><input type="date" name="forwarding_date" class="form-control" value="<?php echo date("Y-m-d");?>" /></td>
		</tr>
		
		<tr id="hideRow5" style="display:none;">
		<td style="text-align:left;">Delivered Date</td>
		<td style="text-align:left;"><input type="date" name="delivered_date" class="form-control" /></td>
		</tr>
		
		
		<tr id="hideRow6" style="display:none;">
		<td style="text-align:left;">Pickup Date</td>
		<td style="text-align:left;">
		<?php //echo "PICKUP DATE " .$pickup_date; ?>
		<input type="text" name="pickup_date" placeholder="YYYY-MM-DD" class="form-control" value="<?php if ($pickup_date!='0000-00-00 00:00:00'){ echo date('d-m-Y', strtotime($pickup_date)); } ?>" /></td>
		</tr>
		
		<!--
		<tr id="hideRow3" style="display:none;">
		<td style="text-align:left;">Dispatch Date</td>
		<td style="text-align:left;"><input type="date" name="dispatch_date" class="form-control" value="<?php // echo date("Y-m-d");?>" /></td>
		</tr>
		
		<tr id="hideRow4" style="display:none;">
		<td style="text-align:left;">Delivered Date</td>
		<td style="text-align:left;"><input type="date" name="delivered_date" class="form-control" value="<?php //echo date("Y-m-d");?>" /></td>
		</tr>
		-->
		
		<tr>
		<td colspan="4">
		<table width="100%" border="1">
		<tr>
		<td><strong>Status</strong></td>
		<td><strong>Remark</strong></td>
		<td><strong>Employee</strong></td>
		<td><strong>Add Date</strong></td>
		</tr>
		
		<?php
		/* $sqlcurrremark = "SELECT Id, current_status,remark,added_by_ewel_employee,current_status_date FROM  tbl_movement_details where Id='".$hdnId."' order by Id desc";
		$rescurrremark = mysqli_query($conn,$sqlcurrremark);
		while($rmkCurrData = mysqli_fetch_array($rescurrremark)){?>
		<tr>
		<td style="text-align:left;"><strong>Current Status: </strong><?=$rmkCurrData['current_status']?></td>
		<td style="text-align:left;"><?=$rmkCurrData['remark']?></td>
		<td style="text-align:left;"><?=$rmkCurrData['added_by_ewel_employee']?></td>
		<td style="text-align:left;"><?=$rmkCurrData['current_status_date']?></td>
		</tr>
		<?php } 
		*/
		?>
		
		<?php
		$sqlremark = "SELECT * FROM  tbl_status_trails where movement_id='".$hdnId."' order by id desc";
		$resremark = mysqli_query($conn,$sqlremark);
		while($rmkData = mysqli_fetch_array($resremark)){?>
		<tr>
		<td style="text-align:left;"><?=$rmkData['new_status']?> <br>
		<?php if ($rmkData['vendor_id']!='0') { echo "Vendor Name : " .getvendorname($conn,$rmkData['vendor_id']) ; } ?>
		</td>
		<td style="text-align:left;"><?=$rmkData['remark']?></td>
		<td style="text-align:left;"><?=$rmkData['added_by']?></td>
		<td style="text-align:left;"><?=$rmkData['added_date']?></td>
		</tr>
		<?}?>
		
		
		</table>
		</td>
		</tr>
		
		
		<tr>
		<td colspan="2" style="text-align:center;padding-left:50px;" class="btn">
		<input type="submit" name="btnSubmit" class="form-control" value="Update Status" style="width: 160px; background-color: #17a2b8; color: #fff;" required /></td>
		</tr>
		
		</table>
		 </form>
		 </div>
		 <script>
	
	function getDisplayHiddenField(value)
	{
		//alert(value);
		
		
				var arr = value.split("|");
				var val = arr[0];
				var val1 = arr[1];
		
		
		
		
		// alert(val);
		
		
			$("#hideRow").hide();
			$("#hideRow1").hide();
			$("#hideRow1a").hide();
			$("#hideRow2").hide();
			$("#hideRow3").hide();
			$("#hideRow4").hide();
			$("#hideRow5").hide();
			$("#hideRow6").hide();
		
		
		if (val=='26')
		{
			$("#hideRow").show();
			$("#hideRow1").show();
			$("#hideRow1a").show();
			
		}
		
		if (val=='30')
		{
			$("#hideRow6").show();
		}
		
		if (val=='31')
		{
			$("#hideRow2").show();
			$("#hideRow3").show();
			$("#hideRow4").show();
			$("#hideRow6").show();
			
		}
		
		
		if (val=='27' || val=='29')
		{
			$("#hideRow").show();
			$("#hideRow1").show();
		}
		
		if (val=='40' || val=='37' || val=='33' || val=='37' || val=='52' || val=='36' || val=='34' || val=='35' || val=='32')
		{
			$("#hideRow5").show();
		}
		
		
}

	</script>
<?php		
 exit;
?>
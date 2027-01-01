<?php
include "db/mysql.php";
//include "adminprotect.php";
$ccode = isset($_REQUEST['ccode'])?$_REQUEST['ccode']:"";
$requestAction = isset($_REQUEST['requestAction'])?$_REQUEST['requestAction']:"";
$id = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$ammid = isset($_REQUEST['ammid'])?$_REQUEST['ammid']:"";
$hotelid = isset($_REQUEST['hotelid'])?$_REQUEST['hotelid']:"";
$value = isset($_REQUEST['value'])?$_REQUEST['value']:"";
$idate = isset($_REQUEST['idate'])?$_REQUEST['idate']:"";
$createtime=date('Y-m-d h:i:s');
$ip_address = getHostByName(getHostName());
	//addindivudualc.php
	if($requestAction=='savehoteltime'){
		$dateid = isset($_REQUEST['dateid'])?$_REQUEST['dateid']:"";
		
	}if($requestAction=='updateroom'){
		$dateid = isset($_REQUEST['dateid'])?$_REQUEST['dateid']:"";
		$roomid = isset($_REQUEST['roomid'])?$_REQUEST['roomid']:"";
		
		 $sql_room = "SELECT * FROM hotel_rates WHERE idate='$idate' AND roomid='$roomid'";
		$res_room = mysqli_query($conn,$sql_room);
		if(mysqli_num_rows($res_room))
		{
			 $update_room_price = "UPDATE hotel_rates SET rooms='$value' WHERE idate='$idate' AND roomid = '$roomid'";
			$res_room_price = mysqli_query($conn,$update_room_price);
			//echo "Hotel Updated";
		}
		else{
			 $insert_room_price = "INSERT INTO hotel_rates(roomid,idate,rooms,createtime,modifyTime,ip_address) 
			VALUES('$roomid','$idate','$value','$createtime','$createtime','$ip_address')";
			$res_room_price = mysqli_query($conn,$insert_room_price);
			//echo "Hotel Added";
			
		}
		

		
	}if($requestAction=='updateroomprice'){
		$timeslot = isset($_REQUEST['timeslot'])?$_REQUEST['timeslot']:"";
		$roomid = isset($_REQUEST['roomid'])?$_REQUEST['roomid']:"";
		//$value = isset($_REQUEST['value'])?$_REQUEST['value']:"";
		
		$sql_room_price = "SELECT * FROM hotel_rates WHERE idate='$idate' AND timeslotid='$timeslot' AND roomid='$roomid'";
		$res_room_price= mysqli_query($conn,$sql_room_price);
		if(mysqli_num_rows($res_room_price))
		{
			$update_room_price = "UPDATE hotel_rates SET rate='$value' WHERE idate='$idate' AND timeslotid='$timeslot' 
									AND roomid = '$roomid'";
			$res_room_price = mysqli_query($conn,$update_room_price);
			//echo "Hotel Updated";
		}
		else{
			$insert_room_price = "INSERT INTO hotel_rates(timeslotid,roomid,idate,rate,createtime,modifyTime,ip_address) 
					VALUES('$timeslot','$roomid','$idate','$value','$createtime','$createtime','$ip_address')";
			$res_room_price = mysqli_query($conn,$insert_room_price);
			//echo "Hotel Added";
			
		}
		
		
	}
	if($requestAction=='getdateranges'){ 
		$fromdate = isset($_REQUEST['fromdate'])?$_REQUEST['fromdate']:"";
		$todate = isset($_REQUEST['todate'])?$_REQUEST['todate']:"";
		
		$sql_timeslot = "SELECT * FROM timeslot WHERE isactive='1' AND isdeleted='0'";
		$res_timeslot = mysqli_query($conn,$sql_timeslot);
		
		$period = new DatePeriod(
			 new DateTime($fromdate),
			 new DateInterval('P1D'),
			 new DateTime($todate)
		);
		
		$sql_hotel = "SELECT * FROM roommaster WHERE hotelid='$hotelid' AND isactive = '1' AND isdeleted='0'";
		$res_hotel = mysqli_query($conn,$sql_hotel);
		$nr = mysqli_num_rows($res_hotel);
		if($nr){
		while($row_hotel = mysqli_fetch_array($res_hotel))
		{
			$id = $row_hotel['id'];
			$res_timeslot_id = mysqli_query($conn,$sql_timeslot);
			//echo "Hi ".$row_hotel['custom_name'];
			?>
			<h5><?php echo $row_hotel['custom_name'];
				$noofrooms = $row_hotel['noofrooms'];
			?></h5>
			<table class="ui celled unstackable table">
			<thead class="">
			
			<th class="single line">Rates GST exclusive</th>
			<?php foreach ($period as $key => $value) { ?>
			<th class="weekend-color">
			<p class="ui label" style="background: transparent;"><?php $originalDate =  $value->format('Y-m-d');
			
echo $newDate = date("M d D", strtotime($originalDate));
			?></p>
			</th>
			<?php } ?>
			</tr>
			</thead>
			<tbody class="">
			<?php while($row_time = mysqli_fetch_array($res_timeslot_id)){?>
			<tr class="" >
			<td class="">
			
			<div class="ui center aligned"><?php echo $row_time['name']?></div>
			
			</td>
			<?php  foreach ($period as $key => $value) {?>
			<td class="weekend-color cell-width">
			<div class="ui mini input no-radius">
			<input placeholder="Rate" type="text" tabindex="0" name="rateArr[]" width="5" style="width:50px" onblur="updateroomprice('<?php echo $row_time['id']?>','<?php echo $row_hotel['id'];?>','<?php echo $value->format('Y-m-d'); ?>',this.value)" value="<?php echo getroomrate($conn,$value->format('Y-m-d'),$row_time['id'],$row_hotel['id']); ?>">
			</div>
			</td><?php } ?>
			
			</tr>
			<?php 	} ?>
			
			<tr class="">
			<td class="">
			<div class="ui center aligned">Rooms Available</div>
			<div class="ui tiny label ui center aligned fluid " style="display:none">Rooms Already Sold </div>
			</td>
			<?php foreach ($period as $key => $value) {?>
			<td class="weekend-color cell-width">
			<div class="ui mini input no-radius">
			<input placeholder="Rooms " type="number" tabindex="0" width="5" style="width:50px" min="1" max="<?php echo $noofrooms;?>" onblur="updateroom('<?php echo $row_hotel['id'];?>','<?php echo $value->format('Y-m-d'); ?>',this.value,<?php echo $noofrooms;?>)" value="<?php echo getrooms($conn,$value->format('Y-m-d'),$row_hotel['id']); ?>">
			</div>
			<div class="ui mini label ui center aligned fluid no-radius" ><?php echo $noofrooms; ?></div>
			</td>
			<?php } ?>
			</tr>
			<tr class="" style="display:none">
			<td class="">
			<div class="ui center aligned">Save Data</div>
			</td>
			<?php foreach ($period as $key => $value) {?>
			<td class="weekend-color cell-width">
			
			<a href="javascript:void(0)" onclick="savehoteltime('save_<?php echo $key;?>','')">SAVE <?php echo $key;?></a>
			</td>
			<?php } ?>
			</tr>
			</tbody>
			</table><?php
		}}else{
			echo "No rooms added";
		}
		?>
		
			
		<?php

	 }
	 if($requestAction=='getlocation'){
		
		 $sql_gethotel = "SELECT * FROM cities WHERE parent_id = '$id' and isactive='1' AND isdeleted='0'";
		$res_gethotel = mysqli_query($conn,$sql_gethotel);
		?>
		<select name="location" class="form-control" required>
			<option value="">Select Location</option>
			<?php while($row_gethotel = mysqli_fetch_array($res_gethotel)){
				?><option value="<?php echo $row_gethotel['id'];?>"><?php echo $row_gethotel['name'];?></option><?php
			} ?>
		</select>
		<?php
	 }
	 if($requestAction=='getroomname'){
		
		 $sql_gethotel = "SELECT * FROM roomtypemaster WHERE parent_id = '$id' and isactive='1' AND isdeleted='0'";
		$res_gethotel = mysqli_query($conn,$sql_gethotel);
		?>
		<select name="roomname" class="form-control" required>
			<option value="">Select Room</option>
			<?php while($row_gethotel = mysqli_fetch_array($res_gethotel)){
				?><option value="<?php echo $row_gethotel['id'];?>"><?php echo $row_gethotel['name'];?></option><?php
			} ?>
		</select>
		<?php
	 }
	 if($requestAction=='updatehotelaminity'){
		if($value == '1'){
		$sql_gethotel = "SELECT * FROM hotel_aminity WHERE hotel_id = '$hotelid' and aminity_id='$ammid'";
		$res_gethotel = mysqli_query($conn,$sql_gethotel);
		if(mysqli_num_rows($res_gethotel)){
			
		}else{
			echo $insert = "INSERT INTO hotel_aminity(hotel_id,aminity_id) values('$hotelid','$ammid')";
			$result = mysqli_query($conn,$insert);
			
		}
		}else{
			$del = "DELETE FROM hotel_aminity WHERE hotel_id='$hotelid' AND aminity_id='$ammid'";
			$resdel = mysqli_query($conn,$del);
		}
	 }
?>
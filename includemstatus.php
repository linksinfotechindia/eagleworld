<?php 
$mstatusName = isset($mstatusName)?$mstatusName:"";
$mstatusId = isset($mstatusId)?$mstatusId:"";
$mstatusClass = isset($mstatusClass)?$mstatusClass:"";
$mrequired = isset($mrequired)?$mrequired:"";
$selectedmstatus = isset($selectedmstatus)?$selectedmstatus:"";
 
?>
<select name="<?php echo $mstatusName;?>" id="<?php echo $mstatusId;?>" class="<?php echo $mstatusClass;?>" <?php echo $mrequired?>>
  <option value="">Select</option>
  <option value="Married" <?php if($selectedmstatus == 'Married'){ echo "selected='selected'";}?>>Married</option>
  <option value="Unmarried" <?php if($selectedmstatus == 'Unmarried'){ echo "selected='selected'";}?>>Unmarried</option>
  <option value="Divorsed" <?php if($selectedmstatus == 'Divorsed'){ echo "selected='selected'";}?>>Divorsed</option>
  <option value="widow" <?php if($selectedmstatus == 'widow'){ echo "selected='selected'";}?>>widow</option>
</select>
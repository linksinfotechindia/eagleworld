<?php
include 'db/mysql.php';
include 'adminprotect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');
/* Shared, server-side In-Scan permissions. */
require __DIR__.'/inscan_permissions.php';
$inscan_access=inscan_permissions_current();
$employee_id=$inscan_access['employee_id'];
$can_edit=$inscan_access['edit'];
$can_delete=$inscan_access['delete'];
$delete_mode=($_GET['action']??'')==='delete';
if(($_SESSION['itype']??'')=='3'||($_SESSION['itype']??'')=='5'){http_response_code(403);exit('Access denied: this account type cannot manage In-Scan records.');}
if(($delete_mode&&!$can_delete)||(!$delete_mode&&!$can_edit)){
 http_response_code(403);
 exit('In-Scan permission not configured for your account. Employee ID: '.htmlspecialchars($employee_id!==''?$employee_id:'not available',ENT_QUOTES,'UTF-8').'; Role: '.htmlspecialchars($inscan_access['role']!==''?$inscan_access['role']:'not available',ENT_QUOTES,'UTF-8').'. Add this employee ID to inscan_permissions.php, or sign in with an authorized administrator account.');
}
function ie_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function ie_query($db,$sql,$types='',$args=array()){
 $st=$db->prepare($sql);
 if($types!==''){$bind=array($types);foreach($args as $k=>$v)$bind[]=&$args[$k];call_user_func_array(array($st,'bind_param'),$bind);}
 $st->execute();$result=$st->get_result();$rows=$result?$result->fetch_all(MYSQLI_ASSOC):array();$st->close();return $rows;
}
function ie_one($db,$sql,$types='',$args=array()){$rows=ie_query($db,$sql,$types,$args);return $rows?$rows[0]:null;}
function ie_run($db,$sql,$types='',$args=array()){$st=$db->prepare($sql);if($types!==''){$bind=array($types);foreach($args as $k=>$v)$bind[]=&$args[$k];call_user_func_array(array($st,'bind_param'),$bind);}$st->execute();$st->close();}
function ie_exists($db,$table){return (bool)ie_one($db,'SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?','s',array($table));}
function ie_column($db,$table,$col){return (bool)ie_one($db,'SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?','ss',array($table,$col));}
function ie_manifested($db,$item){
 foreach(array('operation_manifest_items','operation_manifest_item','operation_manifest_details','operation_manifest_detail') as $table){
  if(!ie_exists($db,$table))continue;
  $awbcol='';foreach(array('awb_no','awb','docket_no') as $col){if(ie_column($db,$table,$col)){$awbcol=$col;break;}}
  if($awbcol==='')continue;
  // Block any manifest reference to this AWB, including ambiguous duplicate AWBs.
  if(ie_one($db,"SELECT 1 FROM `$table` WHERE TRIM(`$awbcol`)=TRIM(?) LIMIT 1",'s',array($item['awb_no'])))return true;
 }
 return false;
}
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id||$id<1){http_response_code(400);exit('Invalid In-Scan record ID.');}
if(empty($_SESSION['inscan_edit_csrf']))$_SESSION['inscan_edit_csrf']=bin2hex(random_bytes(32));
$error='';$success='';
$fields=array('inscan_date'=>'In-Scan Date','consignee_customer'=>'Consignee Customer','asset_name'=>'Asset Name','asset_qty'=>'Asset Quantity','asset_serial_no'=>'Asset Serial Number','weight_kg'=>'Weight (kg)','length_cm'=>'Length (cm)','width_cm'=>'Width (cm)','height_cm'=>'Height (cm)');
$editable=array();foreach($fields as $col=>$label)if(ie_column($conn,'operation_inscan_items',$col))$editable[$col]=$label;
try{
 if(!ie_exists($conn,'operation_inscan_audit_log'))throw new Exception('Audit table missing. Run the supplied SQL migration before editing or deleting.');
 $item=ie_one($conn,'SELECT * FROM operation_inscan_items WHERE id=?','i',array($id));
 if(!$item)throw new Exception('In-Scan record not found.');
 // AWB is immutable; the LP Challan number comes from its source movement.
 $challan_no='';
 if(ie_exists($conn,'lp_cartridge_movements') && ie_column($conn,'lp_cartridge_movements','challan_no')){
  $lp_source=ie_one($conn,'SELECT challan_no FROM lp_cartridge_movements WHERE id=? AND TRIM(awb_no)=TRIM(?) LIMIT 1','is',array((int)$item['movement_id'],(string)$item['awb_no']));
  if($lp_source)$challan_no=trim((string)$lp_source['challan_no']);
 }

 $client_ids=trim((string)($_SESSION['user_clients']??''));
 if($client_ids!==''){$allowed=array_map('intval',explode(',',$client_ids));if((int)$item['customer_id']!==0&&!in_array((int)$item['customer_id'],$allowed,true))throw new Exception('Access denied for this customer.');}
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!hash_equals($_SESSION['inscan_edit_csrf'],(string)($_POST['csrf_token']??'')))throw new Exception('Invalid form token. Reload and try again.');
  $reason=trim((string)($_POST['edit_reason']??''));if(strlen($reason)<5||strlen($reason)>1000)throw new Exception('Enter a reason between 5 and 1000 characters.');
  $requested=(string)($_POST['operation']??'');
  if($requested!==($delete_mode?'delete':'edit'))throw new Exception('Invalid operation.');
  mysqli_begin_transaction($conn);
  try{
   $locked=ie_one($conn,'SELECT * FROM operation_inscan_items WHERE id=? FOR UPDATE','i',array($id));
   if(!$locked)throw new Exception('This record has already been deleted.');
   if(ie_manifested($conn,$locked))throw new Exception('This AWB is already included in a manifest. Edit/Delete is blocked.');
   if(!ie_exists($conn,'operation_status_trails'))throw new Exception('Missing operation_status_trails table.');
   if(trim((string)$employee_id)==='')throw new Exception('Employee ID is missing.');
   $sourceId=(int)$locked['movement_id'];$awb=(string)$locked['awb_no'];
   $sources=array();
   foreach(array('tbl_movement_details','lp_cartridge_movements') as $table){
    $base=ie_one($conn,"SELECT operation_status,ops_status_datetime FROM `$table` WHERE id=? AND TRIM(awb_no)=TRIM(?) FOR UPDATE",'is',array($sourceId,$awb));
    if($base)$sources[$table]=$base;
   }
   if(count($sources)!==1)throw new Exception('Cannot safely identify the source movement. No changes saved.');
   $source=key($sources);$base=current($sources);
   $before=json_encode($locked,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
   $now=date('Y-m-d H:i:s');
   $newStatus=$base['operation_status'];$newStatusDate=$base['ops_status_datetime'];
   if($requested==='edit'){
    $updates=array();$vals=array();$types='';
    foreach($editable as $col=>$label){
     $value=trim((string)($_POST[$col]??''));
     if($col==='inscan_date'){$d=DateTime::createFromFormat('!Y-m-d',$value);if(!$d||$d->format('Y-m-d')!==$value)throw new Exception('Invalid In-Scan date.');}
     if(in_array($col,array('weight_kg','length_cm','width_cm','height_cm'),true)){if(!is_numeric($value)||(float)$value<=0)throw new Exception($label.' must be greater than zero.');}
     if($col==='asset_qty'&&(!ctype_digit($value)||(int)$value<1))throw new Exception('Asset quantity must be a positive whole number.');
     if(strlen($value)>255&&!in_array($col,array('weight_kg','length_cm','width_cm','height_cm'),true))throw new Exception($label.' is too long.');
     $updates[]="`$col`=?";$vals[]=$value;$types.='s';
    }
    $vals[]=$id;$types.='i';
    ie_run($conn,'UPDATE operation_inscan_items SET '.implode(',',$updates).' WHERE id=?',$types,$vals);
    $afterRow=ie_one($conn,'SELECT * FROM operation_inscan_items WHERE id=?','i',array($id));
    $after=json_encode($afterRow,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    // Keep parent parcel measurements in sync only for single-item parcels.
    $inscanId=(int)$locked['inscan_id'];
    $count=ie_one($conn,'SELECT COUNT(*) n FROM operation_inscan_items WHERE inscan_id=?','i',array($inscanId));
    if((int)$count['n']===1){
     $parentUpdates=array();$parentArgs=array();$parentTypes='';
     foreach(array('weight_kg'=>'total_weight_kg','length_cm'=>'length_cm','width_cm'=>'width_cm','height_cm'=>'height_cm') as $from=>$to){if(isset($afterRow[$from])&&ie_column($conn,'operation_inscan',$to)){$parentUpdates[]="`$to`=?";$parentArgs[]=$afterRow[$from];$parentTypes.='s';}}
     if($parentUpdates){$parentArgs[]=$inscanId;$parentTypes.='i';ie_run($conn,'UPDATE operation_inscan SET '.implode(',',$parentUpdates).' WHERE id=?',$parentTypes,$parentArgs);}
    }
   }else{
    $after=null;
    $newStatus='Ready for Inscan';$newStatusDate=$now;
    $sql="UPDATE `$source` SET operation_status=?,ops_status_by=?,ops_status_datetime=?";
    if($source==='lp_cartridge_movements')$sql.=",movement_status='Ready for Inscan'";
    ie_run($conn,$sql.' WHERE id=?','sssi',array($newStatus,(string)$employee_id,$now,$sourceId));
    ie_run($conn,'DELETE FROM operation_inscan_items WHERE id=?','i',array($id));
    $inscanId=(int)$locked['inscan_id'];
    $count=ie_one($conn,'SELECT COUNT(*) n,COALESCE(SUM(weight_kg),0) total FROM operation_inscan_items WHERE inscan_id=?','i',array($inscanId));
    if((int)$count['n']===0)ie_run($conn,'DELETE FROM operation_inscan WHERE id=?','i',array($inscanId));
    else ie_run($conn,'UPDATE operation_inscan SET total_assets=?,total_weight_kg=? WHERE id=?','idi',array((int)$count['n'],(float)$count['total'],$inscanId));
   }
   ie_run($conn,'INSERT INTO operation_inscan_audit_log (inscan_item_id,awb_no,action_type,edited_by,edit_datetime,edit_reason,old_values,new_values) VALUES (?,?,?,?,?,?,?,?)','isssssss',array($id,(string)$locked['awb_no'],strtoupper($requested),$employee_id,$now,$reason,$before,$after));
   $changed=array();
   if($requested==='edit')foreach($editable as $col=>$label){
    if((string)($locked[$col]??'')!==(string)($afterRow[$col]??''))$changed[]=$label;
   }
   $trailRemark=($requested==='edit'?'In-Scan edited. Fields: '.($changed?implode(', ',$changed):'No field changes'):'In-Scan item deleted. Movement reset to Ready for Inscan.').' Reason: '.$reason;
   $trailRemark=function_exists('mb_substr')?mb_substr($trailRemark,0,500,'UTF-8'):substr($trailRemark,0,500);
   ie_run($conn,'INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)','isssssssssissss',array($sourceId,$awb,$source,'Inscan',strtoupper($requested),$base['operation_status'],$newStatus,$base['ops_status_datetime'],$newStatusDate,'operation_inscan_items',$id,$trailRemark,(string)$employee_id,$now,$_SERVER['REMOTE_ADDR']??null));
   mysqli_commit($conn);
   $_SESSION['inscan_action_message']='In-Scan record '.($requested==='edit'?'updated':'deleted').' successfully. Audit and operation status trails saved.';
   header('Location: operation_dashboard_records.php?view=inscan_completed');exit;
  }catch(Throwable $e){mysqli_rollback($conn);throw $e;}
 }
}catch(Throwable $e){$error=$e->getMessage();}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo $delete_mode?'Delete':'Edit';?> In-Scan</title><?php include 'adminscripts.php';?></head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include 'leftpanel.php';?><div class="content-wrapper"><div class="container-fluid">
<div class="card mb-3"><div class="card-header"><h5 class="mb-0"><?php echo $delete_mode?'Delete':'Edit';?> In-Scan Record</h5></div><div class="card-body">
<?php if($error):?><div class="alert alert-danger"><?php echo ie_h($error);?></div><?php endif;?>
<?php if(isset($item)&&$item):?>
<div class="row mb-3">
 <div class="col-md-6 mb-2"><label><strong>AWB Number</strong></label><input class="form-control" type="text" value="<?php echo ie_h($item['awb_no']);?>" readonly><small class="text-muted">AWB number cannot be changed.</small></div>
 <div class="col-md-6 mb-2"><label><strong>Challan Number</strong></label><input class="form-control" type="text" value="<?php echo ie_h($challan_no!==''?$challan_no:'Not available');?>" readonly><small class="text-muted">From LP movement record, where available.</small></div>
</div><div class="mb-3 text-muted">In-Scan Item ID: <?php echo (int)$id;?></div>
<form method="post"><input type="hidden" name="csrf_token" value="<?php echo ie_h($_SESSION['inscan_edit_csrf']);?>"><input type="hidden" name="operation" value="<?php echo $delete_mode?'delete':'edit';?>">
<?php if(!$delete_mode):?><div class="row">
<?php foreach($editable as $col=>$label):?><div class="col-md-4 mb-3"><label for="f_<?php echo ie_h($col);?>"><?php echo ie_h($label);?></label>
<input class="form-control" id="f_<?php echo ie_h($col);?>" name="<?php echo ie_h($col);?>" type="<?php echo $col==='inscan_date'?'date':(in_array($col,array('asset_qty','weight_kg','length_cm','width_cm','height_cm'),true)?'number':'text');?>" <?php echo in_array($col,array('asset_qty','weight_kg','length_cm','width_cm','height_cm'),true)?'step="any" min="0.001"':'';?> value="<?php echo ie_h($item[$col]??'');?>" required></div><?php endforeach;?></div><?php else:?>
<div class="alert alert-warning"><strong>Warning:</strong> This permanently deletes the In-Scan item, resets the source movement status to Ready for Inscan, and records the deletion in both logs.</div><?php endif;?>
<div class="form-group"><label for="reason">Reason for <?php echo $delete_mode?'deletion':'editing';?> <span class="text-danger">*</span></label><textarea id="reason" name="edit_reason" class="form-control" rows="3" minlength="5" maxlength="1000" required placeholder="Explain why this record is being <?php echo $delete_mode?'deleted':'updated';?>"></textarea></div>
<button class="btn btn-<?php echo $delete_mode?'danger':'primary';?>" type="submit" onclick="return <?php echo $delete_mode?"confirm('Delete this In-Scan record and reset its source status to Ready for Inscan?')":'true';?>"><?php echo $delete_mode?'Confirm Delete':'Save Changes';?></button> <a class="btn btn-secondary" href="operation_dashboard_records.php?view=inscan_completed">Cancel</a></form>
<?php endif;?></div></div></div><?php include 'adminfooter.php';?><?php include 'logoutpopup.php';?><?php include 'bottomscript.php';?></div></body></html>

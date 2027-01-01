<?php
/** Eagle World Express - Manual Inscan Submission */
include 'db/mysql.php';
include 'adminprotect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');
if (in_array((string)($_SESSION['itype'] ?? ''), ['3','5'], true)) { header('Location: index.php'); exit; }
if (!isset($_SESSION['manual_inscan_queue'])) $_SESSION['manual_inscan_queue'] = [];
if (empty($_SESSION['manual_inscan_csrf'])) $_SESSION['manual_inscan_csrf'] = bin2hex(random_bytes(32));
$errors=[]; $notice='';
function mi_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function mi_query($db,$sql,$types='',$args=[]){$s=$db->prepare($sql);if($types){$refs=[];foreach($args as $k=>$v)$refs[$k]=&$args[$k];$s->bind_param($types,...$refs);} $s->execute();$r=$s->get_result();$rows=$r?$r->fetch_all(MYSQLI_ASSOC):[];$s->close();return $rows;}
function mi_columns($db,$table){$rows=mi_query($db,'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?','s',[$table]);return array_column($rows,'COLUMN_NAME');}
function mi_col($cols,$options){foreach($options as $wanted){foreach($cols as $actual){if(strcasecmp((string)$actual,(string)$wanted)===0)return $actual;}}return null;}
function mi_ident($s){return '`'.str_replace('`','``',$s).'`';}
function mi_allowed($row,$type='movement'){
 // LP records have no customer_id in operation_inscan.php and are handled as a separate source.
 if($type==='lp')return true;
 $scope=trim((string)($_SESSION['user_clients']??''));
 if($scope==='')return true;
 if(!isset($row['customer_id']))return false;
 return in_array((int)$row['customer_id'],array_map('intval',explode(',',$scope)),true);
}
function mi_status_ok($v,$type='movement'){
 $s=strtolower(trim((string)$v));
 // Manual submission accepts pre-Inscan movements, regardless of upstream dispatch status.
 // The actual Inscan page requires 'Ready for Inscan' for normal movements.
 if(in_array($s,['ready for inscan','ready for in-scan','in-scan completed','inscan completed','in scan completed','manifest created','manifest verified','manifest generated','rto','cancelled','canceled'],true))return false;
 return true;
}
function mi_processed($db,$type,$row,$cfg){
 $id=(int)$row[$cfg['id']];$awb=(string)($cfg['awb']?($row[$cfg['awb']]??''):'');
 foreach(['operation_inscan_items','operation_manifest_items'] as $table){
  $cols=mi_columns($db,$table);
   $movementCol=mi_col($cols,['movement_id']);$awbCol=mi_col($cols,['awb_no']);$itemId=mi_col($cols,['id']);
  if(!$movementCol||!$awbCol||!$itemId)continue;
  $matches=mi_query($db,'SELECT '.mi_ident($itemId).' FROM '.mi_ident($table).' WHERE '.mi_ident($movementCol).'=? AND '.mi_ident($awbCol).'=? LIMIT 1','is',[$id,$awb]);
  if($matches)return $table;
 }
 return '';
}
function mi_config($db){
 $config=[];
 foreach(['tbl_movement_details'=>'movement','lp_cartridge_movements'=>'lp'] as $table=>$type){
  $cols=mi_columns($db,$table);if(!$cols)continue;
  $id=mi_col($cols,['id']);$awb=mi_col($cols,['awb_no','awb_number','awb']);$challan=mi_col($cols,['challan_no']);$status=mi_col($cols,$type==='movement'?['operation_status']:['movement_status']);
  if($id&&($awb||$challan)&&$status)$config[$type]=compact('table','cols','id','awb','challan','status');
 }
 return $config;
}
function mi_row($db,$cfg,$id,$lock=false){$sql='SELECT * FROM '.mi_ident($cfg['table']).' WHERE '.mi_ident($cfg['id']).'=? LIMIT 1'.($lock?' FOR UPDATE':'');$rows=mi_query($db,$sql,'s',[(string)$id]);return $rows[0]??null;}
function mi_search($db,$cfg,$term){
 // Match exact source AWB/Challan first; barcode input may contain invisible whitespace.
 $term=trim((string)$term);
 $where=[];$args=[];
 foreach(['awb','challan'] as $k){
  if($cfg[$k]){$where[]='TRIM('.mi_ident($cfg[$k]).')=?';$args[]=$term;}
 }
 $sql='SELECT * FROM '.mi_ident($cfg['table']).' WHERE ('.implode(' OR ',$where).') ORDER BY '.mi_ident($cfg['id']).' ASC LIMIT 500';
 $rows=mi_query($db,$sql,str_repeat('s',count($args)),$args);
 if($rows)return $rows;
 // Pickup request items may hold the AWB before verification. Resolve to an
 // EXISTING movement using the same movement_id/matched_movement_id mapping.
 if($cfg['table']==='tbl_movement_details'){
  $pickupCols=mi_columns($db,'operation_pickup_request_items');
  $pickupAwb=mi_col($pickupCols,['awb_no','awb_number','awb']);
  $links=array_values(array_filter([mi_col($pickupCols,['movement_id']),mi_col($pickupCols,['matched_movement_id'])]));
  if($pickupAwb && $links){
   $parts=[];foreach($links as $link)$parts[]='m.id=i.'.mi_ident($link);
   $linked=mi_query($db,'SELECT DISTINCT m.* FROM tbl_movement_details m JOIN operation_pickup_request_items i ON ('.implode(' OR ',$parts).') WHERE TRIM(i.'.mi_ident($pickupAwb).')=? ORDER BY m.id ASC LIMIT 500','s',[$term]);
   if($linked)return $linked;
  }
 }
 // Some scanners or stored values insert spaces/hyphens. Only use normalized FULL matches.
 $normalized=preg_replace('/[\s\-]+/u','',$term);
 if($normalized==='' || strlen($normalized)<4)return [];
 $where=[];$args=[];
 foreach(['awb','challan'] as $k){
  if($cfg[$k]){$where[]="UPPER(REPLACE(REPLACE(TRIM(".mi_ident($cfg[$k])."), CHAR(32), ''), '-', ''))=UPPER(?)";$args[]=$normalized;}
 }
 return mi_query($db,'SELECT * FROM '.mi_ident($cfg['table']).' WHERE ('.implode(' OR ',$where).') ORDER BY '.mi_ident($cfg['id']).' ASC LIMIT 500',str_repeat('s',count($args)),$args);
}
function mi_lookup_diagnostics($db,$configs,$term){
 $notes=[];
 foreach($configs as $type=>$cfg){
  $where=[];$args=[];
  foreach(['awb','challan'] as $k){if($cfg[$k]){$where[]='TRIM('.mi_ident($cfg[$k]).')=?';$args[]=$term;}}
  $r=mi_query($db,'SELECT COUNT(*) AS n FROM '.mi_ident($cfg['table']).' WHERE '.implode(' OR ',$where),str_repeat('s',count($args)),$args);
  $notes[]=$cfg['table'].': '.(int)($r[0]['n']??0).' exact match(es)';
 }
 $pickupCols=mi_columns($db,'operation_pickup_request_items');
 $pickupAwb=mi_col($pickupCols,['awb_no','awb_number','awb']);
 if($pickupAwb){
  $r=mi_query($db,'SELECT COUNT(*) AS n FROM operation_pickup_request_items WHERE TRIM('.mi_ident($pickupAwb).')=?','s',[$term]);
  $n=(int)($r[0]['n']??0);
  $notes[]='operation_pickup_request_items: '.$n.' match(es)';
  if($n)$notes[]='Pickup request item exists, but it may have no linked movement. A movement must exist in tbl_movement_details before it can be sent to Inscan.';
 }
 return implode('; ',$notes);
}
function mi_label($row,$cfg,$names){$c=mi_col($cfg['cols'],$names);return $c?(string)($row[$c]??''):'';}
try{$configs=mi_config($conn);if(!$configs)throw new Exception('No supported movement tables/status columns found.');}catch(Throwable $e){$configs=[];$errors[]=$e->getMessage();}
if($_SERVER['REQUEST_METHOD']==='POST' && $configs){
 try{
  if(!hash_equals($_SESSION['manual_inscan_csrf'],(string)($_POST['csrf_token']??'')))throw new Exception('Form security token invalid. Reload this page.');
  $action=(string)($_POST['action']??'');
  if($action==='add'){
   $term=trim((string)($_POST['awb_no']??''));if($term===''||strlen($term)>100)throw new Exception('Enter a valid AWB / Challan number.');
   $added=0;$found=0;$denied=0;$ineligible=[];$queued=0;
   foreach($configs as $type=>$cfg){foreach(mi_search($conn,$cfg,$term) as $row){
    $found++;
    if(!mi_allowed($row,$type)){$denied++;continue;}
    if(!mi_status_ok($row[$cfg['status']],$type)||!mi_status_ok($row['operation_status']??null,$type)){$ineligible[]=$type.' #'.$row[$cfg['id']].' ('.$cfg['status'].': '.(string)$row[$cfg['status']].')';continue;}
    if(mi_processed($conn,$type,$row,$cfg)){$ineligible[]=$type.' #'.$row[$cfg['id']].' (already Inscan / Manifest)';continue;}
    $key=$type.':'.$row[$cfg['id']];if(!in_array($key,$_SESSION['manual_inscan_queue'],true)){$_SESSION['manual_inscan_queue'][]=$key;$added++;}else{$queued++;}
   }}
   if(!$added){
    if(!$found)throw new Exception('AWB / Challan not found in movement records. Checked database '.(string)($conn->query('SELECT DATABASE() AS db')->fetch_assoc()['db']??'unknown').' — '.mi_lookup_diagnostics($conn,$configs,$term).'. This form cannot create a missing movement record automatically.');
    if($denied===$found)throw new Exception('AWB found, but the customer is not assigned to your login.');
    if($queued && $queued+$denied+count($ineligible)===$found)throw new Exception('Matching movement is already in your submission list.');
    throw new Exception('AWB found but cannot be added. '.implode('; ',array_slice($ineligible,0,5)));
   }
   $notice="$added movement(s) added to the submission list.";
  }elseif($action==='remove'){
   $key=(string)($_POST['key']??'');$_SESSION['manual_inscan_queue']=array_values(array_diff($_SESSION['manual_inscan_queue'],[$key]));$notice='Record removed.';
  }elseif($action==='clear'){
   $_SESSION['manual_inscan_queue']=[];$notice='List cleared.';
  }elseif($action==='confirm'){
   $keys=array_values(array_unique($_SESSION['manual_inscan_queue']));if(!$keys)throw new Exception('Add at least one movement.');
   $employee=trim((string)($_SESSION['employee_id']??''));
   if($employee==='')throw new Exception('Employee ID missing. Please log in again.');
   $now=date('Y-m-d H:i:s');
   $conn->begin_transaction();
   try{
    foreach($keys as $key){$parts=explode(':',$key,2);if(count($parts)!==2||!isset($configs[$parts[0]])||!ctype_digit($parts[1]))throw new Exception('Invalid queued record.');
     $cfg=$configs[$parts[0]];$row=mi_row($conn,$cfg,$parts[1],true);
     if(!$row||!mi_allowed($row,$parts[0])||!mi_status_ok($row[$cfg['status']],$parts[0])||mi_processed($conn,$parts[0],$row,$cfg))throw new Exception('A record is missing, inaccessible or already processed. Refresh the list.');
     foreach(['operation_status','ops_status_by','ops_status_datetime'] as $required){
      if(!array_key_exists($required,$row))throw new Exception($cfg['table'].': missing column '.$required);
     }
     if(!mi_status_ok($row['operation_status'],$parts[0]))throw new Exception($cfg['table'].' #'.$parts[1].': operation status already processed or blocked.');
     $oldStatus=$row['operation_status'];$oldDate=$row['ops_status_datetime'];
     $awb=$cfg['awb']?(string)($row[$cfg['awb']]??''):'';
     $challan=$cfg['challan']?(string)($row[$cfg['challan']]??''):'';
     $newStatus='Ready for Inscan';$id=(int)$parts[1];
     $extra=$parts[0]==='lp'?", ".mi_ident($cfg['status'])."='Ready for Inscan'":'';
     $stmt=$conn->prepare('UPDATE '.mi_ident($cfg['table']).' SET operation_status=?, ops_status_by=?, ops_status_datetime=?'.$extra.' WHERE '.mi_ident($cfg['id']).'=?');
     $stmt->bind_param('sssi',$newStatus,$employee,$now,$id);$stmt->execute();$stmt->close();
     $source=$cfg['table'];$stage='Manual Inscan Submission';$actionType='SUBMIT';
     $remark='Manually submitted for Inscan'.($challan!==''?'; Challan: '.$challan:'');
     $ip=$_SERVER['REMOTE_ADDR']??null;
     $stmt=$conn->prepare('INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,NULL,?,?,?,?)');
     $stmt->bind_param('isssssssssissss',$id,$awb,$source,$stage,$actionType,$oldStatus,$newStatus,$oldDate,$now,$source,$id,$remark,$employee,$now,$ip);
     $stmt->execute();$stmt->close();
    }
    $conn->commit();$_SESSION['manual_inscan_queue']=[];$notice=count($keys).' movement(s) successfully marked Ready for Inscan.';
   }catch(Throwable $e){$conn->rollback();throw $e;}
  }else throw new Exception('Unknown action.');
 }catch(Throwable $e){$errors[]=$e->getMessage();}
}
$queue=[];
foreach($_SESSION['manual_inscan_queue'] as $key){$parts=explode(':',$key,2);if(count($parts)!==2||!isset($configs[$parts[0]])||!ctype_digit($parts[1]))continue;$cfg=$configs[$parts[0]];try{$row=mi_row($conn,$cfg,$parts[1]);if($row&&mi_allowed($row,$parts[0]))$queue[]=compact('key','row','cfg')+['type'=>$parts[0]];}catch(Throwable $e){$errors[]=$e->getMessage();}}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manual Inscan Submission</title><?php include 'adminscripts.php'; ?>
<style>.mi-head{background:#16345c;color:white;padding:17px 20px;border-radius:8px 8px 0 0}.mi-card{background:white;border:1px solid #dee5ee;border-radius:8px;margin:16px 0;overflow:hidden}.mi-body{padding:20px}.mi-table th{white-space:nowrap;background:#f1f5fa}.mi-scan{font-size:19px;height:49px}.mi-actions{display:flex;gap:9px;flex-wrap:wrap}.mi-count{font-size:24px;font-weight:700;color:#16345c}</style></head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include 'leftpanel.php'; ?><div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink='index.php';$mainTitle='Home';$subTitleLink='';$subTitle='Manual Inscan Submission';include 'operation_breadcrumb.php'; ?>
<div class="mi-card"><div class="mi-head"><h4 class="mb-0"><i class="fa fa-barcode"></i> Manual Inscan Submission</h4><small>Scan AWB / Challan → Review records → Confirm Ready for Inscan</small></div><div class="mi-body">
<?php if($notice):?><div class="alert alert-success"><?=mi_h($notice)?></div><?php endif; ?>
<?php foreach($errors as $error):?><div class="alert alert-danger"><?=mi_h($error)?></div><?php endforeach; ?>
<form method="post" id="scanForm" autocomplete="off"><input type="hidden" name="csrf_token" value="<?=mi_h($_SESSION['manual_inscan_csrf'])?>"><input type="hidden" name="action" value="add"><label for="awb"><strong>AWB / Challan Number</strong></label><div class="input-group"><input autofocus id="awb" class="form-control mi-scan" name="awb_no" placeholder="Enter or scan AWB number" required maxlength="100"><div class="input-group-append"><button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Add Record</button></div></div><small class="text-muted">Scan repeatedly to build the list. No movement status changes until confirmation.</small></form>
</div></div>
<div class="mi-card"><div class="mi-body"><div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Submission List <span class="badge badge-primary"><?=count($queue)?></span></h5><span class="mi-count"><?=count($queue)?> <small style="font-size:13px">records</small></span></div><div class="table-responsive"><table class="table table-bordered table-hover mi-table"><thead><tr><th>Sr No.</th><th>Source</th><th>AWB No.</th><th>Challan No.</th><th>Customer</th><th>From Branch</th><th>To Branch</th><th>Asset Type</th><th>Serial No.</th><th>Qty</th><th>Current Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($queue as $i=>$item):$r=$item['row'];$c=$item['cfg'];?><tr><td><?=$i+1?></td><td><?=mi_h(strtoupper($item['type']))?></td><td><strong><?=mi_h($c['awb']?($r[$c['awb']]??''):'')?></strong></td><td><?=mi_h($c['challan']?($r[$c['challan']]??''):'')?></td><td><?=mi_h(mi_label($r,$c,['customer_name','company_name','customer_id']))?></td><td><?=mi_h(mi_label($r,$c,['pickup_from_branch_code','from_branch_code','branch_code']))?></td><td><?=mi_h(mi_label($r,$c,['to_branch_code','destination_branch_code']))?></td><td><?=mi_h(mi_label($r,$c,['asset_name','assets_type','model_no']))?></td><td><?=mi_h(mi_label($r,$c,['asset_sr_no','serial_no','serial_number']))?></td><td><?=mi_h(mi_label($r,$c,['asset_qty','qty','quantity']))?></td><td><?=mi_h($r[$c['status']])?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=mi_h($_SESSION['manual_inscan_csrf'])?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?=mi_h($item['key'])?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa fa-trash"></i> Remove</button></form></td></tr><?php endforeach;?>
<?php if(!$queue):?><tr><td colspan="12" class="text-center text-muted py-4">No records added. Enter or scan an AWB number above.</td></tr><?php endif;?></tbody></table></div>
<div class="mi-actions"><form method="post" onsubmit="return confirm('Confirm all listed movements as Ready for Inscan?');"><input type="hidden" name="csrf_token" value="<?=mi_h($_SESSION['manual_inscan_csrf'])?>"><input type="hidden" name="action" value="confirm"><button type="submit" class="btn btn-success" <?=$queue?'':'disabled'?>> <i class="fa fa-check-circle"></i> Confirm & Submit for Inscan (<?=count($queue)?>)</button></form><form method="post" onsubmit="return confirm('Clear all queued records?');"><input type="hidden" name="csrf_token" value="<?=mi_h($_SESSION['manual_inscan_csrf'])?>"><input type="hidden" name="action" value="clear"><button type="submit" class="btn btn-outline-secondary" <?=$queue?'':'disabled'?>>Clear List</button></form></div>
<p class="mt-3"><a href="operation_inscan.php" class="btn btn-outline-primary btn-sm"><i class="fa fa-barcode"></i> Open In-Scan Page</a></p><p class="text-muted mt-3 mb-0"><i class="fa fa-info-circle"></i> Confirmation updates the movement status to <strong>Ready for Inscan</strong>. Use your existing Inscan page to scan these movements.</p>
</div></div></div></div><script>document.addEventListener('DOMContentLoaded',function(){var input=document.getElementById('awb');if(input)input.focus();});</script></body></html>

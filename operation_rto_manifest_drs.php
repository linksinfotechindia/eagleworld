<?php
include 'db/mysql.php';
include 'adminprotect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');
if(in_array((string)($_SESSION['itype']??''),['3','5'],true)){header('Location: index.php');exit;}
$employee_id=trim((string)($_SESSION['employee_id']??$_SESSION['username']??'0'));
if(empty($_SESSION['rto_document_csrf']))$_SESSION['rto_document_csrf']=bin2hex(random_bytes(32));
$pageheading='RTO Manifest / DRS';
$rdPopup=defined('RTO_DOCUMENT_WINDOW') && RTO_DOCUMENT_WINDOW;
function rd_h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function rd_query($db,$sql,$types='',$values=[]){$st=$db->prepare($sql);if($types)$st->bind_param($types,...$values);$st->execute();return $st;}
function rd_rows($db,$sql,$types='',$values=[]){$st=rd_query($db,$sql,$types,$values);$r=$st->get_result();$a=$r?$r->fetch_all(MYSQLI_ASSOC):[];$st->close();return $a;}
function rd_one($db,$sql,$types='',$values=[]){return rd_rows($db,$sql,$types,$values)[0]??null;}
function rd_json($v){$a=json_decode((string)$v,true);return is_array($a)?$a:[];}
function rd_first(...$values){foreach($values as $v)if(trim((string)$v)!=='')return trim((string)$v);return '';}
function rd_asset($db,$value){
 $value=trim((string)$value);if(!ctype_digit($value))return $value;
 static $maps=null;if($maps===null){$maps=[];try{
 $cols=rd_rows($db,"SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE '%asset%' ORDER BY TABLE_NAME,ORDINAL_POSITION");
 $tables=[];foreach($cols as $c)$tables[$c['TABLE_NAME']][]=$c['COLUMN_NAME'];
 foreach($tables as $t=>$names){if(!preg_match('/^(?:tbl_)?(?:master_)?assets?(?:_?type)?(?:_?master)?$/i',$t))continue;
 $ids=array_intersect(['id','asset_type_id','assets_type_id','asset_id'],$names);$labels=array_intersect(['asset_name','assets_name','asset_type_name','assets_type_name','asset_type','assets_type','name','type_name'],$names);
 if(!$ids||!$labels)continue;$id=reset($ids);$label=reset($labels);if($id===$label)continue;
 foreach(rd_rows($db,"SELECT `$id` id, `$label` name FROM `$t`") as $r)if(trim($r['name'])!==''&&!ctype_digit(trim($r['name'])))$maps[$r['id']][$r['name']]=true;
 }}catch(Throwable $e){error_log($e->getMessage());}}
 $matches=array_keys($maps[$value]??[]);return count($matches)===1?$matches[0]:'Unknown asset (ID '.$value.')';
}
function rd_destination($item){$x=rd_json($item['format_details']??'');return rd_first($item['destination']??'', $x['to_branch_name']??'', $x['to_branch_code']??'');}
function rd_party($d){$h=rd_json($d['format_details']??'');if($d['document_type']==='DRS')return rd_first($h['delivered_by']??'', $d['vendor_name'], $d['courier_name'], 'Not recorded');return rd_first(implode(' / ',array_unique(array_filter([$d['vendor_name'],$d['courier_name']]))),$h['through_vendor_id']??'','Not recorded');}
function rd_tables($db){foreach(['operation_rto','operation_rto_documents','operation_rto_document_items','operation_rto_document_trails'] as $t){$r=rd_one($db,'SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?','s',[$t]);if(!(int)($r['n']??0))throw new Exception('Missing table '.$t.'. Import operation_rto_manifest_drs.sql first.');}}
// Synchronize the exact archived movement and append its audit event.
function rd_sync_status($db,$r,$type,$itemId,$docNo,$employee,$now,$vendor){
 $mid=(int)($r['movement_id']??0);$awb=trim((string)($r['awb_no']??''));
 $source=trim((string)($r['source_table']??''));
 $allowed=['tbl_movement_details','lp_cartridge_movements'];
 if($mid<1 || $awb==='')throw new Exception('Missing movement ID or AWB for RTO '.$r['id']);
 if($source!=='' && !in_array($source,$allowed,true))throw new Exception('Unsupported movement source for AWB '.$awb.': '.$source);
 $matches=[];
 foreach($source!==''?[$source]:$allowed as $table){
  $row=rd_one($db,"SELECT id,awb_no,operation_status,ops_status_datetime FROM `$table` WHERE id=? AND TRIM(awb_no)=? FOR UPDATE",'is',[$mid,$awb]);
  if($row)$matches[$table]=$row;
 }
 if(count($matches)!==1)throw new Exception('Missing or ambiguous base movement for AWB '.$awb.' (ID '.$mid.').');
 $table=array_key_first($matches);$old=$matches[$table];
 $previous=trim((string)$old['operation_status']);
 if($previous!=='' && strcasecmp($previous,'RTO')!==0)throw new Exception('AWB '.$awb.' has operation status '.$previous.'; expected RTO or blank.');
 $status=$type==='MANIFEST'?'RTO- Menifest Generated':'RTO-DRS Generated';
 $stage=$type==='MANIFEST'?'RTO Manifest':'RTO DRS';
 rd_query($db,"UPDATE `$table` SET operation_status=?,ops_status_by=?,ops_status_datetime=? WHERE id=?",'sssi',[$status,$employee,$now,$mid])->close();
 rd_query($db,"INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,?,'GENERATE',?,?,?,?, 'operation_rto_document_items',?,?,?,?,?,?)",
 'isssssssiissss',[$mid,$awb,$table,$stage,$old['operation_status'],$status,$old['ops_status_datetime'],$now,$itemId,$vendor,'Generated '.$docNo,$employee,$now,$_SERVER['REMOTE_ADDR']??null])->close();
}
function rd_selected($db,$ids,$lock=false){
 $ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0)));
 if(!$ids||count($ids)>100)throw new Exception('Select between 1 and 100 open RTO AWBs.');
 $place=implode(',',array_fill(0,count($ids),'?'));
 $sql="SELECT r.* FROM operation_rto r LEFT JOIN operation_rto_document_items i ON i.rto_id=r.id WHERE r.id IN ($place) AND i.id IS NULL ORDER BY r.id".($lock?' FOR UPDATE':'');
 $rows=rd_rows($db,$sql,str_repeat('i',count($ids)),$ids);
 if(count($rows)!==count($ids))throw new Exception('Some selected RTOs are already assigned or no longer available. Refresh the list.');
 return $rows;
}
$errors=[];$preview=[];$doc=null;$docItems=[];$documentList=[];
$rdList=$rdPopup && isset($_GET['list']);
$rdPrint=$rdPopup && isset($_GET['print']);
$filter=strtolower((string)($_GET['filter']??'open'));
if(!in_array($filter,['open','manifest','drs'],true))$filter='open';
$search=trim((string)($_GET['awb']??''));
try{
 rd_tables($conn);
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!hash_equals($_SESSION['rto_document_csrf'],(string)($_POST['csrf_token']??'')))throw new Exception('Invalid or expired form request.');
  $action=(string)($_POST['action']??'');
  $type=(string)($_POST['document_type']??'');
  if(!in_array($type,['MANIFEST','DRS'],true))throw new Exception('Choose Manifest or DRS.');
  $ids=$_POST['rto_ids']??[];if(!is_array($ids))throw new Exception('Invalid AWB selection.');
  if($action==='preview'){$preview=rd_selected($conn,$ids);}
  elseif($action==='create'){
   $employee_id=trim((string)($_SESSION['employee_id']??''));
   if($employee_id==='' || $employee_id==='0')throw new Exception('Employee ID missing. Please log in again.');
   $now=date('Y-m-d H:i:s');
   if(!rd_one($conn,"SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='operation_status_trails'"))throw new Exception('Missing operation_status_trails table.');
   $date=(string)($_POST['document_date']??'');
   $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
   if(!$dt||$dt->format('Y-m-d')!==$date)throw new Exception('Invalid document date.');
   $fields=[];foreach(['vendor_name','courier_name','vehicle_no','driver_name','driver_mobile','origin','destination','remarks'] as $key)$fields[$key]=trim((string)($_POST[$key]??''));
   foreach($fields as $key=>$val)if(strlen($val)>($key==='remarks'?5000:200))throw new Exception('Field too long: '.$key);
   if($fields['driver_mobile']!==''&&!preg_match('/^[0-9+() \-]{7,40}$/',$fields['driver_mobile']))throw new Exception('Invalid driver mobile number.');
   $extraHeader=['through_vendor_id'=>trim((string)($_POST['through_vendor_id']??'')),
    'delivered_by'=>trim((string)($_POST['delivered_by']??''))];
   if($type==='MANIFEST' && ($fields['vendor_name']==='' || $extraHeader['through_vendor_id']===''))
      throw new Exception('Vendor / Courier Name and Through - Select Vendor are required.');
   if($type==='DRS' && $extraHeader['delivered_by']==='')
      throw new Exception('Delivered By is required.');
   $itemEdits=$_POST['item']??[];if(!is_array($itemEdits))throw new Exception('Invalid item details.');
   $conn->begin_transaction();
   try{
    $rows=rd_selected($conn,$ids,true);
    $prefix=$type==='MANIFEST'?'RTOM':'RTOD';
    // Unique number derives from database auto-increment ID, not a race-prone COUNT().
    rd_query($conn,'INSERT INTO operation_rto_documents (document_no,document_type,document_date,vendor_name,courier_name,vehicle_no,driver_name,driver_mobile,origin,destination,remarks,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)','ssssssssssss',[
     'PENDING-'.bin2hex(random_bytes(12)),$type,$date,$fields['vendor_name'],$fields['courier_name'],$fields['vehicle_no'],$fields['driver_name'],$fields['driver_mobile'],$fields['origin'],$fields['destination'],$fields['remarks'],$employee_id]);
    $docId=$conn->insert_id;
    $docNo=$prefix.'/'.date('Ym',strtotime($date)).'/'.str_pad((string)$docId,6,'0',STR_PAD_LEFT);
    rd_query($conn,'UPDATE operation_rto_documents SET document_no=? WHERE id=?','si',[$docNo,$docId]);
    foreach($rows as $r){
     $rid=(int)$r['id'];$edit=$itemEdits[$rid]??[];
     $forward=trim((string)($edit['forwarding_no']??$r['forwarding_no']??''));
     $dest=rd_first($edit['destination']??'', $edit['to_branch_name']??'', $r['destination']??'');
     $qty=(int)($edit['quantity']??$r['quantity']??1);
     $weight=(float)($edit['actual_weight']??$r['actual_weight']??0);
     $reason=trim((string)($edit['reason']??$r['rto_reason']??''));
     $remark=trim((string)($edit['remark']??''));
     if($qty<1||$qty>100000||!is_finite($weight)||$weight<0||$weight>999999999)throw new Exception('Invalid quantity or weight for AWB '.$r['awb_no']);
     foreach([$forward,$dest,$reason,$remark] as $v)if(strlen($v)>500)throw new Exception('Item field too long for AWB '.$r['awb_no']);
     rd_query($conn,'INSERT INTO operation_rto_document_items (document_id,rto_id,awb_no,forwarding_no,destination,quantity,actual_weight,reason,remark) VALUES (?,?,?,?,?,?,?,?,?)','iisssidss',[$docId,$rid,(string)$r['awb_no'],$forward,$dest,$qty,$weight,$reason,$remark]);
     $itemId=$conn->insert_id;
     $detailKeys=['mode','box_awb_no','length_cm','width_cm','height_cm','volumetric_weight',
       'initiated_by','call_id','from_branch_code','from_branch_name','to_branch_code',
       'to_branch_name','asset_type','serial_number','make'];
     $details=[];
     foreach($detailKeys as $dk)$details[$dk]=trim((string)($edit[$dk]??''));
     rd_query($conn,'UPDATE operation_rto_document_items SET format_details=? WHERE document_id=? AND rto_id=?',
       'sii',[json_encode($details,JSON_INVALID_UTF8_SUBSTITUTE),$docId,$rid]);
     rd_query($conn,'INSERT INTO operation_rto_document_trails (rto_id,document_id,action,action_by) VALUES (?,?,?,?)','iiss',[$rid,$docId,'ADD_TO_'.$type,$employee_id]);
     $vendorId=$type==='MANIFEST' && ctype_digit($extraHeader['through_vendor_id']) && (int)$extraHeader['through_vendor_id']>0?(int)$extraHeader['through_vendor_id']:null;
     rd_sync_status($conn,$r,$type,$itemId,$docNo,$employee_id,$now,$vendorId);
    }
    rd_query($conn,'UPDATE operation_rto_documents SET format_details=? WHERE id=?','si',[
      json_encode($extraHeader,JSON_INVALID_UTF8_SUBSTITUTE),$docId]);
    $conn->commit();$_SESSION['rto_document_flash']=$docNo.' generated successfully.';
    header('Location: operation_rto_document_window.php?view='.$docId);exit;
   }catch(Throwable $e){$conn->rollback();throw $e;}
  }else throw new Exception('Invalid action.');
 }
 $view=(int)($_GET['print']??$_GET['view']??0);
 if($view>0){$doc=rd_one($conn,'SELECT * FROM operation_rto_documents WHERE id=?','i',[$view]);if(!$doc)throw new Exception('Document not found.');$docItems=rd_rows($conn,'SELECT * FROM operation_rto_document_items WHERE document_id=? ORDER BY id','i',[$view]);}
 if($rdList){
  $listType=strtoupper((string)($_GET['list']??''));
  if(!in_array($listType,['MANIFEST','DRS'],true))throw new Exception('Invalid document type.');
  $documentList=rd_rows($conn,'SELECT d.*, (SELECT COUNT(*) FROM operation_rto_document_items i WHERE i.document_id=d.id) AS item_count FROM operation_rto_documents d WHERE d.document_type=? ORDER BY d.id DESC','s',[$listType]); 
  $destinations=[];foreach(rd_rows($conn,'SELECT i.document_id,i.destination,i.format_details FROM operation_rto_document_items i JOIN operation_rto_documents d ON d.id=i.document_id WHERE d.document_type=?','s',[$listType]) as $item){$dest=rd_destination($item);if($dest!=='')$destinations[$item['document_id']][$dest]=true;}
  foreach($documentList as &$d){$d['display_destination']=rd_first(implode(', ',array_keys($destinations[$d['id']]??[])),$d['destination'],'Not recorded');}unset($d);

 }
 $where=$filter==='open'?'i.id IS NULL':'d.document_type=?';
 $params=[];$types='';if($filter!=='open'){$params[]=strtoupper($filter);$types.='s';}
 if($search!==''){$where.=' AND (r.awb_no LIKE ? OR r.rto_no LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';$types.='ss';}
 $records=rd_rows($conn,'SELECT r.id,r.rto_no,r.awb_no,r.rto_reason,r.rto_status,r.created_at,r.manifest_no,r.forwarding_no,r.destination,r.quantity,r.actual_weight,r.co_courier,i.document_id,d.document_no,d.document_type,d.document_date FROM operation_rto r LEFT JOIN operation_rto_document_items i ON i.rto_id=r.id LEFT JOIN operation_rto_documents d ON d.id=i.document_id WHERE '.$where.' ORDER BY r.id DESC LIMIT 500',$types,$params);
 $counts=rd_one($conn,"SELECT SUM(i.id IS NULL) open_count,SUM(d.document_type='MANIFEST') manifest_count,SUM(d.document_type='DRS') drs_count FROM operation_rto r LEFT JOIN operation_rto_document_items i ON i.rto_id=r.id LEFT JOIN operation_rto_documents d ON d.id=i.document_id");
}catch(Throwable $e){$errors[]=$e->getMessage();$records=$records??[];}
if($rdPopup && $doc){
 ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title><?=rd_h($doc['document_no'])?></title><style>body{font:14px Arial,sans-serif;color:#111;margin:20px}.rd-card{padding:12px}.d-flex{display:flex;justify-content:space-between;align-items:center}.text-center{text-align:center}.row{display:flex;gap:16px;margin:12px 0}.row>div{flex:1}.text-right{text-align:right}.table-responsive{overflow-x:auto}table{border-collapse:collapse;width:100%}th,td{border:1px solid #888;padding:6px;text-align:left;overflow-wrap:anywhere}th{background:#eee}button{padding:9px 16px;cursor:pointer}@page{size:A4 landscape;margin:8mm}@media print{html,body{margin:0;padding:0;background:white;color:black}.no-print{display:none!important}.rd-card{padding:0}.table-responsive{overflow:visible!important}table{width:100%;table-layout:fixed;font-size:8pt}thead{display:table-header-group}tr{break-inside:avoid}th,td{white-space:normal!important;padding:3px!important;overflow-wrap:anywhere}h3,h4{margin:5px 0}.row{gap:8px;margin:8px 0}}</style></head><body><?php include __DIR__.'/operation_rto_exact_format.php'; ?></body></html><?php exit;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RTO Manifest / DRS</title><?php include 'adminscripts.php';?>
<style>.rd-card{background:#fff;border:1px solid #ddd;border-radius:6px;padding:18px;margin-bottom:18px}.rd-table th,.rd-table td{font-size:12px;vertical-align:middle;white-space:nowrap}.rd-table input{min-width:90px}.rd-table .wide{min-width:150px}.rd-stat{border:1px solid #ddd;border-radius:6px;padding:13px;background:#fff}.rd-stat strong{font-size:22px;display:block}@media print{html,body{background:#fff!important;height:auto!important;overflow:visible!important}.container-fluid,.content-wrapper{width:100%!important;max-width:none!important;padding:0!important;overflow:visible!important}.no-print,.sticky-footer,.navbar,.sidebar{display:none!important}.content-wrapper{margin:0!important}.rd-card{border:0}.rd-table{font-size:10px}}</style>
</head><body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php if(!$rdPopup)include 'leftpanel.php';?><div class="content-wrapper" <?= $rdPopup ? 'style="margin-left:0!important;padding:18px!important"' : '' ?>><div class="container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3 no-print"><h3><i class="fa fa-reply-all"></i> RTO Manifest / DRS</h3><a href="operation_manage_rto.php" class="btn btn-secondary">Manage RTO</a></div>
<?php if(!empty($_SESSION['rto_document_flash'])):?><div class="alert alert-success no-print"><?=rd_h($_SESSION['rto_document_flash'])?></div><?php unset($_SESSION['rto_document_flash']);endif;?>
<?php foreach($errors as $e):?><div class="alert alert-danger no-print"><?=rd_h($e)?></div><?php endforeach;?>
<?php if($rdList):?>
<div class="rd-card"><h4><?=rd_h(strtoupper((string)$_GET['list']))?> Document List</h4><div class="table-responsive"><table class="table table-bordered table-striped rd-table"><thead><tr><th>Document No.</th><th>Date</th><th><?= $listType==='DRS'?'Delivered By':'Vendor / Courier' ?></th><th>Destination</th><th>AWBs</th><th>Action</th></tr></thead><tbody>
<?php foreach($documentList as $d): $url='operation_rto_document_window.php?print='.(int)$d['id'];?><tr><td><a href="<?=rd_h($url)?>" target="_blank" rel="noopener"><b><?=rd_h($d['document_no'])?></b></a></td><td><?=rd_h($d['document_date'])?></td><td><?=rd_h(rd_party($d))?></td><td><?=rd_h($d['display_destination'])?></td><td><?=(int)$d['item_count']?></td><td><a class="btn btn-sm btn-primary" href="<?=rd_h($url)?>" target="_blank" rel="noopener">Print View</a></td></tr><?php endforeach;?>
<?php if(!$documentList):?><tr><td colspan="6">No documents found.</td></tr><?php endif;?></tbody></table></div></div>
<?php endif;?>
<?php if($doc):?>
<div class="no-print rd-card"><a class="btn btn-secondary" href="operation_rto_document_window.php?list=<?=rd_h($doc['document_type'])?>" target="_blank" rel="noopener">Document List</a> <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa fa-print"></i> Print Document</button></div>
<?php if(is_file(__DIR__.'/operation_rto_exact_format.php')): include __DIR__.'/operation_rto_exact_format.php'; else:?><div class="alert alert-danger">Print template operation_rto_exact_format.php is missing.</div><?php endif;?>
<?php endif;?>
<?php if($preview): include __DIR__.'/operation_rto_exact_form.php'; endif;?>
<?php if(!$rdPopup):?><div class="no-print"><div class="row mb-3"><div class="col-md-4"><div class="rd-stat">Open RTO<strong><?=number_format((int)($counts['open_count']??0))?></strong></div></div><div class="col-md-4"><div class="rd-stat">RTO Manifest<strong><a href="operation_rto_document_window.php?list=MANIFEST" target="_blank" rel="noopener"><?=number_format((int)($counts['manifest_count']??0))?></a></strong></div></div><div class="col-md-4"><div class="rd-stat">RTO DRS<strong><a href="operation_rto_document_window.php?list=DRS" target="_blank" rel="noopener"><?=number_format((int)($counts['drs_count']??0))?></a></strong></div></div></div>
<div class="rd-card"><form method="get" class="row align-items-end"><div class="col-md-4 form-group"><label>Record Type</label><select name="filter" class="form-control"><option value="open" <?=$filter==='open'?'selected':''?>>Open RTO Data</option><option value="manifest" <?=$filter==='manifest'?'selected':''?>>RTO Manifest Data</option><option value="drs" <?=$filter==='drs'?'selected':''?>>RTO DRS Data</option></select></div><div class="col-md-5 form-group"><label>Search AWB / RTO No.</label><input class="form-control" name="awb" value="<?=rd_h($search)?>" placeholder="Search AWB or RTO number"></div><div class="col-md-3 form-group"><button class="btn btn-primary btn-block">Filter Records</button></div></form></div>
<form method="post" id="rd-list-form" class="rd-card"><input type="hidden" name="csrf_token" value="<?=rd_h($_SESSION['rto_document_csrf'])?>"><input type="hidden" name="action" value="preview"><input type="hidden" name="document_type" id="rd-type" value="MANIFEST">
<div class="d-flex justify-content-between flex-wrap align-items-center mb-3"><h5><?=rd_h(ucfirst($filter))?> RTO Records</h5><?php if($filter==='open'):?><div><button type="button" onclick="rdSubmit('MANIFEST')" class="btn btn-primary"><i class="fa fa-file-text-o"></i> Add to Manifest</button> <button type="button" onclick="rdSubmit('DRS')" class="btn btn-info"><i class="fa fa-truck"></i> Add to DRS</button></div><?php endif;?></div>
<div class="table-responsive"><table class="table table-striped table-bordered rd-table"><thead class="thead-light"><tr><?php if($filter==='open'):?><th><input type="checkbox" id="rd-all" aria-label="Select all"></th><?php endif;?><th>RTO No.</th><th>AWB No.</th><th>RTO Date</th><th>Previous Manifest</th><th>Forwarding No.</th><th>Destination</th><th>Qty</th><th>Weight</th><th>RTO Reason</th><th>Status / Document</th></tr></thead><tbody><?php foreach($records as $r):?><tr><?php if($filter==='open'):?><td><input type="checkbox" class="rd-check" name="rto_ids[]" value="<?=(int)$r['id']?>"></td><?php endif;?><td><?=rd_h($r['rto_no'])?></td><td><b><?=rd_h($r['awb_no'])?></b></td><td><?=rd_h($r['created_at'])?></td><td><?=rd_h($r['manifest_no'])?></td><td><?=rd_h($r['forwarding_no'])?></td><td><?=rd_h($r['destination'])?></td><td><?=rd_h($r['quantity'])?></td><td><?=rd_h($r['actual_weight'])?></td><td><?=rd_h($r['rto_reason'])?></td><td><?php if($r['document_id']):?><a href="operation_rto_document_window.php?list=<?=rd_h($r['document_type'])?>" target="_blank" rel="noopener"><?=rd_h($r['document_no'])?></a><?php else:?><span class="badge badge-warning">Open RTO</span><?php endif;?></td></tr><?php endforeach;?><?php if(!$records):?><tr><td colspan="11" class="text-center">No matching records found.</td></tr><?php endif;?></tbody></table></div><small class="text-muted">Showing up to 500 most recent records. Search to narrow the results. Each RTO can be assigned to one generated document.</small></form></div><?php endif;?>
</div></div><?php if(!$rdPopup)include 'adminfooter.php';?><script>var all=document.getElementById('rd-all');if(all)all.addEventListener('change',function(){document.querySelectorAll('.rd-check').forEach(function(x){x.checked=all.checked;});});function rdSubmit(type){var n=document.querySelectorAll('.rd-check:checked').length;if(!n){alert('Select at least one RTO AWB.');return;}if(n>100){alert('Select at most 100 AWBs.');return;}document.getElementById('rd-type').value=type;var form=document.getElementById('rd-list-form');form.action='operation_rto_document_window.php';form.target='_blank';form.submit();}</script><?php if($doc):?><script>
document.addEventListener('click',function(e){var el=e.target.closest('button,a,input[type="button"],input[type="submit"]');if(!el)return;var label=(el.textContent||el.value||'').trim();var handler=el.getAttribute('onclick')||'';if(/^print(?:\s+(?:document|manifest|drs|rto|now|page))*$/i.test(label)||/\bprint\s*\(/i.test(handler)){e.preventDefault();e.stopImmediatePropagation();window.print();}},true);
</script><?php endif;?></body></html>

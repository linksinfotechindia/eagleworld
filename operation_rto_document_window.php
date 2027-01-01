<?php
 define('RTO_DOCUMENT_WINDOW', true);
 if ($_SERVER['REQUEST_METHOD'] !== 'GET' || (!isset($_GET['list']) && !isset($_GET['view']) && !isset($_GET['print']))) {
     require __DIR__.'/operation_rto_manifest_drs.php';
     exit;
 }
include 'db/mysql.php';
include 'adminprotect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');
if(in_array((string)($_SESSION['itype']??''),['3','5'],true)){header('Location: index.php');exit;}
$employee_id=trim((string)($_SESSION['employee_id']??$_SESSION['username']??'0'));
if(empty($_SESSION['rto_document_csrf']))$_SESSION['rto_document_csrf']=bin2hex(random_bytes(32));
$pageheading='RTO Manifest / DRS';
$rdPopup=defined('RTO_DOCUMENT_WINDOW') && RTO_DOCUMENT_WINDOW;
function rdw_h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function rdw_query($db,$sql,$types='',$values=[]){$st=$db->prepare($sql);if($types)$st->bind_param($types,...$values);$st->execute();return $st;}
function rdw_rows($db,$sql,$types='',$values=[]){$st=rdw_query($db,$sql,$types,$values);$r=$st->get_result();$a=$r?$r->fetch_all(MYSQLI_ASSOC):[];$st->close();return $a;}
function rdw_one($db,$sql,$types='',$values=[]){return rdw_rows($db,$sql,$types,$values)[0]??null;}
function rdw_json($v){$a=json_decode((string)$v,true);return is_array($a)?$a:[];}
function rdw_first(...$values){foreach($values as $v)if(trim((string)$v)!=='')return trim((string)$v);return '';}
function rdw_asset($db,$value){
 $value=trim((string)$value);if(!ctype_digit($value))return $value;
 static $maps=null;if($maps===null){$maps=[];try{
 $cols=rdw_rows($db,"SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE '%asset%' ORDER BY TABLE_NAME,ORDINAL_POSITION");
 $tables=[];foreach($cols as $c)$tables[$c['TABLE_NAME']][]=$c['COLUMN_NAME'];
 foreach($tables as $t=>$names){if(!preg_match('/^(?:tbl_)?(?:master_)?assets?(?:_?type)?(?:_?master)?$/i',$t))continue;
 $ids=array_intersect(['id','asset_type_id','assets_type_id','asset_id'],$names);$labels=array_intersect(['asset_name','assets_name','asset_type_name','assets_type_name','asset_type','assets_type','name','type_name'],$names);
 if(!$ids||!$labels)continue;$id=reset($ids);$label=reset($labels);if($id===$label)continue;
 foreach(rdw_rows($db,"SELECT `$id` id, `$label` name FROM `$t`") as $r)if(trim($r['name'])!==''&&!ctype_digit(trim($r['name'])))$maps[$r['id']][$r['name']]=true;
 }}catch(Throwable $e){error_log($e->getMessage());}}
 $matches=array_keys($maps[$value]??[]);return count($matches)===1?$matches[0]:'Unknown asset (ID '.$value.')';
}
// Recover missing DRS snapshot fields from the original LP movement.
function rdw_lp_details($db,$item,$extra){
 static $schema=null,$cache=[];
 $awb=trim((string)($item['awb_no']??''));
 if($awb==='')return $extra;
 // Respect explicit non-LP source markers where available.
 $source=rdw_first($item['source_table']??'', $extra['source_table']??'', $item['source_type']??'', $extra['source_type']??'');
 if($source!=='' && preg_match('/tbl_movement_details|^MOVEMENT$|^EWE$/i',$source))return $extra;
 try{
 if($schema===null){
  $schema=[];
  foreach(rdw_rows($db,"SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('lp_cartridge_movements','lp_cartridge_movement','tbl_movement_details')") as $r)$schema[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];
 }
 $mid=rdw_first($item['movement_id']??'', $extra['movement_id']??'', $item['matched_movement_id']??'');
 $cacheKey=$source.'|'.$awb.'|'.$mid;
 if(!array_key_exists($cacheKey,$cache)){
  $cache[$cacheKey]=[];
  // Do not borrow LP data for an ambiguous AWB shared by both sources.
  if(!preg_match('/lp/i',$source) && in_array('awb_no',$schema['tbl_movement_details']??[],true) && rdw_one($db,'SELECT id FROM tbl_movement_details WHERE awb_no=? LIMIT 1','s',[$awb]))return $extra;
  foreach(['lp_cartridge_movement','lp_cartridge_movements'] as $table){
   if(!in_array('awb_no',$schema[$table]??[],true))continue;
   $rows=[];
   if(ctype_digit($mid) && (int)$mid>0 && in_array('id',$schema[$table],true)){
    $rows=rdw_rows($db,"SELECT * FROM `$table` WHERE id=? AND TRIM(awb_no)=TRIM(?) LIMIT 2",'is',[(int)$mid,$awb]);
   }
   if(!$rows)$rows=rdw_rows($db,"SELECT * FROM `$table` WHERE TRIM(awb_no)=TRIM(?) LIMIT 2",'s',[$awb]);
   if(count($rows)===1){$cache[$cacheKey]=$rows[0];break;}
   if(count($rows)>1){error_log('Ambiguous LP AWB in RTO DRS: '.$awb);break;}
  }
 }
 $row=$cache[$cacheKey];if(!$row)return $extra;
 $row=array_change_key_case($row,CASE_LOWER);
 $extra['from_branch_code']='LP Cartridge Pvt. Ltd.';
 $extra['from_branch_name']='Mumbai';
 $extra['initiated_by']='';
 $map=[
  'initiated_by'=>['initiated_by','initiate_by','initated_by','initiation_by','created_by','entry_by','entered_by','added_by'],
  'call_id'=>['call_id','call_no','call_number'],
  'from_branch_code'=>['from_branch_code','pickup_from_branch_code','origin_branch_code','source_branch_code'],
  'from_branch_name'=>['from_branch_name','from_branch','pickup_from_branch_name','origin_branch_name','source_branch_name'],
  'to_branch_code'=>['to_branch_code','delivery_branch_code','destination_branch_code','branch_code'],
  'to_branch_name'=>['to_branch_name','to_branch','delivery_branch_name','destination_branch_name','branch_name','company_name'],
  'asset_type'=>['model_no','asset_name','product_name','asset_type','assets_type','asset_type_id'],
  'serial_number'=>['serial_number','serial_no','asset_sr_no','asset_serial_no','sr_no','serialno'],
  'make'=>['make','asset_make','brand','manufacturer','product_make']
 ];
 foreach($map as $key=>$aliases){
  if($key!=='initiated_by' && trim((string)($extra[$key]??''))!=='' && !($key==='asset_type' && trim((string)$extra[$key])==='0'))continue;
  foreach($aliases as $alias){if(trim((string)($row[$alias]??''))!==''){$extra[$key]=$row[$alias];if($key==='asset_type' && $alias==='model_no')$extra['_lp_model']=true;break;}}
 }
 }catch(Throwable $e){error_log('RTO LP details: '.$e->getMessage());}
 return $extra;
}
function rdw_destination($item){$x=rdw_json($item['format_details']??'');return rdw_first($item['destination']??'', $x['to_branch_name']??'', $x['to_branch_code']??'');}
function rdw_party($d){$h=rdw_json($d['format_details']??'');if($d['document_type']==='DRS')return rdw_first($h['delivered_by']??'', $d['vendor_name'], $d['courier_name'], 'Not recorded');return rdw_first(implode(' / ',array_unique(array_filter([$d['vendor_name'],$d['courier_name']]))),$h['through_vendor_id']??'','Not recorded');}
$doc=null;$docItems=[];$documentList=[];$errors=[];$rdList=isset($_GET['list']);
try {
 $view=(int)($_GET['print']??$_GET['view']??0);
 if($view>0){$doc=rdw_one($conn,'SELECT * FROM operation_rto_documents WHERE id=?','i',[$view]);if(!$doc)throw new Exception('Document not found.');$docItems=rdw_rows($conn,'SELECT * FROM operation_rto_document_items WHERE document_id=? ORDER BY id','i',[$view]);}
 if($rdList){
  $listType=strtoupper((string)($_GET['list']??''));
  if(!in_array($listType,['MANIFEST','DRS'],true))throw new Exception('Invalid document type.');
  $documentList=rdw_rows($conn,'SELECT d.*, (SELECT COUNT(*) FROM operation_rto_document_items i WHERE i.document_id=d.id) AS item_count FROM operation_rto_documents d WHERE d.document_type=? ORDER BY d.id DESC','s',[$listType]); 
  $destinations=[];foreach(rdw_rows($conn,'SELECT i.document_id,i.destination,i.format_details FROM operation_rto_document_items i JOIN operation_rto_documents d ON d.id=i.document_id WHERE d.document_type=?','s',[$listType]) as $item){$dest=rdw_destination($item);if($dest!=='')$destinations[$item['document_id']][$dest]=true;}
  foreach($documentList as &$d){$d['display_destination']=rdw_first(implode(', ',array_keys($destinations[$d['id']]??[])),$d['destination'],'Not recorded');}unset($d);

 }
 if(!$rdList && !$doc) throw new Exception('Document not found.');
} catch(Throwable $e){error_log($e->getMessage());$errors[]='Unable to load document. Check the document number and server log.';}
if($rdPopup && $doc){
 ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title><?=rdw_h($doc['document_no'])?></title><style>body{font:14px Arial,sans-serif;color:#111;margin:20px}.rd-card{padding:12px}.d-flex{display:flex;justify-content:space-between;align-items:center}.text-center{text-align:center}.row{display:flex;gap:16px;margin:12px 0}.row>div{flex:1}.text-right{text-align:right}.table-responsive{overflow-x:auto}table{border-collapse:collapse;width:100%}th,td{border:1px solid #888;padding:6px;text-align:left;overflow-wrap:anywhere}th{background:#eee}button{padding:9px 16px;cursor:pointer}@page{size:A4 landscape;margin:8mm}@media print{html,body{margin:0;padding:0;background:white;color:black}.no-print{display:none!important}.rd-card{padding:0}.table-responsive{overflow:visible!important}table{width:100%;table-layout:fixed;font-size:8pt}thead{display:table-header-group}tr{break-inside:avoid}th,td{white-space:normal!important;padding:3px!important;overflow-wrap:anywhere}h3,h4{margin:5px 0}.row{gap:8px;margin:8px 0}}</style></head><body><?php ?><?php
$header=json_decode((string)($doc['format_details']??''),true)?:[];
$manifest=$doc['document_type']==='MANIFEST';
?>
<div class="rd-card" id="printArea"><div class="d-flex justify-content-between align-items-center"><h3>EAGLE WORLD EXPRESS</h3><button type="button" onclick="window.print()" class="btn btn-primary no-print"><i class="fa fa-print"></i> Print</button></div>
<h4 class="text-center"><?= $manifest?'RTO MANIFEST':'RTO DELIVERY RUN SHEET (DRS)' ?></h4>
<div class="row mb-3"><div class="col-md-4"><strong><?= $manifest?'Manifest No.':'DRS No.' ?>:</strong> <?=rdw_h($doc['document_no'])?></div><div class="col-md-4"><strong>Date:</strong> <?=rdw_h(date('d-m-Y',strtotime($doc['document_date'])))?></div><div class="col-md-4"><strong>Generated By:</strong> <?=rdw_h($doc['created_by'])?></div></div>
<?php if($manifest):?><div class="row mb-3"><div class="col-md-6"><strong>Vendor / Courier Name:</strong> <?=rdw_h($doc['vendor_name'])?></div><div class="col-md-6"><strong>Through - Select Vendor:</strong> <?=rdw_h($header['through_vendor_id']??'')?></div></div><?php else:?><p><strong>Delivered By:</strong> <?=rdw_h($header['delivered_by']??'')?></p><?php endif;?>
<div class="table-responsive"><table class="table table-bordered rd-table"><thead><tr><th>Sr No.</th><?php if($manifest):?><th>Manifest Date</th><th>Forwarding No.</th><th>Through</th><th>Destination</th><th>Qty</th><th>Actual Weight</th><th>Length</th><th>Width</th><th>Height</th><th>Volumetric Weight</th><th>Mode</th><th>Box AWB No.</th><th>AWB No.</th><th>Remark</th><?php else:?><th>AWB Number</th><th>Initiated By</th><th>Call ID</th><th>From Branch Code</th><th>From Branch</th><th>To Branch Code</th><th>To Branch Name</th><th>Asset Type</th><th>Serial Number</th><th>Qty</th><th>Remark</th><th>Make</th><?php endif;?></tr></thead><tbody>
<?php foreach($docItems as $idx=>$item):$extra=rdw_json($item['format_details']??'');if(!$manifest)$extra=rdw_lp_details($conn,$item,$extra);?><tr><td><?=$idx+1?></td>
<?php if($manifest):?>
<td><?=rdw_h($doc['document_date'])?></td><td><?=rdw_h($item['forwarding_no'])?></td><td><?=rdw_h($header['through_vendor_id']??'')?></td><td><?=rdw_h(rdw_destination($item))?></td><td><?=rdw_h($item['quantity'])?></td><td><?=rdw_h($item['actual_weight'])?></td>
<?php foreach(['length_cm','width_cm','height_cm','volumetric_weight','mode','box_awb_no'] as $k):?><td><?=rdw_h($k==='asset_type'?(!empty($extra['_lp_model'])?($extra[$k]??''):rdw_asset($conn,$extra[$k]??'')):($extra[$k]??''))?></td><?php endforeach;?><td><?=rdw_h($item['awb_no'])?></td><td><?=rdw_h($item['remark'])?></td>
<?php else: ?><td><?=rdw_h($item['awb_no'])?></td><?php foreach(['initiated_by','call_id','from_branch_code','from_branch_name','to_branch_code','to_branch_name','asset_type','serial_number'] as $k):?><td><?=rdw_h($k==='asset_type'?(!empty($extra['_lp_model'])?($extra[$k]??''):rdw_asset($conn,$extra[$k]??'')):($extra[$k]??''))?></td><?php endforeach;?><td><?=rdw_h($item['quantity'])?></td><td><?=rdw_h($item['remark'])?></td><td><?=rdw_h($extra['make']??'')?></td><?php endif;?></tr><?php endforeach;?></tbody></table></div>
<div class="row mt-5"><div class="col-6">Prepared By: _____________________</div><div class="col-6 text-right">Received By: _____________________</div></div></div>
</body></html><?php exit;
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RTO / DRS Documents</title><style>body{font:15px Arial,sans-serif;background:#f5f7fa;color:#182230;margin:24px}.rd-card{background:white;border:1px solid #dce1e7;border-radius:8px;padding:20px}.table-responsive{overflow:auto}table{border-collapse:collapse;width:100%}th,td{border:1px solid #dce1e7;padding:12px;text-align:left}th{background:#eef2f7}a{color:#075ec7} .btn{display:inline-block;background:#075ec7;color:white;padding:8px 12px;border-radius:4px;text-decoration:none}</style></head><body>
<?php foreach($errors as $e):?><p><?=rdw_h($e)?></p><?php endforeach;?>
<?php if($rdList):?>
<div class="rd-card"><h4><?=rdw_h($listType??'')?> Document List</h4><div class="table-responsive"><table class="table table-bordered table-striped rd-table"><thead><tr><th>Document No.</th><th>Date</th><th><?= $listType==='DRS'?'Delivered By':'Vendor / Courier' ?></th><th>Destination</th><th>AWBs</th><th>Action</th></tr></thead><tbody>
<?php foreach($documentList as $d): $url='operation_rto_document_window.php?print='.(int)$d['id'];?><tr><td><a href="<?=rdw_h($url)?>" target="_blank" rel="noopener"><b><?=rdw_h($d['document_no'])?></b></a></td><td><?=rdw_h($d['document_date'])?></td><td><?=rdw_h(rdw_party($d))?></td><td><?=rdw_h($d['display_destination'])?></td><td><?=(int)$d['item_count']?></td><td><a class="btn btn-sm btn-primary" href="<?=rdw_h($url)?>" target="_blank" rel="noopener">Print View</a></td></tr><?php endforeach;?>
<?php if(!$documentList):?><tr><td colspan="6">No documents found.</td></tr><?php endif;?></tbody></table></div></div>
<?php endif;?>
</body></html>
<?php
// Shared status definitions and source filters for both dashboard pages.
date_default_timezone_set('Asia/Kolkata');
function ods_defs(){return [
'pending_movement'=>['Pending Movements','fa-clock-o','danger',['']],
'movement_received'=>['Movement Received','fa-inbox','info',['movement received']],
'pickup_open'=>['Pickup Request Open','fa-list-alt','info',['pickup request created','pickup request open']],
'pickup_assigned'=>['Pickup Assigned','fa-user','warning',['pickup assign','pickup assigned']],
'pickup_hold'=>['Pickup Hold','fa-pause','warning',['pickup hold']],
'pickup_cancelled'=>['Pickup Cancelled','fa-ban','secondary',['pickup cancelled','pickup canceled']],
'picked_up'=>['Picked Up / Verified','fa-check-square-o','success',['picked up','pickup completed','pickup verified']],
'mismatch'=>['Pickup Mismatch','fa-exclamation-triangle','danger',['pickup mismatch']],
'ready_inscan'=>['Ready for In-Scan','fa-barcode','primary',['ready for inscan','ready for in-scan']],
'inscan_completed'=>['In-Scan Completed / Pending Manifest','fa-cube','success',['in-scan completed','inscan completed','in scan completed']],
'manifest_created'=>['Manifest Saved / Pending Verification','fa-truck','dark',['manifest created','menifest created']],
'manifest_generated'=>['Manifest Generated','fa-file-text-o','primary',['manifest generated','menifest generated']],
'manifest_verified'=>['Manifest Verified','fa-check-circle','success',['manifest verified','menifest verified']],
'rto'=>['RTO','fa-reply','danger',['rto']],
'rto_manifest'=>['RTO- Menifest Generated','fa-file-text','dark',['rto- menifest generated','rto- manifest generated']],
'rto_drs'=>['RTO-DRS Generated','fa-truck','primary',['rto-drs generated']],
];}
function ods_sources($c,$uc){$out=[];foreach(['tbl_movement_details','lp_cartridge_movements'] as $table){
if(!od_table($c,$table))throw new Exception('Missing base table: '.$table);
$cols=[];foreach(od_all($c,'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=?','s',[$table]) as $row)$cols[strtolower($row['COLUMN_NAME'])]=$row['COLUMN_NAME'];
foreach(['id','awb_no','operation_status','ops_status_by','ops_status_datetime'] as $k)if(!isset($cols[$k]))throw new Exception('Missing '.$table.'.'.$k);
$lp=$table==='lp_cartridge_movements';$client=$cols['customer_id']??$cols['client_id']??null;$where='1=1';
if($uc!==''){$ids=array_values(array_filter(array_map('intval',explode(',',$uc)),function($v){return $v>0;}));$where=($client&&$ids)?'m.'.od_qi($client).' IN ('.implode(',',$ids).')':'1=0';}
$out[]=['table'=>$table,'cols'=>$cols,'lp'=>$lp,'where'=>$where];}return $out;}
function ods_field($s,$names,$fallback='NULL'){foreach($names as $n)if(isset($s['cols'][$n]))return 'm.'.od_qi($s['cols'][$n]);return $fallback;}
function ods_status(){return "LOWER(TRIM(COALESCE(m.operation_status,'')))";}
function ods_where($s,$view,$day=''){$defs=ods_defs();$w=[$s['where']];$st=ods_status();
if($view==='other'){$all=[];foreach($defs as $v)$all=array_merge($all,$v[3]);$w[]=$st.' NOT IN ('.implode(',',array_map(function($v){return "'".$v."'";},$all)).')';}
else{$w[]=$st.' IN ('.implode(',',array_map(function($v){return "'".$v."'";},$defs[$view][3])).')';}
$init=ods_field($s,$s['lp']?['entry_date']:['initate_date','initiate_date','initiated_date']);
if($view==='pending_movement'){$w[]="$init >= '2026-11-02'";if(!$s['lp']){$type=ods_field($s,['movement_type','movement_typs','movement_types']);$w[]="LOWER(TRIM($type))='forward'";}}
if($day!==''){$date=$view==='pending_movement'?$init:'m.ops_status_datetime';$next=(new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d');$w[]="$date >= '$day' AND $date < '$next'";}
return implode(' AND ',$w);}
function ods_day($v){if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))return ''; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v?$v:'';}
function ods_select($s){$lp=$s['lp'];$fields=[
'id'=>['id'],'initate_date'=>$lp?['entry_date']:['initate_date','initiate_date','initiated_date'],'awb_no'=>['awb_no'],'customer_call_id'=>['customer_call_id'],'customer_name'=>$lp?[]:['customer_name'],'pickup_from_branch_code'=>$lp?[]:['pickup_from_branch_code'],'pickup_from_branch_name'=>$lp?[]:['pickup_from_branch_name'],'to_branch_code'=>$lp?['branch_code']:['to_branch_code'],'to_branch_name'=>$lp?['company_name']:['to_branch_name'],'city'=>$lp?['city']:['to_branch_city'],'state'=>$lp?['state']:['to_branch_state'],'pincode'=>$lp?['pin_code']:['to_branch_pincode'],'asset_name'=>$lp?['model_no']:['assets_type'],'asset_sr_no'=>$lp?['serial_no','serial_number','asset_sr_no']:['asset_sr_no'],'asset_qty'=>$lp?['qty']:['asset_qty'],'operation_status'=>['operation_status'],'ops_status_by'=>['ops_status_by'],'ops_status_datetime'=>['ops_status_datetime']];
$a=[];foreach($fields as $key=>$names){$v=ods_field($s,$names,$key==='customer_name'&&$lp?"'LP Cartridge Pvt. Ltd.'":'NULL');if($key==='asset_name'&&!$lp)$v="COALESCE((SELECT a.asset_name FROM asset_type_master a WHERE a.id=m.assets_type LIMIT 1),m.assets_type)";
if(!in_array($key,['id','initate_date','ops_status_datetime','asset_qty'],true))$v="CONVERT($v USING utf8mb4) COLLATE utf8mb4_unicode_ci";$a[]="$v AS `$key`";}
$a[]="CONVERT('".($lp?'lp':'movement')."' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type";return implode(',',$a);}

<?php require 'operation_outbound_common.php';
$headers=['Sr. No.', 'Initiate Date', 'Customer', 'AWB No.', 'Movement Type', 'Origin', 'Destination', 'City', 'Pincode', 'State', 'Asset Type', 'Qty', 'Total No. of Boxes / Bags', 'Box / Bag No.', 'Actual Weight', 'Length', 'Width', 'Height', 'Volumetric Weight', 'Forwarding Date', 'Forwarding No.', 'CO-Loader', 'CO - Courier', 'Forwarding Type', 'Forwarding Mode', 'Manifest No.', 'Payment mode', 'Forwarding Charge', 'Fuel Charges', 'Sub Total', 'GST', 'Final Total', 'Remark'];

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['ob_charge_csrf'])) $_SESSION['ob_charge_csrf']=bin2hex(random_bytes(32));
function obx_get($r,$keys,$default=''){foreach($keys as $k) if(isset($r[$k]) && $r[$k]!=='') return $r[$k];return $default;}
// Batch-load related records instead of querying each displayed row.
function obx_prime($conn,$rows){
 $GLOBALS['obx_batch']=['items'=>[],'manifests'=>[],'charges'=>[],'bags'=>[],'through'=>[]];
 if(!$rows)return;
 $ids=array_unique(array_map('intval',array_column($rows,'id')));
 $mids=array_unique(array_map('intval',array_column($rows,'manifest_id')));
 $idList=implode(',',$ids);$midList=implode(',',$mids);
 $b=&$GLOBALS['obx_batch'];
 foreach(obr_all($conn,"SELECT * FROM operation_manifest WHERE id IN ($midList)",'',[]) as $m)$b['manifests'][$m['id']]=$m;
 $items=obr_all($conn,"SELECT * FROM operation_manifest_items WHERE manifest_id IN ($midList) ORDER BY id",'',[]);
 foreach($items as $i)$b['items'][$i['id']]=$i;
 // Through Vendor is a manifest-level value, exactly as in manifest view.
 // Only manifests whose header value is empty need the historical item fallback.
 $fallbackIds=[];
 foreach($b['manifests'] as $mid=>$m){
  if(!empty($m['co_courier']))$b['through'][$mid]=$m['co_courier'];
  else $fallbackIds[(int)$mid]=true;
 }
 if($fallbackIds){
  $live=[];$rto=[];
  foreach($items as $i)if(isset($fallbackIds[(int)$i['manifest_id']]))$live[$i['manifest_id']][]=$i;
  $fallbackList=implode(',',array_keys($fallbackIds));
  foreach(obr_all($conn,"SELECT manifest_id,manifest_item_id AS id,awb_no,co_courier,movement_id,inscan_item_id,forwarding_no FROM operation_rto WHERE manifest_id IN ($fallbackList) AND TRIM(COALESCE(awb_no,'')) <> '' ORDER BY manifest_id,manifest_item_id ASC,inscan_item_id ASC",'',[]) as $row)$rto[$row['manifest_id']][]=$row;
  foreach($fallbackIds as $mid=>$unused)$b['through'][$mid]=obx_through_fallback($live[$mid]??[],$rto[$mid]??[]);
 }
 foreach(obr_all($conn,"SELECT manifest_item_id,forwarding_charge,fuel_charge,remark FROM operation_outbound_charges WHERE manifest_item_id IN ($idList)",'',[]) as $c)$b['charges'][$c['manifest_item_id']]=$c;
 $awbs=array_values(array_unique(array_column($items,'awb_no')));$first=[];$exact=[];
 foreach(array_chunk($awbs,500) as $chunk){
  $marks=implode(',',array_fill(0,count($chunk),'?'));
  foreach(obr_all($conn,"SELECT id,awb_no,movement_id,inscan_id,box_awb_no FROM operation_inscan_items WHERE awb_no IN ($marks) ORDER BY id",str_repeat('s',count($chunk)),$chunk) as $scan){
   $key=strtolower((string)$scan['awb_no']);$first[$key]=$first[$key]??$scan;$exact[$key][(int)$scan['movement_id']]=$exact[$key][(int)$scan['movement_id']]??$scan;
  }
 }
 $groups=[];
 foreach($items as $i){$key=strtolower((string)$i['awb_no']);$scan=$exact[$key][(int)$i['movement_id']]??$first[$key]??[];$sid=(int)($scan['inscan_id']??0);$box=trim((string)($scan['box_awb_no']??''));$g=$sid?'scan:'.$sid:'item:'.$i['id'];$k=$sid&&$box!==''?'box:'.$box:'item:'.$i['id'];$groups[$i['manifest_id']][$g][$k][]=$i['id'];}
 foreach($groups as $mid=>$sets)foreach($sets as $bags){$n=count($bags);$seq=0;foreach($bags as $ids){++$seq;foreach($ids as $id)$b['bags'][$mid][$id]=[$n,$seq.'/'.$n];}}
}
// Mirror manifest view: retain live item order, merge RTO into matching
// original items, append distinct historical items, and ignore empty AWBs.
function obx_through_fallback($items,$rto){
 $existing=[];$seen=[];
 foreach($items as $index=>$item)$existing[(string)$item['id']]=$index;
 foreach($rto as $row){
  $id=(int)($row['id']??0);
  if($id>0 && isset($existing[(string)$id])){
   $index=$existing[(string)$id];
   foreach(['awb_no','co_courier'] as $field){
    if(!isset($items[$index][$field]) || trim((string)$items[$index][$field])==='')$items[$index][$field]=$row[$field]??null;
   }
   continue;
  }
  $key=$id>0?'item:'.$id:'scan:'.($row['inscan_item_id']??'').'|'.$row['awb_no'].'|'.$row['movement_id'].'|'.$row['forwarding_no'];
  if(isset($seen[$key]))continue;
  $seen[$key]=true;$items[]=$row;
 }
 foreach($items as $item)if(trim((string)($item['awb_no']??''))!=='')return $item['co_courier']??'';
 return '';
}
function obx_through($mid){return $GLOBALS['obx_batch']['through'][$mid]??'';}
function obx_manifest($conn,$id){return $GLOBALS['obx_batch']['manifests'][$id]??[];}
function obx_item($conn,$r){$i=$GLOBALS['obx_batch']['items'][$r['id']]??[];return (int)($i['manifest_id']??0)===(int)$r['manifest_id']?$i:[];}
function obx_bags($conn,$mid){return $GLOBALS['obx_batch']['bags'][$mid]??[];}
function obx_lookup($conn,$table,$key,$value){
 static $cols=[],$cache=[];
 if($value===null || $value==='')return [];
 if(!isset($cols[$table])){ $cols[$table]=[]; try{$rs=$conn->query("SHOW COLUMNS FROM `$table`");while($c=$rs->fetch_assoc())$cols[$table][$c['Field']]=true;}catch(Throwable $e){} }
 if(!isset($cols[$table][$key]))return [];
 $ck=$table.'|'.$key.'|'.$value;
 if(!array_key_exists($ck,$cache))$cache[$ck]=obr_one($conn,"SELECT * FROM `$table` WHERE `$key`=? LIMIT 1",'s',[(string)$value])?:[];
 return $cache[$ck];
}
function obx_master($conn,$tables,$value,$names,$keys=['id']){
 if(!ctype_digit(trim((string)$value)))return $value;
 foreach($tables as $table)foreach($keys as $key){$row=obx_lookup($conn,$table,$key,$value);$name=obx_get($row,$names);if($name!=='')return $name;}return $value;
}
function obx_date($value){if(!$value||substr((string)$value,0,10)==='0000-00-00')return ''; $t=strtotime($value);return $t===false?'':date('d-m-Y',$t);}
function obx_details($conn,$r,$i,$v){
 $awb=$r['awb_no']??'';
 $d=obx_lookup($conn,'tbl_movement_details','awb_no',$awb);
  $isLp=!$d;
 if($isLp)$d=obx_lookup($conn,'lp_cartridge_movements','awb_no',$awb);
 $date=obx_get($d,['initate_date','initiate_date','initiated_date','initiation_date','booking_date','added_date','created_at','created_date','entry_date','date'], $v[1]??'');
 $branchId=obx_get($d,['to_branch_id','destination_branch_id','to_branch']);$branch=[];
 if(ctype_digit((string)$branchId))foreach(['branch_master','customer_branch_master','client_branch_master'] as $table){$branch=obx_lookup($conn,$table,'id',$branchId);if($branch)break;}
 $pin=obx_get($d,['to_branch_pincode','to_pincode','destination_pincode','pincode','pin_code','postal_code'],obx_get($branch,['pincode','pin_code','postal_code'],obx_get($r,['pincode','pin_code','to_pincode','to_branch_pincode'])));
 $city=obx_get($d,['to_branch_city','to_city','city_id','city'], $v[7]??'');
 $cityRow=ctype_digit((string)$city)?obx_lookup($conn,'city_master','id',$city):obx_lookup($conn,'city_master','cityname',$city);
 $state=obx_get($d,['to_branch_state','to_state','destination_state','state_name','state','state_id'],obx_get($branch,['state','state_id','state_name'],obx_get($cityRow,['state_name','state','state_id','stateid'],$v[8]??'')));
 $state=obx_master($conn,['state_master','states'],$state,['statename','state_name','name'],['id','state_id']);
 $asset=obx_get($d,$isLp?['model_no','asset_name','asset_type']:['assets_type','asset_type_name','asset_name','asset_type','asset_type_id','asset_id','assettype','assettype_id'],$v[9]??'');
 if(!$isLp)$asset=obx_master($conn,['asset_type_master','asset_master','assettype_master','asset_types'],$asset,['asset_type_name','asset_type','asset_name','assettype','assettypename','name'],['id','asset_type_id','asset_id']);
 if($asset===''){
  $scan=obx_lookup($conn,'operation_inscan_items','awb_no',$awb);
  $asset=obx_master($conn,['asset_type_master'],obx_get($scan,['asset_type_id']),['asset_name']);
  if($asset==='' || ctype_digit((string)$asset))$asset=obx_get($scan,['asset_name'],$asset);
 }
 $origin=obx_get($d,$isLp?['from_city','origin','from_branch_city','pickup_from_city']:['from_branch_city','from_city','origin'], $v[5]??'');
 if($origin==='')$origin=$v[5]??'';
 $origin=obx_master($conn,['city_master'],$origin,['cityname']);
 if($isLp && $origin==='')$origin='Mumbai'; // Same display fallback as manifest view.
 return [obx_date($date),$pin,$state,$asset,$origin];
}
function obx_loader($conn,$m,$i){$value=obx_get($m,['co_loader','co_loader_name','coloader','co_loader_id','vendor_name','vendor_id'],obx_get($i,['co_loader','co_loader_name']));return obx_master($conn,['vendor_master'],$value,['vendor_name','vendorname','name'],['id','vendor_id']);}
function obx_volume($i){
 $l=obx_get($i,['length_cm','length']);$w=obx_get($i,['width_cm','width']);$h=obx_get($i,['height_cm','height']);
 foreach([$l,$w,$h] as $d)if(!is_numeric($d)||(float)$d<=0)return obx_get($i,['volumetric_weight']);
 return number_format((float)$l*(float)$w*(float)$h/5000,2,'.','');
}
function obx_values($conn,$r,$n){$v=array_values(ob_values($conn,$r,$n,false));$i=obx_item($conn,$r);$m=obx_manifest($conn,(int)$r['manifest_id']);$bags=obx_bags($conn,(int)$r['manifest_id']);$b=$bags[$i['id']??0]??[1,'1/1'];
$details=obx_details($conn,$r,$i,$v);
$charge=$GLOBALS['obx_batch']['charges'][$i['id']??0]??[];$f=(float)($charge['forwarding_charge']??0);$fuel=(float)($charge['fuel_charge']??0);$sub=round($f+$fuel,2);$gst=round($sub*.18,2);
return [$n,$details[0],$v[2]??'',$v[3]??'',$v[4]??'',$details[4],$v[6]??'',$v[7]??'',$details[1],$details[2],$details[3],obx_get($i,['quantity']),$b[0],$b[1],obx_get($i,['actual_weight']),obx_get($i,['length_cm','length']),obx_get($i,['width_cm','width']),obx_get($i,['height_cm','height']),obx_volume($i),obx_get($i,['forwarding_date','manifest_date'],obx_get($m,['manifest_date','added_date'])) ,obx_get($i,['forwarding_no']),obx_loader($conn,$m,$i),obx_through((int)$r['manifest_id']),'Forward',obx_get($i,['mode','forwarding_mode'],obx_get($m,['shipping_mode'])),obx_get($m,['manifest_no'],$v[24]??''),'Credit',($charge?number_format($f,2,'.',''):''),($charge?number_format($fuel,2,'.',''):''),number_format($sub,2,'.',''),number_format($gst,2,'.',''),number_format($sub+$gst,2,'.',''),($charge['remark']??obx_get($i,['remark']))];}
if($_SERVER['REQUEST_METHOD']==='POST'){
header('Content-Type: application/json');try{if(!hash_equals($_SESSION['ob_charge_csrf'],(string)($_POST['csrf']??'')))throw new Exception('Invalid session token');$id=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT);$f=$_POST['forwarding']??'';$fuel=$_POST['fuel']??'';$remark=$_POST['remark']??'';if(!is_string($remark)||strlen($remark)>8000)throw new Exception('Invalid remark');foreach([$f,$fuel] as $x)if(!is_string($x)||!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$x))throw new Exception('Enter valid non-negative charges with up to two decimal places');if(!$id||!obr_one($conn,'SELECT id FROM operation_manifest_items WHERE id=?','i',[$id]))throw new Exception('Invalid manifest item');$st=$conn->prepare('INSERT INTO operation_outbound_charges (manifest_item_id,forwarding_charge,fuel_charge,remark) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE forwarding_charge=VALUES(forwarding_charge),fuel_charge=VALUES(fuel_charge),remark=VALUES(remark)');$st->bind_param('isss',$id,$f,$fuel,$remark);$st->execute();$st->close();echo json_encode(['ok'=>true]);}catch(Throwable $e){http_response_code(400);echo json_encode(['ok'=>false,'message'=>'Unable to save charges. Check values and database setup.']);}exit;}

$where=['1=1'];$types='';$params=[];
function obx_input($k){return is_scalar($_GET[$k]??null)?trim((string)$_GET[$k]):'';}
function obx_valid_date($v){$d=DateTime::createFromFormat('!Y-m-d',$v);return $d && $d->format('Y-m-d')===$v;}
$customer=obx_input('customer');
$from=obx_input('from');$to=obx_input('to');
if(($from!==''&&!obx_valid_date($from))||($to!==''&&!obx_valid_date($to))||($from!==''&&$to!==''&&$from>$to)){http_response_code(400);exit('Invalid date range.');}

foreach(['awb'=>'awb_no','manifest'=>'manifest_no','destination'=>'destination'] as $k=>$c)obr_addlike($where,$types,$params,"q.$c",obx_input($k));
if($from!==''){$where[]='q.forwarding_date >= ?';$types.='s';$params[]=$from;} if($to!==''){$where[]='q.forwarding_date < ?';$types.='s';$params[]=date('Y-m-d',strtotime($to.' +1 day'));}
$base=ob_source($conn,'operation_manifest_items');
if($customer!==''){$where[]='q.ob_customer LIKE ?';$types.='s';$params[]='%'.$customer.'%';}

$sql=' FROM ('.$base.') q WHERE '.implode(' AND ',$where);$requestedPage=max(1,(int)($_GET['page']??1));$page=$requestedPage;$offset=0;$total=0;
$query='SELECT q.id'.$sql.' ORDER BY q.id DESC';
function obx_page_batch($conn,$query,$types,$params,$offset,$limit){
 $ids=obr_all($conn,$query.' LIMIT '.(int)$offset.','.(int)$limit,$types,$params);
 if(!$ids)return [];
 $list=implode(',',array_map('intval',array_column($ids,'id')));
 return obr_all($conn,ob_source($conn,'(SELECT * FROM operation_manifest_items WHERE id IN ('.$list.'))').' ORDER BY mi.id DESC');
}
// Apply column filters to the same resolved values used by the report and export.
$filters=is_array($_GET['col']??null)?$_GET['col']:[];
$active=[];foreach($headers as $k=>$label)if($k>0 && isset($filters[$k]) && is_scalar($filters[$k]) && trim((string)$filters[$k])!=='')$active[$k]=trim((string)$filters[$k]);
function obx_matches($v,$residual){foreach($residual as $k=>$needle){$value=(string)($v[$k]??'');if(in_array($k,[1,19],true)){if(obx_date($value)!==obx_date($needle))return false;}elseif(stripos($value,$needle)===false)return false;}return true;}
$residual=$active;
$courier=obx_input('courier');
foreach([3=>'awb_no',11=>'quantity',14=>'actual_weight',20=>'forwarding_no'] as $k=>$col){
 if(isset($active[$k])){$sql.=" AND LOCATE(LOWER(?),LOWER(CAST(q.`$col` AS CHAR)))>0";$types.='s';$params[]=$active[$k];unset($residual[$k]);}
}
if(isset($active[2])){$sql.=' AND LOCATE(LOWER(?),LOWER(q.ob_customer))>0';$types.='s';$params[]=$active[2];unset($residual[2]);}
$query='SELECT q.id'.$sql.' ORDER BY q.id DESC';
$export=($_GET['export']??'')==='csv';
$resolved=[];
if($residual || $courier!=='' || $export){
 if($export){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=outbound.csv');echo "\xEF\xBB\xBF";$fp=fopen('php://output','w');fputcsv($fp,$headers);}
 $matched=0;$lastPageRows=[];$wantedStart=($requestedPage-1)*50;
 for($cursor=null;;){$batchQuery='SELECT q.id'.$sql.($cursor===null?'':' AND q.id < '.(int)$cursor).' ORDER BY q.id DESC';$batch=obx_page_batch($conn,$batchQuery,$types,$params,0,500);if($batch)$cursor=(int)end($batch)['id'];obx_prime($conn,$batch);foreach($batch as $r){$v=obx_values($conn,$r,0);if(!obx_matches($v,$residual) || ($courier!=='' && !obx_matches($v,[22=>$courier])))continue;$v[0]=++$matched;if($export){foreach($v as &$x)if(is_string($x)&&preg_match('/^[\x00-\x20]*[=+@\-]/',$x))$x="'".$x;unset($x);fputcsv($fp,$v);}else{if(($matched-1)%50===0)$lastPageRows=[];$lastPageRows[]=[$r,$v];if($matched>$wantedStart && $matched<=$wantedStart+50)$resolved[]=[$r,$v];}}if(count($batch)<500)break;}
 if($export){fclose($fp);exit;}
 $total=$matched;$page=max(1,min((int)($_GET['page']??1),max(1,(int)ceil($total/50))));$offset=($page-1)*50;$resolved=$page===$requestedPage?$resolved:$lastPageRows;
}else{
 $total=(int)(obr_one($conn,'SELECT COUNT(*) c'.$sql,$types,$params)['c']??0);
 $page=min($requestedPage,max(1,(int)ceil($total/50)));$offset=($page-1)*50;
 $batch=obx_page_batch($conn,$query,$types,$params,$offset,50);obx_prime($conn,$batch);
 foreach($batch as $j=>$r)$resolved[]=[$r,obx_values($conn,$r,$offset+$j+1)];
}
$totalPages=max(1,(int)ceil($total/50));$firstPage=max(1,min($page-4,$totalPages-9));$lastPage=min($totalPages,$firstPage+9);
function obx_page_url($n){$q=$_GET;unset($q['export']);$q['page']=$n;return '?'.obr_h(http_build_query($q));}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>Outbound Report</title>
<?php include "adminscripts.php";?>
<style>
.table td,.table th{padding:.32rem!important;font-size:11px;vertical-align:middle;white-space:nowrap}
.table thead th{background:#f1f3f5;position:sticky;top:0;z-index:2}
.search-label{font-size:11px;font-weight:600;margin-bottom:2px}
.form-control-sm,.btn-sm{font-size:11px}.ob-report-card,.ob-report-card>.card-body{min-width:0;max-width:100%}.report-wrap{display:block;width:100%;max-width:100%;min-width:0;max-height:65vh;overflow-x:auto;overflow-y:auto;border:1px solid #dee2e6;scrollbar-color:#8395a8 #edf1f5}.report-wrap>.table{width:max-content!important;min-width:100%;max-width:none!important;margin-bottom:0;table-layout:auto}.report-wrap th,.report-wrap td{white-space:nowrap;display:table-cell!important}.ob-scroll-controls{display:flex;align-items:center;gap:10px;padding:8px 0;color:#495057;font-size:12px}.ob-scroll-controls input{flex:1;min-width:0;width:100%;accent-color:#1769aa;cursor:pointer}.ob-scroll-controls button{flex-shrink:0;white-space:nowrap}.ob-scroll-controls[hidden]{display:none!important}
.total-row{font-weight:700;background:#f8f9fa}.pagination-container{padding:10px;background:#f8f9fa;border-top:1px solid #dee2e6}
.ob-filter{padding:20px;background:#f7f9fc;border:1px solid #dce4ee;border-radius:8px}.ob-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px 20px}.ob-grid label{display:block;font-size:13px;font-weight:600;color:#34465b;margin-bottom:6px}.ob-grid input{width:100%;min-width:0;height:40px;font-size:14px}.ob-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid #dce4ee}.ob-export{margin-left:auto}@media(max-width:600px){.ob-grid{grid-template-columns:1fr}.ob-export{margin-left:0}}
.ob-remark{width:240px;background:#fffbea}.ob-charge{width:115px;background:#fff}.ob-status{display:block}.ob-save{margin-left:6px} [data-total]{font-weight:600}
.ob-column-filter{min-width:115px;width:100%;height:30px}.table thead tr:nth-child(2) th{top:39px}.ob-filter-row th{height:39px}
.ob-pagination{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:16px 0}.ob-page-info{font-size:13px;color:#495057}.ob-page-links{display:flex;flex-wrap:wrap;gap:4px}.ob-page-links a,.ob-page-links span{display:inline-flex;align-items:center;justify-content:center;min-width:34px;padding:7px 10px;border:1px solid #dce3eb;border-radius:4px;font-size:13px;text-decoration:none;background:#fff;color:#24578b}.ob-page-links .ob-current{background:#1769aa;color:#fff;border-color:#1769aa}.ob-page-links .ob-disabled{color:#9aa4af;background:#f4f6f8}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="operation_dashboard.php";$mainTitle="Operation Dashboard";$subTitleLink="";$subTitle="Outbound Report";include "operation_breadcrumb.php";?>

<div class="card mb-3 ob-report-card"><div class="card-header">Outbound Report (<span id="obRecordCount"><?= $total ?></span>) <a class="btn btn-primary btn-sm float-right" href="operation_cs_feedback.php">CS Ops - Feedback</a></div><div class="card-body"><form method="get" id="obSearch"><input type="hidden" name="page" value="1"><?php foreach(['awb','manifest','courier','destination'] as $key): if(isset($_GET[$key]) && is_scalar($_GET[$key])):?><input type="hidden" name="<?= $key ?>" value="<?= obr_h($_GET[$key]) ?>"><?php endif; endforeach;?><div class="ob-filter mb-3"><div class="ob-grid"><div><label for="obFrom">Forwarding From Date</label><input id="obFrom" type="date" class="form-control" name="from" value="<?= obr_h($from) ?>"></div><div><label for="obTo">Forwarding To Date</label><input id="obTo" type="date" class="form-control" name="to" value="<?= obr_h($to) ?>"></div><div><label for="obCustomer">Customer Name</label><input id="obCustomer" type="search" class="form-control" name="customer" value="<?= obr_h($customer) ?>" placeholder="All customers / enter name"></div></div></div></form>
<div class="mb-3 text-right"><span id="obFilterStatus" class="mr-3 text-muted" role="status" aria-live="polite"></span><button type="submit" form="obSearch" class="btn btn-primary btn-sm mr-2">Search / Apply Filters</button><button type="button" class="btn btn-outline-secondary btn-sm mr-2" onclick="location.href='operation_outbound_report.php'">Clear Filters</button><a id="obExport" class="btn btn-success btn-sm" href="?<?= obr_h(http_build_query(array_merge($_GET,['export'=>'csv']))) ?>">Export to Excel (Applied Filters)</a></div>
<div class="ob-scroll-controls" id="obScrollControls">
<button type="button" class="btn btn-outline-secondary btn-sm" id="obScrollLeft" aria-label="Scroll columns left">&larr; Left</button>
<label for="obScrollRange" class="mb-0">Scroll columns</label>
<input type="range" id="obScrollRange" min="0" max="0" value="0" step="1" aria-label="Scroll report columns horizontally">
<button type="button" class="btn btn-outline-secondary btn-sm" id="obScrollRight" aria-label="Scroll columns right">Right &rarr;</button>
</div>
<div class="report-wrap" id="obReportWrap" tabindex="0" role="region" aria-label="Outbound report — scroll horizontally for all columns"><table class="table table-bordered"><thead><tr class="ob-filter-row"><?php foreach($headers as $k=>$h):?><th><?php if($k>0):?><input form="obSearch" name="col[<?= $k ?>]" type="<?= in_array($k,[1,19],true)?'date':'search' ?>" class="form-control form-control-sm ob-column-filter" value="<?= obr_h($active[$k]??'') ?>" placeholder="Search <?= obr_h($h) ?>" aria-label="Filter <?= obr_h($h) ?>"><?php endif;?></th><?php endforeach;?><th></th></tr><tr><?php foreach($headers as $h):?><th><?= obr_h($h) ?></th><?php endforeach;?><th>Action</th></tr></thead><tbody><?php foreach($resolved as $pair): $r=$pair[0];?><tr data-item="<?= (int)$r['id'] ?>"><?php foreach($headers as $k=>$columnLabel): $v=$pair[1][$k]??'';?><td><?php if($k===3):?><a target="_blank" rel="noopener" href="operation_cs_feedback.php?awb=<?= urlencode($r['awb_no']) ?>"><?= obr_h($v) ?></a><?php elseif($k===25):?><a href="operation_manifest_view.php?id=<?= (int)$r['manifest_id'] ?>" target="_blank"><?= obr_h($v) ?></a><?php elseif(in_array($k,[27,28],true)):?><input class="form-control form-control-sm ob-charge" type="text" inputmode="decimal" maxlength="13" pattern="[0-9]{1,10}(\.[0-9]{1,2})?" data-col="<?= $k ?>" value="<?= obr_h($v) ?>" aria-label="<?= obr_h($headers[$k]) ?>"><?php elseif(in_array($k,[29,30,31],true)):?><span data-total="<?= $k ?>"><?= obr_h($v) ?></span><?php elseif($k===32):?><input type="text" class="form-control form-control-sm ob-remark" maxlength="2000" value="<?= obr_h($v) ?>" aria-label="Remark"><?php else:?><?= obr_h($v) ?><?php endif;?></td><?php endforeach;?><td><button type="button" class="btn btn-primary btn-sm ob-save">Save</button><small class="ob-status" aria-live="polite"></small></td></tr><?php endforeach;?><?php if(!$resolved):?><tr><td colspan="<?= count($headers)+1 ?>" class="text-center">No records found.</td></tr><?php endif;?></tbody></table></div><nav class="ob-pagination" aria-label="Outbound report pages"><span class="ob-page-info">Showing <?= $total ? $offset+1 : 0 ?>–<?= min($offset+50,$total) ?> of <?= number_format($total) ?> records | Page <?= $page ?> of <?= $totalPages ?></span><div class="ob-page-links">
<?php foreach(['First'=>1,'Previous'=>max(1,$page-1)] as $label=>$n):?><?php if($page===1):?><span class="ob-disabled"><?= $label ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $label ?></a><?php endif;?><?php endforeach;?>
<?php for($n=$firstPage;$n<=$lastPage;$n++):?><?php if($n===$page):?><span class="ob-current" aria-current="page"><?= $n ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $n ?></a><?php endif;?><?php endfor;?>
<?php foreach(['Next'=>min($totalPages,$page+1),'Last'=>$totalPages] as $label=>$n):?><?php if($page===$totalPages):?><span class="ob-disabled"><?= $label ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $label ?></a><?php endif;?><?php endforeach;?></div></nav></div></div></div></div><?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?><?php include "bottomscript.php";?>
</div>
<script>

const obToken=<?= json_encode($_SESSION['ob_charge_csrf']) ?>;
function obCalc(row){const a=row.querySelector('[data-col="27"]'),b=row.querySelector('[data-col="28"]');if(!a.checkValidity()||!b.checkValidity()){[29,30,31].forEach(i=>row.querySelector('[data-total="'+i+'"]').textContent="—");return;}const sub=Math.round(Number(a.value||0)*100)+Math.round(Number(b.value||0)*100);const gst=Math.round(sub*18/100);[sub,gst,sub+gst].forEach((v,i)=>row.querySelector('[data-total="'+(29+i)+'"]').textContent=(v/100).toFixed(2));}
function obBindRows(){
document.querySelectorAll('.ob-charge,.ob-remark').forEach(el=>el.addEventListener('input',()=>{const row=el.closest('tr');obCalc(row);row.querySelector('.ob-status').textContent='Unsaved';}));
document.querySelectorAll('.ob-save').forEach(btn=>btn.addEventListener('click',async()=>{const row=btn.closest('tr'),a=row.querySelector('[data-col="27"]'),b=row.querySelector('[data-col="28"]'),status=row.querySelector('.ob-status'),remark=row.querySelector('.ob-remark');if(!a.checkValidity()||!b.checkValidity()){status.textContent='Invalid charges';return;}btn.disabled=true;a.disabled=b.disabled=remark.disabled=true;try{const data=new URLSearchParams({csrf:obToken,item_id:row.dataset.item,forwarding:a.value||'0',fuel:b.value||'0',remark:remark.value});const res=await fetch(location.pathname,{method:'POST',body:data});const result=await res.json();if(!result.ok)throw Error(result.message);status.textContent='Saved';}catch(e){status.textContent='Save failed';}finally{btn.disabled=false;a.disabled=b.disabled=remark.disabled=false;}}));
}
obBindRows();
(function(){
 const wrap=document.getElementById('obReportWrap'),range=document.getElementById('obScrollRange'),controls=document.getElementById('obScrollControls');
 const left=document.getElementById('obScrollLeft'),right=document.getElementById('obScrollRight');
 function sync(){
  const max=Math.max(0,wrap.scrollWidth-wrap.clientWidth);
  range.max=String(max);range.value=String(Math.round(wrap.scrollLeft));
  controls.hidden=max<=1;left.disabled=wrap.scrollLeft<=1;right.disabled=wrap.scrollLeft>=max-1;
 }
 range.addEventListener('input',()=>{wrap.scrollLeft=Number(range.value);});
 wrap.addEventListener('scroll',sync,{passive:true});
 left.addEventListener('click',()=>{wrap.scrollLeft-=Math.max(100,wrap.clientWidth*.8);});
 right.addEventListener('click',()=>{wrap.scrollLeft+=Math.max(100,wrap.clientWidth*.8);});
 window.addEventListener('resize',sync);
 if(typeof ResizeObserver!=='undefined'){const ro=new ResizeObserver(sync);ro.observe(wrap);ro.observe(wrap.querySelector('table'));}
 window.obSyncReportScroll=sync;
 sync();
})();
(function(){
 const form=document.getElementById('obSearch'), status=document.getElementById('obFilterStatus');
 let timer, controller, generation=0;
 function cancel(){clearTimeout(timer);generation++;if(controller)controller.abort();}
 function urlForFilters(){const u=new URL(location.pathname,location.href);for(const [k,v] of new FormData(form)){if(String(v).trim()!=='')u.searchParams.set(k,v);}u.searchParams.set('page','1');return u;}
 async function load(url){
  cancel();
  if(document.querySelector('.ob-save:disabled')||Array.from(document.querySelectorAll('.ob-status')).some(e=>['Unsaved','Save failed','Invalid charges'].includes(e.textContent))){status.textContent='Save edited rows before filtering.';return;}
  const seq=generation;controller=new AbortController();status.textContent='Filtering records…';
  try{
   const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store'});
   if(!response.ok)throw Error('Request failed');
   const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   if(seq!==generation)return;
   const body=doc.querySelector('.report-wrap tbody'),nav=doc.querySelector('.ob-pagination'),count=doc.getElementById('obRecordCount'),exp=doc.getElementById('obExport');
   if(!body||!nav||!count||!exp)throw Error('Invalid report response');
   if(document.querySelector('.ob-save:disabled')||Array.from(document.querySelectorAll('.ob-status')).some(e=>['Unsaved','Save failed','Invalid charges'].includes(e.textContent))){status.textContent='Save edited rows before filtering.';return;}
   document.querySelector('.report-wrap tbody').replaceWith(body);
   document.querySelector('.ob-pagination').replaceWith(nav);
   document.getElementById('obRecordCount').textContent=count.textContent;
   document.getElementById('obExport').setAttribute('href',exp.getAttribute('href'));
   history.replaceState(null,'',url);obBindRows();if(window.obSyncReportScroll)window.obSyncReportScroll();status.textContent='Filters applied';
  }catch(e){if(seq===generation&&e.name!=='AbortError')status.textContent='Unable to filter. Please try again.';}
 }
 function schedule(){cancel();status.textContent='Waiting for input…';timer=setTimeout(()=>load(urlForFilters()),500);}
 document.querySelectorAll('.ob-column-filter').forEach(el=>{
  if(el.type==='date')el.addEventListener('change',()=>load(urlForFilters()));
  else el.addEventListener('input',schedule);
 });
 document.querySelectorAll('#obSearch input:not([type=hidden])').forEach(el=>el.addEventListener('input',()=>{cancel();status.textContent='Click Search / Apply Filters to apply changes.';}));
 form.addEventListener('submit',e=>{e.preventDefault();load(urlForFilters());});
 document.addEventListener('click',e=>{const a=e.target.closest('.ob-page-links a');if(a){e.preventDefault();load(new URL(a.href));}});
})();
</script></body></html>

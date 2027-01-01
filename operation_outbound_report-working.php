<?php require 'operation_outbound_common.php';
$headers=['Sr. No.', 'Initiate Date', 'Customer', 'AWB No.', 'Movement Type', 'Origin', 'Destination', 'City', 'Pincode', 'State', 'Asset Type', 'Qty', 'Total No. of Boxes / Bags', 'Box / Bag No.', 'Actual Weight', 'Length', 'Width', 'Height', 'Volumetric Weight', 'Forwarding Date', 'Forwarding No.', 'CO-Loader', 'CO - Courier', 'Forwarding Type', 'Forwarding Mode', 'Manifest No.', 'Payment mode', 'Forwarding Charge', 'Fuel Charges', 'Sub Total', 'GST', 'Final Total', 'Remark'];

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['ob_charge_csrf'])) $_SESSION['ob_charge_csrf']=bin2hex(random_bytes(32));
function obx_get($r,$keys,$default=''){foreach($keys as $k) if(isset($r[$k]) && $r[$k]!=='') return $r[$k];return $default;}
// Batch-load related records instead of querying each displayed row.
function obx_prime($conn,$rows){
 $GLOBALS['obx_batch']=['items'=>[],'manifests'=>[],'charges'=>[],'bags'=>[]];
 if(!$rows)return;
 $ids=array_unique(array_map('intval',array_column($rows,'id')));
 $mids=array_unique(array_map('intval',array_column($rows,'manifest_id')));
 $idList=implode(',',$ids);$midList=implode(',',$mids);
 $b=&$GLOBALS['obx_batch'];
 foreach(obr_all($conn,"SELECT * FROM operation_manifest WHERE id IN ($midList)",'',[]) as $m)$b['manifests'][$m['id']]=$m;
 $items=obr_all($conn,"SELECT * FROM operation_manifest_items WHERE manifest_id IN ($midList) ORDER BY id",'',[]);
 foreach($items as $i)$b['items'][$i['id']]=$i;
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
return [$n,$details[0],$v[2]??'',$v[3]??'',$v[4]??'',$details[4],$v[6]??'',$v[7]??'',$details[1],$details[2],$details[3],obx_get($i,['quantity']),$b[0],$b[1],obx_get($i,['actual_weight']),obx_get($i,['length_cm','length']),obx_get($i,['width_cm','width']),obx_get($i,['height_cm','height']),obx_volume($i),obx_get($i,['forwarding_date','manifest_date'],obx_get($m,['manifest_date','added_date'])) ,obx_get($i,['forwarding_no']),obx_loader($conn,$m,$i),obx_get($i,['co_courier'],obx_get($m,['co_courier'])),'Forward',obx_get($i,['mode','forwarding_mode'],obx_get($m,['shipping_mode'])),obx_get($m,['manifest_no'],$v[24]??''),'Credit',($charge?number_format($f,2,'.',''):''),($charge?number_format($fuel,2,'.',''):''),number_format($sub,2,'.',''),number_format($gst,2,'.',''),number_format($sub+$gst,2,'.',''),($charge['remark']??obx_get($i,['remark']))];}
if($_SERVER['REQUEST_METHOD']==='POST'){
header('Content-Type: application/json');try{if(!hash_equals($_SESSION['ob_charge_csrf'],(string)($_POST['csrf']??'')))throw new Exception('Invalid session token');$id=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT);$f=$_POST['forwarding']??'';$fuel=$_POST['fuel']??'';$remark=$_POST['remark']??'';if(!is_string($remark)||strlen($remark)>8000)throw new Exception('Invalid remark');foreach([$f,$fuel] as $x)if(!is_string($x)||!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$x))throw new Exception('Enter valid non-negative charges with up to two decimal places');if(!$id||!obr_one($conn,'SELECT id FROM operation_manifest_items WHERE id=?','i',[$id]))throw new Exception('Invalid manifest item');$st=$conn->prepare('INSERT INTO operation_outbound_charges (manifest_item_id,forwarding_charge,fuel_charge,remark) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE forwarding_charge=VALUES(forwarding_charge),fuel_charge=VALUES(fuel_charge),remark=VALUES(remark)');$st->bind_param('isss',$id,$f,$fuel,$remark);$st->execute();$st->close();echo json_encode(['ok'=>true]);}catch(Throwable $e){http_response_code(400);echo json_encode(['ok'=>false,'message'=>'Unable to save charges. Check values and database setup.']);}exit;}

$where=['1=1'];$types='';$params=[];
foreach(['awb'=>'awb_no','manifest'=>'manifest_no','courier'=>'co_courier','destination'=>'destination'] as $k=>$c)obr_addlike($where,$types,$params,"q.$c",trim($_GET[$k]??''));
foreach(['from'=>'>=','to'=>'<='] as $k=>$op)if(!empty($_GET[$k])){$where[]="DATE(q.forwarding_date) $op ?";$types.='s';$params[]=$_GET[$k];}
$base='SELECT mi.*,mh.added_date AS forwarding_date FROM operation_manifest_items mi INNER JOIN operation_manifest mh ON mh.id=mi.manifest_id';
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
function obx_matches($v,$active){foreach($active as $k=>$needle){$value=(string)($v[$k]??'');if(in_array($k,[1,19],true)){if(obx_date($value)!==obx_date($needle))return false;}elseif(stripos($value,$needle)===false)return false;}return true;}
if(isset($active[3])){ $sql.=' AND q.awb_no LIKE ?';$types.='s';$params[]='%'.$active[3].'%';$query='SELECT q.id'.$sql.' ORDER BY q.id DESC'; }
$export=($_GET['export']??'')==='csv';
$resolved=[];
if($active || $export){
 if($export){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=outbound.csv');echo "\xEF\xBB\xBF";$fp=fopen('php://output','w');fputcsv($fp,$headers);}
 $matched=0;$lastPageRows=[];$wantedStart=($requestedPage-1)*50;
 for($start=0;;$start+=500){$batch=obx_page_batch($conn,$query,$types,$params,$start,500);obx_prime($conn,$batch);foreach($batch as $r){$v=obx_values($conn,$r,0);if(!obx_matches($v,$active))continue;$v[0]=++$matched;if($export){foreach($v as &$x)if(is_string($x)&&preg_match('/^[\x00-\x20]*[=+@\-]/',$x))$x="'".$x;unset($x);fputcsv($fp,$v);}else{if(($matched-1)%50===0)$lastPageRows=[];$lastPageRows[]=[$r,$v];if($matched>$wantedStart && $matched<=$wantedStart+50)$resolved[]=[$r,$v];}}if(count($batch)<500)break;}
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
.form-control-sm,.btn-sm{font-size:11px}.report-wrap{max-height:65vh;overflow:auto;border:1px solid #dee2e6}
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

<div class="card mb-3"><div class="card-header">Outbound Report (<?= $total ?>) <a class="btn btn-primary btn-sm float-right" href="operation_cs_feedback.php">CS Ops - Feedback</a></div><div class="card-body"><form method="get" id="obSearch"><input type="hidden" name="page" value="1"><?php foreach(['awb','manifest','courier','destination','from','to'] as $key): if(isset($_GET[$key]) && is_scalar($_GET[$key])):?><input type="hidden" name="<?= $key ?>" value="<?= obr_h($_GET[$key]) ?>"><?php endif; endforeach;?></form>
<div class="mb-3 text-right"><button type="submit" form="obSearch" class="btn btn-primary btn-sm mr-2">Search / Apply Filters</button><button type="button" class="btn btn-outline-secondary btn-sm mr-2" onclick="location.href='operation_outbound_report.php'">Clear Filters</button><a class="btn btn-success btn-sm" href="?<?= obr_h(http_build_query(array_merge($_GET,['export'=>'csv']))) ?>">Export to Excel (All Filtered Records)</a></div>
<div class="report-wrap"><table class="table table-bordered"><thead><tr class="ob-filter-row"><?php foreach($headers as $k=>$h):?><th><?php if($k>0):?><input form="obSearch" name="col[<?= $k ?>]" type="<?= in_array($k,[1,19],true)?'date':'search' ?>" class="form-control form-control-sm ob-column-filter" value="<?= obr_h($active[$k]??'') ?>" placeholder="Search <?= obr_h($h) ?>" aria-label="Filter <?= obr_h($h) ?>"><?php endif;?></th><?php endforeach;?><th></th></tr><tr><?php foreach($headers as $h):?><th><?= obr_h($h) ?></th><?php endforeach;?><th>Action</th></tr></thead><tbody><?php foreach($resolved as $pair): $r=$pair[0];?><tr data-item="<?= (int)$r['id'] ?>"><?php foreach($pair[1] as $k=>$v):?><td><?php if($k===3):?><a target="_blank" rel="noopener" href="operation_cs_feedback.php?awb=<?= urlencode($r['awb_no']) ?>"><?= obr_h($v) ?></a><?php elseif($k===25):?><a href="operation_manifest_view.php?id=<?= (int)$r['manifest_id'] ?>" target="_blank"><?= obr_h($v) ?></a><?php elseif(in_array($k,[27,28],true)):?><input class="form-control form-control-sm ob-charge" type="text" inputmode="decimal" maxlength="13" pattern="[0-9]{1,10}(\.[0-9]{1,2})?" data-col="<?= $k ?>" value="<?= obr_h($v) ?>" aria-label="<?= obr_h($headers[$k]) ?>"><?php elseif(in_array($k,[29,30,31],true)):?><span data-total="<?= $k ?>"><?= obr_h($v) ?></span><?php elseif($k===32):?><input type="text" class="form-control form-control-sm ob-remark" maxlength="2000" value="<?= obr_h($v) ?>" aria-label="Remark"><?php else:?><?= obr_h($v) ?><?php endif;?></td><?php endforeach;?><td><button type="button" class="btn btn-primary btn-sm ob-save">Save</button><small class="ob-status" aria-live="polite"></small></td></tr><?php endforeach;?><?php if(!$resolved):?><tr><td colspan="34" class="text-center">No records found.</td></tr><?php endif;?></tbody></table></div><nav class="ob-pagination" aria-label="Outbound report pages"><span class="ob-page-info">Showing <?= $total ? $offset+1 : 0 ?>–<?= min($offset+50,$total) ?> of <?= number_format($total) ?> records | Page <?= $page ?> of <?= $totalPages ?></span><div class="ob-page-links">
<?php foreach(['First'=>1,'Previous'=>max(1,$page-1)] as $label=>$n):?><?php if($page===1):?><span class="ob-disabled"><?= $label ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $label ?></a><?php endif;?><?php endforeach;?>
<?php for($n=$firstPage;$n<=$lastPage;$n++):?><?php if($n===$page):?><span class="ob-current" aria-current="page"><?= $n ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $n ?></a><?php endif;?><?php endfor;?>
<?php foreach(['Next'=>min($totalPages,$page+1),'Last'=>$totalPages] as $label=>$n):?><?php if($page===$totalPages):?><span class="ob-disabled"><?= $label ?></span><?php else:?><a href="<?= obx_page_url($n) ?>"><?= $label ?></a><?php endif;?><?php endforeach;?></div></nav></div></div></div></div><?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?><?php include "bottomscript.php";?>
</div>
<script>

const obToken=<?= json_encode($_SESSION['ob_charge_csrf']) ?>;
function obCalc(row){const a=row.querySelector('[data-col="27"]'),b=row.querySelector('[data-col="28"]');if(!a.checkValidity()||!b.checkValidity()){[29,30,31].forEach(i=>row.querySelector('[data-total="'+i+'"]').textContent="—");return;}const sub=Math.round(Number(a.value||0)*100)+Math.round(Number(b.value||0)*100);const gst=Math.round(sub*18/100);[sub,gst,sub+gst].forEach((v,i)=>row.querySelector('[data-total="'+(29+i)+'"]').textContent=(v/100).toFixed(2));}
document.querySelectorAll('.ob-charge,.ob-remark').forEach(el=>el.addEventListener('input',()=>{const row=el.closest('tr');obCalc(row);row.querySelector('.ob-status').textContent='Unsaved';}));
document.querySelectorAll('.ob-save').forEach(btn=>btn.addEventListener('click',async()=>{const row=btn.closest('tr'),a=row.querySelector('[data-col="27"]'),b=row.querySelector('[data-col="28"]'),status=row.querySelector('.ob-status'),remark=row.querySelector('.ob-remark');if(!a.checkValidity()||!b.checkValidity()){status.textContent='Invalid charges';return;}btn.disabled=true;a.disabled=b.disabled=remark.disabled=true;try{const data=new URLSearchParams({csrf:obToken,item_id:row.dataset.item,forwarding:a.value||'0',fuel:b.value||'0',remark:remark.value});const res=await fetch(location.pathname,{method:'POST',body:data});const result=await res.json();if(!result.ok)throw Error(result.message);status.textContent='Saved';}catch(e){status.textContent='Save failed';}finally{btn.disabled=false;a.disabled=b.disabled=remark.disabled=false;}}));
</script></body></html>

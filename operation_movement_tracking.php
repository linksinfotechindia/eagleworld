<?php
include "db/mysql.php";
include "adminprotect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set("Asia/Kolkata");

$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
if ($itype=='3' || $itype=='5') { header('Location: index.php'); exit; }

function omt_h($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function omt_bind($s,$t,&$v){ if($t==='')return; $p=array($t); foreach($v as &$x)$p[]=&$x; call_user_func_array(array($s,'bind_param'),$p); }
function omt_all($c,$q,$t='',$p=array()){ $s=mysqli_prepare($c,$q); if(!$s)throw new Exception(mysqli_error($c)); if($t!==''){ $v=$p; omt_bind($s,$t,$v); } mysqli_stmt_execute($s); $r=mysqli_stmt_get_result($s); $a=array(); if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x; mysqli_stmt_close($s); return $a; }
function omt_one($c,$q,$t='',$p=array()){ $a=omt_all($c,$q,$t,$p); return $a?$a[0]:null; }
function omt_table($c,$t){ $r=omt_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t)); return $r && (int)$r['c']>0; }
function omt_col($c,$t,$col){ $r=omt_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($t,$col)); return $r && (int)$r['c']>0; }
function omt_dt($v){ if(!$v || $v==='0000-00-00' || $v==='0000-00-00 00:00:00')return '-'; $ts=strtotime($v); return $ts?date('d-M-Y h:i A',$ts):omt_h($v); }

$filters=array();
foreach(array('date_from','date_to','awb','customer','from_branch','to_branch','asset','serial','status','source') as $f) $filters[$f]=isset($_GET[$f])?trim((string)$_GET[$f]):'';
$exportExcel=isset($_GET['export']) && $_GET['export']==='excel';
$limit=25; $page=(isset($_GET['page'])&&(int)$_GET['page']>0)?(int)$_GET['page']:1; $offset=($page-1)*$limit;

// Only movements currently in the operation workflow, using base status alone.
function omt_eligible($alias){
 return "LOWER(TRIM(COALESCE($alias.operation_status,''))) NOT IN ('','movement received','ready for pickup request') AND LOWER(TRIM(COALESCE($alias.operation_status,''))) NOT LIKE 'ready for pickup%'";
}
function omt_text($expr,$alias){return "CONVERT($expr USING utf8mb4) COLLATE utf8mb4_unicode_ci AS `$alias`";}
$normalWhere=array(omt_eligible('m')); $normalTypes=''; $normalParams=array();
if($filters['date_from']!==''){ $normalWhere[]='DATE(m.initate_date)>=?'; $normalTypes.='s'; $normalParams[]=$filters['date_from']; }
if($filters['date_to']!==''){ $normalWhere[]='DATE(m.initate_date)<=?'; $normalTypes.='s'; $normalParams[]=$filters['date_to']; }
if($filters['awb']!==''){ $normalWhere[]='m.awb_no LIKE ?'; $normalTypes.='s'; $normalParams[]='%'.$filters['awb'].'%'; }
if($filters['customer']!==''){ $normalWhere[]='m.customer_name LIKE ?'; $normalTypes.='s'; $normalParams[]='%'.$filters['customer'].'%'; }
if($filters['from_branch']!==''){ $normalWhere[]='(m.pickup_from_branch_code LIKE ? OR m.pickup_from_branch_name LIKE ?)'; $normalTypes.='ss'; $normalParams[]='%'.$filters['from_branch'].'%'; $normalParams[]='%'.$filters['from_branch'].'%'; }
if($filters['to_branch']!==''){ $normalWhere[]='(m.to_branch_code LIKE ? OR m.to_branch_name LIKE ?)'; $normalTypes.='ss'; $normalParams[]='%'.$filters['to_branch'].'%'; $normalParams[]='%'.$filters['to_branch'].'%'; }
if($filters['asset']!==''){ $normalWhere[]='COALESCE(a.asset_name,m.assets_type) LIKE ?'; $normalTypes.='s'; $normalParams[]='%'.$filters['asset'].'%'; }
if($filters['serial']!==''){ $normalWhere[]='m.asset_sr_no LIKE ?'; $normalTypes.='s'; $normalParams[]='%'.$filters['serial'].'%'; }
if($filters['status']!==''){ $normalWhere[]='m.operation_status LIKE ?'; $normalTypes.='s'; $normalParams[]='%'.$filters['status'].'%'; }
if($filters['source']==='LP') $normalWhere[]='1=0';

$normalSql="SELECT m.id movement_id,m.initate_date entry_date,m.asset_qty qty,m.ops_status_datetime operation_status_date,".implode(',',array(omt_text("'MOVEMENT'","source_type"),omt_text("m.awb_no","awb_no"),omt_text("m.customer_call_id","customer_call_id"),omt_text("m.customer_name","customer_name"),omt_text("m.pickup_from_branch_code","from_code"),omt_text("m.pickup_from_branch_name","from_branch"),omt_text("m.to_branch_code","to_code"),omt_text("m.to_branch_name","to_branch"),omt_text("COALESCE(a.asset_name,m.assets_type)","asset_name"),omt_text("m.asset_sr_no","asset_sr_no"),omt_text("m.operation_status","operation_status"),omt_text("m.ops_status_by","ops_status_by")))." FROM tbl_movement_details m LEFT JOIN asset_type_master a ON a.id=m.assets_type WHERE ".implode(' AND ',$normalWhere);

$parts=array($normalSql); $allTypes=$normalTypes; $allParams=$normalParams;
if(omt_table($conn,'lp_cartridge_movements')){
    $lpWhere=array(omt_eligible('l'));
    $lpTypes=''; $lpParams=array();
    if($filters['date_from']!==''){ $lpWhere[]='DATE(l.entry_date)>=?';$lpTypes.='s';$lpParams[]=$filters['date_from']; }
    if($filters['date_to']!==''){ $lpWhere[]='DATE(l.entry_date)<=?';$lpTypes.='s';$lpParams[]=$filters['date_to']; }
    if($filters['awb']!==''){ $lpWhere[]='l.awb_no LIKE ?';$lpTypes.='s';$lpParams[]='%'.$filters['awb'].'%'; }
    if($filters['customer']!==''){ $lpWhere[]="'LP Cartridge Pvt. Ltd.' LIKE ?";$lpTypes.='s';$lpParams[]='%'.$filters['customer'].'%'; }
    if($filters['from_branch']!==''){ $lpWhere[]='(l.branch_code LIKE ? OR l.company_name LIKE ?)';$lpTypes.='ss';$lpParams[]='%'.$filters['from_branch'].'%';$lpParams[]='%'.$filters['from_branch'].'%'; }
    if($filters['to_branch']!==''){ $lpWhere[]='(l.branch_code LIKE ? OR l.company_name LIKE ?)';$lpTypes.='ss';$lpParams[]='%'.$filters['to_branch'].'%';$lpParams[]='%'.$filters['to_branch'].'%'; }
    if($filters['asset']!==''){ $lpWhere[]='l.model_no LIKE ?';$lpTypes.='s';$lpParams[]='%'.$filters['asset'].'%'; }
    if($filters['serial']!=='') $lpWhere[]='1=0';
    if($filters['status']!==''){ $lpWhere[]="l.operation_status LIKE ?"; $lpTypes.='s'; $lpParams[]='%'.$filters['status'].'%'; }
    if($filters['source']==='MOVEMENT') $lpWhere[]='1=0';
    $lpSql="SELECT l.id movement_id,l.entry_date entry_date,l.qty qty,l.ops_status_datetime operation_status_date,".implode(',',array(omt_text("'LP'","source_type"),omt_text("l.awb_no","awb_no"),omt_text("l.challan_no","customer_call_id"),omt_text("'LP Cartridge Pvt. Ltd.'","customer_name"),omt_text("l.branch_code","from_code"),omt_text("l.company_name","from_branch"),omt_text("''","to_code"),omt_text("CONCAT_WS(', ',NULLIF(l.city,''),NULLIF(l.state,''))","to_branch"),omt_text("l.model_no","asset_name"),omt_text("''","asset_sr_no"),omt_text("l.operation_status","operation_status"),omt_text("l.ops_status_by","ops_status_by")))." FROM lp_cartridge_movements l WHERE ".implode(' AND ',$lpWhere);
    $parts[]=$lpSql; $allTypes.=$lpTypes; $allParams=array_merge($allParams,$lpParams);
}
$unionSql=implode(' UNION ALL ',$parts);
$count=omt_one($conn,"SELECT COUNT(*) c FROM ($unionSql) x",$allTypes,$allParams); $total=$count?(int)$count['c']:0;
$pages=max(1,(int)ceil($total/$limit)); if($page>$pages){$page=$pages;$offset=($page-1)*$limit;}
if($exportExcel){
    while(ob_get_level()>0)ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="operation_movement_tracking_'.date('Ymd_His').'.csv"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    $fields=array('entry_date'=>'Entry / Initiate Date','awb_no'=>'AWB No','customer_call_id'=>'Call / Challan No','customer_name'=>'Customer','from_code'=>'From Code','from_branch'=>'From Branch','to_code'=>'To Code','to_branch'=>'To Branch','asset_name'=>'Asset','asset_sr_no'=>'Serial No','qty'=>'Qty','operation_status'=>'Current Operation Status','ops_status_by'=>'Status Updated By','operation_status_date'=>'Status Date / Time','source_type'=>'Source');
    fputcsv($out,array_merge(array('Sr No'),array_values($fields)));
    $sql="SELECT * FROM ($unionSql) x ORDER BY COALESCE(operation_status_date,entry_date) DESC, source_type ASC, movement_id DESC";
    $sr=1;
    for($batch=0;;$batch++){
        $size=1000;$start=$batch*$size;
        $records=omt_all($conn,$sql." LIMIT $start,$size",$allTypes,$allParams);
        foreach($records as $record){
            $line=array($sr++);
            foreach($fields as $key=>$label){
                $value=(string)($record[$key]??'');
                if($key==='entry_date'||$key==='operation_status_date')$value=omt_dt($value);
                if(preg_match('/^[\x00-\x20]*[=+@\-]/u',$value))$value="'".$value;
                $line[]=$value;
            }
            fputcsv($out,$line);
        }
        if(count($records)<$size)break;
        fflush($out);
    }
    fclose($out);exit;
}
$rows=omt_all($conn,"SELECT * FROM ($unionSql) x ORDER BY COALESCE(operation_status_date,entry_date) DESC, source_type ASC, movement_id DESC LIMIT $offset,$limit",$allTypes,$allParams);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>Operation Movement Tracking</title><?php include "adminscripts.php";?>
<style>
.omt-card{border:0;box-shadow:0 2px 12px rgba(0,0,0,.08)}.table td,.table th{padding:.38rem!important;font-size:12px;vertical-align:middle}.table thead th{white-space:nowrap;background:#f5f7fb}.filter-label{font-size:11px;font-weight:600;margin-bottom:3px}.form-control-sm{font-size:11px}.status-badge{display:inline-block;padding:5px 9px;border-radius:12px;background:#eaf3ff;color:#1769aa;font-weight:600;white-space:nowrap}.source-lp{background:#fff3cd;color:#856404}.source-movement{background:#e8f5e9;color:#2e7d32}.awb-link{font-weight:700}.pagination-container{padding:10px;background:#f8f9fa;border-top:1px solid #dee2e6}
</style></head><body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="operation_dashboard.php";$mainTitle="Operation Dashboard";$subTitleLink="";$subTitle="Movement Tracking"; if(file_exists('operation_breadcrumb.php')) include "operation_breadcrumb.php";?>
<div class="card omt-card mb-3"><div class="card-header"><i class="fa fa-map-marker"></i> Operation Movement Tracking <span class="badge badge-primary"><?php echo number_format($total);?></span></div><div class="card-body">
<form method="get" id="searchForm"><div class="row">
<div class="col-md-2 form-group"><div class="filter-label">From Date</div><input type="date" name="date_from" value="<?php echo omt_h($filters['date_from']);?>" class="form-control form-control-sm" onchange="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">To Date</div><input type="date" name="date_to" value="<?php echo omt_h($filters['date_to']);?>" class="form-control form-control-sm" onchange="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">AWB No</div><input name="awb" value="<?php echo omt_h($filters['awb']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">Customer</div><input name="customer" value="<?php echo omt_h($filters['customer']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">From Branch</div><input name="from_branch" value="<?php echo omt_h($filters['from_branch']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">To Branch</div><input name="to_branch" value="<?php echo omt_h($filters['to_branch']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">Asset</div><input name="asset" value="<?php echo omt_h($filters['asset']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">Serial No.</div><input name="serial" value="<?php echo omt_h($filters['serial']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">Operation Status</div><input name="status" value="<?php echo omt_h($filters['status']);?>" class="form-control form-control-sm" onkeyup="autoSearch()"></div>
<div class="col-md-2 form-group"><div class="filter-label">Source</div><select name="source" class="form-control form-control-sm" onchange="autoSearch()"><option value="">All</option><option value="MOVEMENT" <?php echo $filters['source']==='MOVEMENT'?'selected':'';?>>Movement</option><option value="LP" <?php echo $filters['source']==='LP'?'selected':'';?>>LP</option></select></div>
<div class="col-md-2 form-group"><div class="filter-label">&nbsp;</div><a href="operation_movement_tracking.php" class="btn btn-secondary btn-sm form-control">Reset</a></div>
</div></form>
<div class="mb-3 text-right"><a class="btn btn-success btn-sm" href="?<?php echo omt_h(http_build_query(array_merge(array_diff_key($_GET,array('export'=>1)),array('export'=>'excel','page'=>1))));?>"><i class="fa fa-file-excel-o"></i> Export to Excel (All Filtered Records)</a></div>
<div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>#</th><th>Entry / Initiate Date</th><th>AWB No</th><th>Call / Challan No</th><th>Customer</th><th>From Code</th><th>From Branch</th><th>To Code</th><th>To Branch</th><th>Asset</th><th>Serial No</th><th>Qty</th><th>Current Operation Status</th><th>Status Updated By</th><th>Status Date / Time</th><th>Source</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="16" class="text-center text-muted">No records found.</td></tr><?php else:$sr=$offset+1;foreach($rows as $r):?><tr>
<td><?php echo $sr++;?></td><td nowrap><?php echo omt_dt($r['entry_date']);?></td>
<td nowrap><a class="awb-link" target="_blank" href="operation_timeline.php?source=<?php echo urlencode($r['source_type']);?>&id=<?php echo (int)$r['movement_id'];?>&awb=<?php echo urlencode($r['awb_no']);?>"><?php echo omt_h($r['awb_no']);?></a></td>
<td nowrap><?php echo omt_h($r['customer_call_id']);?></td><td nowrap><?php echo omt_h($r['customer_name']);?></td><td nowrap><?php echo omt_h($r['from_code']);?></td><td nowrap><?php echo omt_h($r['from_branch']);?></td><td nowrap><?php echo omt_h($r['to_code']);?></td><td nowrap><?php echo omt_h($r['to_branch']);?></td><td nowrap><?php echo omt_h($r['asset_name']);?></td><td nowrap><?php echo omt_h($r['asset_sr_no']);?></td><td><?php echo omt_h($r['qty']);?></td>
<td><span class="status-badge"><?php echo omt_h($r['operation_status']);?></span></td><td nowrap><?php echo omt_h($r['ops_status_by']);?></td><td nowrap><?php echo omt_dt($r['operation_status_date']);?></td><td><span class="badge <?php echo $r['source_type']==='LP'?'source-lp':'source-movement';?>"><?php echo omt_h($r['source_type']);?></span></td>
</tr><?php endforeach;endif;?></tbody></table></div>
<div class="pagination-container d-flex justify-content-between align-items-center"><div><?php echo $total?'Showing '.($offset+1).' to '.min($offset+$limit,$total).' of '.$total.' entries':'Showing 0 entries';?></div><nav><ul class="pagination mb-0"><li class="page-item <?php echo $page<=1?'disabled':'';?>"><a class="page-link" href="?<?php echo omt_h(http_build_query(array_merge($_GET,array('page'=>max(1,$page-1)))));?>">Previous</a></li><?php for($i=max(1,min($page-4,$pages-9));$i<=min($pages,max(1,min($page-4,$pages-9))+9);$i++):?><li class="page-item <?php echo $page===$i?'active':'';?>"><a class="page-link" href="?<?php echo omt_h(http_build_query(array_merge($_GET,array('page'=>$i))));?>"><?php echo $i;?></a></li><?php endfor;?><li class="page-item <?php echo $page>=$pages?'disabled':'';?>"><a class="page-link" href="?<?php echo omt_h(http_build_query(array_merge($_GET,array('page'=>min($pages,$page+1)))));?>">Next</a></li></ul></nav></div>
</div></div></div></div><?php include "adminfooter.php";?><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div><script>let omtTimer;function autoSearch(){clearTimeout(omtTimer);omtTimer=setTimeout(function(){document.getElementById('searchForm').submit();},500);}</script></body></html>

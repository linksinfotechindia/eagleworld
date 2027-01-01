<?php
include "db/mysql.php";
include "adminprotect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$user_clients=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';
/* Shared, server-side In-Scan permissions. */
require __DIR__.'/inscan_permissions.php';
$inscan_access=inscan_permissions_current();
$inscan_employee_id=$inscan_access['employee_id'];
$can_inscan_edit=$inscan_access['edit'] && !in_array((string)($_SESSION['itype']??''),array('3','5'),true);
$can_inscan_delete=$inscan_access['delete'] && !in_array((string)($_SESSION['itype']??''),array('3','5'),true);
if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
function od_bind($s,$t,&$v){if($t==='')return;$p=array($t);foreach($v as &$x)$p[]=&$x;call_user_func_array(array($s,'bind_param'),$p);}
function od_all($c,$q,$t='',$p=array()){$s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));if($t!==''){$v=$p;od_bind($s,$t,$v);}mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;mysqli_stmt_close($s);return $a;}
function od_one($c,$q,$t='',$p=array()){$a=od_all($c,$q,$t,$p);return $a?$a[0]:null;}
function od_table($c,$t){$r=od_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));return $r&&(int)$r['c']>0;}
function od_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function od_cf($alias,$uc){if($uc==='')return '';$ids=array_values(array_filter(array_map('intval',explode(',',$uc))));return $ids?" AND {$alias}.customer_id IN(".implode(',',$ids).") ":' AND 1=0 ';}
function od_count($c,$q){$r=od_one($c,$q);return $r?(int)$r['c']:0;}

function od_column($c,$t,$col){$r=od_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($t,$col));return $r&&(int)$r['c']>0;}
function od_first_table($c,$names){foreach($names as $n){if(od_table($c,$n))return $n;}return '';}
function od_first_column($c,$t,$names){if($t==='')return '';foreach($names as $n){if(od_column($c,$t,$n))return $n;}return '';}
function od_qi($v){return '`'.str_replace('`','``',$v).'`';}

require __DIR__."/operation_dashboard_status_common.php";
function od_col_conditions($columns,$alias,$inputs,&$types,&$params){
    $clauses=array();
    foreach($columns as $key=>$label){
        if(!isset($inputs[$key]) || !is_scalar($inputs[$key]))continue;
        $value=trim((string)$inputs[$key]);if($value==='')continue;
        $field=$alias.'.'.od_qi($key);
        if(od_is_datetime($key) && preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)){
            $clauses[]='DATE('.$field.')=?';$params[]=$value;
        }else{
            $clauses[]='CAST('.$field.' AS CHAR) LIKE ?';$params[]='%'.$value.'%';
        }
        $types.='s';
    }
    return $clauses ? ' WHERE '.implode(' AND ',$clauses) : '';
}
function od_is_datetime($key){return (bool)preg_match('/(date|datetime|created_at|updated_at)$/i',$key);}
function od_display($key,$value){
    if($value===null || $value==='')return '';
    if(od_is_datetime($key) && preg_match('/\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/',(string)$value)){
        $time=strtotime((string)$value);if($time!==false)return date('d-M-Y h:i A',$time);
    }
    return (string)$value;
}
function addlike(&$where,&$types,&$params,$col,$val){if($val!==''){$where[]="$col LIKE ?";$types.='s';$params[]='%'.$val.'%';}}
function adddate(&$where,&$types,&$params,$col,$op,$val){if($val!==''){$where[]="DATE($col) $op ?";$types.='s';$params[]=$val;}}

$defs=ods_defs();$defs['other']=['Other Operation Status'];$view=(string)($_GET['view']??'pending_movement');if($view==='total_manifest')$view='manifest_generated';if(!isset($defs[$view]))$view='pending_movement';$day=ods_day($_GET['day']??'');$title=$defs[$view][0].($day?' - '.date('d M Y',strtotime($day)):' - Overall');$type='base';$filters=['day'=>$day];$columnFilters=is_array($_GET['col']??null)?array_filter($_GET['col'],'is_scalar'):[];$exportExcel=($_GET['export']??'')==='excel';$limit=20;$page=max(1,(int)($_GET['page']??1));$offset=0;$rows=[];$total=0;$pages=1;$error='';
$columns=['source_type'=>'Source','initate_date'=>'Initiate Date','awb_no'=>'AWB No','customer_call_id'=>'Call ID','customer_name'=>'Customer','pickup_from_branch_code'=>'From Code','pickup_from_branch_name'=>'From Branch','to_branch_code'=>'To Code','to_branch_name'=>'To Branch','city'=>'City','state'=>'State','pincode'=>'Pincode','asset_name'=>'Asset','asset_sr_no'=>'Asset Sr No','asset_qty'=>'Qty','operation_status'=>'Operation Status','ops_status_by'=>'Status By','ops_status_datetime'=>'Status Date/Time'];
try{$parts=[];foreach(ods_sources($conn,$user_clients) as $s)$parts[]='SELECT '.ods_select($s).' FROM '.od_qi($s['table']).' m WHERE '.ods_where($s,$view,$day);$innerSql=implode(' UNION ALL ',$parts);$outerTypes='';$outerParams=[];$colWhere=od_col_conditions($columns,'z',$columnFilters,$outerTypes,$outerParams);$total=(int)od_one($conn,"SELECT COUNT(*) c FROM ($innerSql) z$colWhere",$outerTypes,$outerParams)['c'];$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;if(!$exportExcel)$rows=od_all($conn,"SELECT * FROM ($innerSql) z$colWhere ORDER BY z.ops_status_datetime DESC,z.id DESC,z.source_type LIMIT $offset,$limit",$outerTypes,$outerParams);}catch(Throwable $e){$error=$e->getMessage();$exportExcel=false;}
/* Excel-compatible CSV: export all filtered rows, in batches, without changing page pagination. */
if($exportExcel){
    $exportSql=($type==='ready_inscan')
        ? "SELECT * FROM ({$unionSql}) z{$readyColWhere} ORDER BY z.initate_date DESC,z.id DESC"
        : "SELECT * FROM ({$innerSql}) z{$colWhere} ORDER BY z.ops_status_datetime DESC,z.id DESC,z.source_type";
    $exportTypes=($type==='ready_inscan')?$allTypes:$outerTypes;
    $exportParams=($type==='ready_inscan')?$allParams:$outerParams;
    // Avoid corrupting the download with buffered HTML or warning output.
    while(ob_get_level()>0)ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.preg_replace('/[^a-z0-9_-]/i','_',strtolower($view)).'_'.date('Ymd_His').'.csv"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    $headerWritten=false;
    for($batch=0;;$batch++){
        $batchSize=1000;$batchOffset=$batch*$batchSize;
        $exportRows=od_all($conn,$exportSql." LIMIT {$batchOffset},{$batchSize}",$exportTypes,$exportParams);
        if(!$headerWritten){
            if($type==='mismatch' && $exportRows){
                $preferred=array('request_id'=>'Request ID','customer_name'=>'Customer','branch_code'=>'Branch Code','asset_name'=>'Asset','expected_qty'=>'Expected Qty','verified_qty'=>'Verified Qty','expected_serial_no'=>'Expected Serial','verified_serial_no'=>'Verified Serial','mismatch_type'=>'Mismatch Type','mismatch_details'=>'Mismatch Details','created_at'=>'Date');
                $columns=array();foreach($preferred as $k=>$label)if(array_key_exists($k,$exportRows[0]))$columns[$k]=$label;
            }
            fputcsv($out,array_merge(array('Sr No'),array_values($columns)));
            $headerWritten=true;
        }
        foreach($exportRows as $i=>$record){
            $line=array($batchOffset+$i+1);
            foreach($columns as $key=>$label){
                $value=od_display($key,isset($record[$key])?$record[$key]:'');
                // Prevent spreadsheet formula injection from user-entered fields.
                if(preg_match('/^[\x00-\x20]*[=+@\-]/u',$value))$value="'".$value;
                $line[]=$value;
            }
            fputcsv($out,$line);
        }
        if(count($exportRows)<$batchSize)break;
        fflush($out);
    }
    fclose($out);exit;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title><?php echo od_h($title);?></title><?php include "adminscripts.php";?>
<style>.table td,.table th{padding:.30rem!important;font-size:12px;vertical-align:middle}.table thead th{white-space:nowrap}.form-control-sm,.btn-sm{font-size:11px}.pagination-container{padding:10px;background:#f8f9fa;border-top:1px solid #dee2e6}.search-label{font-size:11px;font-weight:600;margin-bottom:2px}.filter-box{min-width:125px}.od-filter-row th{min-width:125px;padding:4px!important}.od-column-filter{min-width:105px;width:100%;font-size:11px!important}.table-responsive{overflow-x:auto}</style>
</head><body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="operation_dashboard.php";$mainTitle="Operation Dashboard";$subTitleLink="";$subTitle=$title;

include "operation_breadcrumb.php";?>
<?php if(!empty($_SESSION['inscan_action_message'])): ?><div class="alert alert-success"><?php echo od_h($_SESSION['inscan_action_message']);unset($_SESSION['inscan_action_message']);?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><?=od_h($error)?></div><?php endif;?><div class="card mb-3"><div class="card-header"><i class="fa fa-list"></i> <?php echo od_h($title);?> <span class="badge badge-primary"><?php echo number_format($total);?></span></div><div class="card-body">


<form id="searchForm" method="get" action="">
<input type="hidden" name="view" value="<?php echo od_h($view);?>">
<?php foreach($filters as $filterKey=>$filterValue): if($filterValue==='')continue; ?>
<input type="hidden" name="<?php echo od_h($filterKey);?>" value="<?php echo od_h($filterValue);?>">
<?php endforeach; ?>
<input type="hidden" name="page" value="1">
</form>
<div class="mb-3 text-right"><button type="button" class="btn btn-outline-secondary btn-sm mr-2" onclick="clearColumnFilters()"><i class="fa fa-eraser"></i> Clear Filters</button><a class="btn btn-success btn-sm" href="?<?php echo od_h(http_build_query(array_merge($_GET,array('export'=>'excel','page'=>1))));?>"><i class="fa fa-file-excel-o"></i> Export to Excel (All Filtered Records)</a></div>
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead class="thead-light"><tr><th>#</th><?php foreach($columns as $v):?><th><?php echo od_h($v);?></th><?php endforeach;?><?php if(false):?><th>Action</th><?php endif;?></tr>
<tr class="od-filter-row"><th></th><?php foreach($columns as $k=>$v):?><th>
<?php if(od_is_datetime($k)):?>
<input form="searchForm" type="date" name="col[<?php echo od_h($k);?>]" value="<?php echo od_h(isset($columnFilters[$k])?$columnFilters[$k]:'');?>" class="form-control form-control-sm od-column-filter" onchange="autoSearch()" aria-label="Filter <?php echo od_h($v);?>">
<?php else:?>
<input form="searchForm" type="search" name="col[<?php echo od_h($k);?>]" value="<?php echo od_h(isset($columnFilters[$k])?$columnFilters[$k]:'');?>" class="form-control form-control-sm od-column-filter" placeholder="Search <?php echo od_h($v);?>" oninput="autoSearch()" aria-label="Filter <?php echo od_h($v);?>">
<?php endif;?></th><?php endforeach;?><?php if(false):?><th></th><?php endif;?></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="<?php echo count($columns)+1+(false?1:0);?>" class="text-center text-muted">No records found.</td></tr><?php else:$sr=$offset+1;foreach($rows as $r):?><tr><td><?php echo $sr++;?></td>
<?php foreach($columns as $k=>$v):?><td nowrap>
<?php if($k==='awb_no'&&isset($r['id'])):?>
<?php if(isset($r['source_type']) && $r['source_type']==='lp'):?>
<strong><?php echo od_h($r[$k]);?></strong>
<?php else:?>
<a target="_blank" href="view_movement_details_data.php?hdnId=<?php echo (int)(($type==='inscan' && isset($r['movement_id']))?$r['movement_id']:$r['id']);?>"><?php echo od_h($r[$k]);?></a>
<?php endif;?>
<?php elseif($k==='request_id' && $type==='pickup' && isset($r['id']) && in_array($view,array('pickup_assigned','pickup_open'),true)):?>
<?php
$pickupUrl=($view==='pickup_assigned')
    ? 'operation_pickup_entry_verification.php?view_id='.(int)$r['id']
    : 'operation_pickup_request_list.php?view_id='.(int)$r['id'].'&amp;page=1';
?>
<a href="<?php echo $pickupUrl;?>" target="_blank" rel="noopener noreferrer"><strong><?php echo od_h($r[$k]);?></strong></a>
<?php elseif($k==='manifest_no'&&isset($r['id'])):?>
<a target="_blank" href="operation_manifest_view.php?id=<?php echo (int)$r['id'];?>"><strong><?php echo od_h($r[$k]);?></strong></a>
<?php else: echo od_h(od_display($k,isset($r[$k])?$r[$k]:'')); endif;?>
</td><?php endforeach;?>
</tr><?php endforeach;endif;?></tbody></table></div>

<div class="pagination-container d-flex justify-content-between align-items-center"><div><?php if($total):?>Showing <?php echo $offset+1;?> to <?php echo min($offset+$limit,$total);?> of <?php echo $total;?> entries<?php else:?>Showing 0 entries<?php endif;?></div>
<nav><ul class="pagination mb-0">
<li class="page-item <?php echo $page<=1?'disabled':'';?>"><a class="page-link" href="?<?php echo od_h(http_build_query(array_merge(array_diff_key($_GET,array('export'=>1)),array('page'=>max(1,$page-1)))));?>">Previous</a></li>
<?php $start=max(1,min($page-4,$pages-9));$end=min($pages,$start+9);for($i=$start;$i<=$end;$i++):?><li class="page-item <?php echo $page===$i?'active':'';?>"><a class="page-link" href="?<?php echo od_h(http_build_query(array_merge(array_diff_key($_GET,array('export'=>1)),array('page'=>$i))));?>"><?php echo $i;?></a></li><?php endfor;?>
<li class="page-item <?php echo $page>=$pages?'disabled':'';?>"><a class="page-link" href="?<?php echo od_h(http_build_query(array_merge(array_diff_key($_GET,array('export'=>1)),array('page'=>min($pages,$page+1)))));?>">Next</a></li>
</ul></nav></div>
</div></div></div></div>
<?php include "adminfooter.php";?><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div>
<script>
let odTimer;
function autoSearch(){
 clearTimeout(odTimer);
 odTimer=setTimeout(function(){
   var form=document.getElementById('searchForm');
   if(form){form.submit();}
 },650);
}
function clearColumnFilters(){
 clearTimeout(odTimer);
 document.querySelectorAll('.od-column-filter').forEach(function(el){el.value='';});
 document.getElementById('searchForm').submit();
}
</script>
</body></html>

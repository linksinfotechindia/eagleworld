<?php
include "db/mysql.php";
include "adminprotect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$user_clients=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';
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
$errors=[];$today=date('Y-m-d');$cards=[];$todayCards=[];$defs=ods_defs();$defs['other']=['Other Operation Status','fa-ellipsis-h','secondary',[]];
try{$sources=ods_sources($conn,$user_clients);foreach(['today'=>$today,'overall'=>''] as $scope=>$day){$group=[];foreach($defs as $key=>$def){$n=0;foreach($sources as $s)$n+=od_count($conn,'SELECT COUNT(*) c FROM '.od_qi($s['table']).' m WHERE '.ods_where($s,$key,$day));$group[$key]=[$def[0],$def[1],$def[2],$n];}if($scope==='today')$todayCards=$group;else $cards=$group;}}catch(Throwable $e){$errors[]=$e->getMessage();}
$lpPendingLimited=$user_clients!=='' && isset($sources[1]) && !isset($sources[1]['cols']['customer_id']) && !isset($sources[1]['cols']['client_id']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>Operation Dashboard</title><?php include "adminscripts.php";?>
<style>
 .od-card{position:relative;display:flex;flex-direction:column;justify-content:center;flex:1;color:#243247!important;text-decoration:none!important;border:1px solid #e1e7ef;border-radius:8px;padding:16px 58px 16px 16px;margin-bottom:15px;min-height:112px;box-shadow:0 2px 5px rgba(30,41,59,.05);transition:transform .18s,box-shadow .18s;overflow-wrap:anywhere}
.od-card:hover,.od-card:focus{transform:translateY(-2px);box-shadow:0 5px 14px rgba(30,41,59,.12)}
.od-count{font-size:30px;font-weight:700;line-height:34px}.od-title{font-size:13px;font-weight:600;margin-top:6px;line-height:1.4}.od-icon{position:absolute;right:15px;top:18px;font-size:24px;color:#64748b}
.od-primary{background:#f0f6ff}.od-info{background:#eff8fa}.od-warning{background:#fff8eb}.od-secondary{background:#f5f6f8}.od-danger{background:#fff2f2}.od-success{background:#eff9f2}.od-dark{background:#f2f4f8}
.od-primary .od-icon{color:#4776b5}.od-info .od-icon{color:#39818e}.od-warning .od-icon{color:#a87825}.od-danger .od-icon{color:#b65b60}.od-success .od-icon{color:#41845b}
.od-grid>[class*="col-"]{display:flex}
.quick-actions .btn{margin-right:5px;margin-bottom:5px}
</style></head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="Operation Dashboard";
include "operation_breadcrumb.php";?>

<!-- Quick buttons intentionally immediately below breadcrumb -->
<div class="quick-actions mb-3">
<a href="operation_pickup_request.php" class="btn btn-primary"><i class="fa fa-plus"></i> Pickup Request</a>
<a href="operation_pickup_entry_verification.php" class="btn btn-info"><i class="fa fa-check"></i> Pickup Verification</a>
<a href="operation_inscan.php" class="btn btn-success"><i class="fa fa-barcode"></i> In-Scan</a>
<a href="operation_manifest.php" class="btn btn-dark"><i class="fa fa-list-alt"></i> Create Manifest</a>
</div>


<?php if($lpPendingLimited):?><div class="alert alert-info">All counts exclude LP records for customer-restricted users because the LP customer mapping is unavailable.</div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><?php echo od_h(implode(' | ',$errors));?></div><?php endif;?>
<?php foreach(array('today'=>$todayCards,'overall'=>$cards) as $scope=>$group):?>
<div class="card mb-3"><div class="card-header"><i class="fa fa-dashboard"></i> <?php echo $scope==='today'?"Today's Operations - ".date('d M Y',strtotime($today)):'Overall Operations';?></div><div class="card-body">
<div class="row od-grid">
<?php foreach($group as $key=>$c): $linked=true;?>
<div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12">
<?php if($linked):?><a target="_blank" class="od-card od-<?php echo od_h($c[2]);?>" href="operation_dashboard_records.php?<?php echo od_h(http_build_query(['view'=>$key,'day'=>$scope==='today'?$today:'']));?>"><?php else:?><div class="od-card od-<?php echo od_h($c[2]);?>"><?php endif;?>
<div class="od-count"><?php echo $c[3]===null?'N/A':number_format($c[3]);?></div><div class="od-title"><?php echo od_h($c[0]);?></div><i class="fa <?php echo od_h($c[1]);?> od-icon"></i>
<?php if($linked):?></a><?php else:?></div><?php endif;?></div>
<?php endforeach;?>
</div>
<div class="alert alert-light border mb-0"><i class="fa fa-info-circle"></i> Click any count to open matching movement records. Today uses the operation status datetime (pending uses initiation date).</div>
</div></div><?php endforeach;?></div></div>
<?php include "adminfooter.php";?><a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div>
</body></html>

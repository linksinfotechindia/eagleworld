<?php
include "db/mysql.php"; include "adminprotect.php";
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');
function ot_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function ot_dt($v){if(!$v || substr($v,0,10)==='0000-00-00')return '-';$t=strtotime($v);return $t===false?ot_h($v):date('d-M-Y h:i A',$t);}
function ot_all($c,$sql,$types='', $args=[]){$s=$c->prepare($sql);if($types!=='')$s->bind_param($types,...$args);$s->execute();$r=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $r;}
function ot_fail($msg,$code=400){http_response_code($code);exit(ot_h($msg));}
if(in_array((string)($_SESSION['itype']??''),['3','5'],true))ot_fail('Access denied.',403);
$source=strtoupper(trim((string)($_GET['source']??'')));$id=(int)($_GET['id']??0);$awb=trim((string)($_GET['awb']??''));
if($source!==''&&!in_array($source,['MOVEMENT','LP'],true))ot_fail('Invalid movement source.');
if($id<1 && $awb==='')ot_fail('Invalid movement reference.');
if($source==='' && $awb==='')ot_fail('Specify movement source or AWB.');
$tables=['MOVEMENT'=>'tbl_movement_details','LP'=>'lp_cartridge_movements'];$matches=[];$events=[];$warning='';
$restricted=trim((string)($_SESSION['user_clients']??''));$ids=array_filter(array_map('intval',explode(',',$restricted)));
try{
foreach($tables as $key=>$table){
 if($source!=='' && $source!==$key)continue;
 $cols=array_column(ot_all($conn,'SELECT column_name FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=?','s',[$table]),'column_name');
 if(!$cols)continue;
 $where=[];$types='';$args=[];
 if($id>0){$where[]='id=?';$types.='i';$args[]=$id;}
 if($awb!==''){$where[]='awb_no=?';$types.='s';$args[]=$awb;}
 if($restricted!==''){$client=in_array('customer_id',$cols,true)?'customer_id':(in_array('client_id',$cols,true)?'client_id':'');if(!$client||!$ids)continue;$where[]="`$client` IN (".implode(',',$ids).')';}
 foreach(ot_all($conn,"SELECT * FROM `$table` WHERE ".implode(' AND ',$where).' LIMIT 2',$types,$args) as $row)$matches[]=[$key,$table,$row];
}
if(count($matches)!==1)ot_fail(count($matches)?'Multiple movements match this AWB. Open the specific movement from Movement Tracking.':'Movement not found or access denied.',count($matches)?409:404);
[$source,$table,$movement]=$matches[0];$id=(int)$movement['id'];$awb=(string)$movement['awb_no'];
$currentStatus=$movement['operation_status']??'';$currentDate=$movement['ops_status_datetime']??'';$currentBy=$movement['ops_status_by']??'';
$customer=$source==='LP'?'LP Cartridge Pvt. Ltd.':($movement['customer_name']??'');$from=$source==='LP'?($movement['company_name']??''):($movement['pickup_from_branch_name']??'');$to=$source==='LP'?trim(($movement['city']??'').' '.($movement['state']??'')):($movement['to_branch_name']??'');
$entry=$source==='LP'?($movement['entry_date']??''):($movement['initate_date']??'');
if($source==='MOVEMENT' && strlen($entry)===10 && !empty($movement['initiate_time']))$entry.=' '.$movement['initiate_time'];
if($entry && substr($entry,0,10)!=='0000-00-00')$events[]=['title'=>'Movement Entry','dt'=>$entry,'status'=>'Movement Received','old'=>'','remark'=>'','by'=>$source==='LP'?($movement['uploaded_by']??''):($movement['inititated_by']??''),'icon'=>'fa-plus-circle','action'=>'ENTRY','ref'=>'','vendor'=>'','seq'=>0];
try{
$trails=ot_all($conn,'SELECT * FROM operation_status_trails WHERE movement_source=? AND movement_id=? AND awb_no=? ORDER BY added_date,id','sis',[$table,$id,$awb]);
foreach($trails as $r){$action=strtoupper((string)$r['action_type']);$icons=['EDIT'=>'fa-edit','DELETE'=>'fa-trash','REMOVE'=>'fa-minus-circle','VERIFY'=>'fa-check-circle','ASSIGN'=>'fa-user','GENERATE'=>'fa-file-text-o','MISMATCH'=>'fa-exclamation-triangle','RTO'=>'fa-undo'];$events[]=['title'=>$r['operation_stage'],'dt'=>$r['added_date'],'status'=>$r['new_status'],'old'=>$r['old_status'],'remark'=>$r['remark'],'by'=>$r['added_by'],'icon'=>$icons[$action]??'fa-circle','action'=>$action,'ref'=>trim(($r['reference_table']??'').' #'.($r['reference_id']??'')),'vendor'=>$r['vendor_id'],'seq'=>(int)$r['id']];}
if(!$trails)$warning='No operation audit trails recorded for this movement. Historical actions before logging was introduced may be missing.';
}catch(Throwable $e){$warning='Operation trails could not be loaded. Check the operation_status_trails table and schema.';error_log($e->getMessage());}
usort($events,function($a,$b){return (strtotime($a['dt'])<=>strtotime($b['dt']))?:($a['seq']<=>$b['seq']);});
}catch(Throwable $e){error_log($e->getMessage());ot_fail('Unable to load movement timeline. Check database configuration.',500);}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Operation Timeline - <?php echo ot_h($awb);?></title><?php include "adminscripts.php";?><style>
.timeline-wrap{max-width:1250px;margin:auto}.summary-card{border:0;box-shadow:0 2px 12px rgba(0,0,0,.08)}.summary-label{font-size:11px;color:#6c757d;text-transform:uppercase;font-weight:700}.summary-value{font-size:13px;font-weight:600}.current-status{background:#eaf3ff;border-left:4px solid #007bff;padding:12px 15px;border-radius:5px}.timeline{position:relative;margin:25px 0 0 22px;padding-left:35px;border-left:3px solid #dce5ef}.timeline-item{position:relative;margin-bottom:24px}.timeline-dot{position:absolute;left:-50px;top:0;width:30px;height:30px;border-radius:50%;background:#fff;border:3px solid #007bff;text-align:center;line-height:24px;color:#007bff}.timeline-box{background:#fff;border:1px solid #e1e7ef;border-radius:8px;padding:12px 15px;box-shadow:0 2px 6px rgba(0,0,0,.04)}.timeline-title{font-weight:700;font-size:14px}.timeline-date{font-size:11px;color:#6c757d}.timeline-status{font-size:13px;color:#17345f;font-weight:600;margin-top:4px}.timeline-meta{font-size:11px;color:#777;margin-top:5px}
</style></head><body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?><div class="content-wrapper"><div class="container-fluid timeline-wrap">
<div class="card summary-card mb-3"><div class="card-header"><i class="fa fa-history"></i> Operation Timeline - <strong><?php echo ot_h($awb);?></strong></div><div class="card-body"><div class="row"><div class="col-md-3 mb-2"><div class="summary-label">Customer</div><div class="summary-value"><?php echo ot_h($customer);?></div></div><div class="col-md-3 mb-2"><div class="summary-label">From</div><div class="summary-value"><?php echo ot_h($from);?></div></div><div class="col-md-3 mb-2"><div class="summary-label">To</div><div class="summary-value"><?php echo ot_h($to);?></div></div><div class="col-md-3 mb-2"><div class="summary-label">Source</div><div class="summary-value"><?php echo ot_h($source);?></div></div></div><div class="current-status mt-2"><strong>Current Operation Status:</strong> <?php echo ot_h($currentStatus?:'-');?> <span class="float-md-right"><i class="fa fa-clock-o"></i> <?php echo ot_dt($currentDate);?></span><div class="mt-2">Updated by: <?php echo ot_h($currentBy?:'-');?></div></div></div></div>
<div class="card summary-card"><div class="card-body"><h6><i class="fa fa-road"></i> Operation Activity Timeline</h6><?php if($warning):?><div class="alert alert-warning"><?php echo ot_h($warning);?></div><?php endif;?><div class="timeline"><?php if(!$events):?><div class="text-muted">No operation activity found for this AWB.</div><?php else:foreach($events as $e):?><div class="timeline-item"><div class="timeline-dot"><i class="fa <?php echo ot_h($e['icon']);?>"></i></div><div class="timeline-box"><div class="d-flex justify-content-between flex-wrap"><div class="timeline-title"><?php echo ot_h($e['title']);?> <span class="badge badge-light"><?php echo ot_h($e['action']);?></span></div><div class="timeline-date"><?php echo ot_dt($e['dt']);?></div></div><div class="table-responsive mt-2"><table class="table table-bordered table-sm mb-0" style="font-size:12px"><tbody><tr><th>Previous Status</th><td><?php echo ot_h($e['old']?:'-');?></td><th>New Status</th><td><?php echo ot_h($e['status']?:'-');?></td></tr><tr><th>Employee ID</th><td><?php echo ot_h($e['by']?:'-');?></td><th>Reference</th><td><?php echo ot_h($e['ref']?:'-');?></td></tr><?php if($e['vendor']):?><tr><th>Vendor ID</th><td colspan="3"><?php echo ot_h($e['vendor']);?></td></tr><?php endif;?><?php if($e['remark']):?><tr><th>Remark</th><td colspan="3" style="white-space:pre-wrap;overflow-wrap:anywhere"><?php echo ot_h($e['remark']);?></td></tr><?php endif;?></tbody></table></div></div></div><?php endforeach;endif;?></div></div></div>
</div></div><?php include "adminfooter.php";?><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div></body></html>

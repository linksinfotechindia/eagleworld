<?php require 'operation_outbound_common.php';
$statuses=['Pending','Resolve','Followup','Compain Raised','Closed','In Progress'];
if(empty($_SESSION['cs_token']))$_SESSION['cs_token']=bin2hex(random_bytes(32));
$awb=trim($_GET['awb']??'');$error='';$detail=($_GET['view']??'')==='detail'||$_SERVER['REQUEST_METHOD']==='POST';
if($_SERVER['REQUEST_METHOD']==='POST'){
$awb=trim($_POST['awb']??'');$status=$_POST['status']??'';$remark=trim($_POST['remark']??'');$date=$_POST['feedback_date']??'';$complaint=trim($_POST['complaint_id']??'');$actor=ob_actor();
if(!hash_equals($_SESSION['cs_token'],$_POST['token']??''))$error='Invalid session token.';
elseif(!$actor)$error='Login user ID not found. Configure ob_actor() with your authenticated session key.';
elseif(!in_array($status,$statuses,true)||!$remark||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||!($dt=DateTime::createFromFormat('!Y-m-d',$date))||$dt->format('Y-m-d')!==$date||($status==='Compain Raised'&&!$complaint)||strlen($complaint)>150)$error='Enter valid status, date, remark and complaint ID when required.';
elseif(!obr_one($conn,'SELECT mi.id FROM operation_manifest_items mi JOIN operation_manifest mh ON mh.id=mi.manifest_id WHERE mi.awb_no=? LIMIT 1','s',[$awb]))$error='AWB not found in outbound.';
else{$st=mysqli_prepare($conn,'INSERT INTO operation_cs_trails (awb_no,status,remark,feedback_date,complaint_id,saved_by) VALUES (?,?,?,?,?,?)');if($status!=='Compain Raised')$complaint=null;mysqli_stmt_bind_param($st,'ssssss',$awb,$status,$remark,$date,$complaint,$actor);mysqli_stmt_execute($st);header('Location: operation_cs_feedback.php?view=detail&awb='.urlencode($awb).'&saved=1');exit;}}
$filter=trim($_GET['status']??'');$where=['1=1'];$types='';$params=[];obr_addlike($where,$types,$params,'mi.awb_no',$awb);if(in_array($filter,$statuses,true)){$where[]="COALESCE(t.status,'Pending')=?";$types.='s';$params[]=$filter;}
$sql=" FROM operation_manifest_items mi JOIN operation_manifest mh ON mh.id=mi.manifest_id JOIN (SELECT MAX(i.id) id FROM operation_manifest_items i JOIN operation_manifest h ON h.id=i.manifest_id WHERE i.awb_no IS NOT NULL AND i.awb_no<>'' GROUP BY i.awb_no) latest ON latest.id=mi.id LEFT JOIN operation_cs_trails t ON t.id=(SELECT MAX(tt.id) FROM operation_cs_trails tt WHERE tt.awb_no=mi.awb_no) WHERE ".implode(' AND ',$where);
$total=0;$page=1;$rows=[];if(!$detail){$total=(int)obr_one($conn,'SELECT COUNT(*) c'.$sql,$types,$params)['c'];$page=max(1,min((int)($_GET['page']??1),max(1,ceil($total/50))));$offset=($page-1)*50;$rows=obr_all($conn,"SELECT mi.*,COALESCE(t.status,'Pending') cs_status,t.remark cs_remark,t.feedback_date,t.saved_by,t.saved_at,t.complaint_id".$sql." ORDER BY mi.id DESC LIMIT $offset,50",$types,$params);
}
$selected= $detail && $awb!=='' ? obr_one($conn,'SELECT mi.* FROM operation_manifest_items mi JOIN operation_manifest mh ON mh.id=mi.manifest_id WHERE mi.awb_no=? ORDER BY mi.id DESC LIMIT 1','s',[$awb]):null;
$trails=$selected?obr_all($conn,'SELECT * FROM operation_cs_trails WHERE awb_no=? ORDER BY id DESC','s',[$awb]):[];
if($detail){require __DIR__.'/operation_cs_feedback_window.php';exit;}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>CS Ops - Feedback</title>
<?php include "adminscripts.php";?>
<style>
.table td,.table th{padding:.32rem!important;font-size:11px;vertical-align:middle;white-space:nowrap}
.table thead th{background:#f1f3f5;position:sticky;top:0;z-index:2}
.search-label{font-size:11px;font-weight:600;margin-bottom:2px}
.form-control-sm,.btn-sm{font-size:11px}.report-wrap{max-height:65vh;overflow:auto;border:1px solid #dee2e6}
.total-row{font-weight:700;background:#f8f9fa}.pagination-container{padding:10px;background:#f8f9fa;border-top:1px solid #dee2e6}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="operation_dashboard.php";$mainTitle="Operation Dashboard";$subTitleLink="";$subTitle="CS Ops - Feedback";include "operation_breadcrumb.php";?>

<div class="card mb-3"><div class="card-header">CS Ops - Feedback <a class="float-right" href="operation_outbound_report.php">Outbound Report</a></div><div class="card-body"><?php if($error):?><div class="alert alert-danger"><?= obr_h($error) ?></div><?php elseif(isset($_GET['saved'])):?><div class="alert alert-success">Feedback saved.</div><?php endif;?><form method="get" class="form-inline mb-3"><input class="form-control mr-2" name="awb" placeholder="AWB No" value="<?= obr_h($awb) ?>"><select class="form-control mr-2" name="status"><option value="">All statuses</option><?php foreach($statuses as $s):?><option <?= $s===$filter?'selected':'' ?>><?= obr_h($s) ?></option><?php endforeach;?></select><button class="btn btn-primary">Search</button> <a class="btn btn-light" href="operation_cs_feedback.php">Reset</a></form>
<h5>Outbound AWBs (<?= $total ?>)</h5><div class="report-wrap"><table class="table table-bordered"><thead><tr><th>AWB No</th><th>Manifest No</th><th>Forwarding No</th><th>Courier</th><th>Destination</th><th>CS Status</th><th>Feedback Date</th><th>Remark</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach(['awb_no','manifest_no','forwarding_no','co_courier','destination','cs_status','feedback_date','cs_remark'] as $k):?><td><?= obr_h($r[$k]) ?></td><?php endforeach;?><td><a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="?view=detail&amp;awb=<?= urlencode($r['awb_no']) ?>">Feedback / Trails</a></td></tr><?php endforeach;?></tbody></table></div><p>Page <?= $page ?> of <?= max(1,ceil($total/50)) ?> <?php if($page>1):?><a href="?<?= obr_h(http_build_query(array_merge($_GET,['page'=>$page-1]))) ?>">Previous</a><?php endif;?> <?php if($page*50<$total):?><a href="?<?= obr_h(http_build_query(array_merge($_GET,['page'=>$page+1]))) ?>">Next</a><?php endif;?></p></div></div></div></div><script>const s=document.getElementById('csstatus');if(s){const update=()=>{const on=s.value==='Compain Raised';document.getElementById('complaintwrap').hidden=!on;document.getElementById('complaint').required=on;};s.addEventListener('change',update);update();}</script><?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?><?php include "bottomscript.php";?>
</div>
</body></html>

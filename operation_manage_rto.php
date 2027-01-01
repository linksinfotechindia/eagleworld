<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
if($employee_id==='')$employee_id=isset($_SESSION['username'])?trim((string)$_SESSION['username']):'0';
if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));

$pageheading='Manage RTO';
$errors=array();
$search=trim((string)($_GET['awb']??($_POST['awb']??'')));
$records=array();

function rto_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function rto_bind($s,$t,&$v){$p=array($t);foreach($v as &$x)$p[]=&$x;return call_user_func_array(array($s,'bind_param'),$p);}
function rto_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q); if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;rto_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);return $a;
}
function rto_one($c,$q,$t='',$p=array()){$a=rto_all($c,$q,$t,$p);return $a?$a[0]:null;}
function rto_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;rto_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$n=mysqli_stmt_affected_rows($s);mysqli_stmt_close($s);return $n;
}
function rto_table($c,$t){
    $r=rto_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));
    return $r&&(int)$r['c']>0;
}
function rto_cols($c,$t){
    $a=array();foreach(rto_all($c,"SHOW COLUMNS FROM `".str_replace('`','``',$t)."`") as $r)$a[$r['Field']]=1;return $a;
}

if(!rto_table($conn,'operation_rto')){
    $errors[]='operation_rto table not found. Run the supplied operation_rto.sql once.';
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['make_rto']) && !$errors){
    try{
        $token=trim((string)($_POST['csrf_token']??''));
        if(!$token||!hash_equals($_SESSION['csrf_token'],$token))throw new Exception('Invalid or expired form request.');

        $manifestItemId=(int)($_POST['manifest_item_id']??0);
        $reason=trim((string)($_POST['rto_reason']??''));
        if($manifestItemId<=0)throw new Exception('Invalid manifest AWB record.');
        if($reason==='')throw new Exception('RTO Reason is required.');

        mysqli_begin_transaction($conn);

        $row=rto_one($conn,
            "SELECT mi.*,m.vendor_id AS header_vendor_id,m.co_courier AS header_co_courier,
                    m.shipping_mode AS header_shipping_mode,m.manifest_date AS header_manifest_date,
                    m.generated_by,m.generated_datetime
             FROM operation_manifest_items mi
             INNER JOIN operation_manifest m ON m.id=mi.manifest_id
             WHERE mi.id=? FOR UPDATE",
            'i',array($manifestItemId));
        if(!$row)throw new Exception('Manifest AWB record not found. It may already have been RTO.');

        $already=rto_one($conn,"SELECT id FROM operation_rto WHERE manifest_item_id=? LIMIT 1",'i',array($manifestItemId));
        if($already)throw new Exception('This manifest record is already marked RTO.');

        $movementId=(int)($row['movement_id']??0);
        $inscanItemId=(int)($row['inscan_item_id']??0);
        $awb=trim((string)$row['awb_no']);

        $sourceTable='tbl_movement_details';
        $movementSnapshot=array();

        if($movementId>0){
            $normal=rto_one($conn,"SELECT * FROM tbl_movement_details WHERE id=? LIMIT 1",'i',array($movementId));
            if($normal){
                $movementSnapshot=$normal;
                rto_exec($conn,"UPDATE tbl_movement_details SET operation_status='Ready for Inscan' WHERE id=?",'i',array($movementId));
            }elseif(rto_table($conn,'lp_cartridge_movements')){
                $lp=rto_one($conn,"SELECT * FROM lp_cartridge_movements WHERE id=? LIMIT 1",'i',array($movementId));
                if($lp){
                    $sourceTable='lp_cartridge_movements';
                    $movementSnapshot=$lp;
                    $lpcols=rto_cols($conn,'lp_cartridge_movements');
                    $statusCol=isset($lpcols['operation_status'])?'operation_status':(isset($lpcols['movement_status'])?'movement_status':'');
                    if($statusCol==='')throw new Exception('LP movement table has no operation_status/movement_status column.');
                    rto_exec($conn,"UPDATE lp_cartridge_movements SET `".$statusCol."`='Ready for Inscan' WHERE id=?",'i',array($movementId));
                }
            }
        }
        if(!$movementSnapshot)throw new Exception('Source movement for this AWB could not be identified.');

        $inscanSnapshot=array();
        if($inscanItemId>0){
            $x=rto_one($conn,"SELECT * FROM operation_inscan_items WHERE id=? LIMIT 1",'i',array($inscanItemId));
            if($x)$inscanSnapshot=$x;
        }

        $manifestSnapshot=$row;
        $rtoNo='RTO/'.date('Ym').'/'.str_pad((string)$manifestItemId,6,'0',STR_PAD_LEFT);

        rto_exec($conn,
            "INSERT INTO operation_rto
            (rto_no,awb_no,movement_id,source_table,manifest_id,manifest_item_id,manifest_no,inscan_item_id,
             manifest_date,forwarding_no,vendor_id,co_courier,destination,quantity,actual_weight,
             length_cm,width_cm,height_cm,volumetric_weight,mode,manifest_remark,rto_reason,
             manifest_snapshot,inscan_snapshot,movement_snapshot,previous_status,rto_status,created_by,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'RTO - Ready for Inscan',?,NOW())",
            'ssisiisissssssidddddsssssss',
            array(
                $rtoNo,$awb,$movementId,$sourceTable,(int)$row['manifest_id'],$manifestItemId,
                (string)$row['manifest_no'],$inscanItemId,(string)$row['manifest_date'],
                (string)$row['forwarding_no'],(string)($row['header_vendor_id']??''),
                (string)$row['co_courier'],(string)$row['destination'],(int)$row['quantity'],
                (float)$row['actual_weight'],(float)$row['length_cm'],(float)$row['width_cm'],
                (float)$row['height_cm'],(float)$row['volumetric_weight'],(string)$row['mode'],
                (string)$row['remark'],$reason,
                json_encode($manifestSnapshot,JSON_UNESCAPED_UNICODE),
                json_encode($inscanSnapshot,JSON_UNESCAPED_UNICODE),
                json_encode($movementSnapshot,JSON_UNESCAPED_UNICODE),
                (string)($movementSnapshot['operation_status']??($movementSnapshot['movement_status']??'')),
                $employee_id
            ));

        /* Remove active manifest assignment so the same movement can be In-Scanned again.
           History is preserved completely in operation_rto above. */
        rto_exec($conn,"DELETE FROM operation_manifest_items WHERE id=?",'i',array($manifestItemId));

        /* Existing In-Scan row must also be removed, otherwise operation_inscan.php rejects
           the AWB as already In-Scanned. Its previous details are preserved in operation_rto. */
        if($inscanItemId>0){
            rto_exec($conn,"DELETE FROM operation_inscan_items WHERE id=?",'i',array($inscanItemId));
        }

        if(rto_table($conn,'operation_manifest_trails')){
            rto_exec($conn,
                "INSERT INTO operation_manifest_trails
                (manifest_id,manifest_no,action_type,old_values,new_values,remark,action_by,action_date)
                VALUES (?,?,?,?,?,?,?,NOW())",
                'issssss',array((int)$row['manifest_id'],(string)$row['manifest_no'],'RTO',
                json_encode($manifestSnapshot,JSON_UNESCAPED_UNICODE),
                json_encode(array('operation_status'=>'Ready for Inscan'),JSON_UNESCAPED_UNICODE),
                $reason,$employee_id));
        }

        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='AWB '.$awb.' marked RTO and moved to Ready for Inscan.';
        header('Location: operation_manage_rto.php?awb='.urlencode($awb));exit;
    }catch(Throwable $e){
        @mysqli_rollback($conn);$errors[]=$e->getMessage();
    }
}

if($search!=='' && !$errors){
    try{
        $records=rto_all($conn,
            "SELECT mi.*,m.vendor_id,m.co_courier AS manifest_co_courier,m.shipping_mode,
                    m.generated_datetime,m.generated_by
             FROM operation_manifest_items mi
             INNER JOIN operation_manifest m ON m.id=mi.manifest_id
             WHERE TRIM(mi.awb_no)=TRIM(?)
             ORDER BY mi.id DESC",
            's',array($search));
        if(!$records)$errors[]='No manifested record found for AWB No. '.$search.'.';
    }catch(Throwable $e){$errors[]=$e->getMessage();}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>Manage RTO</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #dc3545;margin:10px 0 15px}
.rto-card{background:#fff;border:1px solid #ddd;border-radius:5px;margin-bottom:20px}
.rto-card .card-header{padding:12px 15px;background:#f7f7f7;border-bottom:1px solid #ddd}
.rto-card .card-body{padding:15px}
.table th,.table td{font-size:12px;vertical-align:middle;white-space:nowrap}
.reason-box{min-width:260px}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
<h3><i class="fa fa-undo"></i> Manage RTO</h3>
<a href="operation_dashboard.php" class="btn btn-secondary">Back</a>
</div>

<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo rto_h($_SESSION['msg']);unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo rto_h($e);?></li><?php endforeach;?></ul></div><?php endif;?>

<div class="rto-card">
<div class="card-header"><strong>Search Manifested AWB</strong></div>
<div class="card-body">
<form method="get" class="row align-items-end">
<div class="col-md-8 form-group">
<label><strong>AWB No.</strong></label>
<input type="text" name="awb" class="form-control" value="<?php echo rto_h($search);?>" placeholder="Scan / enter manifested AWB number" autocomplete="off" autofocus required>
</div>
<div class="col-md-3 form-group"><button class="btn btn-primary btn-block"><i class="fa fa-search"></i> Search AWB</button></div>
</form>
</div>
</div>

<?php if($records):?>
<div class="section-heading">Manifest Record</div>
<?php foreach($records as $r):?>
<div class="rto-card">
<div class="card-header">
<strong>AWB: <?php echo rto_h($r['awb_no']);?></strong>
<span class="badge badge-primary ml-2">Manifest: <?php echo rto_h($r['manifest_no']);?></span>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-bordered">
<thead class="thead-light"><tr>
<th>Manifest Date</th><th>Forwarding No.</th><th>Through Vendor</th><th>Destination</th>
<th>Qty</th><th>Actual Wt.</th><th>L</th><th>W</th><th>H</th><th>Vol. Wt.</th><th>Mode</th><th>Remark</th>
</tr></thead>
<tbody><tr>
<td><?php echo rto_h($r['manifest_date']);?></td>
<td><?php echo rto_h($r['forwarding_no']);?></td>
<td><?php echo rto_h($r['co_courier']);?></td>
<td><?php echo rto_h($r['destination']);?></td>
<td><?php echo rto_h($r['quantity']);?></td>
<td><?php echo rto_h($r['actual_weight']);?></td>
<td><?php echo rto_h($r['length_cm']);?></td><td><?php echo rto_h($r['width_cm']);?></td><td><?php echo rto_h($r['height_cm']);?></td>
<td><?php echo rto_h($r['volumetric_weight']);?></td>
<td><?php echo rto_h($r['mode']);?></td>
<td><?php echo rto_h($r['remark']);?></td>
</tr></tbody></table>
</div>

<form method="post" onsubmit="return confirm('Make AWB <?php echo rto_h($r['awb_no']);?> RTO and move it back to Ready for Inscan?');">
<input type="hidden" name="csrf_token" value="<?php echo rto_h($_SESSION['csrf_token']);?>">
<input type="hidden" name="awb" value="<?php echo rto_h($search);?>">
<input type="hidden" name="manifest_item_id" value="<?php echo (int)$r['id'];?>">
<div class="row align-items-end">
<div class="col-md-9 form-group">
<label><strong>RTO Reason <span class="text-danger">*</span></strong></label>
<textarea name="rto_reason" class="form-control reason-box" rows="2" maxlength="500" placeholder="Enter reason for RTO" required></textarea>
</div>
<div class="col-md-3 form-group">
<button type="submit" name="make_rto" value="1" class="btn btn-danger btn-block"><i class="fa fa-undo"></i> Make RTO</button>
</div>
</div>
</form>
</div>
</div>
<?php endforeach;?>
<?php endif;?>

</div></div>
<?php include "adminfooter.php";?>
</body>
</html>

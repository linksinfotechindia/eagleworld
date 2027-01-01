<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set("Asia/Kolkata");

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
if($employee_id==='')$employee_id=isset($_SESSION['username'])?trim((string)$_SESSION['username']):'0';

if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));

$pageheading='Verify Manifest';
$errors=array();

function mv_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

function mv_bind($stmt,$types,&$params){
    if($types==='')return;
    $bind=array($types);
    foreach($params as &$v)$bind[]=&$v;
    call_user_func_array(array($stmt,'bind_param'),$bind);
}

function mv_all($conn,$sql,$types='',$params=array()){
    $stmt=mysqli_prepare($conn,$sql);
    if(!$stmt)throw new Exception(mysqli_error($conn));
    if($types!==''){
        $p=$params;
        mv_bind($stmt,$types,$p);
    }
    mysqli_stmt_execute($stmt);
    $res=mysqli_stmt_get_result($stmt);
    $rows=array();
    if($res){
        while($row=mysqli_fetch_assoc($res))$rows[]=$row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function mv_one($conn,$sql,$types='',$params=array()){
    $rows=mv_all($conn,$sql,$types,$params);
    return $rows?$rows[0]:null;
}

function mv_exec($conn,$sql,$types='',$params=array()){
    $stmt=mysqli_prepare($conn,$sql);
    if(!$stmt)throw new Exception(mysqli_error($conn));
    if($types!==''){
        $p=$params;
        mv_bind($stmt,$types,$p);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function mv_table($conn,$table){
    $row=mv_one(
        $conn,
        "SELECT COUNT(*) c
         FROM information_schema.tables
         WHERE table_schema=DATABASE() AND table_name=?",
        's',
        array($table)
    );
    return $row && (int)$row['c']>0;
}

function mv_column($conn,$table,$column){
    $row=mv_one(
        $conn,
        "SELECT COUNT(*) c
         FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",
        'ss',
        array($table,$column)
    );
    return $row && (int)$row['c']>0;
}

function mv_num($v,$dec=2){
    if($v==='' || $v===null)return '';
    return number_format((float)$v,$dec,'.','');
}

/* ---------------------------------------------------------
   Manifest ID
--------------------------------------------------------- */
$id=isset($_GET['id'])?(int)$_GET['id']:(isset($_POST['id'])?(int)$_POST['id']:0);

if($id<=0)die('Invalid Manifest ID.');

/*
 * Normally Edit / Verify button sends operation_manifest.id.
 * Fallback supports operation_manifest_items.id if passed accidentally.
 */
$manifest=mv_one($conn,"SELECT * FROM operation_manifest WHERE id=? LIMIT 1",'i',array($id));

if(!$manifest){
    $itemRef=mv_one($conn,"SELECT manifest_id FROM operation_manifest_items WHERE id=? LIMIT 1",'i',array($id));
    if($itemRef){
        $id=(int)$itemRef['manifest_id'];
        $manifest=mv_one($conn,"SELECT * FROM operation_manifest WHERE id=? LIMIT 1",'i',array($id));
    }
}

if(!$manifest)die('Manifest not found.');

/* ---------------------------------------------------------
   All AWB entries against Manifest
--------------------------------------------------------- */
$items=mv_all(
    $conn,
    "SELECT *
     FROM operation_manifest_items
     WHERE manifest_id=?
     ORDER BY id ASC",
    'i',
    array($id)
);

if(!$items)die('No AWB entries found for this manifest.');

usort($items, function($a, $b) {
    $cmp = strnatcasecmp(trim((string)$a['forwarding_no']), trim((string)$b['forwarding_no']));
    return $cmp !== 0 ? $cmp : ((int)$a['id'] <=> (int)$b['id']);
});

/* ---------------------------------------------------------
   Vendor/Courier display name
--------------------------------------------------------- */
$vendor_name='';
if(mv_table($conn,'vendor_master')){
    $vendor_id_col='';
    foreach(array('id','vendor_id') as $c){
        if(mv_column($conn,'vendor_master',$c)){$vendor_id_col=$c;break;}
    }

    $vendor_name_col='';
    foreach(array('vendor_name','vendorname','name') as $c){
        if(mv_column($conn,'vendor_master',$c)){$vendor_name_col=$c;break;}
    }

    if($vendor_id_col && $vendor_name_col && isset($manifest['vendor_id'])){
        $v=mv_one(
            $conn,
            "SELECT `{$vendor_name_col}` vendor_name
             FROM vendor_master
             WHERE `{$vendor_id_col}`=?
             LIMIT 1",
            's',
            array($manifest['vendor_id'])
        );
        if($v)$vendor_name=$v['vendor_name'];
    }
}

/* ---------------------------------------------------------
   Current verification state
--------------------------------------------------------- */
$verification_status=isset($manifest['verification_status'])?
    trim((string)$manifest['verification_status']):'Pending';

$is_verified=(strcasecmp($verification_status,'Verified')===0);

/* ---------------------------------------------------------
   Totals
--------------------------------------------------------- */
$total_qty=0;
$total_actual=0;
$total_vol=0;

foreach($items as $it){
    $total_qty+=(int)$it['quantity'];
    $total_actual+=(float)$it['actual_weight'];
    $total_vol+=(float)$it['volumetric_weight'];
}

/* ---------------------------------------------------------
   Verify Manifest
--------------------------------------------------------- */
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['verify_manifest'])){
    try{
        $csrf=isset($_POST['csrf_token'])?trim((string)$_POST['csrf_token']):'';

        if(!$csrf || !hash_equals($_SESSION['csrf_token'],$csrf)){
            throw new Exception('Invalid or expired form request.');
        }

        if($is_verified){
            throw new Exception('This manifest has already been verified.');
        }

        if(!isset($_POST['confirm_verify']) || $_POST['confirm_verify']!=='1'){
            throw new Exception('Please confirm that you have checked all manifest entries.');
        }

        $remark=isset($_POST['verification_remark'])?
            trim((string)$_POST['verification_remark']):'';

        if(!mv_column($conn,'operation_manifest','verification_status') ||
           !mv_column($conn,'operation_manifest','verified_by') ||
           !mv_column($conn,'operation_manifest','verified_date')){
            throw new Exception('Verification columns are missing in operation_manifest. Please run operation_manifest_audit.sql first.');
        }

        if(!mv_table($conn,'operation_manifest_trails')){
            throw new Exception('operation_manifest_trails table is missing. Please run operation_manifest_audit.sql first.');
        }

        if(!mv_table($conn,'operation_status_trails'))throw new Exception('Required operation_status_trails table is missing.');
        if($employee_id==='' || $employee_id==='0')throw new Exception('Employee session missing. Please log in again.');
        if(strlen($remark)>500)throw new Exception('Verification remark exceeds 500 bytes.');
        mysqli_begin_transaction($conn);

        /*
         * Lock current row before verifying so it cannot be verified twice
         * by two users at exactly the same time.
         */
        $current=mv_one(
            $conn,
            "SELECT *
             FROM operation_manifest
             WHERE id=?
             FOR UPDATE",
            'i',
            array($id)
        );

        if(!$current)throw new Exception('Manifest no longer exists.');

        if(strcasecmp(trim((string)$current['verification_status']),'Verified')===0){
            throw new Exception('This manifest has already been verified.');
        }

        $lockedItems=mv_all($conn,"SELECT * FROM operation_manifest_items WHERE manifest_id=? ORDER BY id FOR UPDATE",'i',array($id));
        if(!$lockedItems)throw new Exception('No active AWB entries found.');
        $reviewed=$items; usort($reviewed,function($a,$b){return (int)$a['id'] <=> (int)$b['id'];});
        if($reviewed!==$lockedItems)throw new Exception('Manifest items changed during verification. Reload and review again.');
        $now=date('Y-m-d H:i:s');
        $seen=array();
        foreach($lockedItems as $it){
            $mid=(int)$it['movement_id']; $awb=(string)$it['awb_no']; $matches=array();
            foreach(array('tbl_movement_details','lp_cartridge_movements') as $table){
                $r=mv_one($conn,"SELECT operation_status,ops_status_datetime FROM `$table` WHERE id=? AND awb_no=? FOR UPDATE",'is',array($mid,$awb));
                if($r)$matches[$table]=$r;
            }
            if(count($matches)!==1)throw new Exception('Cannot uniquely identify movement source for AWB '.$awb.' (movement ID '.$mid.').');
            $table=key($matches); $r=current($matches); $key=$table.':'.$mid;
            if(isset($seen[$key]))continue;
            $seen[$key]=true;
            $old=$r['operation_status']; $oldDate=$r['ops_status_datetime'];
            if(!$oldDate || substr($oldDate,0,10)==='0000-00-00')$oldDate=null;
            if(strcasecmp(trim((string)$old),'Manifest Created')!==0)throw new Exception('AWB '.$awb.' cannot be verified from status '.($old??'(empty)').'. Expected Manifest Created.');
            $new='Manifest Verified';
            mv_exec($conn,"UPDATE `$table` SET operation_status=?,ops_status_by=?,ops_status_datetime=? WHERE id=?",'sssi',array($new,$employee_id,$now,$mid));
            mv_exec($conn,"INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",'isssssssssiissss',array($mid,$awb,$table,'Manifest Verification','VERIFY',$old,$new,$oldDate,$now,'operation_manifest_items',(int)$it['id'],(int)$current['vendor_id'],$remark,$employee_id,$now,$_SERVER['REMOTE_ADDR']??null));
        }

        mv_exec(
            $conn,
            "UPDATE operation_manifest
             SET verification_status='Verified',
                 verified_by=?,
                 verified_date=?
             WHERE id=?",
            'ssi',
            array($employee_id,$now,$id)
        );

        $trail_old=array(
            'verification_status'=>$current['verification_status'],
            'verified_by'=>$current['verified_by']??'',
            'verified_date'=>$current['verified_date']??''
        );

        $trail_new=array(
            'verification_status'=>'Verified',
            'verified_by'=>$employee_id,
            'verified_date'=>$now,
            'total_awb'=>count($lockedItems)
        );

        mv_exec(
            $conn,
            "INSERT INTO operation_manifest_trails
             (manifest_id,manifest_no,action_type,old_values,new_values,remark,action_by,action_date)
             VALUES (?,?,?,?,?,?,?,?)",
            'isssssss',
            array(
                $id,
                $manifest['manifest_no'],
                'Verified',
                json_encode($trail_old,JSON_UNESCAPED_UNICODE),
                json_encode($trail_new,JSON_UNESCAPED_UNICODE),
                $remark,
                $employee_id,$now
            )
        );

        mysqli_commit($conn);

        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='Manifest '.$manifest['manifest_no'].' verified successfully.';

        header('Location: operation_dashboard_records.php?view=manifest_created');
        exit;

    }catch(Throwable $e){
        @mysqli_rollback($conn);
        $errors[]=$e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">

<title>Verify Manifest</title>

<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f9;font-family:Arial,sans-serif;color:#212529;font-size:14px}.page{max-width:1500px;margin:20px auto;padding:0 15px}.card{background:#fff;border:1px solid #ddd;border-radius:5px;margin-bottom:20px}.card-header{padding:12px 15px;border-bottom:1px solid #ddd;background:#f7f7f7}.card-body{padding:15px}.row{display:flex;flex-wrap:wrap;margin:0 -7px}.col-md-2,.col-md-3,.col-md-8,.col-lg-8{padding:0 7px}.col-md-2{width:16.66%}.col-md-3{width:25%}.col-md-8,.col-lg-8{width:66.66%}.form-group{margin-bottom:15px}.form-control{display:block;width:100%;padding:7px 9px;border:1px solid #ced4da;border-radius:4px;background:#fff}.btn{display:inline-block;padding:8px 13px;border:0;border-radius:4px;cursor:pointer;text-decoration:none}.btn-success{background:#28a745;color:#fff}.btn-secondary{background:#6c757d;color:#fff}.btn-warning{background:#ffc107;color:#212529}.btn-info{background:#17a2b8;color:#fff}.btn-primary{background:#007bff;color:#fff}.btn-lg{padding:10px 16px}.btn-block{width:100%}.alert{padding:10px 14px;border-radius:4px;margin-bottom:15px}.alert-danger{background:#f8d7da}.alert-success{background:#d4edda}.alert-warning{background:#fff3cd}.badge{padding:4px 7px;border-radius:4px}.badge-primary{background:#007bff;color:#fff}.badge-success{background:#28a745;color:#fff}.badge-warning{background:#ffc107}.table-wrap,.table-responsive{overflow-x:auto;width:100%}table.table{width:100%;border-collapse:collapse;background:#fff}.table th,.table td{border:1px solid #dee2e6;padding:7px;vertical-align:middle}.thead-light th{background:#e9ecef}.text-right{text-align:right}.d-flex{display:flex}.justify-content-between{justify-content:space-between}.align-items-center{align-items:center}.align-items-end{align-items:flex-end}.mt-3{margin-top:1rem}.mb-2{margin-bottom:.5rem}.ml-2{margin-left:.5rem}.mr-2{margin-right:.5rem}.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}.action-bar,.verify-action-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #ddd;padding:10px 0;z-index:5}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.topbar h2{margin:0}@media(max-width:900px){.col-md-2,.col-md-3,.col-md-8,.col-lg-8{width:100%}}
</style>

<style>
.section-heading{
    background:#f1f3f5;
    padding:10px 12px;
    font-weight:600;
    border-left:4px solid #28a745;
    margin:10px 0 15px;
}
.verify-table th,
.verify-table td{
    padding:5px!important;
    font-size:11px;
    vertical-align:middle;
    white-space:nowrap;
}
.verify-table .destination{
    min-width:170px;
    white-space:normal;
}
.verify-table .remark{
    min-width:150px;
    white-space:normal;
}
.summary-table th{
    width:180px;
    background:#f8f9fa;
}
.verify-status{
    font-size:13px;
}
.verify-action-bar{
    position:sticky;
    bottom:0;
    background:#fff;
    border-top:1px solid #ddd;
    padding:12px 0;
    z-index:5;
}
.readonly-note{
    font-size:12px;
}
</style>
</head>

<body><div class="page"><div class="topbar"><h2>Verify Manifest</h2><a class="btn btn-secondary" href="operation_dashboard_records.php?view=manifest_created">Back</a></div>



<div class="content-wrapper">
<div class="container-fluid">



<div class="card mb-3">

<div class="card-header">
<i class="fa fa-check-circle"></i>
<?php echo $pageheading;?>
&nbsp; - &nbsp;
<strong><?php echo mv_h($manifest['manifest_no']);?></strong>

<?php if($is_verified):?>
<span class="badge badge-success verify-status ml-2">
<i class="fa fa-check"></i> Verified
</span>
<?php else:?>
<span class="badge badge-warning verify-status ml-2">
Pending Verification
</span>
<?php endif;?>
</div>

<div class="card-body">

<?php if($errors):?>
<div class="alert alert-danger">
<ul class="mb-0">
<?php foreach($errors as $e):?>
<li><?php echo mv_h($e);?></li>
<?php endforeach;?>
</ul>
</div>
<?php endif;?>

<?php if($is_verified):?>
<div class="alert alert-success">
<i class="fa fa-check-circle"></i>
This manifest has already been verified.
<?php if(!empty($manifest['verified_by'])):?>
<strong>Verified By:</strong> <?php echo mv_h($manifest['verified_by']);?>
<?php endif;?>
<?php if(!empty($manifest['verified_date'])):?>
&nbsp; | &nbsp;
<strong>Verified Date:</strong>
<?php echo mv_h(date('d-m-Y H:i',strtotime($manifest['verified_date'])));?>
<?php endif;?>
</div>
<?php else:?>
<div class="alert alert-warning readonly-note">
<i class="fa fa-exclamation-triangle"></i>
Please review all AWB entries carefully. This page is for verification only.
To modify manifest details, use the <strong>Edit</strong> option before verification.
</div>
<?php endif;?>

<div class="section-heading">
<i class="fa fa-truck"></i> Manifest Details
</div>

<div class="row">
<div class="col-lg-8">
<table class="table table-bordered summary-table">
<tr>
<th>Manifest No.</th>
<td><strong><?php echo mv_h($manifest['manifest_no']);?></strong></td>
</tr>
<tr>
<th>Manifest Date</th>
<td>
<?php echo !empty($manifest['manifest_date'])?
mv_h(date('d-m-Y',strtotime($manifest['manifest_date']))):'';?>
</td>
</tr>
<tr>
<th>Vendor / Courier</th>
<td><?php echo mv_h($vendor_name!==''?$vendor_name:(isset($manifest['vendor_id'])?$manifest['vendor_id']:''));?></td>
</tr>
<tr>
<th>Through</th>
<td><?php echo mv_h(isset($manifest['co_courier'])?$manifest['co_courier']:'');?></td>
</tr>
<tr>
<th>Shipping Mode</th>
<td><?php echo mv_h(isset($manifest['shipping_mode'])?$manifest['shipping_mode']:'');?></td>
</tr>
<tr>
<th>Total AWB</th>
<td><strong><?php echo count($items);?></strong></td>
</tr>
<tr>
<th>Created By</th>
<td><?php echo mv_h(isset($manifest['added_by'])?$manifest['added_by']:'');?></td>
</tr>
<tr>
<th>Created Date</th>
<td>
<?php echo !empty($manifest['added_date'])?
mv_h(date('d-m-Y H:i',strtotime($manifest['added_date']))):'';?>
</td>
</tr>
</table>
</div>
</div>

<div class="section-heading">
<i class="fa fa-list-alt"></i>
Manifest AWB Records
<span class="badge badge-primary ml-2"><?php echo count($items);?></span>
</div>

<div class="table-responsive">
<table class="table table-bordered table-hover verify-table">

<thead class="thead-light">
<tr>
<th>#</th>
<th>AWB No.</th>
<th>Manifest Date</th>
<th>Forwarding No.</th>
<th>Through</th>
<th>Destination</th>
<th>Qty</th>
<th>Actual Weight</th>
<th>Length</th>
<th>Width</th>
<th>Height</th>
<th>Volumetric Weight</th>
<th>Mode</th>
<th>Remark</th>
</tr>
</thead>

<tbody>

<?php $sr=1;foreach($items as $it):?>
<tr>

<td><?php echo $sr++;?></td>

<td>
<strong><?php echo mv_h($it['awb_no']);?></strong>
</td>

<td>
<?php echo !empty($it['manifest_date'])?
mv_h(date('d-m-Y',strtotime($it['manifest_date']))):'';?>
</td>

<td>
<?php echo mv_h($it['forwarding_no']);?>
</td>

<td>
<?php echo mv_h($it['co_courier']);?>
</td>

<td class="destination">
<?php echo mv_h($it['destination']);?>
</td>

<td class="text-right">
<?php echo (int)$it['quantity'];?>
</td>

<td class="text-right">
<?php echo mv_num($it['actual_weight']);?>
</td>

<td class="text-right">
<?php echo mv_num($it['length_cm']);?>
</td>

<td class="text-right">
<?php echo mv_num($it['width_cm']);?>
</td>

<td class="text-right">
<?php echo mv_num($it['height_cm']);?>
</td>

<td class="text-right">
<?php echo mv_num($it['volumetric_weight']);?>
</td>

<td>
<?php echo mv_h($it['mode']);?>
</td>

<td class="remark">
<?php echo mv_h($it['remark']);?>
</td>

</tr>
<?php endforeach;?>

</tbody>

<tfoot>
<tr>
<th colspan="6" class="text-right">TOTAL</th>
<th class="text-right"><?php echo (int)$total_qty;?></th>
<th class="text-right"><?php echo mv_num($total_actual);?></th>
<th colspan="3"></th>
<th class="text-right"><?php echo mv_num($total_vol);?></th>
<th colspan="2"></th>
</tr>
</tfoot>

</table>
</div>

<?php if(!$is_verified):?>

<form method="post" id="verifyManifestForm">

<input type="hidden" name="id" value="<?php echo (int)$id;?>">

<input type="hidden"
       name="csrf_token"
       value="<?php echo mv_h($_SESSION['csrf_token']);?>">

<input type="hidden"
       name="verify_manifest"
       value="1">

<div class="section-heading">
<i class="fa fa-check-square-o"></i> Verification
</div>

<div class="row">

<div class="col-md-8 form-group">
<label><strong>Verification Remark</strong></label>
<textarea name="verification_remark"
          class="form-control"
          rows="3"
          maxlength="500"
          placeholder="Enter verification remark, if any"><?php echo mv_h(isset($_POST['verification_remark'])?$_POST['verification_remark']:'');?></textarea>
</div>

</div>

<div class="form-group">
<div class="custom-control custom-checkbox">
<input type="checkbox"
       class="custom-control-input"
       id="confirm_verify"
       name="confirm_verify"
       value="1"
       required
       <?php echo isset($_POST['confirm_verify'])?'checked':'';?>>
<label class="custom-control-label" for="confirm_verify">
<strong>
I have checked all AWB entries, forwarding numbers, destination,
quantity, weights, dimensions, mode and remarks and confirm that this
manifest is correct.
</strong>
</label>
</div>
</div>

<div class="verify-action-bar d-flex justify-content-between">

<a href="operation_dashboard_records.php?view=manifest_created"
   class="btn btn-secondary">
<i class="fa fa-arrow-left"></i> Back
</a>

<div>

<a href="operation_manifest_edit.php?id=<?php echo (int)$id;?>"
   class="btn btn-warning mr-2">
<i class="fa fa-edit"></i> Edit Manifest
</a>

<button type="button"
        class="btn btn-success btn-lg"
        id="verifyManifestBtn">
<i class="fa fa-check-circle"></i> Verify Manifest
</button>

</div>

</div>

</form>

<?php else:?>

<div class="d-flex justify-content-between mt-3">

<a href="operation_dashboard_records.php?view=manifest_created"
   class="btn btn-secondary">
<i class="fa fa-arrow-left"></i> Back
</a>

<a target="_blank"
   href="operation_manifest_view.php?id=<?php echo (int)$id;?>"
   class="btn btn-primary">
<i class="fa fa-print"></i> View / Print Manifest
</a>

</div>

<?php endif;?>

</div>
</div>

</div>
</div>



<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>




</div>

<script>
(function(){
 var btn=document.getElementById('verifyManifestBtn');
 if(btn)btn.addEventListener('click',function(){
   var form=document.getElementById('verifyManifestForm');
   if(!form.checkValidity()){form.reportValidity();return;}
   if(confirm('Are you sure you want to verify this manifest?')){
     btn.disabled=true;btn.innerHTML='Verifying...';form.submit();
   }
 });
})();
</script>

</body>
</html>

<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');

$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? trim((string)$_SESSION['employee_id']) : '';
if($employee_id==='') $employee_id = isset($_SESSION['username']) ? trim((string)$_SESSION['username']) : '';
if($employee_id==='') $employee_id = isset($_SESSION['adminlogin_id']) ? trim((string)$_SESSION['adminlogin_id']) : '';
if($employee_id==='') $employee_id = '0';
$user_clients = isset($_SESSION['user_clients']) ? trim((string)$_SESSION['user_clients']) : '';
if ($itype == '3' || $itype == '5') { header('Location: index.php'); exit; }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

function vt_h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function vt_post($k,$d=''){ return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $d; }
function vt_bind($s,$t,&$v){ $p=array($t); foreach($v as &$x)$p[]=&$x; return call_user_func_array(array($s,'bind_param'),$p); }
function vt_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q); if(!$s) throw new Exception(mysqli_error($c));
    if($t!==''){ $v=$p; vt_bind($s,$t,$v); }
    mysqli_stmt_execute($s); $r=mysqli_stmt_get_result($s); $a=array();
    if($r) while($x=mysqli_fetch_assoc($r)) $a[]=$x;
    mysqli_stmt_close($s); return $a;
}
function vt_one($c,$q,$t='',$p=array()){ $a=vt_all($c,$q,$t,$p); return $a?$a[0]:null; }
function vt_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q); if(!$s) throw new Exception(mysqli_error($c));
    if($t!==''){ $v=$p; vt_bind($s,$t,$v); }
    mysqli_stmt_execute($s); mysqli_stmt_close($s);
}
function vt_columns($c,$table){
    $out=array(); foreach(vt_all($c,"SHOW COLUMNS FROM `".$table."`") as $r) $out[strtolower($r['Field'])]=$r['Field']; return $out;
}
function vt_col($cols,$choices){ foreach($choices as $x) if(isset($cols[strtolower($x)])) return $cols[strtolower($x)]; return null; }
function vt_ident($v){ return '`'.str_replace('`','``',$v).'`'; }
function vt_csrf(){
    $x=vt_post('csrf_token');
    if(!$x || !hash_equals($_SESSION['csrf_token'],$x)) throw new Exception('Invalid or expired form request. Please refresh the page.');
}
function vt_upload_proof($file){
    if(!isset($file) || !isset($file['error']) || $file['error']===UPLOAD_ERR_NO_FILE) return '';
    if($file['error']!==UPLOAD_ERR_OK) throw new Exception('Unable to upload proof file.');
    if($file['size']>5*1024*1024) throw new Exception('Proof file must be 5 MB or smaller.');
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    if(!in_array($ext,array('jpg','jpeg','png','pdf'),true)) throw new Exception('Proof must be JPG, JPEG, PNG or PDF.');
    $dir=__DIR__.'/uploads/vendor_transhipment/';
    if(!is_dir($dir) && !mkdir($dir,0775,true)) throw new Exception('Unable to create proof upload directory.');
    $name='TRANS_'.date('Ymd_His').'_'.bin2hex(random_bytes(5)).'.'.$ext;
    if(!move_uploaded_file($file['tmp_name'],$dir.$name)) throw new Exception('Unable to save proof file.');
    return 'uploads/vendor_transhipment/'.$name;
}

$errors=array();
$whereAccess='1=1';
if($user_clients!==''){
    $ids=array_values(array_filter(array_map('intval',explode(',',$user_clients)),function($n){return $n>0;}));
    $whereAccess=$ids?'r.customer_id IN('.implode(',',$ids).')':'0=1';
}

/* vendor_master schema is resolved dynamically like Pickup Request page */
$vc=vt_columns($conn,'vendor_master');
$vpk=vt_col($vc,array('id','vendor_id'));
$vname=vt_col($vc,array('vendor_name','name','company_name'));
$vmobile=vt_col($vc,array('mobile_no','mobile','contact_no','contact_number','phone'));
if(!$vpk || !$vname) $errors[]='vendor_master must contain vendor ID and vendor name columns.';
$vendors=array();
if($vpk && $vname){
    $vendors=vt_all($conn,'SELECT '.vt_ident($vpk).' AS id,'.vt_ident($vname).' AS vendor_name'.($vmobile?','.vt_ident($vmobile).' AS mobile_no':",'' AS mobile_no").' FROM vendor_master ORDER BY '.vt_ident($vname));
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_transhipment'])){
    try{
        vt_csrf();
        $pickupId=(int)vt_post('pickup_request_id','0');
        $movementIds=isset($_POST['movement_ids']) ? array_values(array_unique(array_filter(array_map('intval',(array)$_POST['movement_ids'])))) : array();
        $toVendorId=(int)vt_post('to_vendor_id','0');
        $docketNo=vt_post('docket_no');
        $transhipDate=vt_post('transhipment_date');
        $remarks=vt_post('remarks');

        if($pickupId<1 || !$movementIds) throw new Exception('Please select at least one Picked Asset / AWB.');
        if($toVendorId<1) throw new Exception('Please select Tranship Vendor.');
        if($docketNo==='') throw new Exception('Docket No. is required.');
        if($transhipDate==='') throw new Exception('Transhipment Date is required.');

        $req=vt_one($conn,"SELECT r.* FROM operation_pickup_request r WHERE r.id=? AND {$whereAccess} LIMIT 1",'i',array($pickupId));
        if(!$req) throw new Exception('Pickup Request not found or access denied.');
        if(strtolower(trim((string)($req['pickup_by']??'')))!=='vendor' || (int)($req['vendor_id']??0)<1)
            throw new Exception('This Pickup Request is not assigned to a vendor.');

        $fromVendorId=(int)$req['vendor_id'];
        if($fromVendorId===$toVendorId) throw new Exception('Assigned Vendor and Tranship Vendor cannot be the same.');

        $toVendor=vt_one($conn,'SELECT '.vt_ident($vpk).' AS id,'.vt_ident($vname).' AS vendor_name FROM vendor_master WHERE '.vt_ident($vpk).'=? LIMIT 1','i',array($toVendorId));
        if(!$toVendor) throw new Exception('Selected Tranship Vendor is invalid.');

        $proof=vt_upload_proof(isset($_FILES['proof_file'])?$_FILES['proof_file']:null);
        if($proof==='') throw new Exception('Please upload transhipment proof.');

        $selectedMovements=array();
        foreach($movementIds as $movementId){
            $item=vt_one($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? AND movement_id=? LIMIT 1",'ii',array($pickupId,$movementId));
            if(!$item) throw new Exception('One selected movement does not belong to this Pickup Request.');

            $movement=vt_one($conn,"SELECT awb_no FROM tbl_movement_details WHERE id=? LIMIT 1",'i',array($movementId));
            $awb=$movement ? trim((string)$movement['awb_no']) : '';

            $dup=vt_one($conn,"SELECT id FROM operation_vendor_transhipment WHERE pickup_request_id=? AND movement_id=? AND docket_no=? LIMIT 1",'iis',array($pickupId,$movementId,$docketNo));
            if($dup) throw new Exception('AWB '.$awb.' is already recorded against docket '.$docketNo.'.');

            $selectedMovements[]=array('movement_id'=>$movementId,'awb_no'=>$awb);
        }

        mysqli_begin_transaction($conn);
        foreach($selectedMovements as $sm){
            vt_exec($conn,"INSERT INTO operation_vendor_transhipment
                (pickup_request_id,movement_id,awb_no,assigned_vendor_id,assigned_vendor_name,tranship_vendor_id,tranship_vendor_name,docket_no,proof_file,transhipment_date,remarks,status,created_by,created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,'Transhipped',?,NOW())",
                'iisisissssss',
                array($pickupId,$sm['movement_id'],$sm['awb_no'],$fromVendorId,(string)($req['vendor_name']??$req['field_assistant_name']??''),$toVendorId,$toVendor['vendor_name'],$docketNo,$proof,$transhipDate,$remarks,$employee_id));
        }
        mysqli_commit($conn);
        $_SESSION['msg']=count($selectedMovements).' asset(s) transhipped successfully to '.$toVendor['vendor_name'].' under Docket No. '.$docketNo.'.';
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        header('Location: operation_vendor_transhipment.php'); exit;
    }catch(Throwable $e){ @mysqli_rollback($conn); $errors[]=$e->getMessage(); }
}

/* Eligible requests: vendor-assigned and picked/advanced operational records. */
$eligible=array();
try{
    $eligible=vt_all($conn,"SELECT r.id,r.request_id,r.customer_name,r.branch_code,r.vendor_id,r.vendor_name,r.field_assistant_name,r.request_status
        FROM operation_pickup_request r
        WHERE {$whereAccess}
          AND LOWER(TRIM(COALESCE(r.pickup_by,'')))='vendor'
          AND COALESCE(r.vendor_id,0)>0
          AND r.request_status<>'Cancelled'
        ORDER BY r.id DESC");
}catch(Throwable $e){ $errors[]=$e->getMessage(); }

$selectedPickup=isset($_GET['pickup_request_id'])?(int)$_GET['pickup_request_id']:0;
$pickedAssets=array();
if($selectedPickup>0){
    try{
        $pickedAssets=vt_all($conn,"SELECT i.pickup_request_id,i.movement_id,i.asset_name,i.asset_qty,i.asset_serial_no,
                    COALESCE(m.awb_no,'') AS awb_no
            FROM operation_pickup_request_items i
            LEFT JOIN tbl_movement_details m ON m.id=i.movement_id
            JOIN operation_pickup_request r ON r.id=i.pickup_request_id
            WHERE i.pickup_request_id=? AND i.movement_id IS NOT NULL
              AND LOWER(TRIM(COALESCE(r.pickup_by,'')))='vendor'
              AND r.request_status<>'Cancelled'
            ORDER BY i.id",'i',array($selectedPickup));
    }catch(Throwable $e){$errors[]=$e->getMessage();}
}

$history=array(); $transhipmentDetail=array(); $detailHeader=null;
try{
    $history=vt_all($conn,"SELECT
            MIN(t.id) AS transhipment_id,
            t.pickup_request_id,t.assigned_vendor_id,t.assigned_vendor_name,
            t.tranship_vendor_id,t.tranship_vendor_name,t.docket_no,t.proof_file,
            t.transhipment_date,t.remarks,t.status,t.created_by,MIN(t.created_at) AS created_at,
            COUNT(*) AS asset_count,r.request_id,r.customer_name,r.branch_code
        FROM operation_vendor_transhipment t
        LEFT JOIN operation_pickup_request r ON r.id=t.pickup_request_id
        GROUP BY t.pickup_request_id,t.assigned_vendor_id,t.assigned_vendor_name,
                 t.tranship_vendor_id,t.tranship_vendor_name,t.docket_no,t.proof_file,
                 t.transhipment_date,t.remarks,t.status,t.created_by,r.request_id,r.customer_name,r.branch_code
        ORDER BY transhipment_id DESC LIMIT 200");

    $viewTranshipment=isset($_GET['view_transhipment'])?(int)$_GET['view_transhipment']:0;
    if($viewTranshipment>0){
        $base=vt_one($conn,"SELECT * FROM operation_vendor_transhipment WHERE id=? LIMIT 1",'i',array($viewTranshipment));
        if($base){
            $detailHeader=vt_one($conn,"SELECT t.*,r.request_id,r.customer_name,r.branch_code
                FROM operation_vendor_transhipment t
                LEFT JOIN operation_pickup_request r ON r.id=t.pickup_request_id
                WHERE t.id=? LIMIT 1",'i',array($viewTranshipment));
            $transhipmentDetail=vt_all($conn,"SELECT t.*,i.asset_name,i.asset_qty,i.asset_serial_no
                FROM operation_vendor_transhipment t
                LEFT JOIN operation_pickup_request_items i
                  ON i.pickup_request_id=t.pickup_request_id AND i.movement_id=t.movement_id
                WHERE t.pickup_request_id=? AND t.assigned_vendor_id=? AND t.tranship_vendor_id=?
                  AND t.docket_no=? AND t.transhipment_date=?
                ORDER BY t.id",
                'iiiss',array((int)$base['pickup_request_id'],(int)$base['assigned_vendor_id'],
                    (int)$base['tranship_vendor_id'],(string)$base['docket_no'],(string)$base['transhipment_date']));
        }
    }
}catch(Throwable $e){$errors[]='Unable to load transhipment records: '.$e->getMessage();}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Vendor Transhipment</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}
.form-card{background:#fafbfc;border:1px solid #e3e6e8;border-radius:4px;padding:18px}
.nowrap{white-space:nowrap}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="Vendor Transhipment";include "operation_breadcrumb.php";?>
<div class="card mb-3">
<div class="card-header"><i class="fa fa-exchange"></i> Vendor Transhipment</div>
<div class="card-body">
<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo vt_h($_SESSION['msg']);unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo vt_h($e);?></li><?php endforeach;?></ul></div><?php endif;?>

<div class="section-heading"><i class="fa fa-truck"></i> Add Vendor Transhipment</div>
<div class="form-card">
<form method="get" class="mb-3">
<div class="form-row align-items-end">
<div class="form-group col-md-8 mb-0">
<label><strong>Vendor Assigned Pickup Request</strong></label>
<select name="pickup_request_id" class="form-control" onchange="this.form.submit()">
<option value="">Select Pickup Request</option>
<?php foreach($eligible as $r):?>
<option value="<?php echo (int)$r['id'];?>" <?php echo $selectedPickup===(int)$r['id']?'selected':'';?>>
<?php echo vt_h($r['request_id'].' | '.$r['customer_name'].' | '.$r['branch_code'].' | Assigned: '.($r['vendor_name']?:$r['field_assistant_name']));?>
</option>
<?php endforeach;?>
</select>
</div>
</div>
</form>

<?php if($selectedPickup):?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo vt_h($_SESSION['csrf_token']);?>">
<input type="hidden" name="pickup_request_id" value="<?php echo $selectedPickup;?>">
<div class="form-group">
<label><strong>Picked Asset / AWB</strong></label>
<div class="table-responsive">
<table class="table table-bordered table-sm mb-2">
<thead>
<tr>
<th width="55" class="text-center"><input type="checkbox" id="selectAllAssets"></th>
<th>AWB No.</th>
<th>Asset Name</th>
<th>Qty</th>
<th>Serial No.</th>
</tr>
</thead>
<tbody>
<?php if(!$pickedAssets):?>
<tr><td colspan="5" class="text-center text-muted">No movement-linked picked assets found.</td></tr>
<?php endif;?>
<?php foreach($pickedAssets as $a):?>
<tr>
<td class="text-center"><input type="checkbox" class="asset-check" name="movement_ids[]" value="<?php echo (int)$a['movement_id'];?>"></td>
<td><strong><?php echo vt_h($a['awb_no']?:'Movement #'.$a['movement_id']);?></strong></td>
<td><?php echo vt_h($a['asset_name']);?></td>
<td><?php echo (int)$a['asset_qty'];?></td>
<td><?php echo vt_h($a['asset_serial_no']);?></td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
<small class="form-text text-muted">Select one or multiple assets/AWBs to tranship together.</small>
</div>

<div class="form-row">
<div class="form-group col-md-6">
<label><strong>Tranship To Vendor</strong></label>
<select name="to_vendor_id" class="form-control" required>
<option value="">Select New Vendor</option>
<?php foreach($vendors as $v):?><option value="<?php echo (int)$v['id'];?>"><?php echo vt_h($v['vendor_name'].($v['mobile_no']?' - '.$v['mobile_no']:''));?></option><?php endforeach;?>
</select>
<small class="form-text text-muted">This vendor will apply to all selected assets/AWBs.</small>
</div>
</div>
<div class="form-row">
<div class="form-group col-md-4"><label><strong>Docket No.</strong></label><input type="text" name="docket_no" class="form-control" required></div>
<div class="form-group col-md-4"><label><strong>Transhipment Date</strong></label><input type="date" name="transhipment_date" class="form-control" value="<?php echo date('Y-m-d');?>" required></div>
<div class="form-group col-md-4"><label><strong>Proof</strong></label><input type="file" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required><small class="form-text text-muted">JPG, PNG or PDF. Max 5 MB.</small></div>
</div>
<div class="form-group"><label><strong>Remarks</strong></label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
<button type="submit" name="save_transhipment" class="btn btn-success" onclick="return confirm('Confirm vendor transhipment?');"><i class="fa fa-save"></i> Save Transhipment</button>
</form>
<?php endif;?>
</div>

<div class="section-heading mt-4"><i class="fa fa-history"></i> Vendor Transhipment Records</div>

<?php if($detailHeader):?>
<div class="card mb-4 border-info">
<div class="card-header"><strong>Transhipment Details - Docket No. <?php echo vt_h($detailHeader['docket_no']);?></strong>
<a href="operation_vendor_transhipment.php" class="btn btn-sm btn-secondary float-right">Back to List</a></div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-bordered table-sm">
<tr><th width="18%">Pickup Request</th><td><?php echo vt_h($detailHeader['request_id']);?></td><th width="18%">Date</th><td><?php echo vt_h($detailHeader['transhipment_date']);?></td></tr>
<tr><th>Customer</th><td><?php echo vt_h($detailHeader['customer_name']);?></td><th>Branch</th><td><?php echo vt_h($detailHeader['branch_code']);?></td></tr>
<tr><th>Assigned Vendor</th><td><?php echo vt_h($detailHeader['assigned_vendor_name']);?></td><th>Tranship Vendor</th><td><?php echo vt_h($detailHeader['tranship_vendor_name']);?></td></tr>
<tr><th>Docket No.</th><td><?php echo vt_h($detailHeader['docket_no']);?></td><th>Proof</th><td><?php if($detailHeader['proof_file']):?><a target="_blank" href="<?php echo vt_h($detailHeader['proof_file']);?>" class="btn btn-info btn-sm">View Proof</a><?php endif;?></td></tr>
<tr><th>Remarks</th><td colspan="3"><?php echo vt_h($detailHeader['remarks']);?></td></tr>
</table>
</div>
<div class="table-responsive">
<table class="table table-bordered table-hover table-sm">
<thead><tr><th>#</th><th>AWB No.</th><th>Asset</th><th>Qty</th><th>Serial No.</th><th>Status</th></tr></thead>
<tbody>
<?php foreach($transhipmentDetail as $k=>$d):?><tr>
<td><?php echo $k+1;?></td><td><strong><?php echo vt_h($d['awb_no']);?></strong></td>
<td><?php echo vt_h($d['asset_name']);?></td><td><?php echo (int)$d['asset_qty'];?></td>
<td><?php echo vt_h($d['asset_serial_no']);?></td><td><?php echo vt_h($d['status']);?></td>
</tr><?php endforeach;?>
</tbody></table>
</div>
</div></div>
<?php endif;?>

<div class="table-responsive">
<table class="table table-bordered table-hover table-sm">
<thead><tr><th>Docket No.</th><th>Date</th><th>Pickup Request</th><th>Customer</th><th>Assigned Vendor</th><th>Tranship Vendor</th><th>Proof</th><th>Assets</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if(!$history):?><tr><td colspan="10" class="text-center">No vendor transhipment records found.</td></tr><?php endif;?>
<?php foreach($history as $h):?><tr>
<td><a href="operation_vendor_transhipment.php?view_transhipment=<?php echo (int)$h['transhipment_id'];?>"><strong><?php echo vt_h($h['docket_no']);?></strong></a></td>
<td class="nowrap"><?php echo vt_h($h['transhipment_date']);?></td>
<td><?php echo vt_h($h['request_id']);?></td>
<td><?php echo vt_h($h['customer_name']);?></td>
<td><?php echo vt_h($h['assigned_vendor_name']);?></td>
<td><?php echo vt_h($h['tranship_vendor_name']);?></td>
<td><?php if($h['proof_file']):?><a class="btn btn-info btn-sm" target="_blank" href="<?php echo vt_h($h['proof_file']);?>"><i class="fa fa-file"></i> View</a><?php else:?>-<?php endif;?></td>
<td class="text-center"><?php echo (int)$h['asset_count'];?></td>
<td><?php echo vt_h($h['status']);?></td>
<td><a class="btn btn-primary btn-sm" href="operation_vendor_transhipment.php?view_transhipment=<?php echo (int)$h['transhipment_id'];?>"><i class="fa fa-eye"></i> View</a></td>
</tr><?php endforeach;?>
</tbody></table></div>
</div></div></div></div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
<script>
(function(){
    var all=document.getElementById('selectAllAssets');
    if(all){
        all.addEventListener('change',function(){
            document.querySelectorAll('.asset-check').forEach(function(cb){cb.checked=all.checked;});
        });
    }
    var form=document.querySelector('form[enctype="multipart/form-data"]');
    if(form){
        form.addEventListener('submit',function(e){
            if(!form.querySelector('.asset-check:checked')){
                e.preventDefault();
                alert('Please select at least one Picked Asset / AWB.');
            }
        });
    }
})();
</script>
</body></html>

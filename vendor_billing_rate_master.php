<?php
require_once 'vendor_billing_common.php';
$ac=vb_asset_columns($conn);
if(!$ac['id']||!$ac['name']) die('asset_type_master requires id and main_bill_category.');

$vendors=[];
$res=$conn->query("SELECT id,vendor_name,vendor_code FROM vendor_master WHERE COALESCE(isactive,1)=1 ORDER BY vendor_name");
while($res&&$r=$res->fetch_assoc()) $vendors[]=$r;

$assets=[];
$sql="SELECT MIN(`{$ac['id']}`) id, TRIM(`{$ac['name']}`) name FROM asset_type_master WHERE TRIM(COALESCE(`{$ac['name']}`,''))<>'' GROUP BY TRIM(`{$ac['name']}`) ORDER BY TRIM(`{$ac['name']}`)";
$res=$conn->query($sql); while($res&&$r=$res->fetch_assoc()) $assets[]=$r;
$rateCategories=vb_rate_categories();
$selectedVendor=(int)($_GET['vendor_id']??$_POST['vendor_id']??0);

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_rate'){
    $id=(int)($_POST['id']??0);
    $vendor=(int)($_POST['vendor_id']??0);
    $service=$_POST['rate_for']??'';
    $assetCategory=vb_clean($_POST['asset_category']??'');
    $asset=vb_asset_category_id($conn,$assetCategory);
    $cat=vb_norm_category($_POST['rate_category']??'');
    $qf=(float)($_POST['qty_from']??1); $qt=(float)($_POST['qty_to']??$qf);
    $rate=(float)($_POST['rate']??0);
    $calc=in_array($_POST['calculation_type']??'',['per_unit','flat'],true)?$_POST['calculation_type']:'per_unit';
    $userId=(int)($_SESSION['employee_id']??$_SESSION['user_id']??0);
    if(!$vendor || !in_array($service,['pickup','delivery','pickup_delivery'],true) || !$asset || $assetCategory==='' || !in_array($cat,$rateCategories,true) || $qf<=0 || $qt<$qf){
        vb_redirect('vendor_billing_rate_master.php','Please fill all required fields correctly.','danger',['vendor_id'=>$vendor]);
    }
    if($id){
        $sql="UPDATE vendor_billing_rate_master SET vendor_id=?,rate_for=?,asset_type_id=?,asset_category=?,rate_category=?,qty_from=?,qty_to=?,rate=?,calculation_type=?,effective_from=NULL,effective_to=NULL,remarks=NULL,updated_at=NOW() WHERE id=?";
        $st=$conn->prepare($sql); $st->bind_param('isissdddsi',$vendor,$service,$asset,$assetCategory,$cat,$qf,$qt,$rate,$calc,$id);
        if(!$st->execute()) vb_redirect('vendor_billing_rate_master.php','Unable to update vendor rate: '.$st->error,'danger',['vendor_id'=>$vendor]);
        $st->close(); $msg='Vendor rate updated successfully.';
    } else {
        $dup=$conn->prepare("SELECT id FROM vendor_billing_rate_master WHERE vendor_id=? AND rate_for=? AND LOWER(TRIM(asset_category))=LOWER(TRIM(?)) AND LOWER(TRIM(rate_category))=LOWER(TRIM(?)) AND qty_from=? AND qty_to=? LIMIT 1");
        $dup->bind_param('isssdd',$vendor,$service,$assetCategory,$cat,$qf,$qt); $dup->execute(); $existing=$dup->get_result()->fetch_assoc(); $dup->close();
        if($existing){
            vb_redirect('vendor_billing_rate_master.php','This vendor rate combination already exists. Use Edit to change it.','warning',['vendor_id'=>$vendor]);
        }
        $sql="INSERT INTO vendor_billing_rate_master(vendor_id,rate_for,asset_type_id,asset_category,rate_category,qty_from,qty_to,rate,calculation_type,effective_from,effective_to,remarks,created_by) VALUES(?,?,?,?,?,?,?,?,?,NULL,NULL,NULL,?)";
        $st=$conn->prepare($sql); $st->bind_param('isissdddsi',$vendor,$service,$asset,$assetCategory,$cat,$qf,$qt,$rate,$calc,$userId);
        if(!$st->execute()) vb_redirect('vendor_billing_rate_master.php','Unable to add vendor rate: '.$st->error,'danger',['vendor_id'=>$vendor]);
        $st->close(); $msg='Vendor rate added successfully.';
    }
    vb_redirect('vendor_billing_rate_master.php',$msg,'success',['vendor_id'=>$vendor]);
}

if(isset($_GET['toggle'])){
    $id=(int)$_GET['toggle']; $st=$conn->prepare("UPDATE vendor_billing_rate_master SET is_active=1-is_active WHERE id=?");
    $st->bind_param('i',$id); $st->execute(); $st->close();
    vb_redirect('vendor_billing_rate_master.php','Rate status updated.','success',['vendor_id'=>$selectedVendor]);
}

$edit=null;
if(isset($_GET['edit'])){
    $id=(int)$_GET['edit']; $st=$conn->prepare("SELECT * FROM vendor_billing_rate_master WHERE id=?");
    $st->bind_param('i',$id); $st->execute(); $edit=$st->get_result()->fetch_assoc(); $st->close();
    if($edit){
        $selectedVendor=(int)$edit['vendor_id'];
        if(empty($edit['asset_category'])) $edit['asset_category']=vb_asset_name($conn,$edit['asset_type_id']);
    }
}

$rows=[];
$sql="SELECT r.*,v.vendor_name,v.vendor_code,COALESCE(NULLIF(TRIM(r.asset_category),''),a.`{$ac['name']}`) asset_name FROM vendor_billing_rate_master r LEFT JOIN vendor_master v ON v.id=r.vendor_id LEFT JOIN asset_type_master a ON a.`{$ac['id']}`=r.asset_type_id";
if($selectedVendor){
    $st=$conn->prepare($sql." WHERE r.vendor_id=? ORDER BY r.rate_for,asset_name,r.qty_from,r.rate_category");
    $st->bind_param('i',$selectedVendor); $st->execute(); $rr=$st->get_result(); while($x=$rr->fetch_assoc())$rows[]=$x; $st->close();
}else{
    $rr=$conn->query($sql." ORDER BY v.vendor_name,r.rate_for,asset_name,r.qty_from,r.rate_category"); while($rr&&$x=$rr->fetch_assoc())$rows[]=$x;
}

vb_page_top('Vendor Billing Rate Master','Configure vendor-specific Rate For × Main Billing Category × Rate Category × Quantity rates.'); ?>
<div class="card mb-4"><div class="card-header"><i class="bi bi-building me-2"></i>Select Vendor</div><div class="card-body"><form method="get" class="row g-3 align-items-end"><div class="col-lg-7 col-xl-6"><label class="form-label">Vendor</label><select name="vendor_id" class="form-select"><option value="">All Vendors</option><?php foreach($vendors as $v):?><option value="<?=$v['id']?>" <?=$selectedVendor===$v['id']?'selected':''?>><?=vb_h($v['vendor_name'].(!empty($v['vendor_code'])?' ('.$v['vendor_code'].')':''))?></option><?php endforeach;?></select></div><div class="col-auto"><button class="btn btn-primary px-4"><i class="bi bi-grid-3x3-gap me-1"></i>Load Vendor Rates</button></div><div class="col-auto ms-lg-auto d-flex gap-2"><a class="btn btn-outline-success" href="vendor_billing_rate_export.php<?= $selectedVendor?'?vendor_id='.$selectedVendor:'' ?>"><i class="bi bi-file-earmark-excel me-1"></i>Download Excel</a><a class="btn btn-outline-primary" href="vendor_billing_rate_bulk_upload.php<?= $selectedVendor?'?vendor_id='.$selectedVendor:'' ?>"><i class="bi bi-upload me-1"></i>Bulk Upload</a></div></form></div></div>

<div class="card mb-4"><div class="card-header"><i class="bi bi-plus-circle me-2"></i><?=$edit?'Edit':'Add'?> Vendor Rate</div><div class="card-body"><form method="post" class="row g-3"><input type="hidden" name="action" value="save_rate"><input type="hidden" name="id" value="<?=vb_h($edit['id']??0)?>">
<div class="col-md-3"><label class="form-label">Vendor <span class="text-danger">*</span></label><select class="form-select" name="vendor_id" required><option value="">Select Vendor</option><?php foreach($vendors as $v):?><option value="<?=$v['id']?>" <?=($edit['vendor_id']??$selectedVendor)==$v['id']?'selected':''?>><?=vb_h($v['vendor_name'])?></option><?php endforeach;?></select></div>
<div class="col-md-2"><label class="form-label">Rate For <span class="text-danger">*</span></label><select class="form-select" name="rate_for" required><?php foreach(['pickup'=>'Only Pickup','delivery'=>'Only Delivery','pickup_delivery'=>'Pickup + Delivery'] as $k=>$n):?><option value="<?=$k?>" <?=($edit['rate_for']??'pickup')===$k?'selected':''?>><?=$n?></option><?php endforeach;?></select></div>
<div class="col-md-3"><label class="form-label">Asset / Main Bill Category <span class="text-danger">*</span></label><select class="form-select" name="asset_category" required><option value="">Select Asset</option><?php foreach($assets as $a):?><option value="<?=vb_h($a['name'])?>" <?=strcasecmp((string)($edit['asset_category']??''),(string)$a['name'])===0?'selected':''?>><?=vb_h($a['name'])?></option><?php endforeach;?></select></div>
<div class="col-md-2"><label class="form-label">Rate Category <span class="text-danger">*</span></label><select class="form-select" name="rate_category" required><option value="">Select Category</option><?php foreach($rateCategories as $c):?><option value="<?=vb_h($c)?>" <?=vb_norm_category($edit['rate_category']??'')===$c?'selected':''?>><?=vb_h($c)?></option><?php endforeach;?></select></div>
<div class="col-md-1"><label class="form-label">Qty From</label><input type="number" step="0.01" class="form-control" name="qty_from" value="<?=vb_h($edit['qty_from']??1)?>" required></div><div class="col-md-1"><label class="form-label">Qty To</label><input type="number" step="0.01" class="form-control" name="qty_to" value="<?=vb_h($edit['qty_to']??1)?>" required></div>
<div class="col-md-2"><label class="form-label">Rate (₹) <span class="text-danger">*</span></label><input type="number" step="0.01" class="form-control" name="rate" value="<?=vb_h($edit['rate']??0)?>" required></div><div class="col-md-2"><label class="form-label">Calculation</label><select class="form-select" name="calculation_type"><option value="per_unit" <?=($edit['calculation_type']??'per_unit')==='per_unit'?'selected':''?>>Rate × Quantity</option><option value="flat" <?=($edit['calculation_type']??'')==='flat'?'selected':''?>>Flat Rate</option></select></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i>Save Rate</button></div><?php if($edit):?><div class="col-md-2 d-flex align-items-end"><a class="btn btn-light border w-100" href="vendor_billing_rate_master.php?vendor_id=<?=$selectedVendor?>">Cancel Edit</a></div><?php endif;?></form></div></div>

<div class="card"><div class="card-header d-flex justify-content-between"><span><i class="bi bi-table me-2"></i>Vendor Rate List</span><span class="text-muted fw-normal"><?=count($rows)?> rate rows</span></div><div class="matrix-wrap"><table class="table table-striped rate-table mb-0"><thead><tr><th>Vendor</th><th>Rate For</th><th>Asset / Main Bill Category</th><th>Rate Category</th><th>Qty Slab</th><th>Rate</th><th>Calculation</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=vb_h($r['vendor_name'])?></strong></td><td><?=vb_h(vb_rate_label($r['rate_for']))?></td><td><?=vb_h($r['asset_name'])?></td><td><?=vb_h(vb_norm_category($r['rate_category']))?></td><td><?=vb_qty($r['qty_from'])?> - <?=vb_qty($r['qty_to'])?></td><td class="money"><strong>₹<?=vb_money($r['rate'])?></strong></td><td><?=vb_h($r['calculation_type']==='flat'?'Flat Rate':'Rate × Qty')?></td><td><span class="badge <?=$r['is_active']?'bg-success':'bg-secondary'?>"><?=$r['is_active']?'Active':'Inactive'?></span></td><td><a class="btn btn-sm btn-outline-primary" href="?edit=<?=$r['id']?>&vendor_id=<?=$r['vendor_id']?>">Edit</a> <a class="btn btn-sm btn-outline-secondary" href="?toggle=<?=$r['id']?>&vendor_id=<?=$r['vendor_id']?>"><?=$r['is_active']?'Disable':'Enable'?></a></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="9" class="text-center text-muted py-5">No vendor rates found.</td></tr><?php endif;?></tbody></table></div></div>
<?php vb_page_bottom(); ?>

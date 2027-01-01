<?php
/* Matches the source Manifest and DRS entry field labels/order. */
function rtof_snapshot($r){
 $m=json_decode((string)($r['movement_snapshot']??''),true);if(!is_array($m))$m=[];
 $i=json_decode((string)($r['inscan_snapshot']??''),true);if(!is_array($i))$i=[];
 return [$m,$i];
}
function rtof_get($row,$keys,$default=''){foreach($keys as $k)if(isset($row[$k])&&trim((string)$row[$k])!=='')return (string)$row[$k];return $default;}
$vendorOptions=[];
try{
 $vcols=rd_rows($conn,'SHOW COLUMNS FROM vendor_master');$names=array_column($vcols,'Field');
 $idcol=in_array('id',$names,true)?'id':'vendor_id';
 $namecol='vendor_name';foreach(['vendor_name','vendorname','name'] as $n)if(in_array($n,$names,true)){$namecol=$n;break;}
 $vendorOptions=rd_rows($conn,"SELECT `$idcol` id, `$namecol` name FROM vendor_master ORDER BY `$namecol`");
}catch(Throwable $ignore){}
$deliveryOptions=['Laxmikant','Parvat Singh','Krishan Kumar Gautam','Omkar Sharad Gawade'];
?>
<form method="post" action="operation_rto_document_window.php" class="rd-card no-print" id="rtoExactForm">
<input type="hidden" name="csrf_token" value="<?=rd_h($_SESSION['rto_document_csrf'])?>">
<input type="hidden" name="action" value="create"><input type="hidden" name="document_type" value="<?=rd_h($type)?>">
<h4><i class="fa fa-<?= $type==='MANIFEST'?'truck':'list-alt' ?>"></i> <?= $type==='MANIFEST'?'Create RTO Manifest':'DRS Entries' ?></h4>
<p class="text-muted">Selected RTO AWBs are prefilled from their original movement snapshots. Review and edit before saving.</p>
<?php if($type==='MANIFEST'): ?>
<div class="section-heading"> <i class="fa fa-truck"></i> Manifest Details</div>
<div class="row">
<div class="col-md-4 form-group"><label><strong>Vendor / Courier Name</strong></label><select name="vendor_name" class="form-control" required><option value="">Select Vendor / Courier</option><?php foreach($vendorOptions as $v):?><option value="<?=rd_h($v['name'])?>"><?=rd_h($v['name'])?></option><?php endforeach;?></select></div>
<div class="col-md-4 form-group"><label><strong>Through - Select Vendor</strong></label><select name="through_vendor_id" class="form-control" required><option value="">Select Through Vendor</option><?php foreach($vendorOptions as $v):?><option value="<?=rd_h($v['name'])?>" <?=($v['name']===($preview[0]['co_courier']??''))?'selected':''?>><?=rd_h($v['name'])?></option><?php endforeach;?></select></div>
</div>
<div class="section-heading"><i class="fa fa-barcode"></i> Scan AWB / Challan &amp; Forwarding Number</div>
<div class="row"><div class="col-md-5 form-group"><label><strong>AWB / Challan Number</strong></label><input class="form-control" value="<?=rd_h(implode(', ',array_column($preview,'awb_no')))?>" readonly></div><div class="col-md-5 form-group"><label><strong>Forwarding Number</strong></label><input class="form-control" value="<?=rd_h($preview[0]['forwarding_no']??'')?>" readonly></div></div>
<div class="d-flex justify-content-between align-items-end mb-2"><strong>Manifest AWB Records <span class="badge badge-primary"><?=count($preview)?></span></strong><div><label><strong>Manifest Date</strong></label><input type="date" name="document_date" value="<?=date('Y-m-d')?>" class="form-control" required></div></div>
<div class="table-responsive"><table class="table table-bordered table-hover rd-table"><thead class="thead-light"><tr><th>Manifest Date</th><th>Forwarding No.</th><th>Through</th><th>Destination</th><th>Qty</th><th>Actual Weight</th><th>Length</th><th>Width</th><th>Height</th><th>Volumetric Weight</th><th>Mode</th><th>Box AWB No.</th><th>AWB No.</th><th>Remark</th><th>Action</th></tr></thead><tbody>
<?php foreach($preview as $r): $rid=(int)$r['id'];[$m,$i]=rtof_snapshot($r);?>
<tr><td><?=date('d-m-Y')?></td>
<td><input class="form-control" name="item[<?=$rid?>][forwarding_no]" value="<?=rd_h($r['forwarding_no']??'')?>" required></td>
<td><?=rd_h($r['co_courier']??'')?></td>
<td><input class="form-control" name="item[<?=$rid?>][destination]" value="<?=rd_h($r['destination']??'')?>"></td>
<td><input type="number" min="1" class="form-control" name="item[<?=$rid?>][quantity]" value="<?=rd_h($r['quantity']??1)?>" required></td>
<td><input type="number" min="0" step="0.001" class="form-control" name="item[<?=$rid?>][actual_weight]" value="<?=rd_h($r['actual_weight']??0)?>"></td>
<?php foreach(['length_cm'=>'length_cm','width_cm'=>'width_cm','height_cm'=>'height_cm','volumetric_weight'=>'volumetric_weight'] as $key=>$field):?><td><input type="number" min="0" step="0.001" class="form-control" name="item[<?=$rid?>][<?=$key?>]" value="<?=rd_h($r[$field]??0)?>"></td><?php endforeach;?>
<td><select class="form-control" name="item[<?=$rid?>][mode]"><option value="Air" <?=strtolower((string)($r['mode']??''))==='air'?'selected':''?>>Air</option><option value="Surface" <?=strtolower((string)($r['mode']??''))==='surface'?'selected':''?>>Surface</option></select></td>
<td><input class="form-control" name="item[<?=$rid?>][box_awb_no]" value="<?=rd_h($i['box_awb_no']??'')?>"></td><td><strong><?=rd_h($r['awb_no'])?></strong><input type="hidden" name="rto_ids[]" value="<?=$rid?>"></td>
<td><input class="form-control" name="item[<?=$rid?>][remark]" value="<?=rd_h($r['manifest_remark']??'')?>"></td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="alert('Remove selection from the RTO list before opening this window.')">Selected</button></td></tr>
<?php endforeach;?></tbody></table></div>
<?php else: ?>
<div class="row align-items-end mb-3"><div class="col-md-6 form-group"><label><strong>Delivered By</strong></label><select name="delivered_by" class="form-control" required><option value="">Select Delivered By</option><?php foreach($deliveryOptions as $v):?><option value="<?=rd_h($v)?>"><?=rd_h($v)?></option><?php endforeach;?></select></div><div class="col-md-3 form-group"><label><strong>DRS Date</strong></label><input type="date" name="document_date" value="<?=date('Y-m-d')?>" class="form-control" required></div></div>
<div class="table-responsive"><table class="table table-bordered table-hover rd-table"><thead class="thead-light"><tr><th>Action</th><th>AWB</th><th>From Branch</th><th>To Branch</th><th>Asset Type</th><th>Serial No.</th><th>Qty</th><th>Remark</th><th>Make</th></tr></thead><tbody>
<?php foreach($preview as $r):$rid=(int)$r['id'];[$m,$i]=rtof_snapshot($r);?>
<tr><td>Selected<input type="hidden" name="rto_ids[]" value="<?=$rid?>"></td><td><strong><?=rd_h($r['awb_no'])?></strong></td>
<?php foreach(['from_branch_name'=>['pickup_from_branch_name','from_branch_name'],'to_branch_name'=>['to_branch_name','company_name'],'asset_type'=>['assets_type','asset_type'],'serial_number'=>['asset_sr_no','serial_number']] as $key=>$candidates):?><td><input class="form-control" name="item[<?=$rid?>][<?=$key?>]" value="<?=rd_h(rtof_get($m,$candidates))?>"></td><?php endforeach;?>
<td><input class="form-control" type="number" min="1" name="item[<?=$rid?>][quantity]" value="<?=rd_h($r['quantity']??1)?>" required></td>
<td><input class="form-control" name="item[<?=$rid?>][remark]" value="<?=rd_h(rtof_get($m,['remarks','remark']))?>"></td><td><input class="form-control" name="item[<?=$rid?>][make]" value="<?=rd_h(rtof_get($m,['make','asset_make','brand']))?>"></td>
<input type="hidden" name="item[<?=$rid?>][forwarding_no]" value="<?=rd_h($r['forwarding_no']??'')?>"><input type="hidden" name="item[<?=$rid?>][destination]" value="<?=rd_h($r['destination']??'')?>"><input type="hidden" name="item[<?=$rid?>][actual_weight]" value="<?=rd_h($r['actual_weight']??0)?>">
<?php foreach(['initiated_by'=>['initiated_by','inititated_by'],'call_id'=>['customer_call_id','call_id'],'from_branch_code'=>['pickup_from_branch_code','from_branch_code'],'to_branch_code'=>['to_branch_code']] as $key=>$candidates):?><input type="hidden" name="item[<?=$rid?>][<?=$key?>]" value="<?=rd_h(rtof_get($m,$candidates))?>"><?php endforeach;?>
</tr><?php endforeach;?></tbody></table></div>
<?php endif; ?>
<button type="submit" class="btn btn-success" onclick="return confirm('Generate RTO <?=rd_h($type)?> for selected AWBs?')"><i class="fa fa-save"></i> <?= $type==='MANIFEST'?'Save Manifest':'Generate DRS' ?></button> <button type="button" class="btn btn-secondary" onclick="window.close()">Cancel</button>
</form>
<style>.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:12px 0 16px}.rd-table input,.rd-table select{min-width:105px}.rd-table{font-size:12px}</style>

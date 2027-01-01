<?php
require_once 'vendor_billing_common.php';
$vendorId=(int)($_GET['vendor_id']??0);
$ac=vb_asset_columns($conn);
$filename='vendor_billing_rates'.($vendorId?'_vendor_'.$vendorId:'').'_'.date('Ymd_His').'.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Pragma: no-cache');
header('Expires: 0');
echo "\xEF\xBB\xBF";
$sql="SELECT r.id,v.vendor_code,v.vendor_name,r.rate_for,COALESCE(NULLIF(TRIM(r.asset_category),''),a.`{$ac['name']}`) asset_category,r.rate_category,r.qty_from,r.qty_to,r.rate,r.calculation_type,r.is_active FROM vendor_billing_rate_master r LEFT JOIN vendor_master v ON v.id=r.vendor_id LEFT JOIN asset_type_master a ON a.`{$ac['id']}`=r.asset_type_id";
if($vendorId){ $sql.=" WHERE r.vendor_id=".$vendorId; }
$sql.=" ORDER BY v.vendor_name,r.rate_for,asset_category,r.qty_from,r.rate_category";
$res=$conn->query($sql);
?>
<html><head><meta charset="UTF-8"></head><body><table border="1"><thead><tr><th>ID</th><th>Vendor Code</th><th>Vendor Name</th><th>Rate For</th><th>Asset / Main Bill Category</th><th>Rate Category</th><th>Qty From</th><th>Qty To</th><th>Rate</th><th>Calculation Type</th><th>Status</th></tr></thead><tbody>
<?php while($res&&$r=$res->fetch_assoc()): ?><tr><td><?=vb_h($r['id'])?></td><td><?=vb_h($r['vendor_code'])?></td><td><?=vb_h($r['vendor_name'])?></td><td><?=vb_h(vb_rate_label($r['rate_for']))?></td><td><?=vb_h($r['asset_category'])?></td><td><?=vb_h(vb_norm_category($r['rate_category']))?></td><td><?=vb_h(vb_qty($r['qty_from']))?></td><td><?=vb_h(vb_qty($r['qty_to']))?></td><td><?=vb_h($r['rate'])?></td><td><?=vb_h($r['calculation_type'])?></td><td><?=intval($r['is_active'])===1?'Active':'Inactive'?></td></tr><?php endwhile; ?>
</tbody></table></body></html>

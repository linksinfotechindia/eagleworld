<?php require_once 'vendor_billing_common.php';
$stats=['bills'=>0,'total'=>0,'paid'=>0];
$res=$conn->query("SELECT COUNT(*) bills,COALESCE(SUM(grand_total),0) total,COALESCE(SUM(status='Paid'),0) paid FROM vendor_bills WHERE status<>'Cancelled'"); if($res) $stats=$res->fetch_assoc();
$missing=0;$res=$conn->query("SELECT COUNT(*) c FROM vendor_bill_details WHERE rate_status='Missing'");if($res)$missing=(int)$res->fetch_assoc()['c'];
vb_page_top('Vendor Billing Dashboard','Manage vendor rate contracts, bill generation and payment status.'); ?>
<div class="row g-3 mb-4">
<div class="col-md-3"><div class="card stat-card p-4"><div class="text-muted">Total Bills</div><h3 class="mt-2 mb-0"><?=vb_h($stats['bills'])?></h3></div></div>
<div class="col-md-3"><div class="card stat-card p-4"><div class="text-muted">Total Vendor Billing</div><h3 class="mt-2 mb-0">₹<?=vb_money($stats['total'])?></h3></div></div>
<div class="col-md-3"><div class="card stat-card p-4"><div class="text-muted">Paid Bills</div><h3 class="mt-2 mb-0"><?=vb_h($stats['paid'])?></h3></div></div>
<div class="col-md-3"><div class="card stat-card p-4"><div class="text-muted">Missing Rate Lines</div><h3 class="mt-2 mb-0"><?=vb_h($missing)?></h3></div></div>
</div>
<div class="card"><div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Vendor Billing Workflow</div><div class="card-body"><div class="row g-3"><div class="col-lg-3"><strong>1. Vendor Rate Master</strong><div class="text-muted mt-1">Maintain vendor-specific rates by Rate For, Asset, Rate Category and Quantity Slab.</div></div><div class="col-lg-3"><strong>2. Preview Billing</strong><div class="text-muted mt-1">Read eligible pickup/delivery movements directly from tbl_movement_details.</div></div><div class="col-lg-3"><strong>3. Generate Bill</strong><div class="text-muted mt-1">Matched rates are snapshotted into bill details to preserve billing history.</div></div><div class="col-lg-3"><strong>4. Finalize / Paid</strong><div class="text-muted mt-1">Review bill details, export CSV and maintain billing status.</div></div></div></div></div>
<?php vb_page_bottom(); ?>
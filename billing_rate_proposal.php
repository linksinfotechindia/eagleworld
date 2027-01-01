<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "db/mysql.php";
include "adminprotect.php";

if (!isset($conn)) die('Database connection not available.');

function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
function money($v){return number_format((float)$v,2);}

$customerId = intval($_GET['customer_id'] ?? 0);
if ($customerId <= 0) die('Invalid customer.');

$stmt = $conn->prepare("SELECT id, customer_name FROM customer_master WHERE id=? LIMIT 1");
$stmt->bind_param('i',$customerId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
if (!$customer) die('Customer not found.');

/* Optional customer fields - safely detected so this page works with different customer_master schemas. */
$columns = [];
$colRes = $conn->query("SHOW COLUMNS FROM customer_master");
if ($colRes) while($c=$colRes->fetch_assoc()) $columns[$c['Field']] = true;
$optionalFields = ['address','customer_address','company_address','billing_address','city','state','pincode','pin_code','gst_no','gstin'];
$select = ['id','customer_name'];
foreach($optionalFields as $f) if(isset($columns[$f])) $select[]=$f;
$sql = "SELECT ".implode(',',array_unique($select))." FROM customer_master WHERE id=? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i',$customerId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

$address = $customer['address'] ?? $customer['customer_address'] ?? $customer['company_address'] ?? $customer['billing_address'] ?? '';
$city = $customer['city'] ?? '';
$state = $customer['state'] ?? '';
$pincode = $customer['pincode'] ?? $customer['pin_code'] ?? '';
$gst = $customer['gst_no'] ?? $customer['gstin'] ?? '';

$stmt = $conn->prepare("\n    SELECT br.*, bm.movement_type, bm.specification, ba.category_name\n    FROM billing_rate_master br\n    JOIN billing_movement_types bm ON bm.id=br.movement_category_id\n    JOIN billing_asset_categories ba ON ba.id=br.billing_asset_category_id\n    INNER JOIN (\n        SELECT movement_category_id,billing_asset_category_id,MAX(id) max_id\n        FROM billing_rate_master\n        WHERE customer_id=? AND is_active=1\n        GROUP BY movement_category_id,billing_asset_category_id\n    ) x ON x.max_id=br.id\n    WHERE br.customer_id=? AND br.is_active=1\n    ORDER BY ba.category_name ASC, bm.movement_type ASC, bm.specification ASC\n");
$stmt->bind_param('ii',$customerId,$customerId);
$stmt->execute();
$res=$stmt->get_result();
$rates=[];
$effectiveFrom='';$effectiveTo='';
while($r=$res->fetch_assoc()){
    $rates[$r['category_name']][]=$r;
    if($effectiveFrom==='' && !empty($r['effective_from']))$effectiveFrom=$r['effective_from'];
    if($effectiveTo==='' && !empty($r['effective_to']))$effectiveTo=$r['effective_to'];
}
if(empty($rates)) die('No active billing rates found for this customer.');

$proposalDate = date('d-m-Y');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rate Contract - <?= e($customer['customer_name']) ?></title>
<style>
@page{size:A4;margin:14mm 12mm 15mm 12mm}
*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;color:#172a40;margin:0;background:#e9edf2;font-size:12px;line-height:1.45}.sheet{width:210mm;min-height:297mm;margin:10px auto;background:#fff;padding:14mm 12mm 15mm;box-shadow:0 3px 20px rgba(0,0,0,.12);position:relative}.page-break{page-break-before:always}.topline{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #96362e;padding-bottom:8px;margin-bottom:18px}.brand{display:flex;align-items:center;gap:12px}.logo-placeholder{width:74px;height:74px;border:2px solid #96362e;color:#96362e;display:flex;align-items:center;justify-content:center;text-align:center;font-weight:800;border-radius:50%}.company{text-align:right;color:#96362e;font-weight:700}.title{font-size:28px;font-weight:800;margin:24px 0 4px;text-align:center}.subtitle{text-align:center;font-size:17px;color:#96362e;font-weight:700}.strap{text-align:center;color:#687585;margin-top:7px}.hero-box{height:210px;margin:18px 0;background:linear-gradient(135deg,#edf2f7,#cdd8e4);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#50657a;font-size:20px;font-weight:700;text-align:center;padding:25px}.section-title{font-size:23px;font-weight:800;margin:8px 0 14px;border-bottom:2px solid #96362e;padding-bottom:5px}.red{color:#96362e}.two-col{display:grid;grid-template-columns:1fr 1fr;gap:28px}.label{font-weight:800;color:#96362e;margin-bottom:4px}.scope h4,.why h4{color:#96362e;margin:14px 0 4px;font-size:14px}.scope p,.why p{margin:0 0 8px;text-align:justify}.rate-group{margin-bottom:15px;page-break-inside:avoid}.rate-group h3{font-size:13px;color:#96362e;margin:0 0 5px;text-transform:uppercase}.rate-table{width:100%;border-collapse:collapse;font-size:10.5px}.rate-table th{background:#102b47;color:white;padding:6px;border:1px solid #d7dde3}.rate-table td{padding:5px 6px;border:1px solid #d7dde3}.rate-table .amount{text-align:right;font-weight:700;color:#96362e}.notes{width:100%;border-collapse:collapse;margin-top:8px}.notes th{background:#96362e;color:#fff;padding:6px}.notes td{border:1px solid #d7dde3;padding:6px}.terms{margin:0;padding-left:20px}.terms li{margin-bottom:6px;text-align:justify}.signature{margin-top:35px;font-weight:700}.footer{position:absolute;bottom:7mm;left:12mm;right:12mm;text-align:center;font-size:9px;color:#66717d;border-top:1px solid #dce1e6;padding-top:5px}.no-print{position:fixed;right:20px;top:20px;z-index:1000}.btn{background:#102b47;color:#fff;border:0;border-radius:7px;padding:11px 16px;font-weight:700;cursor:pointer}.meta{margin:10px 0 18px}.meta td{padding:3px 18px 3px 0}.commercial-note{color:#657282;margin-bottom:10px}.validity{background:#f8f3ef;border-left:4px solid #96362e;padding:8px 10px;margin:10px 0}
@media print{body{background:#fff}.sheet{margin:0;box-shadow:none;width:auto;min-height:auto}.no-print{display:none}.footer{position:fixed}}
</style>
</head>
<body>
<button class="no-print btn" onclick="window.print()">Print / Save PDF</button>

<section class="sheet">
    <div class="topline">
        <div class="brand">
		<!--<div class="logo-placeholder">Eagle<br>World<br>Express</div>-->
		<img src="logo.png" width="160px">
		</div>
        <div class="company">Eagle World Express &amp; Logistics<br><span style="font-weight:400;color:#172a40">B-31, Giriraj Industrial Estate, Near Ahura Centre,<br>MIDC, Mahakali Caves Road, Andheri East, Mumbai - 400093<br>022 6136 4000</span></div>
    </div>
    <div class="title">Business Proposal</div>
    <div class="subtitle">IT Asset Movement and Reverse Logistics Solutions</div>
    <div class="strap">Secure Pickup | Protective Packaging | Safe Transit | Timely Delivery | Asset Movement Support</div>
    <div class="hero-box">IT Asset Movement • Secure Packing • Pan-India Transportation</div>
    <div class="section-title" style="text-align:center">Client &amp; Project Details</div>
    <div class="two-col">
        <div><div class="label">Prepared For:</div><strong>M/s. <?= e($customer['customer_name']) ?></strong><br><?= $address ? e($address).'<br>' : '' ?><?= e(trim($city.' '.$state.' '.$pincode)) ?><?= $gst ? '<br>GSTIN: '.e($gst) : '' ?></div>
        <div><div class="label">Prepared By:</div><strong>M/s. Eagle World Express &amp; Logistics.</strong><br>B-31, Giriraj Industrial Estate,<br>Near Ahura Centre, MIDC,<br>Mahakali Caves Road, Andheri East,<br>Mumbai - 400093</div>
    </div>
    <div class="footer">Eagle World Express &amp; Logistics | B-31, Giriraj Industrial Estate, Near Ahura Centre, MIDC, Mahakali Caves Road, Andheri East, Mumbai - 400093 | 022 6136 4000</div>
</section>

<section class="sheet page-break">
    <div class="topline"><div class="brand">
	<img src="logo.png" width="160px">
	</div><div class="company">Eagle World Express &amp; Logistics</div></div>
    <table class="meta"><tr><td><strong>Date:</strong> <?= e($proposalDate) ?></td><td><?php if($effectiveFrom): ?><strong>Effective From:</strong> <?= date('d-m-Y',strtotime($effectiveFrom)) ?><?php endif; ?></td><td><?php if($effectiveTo): ?><strong>Valid Till:</strong> <?= date('d-m-Y',strtotime($effectiveTo)) ?><?php endif; ?></td></tr></table>
    <div class="section-title">Our Understanding &amp; Movement Scope</div>
    <div class="scope">
        <p>Eagle World Express &amp; Logistics (EWEL) understands that the movement of IT assets requires specialised handling, secure processes and coordinated execution to ensure safe, efficient and timely delivery across multiple locations.</p>
        <p>Based on our understanding of <?= e($customer['customer_name']) ?>'s requirements, EWEL shall provide end-to-end support for the movement of corporate IT assets from source locations to destination branches/offices across India.</p>
        <h4>Pickup Coordination</h4><p>Planning and coordination of pickup from the source branch, office location or user location after receipt of authorised movement confirmation along with required shipment details.</p>
        <h4>Asset Verification &amp; Documentation</h4><p>Recording and validation of asset category, pickup details, destination information and other movement requirements to ensure accurate planning and execution.</p>
        <h4>Protective Packing Support</h4><p>Providing suitable packing assistance based on asset type, sensitivity and transportation requirements to ensure safe handling during transit.</p>
        <h4>Transportation Management</h4><p>Managing transportation arrangements for local, intra-state and Pan-India movements through our operational network, covering metro, Tier-1, Tier-2, rural and remote locations.</p>
        <h4>Delivery Coordination</h4><p>Coordinating delivery at the destination location and obtaining receiving confirmation through email for movement closure and operational records.</p>
        <h4>Operational Support</h4><p>Providing dedicated coordination support for shipment status updates, movement-related queries and timely resolution of operational requirements.</p>
    </div>
    <div class="footer">Eagle World Express &amp; Logistics | Mumbai | 022 6136 4000</div>
</section>

<section class="sheet page-break">
    <div class="topline"><div class="brand"><img src="logo.png" width="160px"></div><div class="company">Eagle World Express &amp; Logistics</div></div>
    <div class="section-title">Why Eagle World Express &amp; Logistics</div>
    <div class="why">
        <p>Eagle World Express &amp; Logistics (EWEL) brings extensive experience, specialised capability and a strong operational approach to support organisations in managing their IT asset movement requirements efficiently and securely.</p>
        <h4>Established Corporate Experience</h4><p>Incorporated in 2006, EWEL has been providing logistics solutions with a focus on reliability, process discipline and consistent service delivery.</p>
        <h4>Expertise in IT Asset Movement</h4><p>We understand the sensitivity and importance of technology assets and follow structured processes for careful handling, protective packing and secure transportation.</p>
        <h4>Pan-India Operational Capability</h4><p>Our operational network enables efficient movement support across metro, Tier-1, Tier-2, rural and remote locations.</p>
        <h4>Dedicated Coordination &amp; Visibility</h4><p>A focused coordination mechanism ensures effective communication, movement tracking and timely updates throughout the shipment lifecycle.</p>
        <h4>Security &amp; Service Commitment</h4><p>EWEL is committed to delivering secure, transparent and dependable logistics solutions aligned with corporate operational expectations and service requirements.</p>
    </div>
    <div class="footer">Eagle World Express &amp; Logistics | Mumbai | 022 6136 4000</div>
</section>

<section class="sheet page-break">
    <div class="topline"><div class="brand"><img src="logo.png" width="160px"></div><div class="company">Eagle World Express &amp; Logistics</div></div>
    <div class="section-title">Commercial Proposal</div>
    <div class="commercial-note">Rates below are on a per-unit basis and include packing and documentation charges, unless specifically mentioned otherwise.</div>

    <?php foreach($rates as $categoryName=>$items): ?>
    <div class="rate-group">
        <h3><?= e($categoryName) ?></h3>
        <table class="rate-table">
            <thead><tr><th style="width:7%">Sr.</th><th style="width:31%">Movement Type</th><th style="width:16%">Rate (INR)</th><th>Indicative Transit Time</th></tr></thead>
            <tbody>
            <?php $sr=1; foreach($items as $r): ?>
                <tr>
                    <td style="text-align:center"><?= $sr++ ?></td>
                    <td><strong><?= e($r['movement_type']) ?></strong><?= !empty($r['specification']) ? '<br><span style="color:#6f7c89">'.e($r['specification']).'</span>' : '' ?></td>
                    <td class="amount"><?= money($r['unit_rate']) ?></td>
                    <td><?= e($r['transit_time'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
                <?php $sample=$items[0]; ?>
                <tr><td style="text-align:center"><?= $sr ?></td><td>Risk cover at <?= money($sample['fov_percentage']) ?>% on declared value</td><td class="amount">Additional</td><td>Charged at <?= money($sample['fov_percentage']) ?>% of declared value or ₹<?= money($sample['fov_minimum']) ?>, whichever is higher.</td></tr>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

    <div class="section-title" style="font-size:20px;margin-top:18px">Additional Charges and Key Notes</div>
    <table class="notes">
        <thead><tr><th>Particular</th><th>Details</th></tr></thead>
        <tbody>
            <tr><td><strong>Fuel Charges</strong></td><td>15% on freight charges or ₹150 per movement, whichever is higher.</td></tr>
            <?php
            $all=[]; foreach($rates as $items) foreach($items as $r) $all[]=$r;
            $maxEL=max(array_map(fn($x)=>(float)$x['el_charge'],$all));
            $maxODA=max(array_map(fn($x)=>(float)$x['oda_charge'],$all));
            $discounts=array_values(array_unique(array_map(fn($x)=>(float)$x['discount_percentage'],$all)));
            ?>
            <tr><td><strong>E/L Charges</strong></td><td><?= $maxEL>0 ? 'Up to ₹'.money($maxEL).' as applicable to the selected movement/asset rate.' : 'As applicable.' ?></td></tr>
            <tr><td><strong>ODA / Rural Location Charge</strong></td><td><?= $maxODA>0 ? 'Up to ₹'.money($maxODA).' as applicable to the selected movement/asset rate.' : 'As applicable.' ?></td></tr>
            <tr><td><strong>Packing</strong></td><td>Included in the above rates unless specifically mentioned otherwise.</td></tr>
            <tr><td><strong>Transit Time</strong></td><td>Transit time excludes the pickup date.</td></tr>
            <?php if(count($discounts)===1 && $discounts[0]>0): ?><tr><td><strong>Commercial Discount</strong></td><td><?= money($discounts[0]) ?>% discount applicable on configured billing subtotal.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <div class="footer">Eagle World Express &amp; Logistics | Mumbai | 022 6136 4000</div>
</section>

<section class="sheet page-break">
    <div class="topline"><div class="brand"><img src="logo.png" width="160px"></div><div class="company">Eagle World Express &amp; Logistics</div></div>
    <div class="section-title">Commercial and Operational Terms</div>
    <ol class="terms">
        <li>Fuel charge will be applicable at 15% of freight charges or ₹150 per movement, whichever is higher.</li>
        <li>GST at 18% will be applicable.</li>
        <li>Rates are applicable on a per-unit basis.</li>
        <li>Payment within 15 days after submission of invoices.</li>
        <li>Post confirmation from user, pickup will be done within 2 working days. Requests/confirmations received after 3:00 PM will be considered for the next working day. For rural locations, 2 additional days will be applicable.</li>
        <li>Pickup Cancellation: in case a confirmed pickup request is cancelled after arrangement or refused upon courier arrival, cancellation charges shall be applicable as per agreed commercial terms.</li>
        <li>RTO Charges: Return to Origin movements will be charged additionally at the applicable reverse freight rate from destination to origin.</li>
        <li>EWEL will not be responsible for any consignment held up by government authorities due to absence of valid documents not provided by the client.</li>
        <li>E/L / special location charges configured in the rate contract will be applicable where relevant.</li>
        <li>Validity of rates / charges will be as per signed agreement or written commercial confirmation.</li>
        <li>Bills shall not be withheld on account of PODs. Shipment receiving confirmation shall be provided via mail by client.</li>
        <li>Monthly movement annexure in Excel format, including delivery date, will be submitted for approval and attached to the invoice for billing purposes.</li>
        <li>Consignor copy will be provided at the time of shipment pickup.</li>
        <li>If a shipment is delivered in damaged condition, the damage must be recorded on the DRS/POD at delivery and EWEL must be notified on the same day.</li>
        <li>Risk cover will be charged at the configured percentage of declared value or the configured minimum risk-cover amount, whichever is higher.</li>
        <li>Asset value will be considered as per book value. The client shall provide purchase invoice / value document for claim purposes whenever required.</li>
        <li>Any damage claim should be reported within 24 hours of delivery. Claims received after this period may not be considered.</li>
        <li>As per applicable GST regulations, an e-way bill is mandatory for shipments with an asset value exceeding INR 49,999 and must be provided by the client along with the shipment.</li>
        <li>Mathadi, loader and unloader charges, if applicable, will be charged additionally.</li>
    </ol>
    <div class="signature">For Eagle World Express &amp; Logistics<br><br><br>Authorised Signatory</div>
    <div class="footer">Eagle World Express &amp; Logistics | B-31, Giriraj Industrial Estate, Andheri East, Mumbai - 400093 | 022 6136 4000</div>
</section>
</body>
</html>

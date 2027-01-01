<?php
include "db/mysql.php";
include "adminprotect.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


/* =========================================================
   FUNCTIONS
   ========================================================= */

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function showDate($date)
{
    if (empty($date) || substr((string)$date, 0, 10) === '0000-00-00') {
        return '-';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return h($date);
    }

    return date('d-m-Y', $timestamp);
}


/* =========================================================
   GET MANIFEST ID
   ========================================================= */

$manifest_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($manifest_id <= 0) {
    die('Invalid Manifest ID');
}


/* =========================================================
   FETCH MANIFEST HEADER
   ========================================================= */

$sqlHeader = "
    SELECT *
    FROM operation_manifest
    WHERE id = ?
    LIMIT 1
";

$stmtHeader = mysqli_prepare($conn, $sqlHeader);

mysqli_stmt_bind_param(
    $stmtHeader,
    "i",
    $manifest_id
);

mysqli_stmt_execute($stmtHeader);

$resultHeader =
    mysqli_stmt_get_result($stmtHeader);

$manifest =
    mysqli_fetch_assoc($resultHeader);

mysqli_stmt_close($stmtHeader);


if (!$manifest) {
    die('Manifest not found.');
}


/* =========================================================
   FETCH MANIFEST ITEMS
   =========================================================
   IMPORTANT:
   This is the same direct query structure that was already
   tested and confirmed to return all 5 records correctly.
   ========================================================= */

$sqlItems = "
    SELECT
        id,
        manifest_id,
        manifest_date,
        forwarding_no,
        co_courier,
        destination,
        quantity,
        actual_weight,
        length_cm,
        width_cm,
        height_cm,
        volumetric_weight,
        mode,
        awb_no,
        manifest_no,
        remark,
        added_by,
        movement_id
    FROM operation_manifest_items
    WHERE manifest_id = ?
    ORDER BY id ASC
";

$stmtItems = mysqli_prepare($conn, $sqlItems);

mysqli_stmt_bind_param(
    $stmtItems,
    "i",
    $manifest_id
);

mysqli_stmt_execute($stmtItems);

$resultItems =
    mysqli_stmt_get_result($stmtItems);


$items = array();

while ($row = mysqli_fetch_assoc($resultItems)) {

    $items[] = $row;
}

mysqli_stmt_close($stmtItems);

/* Restore historical manifest items from RTO, without counting a retained
   manifest item twice. Match by original manifest item ID, not AWB alone
   (one AWB may represent multiple physical boxes). */
$sqlRto = "SELECT manifest_item_id AS id, manifest_id, manifest_date,
    forwarding_no, co_courier, destination, quantity, actual_weight,
    length_cm, width_cm, height_cm, volumetric_weight, mode, awb_no,
    manifest_no, manifest_remark AS remark, movement_id, inscan_item_id,
    source_table
    FROM operation_rto WHERE manifest_id = ?
    AND TRIM(COALESCE(awb_no, '')) <> ''
    ORDER BY manifest_item_id ASC, inscan_item_id ASC";
$stmtRto = mysqli_prepare($conn, $sqlRto);
mysqli_stmt_bind_param($stmtRto, 'i', $manifest_id);
mysqli_stmt_execute($stmtRto);
$resultRto = mysqli_stmt_get_result($stmtRto);
$existingIds = [];
foreach ($items as $index => $item) {
    $existingIds[(string)$item['id']] = $index;
}
$seenRto = [];
while ($rto = mysqli_fetch_assoc($resultRto)) {
    $originalId = (int)($rto['id'] ?? 0);
    $rto['_is_rto'] = true;
    $rto['added_by'] = $manifest['added_by'] ?? '';
    if ($originalId > 0 && isset($existingIds[(string)$originalId])) {
        $index = $existingIds[(string)$originalId];
        foreach ($rto as $field => $value) {
            if (!isset($items[$index][$field]) || trim((string)$items[$index][$field]) === '') {
                $items[$index][$field] = $value;
            }
        }
        continue;
    }
    $key = $originalId > 0 ? 'item:'.$originalId : 'scan:'.($rto['inscan_item_id'] ?? '').'|'.$rto['awb_no'].'|'.$rto['movement_id'].'|'.$rto['forwarding_no'];
    if (isset($seenRto[$key])) continue;
    $seenRto[$key] = true;
    if ($originalId <= 0) $rto['id'] = 'rto:'.$key;
    $items[] = $rto;
}
mysqli_stmt_close($stmtRto);
/* Suppress empty placeholder rows after attempting RTO recovery. */
$items = array_values(array_filter($items, function($row) {
    return trim((string)($row['awb_no'] ?? '')) !== '';
}));



/* =========================================================
   TOTALS
   ========================================================= */

$total_dockets = count($items);

$total_qty = 0;
$total_weight = 0;

foreach ($items as $row) {

    $total_qty +=
        (float)($row['quantity'] ?? 0);

    $total_weight +=
        (float)($row['actual_weight'] ?? 0);
}


/* =========================================================
   FIRST ITEM FOR FALLBACK
   ========================================================= */

$firstItem =
    !empty($items)
        ? $items[0]
        : array();


/* =========================================================
   HEADER VALUES
   ========================================================= */

$manifest_no =
    !empty($manifest['manifest_no'])
        ? $manifest['manifest_no']
        : ($firstItem['manifest_no'] ?? '');


$manifest_date =
    !empty($manifest['manifest_date'])
        ? $manifest['manifest_date']
        : ($firstItem['manifest_date'] ?? '');


$through =
    !empty($manifest['co_courier'])
        ? $manifest['co_courier']
        : ($firstItem['co_courier'] ?? '');


$mode =
    !empty($manifest['shipping_mode'])
        ? $manifest['shipping_mode']
        : ($firstItem['mode'] ?? '');


$prepared_by =
    !empty($manifest['added_by'])
        ? $manifest['added_by']
        : ($firstItem['added_by'] ?? '');



/* Verification details stored on the manifest header. */
$verified_by = '';
foreach (['verified_by_name', 'verification_by_name', 'verifier_name', 'verified_by', 'verification_by'] as $field) {
    if (isset($manifest[$field]) && trim((string)$manifest[$field]) !== '') {
        $verified_by = $manifest[$field];
        break;
    }
}
/* Read the remark saved by operation_manifest_verify.php. */
$verification_remark = '';
$trailStmt = mysqli_prepare($conn, "SELECT remark FROM operation_manifest_trails WHERE manifest_id = ? AND action_type = 'Verified' ORDER BY action_date DESC LIMIT 1");
mysqli_stmt_bind_param($trailStmt, 'i', $manifest_id);
mysqli_stmt_execute($trailStmt);
$trailResult = mysqli_stmt_get_result($trailStmt);
$verificationTrail = mysqli_fetch_assoc($trailResult);
mysqli_stmt_close($trailStmt);
if ($verificationTrail) {
    $verification_remark = (string)($verificationTrail['remark'] ?? '');
}


/* =========================================================
   GET VENDOR / TO PARTY
   ========================================================= */

$to_party = '';

if (!empty($manifest['vendor_id'])) {

    $vendor_id = $manifest['vendor_id'];

    /*
     * Your manifest creation page supports different
     * vendor_master column names, so we do the same here.
     */

    $vendorIdColumn = '';
    $vendorNameColumn = '';


    /* Find vendor ID column */

    foreach (array('id', 'vendor_id') as $column) {

        $check = mysqli_query(
            $conn,
            "SHOW COLUMNS FROM vendor_master LIKE '" .
            mysqli_real_escape_string($conn, $column) .
            "'"
        );

        if ($check && mysqli_num_rows($check) > 0) {

            $vendorIdColumn = $column;

            break;
        }
    }


    /* Find vendor name column */

    foreach (
        array(
            'vendor_name',
            'vendorname',
            'name'
        ) as $column
    ) {

        $check = mysqli_query(
            $conn,
            "SHOW COLUMNS FROM vendor_master LIKE '" .
            mysqli_real_escape_string($conn, $column) .
            "'"
        );

        if ($check && mysqli_num_rows($check) > 0) {

            $vendorNameColumn = $column;

            break;
        }
    }


    if (
        $vendorIdColumn != '' &&
        $vendorNameColumn != ''
    ) {

        $vendorSQL = "
            SELECT `" . $vendorNameColumn . "` AS vendor_name
            FROM vendor_master
            WHERE `" . $vendorIdColumn . "` = ?
            LIMIT 1
        ";

        $vendorStmt =
            mysqli_prepare(
                $conn,
                $vendorSQL
            );

        mysqli_stmt_bind_param(
            $vendorStmt,
            "s",
            $vendor_id
        );

        mysqli_stmt_execute(
            $vendorStmt
        );

        $vendorResult =
            mysqli_stmt_get_result(
                $vendorStmt
            );

        $vendorRow =
            mysqli_fetch_assoc(
                $vendorResult
            );

        if ($vendorRow) {

            $to_party =
                $vendorRow['vendor_name'];
        }

        mysqli_stmt_close(
            $vendorStmt
        );
    }
}


/* Fallback */

if ($to_party == '') {
    $to_party = $through;
}


/* Enrich displayed rows without changing the proven direct manifest-item query. */
function mv_columns($conn,$table){
    $out=[]; $r=mysqli_query($conn,"SHOW COLUMNS FROM `".$table."`");
    while($x=mysqli_fetch_assoc($r))$out[$x['Field']]=true;
    mysqli_free_result($r);return $out;
}
function mv_pick($columns,$choices){foreach($choices as $c)if(isset($columns[$c]))return $c;return '';}
function mv_lookup($conn,$table,$awb,$fields){
    if(!$fields)return null;
    $select=[];foreach($fields as $alias=>$col)$select[]="`".$col."` AS `".$alias."`";
    $sql="SELECT ".implode(',',$select)." FROM `".$table."` WHERE `awb_no`=? LIMIT 1";
    $st=mysqli_prepare($conn,$sql);mysqli_stmt_bind_param($st,'s',$awb);mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);$row=mysqli_fetch_assoc($res);mysqli_stmt_close($st);return $row?:null;
}
$movementCols=mv_columns($conn,'tbl_movement_details');
$lpCols=mv_columns($conn,'lp_cartridge_movements');
$movementFields=[];
foreach(['client_name'=>['customer_name'],'origin'=>['from_branch_city','from_city','origin'],'destination'=>['to_branch_city','destination'],'city'=>['to_branch_city','to_city','destination_city','city','city_id'],'state'=>['to_branch_state','to_state','destination_state','state_name','state','state_id'],'pincode'=>['to_branch_pincode','to_pincode','destination_pincode','pincode','pin_code','postal_code'],'box_qty'=>['box_bag_qty','box_qty','bag_qty'],'box_no'=>['box_bag_no','box_no','bag_no'],'dispatch_at'=>['dispatch_datetime','dispatch_date','dispatched_at','dispatch_at']] as $alias=>$choices){
 $col=mv_pick($movementCols,$choices);if($col)$movementFields[$alias]=$col;
}
$lpFields=[];
foreach(['client_name'=>['customer_name'],'origin'=>['from_city','origin'],'destination'=>['city'],'city'=>['city','to_city','destination_city','city_id'],'state'=>['state','state_name','to_state','destination_state','state_id'],'pincode'=>['pincode','pin_code','to_pincode','destination_pincode','postal_code'],'box_qty'=>['box_bag_qty','box_qty','bag_qty'],'box_no'=>['box_bag_no','box_no','bag_no'],'dispatch_at'=>['dispatch_datetime','dispatch_date','dispatched_at','dispatch_at']] as $alias=>$choices){
 $col=mv_pick($lpCols,$choices);if($col)$lpFields[$alias]=$col;
}
/* Resolve movement origin IDs using the confirmed city_master schema. */
function mv_city_name($conn, $value, &$cache) {
    $value = trim((string)($value ?? ''));
    if ($value === '' || !ctype_digit($value)) return $value;
    $id = (int)$value;
    if ($id <= 0) return $value;
    if (!array_key_exists($id, $cache)) {
        $stmt = mysqli_prepare($conn, "SELECT cityname FROM city_master WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $city = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        $cache[$id] = trim((string)($city['cityname'] ?? ''));
    }
    return $cache[$id] !== '' ? $cache[$id] : $value;
}
/* Resolve state IDs when a compatible state master exists. */
function mv_state_name($conn,$value){
    static $cache=[],$schema=null;
    $value=trim((string)$value);
    if($value==='' || !ctype_digit($value))return $value;
    if(isset($cache[$value]))return $cache[$value];
    if($schema===null){
        $schema=[];
        foreach(['state_master','states'] as $table){
            try{$cols=mv_columns($conn,$table);}catch(Throwable $e){continue;}
            $id=mv_pick($cols,['id','state_id']);$name=mv_pick($cols,['statename','state_name','name']);
            if($id && $name)$schema[]=[$table,$id,$name];
        }
    }
    foreach($schema as [$table,$id,$name]){
        $st=mysqli_prepare($conn,"SELECT `$name` AS name FROM `$table` WHERE `$id`=? LIMIT 1");
        mysqli_stmt_bind_param($st,'s',$value);mysqli_stmt_execute($st);
        $r=mysqli_fetch_assoc(mysqli_stmt_get_result($st));mysqli_stmt_close($st);
        if(!empty($r['name']))return $cache[$value]=$r['name'];
    }
    return $cache[$value]=$value;
}
$cityNameCache=[];
$movementCache=[];$lpCache=[];
foreach($items as &$item){
 $awb=(string)$item['awb_no'];
 if(!array_key_exists($awb,$movementCache))$movementCache[$awb]=mv_lookup($conn,'tbl_movement_details',$awb,$movementFields);
 $detail=$movementCache[$awb];
 if($detail && isset($detail['origin'])) {
  $detail['origin']=mv_city_name($conn,$detail['origin'],$cityNameCache);
 }
 if(!$detail){
  if(!array_key_exists($awb,$lpCache))$lpCache[$awb]=mv_lookup($conn,'lp_cartridge_movements',$awb,$lpFields);
  $detail=$lpCache[$awb];
  if($detail && empty($detail['client_name']))$detail['client_name']='LP Cartridge Pvt. Ltd.';
 }
 if($detail){
  $detail['city']=mv_city_name($conn,$detail['city']??'',$cityNameCache);
  $detail['state']=mv_state_name($conn,$detail['state']??'');
 }
 $item['_detail']=$detail?:[];
}
unset($item);

/* Group physical bags by In-Scan header and non-empty box AWB.
   Count only bags represented in this manifest, not individual scanned AWBs. */
$inscanCols=mv_columns($conn,'operation_inscan_items');
$hasBoxAwbNo=isset($inscanCols['box_awb_no']);
$bagGroups=[];
$bagRefsCache=[];
foreach($items as $item){
    $movementId=(int)($item['movement_id']??0);
    $awb=(string)($item['awb_no']??'');
    $inscanRow=null;
    $exactInscanId=(int)($item['inscan_item_id']??0);
    if($exactInscanId>0){
        $st=mysqli_prepare($conn,"SELECT id,inscan_id,awb_no".($hasBoxAwbNo?",box_awb_no":"")." FROM operation_inscan_items WHERE id=? AND awb_no=? LIMIT 1");
        mysqli_stmt_bind_param($st,'is',$exactInscanId,$awb);mysqli_stmt_execute($st);
        $rs=mysqli_stmt_get_result($st);$inscanRow=mysqli_fetch_assoc($rs);mysqli_stmt_close($st);
    }
    if(!$inscanRow && $exactInscanId<=0 && $movementId>0){
        $st=mysqli_prepare($conn,"SELECT id,inscan_id,awb_no".($hasBoxAwbNo?",box_awb_no":"")." FROM operation_inscan_items WHERE movement_id=? AND awb_no=? ORDER BY id ASC LIMIT 1");
        mysqli_stmt_bind_param($st,'is',$movementId,$awb);mysqli_stmt_execute($st);
        $rs=mysqli_stmt_get_result($st);$inscanRow=mysqli_fetch_assoc($rs);mysqli_stmt_close($st);
    }
    if(!$inscanRow && $exactInscanId<=0 && $awb!==''){
        $st=mysqli_prepare($conn,"SELECT id,inscan_id,awb_no".($hasBoxAwbNo?",box_awb_no":"")." FROM operation_inscan_items WHERE awb_no=? ORDER BY id ASC LIMIT 1");
        mysqli_stmt_bind_param($st,'s',$awb);mysqli_stmt_execute($st);
        $rs=mysqli_stmt_get_result($st);$inscanRow=mysqli_fetch_assoc($rs);mysqli_stmt_close($st);
    }

    $inscanId=(int)($inscanRow['inscan_id']??0);
    $boxAwb=trim((string)($inscanRow['box_awb_no']??''));
    $groupKey=$inscanId>0 ? 'scan:'.$inscanId : 'item:'.$item['id'];
    $bagKey=$boxAwb!=='' && $inscanId>0 ? 'bag:'.$boxAwb : 'item:'.$item['id'];
    $refs=[];
    if($boxAwb!=='' && $inscanId>0){
        $cacheKey=$groupKey.'|'.$bagKey;
        if(!isset($bagRefsCache[$cacheKey])){
            $st=mysqli_prepare($conn,"SELECT awb_no FROM operation_inscan_items WHERE inscan_id=? AND TRIM(box_awb_no)=? ORDER BY id ASC");
            mysqli_stmt_bind_param($st,'is',$inscanId,$boxAwb);
            mysqli_stmt_execute($st);
            $rs=mysqli_stmt_get_result($st);
            $bagRefsCache[$cacheKey]=[];
            while($ref=mysqli_fetch_assoc($rs)){
                $value=trim((string)$ref['awb_no']);
                if($value!=='')$bagRefsCache[$cacheKey][]=$value;
            }
            mysqli_stmt_close($st);
        }
        $refs=$bagRefsCache[$cacheKey];
    }
    if($awb!=='')$refs[]=$awb;
    $refs=array_values(array_unique($refs));
    if(!isset($bagGroups[$groupKey][$bagKey])){
        $item['_refs']=$refs;
        $bagGroups[$groupKey][$bagKey]=$item;
    }else{
        $existing=&$bagGroups[$groupKey][$bagKey];
        $existing['_refs']=array_values(array_unique(array_merge($existing['_refs'],$refs)));
        $existing['actual_weight']=(float)$existing['actual_weight']+(float)$item['actual_weight'];
        unset($existing);
    }
}
$items=[];
foreach($bagGroups as $bags){
    $boxQty=count($bags);
    $seq=0;
    foreach($bags as $item){
        $item['_box_qty']=$boxQty;
        $item['_box_no']=(++$seq).'/'.$boxQty;
        $item['_ref_no']=implode(', ',$item['_refs']);
        $items[]=$item;
    }
}
/* Sort final manifest rows by forwarding number, with blanks last. */
usort($items, function ($a, $b) {
    $forwardingA = trim((string)($a['forwarding_no'] ?? ''));
    $forwardingB = trim((string)($b['forwarding_no'] ?? ''));
    if ($forwardingA === '') return $forwardingB === '' ? 0 : 1;
    if ($forwardingB === '') return -1;
    return strnatcasecmp($forwardingA, $forwardingB);
});

function mv_display($v){return trim((string)($v??'')) === '' ? '-' : h($v);}
function mv_datetime($v){if(!$v||$v==='0000-00-00 00:00:00')return '-';$t=strtotime($v);return $t?date('d/m/Y H:i',$t):h($v);}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manifest - <?php echo h($manifest_no); ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f0f2f5;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:12px}
.toolbar{max-width:1450px;margin:18px auto;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:0 15px}
.btn{border:0;border-radius:5px;padding:10px 16px;text-decoration:none;color:white;background:#475569;cursor:pointer}.btn.print{background:#1664bb}
.sheet{background:white;max-width:1450px;margin:0 auto 30px;padding:25px 20px;box-shadow:0 3px 20px #0001}
.head{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:18px}.logo{max-width:220px;max-height:75px;object-fit:contain}
h1{font-size:24px;margin:0 0 5px}h2{font-size:17px;margin:0 0 7px}.muted{color:#555}.meta{display:flex;flex-wrap:wrap;gap:12px 30px;margin-bottom:18px;padding:12px;background:#f8fafc;border:1px solid #d9dfe6}
.table-wrap{width:100%;overflow-x:auto}table{border-collapse:collapse;width:100%;font-size:12px}th,td{border:1px solid #a4a4a4;padding:7px 5px;text-align:left;vertical-align:middle;white-space:nowrap}th{background:#e9eef5;font-weight:700}td.num{text-align:right}td.center{text-align:center}
.ref-nos{white-space:normal;min-width:110px;max-width:240px;overflow-wrap:anywhere}.summary{margin-top:15px;display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;font-weight:bold}.sign{display:flex;justify-content:space-between;margin-top:65px}
.verification{margin-top:18px;padding:12px;border:1px solid #d9dfe6;display:grid;gap:8px;overflow-wrap:anywhere;break-inside:avoid}
.note{margin-top:15px;color:#666;font-size:11px}
@media print{@page{size:A4 landscape;margin:8mm}body{background:#fff}.toolbar,.note{display:none}.sheet{max-width:none;margin:0;padding:0;box-shadow:none}.table-wrap{overflow:visible}table{font-size:9px}th,td{padding:4px 3px;white-space:normal;overflow-wrap:anywhere}thead{display:table-header-group}tr{break-inside:avoid}.head{margin-bottom:10px}.meta{padding:7px;margin-bottom:10px}.sign{margin-top:35px}}
</style></head><body>
<div class="toolbar"><a class="btn" href="operation_dashboard_records.php?view=manifest_created">← Back</a><button class="btn print" onclick="window.print()">Print Manifest</button></div>
<main class="sheet">
<div class="head"><div><h1>MANIFEST</h1><h2>Eagle World Express</h2><div class="muted">B-31, Giriraj Industrial Estate, Mahakali Caves Road, Andheri (East), Mumbai - 400093</div></div><img class="logo" src="images/manifest_logo.png" alt="Eagle World Express"></div>
<div class="meta"><span><strong>Manifest No.:</strong> <?php echo h($manifest_no); ?></span><span><strong>Manifest Date:</strong> <?php echo showDate($manifest_date); ?></span><span><strong>To Vendor:</strong> <?php echo h($to_party); ?></span><span><strong>Through Vendor:</strong> <?php echo h($through); ?></span></div>
<div class="table-wrap"><table><thead><tr><th>Sr. No.</th><th>Ref No.</th><th>Client Name</th><th>Origin</th><th>Destination</th><th>City</th><th>State</th><th>Pincode</th><th>Forwarding No.</th><th>Box / Bag Qty</th><th>Box / Bag No.</th><th>Weight (Kg)</th><th>Mode</th><th>Dispatch Date</th></tr></thead><tbody>
<?php if(!$items): ?><tr><td colspan="14" class="center">No Manifest Item Records Found.</td></tr><?php endif; ?>
<?php $sr_no = 1; foreach($items as $row):
 $d=$row['_detail'];
 $origin=trim((string)($d['origin']??''));
 if($origin==='')$origin='Mumbai';
 $destination=trim((string)($row['destination']??''));
 if($destination==='')$destination=trim((string)($d['destination']??''));
 $dispatch=$manifest['added_date']??null;
 ?>
<tr><td class="center"><?php echo $sr_no++; ?></td><td class="ref-nos"><?php echo h($row['_ref_no']??$row['awb_no']); ?></td><td><?php echo mv_display($d['client_name']??''); ?></td><td><?php echo h($origin); ?></td><td><?php echo mv_display($destination); ?></td><td><?php echo mv_display($d['city']??''); ?></td><td><?php echo mv_display($d['state']??''); ?></td><td><?php echo mv_display($d['pincode']??''); ?></td><td><?php echo mv_display($row['forwarding_no']); ?></td><td class="num"><?php echo (int)($row['_box_qty']??1); ?></td><td><?php echo h($row['_box_no']??'1/1'); ?></td><td class="num"><?php echo number_format((float)$row['actual_weight'],3); ?></td><td><?php echo mv_display($row['mode']); ?></td><td><?php echo showDate($dispatch); ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="summary"><span>Total Dockets: <?php echo (int)$total_dockets; ?></span><span>Total Weight: <?php echo number_format($total_weight,3); ?> Kg</span></div>
<div class="verification"><div><strong>Verified By:</strong> <?php echo h($verified_by !== '' ? $verified_by : '-'); ?></div><div><strong>Verification Remark:</strong> <?php echo nl2br(h($verification_remark !== '' ? $verification_remark : '-')); ?></div></div>
<div class="sign"><span>Prepared By: <?php echo h($prepared_by); ?></span><span>________________________<br><br>Authorized Signatory</span></div>
<p class="note">Origin defaults to Mumbai when no source origin is available. Box / Bag Qty and Box / Bag No. count distinct bags represented in this manifest per In-Scan. Ref No. lists the AWBs assigned to each bag. Dispatch Date is shown only when available.</p>
</main></body></html>

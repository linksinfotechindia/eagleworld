<?php
/* Eagle World Express - Vendor Billing common helpers */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once "db/mysql.php";
include_once "adminprotect.php";

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection not available.");
}
$conn->set_charset('utf8mb4');

function vb_h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function vb_money($v){ return number_format((float)$v, 2); }
function vb_clean($v){ return trim((string)$v); }
function vb_qty($v){ return rtrim(rtrim(number_format((float)$v,2,'.',''),'0'),'.'); }
function vb_rate_categories(){ return ['Local','NCR','Metro','Semi metro','Rural','remote','special destination','Crosing']; }
function vb_norm_category($v){
    $v=trim(preg_replace('/\s+/', ' ', (string)$v));
    $key=strtolower($v);
    $map=[
        'local'=>'Local','ncr'=>'NCR','metro'=>'Metro','semi metro'=>'Semi metro','semi-metro'=>'Semi metro',
        'rural'=>'Rural','remote'=>'remote','special destination'=>'special destination',
        'crossing'=>'Crosing','crosing'=>'Crosing'
    ];
    return $map[$key] ?? $v;
}
function vb_rate_label($v){ return ['pickup'=>'Only Pickup','delivery'=>'Only Delivery','pickup_delivery'=>'Pickup + Delivery'][$v] ?? $v; }
function vb_redirect($page,$message,$type='success',$extra=[]){
    $q=array_merge($extra,['msg'=>$message,'type'=>$type]);
    header('Location: '.$page.'?'.http_build_query($q)); exit;
}
function vb_table_columns(mysqli $conn,$table){
    static $cache=[]; if(isset($cache[$table])) return $cache[$table];
    $safe=str_replace('`','',$table); $res=$conn->query("SHOW COLUMNS FROM `{$safe}`"); $cols=[];
    if($res){ while($r=$res->fetch_assoc()) $cols[]=$r['Field']; }
    return $cache[$table]=$cols;
}
function vb_has_col(mysqli $conn,$table,$col){ return in_array($col,vb_table_columns($conn,$table),true); }
function vb_asset_columns(mysqli $conn){
    $cols=vb_table_columns($conn,'asset_type_master');
    // Vendor billing must use main_bill_category as requested. asset_name is only a fallback.
    $name=in_array('main_bill_category',$cols,true)?'main_bill_category':(in_array('asset_name',$cols,true)?'asset_name':null);
    return ['id'=>in_array('id',$cols,true)?'id':null,'name'=>$name];
}
function vb_asset_name(mysqli $conn,$assetValue){
    if($assetValue===null || $assetValue==='') return '';
    $ac=vb_asset_columns($conn);
    if($ac['id'] && $ac['name'] && ctype_digit((string)$assetValue)){
        $sql="SELECT `{$ac['name']}` FROM asset_type_master WHERE `{$ac['id']}`=? LIMIT 1";
        $st=$conn->prepare($sql); $id=(int)$assetValue; $st->bind_param('i',$id); $st->execute();
        $r=$st->get_result()->fetch_row(); $st->close(); if($r && $r[0] !== '') return trim((string)$r[0]);
    }
    return trim((string)$assetValue);
}
function vb_asset_id(mysqli $conn,$assetValue){
    if($assetValue===null || $assetValue==='') return 0;
    if(ctype_digit((string)$assetValue)) return (int)$assetValue;
    $ac=vb_asset_columns($conn); if(!$ac['id'] || !$ac['name']) return 0;
    $sql="SELECT MIN(`{$ac['id']}`) FROM asset_type_master WHERE LOWER(TRIM(`{$ac['name']}`))=LOWER(TRIM(?))";
    $st=$conn->prepare($sql); $v=(string)$assetValue; $st->bind_param('s',$v); $st->execute(); $r=$st->get_result()->fetch_row(); $st->close();
    return ($r && $r[0])?(int)$r[0]:0;
}
function vb_asset_category_id(mysqli $conn,$category){
    $ac=vb_asset_columns($conn); if(!$ac['id'] || !$ac['name']) return 0;
    $sql="SELECT MIN(`{$ac['id']}`) FROM asset_type_master WHERE LOWER(TRIM(`{$ac['name']}`))=LOWER(TRIM(?)) AND TRIM(COALESCE(`{$ac['name']}`,''))<>''";
    $st=$conn->prepare($sql); $v=trim((string)$category); $st->bind_param('s',$v); $st->execute(); $r=$st->get_result()->fetch_row(); $st->close();
    return ($r && $r[0])?(int)$r[0]:0;
}
function vb_vendor_name(mysqli $conn,$vendorId){
    $st=$conn->prepare("SELECT vendor_name FROM vendor_master WHERE id=? LIMIT 1"); $id=(int)$vendorId; $st->bind_param('i',$id); $st->execute();
    $r=$st->get_result()->fetch_assoc(); $st->close(); return $r?$r['vendor_name']:'Vendor #'.$vendorId;
}
function vb_vendor_label(mysqli $conn,$vendorId){
    $st=$conn->prepare("SELECT vendor_name,vendor_code FROM vendor_master WHERE id=? LIMIT 1"); $id=(int)$vendorId; $st->bind_param('i',$id); $st->execute();
    $r=$st->get_result()->fetch_assoc(); $st->close(); if(!$r) return 'Vendor #'.$vendorId;
    return trim($r['vendor_name'].(!empty($r['vendor_code'])?' ('.$r['vendor_code'].')':''));
}
function vb_ensure_rate_asset_category(mysqli $conn){
    $cols=vb_table_columns($conn,'vendor_billing_rate_master');
    if($cols && !in_array('asset_category',$cols,true)){
        if(!$conn->query("ALTER TABLE vendor_billing_rate_master ADD COLUMN asset_category VARCHAR(150) DEFAULT NULL AFTER asset_type_id")){
            die('Unable to add asset_category to vendor_billing_rate_master: '.vb_h($conn->error));
        }
        // Backfill from the requested main_bill_category when possible.
        $ac=vb_asset_columns($conn);
        if($ac['id'] && $ac['name']){
            $conn->query("UPDATE vendor_billing_rate_master r LEFT JOIN asset_type_master a ON a.`{$ac['id']}`=r.asset_type_id SET r.asset_category=a.`{$ac['name']}` WHERE (r.asset_category IS NULL OR TRIM(r.asset_category)='')");
        }
    }
}
vb_ensure_rate_asset_category($conn);

function vb_service_date($m,$service,$basis='service'){
    $fallback=!empty($m['awb_date'])?substr((string)$m['awb_date'],0,10):(!empty($m['initate_date'])?substr((string)$m['initate_date'],0,10):date('Y-m-d'));
    if($basis==='awb') return $fallback;
    if($service==='pickup' && !empty($m['pickup_date'])) return substr((string)$m['pickup_date'],0,10);
    if(($service==='delivery'||$service==='pickup_delivery') && !empty($m['delivered_date'])) return substr((string)$m['delivered_date'],0,10);
    return $fallback;
}
function vb_find_rate(mysqli $conn,$vendorId,$service,$assetId,$category,$qty,$date){
    $assetCategory=vb_asset_name($conn,$assetId);
    if($assetCategory==='' || $category==='') return null;
    $category=vb_norm_category($category);
    $sql="SELECT * FROM vendor_billing_rate_master
          WHERE vendor_id=? AND rate_for=?
            AND LOWER(TRIM(COALESCE(asset_category,'')))=LOWER(TRIM(?))
            AND LOWER(TRIM(rate_category))=LOWER(TRIM(?))
            AND ? BETWEEN qty_from AND qty_to AND is_active=1
          ORDER BY id DESC LIMIT 1";
    $st=$conn->prepare($sql); $v=(int)$vendorId; $q=(float)$qty;
    $st->bind_param('isssd',$v,$service,$assetCategory,$category,$q); $st->execute(); $r=$st->get_result()->fetch_assoc(); $st->close(); return $r?:null;
}
function vb_already_billed(mysqli $conn,$movementId,$awb,$service){
    if($movementId){
        $sql="SELECT 1 FROM vendor_bill_details d INNER JOIN vendor_bills b ON b.id=d.bill_id WHERE d.movement_id=? AND d.service_type=? AND b.status<>'Cancelled' LIMIT 1";
        $st=$conn->prepare($sql); $mid=(int)$movementId; $st->bind_param('is',$mid,$service);
    } else {
        $sql="SELECT 1 FROM vendor_bill_details d INNER JOIN vendor_bills b ON b.id=d.bill_id WHERE d.awb_no=? AND d.service_type=? AND b.status<>'Cancelled' LIMIT 1";
        $st=$conn->prepare($sql); $st->bind_param('ss',$awb,$service);
    }
    $st->execute(); $found=(bool)$st->get_result()->fetch_row(); $st->close(); return $found;
}
function vb_bill_no(mysqli $conn){
    $prefix='EWE/VB/'.date('Ym').'/';
    $st=$conn->prepare("SELECT bill_no FROM vendor_bills WHERE bill_no LIKE CONCAT(?, '%') ORDER BY id DESC LIMIT 1"); $st->bind_param('s',$prefix); $st->execute();
    $r=$st->get_result()->fetch_row(); $st->close(); $seq=1;
    if($r && preg_match('/(\\d+)$/',$r[0],$m)) $seq=((int)$m[1])+1;
    return $prefix.str_pad((string)$seq,4,'0',STR_PAD_LEFT);
}
function vb_page_top($title,$subtitle=''){ ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eagle World Express - <?=vb_h($title)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--navy:#0f2742;--wine:#8f342c;--soft:#f4f7fb;--line:#dce3ec} body{background:var(--soft);font-size:13px;color:#24364b}.page-shell{max-width:1900px;margin:0 auto;padding:22px}.hero{background:linear-gradient(135deg,#0f2742,#183b60);color:#fff;border-radius:18px;padding:24px 28px;box-shadow:0 12px 35px rgba(15,39,66,.18)}.hero h3{font-weight:800;margin:0}.hero small{opacity:.82}.card{border:0;border-radius:16px;box-shadow:0 5px 22px rgba(15,39,66,.07)}.card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:17px 20px;font-weight:800;color:var(--navy)}.form-label{font-weight:700;font-size:12px}.form-control,.form-select{min-height:41px;font-size:13px}.btn-primary{background:var(--navy);border-color:var(--navy)}.table thead th{background:var(--navy);color:#fff;white-space:nowrap;font-size:11px;padding:10px 8px}.table td{vertical-align:middle}.money{text-align:right;font-variant-numeric:tabular-nums}.missing{background:#fff3cd!important}.small-muted{font-size:11px;color:#6c757d}.module-nav{display:flex;gap:8px;flex-wrap:wrap}.module-nav .btn{font-size:12px}.stat-card h3{font-weight:800;color:var(--navy)}.rate-table{min-width:1250px}.matrix-wrap{overflow:auto;max-height:68vh}.action-bar{position:sticky;bottom:0;background:rgba(244,247,251,.96);backdrop-filter:blur(8px);padding:12px 0;z-index:10}@media(max-width:991px){.page-shell{padding:12px}.hero{padding:18px}}
</style></head><body><div class="page-shell">
<div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h3><i class="bi bi-cash-stack me-2"></i><?=vb_h($title)?></h3><small><?=vb_h($subtitle ?: 'Eagle World Express Vendor Billing')?></small></div><div class="module-nav"><a class="btn btn-sm btn-light" href="vendor_billing_dashboard.php">Dashboard</a><a class="btn btn-sm btn-light" href="vendor_billing_rate_master.php">Rate Master</a><a class="btn btn-sm btn-light" href="vendor_billing_rate_bulk_upload.php">Bulk Upload</a><a class="btn btn-sm btn-light" href="vendor_billing_generate.php">Generate Bill</a><a class="btn btn-sm btn-light" href="vendor_billing_view.php">View Bills</a><a class="btn btn-sm btn-outline-light" href="index.php">Main Dashboard</a></div></div>
<?php if(isset($_GET['msg'])): ?><div class="alert alert-<?=vb_h($_GET['type']??'success')?> alert-dismissible fade show"><?=vb_h($_GET['msg'])?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php }
function vb_page_bottom(){ ?><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></div></body></html><?php }
?>

<?php
require_once 'vendor_billing_common.php';
$ac=vb_asset_columns($conn);
$rateCategories=vb_rate_categories();
$selectedVendor=(int)($_GET['vendor_id']??$_POST['vendor_id']??0);
$vendors=[];$res=$conn->query("SELECT id,vendor_name,vendor_code FROM vendor_master WHERE COALESCE(isactive,1)=1 ORDER BY vendor_name");while($res&&$r=$res->fetch_assoc())$vendors[]=$r;

function vb_bulk_service($v){
    $k=strtolower(trim((string)$v));
    $map=['pickup'=>'pickup','only pickup'=>'pickup','delivery'=>'delivery','only delivery'=>'delivery','pickup_delivery'=>'pickup_delivery','pickup + delivery'=>'pickup_delivery','pickup and delivery'=>'pickup_delivery'];
    return $map[$k]??'';
}
function vb_bulk_calc($v){
    $k=strtolower(trim((string)$v));
    return in_array($k,['flat','flat rate'],true)?'flat':'per_unit';
}
function vb_xlsx_rows($file){
    if(!class_exists('ZipArchive')) throw new RuntimeException('XLSX upload requires PHP ZipArchive. Please upload CSV if ZipArchive is unavailable.');
    $zip=new ZipArchive(); if($zip->open($file)!==true) throw new RuntimeException('Unable to open XLSX file.');
    $shared=[]; $s=$zip->getFromName('xl/sharedStrings.xml');
    if($s!==false){ $xml=simplexml_load_string($s); if($xml){ foreach($xml->si as $si){ $parts=[]; if(isset($si->t))$parts[]=(string)$si->t; foreach($si->r as $r)$parts[]=(string)$r->t; $shared[]=implode('',$parts); } } }
    $sheet=$zip->getFromName('xl/worksheets/sheet1.xml'); if($sheet===false){$zip->close();throw new RuntimeException('Unable to read the first worksheet.');}
    $xml=simplexml_load_string($sheet); $rows=[];
    foreach($xml->sheetData->row as $row){ $out=[]; foreach($row->c as $c){ $ref=(string)$c['r']; preg_match('/([A-Z]+)/',$ref,$m); $letters=$m[1]??'A'; $idx=0; for($i=0;$i<strlen($letters);$i++)$idx=$idx*26+(ord($letters[$i])-64); $idx--; $type=(string)$c['t']; $val=isset($c->v)?(string)$c->v:''; if($type==='s')$val=$shared[(int)$val]??''; elseif($type==='inlineStr' && isset($c->is->t))$val=(string)$c->is->t; $out[$idx]=$val; } if($out){ksort($out);$max=max(array_keys($out));$full=[];for($i=0;$i<=$max;$i++)$full[]=$out[$i]??'';$rows[]=$full;} }
    $zip->close(); return $rows;
}
function vb_upload_rows($tmp,$ext){
    if($ext==='csv'){
        $rows=[];$h=fopen($tmp,'r');if(!$h)throw new RuntimeException('Unable to read CSV file.');while(($r=fgetcsv($h))!==false)$rows[]=$r;fclose($h);return $rows;
    }
    if($ext==='xlsx') return vb_xlsx_rows($tmp);
    throw new RuntimeException('Only CSV and XLSX files are supported.');
}

if(isset($_GET['template'])){
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="vendor_rate_bulk_upload_template.csv"'); echo "\xEF\xBB\xBF";
    $o=fopen('php://output','w'); fputcsv($o,['Vendor Code','Rate For','Asset / Main Bill Category','Rate Category','Qty From','Qty To','Rate','Calculation Type']);
    fputcsv($o,['V001','Only Pickup','Laptop','Local','1','1','100','per_unit']);
    fputcsv($o,['V001','Pickup + Delivery','Desktop','Metro','6','10','850','flat']); fclose($o); exit;
}

$summary=null;$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['upload_rates'])){
    try{
        if(empty($_FILES['rate_file']['tmp_name']) || !is_uploaded_file($_FILES['rate_file']['tmp_name'])) throw new RuntimeException('Please select a CSV or XLSX file.');
        $ext=strtolower(pathinfo($_FILES['rate_file']['name'],PATHINFO_EXTENSION)); $raw=vb_upload_rows($_FILES['rate_file']['tmp_name'],$ext);
        if(count($raw)<2) throw new RuntimeException('The upload file has no data rows.');
        $header=array_map(fn($x)=>strtolower(trim((string)$x)),$raw[0]);
        $aliases=[
            'vendor_code'=>['vendor code','vendor_code'], 'rate_for'=>['rate for','rate_for'], 'asset_category'=>['asset / main bill category','asset','main bill category','main_bill_category','asset_category'],
            'rate_category'=>['rate category','rate_category'],'qty_from'=>['qty from','qty_from'],'qty_to'=>['qty to','qty_to'],'rate'=>['rate'],'calculation_type'=>['calculation type','calculation_type','calculation']
        ];
        $idx=[];foreach($aliases as $key=>$names){foreach($names as $n){$p=array_search($n,$header,true);if($p!==false){$idx[$key]=$p;break;}}}
        foreach(['rate_for','asset_category','rate_category','qty_from','qty_to','rate'] as $req)if(!isset($idx[$req]))throw new RuntimeException('Missing required column: '.$req);
        if(!$selectedVendor && !isset($idx['vendor_code'])) throw new RuntimeException('Select a vendor on this page or include Vendor Code in the upload file.');
        $inserted=0;$updated=0;$skipped=0;$conn->begin_transaction();
        foreach(array_slice($raw,1) as $n=>$r){
            $line=$n+2; if(!array_filter($r,fn($x)=>trim((string)$x)!==''))continue;
            $vendorId=$selectedVendor;
            if(!$vendorId){$code=trim((string)($r[$idx['vendor_code']]??''));$st=$conn->prepare("SELECT id FROM vendor_master WHERE LOWER(TRIM(vendor_code))=LOWER(TRIM(?)) LIMIT 1");$st->bind_param('s',$code);$st->execute();$vr=$st->get_result()->fetch_row();$st->close();$vendorId=$vr?(int)$vr[0]:0;if(!$vendorId){$errors[]="Row {$line}: Vendor Code '{$code}' not found.";$skipped++;continue;}}
            $service=vb_bulk_service($r[$idx['rate_for']]??''); $assetCategory=trim((string)($r[$idx['asset_category']]??'')); $assetId=vb_asset_category_id($conn,$assetCategory); $cat=vb_norm_category($r[$idx['rate_category']]??'');
            $qf=(float)($r[$idx['qty_from']]??0);$qt=(float)($r[$idx['qty_to']]??0);$rate=(float)($r[$idx['rate']]??0);$calc=vb_bulk_calc(isset($idx['calculation_type'])?($r[$idx['calculation_type']]??''):'per_unit');
            if(!$service||!$assetId||!in_array($cat,vb_rate_categories(),true)||$qf<=0||$qt<$qf){$errors[]="Row {$line}: Invalid Rate For, Asset, Rate Category or quantity slab.";$skipped++;continue;}
            $find=$conn->prepare("SELECT id FROM vendor_billing_rate_master WHERE vendor_id=? AND rate_for=? AND LOWER(TRIM(asset_category))=LOWER(TRIM(?)) AND LOWER(TRIM(rate_category))=LOWER(TRIM(?)) AND qty_from=? AND qty_to=? LIMIT 1");$find->bind_param('isssdd',$vendorId,$service,$assetCategory,$cat,$qf,$qt);$find->execute();$ex=$find->get_result()->fetch_row();$find->close();
            if($ex){$id=(int)$ex[0];$st=$conn->prepare("UPDATE vendor_billing_rate_master SET asset_type_id=?,asset_category=?,rate=?,calculation_type=?,effective_from=NULL,effective_to=NULL,remarks=NULL,is_active=1,updated_at=NOW() WHERE id=?");$st->bind_param('isdsi',$assetId,$assetCategory,$rate,$calc,$id);$st->execute();$st->close();$updated++;}
            else{$userId=(int)($_SESSION['employee_id']??$_SESSION['user_id']??0);$st=$conn->prepare("INSERT INTO vendor_billing_rate_master(vendor_id,rate_for,asset_type_id,asset_category,rate_category,qty_from,qty_to,rate,calculation_type,effective_from,effective_to,remarks,is_active,created_by) VALUES(?,?,?,?,?,?,?,?,?,NULL,NULL,NULL,1,?)");$st->bind_param('isissdddsi',$vendorId,$service,$assetId,$assetCategory,$cat,$qf,$qt,$rate,$calc,$userId);$st->execute();$st->close();$inserted++;}
        }
        $conn->commit();$summary=['inserted'=>$inserted,'updated'=>$updated,'skipped'=>$skipped];
    }catch(Throwable $e){if($conn->errno===0 || true){try{$conn->rollback();}catch(Throwable $ignore){}}$errors[]=$e->getMessage();}
}

vb_page_top('Vendor Rate Bulk Upload','Upload multiple vendor billing rates using CSV or XLSX.'); ?>
<div class="card mb-4"><div class="card-header"><i class="bi bi-download me-2"></i>Step 1 — Download Template</div><div class="card-body d-flex flex-wrap gap-2 align-items-center"><a class="btn btn-outline-success" href="?template=1"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Download CSV Template</a><span class="text-muted">Columns: Vendor Code, Rate For, Asset / Main Bill Category, Rate Category, Qty From, Qty To, Rate, Calculation Type.</span></div></div>
<?php if($summary):?><div class="alert alert-success"><strong>Upload completed.</strong> Inserted: <?=$summary['inserted']?>, Updated: <?=$summary['updated']?>, Skipped: <?=$summary['skipped']?>.</div><?php endif;?>
<?php if($errors):?><div class="alert alert-warning"><strong>Upload messages:</strong><ul class="mb-0 mt-2"><?php foreach(array_slice($errors,0,50) as $e):?><li><?=vb_h($e)?></li><?php endforeach;?></ul><?php if(count($errors)>50):?><div class="mt-2">Only first 50 messages are shown.</div><?php endif;?></div><?php endif;?>
<div class="card"><div class="card-header"><i class="bi bi-upload me-2"></i>Step 2 — Upload Vendor Rates</div><div class="card-body"><form method="post" enctype="multipart/form-data" class="row g-3 align-items-end"><div class="col-md-4"><label class="form-label">Vendor</label><select class="form-select" name="vendor_id"><option value="">Use Vendor Code from file</option><?php foreach($vendors as $v):?><option value="<?=$v['id']?>" <?=$selectedVendor===$v['id']?'selected':''?>><?=vb_h($v['vendor_name'].(!empty($v['vendor_code'])?' ('.$v['vendor_code'].')':''))?></option><?php endforeach;?></select><div class="form-text">If selected, the same vendor is applied to all uploaded rows.</div></div><div class="col-md-5"><label class="form-label">CSV / XLSX File <span class="text-danger">*</span></label><input type="file" class="form-control" name="rate_file" accept=".csv,.xlsx" required></div><div class="col-md-3"><button class="btn btn-primary w-100" name="upload_rates" value="1"><i class="bi bi-cloud-arrow-up me-1"></i>Upload Rates</button></div></form>
<div class="rule-box mt-4"><strong>Allowed Rate Categories:</strong> <?=vb_h(implode(', ',$rateCategories))?><br><strong>Allowed Rate For:</strong> Only Pickup, Only Delivery, Pickup + Delivery.<br><strong>Calculation Type:</strong> per_unit or flat. Existing matching rows are updated automatically.</div></div></div>
<?php vb_page_bottom(); ?>

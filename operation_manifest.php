<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
$user_clients=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';

if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
$pageheading=' Manifest';
$errors=array();

function mf_post($k,$d=''){return isset($_POST[$k])?trim((string)$_POST[$k]):$d;}
/* JSON must never silently fail when an AWB contains legacy non-UTF8 customer/branch data. */
function mf_json_clean($value){
    if(is_array($value)){
        foreach($value as $key=>$item)$value[$key]=mf_json_clean($item);
        return $value;
    }
    if(is_string($value)){
        if(function_exists('mb_convert_encoding'))return mb_convert_encoding($value,'UTF-8','UTF-8');
        if(function_exists('iconv')){
            $fixed=@iconv('UTF-8','UTF-8//IGNORE',$value);
            if($fixed!==false)return $fixed;
        }
    }
    return $value;
}
function mf_json_response($payload){
    $flags=defined('JSON_INVALID_UTF8_SUBSTITUTE')?JSON_INVALID_UTF8_SUBSTITUTE:0;
    $json=json_encode($payload,$flags);
    if($json===false)$json=json_encode(mf_json_clean($payload));
    if($json===false)$json='{"success":false,"message":"Unable to encode AWB data as JSON."}';
    echo $json;
}

function mf_bind($s,$t,&$v){$p=array($t);foreach($v as &$x)$p[]=&$x;return call_user_func_array(array($s,'bind_param'),$p);}
function mf_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;mf_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);return $a;
}
function mf_one($c,$q,$t='',$p=array()){$a=mf_all($c,$q,$t,$p);return $a?$a[0]:null;}
function mf_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;mf_bind($s,$t,$v);}
    mysqli_stmt_execute($s);mysqli_stmt_close($s);
}
function mf_table($c,$t){
    $r=mf_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));
    return $r&&(int)$r['c']>0;
}
function mf_column($c,$table,$candidates){
    foreach($candidates as $col){
        $r=mf_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($table,$col));
        if($r&&(int)$r['c']>0)return $col;
    }
    return '';
}
function mf_next_no($c,$date){
    // Serialize allocation using a persistent counter, inside the save transaction.
    mf_exec($c,"UPDATE operation_manifest_sequence SET last_no=last_no+1 WHERE id=1");
    $r=mf_one($c,"SELECT last_no FROM operation_manifest_sequence WHERE id=1 FOR UPDATE");
    if(!$r)throw new Exception('Manifest sequence is not initialized. Run the upgrade SQL.');
    return 'EWE/MF/'.date('ymd',strtotime($date)).'/'.str_pad((string)$r['last_no'],4,'0',STR_PAD_LEFT);
}
function mf_client_allowed($cid,$user_clients){
    if($user_clients==='')return true;
    $ids=array_filter(array_map('intval',explode(',',$user_clients)));
    return in_array((int)$cid,$ids,true);
}

function mf_record_key($source,$id){
    return ($source==='lp'?'l':'t').(int)$id;
}
function mf_parse_record_key($key){
    $key=trim((string)$key);
    if(!preg_match('/^([tl])(\d+)$/',$key,$m))return null;
    return array(
        'source'=>$m[1]==='l'?'lp':'movement',
        'id'=>(int)$m[2]
    );
}

foreach(array('operation_manifest','operation_manifest_items','operation_inscan_items','operation_status_trails','operation_manifest_sequence') as $t){
    if(!mf_table($conn,$t))$errors[]="Required table {$t} is missing. Run operation_manifest_tables.sql.";
}

/* Vendor master is used dynamically because existing projects may use vendor_name/name/vendorname. */
$vendor_id_col=mf_column($conn,'vendor_master',array('id','vendor_id'));
$vendor_name_col=mf_column($conn,'vendor_master',array('vendor_name','vendorname','name'));
$vendor_active_col=mf_column($conn,'vendor_master',array('isactive','is_active','status'));
$vendors=array();
if(!$vendor_id_col||!$vendor_name_col){
    $errors[]='vendor_master must contain an ID column (id/vendor_id) and vendor name column (vendor_name/vendorname/name).';
}else{
    $q="SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master";
    if($vendor_active_col==='isactive'||$vendor_active_col==='is_active')$q.=" WHERE `{$vendor_active_col}`='1'";
    $q.=" ORDER BY `{$vendor_name_col}`";
    try{$vendors=mf_all($conn,$q);}catch(Throwable $e){$errors[]=$e->getMessage();}
}

/* Support scanning either the AWB or Challan number in both movement sources. */
$mf_movement_challan=mf_column($conn,'tbl_movement_details',array('challan_no','challan_number','challan','challanno'));
$mf_lp_challan=mf_column($conn,'lp_cartridge_movements',array('challan_no','challan_number','challan','challanno'));
$mf_movement_scan="m.awb_no=?".($mf_movement_challan!==''?" OR m.`{$mf_movement_challan}`=?":'');
$mf_lp_scan="l.awb_no=?".($mf_lp_challan!==''?" OR l.`{$mf_lp_challan}`=?":'');

/* Read the exact source movement and its saved In-Scan snapshot. */
function mf_load($c,$source,$id,$clients,$lock=false){
    $lp=$source==='lp';
    $table=$lp?'lp_cartridge_movements':'tbl_movement_details';
    $fields=$lp?"0 customer_id, 'LP Cartridge Pvt. Ltd.' customer_name, branch_code to_branch_code, company_name to_branch_name, city to_branch_city, state to_branch_state, pin_code base_pin, full_address base_address, qty asset_qty":"customer_id, customer_name, to_branch_code, to_branch_name, to_branch_city, to_branch_state, to_branch_pincode base_pin, to_branch_delivery_address base_address, asset_qty";
    $m=mf_one($c,"SELECT id movement_id,awb_no,operation_status,ops_status_datetime,$fields FROM `$table` WHERE id=?".($lock?' FOR UPDATE':''),'i',array($id));
    if(!$m)throw new Exception('Movement record not found.');
    $awb=$m['awb_no'];
    if((int)$m['customer_id']>0 && !mf_client_allowed($m['customer_id'],$clients))throw new Exception('You do not have access to this AWB.');
    $existing=mf_one($c,"SELECT manifest_no FROM operation_manifest_items WHERE awb_no=? LIMIT 1",'s',array($awb));
    if($existing)throw new Exception('Manifest already created for AWB '.$awb.' ('.$existing['manifest_no'].').');
    $ii=mf_one($c,"SELECT id,inscan_id,box_awb_no,weight_kg,length_cm,width_cm,height_cm,volumetric_weight,inscan_date,destination_address,destination_city,destination_state,destination_pincode FROM operation_inscan_items WHERE movement_id=? AND awb_no=? ORDER BY id DESC LIMIT 1",'is',array($id,$awb));
    if(!$ii || (!$lp && strtolower(trim((string)$m['operation_status']))!=='in-scan completed'))throw new Exception('In-Scan is not completed for AWB '.$awb.'.');
    foreach(array('city'=>array('city_master','cityname'),'state'=>array('state_master','statename')) as $k=>$master){
        $v=$m['to_branch_'.$k];
        if(ctype_digit(trim((string)$v))){$r=mf_one($c,"SELECT `{$master[1]}` label FROM `{$master[0]}` WHERE id=? LIMIT 1",'i',array((int)$v));if($r)$m['to_branch_'.$k]=$r['label'];}
    }
    $m=array_merge($m,$ii);
    // Legacy In-Scan rows without snapshots use current base destination.
    foreach(array('address'=>'base_address','city'=>'to_branch_city','state'=>'to_branch_state','pincode'=>'base_pin') as $k=>$base){if($m['destination_'.$k]===null)$m['destination_'.$k]=$m[$base];}
    $m['to_branch_city']=$m['destination_city'];
    $m['source_table']=$table;$m['record_key']=mf_record_key($source,$id);
    $m['destination']=trim((string)($m['to_branch_name']?:$m['to_branch_code']));
    if(trim((string)$m['destination_city'])!=='')$m['destination'].=($m['destination']?' - ':'').$m['destination_city'];
    $m['awb_display']=$awb;
    if(trim((string)$m['box_awb_no'])!==''){
        $br=mf_all($c,"SELECT DISTINCT awb_no FROM operation_inscan_items WHERE inscan_id=? AND box_awb_no=? ORDER BY awb_no",'is',array($m['inscan_id'],$m['box_awb_no']));
        $m['awb_display']=implode(', ',array_column($br,'awb_no'));
    }
    return $m;
}
if(isset($_GET['ajax_awb'])){
    header('Content-Type: application/json; charset=utf-8');
    try{
        if($errors)throw new Exception(implode(' ', $errors));
        $awb=trim((string)$_GET['ajax_awb']);
        if($awb==='')throw new Exception('Please scan or enter AWB / Challan number.');
        $found=false;$failure=null;$row=null;
        foreach(array('movement'=>array('tbl_movement_details','m',$mf_movement_scan,$mf_movement_challan),'lp'=>array('lp_cartridge_movements','l',$mf_lp_scan,$mf_lp_challan)) as $source=>$cfg){
            $params=$cfg[3]!==''?array($awb,$awb):array($awb);
            $matches=mf_all($conn,"SELECT id FROM `{$cfg[0]}` {$cfg[1]} WHERE ({$cfg[2]}) ORDER BY id",str_repeat('s',count($params)),$params);
            foreach($matches as $match){$found=true;try{$row=mf_load($conn,$source,$match['id'],$user_clients);break 2;}catch(Exception $e){if($e instanceof mysqli_sql_exception)throw $e;if(!$failure)$failure=$e;}}
        }
        if(!$row){if($failure)throw $failure;throw new Exception('AWB / Challan number '.$awb.' not found.');}
        mf_json_response(array('success'=>true,'data'=>$row));
    }catch(Throwable $e){mf_json_response(array('success'=>false,'message'=>$e->getMessage()));}exit;
}

/* Save Manifest */
if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_manifest'])){
    try{
        $vendor_id=mf_post('vendor_id');
        $through_vendor_id=mf_post('through_vendor_id');
        $manifest_date=date('Y-m-d');
        $modes=isset($_POST['mode']) && is_array($_POST['mode']) ? $_POST['mode'] : array();
        $ids=isset($_POST['movement_ids'])?array_values(array_unique(array_filter(array_map('trim',(array)$_POST['movement_ids'])))):array();
        $forwarding=isset($_POST['forwarding_no'])?(array)$_POST['forwarding_no']:array();
        $remarks=isset($_POST['remark'])?(array)$_POST['remark']:array();

        if($vendor_id==='')throw new Exception('Please select Vendor / Courier.');
        if($through_vendor_id==='')throw new Exception('Please select Through Vendor.');
        $vd=DateTime::createFromFormat('Y-m-d',$manifest_date);
        if(!$vd||$vd->format('Y-m-d')!==$manifest_date)throw new Exception('Please select valid Manifest Date.');
        
        if(!$ids)throw new Exception('Please scan at least one AWB / Challan number.');

        $vendor=mf_one($conn,"SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",'s',array($vendor_id));
        if(!$vendor)throw new Exception('Selected Vendor / Courier is invalid.');

        $through_vendor=mf_one($conn,"SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",'s',array($through_vendor_id));
        if(!$through_vendor)throw new Exception('Selected Through Vendor is invalid.');

        $ist_now=date('Y-m-d H:i:s');
        $manifest_date=substr($ist_now,0,10);
        mysqli_begin_transaction($conn);
        $manifest_no=mf_next_no($conn,$ist_now);
        $validated_modes=array();
        foreach($ids as $key){
            $row_mode=isset($modes[$key]) && is_string($modes[$key]) ? trim($modes[$key]) : '';
            if(!in_array($row_mode,array('Air','Surface','Fastrack'),true))throw new Exception('Please select a valid Mode for every AWB.');
            $validated_modes[$key]=$row_mode;
        }
        $header_mode=count(array_unique(array_values($validated_modes)))===1 ? reset($validated_modes) : 'Mixed';

        mf_exec($conn,
            "INSERT INTO operation_manifest
             (manifest_no,manifest_date,vendor_id,co_courier,shipping_mode,total_awb,added_by,added_date)
             VALUES (?,?,?,?,?,?,?,?)",
            'ssssssss',array($manifest_no,$manifest_date,$vendor_id,$through_vendor['vendor_name'],$header_mode,count($ids),$employee_id,$ist_now));
        $manifest_id=mysqli_insert_id($conn);

        foreach($ids as $mid){
            $key=(string)$mid;
            $parsed=mf_parse_record_key($key);
            if(!$parsed)throw new Exception('Invalid Manifest AWB reference.');

            $mode=$validated_modes[$key];
            $fwd=isset($forwarding[$key])?trim((string)$forwarding[$key]):'';
            $remark=isset($remarks[$key])?trim((string)$remarks[$key]):'';
            if($fwd==='')throw new Exception('Forwarding No. is required for every AWB.');

            $m=mf_load($conn,$parsed['source'],$parsed['id'],$user_clients,true);
            $destination=$m['destination'];

            mf_exec($conn,
                "INSERT INTO operation_manifest_items
                 (manifest_id,manifest_date,forwarding_no,co_courier,destination,quantity,actual_weight,
                  length_cm,width_cm,height_cm,volumetric_weight,mode,awb_no,manifest_no,remark,added_date,added_by,movement_id,destination_address,destination_city,destination_state,destination_pincode)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                'issssidddddssssssissss',
                array($manifest_id,$manifest_date,$fwd,$through_vendor['vendor_name'],$destination,(int)$m['asset_qty'],
                      (float)$m['weight_kg'],(float)$m['length_cm'],(float)$m['width_cm'],(float)$m['height_cm'],
                      (float)$m['volumetric_weight'],$mode,$m['awb_no'],$manifest_no,$remark,$ist_now,$employee_id,$parsed['id'],$m['destination_address'],$m['destination_city'],$m['destination_state'],$m['destination_pincode']));

            $item_id=mysqli_insert_id($conn);
            $table=$m['source_table'];
            mf_exec($conn,"UPDATE `$table` SET operation_status='Manifest Created',ops_status_by=?,ops_status_datetime=? WHERE id=?",'ssi',array($employee_id,$ist_now,$parsed['id']));
            mf_exec($conn,"INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                'isssssssssiissss',array($parsed['id'],$m['awb_no'],$table,'Manifest','CREATE',$m['operation_status'],'Manifest Created',$m['ops_status_datetime'],$ist_now,'operation_manifest_items',$item_id,(int)$vendor_id,'Manifest '.$manifest_no.' created.',$employee_id,$ist_now,$_SERVER['REMOTE_ADDR']??null));
        }

        mysqli_commit($conn);
        $_SESSION['msg']='Manifest created successfully. Manifest No: '.$manifest_no;
        header('Location: operation_manifest.php');exit;
    }catch(Throwable $e){
        @mysqli_rollback($conn);
        $errors[]=$e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Create Manifest</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}
.mf-input{min-width:105px}.nowrap{white-space:nowrap}.scan-box{max-width:430px}
.vendor-combo{position:relative}.vendor-combo-input{padding-right:35px}.vendor-combo-toggle{position:absolute;right:1px;top:1px;height:calc(100% - 2px);border:0;background:transparent;padding:0 12px;cursor:pointer}.vendor-combo-list{position:absolute;z-index:1100;left:0;right:0;top:100%;max-height:235px;overflow-y:auto;background:#fff;border:1px solid #ced4da;border-radius:0 0 5px 5px;box-shadow:0 8px 18px rgba(0,0,0,.12);display:none}.vendor-combo-list.open{display:block}.vendor-combo-option{display:block;width:100%;padding:8px 12px;border:0;background:#fff;text-align:left;cursor:pointer}.vendor-combo-option:hover,.vendor-combo-option.active{background:#eaf3ff}.vendor-combo-empty{padding:9px 12px;color:#777}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="Create Manifest";include "operation_breadcrumb.php";?>
<div class="card mb-3">
<div class="card-header"><i class="fa fa-list-alt"></i><?php echo $pageheading;?></div>
<div class="card-body">

<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['msg'],ENT_QUOTES,'UTF-8');unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8');?></li><?php endforeach;?></ul></div><?php endif;?>

<form method="post" id="manifestForm">

<div class="section-heading"><i class="fa fa-truck"></i> Manifest Details</div>
<div class="row">
<div class="col-md-4 form-group">
<label for="vendorSearch"><strong>Co-courier</strong></label>
<div class="vendor-combo" data-field="vendor_id">
<input type="text" id="vendorSearch" class="form-control vendor-combo-input" placeholder="Type to search Vendor / Courier" autocomplete="off" aria-autocomplete="list" aria-expanded="false" required>
<input type="hidden" name="vendor_id" id="vendor_id" value="">
<button type="button" class="vendor-combo-toggle" aria-label="Show vendors"><i class="fa fa-chevron-down"></i></button>
<div class="vendor-combo-list" role="listbox"></div>
</div>
</div>
<div class="col-md-4 form-group">
<label for="throughVendorSearch"><strong>Co-loader</strong></label>
<div class="vendor-combo" data-field="through_vendor_id">
<input type="text" id="throughVendorSearch" class="form-control vendor-combo-input" placeholder="Type to search Through Vendor" autocomplete="off" aria-autocomplete="list" aria-expanded="false" required>
<input type="hidden" name="through_vendor_id" id="through_vendor_id" value="">
<button type="button" class="vendor-combo-toggle" aria-label="Show through vendors"><i class="fa fa-chevron-down"></i></button>
<div class="vendor-combo-list" role="listbox"></div>
</div>
</div>
</div>

<div class="section-heading"><i class="fa fa-barcode"></i> Scan AWB / Challan & Forwarding Number</div>
<div class="row">
<div class="col-md-5 form-group">
<label><strong>AWB / Challan Number</strong></label>
<input type="text" id="awbScanner" class="form-control scan-box" placeholder="Scan / enter AWB or Challan and press Enter" autocomplete="off" autofocus>
</div>
<div class="col-md-5 form-group">
<label><strong>Forwarding Number</strong></label>
<input type="text" id="forwardingScanner" class="form-control scan-box" placeholder="Scan / enter Forwarding No. and press Enter" autocomplete="off" disabled>
</div>
</div>
<div id="scanMessage"></div>

<div class="d-flex justify-content-between align-items-end flex-wrap mb-2">
<div><strong>Manifest AWB Records</strong> &nbsp;<span class="badge badge-primary" id="scanCount">0</span></div>
<div class="d-flex align-items-end flex-wrap">
  <div class="mr-2">
    <label for="manifest_date" class="mb-1"><strong>Manifest Date</strong></label>
    <input type="date" name="manifest_date" id="manifest_date" class="form-control" value="<?php echo date('Y-m-d');?>" readonly required>
  </div>
  <button type="button" id="saveManifestBtn" class="btn btn-success" disabled>
    <i class="fa fa-save"></i> Save Manifest
  </button>
  <input type="hidden" name="save_manifest" value="1">
</div>
</div>

<div class="table-responsive">
<table class="table table-bordered table-hover">
<thead><tr>
<th>Manifest Date</th><th>Forwarding No.</th><th>Through</th><th>Destination</th><th>Qty</th>
<th>Actual Weight</th><th>Length</th><th>Width</th><th>Height</th><th>Volumetric Weight</th>
<th>Mode</th><th>Box AWB No.</th><th>AWB No.</th><th>Remark</th><th>Action</th>
</tr></thead>
<tbody id="manifestRows">
<tr id="emptyRow"><td colspan="15" class="text-center">Scan an AWB or Challan number to start creating the Manifest.</td></tr>
</tbody>
</table>
</div>

<!-- CREATE MANIFEST CONFIRMATION MODAL -->
<div class="modal fade" id="createManifestModal" tabindex="-1" role="dialog" aria-labelledby="createManifestModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createManifestModalLabel">Confirm Manifest</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">Create Manifest for all scanned AWBs?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="confirmCreateManifest">
          <i class="fa fa-save"></i> Yes, Create Manifest
        </button>
      </div>
    </div>
  </div>
</div>

</form>

</div></div></div></div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>

<script>
(function(){
 var awb=document.getElementById('awbScanner'),fwd=document.getElementById('forwardingScanner'),
     rows=document.getElementById('manifestRows'),count=document.getElementById('scanCount'),
     save=document.getElementById('saveManifestBtn'),msg=document.getElementById('scanMessage'),
     pending=null,added={};
 var vendorOptions=<?php echo json_encode($vendors,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE); ?>;

 function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
 var noticeTimer; function notice(type,t){clearTimeout(noticeTimer);msg.innerHTML='<div role="alert" class="alert alert-'+type+' py-3 font-weight-bold">'+esc(t)+'</div>';if(type!=='danger'&&type!=='warning')noticeTimer=setTimeout(function(){msg.innerHTML='';},3500);else msg.scrollIntoView({block:'nearest'});}
 function field(name){return document.querySelector('[name="'+name+'"]');}
  function initVendorCombo(root){
    var input=root.querySelector('.vendor-combo-input'), hidden=root.querySelector('input[type="hidden"]'),
        list=root.querySelector('.vendor-combo-list'), toggle=root.querySelector('.vendor-combo-toggle');
    function close(){list.classList.remove('open');input.setAttribute('aria-expanded','false');}
    function open(){list.classList.add('open');input.setAttribute('aria-expanded','true');}
    function choose(item){input.value=String(item.vendor_name);hidden.value=String(item.vendor_id);close();hidden.dispatchEvent(new Event('change',{bubbles:true}));}
    function render(){
      var q=input.value.trim().toLocaleLowerCase(), matches=vendorOptions.filter(function(v){return String(v.vendor_name).toLocaleLowerCase().indexOf(q)!==-1;});
      list.innerHTML='';
      if(!matches.length){var empty=document.createElement('div');empty.className='vendor-combo-empty';empty.textContent='No matching vendor found';list.appendChild(empty);}
      matches.forEach(function(v){var option=document.createElement('button');option.type='button';option.className='vendor-combo-option';option.setAttribute('role','option');option.textContent=String(v.vendor_name);option.addEventListener('mousedown',function(e){e.preventDefault();choose(v);});list.appendChild(option);});
      open();
    }
    input.addEventListener('input',function(){hidden.value='';render();});
    input.addEventListener('focus',render);
    input.addEventListener('keydown',function(e){
      if(e.key==='Escape'){close();return;}
      if(e.key==='ArrowDown'){e.preventDefault();if(!list.classList.contains('open'))render();var first=list.querySelector('.vendor-combo-option');if(first)first.focus();}
      if(e.key==='Enter'){var exact=vendorOptions.filter(function(v){return String(v.vendor_name).toLocaleLowerCase()===input.value.trim().toLocaleLowerCase();});if(exact.length===1){e.preventDefault();choose(exact[0]);}}
    });
    list.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.classList.contains('vendor-combo-option')){e.preventDefault();e.target.dispatchEvent(new MouseEvent('mousedown',{bubbles:true}));input.focus();}if(e.key==='Escape'){close();input.focus();}});
    toggle.addEventListener('click',function(){if(list.classList.contains('open'))close();else{input.focus();render();}});
    document.addEventListener('mousedown',function(e){if(!root.contains(e.target))close();});
    input.addEventListener('blur',function(){var exact=vendorOptions.filter(function(v){return String(v.vendor_name).toLocaleLowerCase()===input.value.trim().toLocaleLowerCase();});if(!hidden.value&&exact.length===1)choose(exact[0]);});
  }
  document.querySelectorAll('.vendor-combo').forEach(initVendorCombo);

 function refresh(){
   var n=Object.keys(added).length;count.textContent=n;save.disabled=(n===0);
   var e=document.getElementById('emptyRow');
   if(n>0&&e)e.remove();
   if(n===0&&!e)rows.innerHTML='<tr id="emptyRow"><td colspan="15" class="text-center">Scan an AWB or Challan number to start creating the Manifest.</td></tr>';
 }
 function lookup(v){
   if(!field('vendor_id').value){notice('warning','Please select Vendor / Courier first.');document.getElementById('vendorSearch').focus();return;}
   if(!field('through_vendor_id').value){notice('warning','Please select Through Vendor first.');document.getElementById('throughVendorSearch').focus();return;}
   awb.disabled=true;
   fetch('operation_manifest.php?ajax_awb='+encodeURIComponent(v),{credentials:'same-origin'})
    .then(function(r){return r.json();})
    .then(function(r){
      if(!r.success){pending=null;fwd.disabled=true;fwd.value='';notice('danger',r.message||'AWB not available.');awb.value='';return;}
      if(added[String(r.data.record_key)]){notice('warning','This AWB is already added.');awb.value='';return;}
      pending=r.data;fwd.disabled=false;fwd.value='';fwd.focus();
      notice('info','AWB / Challan matched. Scan or enter Forwarding Number.');
    })
    .catch(function(e){notice('danger','Unable to load AWB: '+(e&&e.message?e.message:'Invalid server response'));})
    .finally(function(){awb.disabled=false;});
 }
 function addRow(forwarding){
   if(!pending)return;
   var d=pending,id=String(d.record_key),
       throughVendor=document.getElementById('throughVendorSearch').value,
       mdate=field('manifest_date').value;
   added[id]=true;
   var tr=document.createElement('tr');tr.id='mf-row-'+id;
   tr.innerHTML=
    '<td>'+esc(mdate)+'</td>'+
    '<td><input type="hidden" name="movement_ids[]" value="'+esc(id)+'"><input type="text" class="form-control mf-input" name="forwarding_no['+id+']" value="'+esc(forwarding)+'" required></td>'+
    '<td>'+esc(throughVendor)+'</td><td>'+esc(d.destination)+'</td><td>'+esc(d.asset_qty)+'</td>'+
    '<td>'+esc(d.weight_kg)+'</td><td>'+esc(d.length_cm)+'</td><td>'+esc(d.width_cm)+'</td><td>'+esc(d.height_cm)+'</td>'+
    '<td>'+esc(d.volumetric_weight)+'</td><td><select class="form-control mf-input" name="mode['+id+']" required><option value="">Select Mode</option><option value="Air">Air</option><option value="Surface" selected>Surface</option><option value="Fastrack">Fastrack</option></select></td><td><strong>'+esc(d.box_awb_no||'-')+'</strong></td><td><strong>'+esc(d.awb_display||d.awb_no)+'</strong></td>'+
    '<td><input type="text" class="form-control mf-input" name="remark['+id+']"></td>'+
    '<td><button type="button" class="btn btn-sm btn-danger remove-row" data-id="'+esc(id)+'"><i class="fa fa-times"></i> Remove</button></td>';
   rows.insertBefore(tr,rows.firstChild);pending=null;fwd.value='';fwd.disabled=true;awb.value='';refresh();awb.focus();notice('success','AWB added to Manifest.');
 }
 awb.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();var v=awb.value.trim();if(v)lookup(v);}});
 fwd.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();var v=fwd.value.trim();if(!v){notice('warning','Forwarding Number is required.');return;}addRow(v);}});
 rows.addEventListener('click',function(e){var b=e.target.closest('.remove-row');if(!b)return;var id=b.getAttribute('data-id'),r=document.getElementById('mf-row-'+id);if(r)r.remove();delete added[id];refresh();awb.focus();});
 field('vendor_id').addEventListener('change',function(){if(Object.keys(added).length)notice('warning','Vendor change will apply to all records when Manifest is saved.');});
 field('through_vendor_id').addEventListener('change',function(){if(Object.keys(added).length)notice('warning','Through Vendor change will apply to all records when Manifest is saved.');});

 save.addEventListener('click',function(){
   var form=document.getElementById('manifestForm');
   if(!field('vendor_id').value){notice('warning','Please select Vendor / Courier.');document.getElementById('vendorSearch').focus();return;}
   if(!field('through_vendor_id').value){notice('warning','Please select Through Vendor.');document.getElementById('throughVendorSearch').focus();return;}
   if(!field('manifest_date').value){notice('warning','Please select Manifest Date.');field('manifest_date').focus();return;}
   if(!Object.keys(added).length){notice('warning','Please scan at least one AWB / Challan number.');return;}
   if(form && !form.checkValidity()){
     form.reportValidity();
     return;
   }
   $('#createManifestModal').modal('show');
 });

 var confirmCreateManifest=document.getElementById('confirmCreateManifest');
 if(confirmCreateManifest){
   confirmCreateManifest.addEventListener('click',function(){
     var form=document.getElementById('manifestForm');
     if(form){
       $('#createManifestModal').modal('hide');
       form.submit();
     }
   });
 }

 refresh();awb.focus();
})();
</script>
</body></html>

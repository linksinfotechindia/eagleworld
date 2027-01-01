<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Asia/Kolkata');

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
if($employee_id==='')$employee_id=isset($_SESSION['username'])?trim((string)$_SESSION['username']):'0';
if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));

$pageheading='Edit Manifest';
$errors=array();

function me_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function me_bind($s,$t,&$v){
    if($t==='')return;
    $p=array($t);
    foreach($v as &$x)$p[]=&$x;
    call_user_func_array(array($s,'bind_param'),$p);
}
function me_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);
    if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;me_bind($s,$t,$v);}
    mysqli_stmt_execute($s);
    $r=mysqli_stmt_get_result($s);
    $a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);
    return $a;
}
function me_one($c,$q,$t='',$p=array()){
    $a=me_all($c,$q,$t,$p);
    return $a?$a[0]:null;
}
function me_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);
    if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;me_bind($s,$t,$v);}
    mysqli_stmt_execute($s);
    mysqli_stmt_close($s);
}
function me_table($c,$t){
    $r=me_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));
    return $r&&(int)$r['c']>0;
}
function me_column($c,$table,$candidates){
    foreach($candidates as $col){
        $r=me_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($table,$col));
        if($r&&(int)$r['c']>0)return $col;
    }
    return '';
}
function me_num($v,$label){
    if($v===''||$v===null)return 0;
    if(!is_numeric($v))throw new Exception($label.' must be numeric.');
    return (float)$v;
}
function me_val($posted,$key,$fallback){
    return is_array($posted) && array_key_exists($key,$posted) ? $posted[$key] : $fallback;
}

$id=isset($_GET['id'])?(int)$_GET['id']:(isset($_POST['id'])?(int)$_POST['id']:0);
if($id<=0)die('Invalid Manifest ID.');

/*
 * Normal route sends operation_manifest.id.
 * Fallback below also accepts an operation_manifest_items.id and resolves its parent manifest.
 */
$manifest=me_one($conn,"SELECT * FROM operation_manifest WHERE id=? LIMIT 1",'i',array($id));
if(!$manifest){
    $itemRef=me_one($conn,"SELECT manifest_id FROM operation_manifest_items WHERE id=? LIMIT 1",'i',array($id));
    if($itemRef){
        $id=(int)$itemRef['manifest_id'];
        $manifest=me_one($conn,"SELECT * FROM operation_manifest WHERE id=? LIMIT 1",'i',array($id));
    }
}
if(!$manifest)die('Manifest not found.');

$items=me_all($conn,"SELECT * FROM operation_manifest_items WHERE manifest_id=? ORDER BY id ASC",'i',array($id));
if(!$items)die('No AWB entries found for this manifest.');

/* Same vendor-master detection used by operation_manifest.php */
$vendor_id_col=me_column($conn,'vendor_master',array('id','vendor_id'));
$vendor_name_col=me_column($conn,'vendor_master',array('vendor_name','vendorname','name'));
$vendor_active_col=me_column($conn,'vendor_master',array('isactive','is_active','status'));
$vendors=array();

if(!$vendor_id_col||!$vendor_name_col){
    $errors[]='vendor_master must contain an ID column and Vendor Name column.';
}else{
    $q="SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master";
    if($vendor_active_col==='isactive'||$vendor_active_col==='is_active')$q.=" WHERE `{$vendor_active_col}`='1'";
    $q.=" ORDER BY `{$vendor_name_col}`";
    try{$vendors=me_all($conn,$q);}catch(Throwable $e){$errors[]=$e->getMessage();}
}

$current_vendor_id=isset($manifest['vendor_id'])?(string)$manifest['vendor_id']:'';
$current_through_name=isset($manifest['co_courier'])?(string)$manifest['co_courier']:'';
$current_through_id='';
foreach($vendors as $v){
    if(strcasecmp(trim((string)$v['vendor_name']),trim($current_through_name))===0){
        $current_through_id=(string)$v['vendor_id'];
        break;
    }
}


/* AJAX lookup for staged AWBs: no database write until Generate Manifest. */
if(isset($_GET['ajax_awb'])){
    header('Content-Type: application/json; charset=utf-8');
    try{
        $scan=trim((string)$_GET['ajax_awb']);
        if($scan==='')throw new Exception('Enter AWB / Challan number.');
        $regularChallan=me_column($conn,'tbl_movement_details',array('challan_no','challan_number','challan','challanno'));
        $lpChallan=me_column($conn,'lp_cartridge_movements',array('challan_no','challan_number','challan','challanno'));
        $regularCondition=$regularChallan!==''?" OR EXISTS(SELECT 1 FROM tbl_movement_details x WHERE x.id=ii.movement_id AND x.awb_no=ii.awb_no AND x.`{$regularChallan}`=?)":'';
        $lpCondition=$lpChallan!==''?" OR EXISTS(SELECT 1 FROM lp_cartridge_movements x WHERE x.id=ii.movement_id AND x.awb_no=ii.awb_no AND x.`{$lpChallan}`=?)":'';
        $params=array($scan,$scan);if($regularChallan!=='')$params[]=$scan;if($lpChallan!=='')$params[]=$scan;
        $movementChallan=me_column($conn,'tbl_movement_details',array('challan_no','challan_number','challan','challanno'));
        $lpChallan=me_column($conn,'lp_cartridge_movements',array('challan_no','challan_number','challan','challanno'));
        $movementCondition=$movementChallan!==''?" OR EXISTS(SELECT 1 FROM tbl_movement_details x WHERE x.id=ii.movement_id AND x.awb_no=ii.awb_no AND TRIM(x.`{$movementChallan}`)=?)":'';
        $lpCondition=$lpChallan!==''?" OR EXISTS(SELECT 1 FROM lp_cartridge_movements x WHERE x.id=ii.movement_id AND x.awb_no=ii.awb_no AND TRIM(x.`{$lpChallan}`)=?)":'';
        $params=array($scan,$scan);
        if($movementChallan!=='')$params[]=$scan;
        if($lpChallan!=='')$params[]=$scan;
        $results=me_all($conn,
            "SELECT ii.*, COALESCE(m.to_branch_name,l.company_name,ii.customer_name,'') AS dest_name,
                    COALESCE(m.to_branch_city,l.city,'') AS dest_city,
                    COALESCE(m.asset_qty,l.qty,ii.asset_qty,1) AS item_qty,
                    m.id AS regular_movement_id, l.id AS lp_movement_id,
                    m.customer_id AS regular_customer_id
             FROM operation_inscan_items ii
             LEFT JOIN tbl_movement_details m ON m.id=ii.movement_id AND m.awb_no=ii.awb_no
             LEFT JOIN lp_cartridge_movements l ON l.id=ii.movement_id AND l.awb_no=ii.awb_no
             WHERE (TRIM(ii.awb_no)=? OR TRIM(ii.box_awb_no)=?
                    {$movementCondition} {$lpCondition})
               AND (m.operation_status='In-scan Completed' OR l.id IS NOT NULL)
               AND NOT EXISTS(SELECT 1 FROM operation_manifest_items mi WHERE mi.inscan_item_id=ii.id OR mi.awb_no=ii.awb_no)
             ORDER BY ii.id DESC LIMIT 10",str_repeat('s',count($params)),$params);
        if(!$results)throw new Exception('AWB / Challan not found, In-Scan not completed, or already manifested.');
        $out=array();
        $allowed=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';
        $allowedIds=$allowed===''?array():array_map('intval',explode(',',$allowed));
        foreach($results as $r){
            $cid=(int)($r['regular_customer_id']??0);
            if($allowed!=='' && $cid>0 && !in_array($cid,$allowedIds,true))continue;
            $dest=trim((string)$r['dest_name']);
            $city=trim((string)$r['dest_city']);
            if($city!=='')$dest.=($dest!==''?' - ':'').$city;
            $out[]=array('inscan_item_id'=>(int)$r['id'],'awb_no'=>$r['awb_no'],
                'box_awb_no'=>$r['box_awb_no']??'','destination'=>$dest,
                'quantity'=>max(1,(int)$r['item_qty']),
                'actual_weight'=>(float)($r['weight_kg']??0),
                'length_cm'=>(float)($r['length_cm']??0),
                'width_cm'=>(float)($r['width_cm']??0),
                'height_cm'=>(float)($r['height_cm']??0),
                'volumetric_weight'=>(float)($r['volumetric_weight']??0));
        }
        if(!$out)throw new Exception('No accessible, unmanifested In-Scan records found.');
        echo json_encode(array('success'=>true,'records'=>$out),JSON_INVALID_UTF8_SUBSTITUTE);
    }catch(Throwable $e){
        http_response_code(200);
        echo json_encode(array('success'=>false,'message'=>$e->getMessage()),JSON_INVALID_UTF8_SUBSTITUTE);
    }
    exit;
}

/* Missing AWB / box lookup and insertion. Source rows are identified by their In-Scan item ID,
   never by AWB alone: LP AWBs may legitimately repeat. */
$add_candidates=array();
$scan_value=trim((string)($_POST['scan_value']??''));
if($_SERVER['REQUEST_METHOD']==='POST' && (isset($_POST['find_missing']) || isset($_POST['add_missing']))){
    try{
        $token=(string)($_POST['csrf_token']??'');
        if(!$token || !hash_equals($_SESSION['csrf_token'],$token))throw new Exception('Invalid or expired request.');
        if(isset($_POST['add_missing'])){
            $inscanItemId=(int)($_POST['inscan_item_id']??0);
            if($inscanItemId<=0)throw new Exception('Select an In-Scan record.');
            $forward=trim((string)($_POST['new_forwarding_no']??''));
            $dest=trim((string)($_POST['new_destination']??''));
            $date=trim((string)($_POST['new_manifest_date']??''));
            $mode=trim((string)($_POST['new_mode']??''));
            $throughId=trim((string)($_POST['new_through_vendor_id']??''));
            $qty=(int)($_POST['new_quantity']??0);
            $weight=me_num($_POST['new_actual_weight']??'','Actual weight');
            $length=me_num($_POST['new_length_cm']??'','Length');
            $width=me_num($_POST['new_width_cm']??'','Width');
            $height=me_num($_POST['new_height_cm']??'','Height');
            $remark=trim((string)($_POST['new_remark']??''));
            if(!$forward||!$dest||!$date||$qty<=0||!in_array($mode,array('Air','Surface'),true))throw new Exception('Complete forwarding number, destination, date, quantity and mode.');
            $dt=DateTime::createFromFormat('!Y-m-d',$date);
            if(!$dt||$dt->format('Y-m-d')!==$date)throw new Exception('Invalid manifest date.');
            $through=me_one($conn,"SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",'s',array($throughId));
            if(!$through)throw new Exception('Select a valid Through Vendor.');
            mysqli_begin_transaction($conn);
            $scanned=me_one($conn,"SELECT * FROM operation_inscan_items WHERE id=? FOR UPDATE",'i',array($inscanItemId));
            if(!$scanned)throw new Exception('In-Scan item no longer exists.');
            $already=me_one($conn,"SELECT id,manifest_no FROM operation_manifest_items WHERE inscan_item_id=? LIMIT 1",'i',array($inscanItemId));
            if($already)throw new Exception('This In-Scan record is already assigned to manifest '.($already['manifest_no']??'another manifest').'.');
            $boxNo=trim((string)($scanned['box_awb_no']??''));
            $awb=trim((string)$scanned['awb_no']);
            $movementId=(int)$scanned['movement_id'];
            /* Do not reject a different source record merely because its AWB repeats. */
            $vol=round($length*$width*$height/5000,3);
            $new=array('manifest_id'=>$id,'manifest_no'=>$manifest['manifest_no'],
                'inscan_item_id'=>$inscanItemId,'inscan_id'=>$scanned['inscan_id'],
                'movement_id'=>$movementId,'awb_no'=>$awb,'box_awb_no'=>$boxNo,
                'manifest_date'=>$date,'forwarding_no'=>$forward,'co_courier'=>$through['vendor_name'],
                'destination'=>$dest,'quantity'=>$qty,'actual_weight'=>$weight,
                'length_cm'=>$length,'width_cm'=>$width,'height_cm'=>$height,
                'volumetric_weight'=>$vol,'mode'=>$mode,'remark'=>$remark,
                'added_by'=>$employee_id,'created_by'=>$employee_id);
            $cols=me_all($conn,"SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='operation_manifest_items'");
            $valid=array_column($cols,'COLUMN_NAME');
            $new=array_intersect_key($new,array_flip($valid));
            if(!isset($new['inscan_item_id']))throw new Exception('operation_manifest_items needs an inscan_item_id column to safely distinguish duplicate AWBs. Please add it before using Add Missing AWB.');
            $names=array_keys($new);
            $sql="INSERT INTO operation_manifest_items (`".implode('`,`',$names)."`) VALUES (".implode(',',array_fill(0,count($names),'?')).")";
            $values=array_values($new);$types='';foreach($values as $v)$types.=is_int($v)?'i':(is_float($v)?'d':'s');
            me_exec($conn,$sql,$types,$values);
            if(me_table($conn,'operation_manifest_trails')){
                me_exec($conn,"INSERT INTO operation_manifest_trails (manifest_id,manifest_no,action_type,old_values,new_values,remark,action_by,action_date) VALUES (?,?,?,?,?,?,?,NOW())",'issssss',array($id,$manifest['manifest_no'],'Added','{}',json_encode($new,JSON_UNESCAPED_UNICODE),'Added missing AWB/box',$employee_id));
            }
            mysqli_commit($conn);
            $_SESSION['msg']='AWB '. $awb .' added to manifest '. $manifest['manifest_no'] .'.';
            header('Location: operation_manifest_edit.php?id='.$id);exit;
        }
        if($scan_value==='')throw new Exception('Scan or enter AWB / Challan / Box number.');
        $add_candidates=me_all($conn,"SELECT ii.*,l.challan_no AS lp_challan_no,l.model_no AS lp_model_no FROM operation_inscan_items ii LEFT JOIN lp_cartridge_movements l ON l.id=ii.movement_id AND (ii.customer_id=0 OR ii.customer_name='LP Cartridge Pvt. Ltd.') WHERE (TRIM(ii.awb_no)=? OR TRIM(ii.box_awb_no)=? OR TRIM(l.challan_no)=?) AND NOT EXISTS (SELECT 1 FROM operation_manifest_items mi WHERE mi.inscan_item_id=ii.id) ORDER BY ii.id ASC LIMIT 100",'sss',array($scan_value,$scan_value,$scan_value));
        if(!$add_candidates)throw new Exception('No unmanifested In-Scan record found. Complete In-Scan for this AWB/box first, then search again.');
    }catch(Throwable $e){@mysqli_rollback($conn);$errors[]=$e->getMessage();}
}

/* Remove one AWB / In-Scan record from this manifest. */
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['remove_manifest_item'])){
    try{
        $token=trim((string)($_POST['csrf_token']??''));
        if(!$token||!hash_equals($_SESSION['csrf_token'],$token))throw new Exception('Invalid or expired form request.');
        $removeItemId=(int)($_POST['remove_item_id']??0);
        if($removeItemId<=0)throw new Exception('Invalid manifest record.');

        mysqli_begin_transaction($conn);
        $removeItem=me_one($conn,"SELECT * FROM operation_manifest_items WHERE id=? AND manifest_id=? FOR UPDATE",'ii',array($removeItemId,$id));
        if(!$removeItem)throw new Exception('Manifest record not found or already removed.');

        me_exec($conn,"DELETE FROM operation_manifest_items WHERE id=? AND manifest_id=?",'ii',array($removeItemId,$id));

        if(me_table($conn,'operation_manifest_trails')){
            me_exec($conn,
                "INSERT INTO operation_manifest_trails (manifest_id,manifest_no,action_type,old_values,new_values,remark,action_by,action_date) VALUES (?,?,?,?,?,?,?,?)",
                'isssssss',
                array($id,$manifest['manifest_no'],'Removed',json_encode($removeItem,JSON_UNESCAPED_UNICODE),'{}','Removed AWB from manifest',$employee_id,date('Y-m-d H:i:s'))
            );
        }
        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='AWB '.($removeItem['awb_no']??'').' removed from manifest '.$manifest['manifest_no'].'.';
        header('Location: operation_manifest_edit.php?id='.$id);exit;
    }catch(Throwable $e){
        @mysqli_rollback($conn);
        $errors[]=$e->getMessage();
    }
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_manifest']) && (string)$_POST['save_manifest']==='1'){
    try{
        $token=isset($_POST['csrf_token'])?trim((string)$_POST['csrf_token']):'';
        if(!$token||!hash_equals($_SESSION['csrf_token'],$token))throw new Exception('Invalid or expired form request.');

        $vendor_id=isset($_POST['vendor_id'])?trim((string)$_POST['vendor_id']):'';
        $through_vendor_id=isset($_POST['through_vendor_id'])?trim((string)$_POST['through_vendor_id']):'';
        $header_manifest_date=isset($_POST['header_manifest_date'])?trim((string)$_POST['header_manifest_date']):'';
        $header_mode=isset($_POST['header_shipping_mode'])?trim((string)$_POST['header_shipping_mode']):'';
        $edit_remark=isset($_POST['edit_remark'])?trim((string)$_POST['edit_remark']):'';
        $posted=isset($_POST['items'])&&is_array($_POST['items'])?$_POST['items']:array();

        if($vendor_id==='')throw new Exception('Please select Vendor / Courier Name.');
        if($through_vendor_id==='')throw new Exception('Please select Through Vendor.');
        if($header_manifest_date==='')throw new Exception('Please select Manifest Date.');
        if(!in_array($header_mode,array('Air','Surface'),true))throw new Exception('Please select Shipping Mode.');
        $newPosted=isset($_POST['new_items'])&&is_array($_POST['new_items'])?$_POST['new_items']:array();
        if(!$posted && !$newPosted)throw new Exception('No manifest AWB entries received.');

        $vendor=me_one($conn,
            "SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name
             FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",
            's',array($vendor_id));
        if(!$vendor)throw new Exception('Selected Vendor / Courier is invalid.');

        $throughVendor=me_one($conn,
            "SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name
             FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",
            's',array($through_vendor_id));
        if(!$throughVendor)throw new Exception('Selected Through Vendor is invalid.');

        $oldTrail=array();
        $newTrail=array();

        mysqli_begin_transaction($conn);

        foreach($items as $dbItem){
            $itemId=(int)$dbItem['id'];
            if(!isset($posted[$itemId])||!is_array($posted[$itemId]))continue;
            $p=$posted[$itemId];

            /* AWB No. is deliberately read only from DB and cannot be edited from POST. */
            $manifest_date=trim((string)($p['manifest_date']??$header_manifest_date));
            $forwarding_no=trim((string)($p['forwarding_no']??''));
            $row_through_vendor_id=trim((string)($p['through_vendor_id']??$through_vendor_id));
            $destination=trim((string)($p['destination']??''));
            $quantity=(int)($p['quantity']??0);
            $actual_weight=me_num($p['actual_weight']??0,'Actual Weight');
            $length_cm=me_num($p['length_cm']??0,'Length');
            $width_cm=me_num($p['width_cm']??0,'Width');
            $height_cm=me_num($p['height_cm']??0,'Height');
            $volumetric_weight=me_num($p['volumetric_weight']??0,'Volumetric Weight');
            $mode=trim((string)($p['mode']??$header_mode));
            $remark=trim((string)($p['remark']??''));

            if($manifest_date==='')throw new Exception('Manifest Date is required for AWB '.$dbItem['awb_no'].'.');
            if($forwarding_no==='')throw new Exception('Forwarding No. is required for AWB '.$dbItem['awb_no'].'.');
            if($destination==='')throw new Exception('Destination is required for AWB '.$dbItem['awb_no'].'.');
            if($quantity<=0)throw new Exception('Qty must be greater than zero for AWB '.$dbItem['awb_no'].'.');
            if(!in_array($mode,array('Air','Surface'),true))throw new Exception('Invalid Mode for AWB '.$dbItem['awb_no'].'.');

            $rowThrough=me_one($conn,
                "SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name
                 FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",
                's',array($row_through_vendor_id));
            if(!$rowThrough)throw new Exception('Invalid Through Vendor for AWB '.$dbItem['awb_no'].'.');

            $oldTrail[]=array(
                'item_id'=>$itemId,
                'awb_no'=>$dbItem['awb_no'],
                'manifest_date'=>$dbItem['manifest_date'],
                'forwarding_no'=>$dbItem['forwarding_no'],
                'through'=>$dbItem['co_courier'],
                'destination'=>$dbItem['destination'],
                'quantity'=>$dbItem['quantity'],
                'actual_weight'=>$dbItem['actual_weight'],
                'length_cm'=>$dbItem['length_cm'],
                'width_cm'=>$dbItem['width_cm'],
                'height_cm'=>$dbItem['height_cm'],
                'volumetric_weight'=>$dbItem['volumetric_weight'],
                'mode'=>$dbItem['mode'],
                'remark'=>$dbItem['remark']
            );

            $newTrail[]=array(
                'item_id'=>$itemId,
                'awb_no'=>$dbItem['awb_no'],
                'manifest_date'=>$manifest_date,
                'forwarding_no'=>$forwarding_no,
                'through'=>$rowThrough['vendor_name'],
                'destination'=>$destination,
                'quantity'=>$quantity,
                'actual_weight'=>$actual_weight,
                'length_cm'=>$length_cm,
                'width_cm'=>$width_cm,
                'height_cm'=>$height_cm,
                'volumetric_weight'=>$volumetric_weight,
                'mode'=>$mode,
                'remark'=>$remark
            );

            me_exec($conn,
                "UPDATE operation_manifest_items
                 SET manifest_date=?, forwarding_no=?, co_courier=?, destination=?, quantity=?,
                     actual_weight=?, length_cm=?, width_cm=?, height_cm=?, volumetric_weight=?,
                     mode=?, remark=?
                 WHERE id=? AND manifest_id=?",
                'ssssidddddssii',
                array(
                    $manifest_date,$forwarding_no,$rowThrough['vendor_name'],$destination,$quantity,
                    $actual_weight,$length_cm,$width_cm,$height_cm,$volumetric_weight,
                    $mode,$remark,$itemId,$id
                )
            );
        }


        /* Add staged AWBs only at Generate Manifest, in the same transaction. */
        $itemColumns=me_all($conn,"SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='operation_manifest_items'");
        $validColumns=array_column($itemColumns,'COLUMN_NAME');
        if(!in_array('inscan_item_id',$validColumns,true) && $newPosted)
            throw new Exception('operation_manifest_items.inscan_item_id is required for safely adding scanned AWBs.');
        foreach($newPosted as $scanId=>$p){
            if(!is_array($p)||!ctype_digit((string)$scanId)||(int)$scanId<=0)
                throw new Exception('Invalid new AWB record.');
            $scanId=(int)$scanId;
            $scanned=me_one($conn,"SELECT * FROM operation_inscan_items WHERE id=? FOR UPDATE",'i',array($scanId));
            if(!$scanned)throw new Exception('A scanned In-Scan record is no longer available.');
            $awb=trim((string)$scanned['awb_no']);
            $already=me_one($conn,"SELECT id FROM operation_manifest_items WHERE inscan_item_id=? OR awb_no=? LIMIT 1",'is',array($scanId,$awb));
            if($already)throw new Exception('AWB '.$awb.' has already been manifested.');
            $fwd=trim((string)($p['forwarding_no']??''));
            $dest=trim((string)($p['destination']??''));
            $date=trim((string)($p['manifest_date']??$header_manifest_date));
            $mode=trim((string)($p['mode']??$header_mode));
            $rowThroughId=trim((string)($p['through_vendor_id']??$through_vendor_id));
            $qty=(int)($p['quantity']??0);
            $weight=me_num($p['actual_weight']??0,'Actual Weight');
            $length=me_num($p['length_cm']??0,'Length');
            $width=me_num($p['width_cm']??0,'Width');
            $height=me_num($p['height_cm']??0,'Height');
            $remark=trim((string)($p['remark']??''));
            if($fwd===''||$dest===''||$qty<=0||!in_array($mode,array('Air','Surface'),true))
                throw new Exception('Complete Forwarding No., Destination, Qty and Mode for AWB '.$awb.'.');
            $dt=DateTime::createFromFormat('!Y-m-d',$date);
            if(!$dt||$dt->format('Y-m-d')!==$date)throw new Exception('Invalid date for AWB '.$awb.'.');
            $rowThrough=me_one($conn,"SELECT `{$vendor_id_col}` vendor_id,`{$vendor_name_col}` vendor_name FROM vendor_master WHERE `{$vendor_id_col}`=? LIMIT 1",'s',array($rowThroughId));
            if(!$rowThrough)throw new Exception('Invalid Through Vendor for AWB '.$awb.'.');
            $movementId=(int)($scanned['movement_id']??0);
            $source=me_one($conn,"SELECT id,customer_id,operation_status FROM tbl_movement_details WHERE id=? AND awb_no=? LIMIT 1",'is',array($movementId,$awb));
            $lpSource=null;
            if(!$source)$lpSource=me_one($conn,"SELECT id FROM lp_cartridge_movements WHERE id=? AND awb_no=? LIMIT 1",'is',array($movementId,$awb));
            if(!$source && !$lpSource)throw new Exception('Movement source not found for AWB '.$awb.'.');
            if($source){
                if($source['operation_status']!=='In-scan Completed')
                    throw new Exception('In-Scan not completed for AWB '.$awb.'.');
                $allowed=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';
                if($allowed!==''){
                    $ids=array_map('intval',explode(',',$allowed));
                    if((int)$source['customer_id']>0 && !in_array((int)$source['customer_id'],$ids,true))
                        throw new Exception('Access denied for AWB '.$awb.'.');
                }
            }
            $data=array('manifest_id'=>$id,'manifest_no'=>$manifest['manifest_no'],
                'inscan_item_id'=>$scanId,'inscan_id'=>(int)($scanned['inscan_id']??0),
                'movement_id'=>$movementId,'awb_no'=>$awb,
                'box_awb_no'=>(string)($scanned['box_awb_no']??''),
                'manifest_date'=>$date,'forwarding_no'=>$fwd,
                'co_courier'=>$rowThrough['vendor_name'],'destination'=>$dest,
                'quantity'=>$qty,'actual_weight'=>$weight,
                'length_cm'=>$length,'width_cm'=>$width,'height_cm'=>$height,
                'volumetric_weight'=>round($length*$width*$height/5000,3),
                'mode'=>$mode,'remark'=>$remark,'added_by'=>$employee_id,
                'added_date'=>date('Y-m-d H:i:s'),'created_by'=>$employee_id);
            $data=array_intersect_key($data,array_flip($validColumns));
            $names=array_keys($data);$values=array_values($data);$types='';
            foreach($values as $v)$types.=is_int($v)?'i':(is_float($v)?'d':'s');
            me_exec($conn,"INSERT INTO operation_manifest_items (`".implode('`,`',$names)."`) VALUES (".implode(',',array_fill(0,count($names),'?')).")",$types,$values);
            if($source)me_exec($conn,"UPDATE tbl_movement_details SET operation_status='Manifest Created' WHERE id=?",'i',array($movementId));
            $newTrail[]=array('action'=>'Added','awb_no'=>$awb,'inscan_item_id'=>$scanId,'forwarding_no'=>$fwd);
        }
        $total=me_one($conn,"SELECT COUNT(*) AS c FROM operation_manifest_items WHERE manifest_id=?",'i',array($id));
        $totalAwb=(int)$total['c'];
        $generated_datetime=date('Y-m-d H:i:s');
        $manifestGeneratedByCol=me_column($conn,'operation_manifest',array('generated_by'));
        $manifestGeneratedDateCol=me_column($conn,'operation_manifest',array('generated_datetime'));
        if(!$manifestGeneratedByCol || !$manifestGeneratedDateCol){
            throw new Exception('Please add generated_by and generated_datetime columns to operation_manifest before generating the manifest.');
        }
        me_exec($conn,
            "UPDATE operation_manifest
             SET manifest_date=?, vendor_id=?, co_courier=?, shipping_mode=?, total_awb=?,
                 edited_by=?, edited_date=?, generated_by=?, generated_datetime=?
             WHERE id=?",
            'ssssissssi',
            array(
                $header_manifest_date,$vendor_id,$throughVendor['vendor_name'],$header_mode,$totalAwb,
                $employee_id,$generated_datetime,$employee_id,$generated_datetime,$id
            )
        );

        if(me_table($conn,'operation_manifest_trails')){
            me_exec($conn,
                "INSERT INTO operation_manifest_trails
                 (manifest_id,manifest_no,action_type,old_values,new_values,remark,action_by,action_date)
                 VALUES (?,?,?,?,?,?,?,NOW())",
                'issssss',
                array(
                    $id,$manifest['manifest_no'],'Edited',
                    json_encode($oldTrail,JSON_UNESCAPED_UNICODE),
                    json_encode($newTrail,JSON_UNESCAPED_UNICODE),
                    $edit_remark,$employee_id
                )
            );
        }

        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='Manifest '.$manifest['manifest_no'].' generated successfully.';
        header('Location: operation_dashboard_records.php?view=manifest_created');exit;

    }catch(Throwable $e){
        @mysqli_rollback($conn);
        $errors[]=$e->getMessage();
    }
}

/* POST values stay selected after a validation error. */
$form_vendor_id=isset($_POST['vendor_id'])?(string)$_POST['vendor_id']:$current_vendor_id;
$form_through_id=isset($_POST['through_vendor_id'])?(string)$_POST['through_vendor_id']:$current_through_id;
$form_header_date=isset($_POST['header_manifest_date'])?(string)$_POST['header_manifest_date']:(string)$manifest['manifest_date'];
$form_header_mode=isset($_POST['header_shipping_mode'])?(string)$_POST['header_shipping_mode']:(string)$manifest['shipping_mode'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<title>Edit Manifest</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f9;font-family:Arial,sans-serif;color:#212529;font-size:14px}.page{max-width:1500px;margin:20px auto;padding:0 15px}.card{background:#fff;border:1px solid #ddd;border-radius:5px;margin-bottom:20px}.card-header{padding:12px 15px;border-bottom:1px solid #ddd;background:#f7f7f7}.card-body{padding:15px}.row{display:flex;flex-wrap:wrap;margin:0 -7px}.col-md-2,.col-md-3,.col-md-8,.col-lg-8{padding:0 7px}.col-md-2{width:16.66%}.col-md-3{width:25%}.col-md-8,.col-lg-8{width:66.66%}.form-group{margin-bottom:15px}.form-control{display:block;width:100%;padding:7px 9px;border:1px solid #ced4da;border-radius:4px;background:#fff}.btn{display:inline-block;padding:8px 13px;border:0;border-radius:4px;cursor:pointer;text-decoration:none}.btn-success{background:#28a745;color:#fff}.btn-secondary{background:#6c757d;color:#fff}.btn-warning{background:#ffc107;color:#212529}.btn-info{background:#17a2b8;color:#fff}.btn-primary{background:#007bff;color:#fff}.btn-lg{padding:10px 16px}.btn-block{width:100%}.alert{padding:10px 14px;border-radius:4px;margin-bottom:15px}.alert-danger{background:#f8d7da}.alert-success{background:#d4edda}.alert-warning{background:#fff3cd}.badge{padding:4px 7px;border-radius:4px}.badge-primary{background:#007bff;color:#fff}.badge-success{background:#28a745;color:#fff}.badge-warning{background:#ffc107}.table-wrap,.table-responsive{overflow-x:auto;width:100%}table.table{width:100%;border-collapse:collapse;background:#fff}.table th,.table td{border:1px solid #dee2e6;padding:7px;vertical-align:middle}.thead-light th{background:#e9ecef}.text-right{text-align:right}.d-flex{display:flex}.justify-content-between{justify-content:space-between}.align-items-center{align-items:center}.align-items-end{align-items:flex-end}.mt-3{margin-top:1rem}.mb-2{margin-bottom:.5rem}.ml-2{margin-left:.5rem}.mr-2{margin-right:.5rem}.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}.action-bar,.verify-action-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #ddd;padding:10px 0;z-index:5}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.topbar h2{margin:0}@media(max-width:900px){.col-md-2,.col-md-3,.col-md-8,.col-lg-8{width:100%}}
</style>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}
.mf-edit-table th,.mf-edit-table td{font-size:11px;padding:5px!important;vertical-align:middle;white-space:nowrap}
.mf-edit-table input,.mf-edit-table select{font-size:11px;height:31px;padding:4px 6px}
.mf-edit-table .awb{min-width:125px;background:#f1f3f5;font-weight:600}
.mf-edit-table .date-input{min-width:130px}
.mf-edit-table .fwd{min-width:125px}
.mf-edit-table .vendor-select{min-width:170px}
.mf-edit-table .destination{min-width:190px}
.mf-edit-table .number-input{min-width:85px}
.mf-edit-table .remark{min-width:180px}.mf-edit-table .row-mode{min-width:135px;width:135px}.mf-edit-table th:nth-child(13){min-width:145px}
.table-wrap{overflow-x:auto}
.action-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #ddd;padding:10px 0;z-index:5}
</style>
</head>

<body><div class="page"><div class="topbar"><h2>Edit Manifest</h2><a class="btn btn-secondary" href="operation_dashboard_records.php?view=manifest_created">Back</a></div>

<div class="content-wrapper">
<div class="container-fluid">



<div class="card mb-3">
<div class="card-header">
<i class="fa fa-edit"></i> <?php echo $pageheading;?>
&nbsp; - &nbsp;<strong><?php echo me_h($manifest['manifest_no']);?></strong>
&nbsp;<span class="badge badge-primary"><?php echo count($items);?> AWB</span>
</div>

<div class="card-body">

<?php if(!empty($_SESSION['msg'])):?>
<div class="alert alert-success"><?php echo me_h($_SESSION['msg']);unset($_SESSION['msg']);?></div>
<?php endif;?>

<?php if($errors):?>
<div class="alert alert-danger">
<ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo me_h($e);?></li><?php endforeach;?></ul>
</div>
<?php endif;?>

<form method="post" id="removeManifestItemForm" style="display:none">
<input type="hidden" name="id" value="<?php echo (int)$id;?>">
<input type="hidden" name="csrf_token" value="<?php echo me_h($_SESSION['csrf_token']);?>">
<input type="hidden" name="remove_manifest_item" value="1">
<input type="hidden" name="remove_item_id" id="remove_item_id" value="">
</form>
<form method="post" id="manifestEditForm">
<input type="hidden" name="id" value="<?php echo (int)$id;?>">
<input type="hidden" name="csrf_token" value="<?php echo me_h($_SESSION['csrf_token']);?>">


<div class="section-heading"><i class="fa fa-truck"></i> Manifest Details</div>

<div class="row">
<div class="col-md-3 form-group">
<label><strong>Vendor / Courier Name</strong></label>
<select name="vendor_id" id="vendor_id" class="form-control" required>
<option value="">Select Vendor / Courier</option>
<?php foreach($vendors as $v):?>
<option value="<?php echo me_h($v['vendor_id']);?>" <?php echo ((string)$form_vendor_id===(string)$v['vendor_id'])?'selected':'';?>>
<?php echo me_h($v['vendor_name']);?>
</option>
<?php endforeach;?>
</select>
</div>

<div class="col-md-3 form-group">
<label><strong>Through - Select Vendor</strong></label>
<select name="through_vendor_id" id="through_vendor_id" class="form-control" required>
<option value="">Select Vendor</option>
<?php foreach($vendors as $v):?>
<option value="<?php echo me_h($v['vendor_id']);?>" <?php echo ((string)$form_through_id===(string)$v['vendor_id'])?'selected':'';?>>
<?php echo me_h($v['vendor_name']);?>
</option>
<?php endforeach;?>
</select>
<small class="text-muted">Use "Apply to All" to change all AWB rows.</small>
</div>

<div class="col-md-2 form-group">
<label><strong>Shipping Mode</strong></label>
<select name="header_shipping_mode" id="header_shipping_mode" class="form-control" required>
<option value="">Select Mode</option>
<option value="Air" <?php echo $form_header_mode==='Air'?'selected':'';?>>Air</option>
<option value="Surface" <?php echo $form_header_mode==='Surface'?'selected':'';?>>Surface</option>
</select>
</div>

<div class="col-md-2 form-group">
<label><strong>Manifest Date</strong></label>
<input type="date" name="header_manifest_date" id="header_manifest_date" class="form-control"
value="<?php echo me_h($form_header_date);?>" required>
</div>

<div class="col-md-2 form-group d-flex align-items-end">
<button type="button" class="btn btn-info btn-block" id="applyHeader">
<i class="fa fa-arrow-down"></i> Apply to All
</button>
</div>
</div>


<div class="section-heading"><i class="fa fa-barcode"></i> Scan AWB / Challan &amp; Forwarding Number</div>
<div class="row">
<div class="col-md-5 form-group"><label><strong>AWB / Challan Number</strong></label>
<input type="text" id="awbScanner" class="form-control" placeholder="Scan / enter AWB or Challan and press Enter" autocomplete="off"></div>
<div class="col-md-5 form-group"><label><strong>Forwarding Number</strong></label>
<input type="text" id="forwardingScanner" class="form-control" placeholder="Scan / enter Forwarding Number and press Enter" autocomplete="off" disabled></div>
</div>
<div id="scanMessage"></div>
<div class="d-flex justify-content-between align-items-center mb-2">
<div>
<strong>Manifest AWB Records</strong>
&nbsp;<span class="badge badge-primary" id="scanCount"><?php echo count($items);?></span>
</div>
<button type="submit" name="save_manifest" value="1" class="btn btn-success">
<i class="fa fa-save"></i> Generate Manifest
</button>
</div>

<div class="table-wrap">
<table class="table table-bordered table-hover mf-edit-table">
<thead class="thead-light">
<tr>
<th>#</th>
<th>AWB No.</th>
<th>Manifest Date</th>
<th>Forwarding No.</th>
<th>Through</th>
<th>Destination</th>
<th>Qty</th>
<th>Actual Weight</th>
<th>Length</th>
<th>Width</th>
<th>Height</th>
<th>Volumetric Weight</th>
<th>Mode</th>
<th>Remark</th>
<th>Action</th>
</tr>
</thead>
<tbody id="manifestRows">

<?php $sr=1; foreach($items as $it):
$itemId=(int)$it['id'];
$postItem=(isset($_POST['items'][$itemId])&&is_array($_POST['items'][$itemId]))?$_POST['items'][$itemId]:array();

$rowThroughName=(string)$it['co_courier'];
$rowThroughId='';
foreach($vendors as $vv){
    if(strcasecmp(trim((string)$vv['vendor_name']),trim($rowThroughName))===0){
        $rowThroughId=(string)$vv['vendor_id'];break;
    }
}
$rowThroughId=(string)me_val($postItem,'through_vendor_id',$rowThroughId);
$rowMode=(string)me_val($postItem,'mode',$it['mode']);
?>
<tr>
<td><?php echo $sr++;?></td>

<td>
<input type="text" class="form-control form-control-sm awb"
value="<?php echo me_h($it['awb_no']);?>" readonly>
</td>

<td>
<input type="date" class="form-control form-control-sm date-input row-manifest-date"
name="items[<?php echo $itemId;?>][manifest_date]"
value="<?php echo me_h(me_val($postItem,'manifest_date',$it['manifest_date']));?>" required>
</td>

<td>
<input type="text" class="form-control form-control-sm fwd"
name="items[<?php echo $itemId;?>][forwarding_no]"
value="<?php echo me_h(me_val($postItem,'forwarding_no',$it['forwarding_no']));?>" required>
</td>

<td>
<select class="form-control form-control-sm vendor-select row-through"
name="items[<?php echo $itemId;?>][through_vendor_id]" required>
<option value="">Select Vendor</option>
<?php foreach($vendors as $v):?>
<option value="<?php echo me_h($v['vendor_id']);?>" <?php echo ((string)$rowThroughId===(string)$v['vendor_id'])?'selected':'';?>>
<?php echo me_h($v['vendor_name']);?>
</option>
<?php endforeach;?>
</select>
</td>

<td>
<input type="text" class="form-control form-control-sm destination"
name="items[<?php echo $itemId;?>][destination]"
value="<?php echo me_h(me_val($postItem,'destination',$it['destination']));?>" required>
</td>

<td>
<input type="number" min="1" step="1" class="form-control form-control-sm number-input"
name="items[<?php echo $itemId;?>][quantity]"
value="<?php echo me_h(me_val($postItem,'quantity',$it['quantity']));?>" required>
</td>

<td>
<input type="number" min="0" step="0.01" class="form-control form-control-sm number-input"
name="items[<?php echo $itemId;?>][actual_weight]"
value="<?php echo me_h(me_val($postItem,'actual_weight',$it['actual_weight']));?>">
</td>

<td>
<input type="number" min="0" step="0.01"
class="form-control form-control-sm number-input dimension"
data-row="<?php echo $itemId;?>"
name="items[<?php echo $itemId;?>][length_cm]"
value="<?php echo me_h(me_val($postItem,'length_cm',$it['length_cm']));?>">
</td>

<td>
<input type="number" min="0" step="0.01"
class="form-control form-control-sm number-input dimension"
data-row="<?php echo $itemId;?>"
name="items[<?php echo $itemId;?>][width_cm]"
value="<?php echo me_h(me_val($postItem,'width_cm',$it['width_cm']));?>">
</td>

<td>
<input type="number" min="0" step="0.01"
class="form-control form-control-sm number-input dimension"
data-row="<?php echo $itemId;?>"
name="items[<?php echo $itemId;?>][height_cm]"
value="<?php echo me_h(me_val($postItem,'height_cm',$it['height_cm']));?>">
</td>

<td>
<input type="number" min="0" step="0.01"
class="form-control form-control-sm number-input"
id="vol_<?php echo $itemId;?>"
name="items[<?php echo $itemId;?>][volumetric_weight]"
value="<?php echo me_h(me_val($postItem,'volumetric_weight',$it['volumetric_weight']));?>">
</td>

<td>
<select class="form-control form-control-sm row-mode"
name="items[<?php echo $itemId;?>][mode]" required>
<option value="Air" <?php echo $rowMode==='Air'?'selected':'';?>>Air</option>
<option value="Surface" <?php echo $rowMode==='Surface'?'selected':'';?>>Surface</option>
</select>
</td>

<td>
<input type="text" class="form-control form-control-sm remark"
name="items[<?php echo $itemId;?>][remark]"
value="<?php echo me_h(me_val($postItem,'remark',$it['remark']));?>">
</td>
<td class="text-center">
<button type="button" class="btn btn-danger" onclick="removeManifestItem(<?php echo $itemId;?>, <?php echo me_h(json_encode((string)$it['awb_no'],JSON_HEX_APOS|JSON_HEX_QUOT));?>)">Remove</button>
</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>

<div class="row mt-3">
<div class="col-md-8 form-group">
<label><strong>Edit Reason / Remark</strong></label>
<input type="text" name="edit_remark" class="form-control" maxlength="500"
value="<?php echo me_h(isset($_POST['edit_remark'])?$_POST['edit_remark']:'');?>"
placeholder="Enter reason for editing the manifest">
</div>
</div>

<div class="action-bar d-flex justify-content-between">
<a href="operation_dashboard_records.php?view=manifest_created" class="btn btn-secondary">
<i class="fa fa-arrow-left"></i> Back
</a>
<button type="submit" name="save_manifest" value="1" class="btn btn-success btn-lg">
<i class="fa fa-save"></i> Generate Manifest
</button>
</div>

</form>
</div>
</div>
</div>
</div>


<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>


</div>

<script>
/* Prevent Enter in scanner/forwarding controls from submitting the entire form.
   Capture phase runs before other keydown handlers. */
(function(){
 var form=document.getElementById('manifestEditForm');
 if(!form)return;
 form.addEventListener('keydown',function(e){
   var t=e.target;
   if(e.key==='Enter' && t && (t.id==='awbScanner'||t.id==='forwardingScanner')){
     e.preventDefault();
   }
 },true);
 form.addEventListener('submit',function(e){
   var submitter=e.submitter || null;
   if(!submitter || submitter.name!=='save_manifest' || submitter.value!=='1'){
     e.preventDefault();
   }
 },true);
})();
(function(){
 var scanner=document.getElementById('awbScanner'),fwd=document.getElementById('forwardingScanner');
 var rows=document.getElementById('manifestRows'),message=document.getElementById('scanMessage');
 var staged={},pending=null,existing={};
 <?php foreach($items as $it): ?>
 existing[<?php echo json_encode((string)$it['awb_no']); ?>]=true;
 <?php endforeach; ?>
 var vendorNames=<?php echo json_encode($vendors,JSON_INVALID_UTF8_SUBSTITUTE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
 function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c];});}
 function notice(type,t){message.innerHTML='<div class="alert alert-'+type+'">'+esc(t)+'</div>';}
 function updateCount(){document.getElementById('scanCount').textContent=rows.querySelectorAll('tr').length;}
 function options(selected){return '<option value="">Select Vendor</option>'+vendorNames.map(function(v){return '<option value="'+esc(v.vendor_id)+'"'+(String(v.vendor_id)===String(selected)?' selected':'')+'>'+esc(v.vendor_name)+'</option>';}).join('');}
 function lookup(value){
   pending=null;fwd.value='';fwd.disabled=true;
   if(!document.getElementById('vendor_id').value||!document.getElementById('through_vendor_id').value){notice('warning','Select Vendor / Courier Name and Through Vendor first.');return;}
   scanner.disabled=true;
   fetch('operation_manifest_edit.php?id=<?php echo (int)$id; ?>&ajax_awb='+encodeURIComponent(value),{credentials:'same-origin'})
   .then(function(r){return r.json();}).then(function(r){
      if(!r.success)throw new Error(r.message||'AWB not available.');
      var available=r.records.filter(function(d){return !existing[String(d.awb_no)]&&!Object.values(staged).some(function(x){return x.awb_no===d.awb_no;});});
      if(!available.length)throw new Error('AWB already added to this Manifest.');
      if(available.length>1)notice('info','Multiple In-Scan records found; using latest available record (ID '+available[0].inscan_item_id+').');
      else notice('info','AWB matched. Enter Forwarding Number.');
      pending=available[0];fwd.disabled=false;fwd.value='';fwd.focus();
   }).catch(function(e){pending=null;fwd.disabled=true;notice('danger',e.message);})
   .finally(function(){scanner.disabled=false;});
 }
 function add(forwarding){
   if(!pending){notice('warning','Validate AWB first.');return;}
   if(!String(forwarding).trim()){notice('warning','Forwarding Number is required.');return;}
   var d=pending,id=String(d.inscan_item_id),date=document.getElementById('header_manifest_date').value;
   var through=document.getElementById('through_vendor_id').value,mode=document.getElementById('header_shipping_mode').value;
   if(!date||!through){notice('warning','Select Manifest Date and Through Vendor.');return;}
   if(!['Air','Surface'].includes(mode))mode='Surface';
   var tr=document.createElement('tr');tr.setAttribute('data-new-id',id);
   var prefix='new_items['+id+']';
   function input(key,val,type,cls){return '<input class="form-control '+(cls||'')+'" type="'+(type||'text')+'" name="'+prefix+'['+key+']" value="'+esc(val)+'" '+(['forwarding_no','destination','quantity'].includes(key)?'required':'')+'>';}
   tr.innerHTML='<td>New</td><td><input class="form-control awb" readonly value="'+esc(d.awb_no)+'"><input type="hidden" name="'+prefix+'[inscan_item_id]" value="'+esc(id)+'"></td>'+
    '<td>'+input('manifest_date',date,'date','row-manifest-date')+'</td>'+
    '<td>'+input('forwarding_no',forwarding,'text','fwd')+'</td>'+
    '<td><select name="'+prefix+'[through_vendor_id]" class="form-control row-through" required>'+options(through)+'</select></td>'+
    '<td>'+input('destination',d.destination,'text','destination')+'</td>'+
    '<td>'+input('quantity',d.quantity,'number','number-input')+'</td>'+
    '<td>'+input('actual_weight',d.actual_weight,'number','number-input')+'</td>'+
    '<td>'+input('length_cm',d.length_cm,'number','number-input dimension')+'</td>'+
    '<td>'+input('width_cm',d.width_cm,'number','number-input dimension')+'</td>'+
    '<td>'+input('height_cm',d.height_cm,'number','number-input dimension')+'</td>'+
    '<td>'+input('volumetric_weight',d.volumetric_weight,'number','number-input')+'</td>'+
    '<td><select name="'+prefix+'[mode]" class="form-control row-mode"><option value="Air"'+(mode==='Air'?' selected':'')+'>Air</option><option value="Surface"'+(mode==='Surface'?' selected':'')+'>Surface</option></select></td>'+
    '<td>'+input('remark','','text','remark')+'</td>'+
    '<td><button type="button" class="btn btn-danger remove-staged">Remove</button></td>';
   tr.querySelectorAll('input[type="number"]').forEach(function(el){el.min=el.name.endsWith('[quantity]')?'1':'0';el.step=el.name.endsWith('[quantity]')?'1':'any';});
   tr.querySelectorAll('.dimension').forEach(function(el){el.addEventListener('input',function(){
     var v=Array.from(tr.querySelectorAll('.dimension')).map(function(x){return parseFloat(x.value)||0;});
     tr.querySelector('input[name$="[volumetric_weight]"]').value=(v[0]*v[1]*v[2]/5000).toFixed(3);
   });});
   rows.prepend(tr);staged[id]=d;pending=null;scanner.value='';fwd.value='';fwd.disabled=true;updateCount();notice('success','AWB added to the list. Click Generate Manifest to save.');scanner.focus();
 }
 scanner.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();if(scanner.value.trim())lookup(scanner.value.trim());}});
 fwd.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();if(fwd.value.trim())add(fwd.value.trim());else notice('warning','Forwarding Number is required.');}});
 rows.addEventListener('click',function(e){var b=e.target.closest('.remove-staged');if(!b)return;var tr=b.closest('tr');delete staged[tr.getAttribute('data-new-id')];tr.remove();updateCount();scanner.focus();});
 updateCount();
})();
function removeManifestItem(id,awb){
    if(!confirm('Remove AWB '+awb+' from this manifest?'))return;
    document.getElementById('remove_item_id').value=id;
    document.getElementById('removeManifestItemForm').submit();
}
(function(){
    function calculateVol(rowId){
        var row=document.querySelector('[data-row="'+rowId+'"]').closest('tr');
        if(!row)return;
        var dims=row.querySelectorAll('.dimension');
        if(dims.length<3)return;
        var l=parseFloat(dims[0].value)||0;
        var w=parseFloat(dims[1].value)||0;
        var h=parseFloat(dims[2].value)||0;
        var vol=(l*w*h)/5000;
        var box=document.getElementById('vol_'+rowId);
        if(box)box.value=vol>0?vol.toFixed(2):'0.00';
    }

    document.querySelectorAll('.dimension').forEach(function(el){
        el.addEventListener('input',function(){
            calculateVol(this.getAttribute('data-row'));
        });
    });

    document.getElementById('applyHeader').addEventListener('click',function(){
        var date=document.getElementById('header_manifest_date').value;
        var through=document.getElementById('through_vendor_id').value;
        var mode=document.getElementById('header_shipping_mode').value;

        document.querySelectorAll('.row-manifest-date').forEach(function(el){
            if(date)el.value=date;
        });
        document.querySelectorAll('.row-through').forEach(function(el){
            if(through)el.value=through;
        });
        document.querySelectorAll('.row-mode').forEach(function(el){
            if(mode)el.value=mode;
        });
    });

    document.getElementById('manifestEditForm').addEventListener('submit',function(e){
        if(!this.checkValidity()){
            e.preventDefault();
            this.reportValidity();
        }
    });
})();
</script>
</body>
</html>

<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set("Asia/Kolkata");
mysqli_query($conn, "SET time_zone = '+05:30'");

$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? (string)$_SESSION['employee_id'] : '';
$user_clients = isset($_SESSION['user_clients']) ? trim((string)$_SESSION['user_clients']) : '';

if ($itype == '3' || $itype == '5') { header('Location: index.php'); exit; }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));

$pageheading=' Pickup Entry & Verification';
$errors=array();

function pv_post($k,$d=''){ return isset($_POST[$k])?trim((string)$_POST[$k]):$d; }
function pv_bind($s,$t,&$v){$p=array($t);foreach($v as &$x)$p[]=&$x;return call_user_func_array(array($s,'bind_param'),$p);}
function pv_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q); if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;pv_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);return $a;
}
function pv_one($c,$q,$t='',$p=array()){$a=pv_all($c,$q,$t,$p);return $a?$a[0]:null;}
function pv_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;pv_bind($s,$t,$v);}
    mysqli_stmt_execute($s);mysqli_stmt_close($s);
}
function pv_csrf(){
    $x=pv_post('csrf_token');
    if(!$x || !hash_equals($_SESSION['csrf_token'],$x))throw new Exception('Invalid or expired request. Please refresh the page.');
}
function pv_table_exists($c,$t){
    $r=pv_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));
    return $r&&(int)$r['c']>0;
}
function pv_column_exists($c,$t,$col){
    $r=pv_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($t,$col));
    return $r&&(int)$r['c']>0;
}
function pv_upload_gatepass($file){
    if(!isset($file) || !isset($file['error']) || $file['error']===UPLOAD_ERR_NO_FILE)return '';
    if($file['error']!==UPLOAD_ERR_OK)throw new Exception('Gatepass/Docket upload failed.');
    if($file['size']>5*1024*1024)throw new Exception('Gatepass/Docket file size cannot exceed 5 MB.');
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    $allowed=array('pdf','jpg','jpeg','png');
    if(!in_array($ext,$allowed,true))throw new Exception('Gatepass/Docket must be PDF, JPG, JPEG or PNG.');
    $dir=__DIR__.'/uploads/pickup_gatepass';
    if(!is_dir($dir) && !mkdir($dir,0755,true))throw new Exception('Unable to create gatepass upload folder.');
    $name='pickup_'.date('YmdHis').'_'.bin2hex(random_bytes(5)).'.'.$ext;
    if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name))throw new Exception('Unable to save Gatepass/Docket.');
    return 'uploads/pickup_gatepass/'.$name;
}
function pv_columns($c,$table){
    $rows=pv_all($c,"SELECT COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?",'s',array($table));
    return array_column($rows,'COLUMN_NAME');
}
function pv_col($cols,$options){foreach($options as $o)if(in_array($o,$cols,true))return $o;return null;}
function pv_ident($name){return '`'.str_replace('`','``',$name).'`';}
function pv_assignee_name($c,$request){
    if(strtolower(trim((string)($request['pickup_by']??'')))!=='vendor')
        return trim((string)($request['field_assistant_name']??''));

    $names=array();
    $original=trim((string)($request['vendor_name']??''));
    if($original==='') $original=trim((string)($request['field_assistant_name']??''));
    if($original!=='') $names[]=$original;

    if(pv_table_exists($c,'operation_vendor_transhipment')){
        $rows=pv_all($c,"SELECT tranship_vendor_name FROM operation_vendor_transhipment WHERE pickup_request_id=? ORDER BY id ASC",'i',array((int)$request['id']));
        foreach($rows as $row){
            $name=trim((string)$row['tranship_vendor_name']);
            if($name!=='' && (empty($names) || end($names)!==$name)) $names[]=$name;
        }
    }
    return implode(' - ',$names);
}
function pv_find_movement($c,$request,$item,$serial){
    $cols=pv_columns($c,'tbl_movement_details');
    $awbCol=pv_col($cols,array('awb_no','awb_number','awb'));
    $itemCols=pv_columns($c,'operation_pickup_request_items');
    $itemAwb=pv_col($itemCols,array('awb_no','awb_number','awb'));
    // A request item must identify its exact movement; never match another request's serial.
    if(in_array('movement_id',$itemCols,true) && (int)$item['movement_id']>0){
        return pv_one($c,"SELECT id FROM tbl_movement_details WHERE id=? AND customer_id=? AND assets_type=? LIMIT 1",'iii',array((int)$item['movement_id'],(int)$request['customer_id'],(int)$item['asset_type_id']));
    }
    if(in_array('matched_movement_id',$itemCols,true) && (int)$item['matched_movement_id']>0){
        return pv_one($c,"SELECT id FROM tbl_movement_details WHERE id=? AND customer_id=? AND assets_type=? LIMIT 1",'iii',array((int)$item['matched_movement_id'],(int)$request['customer_id'],(int)$item['asset_type_id']));
    }
    if(!$awbCol || !$itemAwb || trim((string)$item[$itemAwb])==='')return null;
    $branchCol=pv_col($cols,array('from_branch_code','branch_code','pickup_branch_code'));
    if(!$branchCol || !trim((string)$request['branch_code']))return null;
    return pv_one($c,"SELECT id FROM tbl_movement_details WHERE customer_id=? AND assets_type=? AND ".pv_ident($awbCol)."=? AND ".pv_ident($branchCol)."=? LIMIT 1",'iiss',array((int)$request['customer_id'],(int)$item['asset_type_id'],trim((string)$item[$itemAwb]),trim((string)$request['branch_code'])));
}
function pv_lp_config($c){
    $cols=pv_columns($c,'lp_cartridge_movements');
    return array('cols'=>$cols,'id'=>pv_col($cols,array('id')),
      'awb'=>pv_col($cols,array('awb_no')),
      'challan'=>pv_col($cols,array('challan_no')),
      'status'=>pv_col($cols,array('movement_status')));
}
function pv_lp_search($c,$config,$term){
    $fields=array_values(array_unique(array_filter(array($config['awb'],$config['challan']))));
    if(!$fields || !$config['id'] || !$config['status'])throw new Exception('Required LP columns awb_no, challan_no or movement_status are missing.');
    $parts=array();$params=array();
    foreach($fields as $field){$parts[]=pv_ident($field).'=?';$params[]=$term;}
    $q='SELECT * FROM `lp_cartridge_movements` WHERE ('.implode(' OR ',$parts).') ORDER BY `id` LIMIT 100';
    return pv_all($c,$q,str_repeat('s',count($params)),$params);
}
function pv_lp_pending($status){return trim((string)$status)==='' || in_array(strtolower(trim((string)$status)),array('pending','pending for verification'),true);}
function pv_lp_ready($status){return strtolower(trim((string)$status))==='ready for inscan';}
function pv_lp_label($row,$config,$field){$col=$config[$field];return $col && isset($row[$col])?(string)$row[$col]:'';}

function pv_record_status($c,$source,$mid,$awb,$new,$action,$refTable,$refId,$vendor,$remark,$employee,$now){
    $old=null; $oldDate=null;
    if($mid!==null){
        if(!in_array($source,array('tbl_movement_details','lp_cartridge_movements'),true))throw new Exception('Invalid movement source.');
        $row=pv_one($c,"SELECT * FROM `$source` WHERE id=? FOR UPDATE",'i',array($mid));
        if(!$row)throw new Exception('Movement not found: '.$mid);
        $old=$row['operation_status']; $oldDate=$row['ops_status_datetime'];
        $awb=(string)($row['awb_no']??$awb);
        $allowed=array('','movement received','aligned vendor for pickup','pickup request created','pickup assign','pickup assigned','pickup completed','pickup verified','pickup mismatch','pending','pending for verification','ready for inscan');
        if(!in_array(strtolower(trim((string)$old)),$allowed,true))throw new Exception('Movement '.$mid.' has a subsequent or unsupported operation status: '.$old);
        pv_exec($c,"UPDATE `$source` SET operation_status=?,ops_status_by=?,ops_status_datetime=? WHERE id=?",'sssi',array($new,$employee,$now,$mid));
    }
    $ip=$_SERVER['REMOTE_ADDR']??null;
    pv_exec($c,"INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,'Pickup Verification',?,?,?,?,?,?,?,?,?,?,?,?)",'issssssssiissss',array($mid,(string)$awb,$source,$action,$old,$new,$oldDate,$now,$refTable,$refId,$vendor,$remark,$employee,$now,$ip));
}

/* Required DB additions */
foreach(array('operation_pickup_request','operation_pickup_request_items','operation_physical_store_assets','operation_pickup_mismatch') as $t){
    if(!pv_table_exists($conn,$t))$errors[]="Required table {$t} is missing. Run operation_pickup_verification_update.sql.";
}
foreach(array('verified_qty','verified_serial_no','verification_status','verification_remark') as $col){
    if(pv_table_exists($conn,'operation_pickup_request_items') && !pv_column_exists($conn,'operation_pickup_request_items',$col))
        $errors[]="Column {$col} is missing in operation_pickup_request_items. Run operation_pickup_verification_update.sql.";
}

/* Verify */
if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['verify_pickup'])){
    try{
        pv_csrf();
        if(trim($employee_id)==='')throw new Exception('Employee ID is missing from your session. Please log in again.');
        $rid=(int)pv_post('pickup_request_id','0');
        mysqli_begin_transaction($conn);
        $now=date('Y-m-d H:i:s');
        $request=pv_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? LIMIT 1 FOR UPDATE",'i',array($rid));
        if(!$request)throw new Exception('Pickup Request not found.');
         if($user_clients!=='' && !in_array((int)$request['customer_id'],array_map('intval',explode(',',$user_clients)),true))throw new Exception('Access denied for this customer.');
        if($request['request_status']==='Cancelled' || $request['request_status']==='Picked Up')throw new Exception('Cancelled Pickup Request cannot be verified.');

        $gatepass_no=pv_post('gatepass_no');
        $overall_remark=pv_post('verification_remark');
        $gatepass_file=pv_upload_gatepass(isset($_FILES['gatepass_file'])?$_FILES['gatepass_file']:array());

        $items=pv_all($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? ORDER BY id",'i',array($rid));
        if(!$items)throw new Exception('No assets found in this Pickup Request.');

        $vqtys=isset($_POST['verified_qty'])?(array)$_POST['verified_qty']:array();
        $vsns=isset($_POST['verified_serial_no'])?(array)$_POST['verified_serial_no']:array();
        $vstatus=isset($_POST['verification_status'])?(array)$_POST['verification_status']:array();
        $vreason=isset($_POST['mismatch_reason'])?(array)$_POST['mismatch_reason']:array();

        $hasMismatch=false;$manualNeedsMovement=false;

        foreach($items as $item){
            $iid=(int)$item['id'];
            $qty=isset($vqtys[$iid])?(int)$vqtys[$iid]:0;
            $serial=isset($vsns[$iid])?trim((string)$vsns[$iid]):'';
            $status=isset($vstatus[$iid])?trim((string)$vstatus[$iid]):'';
            $reason=isset($vreason[$iid])?trim((string)$vreason[$iid]):'';

            if($qty<0)throw new Exception('Verified quantity cannot be negative.');
            if(!in_array($status,array('Verified','Mismatch'),true))throw new Exception('Select verification result for every asset.');
            if($status==='Verified' && $qty!==(int)$item['asset_qty'])throw new Exception('Verified quantity must match expected quantity. Mark the item Mismatch otherwise.');
             if($status==='Mismatch' && $reason==='')throw new Exception('Mismatch reason is mandatory for mismatched assets.');

            pv_exec($conn,
                "UPDATE operation_pickup_request_items
                 SET verified_qty=?,verified_serial_no=?,verification_status=?,verification_remark=?,verified_by=?,verified_at=NOW()
                 WHERE id=?",
                'issssi',array($qty,$serial,$status,$reason,$employee_id,$iid));

            if($status==='Mismatch'){
                $hasMismatch=true;
                pv_exec($conn,
                    "INSERT INTO operation_pickup_mismatch
                    (pickup_request_id,pickup_request_item_id,customer_id,asset_type_id,expected_qty,verified_qty,expected_serial_no,verified_serial_no,mismatch_reason,mismatch_status,created_by,created_at)
                    VALUES (?,?,?,?,?,?,?,?,?,'Open',?,NOW())",
                    'iiiiiissss',array($rid,$iid,$request['customer_id'],$item['asset_type_id'],$item['asset_qty'],$qty,$item['asset_serial_no'],$serial,$reason,$employee_id));
                $mismatchId=mysqli_insert_id($conn);
                $movement=pv_find_movement($conn,$request,$item,$serial);
                pv_record_status($conn,$movement?'tbl_movement_details':null,$movement?(int)$movement['id']:null,$item['awb_no']??'', 'Pickup Mismatch','MISMATCH','operation_pickup_mismatch',$mismatchId,!empty($request['vendor_id'])?(int)$request['vendor_id']:null,$reason,$employee_id,$now);
                continue;
            }

            /* Verified physical stock */
            pv_exec($conn,
                "INSERT INTO operation_physical_store_assets
                (pickup_request_id,pickup_request_item_id,customer_id,customer_name,branch_code,asset_type_id,asset_name,quantity,serial_no,source_type,stock_status,received_at,verified_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,'Available at Store',NOW(),?)",
                'iiissisisss',array($rid,$iid,$request['customer_id'],$request['customer_name'],$request['branch_code'],$item['asset_type_id'],$item['asset_name'],$qty,$serial,$item['source_type'],$employee_id));

            /* If serial was blank at request time, preserve the verified serial */
            if(trim((string)$item['asset_serial_no'])==='' && $serial!==''){
                pv_exec($conn,"UPDATE operation_pickup_request_items SET asset_serial_no=? WHERE id=?",'si',array($serial,$iid));
            }

            /* Match to movement by customer + asset type + serial */
            $movement=pv_find_movement($conn,$request,$item,$serial);
            if($movement){
                pv_record_status($conn,'tbl_movement_details',(int)$movement['id'],$item['awb_no']??'','Ready for Inscan','VERIFY','operation_pickup_request_items',$iid,!empty($request['vendor_id'])?(int)$request['vendor_id']:null,$overall_remark,$employee_id,$now);
                pv_exec($conn,
                    "UPDATE operation_pickup_request_items
                     SET matched_movement_id=?,movement_match_status='Matched - Ready for Inscan'
                     WHERE id=?",
                    'ii',array((int)$movement['id'],$iid));
            }else{
                pv_record_status($conn,null,null,$item['awb_no']??'','Pickup Verified','VERIFY','operation_pickup_request_items',$iid,!empty($request['vendor_id'])?(int)$request['vendor_id']:null,'Movement not matched. '.$overall_remark,$employee_id,$now);
                if($item['source_type']==='MANUAL')$manualNeedsMovement=true;
                pv_exec($conn,
                    "UPDATE operation_pickup_request_items
                     SET movement_match_status=?
                     WHERE id=?",
                    'si',array($item['source_type']==='MANUAL'?'Movement Entry Required':'Movement Not Matched',$iid));
            }
        }

        pv_exec($conn,
            "UPDATE operation_pickup_request SET
             request_status='Picked Up',gatepass_no=?,gatepass_file=IF(?='',gatepass_file,?),
             verification_remark=?,verified_by=?,verified_at=NOW(),
             manual_movement_required=?
             WHERE id=?",
            'sssssii',array($gatepass_no,$gatepass_file,$gatepass_file,$overall_remark,$employee_id,$manualNeedsMovement?1:0,$rid));

        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']=$hasMismatch
            ? 'Pickup verification saved. Mismatched assets have been recorded for further action.'
            : 'Pickup verification completed. Verified assets are now available at store.';
        header('Location: operation_pickup_entry_verification.php?view_id='.$rid);
        exit;
    }catch(Throwable $e){@mysqli_rollback($conn);$errors[]=$e->getMessage();}
}

/* LP scan-and-verify: session queue contains identifiers only, never trusted movement data. */
$lpConfig=pv_table_exists($conn,'lp_cartridge_movements')?pv_lp_config($conn):null;
if(!isset($_SESSION['lp_verification_queue']))$_SESSION['lp_verification_queue']=array();
if($_SERVER['REQUEST_METHOD']==='POST' && (isset($_POST['lp_scan']) || isset($_POST['lp_remove']) || isset($_POST['lp_save']))){
 try{
    pv_csrf();
    if(!$lpConfig)throw new Exception('lp_cartridge_movements table is missing.');
    if(!$lpConfig['id'] || !$lpConfig['status'] || (!$lpConfig['awb'] && !$lpConfig['challan']))throw new Exception('LP movement schema requires id, movement_status and awb_no or challan_no.');
    if(isset($_POST['lp_scan'])){
       $term=pv_post('lp_scan_value');if($term==='')throw new Exception('Enter or scan AWB / Challan number.');
       $found=pv_lp_search($conn,$lpConfig,$term);if(!$found)throw new Exception('No LP movement found for this AWB / Challan number.');
       $added=0;
       foreach($found as $row){
          $id=trim((string)$row[$lpConfig['id']]);
          if($id==='')continue;
          if(!pv_lp_pending($row[$lpConfig['status']]))continue;
          if(!in_array($id,$_SESSION['lp_verification_queue'],true)){$_SESSION['lp_verification_queue'][]=$id;$added++;}
       }
       if(!$added)throw new Exception('No new pending/blank-status LP movements found. Records may already be queued or processed.');
       $_SESSION['msg']=$added.' LP movement(s) added for verification.';
    }elseif(isset($_POST['lp_remove'])){
       $id=pv_post('lp_remove');$_SESSION['lp_verification_queue']=array_values(array_diff($_SESSION['lp_verification_queue'],array($id)));
    }else{
       if(trim($employee_id)==='')throw new Exception('Employee ID is missing from your session.');
       $now=date('Y-m-d H:i:s');
       $selected=isset($_POST['lp_verified'])?(array)$_POST['lp_verified']:array();
       $ids=array_values(array_unique(array_map('trim',$selected)));
       $ids=array_values(array_filter($ids,static function($v){return $v!=='';}));
       if(!$ids)throw new Exception('Select at least one verified LP movement before saving.');
       foreach($ids as $id)if(!in_array($id,$_SESSION['lp_verification_queue'],true))throw new Exception('Invalid LP movement selection.');
       mysqli_begin_transaction($conn);
       $count=0;
       foreach($ids as $id){
          $idCol=pv_ident($lpConfig['id']);$statusCol=pv_ident($lpConfig['status']);
          $rows=pv_all($conn,"SELECT * FROM `lp_cartridge_movements` WHERE $idCol=? FOR UPDATE",'s',array($id));
          if(count($rows)!==1 || !pv_lp_pending($rows[0][$lpConfig['status']]))throw new Exception('LP movement ID '.$id.' is no longer pending. Refresh the page.');
          $lpRow=$rows[0];
          $awb=pv_lp_label($lpRow,$lpConfig,'awb');
          $challan=pv_lp_label($lpRow,$lpConfig,'challan');
          $remark='LP movement physically verified'.($challan!==''?'; Challan: '.$challan:'');
          pv_record_status($conn,'lp_cartridge_movements',(int)$id,$awb,'Ready for Inscan','VERIFY','lp_cartridge_movements',(int)$id,null,$remark,$employee_id,$now);
          pv_exec($conn,"UPDATE `lp_cartridge_movements` SET $statusCol='Ready for Inscan' WHERE $idCol=?",'s',array($id));
          $count++;
       }
       mysqli_commit($conn);
       $_SESSION['lp_verification_queue']=array_values(array_diff($_SESSION['lp_verification_queue'],$ids));
       $_SESSION['msg']=$count.' LP movement(s) verified and marked Ready for Inscan.';
    }
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    header('Location: operation_pickup_entry_verification.php?mode=lp');exit;
 }catch(Throwable $e){@mysqli_rollback($conn);$errors[]=$e->getMessage();}
}
$lpQueue=array();
if($lpConfig && $lpConfig['id'] && $lpConfig['status']){
 foreach($_SESSION['lp_verification_queue'] as $id){
   $row=pv_one($conn,'SELECT * FROM `lp_cartridge_movements` WHERE '.pv_ident($lpConfig['id']).'=? LIMIT 1','s',array((string)$id));
   if($row && pv_lp_pending($row[$lpConfig['status']]))$lpQueue[]=$row;
 }
}

/* Page data: separate listing, pickup verification and LP verification views. */
$mode=isset($_GET['mode']) && $_GET['mode']==='lp'?'lp':(isset($_GET['view_id'])?'pickup':'list');
$view_id=$mode==='pickup'?(int)$_GET['view_id']:0;
$viewRequest=null;$viewItems=array();$requests=array();$totalRequests=0;
if($mode==='pickup' && $view_id>0 && !$errors){
    $viewRequest=pv_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? LIMIT 1",'i',array($view_id));
    if($viewRequest && $user_clients!=='' && !in_array((int)$viewRequest['customer_id'],array_map('intval',explode(',',$user_clients)),true))$viewRequest=null;
    if($viewRequest)$viewItems=pv_all($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? ORDER BY id",'i',array($view_id));
}
$pageSize=20;
$page=max(1,isset($_GET['page'])?(int)$_GET['page']:1);
$totalPages=1;
if($mode==='list' && !$errors){
    $where="r.request_status IN ('Assigned','Hold') AND r.verified_at IS NULL";
    if($user_clients!==''){
        $ids=array_filter(array_map('intval',explode(',',$user_clients)));
        $where.=$ids?' AND r.customer_id IN('.implode(',',$ids).')':' AND 1=0';
    }
    $countRow=pv_one($conn,"SELECT COUNT(*) AS total FROM operation_pickup_request r WHERE {$where}");
    $totalRequests=(int)$countRow['total'];
    $totalPages=max(1,(int)ceil($totalRequests/$pageSize));
    $page=min($page,$totalPages);
    $offset=($page-1)*$pageSize;
    $requests=pv_all($conn,"SELECT r.*,
      (SELECT COALESCE(SUM(i.asset_qty),0) FROM operation_pickup_request_items i WHERE i.pickup_request_id=r.id) total_qty,
      (SELECT COUNT(*) FROM operation_pickup_request_items i WHERE i.pickup_request_id=r.id AND i.verification_status='Mismatch') mismatch_count
      FROM operation_pickup_request r WHERE {$where} ORDER BY r.id DESC LIMIT {$pageSize} OFFSET {$offset}");
}

if($requests){
    foreach($requests as &$requestRow) $requestRow['_assignee_display']=pv_assignee_name($conn,$requestRow);
    unset($requestRow);
}
if($viewRequest) $viewRequest['_assignee_display']=pv_assignee_name($conn,$viewRequest);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Pickup Entry & Verification</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}
.serial-box{min-width:220px}.mismatch-box{min-width:220px}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="Pickup Entry & Verification";include "adminbreadcrumb.php";?>
<div class="card mb-3">
<div class="card-header"><div class="row"><div class="col-md-6"><i class="fa fa-check-square-o"></i><?php echo $pageheading;?></div>
<div class="col-md-6" style="text-align:right"><a class="btn btn-sm btn-outline-secondary mr-2" href="operation_pickup_entry_verification.php"><i class="fa fa-list"></i> Pending Requests</a><a class="btn btn-sm btn-primary" href="operation_pickup_entry_verification.php?mode=lp" target="_blank" rel="noopener"><i class="fa fa-barcode"></i> Verify LP Movements</a></div></div></div>
<div class="card-body">

<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['msg'],ENT_QUOTES,'UTF-8');unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8');?></li><?php endforeach;?></ul></div><?php endif;?>

<?php if($mode==='list'): ?>
<div class="section-heading">Pickup Requests Pending Verification <span class="badge badge-secondary"><?php echo $totalRequests; ?></span></div>
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>Request ID</th><th>Customer</th><th>Branch</th><th>Field Assistant / Vendor Name</th><th>Total Qty</th><th>Status</th><th>Mismatch</th></tr></thead>
<tbody>
<?php if(!$requests):?><tr><td colspan="7" class="text-center">No pickup requests available for verification.</td></tr><?php endif;?>
<?php foreach($requests as $r):?><tr>
<td><a target="_blank" rel="noopener" href="operation_pickup_entry_verification.php?view_id=<?php echo (int)$r['id'];?>"><strong><?php echo htmlspecialchars($r['request_id'],ENT_QUOTES,'UTF-8');?></strong></a></td>
<td><?php echo htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo htmlspecialchars($r['branch_code'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo htmlspecialchars($r['_assignee_display'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$r['total_qty'];?></td><td><?php echo htmlspecialchars($r['request_status'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$r['mismatch_count'];?></td>
</tr><?php endforeach;?>
</tbody></table></div>
<?php if($totalPages>1): ?>
<nav aria-label="Pickup request pagination"><ul class="pagination flex-wrap">
<li class="page-item <?php echo $page<=1?'disabled':''; ?>"><a class="page-link" href="?page=<?php echo max(1,$page-1); ?>">Previous</a></li>
<?php for($pg=max(1,$page-2);$pg<=min($totalPages,$page+2);$pg++): ?>
<li class="page-item <?php echo $pg===$page?'active':''; ?>"><a class="page-link" href="?page=<?php echo $pg; ?>"><?php echo $pg; ?></a></li>
<?php endfor; ?>
<li class="page-item <?php echo $page>=$totalPages?'disabled':''; ?>"><a class="page-link" href="?page=<?php echo min($totalPages,$page+1); ?>">Next</a></li>
</ul></nav>
<?php endif; ?>
<p class="text-muted">Showing <?php echo $totalRequests?($page-1)*$pageSize+1:0; ?>–<?php echo min($totalRequests,$page*$pageSize); ?> of <?php echo $totalRequests; ?> pending requests.</p>
<?php endif; ?>

<?php if($mode==='pickup' && !$viewRequest): ?><div class="alert alert-warning">Pickup request not found or access denied.</div><?php endif; ?>
<?php if($mode==='pickup' && $viewRequest):?>
<div class="section-heading">Pickup Entry & Asset Verification</div>
<table class="table table-bordered">
<tr><th width="18%">Request ID</th><td><?php echo htmlspecialchars($viewRequest['request_id'],ENT_QUOTES,'UTF-8');?></td><th width="18%">Field Assistant / Vendor Name</th><td><?php echo htmlspecialchars($viewRequest['_assignee_display'],ENT_QUOTES,'UTF-8');?></td></tr>
<tr><th>Customer</th><td><?php echo htmlspecialchars($viewRequest['customer_name'],ENT_QUOTES,'UTF-8');?></td><th>Branch Code</th><td><?php echo htmlspecialchars($viewRequest['branch_code'],ENT_QUOTES,'UTF-8');?></td></tr>
<tr><th>Customer Branch Address</th><td colspan="3"><?php echo htmlspecialchars($viewRequest['branch_address'],ENT_QUOTES,'UTF-8');?></td></tr>
</table>

<?php if(!empty($viewRequest['manual_movement_required'])):?><div class="alert alert-warning"><strong>Movement Entry Required:</strong> One or more manually entered pickup assets could not be matched in <code>tbl_movement_details</code>. These movement entries need to be added before further processing.</div><?php endif;?>

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8');?>">
<input type="hidden" name="pickup_request_id" value="<?php echo (int)$viewRequest['id'];?>">

<div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Source</th><th>Asset Type</th><th>Expected Qty</th><th>Expected Serial No</th><th>Verified Qty</th><th>Verified / Add Serial No</th><th>Result</th><th>Mismatch Details</th><th>Movement Match</th></tr></thead>
<tbody>
<?php foreach($viewItems as $i):?>
<tr>
<td><?php echo htmlspecialchars($i['source_type'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo htmlspecialchars($i['asset_name'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$i['asset_qty'];?></td>
<td><?php echo htmlspecialchars($i['asset_serial_no'],ENT_QUOTES,'UTF-8');?></td>
<td><input type="number" class="form-control" min="0" name="verified_qty[<?php echo (int)$i['id'];?>]" value="<?php echo $i['verified_qty']!==null?(int)$i['verified_qty']:(int)$i['asset_qty'];?>" <?php echo $viewRequest['request_status']==='Picked Up'?'readonly':'';?>></td>
<td><input type="text" class="form-control serial-box" name="verified_serial_no[<?php echo (int)$i['id'];?>]" value="<?php echo htmlspecialchars($i['verified_serial_no']!==null?$i['verified_serial_no']:$i['asset_serial_no'],ENT_QUOTES,'UTF-8');?>" placeholder="Enter serial number" <?php echo $viewRequest['request_status']==='Picked Up'?'readonly':'';?>></td>
<td><select class="form-control" name="verification_status[<?php echo (int)$i['id'];?>]" <?php echo $viewRequest['request_status']==='Picked Up'?'disabled':'';?>>
<option value="Verified" <?php echo $i['verification_status']==='Verified'?'selected':'';?>>Verified</option>
<option value="Mismatch" <?php echo $i['verification_status']==='Mismatch'?'selected':'';?>>Mismatch</option>
</select></td>
<td><textarea class="form-control mismatch-box" name="mismatch_reason[<?php echo (int)$i['id'];?>]" rows="2" <?php echo $viewRequest['request_status']==='Picked Up'?'readonly':'';?>><?php echo htmlspecialchars($i['verification_remark'],ENT_QUOTES,'UTF-8');?></textarea></td>
<td><?php echo htmlspecialchars($i['movement_match_status'],ENT_QUOTES,'UTF-8');?></td>
</tr>
<?php endforeach;?>
</tbody></table></div>

<table class="table">
<tr><td width="18%"><strong>Gatepass / Docket No.</strong></td><td><input type="text" name="gatepass_no" class="form-control" value="<?php echo htmlspecialchars($viewRequest['gatepass_no'],ENT_QUOTES,'UTF-8');?>" <?php echo $viewRequest['request_status']==='Picked Up'?'readonly':'';?>></td></tr>
<tr><td><strong>Upload Gatepass / Docket</strong></td><td>
<?php if(!empty($viewRequest['gatepass_file'])):?><a href="<?php echo htmlspecialchars($viewRequest['gatepass_file'],ENT_QUOTES,'UTF-8');?>" target="_blank">View Uploaded Document</a><br><?php endif;?>
<?php if($viewRequest['request_status']!=='Picked Up'):?><input type="file" name="gatepass_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png"><small>PDF/JPG/PNG, maximum 5 MB.</small><?php endif;?>
</td></tr>
<tr><td><strong>Verification Remark</strong></td><td><textarea name="verification_remark" class="form-control" rows="2" <?php echo $viewRequest['request_status']==='Picked Up'?'readonly':'';?>><?php echo htmlspecialchars($viewRequest['verification_remark'],ENT_QUOTES,'UTF-8');?></textarea></td></tr>
<?php if($viewRequest['request_status']!=='Picked Up'):?><tr><td></td><td><button name="verify_pickup" class="btn btn-success" onclick="return confirm('Complete pickup verification and add verified assets to physical store?');"><i class="fa fa-check"></i> Verify & Receive at Store</button></td></tr><?php endif;?>
</table>
</form>
<?php endif;?>

<?php if($mode==='lp'): ?>
<div class="section-heading" id="lp-verification">LP Cartridge Movement – Scan & Verify</div>
<p>Scan an AWB or challan number to add pending or blank-status movements. Select only physically verified records and save.</p>
<form method="post" class="form-inline mb-3">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8'); ?>">
<input type="text" name="lp_scan_value" class="form-control mr-2 mb-2" style="min-width:280px" placeholder="Scan / enter AWB or Challan No." autofocus required>
<button type="submit" name="lp_scan" value="1" class="btn btn-primary mb-2">Add Movement</button>
</form>
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>Verify</th><th>Movement ID</th><th>Entry Date</th><th>AWB No.</th><th>Challan No.</th><th>Company Name</th><th>Branch Code</th><th>Model No.</th><th>Qty</th><th>Movement Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$lpQueue): ?><tr><td colspan="11" class="text-center">No LP movements scanned yet.</td></tr><?php endif; ?>
<?php foreach($lpQueue as $lp): $lpId=(string)$lp[$lpConfig['id']]; ?>
<tr><td><input type="checkbox" form="lp-save-form" name="lp_verified[]" value="<?php echo htmlspecialchars($lpId,ENT_QUOTES,'UTF-8'); ?>"></td>
<td><?php echo htmlspecialchars($lpId,ENT_QUOTES,'UTF-8'); ?></td>
<?php foreach(array('entry_date','awb_no','challan_no','company_name','branch_code','model_no','qty','movement_status') as $field): ?>
<td><?php echo htmlspecialchars((string)(isset($lp[$field])?$lp[$field]:''),ENT_QUOTES,'UTF-8'); ?></td>
<?php endforeach; ?>
<td><form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8'); ?>"><button class="btn btn-sm btn-outline-danger" name="lp_remove" value="<?php echo htmlspecialchars($lpId,ENT_QUOTES,'UTF-8'); ?>">Remove</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<form id="lp-save-form" method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8'); ?>"><button type="submit" name="lp_save" value="1" class="btn btn-success" <?php echo !$lpQueue?'disabled':''; ?> onclick="return confirm('Mark selected, physically verified LP movements Ready for Inscan?');">Save Verified LP Movements</button></form>
<?php endif; ?>
</div></div></div></div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div></body></html>

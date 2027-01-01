<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Kolkata');

$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? trim((string)$_SESSION['employee_id']) : '';
$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : '';

if ($itype == '3' || $itype == '5') {
    header('Location: index.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pageheading=' Pickup Request Data';
$errors=array();
function prl_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function prl_url($id,$page=1){return 'operation_pickup_request_list.php?view_id='.(int)$id.'&page='.(int)$page;}

function prl_post($k,$d=''){return isset($_POST[$k])?trim((string)$_POST[$k]):$d;}
function prl_bind($s,$t,&$v){$p=array($t);foreach($v as &$x)$p[]=&$x;return call_user_func_array(array($s,'bind_param'),$p);}
function prl_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q); if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;prl_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);return $a;
}
function prl_one($c,$q,$t='',$p=array()){$a=prl_all($c,$q,$t,$p);return $a?$a[0]:null;}
function prl_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;prl_bind($s,$t,$v);}
    mysqli_stmt_execute($s);mysqli_stmt_close($s);
}
function prl_columns($c,$table){
    $out=array();
    foreach(prl_all($c,"SHOW COLUMNS FROM `".$table."`") as $row) $out[strtolower($row['Field'])]=$row['Field'];
    return $out;
}
function prl_col($cols,$choices){
    foreach($choices as $choice) if(isset($cols[strtolower($choice)])) return $cols[strtolower($choice)];
    return null;
}
function prl_ident($column){return '`'.str_replace('`','``',$column).'`';}
function prl_has_col($c,$table,$column){
    $cols=prl_columns($c,$table);
    return isset($cols[strtolower($column)]);
}
function prl_manual($item){return in_array(strtoupper(trim((string)$item['source_type'])),array('OPEN','MANUAL'),true);}
/* Find candidate AWBs by the SAME customer, pickup branch and asset.
   Resolve column names against the actual installed database schema. */
function prl_candidates($c,$req,$item,$excludeItem=0){
    $mc=prl_columns($c,'tbl_movement_details');
    $bc=prl_columns($c,'branch_master');
    $ac=prl_columns($c,'asset_type_master');
    $pk=prl_col($mc,array('id','movement_id'));
    $awb=prl_col($mc,array('awb_no','awb_number'));
    $customer=prl_col($mc,array('customer_id'));
    $branch=prl_col($mc,array('from_branch_code','branch_code','pickup_branch_code','from_branch'));
    $assetName=prl_col($mc,array('asset_name','asset_type','asset_category','asset_type_name'));
    $assetId=prl_col($mc,array('asset_type_id','asset_id'));
    if(!$pk || !$awb || !$customer) throw new Exception('Movement table is missing its ID, AWB or customer column.');
    if(!$branch){
        $branchId=prl_col($mc,array('from_branch_id','branch_id','pickup_branch_id'));
        $bpk=prl_col($bc,array('id','branch_id'));
        $bcode=prl_col($bc,array('branch_code'));
        if(!$branchId || !$bpk || !$bcode) throw new Exception('Unable to identify the pickup branch mapping in tbl_movement_details.');
        $join=' JOIN branch_master b ON b.'.prl_ident($bpk).'=m.'.prl_ident($branchId);
        $branchExpr='b.'.prl_ident($bcode);
    }else{$join='';$branchExpr='m.'.prl_ident($branch);}
    $assetExpr=null;
    if($assetId){
        $apk=prl_col($ac,array('id','asset_type_id'));
        $aname=prl_col($ac,array('asset_name','asset_type','asset_type_name','main_bill_category'));
        if($apk && $aname){
            $join.=' LEFT JOIN asset_type_master a ON a.'.prl_ident($apk).'=m.'.prl_ident($assetId);
            $assetExpr='a.'.prl_ident($aname);
        }
    }
    if(!$assetExpr && $assetName) $assetExpr='m.'.prl_ident($assetName);
    if(!$assetExpr) throw new Exception('Unable to identify asset type mapping in tbl_movement_details.');
    $q='SELECT DISTINCT m.'.prl_ident($pk).' AS movement_id,m.'.prl_ident($awb).' AS awb_no FROM tbl_movement_details m'.$join.
       ' WHERE m.'.prl_ident($customer).'=? AND TRIM('.$branchExpr.')=? AND LOWER(TRIM('.$assetExpr.'))=LOWER(?)'.
       ' AND m.'.prl_ident($awb).' IS NOT NULL AND TRIM(m.'.prl_ident($awb).")<>''".
       ' AND NOT EXISTS (SELECT 1 FROM operation_pickup_request_items x WHERE x.movement_id=m.'.prl_ident($pk).' AND x.id<>?)'.
       ' ORDER BY awb_no LIMIT 500';
    return prl_all($c,$q,'issi',array((int)$req['customer_id'],trim((string)$req['branch_code']),trim((string)$item['asset_name']),(int)$excludeItem));
}
function prl_csrf(){
    $x=prl_post('csrf_token');
    if(!$x || !hash_equals($_SESSION['csrf_token'],$x)) throw new Exception('Invalid or expired form request. Please refresh the page.');
}

$whereAccess='1=1';
if($user_clients!==''){
    $ids=array_values(array_filter(array_map('intval',explode(',',$user_clients)),function($n){return $n>0;}));
    $whereAccess=$ids?'customer_id IN('.implode(',',$ids).')':'0=1';
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        prl_csrf();
        $rid=(int)prl_post('pickup_request_id','0');
        $req=prl_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? AND {$whereAccess} LIMIT 1",'i',array($rid));
        if(!$req) throw new Exception('Pickup Request not found.');

        if(isset($_POST['match_awb'])){
            if(in_array($req['request_status'],array('Cancelled','Picked Up'),true)) throw new Exception('Matching is not permitted for this request status.');
            $itemId=(int)prl_post('item_id','0');
            $awb=prl_post('awb_no');
            if($itemId<1 || $awb==='') throw new Exception('Select an AWB from the matching list.');
            mysqli_begin_transaction($conn);
            try{
                $item=prl_one($conn,"SELECT * FROM operation_pickup_request_items WHERE id=? AND pickup_request_id=? FOR UPDATE",'ii',array($itemId,$rid));
                if(!$item || !prl_manual($item) || !empty($item['movement_id'])) throw new Exception('This item is not an unmatched manual entry.');
                $candidates=prl_candidates($conn,$req,$item,$itemId);
                $movementId=0;
                foreach($candidates as $candidate){
                    if((string)$candidate['awb_no']===$awb){$movementId=(int)$candidate['movement_id'];break;}
                }
                if(!$movementId) throw new Exception('The selected AWB is no longer eligible for this customer, branch and asset. Refresh and select another AWB.');
                prl_exec($conn,"UPDATE operation_pickup_request_items SET movement_id=? WHERE id=? AND pickup_request_id=? AND movement_id IS NULL",'iii',array($movementId,$itemId,$rid));
                mysqli_commit($conn);
                $_SESSION['msg']='AWB matched successfully. Manual entry is now linked to movement #'.(int)$movement['id'].'.';
            }catch(Throwable $e){mysqli_rollback($conn);throw $e;}
        }
        elseif(isset($_POST['assign_pickup'])){
            if(in_array($req['request_status'],array('Cancelled','Picked Up'),true))
                throw new Exception('This request cannot be assigned in its current status.');

            $pickupBy=prl_post('pickup_by');
            if(!in_array($pickupBy,array('Eagle World','Vendor'),true))
                throw new Exception('Please select Pickup By.');

            $requestCols=prl_columns($conn,'operation_pickup_request');
            $set=array(); $types=''; $params=array();
            if(isset($requestCols['pickup_by'])){$set[]='pickup_by=?';$types.='s';$params[]=$pickupBy;}

            if($pickupBy==='Eagle World'){
                $faid=(int)prl_post('field_assistant_id','0');
                if($faid<1) throw new Exception('Please select Field Assistant.');
                $fa=prl_one($conn,"SELECT id,assistant_name,mobile_no FROM operation_field_assistant_master WHERE id=? AND is_active=1 LIMIT 1",'i',array($faid));
                if(!$fa) throw new Exception('Selected Field Assistant is invalid or inactive.');

                $set[]='field_assistant_id=?';$types.='i';$params[]=$faid;
                $set[]='field_assistant_name=?';$types.='s';$params[]=$fa['assistant_name'];
                $set[]='field_assistant_mobile=?';$types.='s';$params[]=$fa['mobile_no'];
                if(isset($requestCols['vendor_id'])){$set[]='vendor_id=NULL';}
                if(isset($requestCols['vendor_name'])){$set[]='vendor_name=NULL';}
                if(isset($requestCols['vendor_mobile'])){$set[]='vendor_mobile=NULL';}
            }else{
                $vendorId=(int)prl_post('vendor_id','0');
                if($vendorId<1) throw new Exception('Please select Vendor.');
                $vc=prl_columns($conn,'vendor_master');
                $vpk=prl_col($vc,array('id','vendor_id'));
                $vname=prl_col($vc,array('vendor_name','name','company_name'));
                $vmobile=prl_col($vc,array('mobile_no','mobile','contact_no','contact_number','phone'));
                $vstatus=prl_col($vc,array('is_active','status'));
                if(!$vpk || !$vname) throw new Exception('vendor_master must contain vendor ID and vendor name columns.');
                $vq='SELECT '.prl_ident($vpk).' AS id,'.prl_ident($vname).' AS vendor_name'.($vmobile?','.prl_ident($vmobile).' AS mobile_no':",'' AS mobile_no").' FROM vendor_master WHERE '.prl_ident($vpk).'=?';
                if($vstatus){
                    // Support common active values without forcing a specific vendor schema.
                    $vq.=' LIMIT 1';
                }else{$vq.=' LIMIT 1';}
                $vendor=prl_one($conn,$vq,'i',array($vendorId));
                if(!$vendor) throw new Exception('Selected Vendor is invalid.');

                if(isset($requestCols['vendor_id'])){$set[]='vendor_id=?';$types.='i';$params[]=$vendorId;}
                if(isset($requestCols['vendor_name'])){$set[]='vendor_name=?';$types.='s';$params[]=$vendor['vendor_name'];}
                if(isset($requestCols['vendor_mobile'])){$set[]='vendor_mobile=?';$types.='s';$params[]=$vendor['mobile_no'];}
                // Keep existing field-assistant columns meaningful for old reports/screens even when vendor columns do not exist.
                $set[]='field_assistant_id=?';$types.='i';$params[]=0;
                $set[]='field_assistant_name=?';$types.='s';$params[]=$vendor['vendor_name'];
                $set[]='field_assistant_mobile=?';$types.='s';$params[]=$vendor['mobile_no'];
            }

            $set[]="request_status='Assigned'";
            $set[]='assigned_by=?';$types.='s';$params[]=$employee_id;
            $now=date('Y-m-d H:i:s');
            $set[]='assigned_at=?';$types.='s';$params[]=$now;
            $params[]=$rid;$types.='i';
            if($employee_id==='') throw new Exception('Employee session missing. Please log in again.');
            mysqli_begin_transaction($conn);
            try {
                $locked=prl_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? AND {$whereAccess} FOR UPDATE",'i',array($rid));
                if(!$locked || in_array($locked['request_status'],array('Cancelled','Picked Up'),true)) throw new Exception('This request cannot be assigned in its current status.');
                $items=prl_all($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? ORDER BY movement_id,id FOR UPDATE",'i',array($rid));
                if(!$items) throw new Exception('No pickup request items found.');
                prl_exec($conn,'UPDATE operation_pickup_request SET '.implode(',',$set).' WHERE id=?',$types,$params);
                $seen=array();
                foreach($items as $item){
                    $mid=(int)($item['movement_id']??0);
                    $awb=trim((string)($item['awb_no']??''));
                    $source=null;$old=null;$oldDate=null;
                    if($mid>0){
                        if(isset($seen[$mid])) continue;
                        $seen[$mid]=true;
                        $m=prl_one($conn,"SELECT awb_no,operation_status,ops_status_datetime FROM tbl_movement_details WHERE id=? AND customer_id=? FOR UPDATE",'ii',array($mid,(int)$locked['customer_id']));
                        if(!$m) throw new Exception('Linked movement not found: '.$mid);
                        $awb=trim((string)$m['awb_no']);$source='tbl_movement_details';
                        $old=$m['operation_status'];$oldDate=$m['ops_status_datetime'];
                        if(!$oldDate || substr($oldDate,0,10)==='0000-00-00') $oldDate=null;
                        if(!in_array(strtolower(trim((string)$old)),array('','movement received','aligned vendor for pickup','pickup request created','pickup assign','pickup assigned'),true)) throw new Exception('AWB '.$awb.' cannot be assigned from status '.$old);
                        prl_exec($conn,"UPDATE tbl_movement_details SET operation_status='Pickup Assign',ops_status_by=?,ops_status_datetime=? WHERE id=?",'ssi',array($employee_id,$now,$mid));
                    }
                    $remark='Pickup request '.$locked['request_id'].' assigned to '.$pickupBy.': '.($pickupBy==='Vendor'?$vendor['vendor_name']:$fa['assistant_name']);
                    prl_exec($conn,"INSERT INTO operation_status_trails (movement_id,awb_no,movement_source,operation_stage,action_type,old_status,new_status,old_status_date,new_status_date,reference_table,reference_id,vendor_id,remark,added_by,added_date,ip_address) VALUES (?,?,?,'Pickup Assignment','ASSIGN',?,'Pickup Assign',?,?,'operation_pickup_request_items',?,?,?,?,?,?)",'isssssiissss',array($mid>0?$mid:null,$awb,$source,$old,$oldDate,$now,(int)$item['id'],$pickupBy==='Vendor'?$vendorId:null,$remark,$employee_id,$now,$_SERVER['REMOTE_ADDR']??null));
                }
                mysqli_commit($conn);
            } catch(Throwable $e){mysqli_rollback($conn);throw $e;}
            $_SESSION['msg']='Pickup Request assigned successfully to '.($pickupBy==='Vendor'?'Vendor':'Eagle World').'.';
        }
        elseif(isset($_POST['hold_request'])){
            if($req['request_status']==='Cancelled') throw new Exception('Cancelled request cannot be put on hold.');
            $reason=prl_post('status_reason');
            if($reason==='') throw new Exception('Reason is required to hold the request.');
            prl_exec($conn,"UPDATE operation_pickup_request SET request_status='Hold',status_reason=?,status_changed_by=?,status_changed_at=NOW() WHERE id=?",
                'ssi',array($reason,$employee_id,$rid));
            $_SESSION['msg']='Pickup Request put on hold successfully.';
        }
        elseif(isset($_POST['cancel_request'])){
            if($req['request_status']==='Picked Up') throw new Exception('Picked Up request cannot be cancelled.');
            $reason=prl_post('status_reason');
            if($reason==='') throw new Exception('Reason is required to cancel the request.');
            prl_exec($conn,"UPDATE operation_pickup_request SET request_status='Cancelled',status_reason=?,status_changed_by=?,status_changed_at=NOW() WHERE id=?",
                'ssi',array($reason,$employee_id,$rid));
            $_SESSION['msg']='Pickup Request cancelled successfully.';
        }

        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        header('Location: operation_pickup_request_list.php?view_id='.$rid.'&page='.max(1,(int)prl_post('page','1')).'&updated=1');
        exit;
    }catch(Throwable $e){$errors[]=$e->getMessage();}
}

$where="1=1";
if($user_clients!==''){
    $ids=array_filter(array_map('intval',explode(',',$user_clients)));
    if($ids)$where.=" AND r.customer_id IN(".implode(',',$ids).")";
}

/* Default list: only Open requests. User can search Picked Up requests from the dropdown. */
$statusFilter=isset($_GET['status'])?trim((string)$_GET['status']):'Open';
$allowedStatusFilters=array('Open','Picked Up');
if(!in_array($statusFilter,$allowedStatusFilters,true)) $statusFilter='Open';
$statusSafe=mysqli_real_escape_string($conn,$statusFilter);
$where.=" AND r.request_status='{$statusSafe}'";
$perPage=20;
$page=max(1,(int)(isset($_GET['page'])?$_GET['page']:1));
$countRow=prl_one($conn,"SELECT COUNT(*) AS total FROM operation_pickup_request r WHERE {$where}");
$total=(int)$countRow['total'];
$totalPages=max(1,(int)ceil($total/$perPage));
$page=min($page,$totalPages);
$offset=($page-1)*$perPage;
$requests=prl_all($conn,"SELECT r.*,
 (SELECT COUNT(*) FROM operation_pickup_request_items i WHERE i.pickup_request_id=r.id) asset_rows,
 (SELECT COALESCE(SUM(i.asset_qty),0) FROM operation_pickup_request_items i WHERE i.pickup_request_id=r.id) total_qty
 FROM operation_pickup_request r WHERE {$where} ORDER BY r.id DESC LIMIT ? OFFSET ?",'ii',array($perPage,$offset));

$assistants=prl_all($conn,"SELECT id,assistant_name,mobile_no FROM operation_field_assistant_master WHERE is_active=1 ORDER BY assistant_name");
$vendors=array();
try{
    $vc=prl_columns($conn,'vendor_master');
    $vpk=prl_col($vc,array('id','vendor_id'));
    $vname=prl_col($vc,array('vendor_name','name','company_name'));
    $vmobile=prl_col($vc,array('mobile_no','mobile','contact_no','contact_number','phone'));
    if($vpk && $vname){
        $vendors=prl_all($conn,'SELECT '.prl_ident($vpk).' AS id,'.prl_ident($vname).' AS vendor_name'.($vmobile?','.prl_ident($vmobile).' AS mobile_no':",'' AS mobile_no").' FROM vendor_master ORDER BY '.prl_ident($vname));
    }
}catch(Throwable $e){$errors[]='Unable to load Vendor list: '.$e->getMessage();}
$view_id=isset($_GET['view_id'])?(int)$_GET['view_id']:0;
$viewRequest=$view_id?prl_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? AND {$whereAccess} LIMIT 1",'i',array($view_id)):null;
$viewItems=$viewRequest?prl_all($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? ORDER BY id",'i',array($view_id)):array();
/* Resolve AWB numbers from linked movement records. */
$movementAwbs=array();
if($viewItems){
    $ids=array_values(array_unique(array_filter(array_map(function($i){return (int)($i['movement_id']??0);},$viewItems))));
    if($ids){
        $mc=prl_columns($conn,'tbl_movement_details');
        $pk=prl_col($mc,array('id','movement_id'));
        $awbCol=prl_col($mc,array('awb_no','awb_number'));
        if($pk && $awbCol){
            $q='SELECT '.prl_ident($pk).' AS movement_id,'.prl_ident($awbCol).' AS awb_no FROM tbl_movement_details WHERE '.prl_ident($pk).' IN ('.implode(',',$ids).')';
            foreach(prl_all($conn,$q) as $m) $movementAwbs[(int)$m['movement_id']]=(string)$m['awb_no'];
        }
    }
}
$awbOptions=array();
if($viewRequest && !in_array($viewRequest['request_status'],array('Cancelled','Picked Up'),true)){
    foreach($viewItems as $item){
        if(prl_manual($item) && empty($item['movement_id'])){
            try{$awbOptions[(int)$item['id']]=prl_candidates($conn,$viewRequest,$item,(int)$item['id']);}
            catch(Throwable $e){$errors[]='AWB lookup for '.(string)$item['asset_name'].': '.$e->getMessage();$awbOptions[(int)$item['id']]=array();}
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Pickup Request Data</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}
</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="Pickup Request Data";include "operation_breadcrumb.php";?>
<div class="card mb-3">
<div class="card-header"><div class="row">
<div class="col-md-6"><i class="fa fa-table"></i><?php echo $pageheading;?></div>
<div class="col-md-6" style="text-align:right"><i class="fa fa-plus"></i> <a href="operation_pickup_request.php">Create Pickup Request</a></div>
</div></div>
<div class="card-body">

<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['msg'],ENT_QUOTES,'UTF-8');unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8');?></li><?php endforeach;?></ul></div><?php endif;?>

<?php if(!$view_id):?>
<div class="row mb-3">
<div class="col-md-4">
<form method="get" class="form-inline">
<label for="status" class="mr-2"><strong>Search Request:</strong></label>
<select name="status" id="status" class="form-control" onchange="this.form.submit()">
<option value="Open" <?php echo $statusFilter==='Open'?'selected':'';?>>Open Requests</option>
<option value="Picked Up" <?php echo $statusFilter==='Picked Up'?'selected':'';?>>Picked Up Requests</option>
</select>
</form>
</div>
</div>
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>Request ID</th><th>Date</th><th>Customer Name</th><th>Branch Code</th><th>Asset Types</th><th>Total Qty</th><th>Field Assistant</th><th>Status</th></tr></thead>
<tbody>
<?php if(!$requests):?><tr><td colspan="8" class="text-center">No Pickup Requests found.</td></tr><?php endif;?>
<?php foreach($requests as $r):?>
<tr>
<td><a href="<?php echo prl_h(prl_url($r['id'],$page));?>" target="_blank" rel="noopener"><strong><?php echo htmlspecialchars($r['request_id'],ENT_QUOTES,'UTF-8');?></strong></a></td>
<td><?php echo htmlspecialchars($r['created_at'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo htmlspecialchars($r['branch_code'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$r['asset_rows'];?></td><td><?php echo (int)$r['total_qty'];?></td>
<td><?php echo htmlspecialchars($r['field_assistant_name'],ENT_QUOTES,'UTF-8');?></td>
<td><strong><?php echo htmlspecialchars($r['request_status'],ENT_QUOTES,'UTF-8');?></strong></td>
</tr>
<?php endforeach;?>
</tbody></table></div>
<?php endif;?>

<?php if(!$view_id): ?>
<div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
 <span>Showing <?php echo $total?($offset+1):0;?>–<?php echo min($offset+$perPage,$total);?> of <?php echo $total;?> requests</span>
 <nav aria-label="Pickup request pages"><ul class="pagination mb-0">
 <?php for($p=max(1,$page-3);$p<=min($totalPages,$page+3);$p++): ?>
 <li class="page-item <?php echo $p===$page?'active':'';?>"><a class="page-link" href="?status=<?php echo urlencode($statusFilter);?>&page=<?php echo $p;?>"><?php echo $p;?></a></li>
 <?php endfor; ?>
 <li class="page-item <?php echo $page<=1?'disabled':'';?>"><a class="page-link" href="?status=<?php echo urlencode($statusFilter);?>&page=<?php echo max(1,$page-1);?>">Previous</a></li>
 <li class="page-item <?php echo $page>=$totalPages?'disabled':'';?>"><a class="page-link" href="?status=<?php echo urlencode($statusFilter);?>&page=<?php echo min($totalPages,$page+1);?>">Next</a></li>
 </ul></nav></div>
<?php endif;?>
<?php if($viewRequest):?>
<div class="section-heading"><i class="fa fa-file-text-o"></i> Pickup Request Details</div>
<table class="table table-bordered">
<tr><td width="18%"><strong>Request ID</strong></td><td><?php echo htmlspecialchars($viewRequest['request_id'],ENT_QUOTES,'UTF-8');?></td><td width="18%"><strong>Status</strong></td><td><?php echo htmlspecialchars($viewRequest['request_status'],ENT_QUOTES,'UTF-8');?></td></tr>
<tr><td><strong>Customer Name</strong></td><td><?php echo htmlspecialchars($viewRequest['customer_name'],ENT_QUOTES,'UTF-8');?></td><td><strong>Branch Code</strong></td><td><?php echo htmlspecialchars($viewRequest['branch_code'],ENT_QUOTES,'UTF-8');?></td></tr>
<tr><td><strong>Branch Name</strong></td><td><?php echo htmlspecialchars($viewRequest['branch_name'],ENT_QUOTES,'UTF-8');?></td><td><strong>Created Date</strong></td><td><?php echo htmlspecialchars($viewRequest['created_at'],ENT_QUOTES,'UTF-8');?></td></tr>
<tr><td><strong>Branch Address</strong></td><td colspan="3"><?php echo htmlspecialchars($viewRequest['branch_address'],ENT_QUOTES,'UTF-8');?></td></tr>
<?php if(!empty($viewRequest['status_reason'])):?><tr><td><strong>Status Reason</strong></td><td colspan="3"><?php echo htmlspecialchars($viewRequest['status_reason'],ENT_QUOTES,'UTF-8');?></td></tr><?php endif;?>
</table>

<?php
/* Group display rows by Asset Type. Keep $viewItems unchanged so AWB matching logic above continues to work per original item. */
$groupedAssets=array();
foreach($viewItems as $i){
    $assetName=trim((string)$i['asset_name']);
    $groupKey=strtolower($assetName);
    if(!isset($groupedAssets[$groupKey])){
        $groupedAssets[$groupKey]=array(
            'asset_name'=>$assetName,
            'asset_qty'=>0,
            'serials'=>array(),
            'sources'=>array(),
            'awbs'=>array()
        );
    }
    $groupedAssets[$groupKey]['asset_qty']+=(int)$i['asset_qty'];
    $serial=trim((string)$i['asset_serial_no']);
    if($serial!==''){
        foreach(preg_split('/\s*,\s*/',$serial,-1,PREG_SPLIT_NO_EMPTY) as $sn){
            if(!in_array($sn,$groupedAssets[$groupKey]['serials'],true)) $groupedAssets[$groupKey]['serials'][]=$sn;
        }
    }
    $awbNo=trim((string)($i['awb_no']??''));
    if($awbNo==='') $awbNo=trim((string)($movementAwbs[(int)($i['movement_id']??0)]??''));
    if($awbNo!=='' && !in_array($awbNo,$groupedAssets[$groupKey]['awbs'],true)) $groupedAssets[$groupKey]['awbs'][]=$awbNo;
    $source=trim((string)$i['source_type']);
    if($source!=='' && !in_array($source,$groupedAssets[$groupKey]['sources'],true)) $groupedAssets[$groupKey]['sources'][]=$source;
}
?>
<div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Source</th><th>AWB No.</th><th>Asset Type</th><th>Quantity</th><th>Asset Serial No</th></tr></thead>
<tbody>
<?php if(!$groupedAssets):?><tr><td colspan="5" class="text-center">No assets found.</td></tr><?php endif;?>
<?php foreach($groupedAssets as $g):?><tr>
<td><?php echo htmlspecialchars(implode(', ',$g['sources']),ENT_QUOTES,'UTF-8');?></td>
<td><?php echo prl_h(implode(', ',$g['awbs']));?></td>
<td><?php echo htmlspecialchars($g['asset_name'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$g['asset_qty'];?></td>
<td><?php echo htmlspecialchars(implode(', ',$g['serials']),ENT_QUOTES,'UTF-8');?></td>
</tr><?php endforeach;?>
</tbody></table></div>

<?php
/* Unmatched manual entries still need their individual AWB-link controls. */
$manualUnmatched=array();
if(!in_array($viewRequest['request_status'],array('Cancelled','Picked Up'),true)){
    foreach($viewItems as $i){
        if(prl_manual($i) && empty($i['movement_id'])) $manualUnmatched[]=$i;
    }
}
?>
<?php if($manualUnmatched):?>
<div class="section-heading"><i class="fa fa-link"></i> Match Pending Manual Assets with AWB</div>
<div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Asset Type</th><th>Quantity</th><th>Asset Serial No</th><th>Matching AWB</th></tr></thead><tbody>
<?php foreach($manualUnmatched as $i):?><tr>
<td><?php echo htmlspecialchars($i['asset_name'],ENT_QUOTES,'UTF-8');?></td>
<td><?php echo (int)$i['asset_qty'];?></td>
<td><?php echo htmlspecialchars($i['asset_serial_no'],ENT_QUOTES,'UTF-8');?></td>
<td>
<form method="post" class="mb-0">
<input type="hidden" name="csrf_token" value="<?php echo prl_h($_SESSION['csrf_token']);?>">
<input type="hidden" name="pickup_request_id" value="<?php echo (int)$viewRequest['id'];?>">
<input type="hidden" name="item_id" value="<?php echo (int)$i['id'];?>">
<input type="hidden" name="page" value="<?php echo $page;?>">
<?php $choices=isset($awbOptions[(int)$i['id']])?$awbOptions[(int)$i['id']]:array(); ?>
<?php if($choices): ?>
<div class="input-group input-group-sm">
<select class="form-control" name="awb_no" required aria-label="Matching AWB for this asset and branch">
<option value="">Select matching AWB (<?php echo count($choices);?>)</option>
<?php foreach($choices as $choice): ?>
<option value="<?php echo prl_h($choice['awb_no']);?>"><?php echo prl_h($choice['awb_no']);?></option>
<?php endforeach; ?>
</select>
<div class="input-group-append"><button type="submit" name="match_awb" class="btn btn-primary">Link AWB</button></div></div>
<?php else: ?><small class="text-muted">No unlinked AWB found for this customer, branch and asset.</small><?php endif; ?>
</form>
</td>
</tr><?php endforeach;?>
</tbody></table></div>
<?php endif;?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8');?>">
<input type="hidden" name="pickup_request_id" value="<?php echo (int)$viewRequest['id'];?>">
<table class="table">
<?php if($viewRequest['request_status']!=='Cancelled' && $viewRequest['request_status']!=='Picked Up'):?>
<tr><td width="18%"><strong>Pickup By</strong></td><td>
<select name="pickup_by" id="pickup_by" class="form-control" required>
<option value="">Select Pickup By</option>
<option value="Eagle World">Eagle World</option>
<option value="Vendor">Vendor</option>
</select></td>
<td>&nbsp;</td>
</tr>
<tr id="fieldAssistantRow" style="display:none"><td><strong>Field Assistant</strong></td><td>
<select name="field_assistant_id" id="field_assistant_id" class="form-control">
<option value="">Select Field Assistant</option>
<?php foreach($assistants as $fa):?><option value="<?php echo (int)$fa['id'];?>"><?php echo htmlspecialchars($fa['assistant_name'].($fa['mobile_no']?' - '.$fa['mobile_no']:''),ENT_QUOTES,'UTF-8');?></option><?php endforeach;?>
</select></td><td><button name="assign_pickup" class="btn btn-success"><i class="fa fa-user-plus"></i> Assign Pickup</button></td></tr>
<tr id="vendorRow" style="display:none"><td><strong>Vendor</strong></td><td>
<select name="vendor_id" id="vendor_id" class="form-control">
<option value="">Select Vendor</option>
<?php foreach($vendors as $v):?><option value="<?php echo (int)$v['id'];?>"><?php echo htmlspecialchars($v['vendor_name'].($v['mobile_no']?' - '.$v['mobile_no']:''),ENT_QUOTES,'UTF-8');?></option><?php endforeach;?>
</select></td><td><button name="assign_pickup" class="btn btn-success"><i class="fa fa-truck"></i> Assign Pickup</button></td></tr>
<?php endif;?>
<tr><td><strong>Hold / Cancellation Reason</strong></td><td colspan="2"><textarea name="status_reason" class="form-control" rows="2" placeholder="Reason is mandatory for Hold or Cancel"></textarea></td></tr>
<tr><td></td><td colspan="2">
<?php if($viewRequest['request_status']!=='Cancelled' && $viewRequest['request_status']!=='Picked Up'):?>
<button name="hold_request" class="btn btn-warning" onclick="return confirm('Put this Pickup Request on Hold?');"><i class="fa fa-pause"></i> Hold Request</button>
<button name="cancel_request" class="btn btn-danger" onclick="return confirm('Cancel this Pickup Request?');"><i class="fa fa-times"></i> Cancel Request</button>
<?php endif;?>
<a target="_blank" href="operation_pickup_request_print.php?request_id=<?php echo (int)$viewRequest['id'];?>" class="btn btn-secondary"><i class="fa fa-print"></i> Print Request</a>
</td></tr>
</table>
</form>
<?php endif;?>
</div></div></div></div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
<script>
(function(){
 var pickupBy=document.getElementById('pickup_by');
 var faRow=document.getElementById('fieldAssistantRow'), vendorRow=document.getElementById('vendorRow');
 var fa=document.getElementById('field_assistant_id'), vendor=document.getElementById('vendor_id');
 function togglePickupBy(){
   if(!pickupBy)return;
   var v=pickupBy.value;
   if(faRow)faRow.style.display=v==='Eagle World'?'table-row':'none';
   if(vendorRow)vendorRow.style.display=v==='Vendor'?'table-row':'none';
   if(fa)fa.required=(v==='Eagle World');
   if(vendor)vendor.required=(v==='Vendor');
   if(v!=='Eagle World' && fa)fa.value='';
   if(v!=='Vendor' && vendor)vendor.value='';
 }
 if(pickupBy){pickupBy.addEventListener('change',togglePickupBy);togglePickupBy();}
})();
</script>
</div>
</body></html>

<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* All application timestamps are saved/displayed in Indian Standard Time. */
date_default_timezone_set('Asia/Kolkata');

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
$inscan_by=$employee_id;
$ist_now=date('Y-m-d H:i:s');
$user_clients=isset($_SESSION['user_clients'])?trim((string)$_SESSION['user_clients']):'';

if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));

$pageheading=' In-Scan';
$errors=array();

function ins_post($k,$d=''){return isset($_POST[$k])?trim((string)$_POST[$k]):$d;}
function ins_bind($s,$t,&$v){$p=array($t);foreach($v as &$x)$p[]=&$x;return call_user_func_array(array($s,'bind_param'),$p);}
function ins_all($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;ins_bind($s,$t,$v);}
    mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();
    if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;
    mysqli_stmt_close($s);return $a;
}
function ins_one($c,$q,$t='',$p=array()){$a=ins_all($c,$q,$t,$p);return $a?$a[0]:null;}
function ins_exec($c,$q,$t='',$p=array()){
    $s=mysqli_prepare($c,$q);if(!$s)throw new Exception(mysqli_error($c));
    if($t!==''){$v=$p;ins_bind($s,$t,$v);}
    mysqli_stmt_execute($s);mysqli_stmt_close($s);
}
function ins_csrf(){
    $x=ins_post('csrf_token');
    if(!$x||!hash_equals($_SESSION['csrf_token'],$x))throw new Exception('Invalid or expired form request. Please refresh the page.');
}
function ins_table($c,$t){
    $r=ins_one($c,"SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",'s',array($t));
    return $r&&(int)$r['c']>0;
}
function ins_num($v,$name){
    if($v===''||!is_numeric($v)||(float)$v<=0)throw new Exception($name.' must be greater than 0.');
    return (float)$v;
}
function ins_next_no($c){
    $prefix='EWE/INS/'.date('Ym').'/';
    $r=ins_one($c,"SELECT inscan_no FROM operation_inscan WHERE inscan_no LIKE ? ORDER BY id DESC LIMIT 1",'s',array($prefix.'%'));
    $n=1;
    if($r){$p=explode('/',$r['inscan_no']);$x=end($p);if(ctype_digit((string)$x))$n=(int)$x+1;}
    return $prefix.str_pad((string)$n,5,'0',STR_PAD_LEFT);
}


/*
|--------------------------------------------------------------------------
| AWB SOURCE HELPERS
|--------------------------------------------------------------------------
| t<ID> = tbl_movement_details
| l<ID> = lp_cartridge_movements
*/
function ins_record_key($source,$id){
    return ($source==='lp'?'l':'t').(int)$id;
}

function ins_parse_record_key($key){
    $key=trim((string)$key);
    if(!preg_match('/^([tl])(\d+)$/',$key,$m)) return null;
    return array(
        'source'=>$m[1]==='l'?'lp':'movement',
        'id'=>(int)$m[2]
    );
}

/* LP dimensions are keyed by model AND quantity: one model can have multiple packs. */
function ins_lp_dimensions($c,$model,$qty){
    $row=ins_one($c,
        "SELECT weight_kg,length_cm,width_cm,height_cm FROM operation_dimension_master WHERE source_type='LP' AND TRIM(model_no)=TRIM(?) AND qty=? AND is_active=1 ORDER BY id DESC LIMIT 1",
        'si',array((string)$model,(int)$qty));
    return $row?:array('weight_kg'=>null,'length_cm'=>null,'width_cm'=>null,'height_cm'=>null);
}

function ins_get_record($c,$source,$id){
    $id=(int)$id;

    if($source==='lp'){
        $m=ins_one($c,
            "SELECT
                l.id,
                l.awb_no,
                0 AS customer_id,
                'LP Cartridge Pvt. Ltd.' AS customer_name,
                l.company_name AS consignee_name,
                l.city,
                l.state,
                l.pin_code,
                0 AS assets_type,
                l.qty AS asset_qty,
                '' AS asset_sr_no,
                l.model_no AS asset_name,
                NULL AS weight_kg,
                NULL AS length_cm,
                NULL AS width_cm,
                NULL AS height_cm
             FROM lp_cartridge_movements l
             WHERE l.id=?
             LIMIT 1",
            'i',array($id));

        if(!$m) return null;

        $already=ins_one($c,
            "SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",
            'is',array((int)$m['id'],(string)$m['awb_no']));
        if($already) return null;

        $m=array_merge($m,ins_lp_dimensions($c,$m['asset_name'],$m['asset_qty']));
        $m['source_table']='lp_cartridge_movements';
        $m['record_key']=ins_record_key('lp',$m['id']);
        return $m;
    }

    $m=ins_one($c,
        "SELECT
            m.id,m.awb_no,m.customer_id,m.customer_name,
            m.customer_name AS consignee_name,
            COALESCE(cm.cityname, m.to_branch_city, '') AS city,
            COALESCE(sm.statename, m.to_branch_state, '') AS state,
            COALESCE(m.to_branch_pincode, '') AS pin_code,
            m.assets_type,m.asset_qty,m.asset_sr_no,atm.asset_name,
            dm.weight_kg,dm.length_cm,dm.width_cm,dm.height_cm
         FROM tbl_movement_details m
         LEFT JOIN asset_type_master atm ON atm.id=m.assets_type
         LEFT JOIN operation_asset_dimension_master dm
                ON dm.asset_type_id=m.assets_type AND dm.is_active=1
         LEFT JOIN city_master cm
                ON CAST(cm.id AS CHAR)=CAST(m.to_branch_city AS CHAR)
         LEFT JOIN state_master sm
                ON CAST(sm.id AS CHAR)=CAST(m.to_branch_state AS CHAR)
         WHERE m.id=? AND m.operation_status IN ('Ready for Inscan','Ready for In-scan')
         LIMIT 1",
        'i',array($id));

    if(!$m) return null;

    /* Never allow an exact movement record already saved in In-Scan to be reused,
       even if its source status was manually/reset incorrectly. */
    $already=ins_one($c,
        "SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",
        'is',array((int)$m['id'],(string)$m['awb_no']));
    if($already) return null;

    $m['source_table']='tbl_movement_details';
    $m['record_key']=ins_record_key('movement',$m['id']);
    return $m;
}

function ins_find_awb($c,$awb,$excludeKeys=array()){
    /*
     * IMPORTANT: AWB number is NOT assumed to be unique.
     * If 10 rows have AWB 1234, repeated scans of 1234 must return 10
     * different source rows. $excludeKeys contains records already present
     * on the current browser page (for example t101, t102...).
     */
    $exclude=array_fill_keys(array_map('strval',(array)$excludeKeys),true);

    /* tbl_movement_details AWB must be unique. If bad duplicate data exists,
       stop the scan instead of silently choosing one movement row. */
    $movementDup=ins_one($c,
        "SELECT COUNT(*) AS total FROM tbl_movement_details WHERE TRIM(awb_no)=TRIM(?)",
        's',array($awb));
    if($movementDup && (int)$movementDup['total']>1){
        throw new Exception('Duplicate AWB No. '.$awb.' found in tbl_movement_details. This AWB must be unique before In-Scan.');
    }

    $rows=ins_all($c,
        "SELECT
            m.id,m.awb_no,m.customer_id,m.customer_name,
            m.customer_name AS consignee_name,
            COALESCE(cm.cityname, m.to_branch_city, '') AS city,
            COALESCE(sm.statename, m.to_branch_state, '') AS state,
            COALESCE(m.to_branch_pincode, '') AS pin_code,
            m.assets_type,m.asset_qty,m.asset_sr_no,atm.asset_name,
            dm.weight_kg,dm.length_cm,dm.width_cm,dm.height_cm
         FROM tbl_movement_details m
         LEFT JOIN asset_type_master atm ON atm.id=m.assets_type
         LEFT JOIN operation_asset_dimension_master dm
                ON dm.asset_type_id=m.assets_type AND dm.is_active=1
         LEFT JOIN city_master cm
                ON CAST(cm.id AS CHAR)=CAST(m.to_branch_city AS CHAR)
         LEFT JOIN state_master sm
                ON CAST(sm.id AS CHAR)=CAST(m.to_branch_state AS CHAR)
         WHERE m.awb_no=? AND m.operation_status IN ('Ready for Inscan','Ready for In-scan')
         ORDER BY m.id ASC",
        's',array($awb));

    foreach($rows as $m){
        $key=ins_record_key('movement',$m['id']);
        if(isset($exclude[$key])) throw new Exception('Record already added in the current box session for AWB No: '.$awb.'.');

        /* Database-level duplicate protection: an AWB/source row which was already
           saved by normal In-Scan or another box-wise In-Scan cannot be added again. */
        $already=ins_one($c,
            "SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",
            'is',array((int)$m['id'],(string)$m['awb_no']));
        if($already) throw new Exception('AWB No already added in In-Scan: '.$awb.'. It cannot be added to a box again.');

        $manifested=ins_one($c,
            "SELECT id,manifest_no FROM operation_manifest_items WHERE movement_id=? AND awb_no=? LIMIT 1",
            'is',array((int)$m['id'],(string)$m['awb_no']));
        if($manifested){
            $mn=trim((string)($manifested['manifest_no']??''));
            throw new Exception('Already Manifest created for the AWB No: '.$awb.($mn!==''?' (Manifest No: '.$mn.')':'.'));
        }

        $m['source_table']='tbl_movement_details';
        $m['record_key']=$key;
        return $m;
    }

    /* LP fallback: first match the scanned value against AWB No.
       If there is no eligible AWB match, try the same value against Challan No. */
    $lpSelect="SELECT
            l.id,l.awb_no,l.challan_no,
            0 AS customer_id,
            'LP Cartridge Pvt. Ltd.' AS customer_name,
            l.company_name AS consignee_name,
            l.city,l.state,l.pin_code,
            0 AS assets_type,l.qty AS asset_qty,'' AS asset_sr_no,
            l.model_no AS asset_name,
            NULL AS weight_kg,NULL AS length_cm,NULL AS width_cm,NULL AS height_cm
         FROM lp_cartridge_movements l ";

    $rows=ins_all($c,
        $lpSelect." WHERE TRIM(l.awb_no)=TRIM(?)
           AND COALESCE(l.movement_status,'')<>'In-Scan Completed'
         ORDER BY l.id ASC",
        's',array($awb));

    /* Only when AWB No. has no matching row, search Challan No. */
    if(!$rows){
        $rows=ins_all($c,
            $lpSelect." WHERE TRIM(l.challan_no)=TRIM(?)
               AND COALESCE(l.movement_status,'')<>'In-Scan Completed'
             ORDER BY l.id ASC",
            's',array($awb));
    }

    $lpFoundCount=count($rows);
    $lpExcludedCount=0;
    $lpInscanCount=0;
    $lpManifestCount=0;
    $lpLastManifestNo='';

    foreach($rows as $m){
        $key=ins_record_key('lp',$m['id']);
        if(isset($exclude[$key])){$lpExcludedCount++;continue;}

        /* LP AWB can repeat. Check the exact source row, not AWB alone. */
        $already=ins_one($c,
            "SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",
            'is',array((int)$m['id'],(string)$m['awb_no']));
        if($already){$lpInscanCount++;continue;}

        $manifested=ins_one($c,
            "SELECT id,manifest_no FROM operation_manifest_items WHERE movement_id=? AND awb_no=? LIMIT 1",
            'is',array((int)$m['id'],(string)$m['awb_no']));
        if($manifested){
            $lpManifestCount++;
            $lpLastManifestNo=trim((string)($manifested['manifest_no']??''));
            continue;
        }

        $m=array_merge($m,ins_lp_dimensions($c,$m['asset_name'],$m['asset_qty']));
        $m['source_table']='lp_cartridge_movements';
        $m['record_key']=$key;
        return $m;
    }

    if($lpFoundCount>0){
        if($lpExcludedCount>0 && $lpExcludedCount===$lpFoundCount)
            throw new Exception('Record already added for this AWB No: '.$awb.'.');
        if($lpManifestCount>0 && ($lpExcludedCount+$lpInscanCount+$lpManifestCount)===$lpFoundCount)
            throw new Exception('Already Manifest created for the AWB No: '.$awb.($lpLastManifestNo!==''?' (Manifest No: '.$lpLastManifestNo.')':'.'));
        if($lpInscanCount>0 && ($lpExcludedCount+$lpInscanCount)===$lpFoundCount)
            throw new Exception('AWB No already added in In-Scan: '.$awb.'. It cannot be added to a box again.');
        if($lpExcludedCount>0)
            throw new Exception('Record already added for this AWB No: '.$awb.'.');
    }

    /* Give a precise reason for normal movement records which exist but are no longer Ready for In-scan. */
    $normalAny=ins_one($c,"SELECT id,awb_no,operation_status FROM tbl_movement_details WHERE TRIM(awb_no)=TRIM(?) LIMIT 1",'s',array($awb));
    if($normalAny){
        $normalInscan=ins_one($c,"SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$normalAny['id'],(string)$normalAny['awb_no']));
        if($normalInscan) throw new Exception('AWB No already added in In-Scan: '.$awb.'. It cannot be added to a box again.');
        $normalManifest=ins_one($c,"SELECT id,manifest_no FROM operation_manifest_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$normalAny['id'],(string)$normalAny['awb_no']));
        if($normalManifest){
            $mn=trim((string)($normalManifest['manifest_no']??''));
            throw new Exception('Already Manifest created for the AWB No: '.$awb.($mn!==''?' (Manifest No: '.$mn.')':'.'));
        }
    }

    /* Also detect LP rows that exist but have already completed In-scan. */
    $lpAny=ins_one($c,"SELECT id,awb_no,challan_no FROM lp_cartridge_movements WHERE TRIM(awb_no)=TRIM(?) OR TRIM(challan_no)=TRIM(?) ORDER BY id ASC LIMIT 1",'ss',array($awb,$awb));
    if($lpAny){
        $lpInscan=ins_one($c,"SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$lpAny['id'],(string)$lpAny['awb_no']));
        if($lpInscan) throw new Exception('AWB No already added in In-Scan: '.$awb.'. It cannot be added to a box again.');
        $lpManifest=ins_one($c,"SELECT id,manifest_no FROM operation_manifest_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$lpAny['id'],(string)$lpAny['awb_no']));
        if($lpManifest){
            $mn=trim((string)($lpManifest['manifest_no']??''));
            throw new Exception('Already Manifest created for the AWB No: '.$awb.($mn!==''?' (Manifest No: '.$mn.')':'.'));
        }
    }

    throw new Exception('No AWB number found for: '.$awb.'.');
}

function ins_mark_completed($c,$source,$id,$awb_no=''){
    if($source==='movement'){
        ins_exec($c,"UPDATE tbl_movement_details SET operation_status='In-scan Completed' WHERE id=?",'i',array((int)$id));
    }elseif($source==='lp'){
        /* LP AWB can legitimately repeat. Update only the exact source row
           selected/scanned so the remaining duplicate AWB rows stay available. */
        ins_exec($c,"UPDATE lp_cartridge_movements SET movement_status='In-Scan Completed' WHERE id=?",'i',array((int)$id));
    }
}

foreach(array('operation_dimension_master','operation_inscan','operation_inscan_items') as $t){
    if(!ins_table($conn,$t))$errors[]="Required table {$t} is missing. Run operation_dimension_master.sql / required In-Scan table SQL.";
}

/* ---------------- Box-wise In-Scan workflow ---------------- */
/* AJAX MUST run before non-essential page queries. This prevents a page-only
   database error from turning an AWB lookup into an empty HTTP response. */
if(isset($_GET['ajax_awb'])){
    while(ob_get_level()>0){ @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    /* Convert otherwise invisible PHP fatal errors into JSON for the scanner. */
    register_shutdown_function(function(){
        $e=error_get_last();
        if($e && in_array($e['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR),true)){
            if(!headers_sent()) header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('success'=>false,'message'=>'PHP fatal error: '.$e['message'].' in '.basename($e['file']).' line '.$e['line']));
        }
    });

    try{
        if($errors) throw new Exception(implode(' | ',$errors));
        $awb=trim((string)($_GET['ajax_awb']??''));
        if($awb==='') throw new Exception('Please scan or enter AWB number.');
        $excludeRaw=isset($_GET['exclude_keys'])?trim((string)$_GET['exclude_keys']):'';
        $excludeKeys=$excludeRaw===''?array():array_values(array_filter(array_map('trim',explode(',',$excludeRaw))));
        $row=ins_find_awb($conn,$awb,$excludeKeys);
        if(!$row) throw new Exception('No eligible In-Scan record found for AWB: '.$awb.'.');
        echo json_encode(array('success'=>true,'data'=>$row),JSON_UNESCAPED_UNICODE);
    }catch(Throwable $e){
        http_response_code(200);
        echo json_encode(array('success'=>false,'message'=>$e->getMessage()),JSON_UNESCAPED_UNICODE);
    }
    exit;
}

/* Page-only counter: never allow this display value to break the scanner page. */
$total=0;
try{
    $totalRow=ins_one($conn,"SELECT COUNT(*) AS c FROM tbl_movement_details WHERE operation_status IN ('Ready for Inscan','Ready for In-scan')");
    $total=(int)($totalRow['c']??0);
}catch(Throwable $e){
    $errors[]='Ready for In-Scan count could not be loaded: '.$e->getMessage();
}

if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_boxwise_inscan'])){
    $ajaxSave=isset($_POST['ajax_save']) && $_POST['ajax_save']==='1';
    try{
        ins_csrf();
        $declaredBoxes=(int)ins_post('number_of_boxes','0');
        $declaredAwbs=(int)ins_post('total_awbs','0');
        if($declaredBoxes<1) throw new Exception('Number of Boxes must be at least 1.');
        if($declaredAwbs<1) throw new Exception('Total No. of AWB Records must be at least 1.');

        $inscan_date=ins_post('inscan_date');
        $d=DateTime::createFromFormat('Y-m-d',$inscan_date);
        if(!$d || $d->format('Y-m-d')!==$inscan_date) throw new Exception('Please select a valid In-Scan Date.');

        $boxes=json_decode((string)($_POST['boxes_json']??'[]'),true);
        if(!is_array($boxes) || !$boxes) throw new Exception('No completed box data found.');
        if(count($boxes)!==$declaredBoxes) throw new Exception('Completed boxes ('.count($boxes).') do not match Number of Boxes ('.$declaredBoxes.').');

        $allKeys=array(); $boxKeys=array(); $boxSpecs=array();
        $singleAwbMultiBox=($declaredAwbs===1 && $declaredBoxes>1);
        foreach($boxes as $bi=>$box){
            $keys=isset($box['keys']) && is_array($box['keys']) ? array_values(array_filter(array_map('trim',$box['keys']))) : array();
            if(!$keys) throw new Exception('Box '.($bi+1).' is empty.');
            if($singleAwbMultiBox && count($keys)!==1) throw new Exception('Each box must contain the same single AWB record.');
            $bw=ins_num($box['weight']??'','Weight for Box '.($bi+1));
            $bl=ins_num($box['length']??'','Length for Box '.($bi+1));
            $bwi=ins_num($box['width']??'','Width for Box '.($bi+1));
            $bh=ins_num($box['height']??'','Height for Box '.($bi+1));
            $boxKeys[$bi]=$keys;
            $bqty=null;
            if($singleAwbMultiBox){$rawQty=isset($box['qty'])?trim((string)$box['qty']):'';if($rawQty===''||!ctype_digit($rawQty)||(int)$rawQty<1)throw new Exception('Quantity for Box '.($bi+1).' must be a whole number greater than 0.');$bqty=(int)$rawQty;}
            $boxSpecs[$bi]=array('weight'=>$bw,'length'=>$bl,'width'=>$bwi,'height'=>$bh,'qty'=>$bqty);
            foreach($keys as $key){
                if(isset($allKeys[$key]) && !$singleAwbMultiBox) throw new Exception('A source record is assigned to more than one box.');
                $allKeys[$key]=$bi;
            }
        }
        if($singleAwbMultiBox){
            if(count($allKeys)!==1) throw new Exception('Exactly one AWB record is required when one AWB is packed in multiple boxes.');
            $oneKey=(string)array_key_first($allKeys);
            foreach($boxKeys as $bi=>$keys){
                if(count($keys)!==1 || (string)$keys[0]!==$oneKey) throw new Exception('The same AWB record must be assigned to every box.');
            }
        }
        /* Product/source-row count may exceed the number of unique AWBs.
           Validate unique AWBs after loading authoritative source rows below. */

        mysqli_begin_transaction($conn);
        $records=array();
        foreach(array_keys($allKeys) as $key){
            $parsed=ins_parse_record_key($key);
            if(!$parsed) throw new Exception('Invalid scanned AWB reference: '.$key);

            /* Re-check at Save All time. This catches records saved from another
               browser/session after they were scanned into the current box. */
            if($parsed['source']==='lp'){
                $sourceRow=ins_one($conn,"SELECT id,awb_no FROM lp_cartridge_movements WHERE id=? LIMIT 1 FOR UPDATE",'i',array((int)$parsed['id']));
            }else{
                $sourceRow=ins_one($conn,"SELECT id,awb_no FROM tbl_movement_details WHERE id=? LIMIT 1 FOR UPDATE",'i',array((int)$parsed['id']));
            }
            if(!$sourceRow) throw new Exception('A scanned source record no longer exists. Please rescan the batch.');
            $alreadySaved=ins_one($conn,
                "SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",
                'is',array((int)$sourceRow['id'],(string)$sourceRow['awb_no']));
            if($alreadySaved) throw new Exception('AWB No '.$sourceRow['awb_no'].' is already added in In-Scan and cannot be saved in a box again.');

            $m=ins_get_record($conn,$parsed['source'],$parsed['id']);
            if(!$m) throw new Exception('AWB No '.$sourceRow['awb_no'].' is no longer available/Ready for In-Scan. Please remove it and rescan the batch.');
            $m['_source']=$parsed['source'];
            $records[$key]=$m;
        }

        $uniqueAwbNumbers=array(); foreach($records as $record){$uniqueAwbNumbers[trim((string)$record['awb_no'])]=true;}
        if(count($uniqueAwbNumbers)!==$declaredAwbs) throw new Exception('Unique AWB numbers ('.count($uniqueAwbNumbers).') do not match Total No. of AWB Records ('.$declaredAwbs.').');
        if($singleAwbMultiBox){$oneKey=(string)array_key_first($records);$originalQty=(int)$records[$oneKey]['asset_qty'];$distributedQty=0;foreach($boxSpecs as $spec)$distributedQty+=(int)$spec['qty'];if($distributedQty!==$originalQty)throw new Exception('Total box quantity ('.$distributedQty.') must equal original AWB quantity ('.$originalQty.').');}

        $no=ins_next_no($conn);
        /* Header weight represents the sum of the entered physical box weights. */
        $totalWeight=0.0;
        foreach($boxSpecs as $spec) $totalWeight+=(float)$spec['weight'];
        ins_exec($conn,
            "INSERT INTO operation_inscan (inscan_no,parcel_type,total_weight_kg,length_cm,width_cm,height_cm,total_assets,created_by,created_at) VALUES (?,'Custom Parcel',?,0,0,0,?,?,?)",
            'sdiss',array($no,$totalWeight,count($records),$employee_id,$ist_now));
        $iid=mysqli_insert_id($conn);

        /* Determine how many physical boxes each AWB value occupies. */
        $awbBoxes=array();
        foreach($boxKeys as $bi=>$keys){
            $seen=array();
            foreach($keys as $key){$a=(string)$records[$key]['awb_no'];$seen[$a]=true;}
            foreach(array_keys($seen) as $a){if(!isset($awbBoxes[$a]))$awbBoxes[$a]=array();$awbBoxes[$a][]=$bi;}
        }
        $awbSeq=array(); $boxAwbNos=array();
        foreach($boxKeys as $bi=>$keys){
            $unique=array(); foreach($keys as $key)$unique[(string)$records[$key]['awb_no']]=true;
            $uniqueAwbs=array_keys($unique);
            if(count($uniqueAwbs)===1){
                $base=$uniqueAwbs[0];
                /* One AWB may physically consist of multiple boxes. In that case
                   every box keeps the same box AWB number; no _1/_2 suffix is added. */
                if($singleAwbMultiBox) $boxAwbNos[$bi]=$base;
                elseif(count($awbBoxes[$base])>1){$boxAwbNos[$bi]=$base;}
                else $boxAwbNos[$bi]=$base;
            }else{
                $boxAwbNos[$bi]='BOX/'.str_replace('/','-', $no).'/'.($bi+1);
            }
        }

        foreach($boxKeys as $bi=>$keys){
            foreach($keys as $key){
                $m=$records[$key];
                /* Store the physical box measurements against every item in this box. */
                $w=(float)$boxSpecs[$bi]['weight'];
                $l=(float)$boxSpecs[$bi]['length'];
                $wi=(float)$boxSpecs[$bi]['width'];
                $h=(float)$boxSpecs[$bi]['height'];
                ins_exec($conn,
                    "INSERT INTO operation_inscan_items (inscan_id,movement_id,awb_no,box_awb_no,customer_id,customer_name,consignee_customer,asset_type_id,asset_name,asset_qty,asset_serial_no,weight_kg,length_cm,width_cm,height_cm,inscan_date,inscan_by,inscan_save_datetime) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                    'iississisisddddsss',array($iid,(int)$m['id'],(string)$m['awb_no'],$boxAwbNos[$bi],(int)$m['customer_id'],(string)$m['customer_name'],(string)($m['consignee_name']??''),(int)$m['assets_type'],(string)$m['asset_name'],($singleAwbMultiBox?(int)$boxSpecs[$bi]['qty']:(int)$m['asset_qty']),(string)$m['asset_sr_no'],$w,$l,$wi,$h,$inscan_date,$inscan_by,$ist_now));
                // Mark source completed only after all physical boxes have been inserted.
            }
        }
        foreach($records as $m){ins_mark_completed($conn,$m['_source'],$m['id'],$m['awb_no']);}
        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $successMsg='In-Scan '.$no.' saved successfully with '.count($records).' AWB record(s) in '.$declaredBoxes.' box(es).';
        $_SESSION['msg']=$successMsg;
        if($ajaxSave){header('Content-Type: application/json; charset=utf-8');echo json_encode(array('success'=>true,'message'=>$successMsg,'redirect'=>'operation_inscan.php'));exit;}
        header('Location: operation_inscan.php');exit;
    }catch(Throwable $e){
        @mysqli_rollback($conn);
        if(!empty($ajaxSave)){header('Content-Type: application/json; charset=utf-8');echo json_encode(array('success'=>false,'message'=>$e->getMessage()));exit;}
        $errors[]=$e->getMessage();
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge"><meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Box-wise In-Scan</title><?php include "adminscripts.php";?>
<style>
.section-heading{background:#f1f3f5;padding:10px 12px;font-weight:600;border-left:4px solid #007bff;margin:10px 0 15px}.stat-card{border:1px solid #dee2e6;border-radius:6px;padding:12px;background:#fff}.active-box{border:2px solid #007bff}.box-complete{background:#f8f9fa}.nowrap{white-space:nowrap}.scan-panel{background:#f8fbff;border:1px solid #cfe2ff;border-radius:6px;padding:15px}
</style></head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="In-Scan";include "operation_breadcrumb.php";?>
<div class="card mb-3"><div class="card-header"><div class="row"><div class="col-md-6"><i class="fa fa-barcode"></i> Box-wise In-Scan</div><div class="col-md-6 text-right">Ready for In-Scan: <strong><?php echo $total;?></strong></div></div></div><div class="card-body">
<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['msg'],ENT_QUOTES,'UTF-8');unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8');?></li><?php endforeach;?></ul></div><?php endif;?>
<form method="post" id="boxInscanForm"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8');?>"><input type="hidden" name="save_boxwise_inscan" value="1"><input type="hidden" name="boxes_json" id="boxesJson" value="[]">
<div class="section-heading">1. Declare In-Scan Quantity</div>
<div class="row">
<div class="col-md-3"><div class="form-group"><label><strong>Number of Boxes</strong></label><input type="number" min="1" id="numberOfBoxes" name="number_of_boxes" class="form-control" required placeholder="e.g. 3"></div></div>
<div class="col-md-3"><div class="form-group"><label><strong>Total No. of AWB Records</strong></label><input type="number" min="1" id="totalAwbs" name="total_awbs" class="form-control" required placeholder="e.g. 10"></div></div>
<div class="col-md-3"><div class="form-group"><label><strong>In-Scan Date</strong></label><input type="date" id="inscanDate" name="inscan_date" class="form-control" value="<?php echo date('Y-m-d');?>" required></div></div>
<div class="col-md-3 d-flex align-items-end"><div class="form-group w-100"><button type="button" id="startBtn" class="btn btn-primary btn-block"><i class="fa fa-play"></i> Start In-Scan</button></div></div>
</div>
<div id="workflow" style="display:none">
<div class="section-heading">2. Scan AWBs into Current Box</div>
<div class="scan-panel mb-3"><div class="row align-items-end"><div class="col-md-7"><label><strong>Scan / Enter AWB Number</strong></label><input type="text" id="awbScanner" class="form-control form-control-lg" placeholder="Scan barcode or type AWB No. and press Enter" autocomplete="off"></div><div class="col-md-3"><button type="button" id="completeBoxBtn" class="btn btn-warning btn-block"><i class="fa fa-check-square-o"></i> Complete Box <span id="currentBoxNo">1</span></button></div><div class="col-md-2"><button type="button" id="resetBtn" class="btn btn-outline-danger btn-block">Reset</button></div></div><div id="scanMessage" class="mt-2"></div></div>
<div class="row mb-3"><div class="col-md-3"><div class="stat-card">Current Box<br><strong id="statCurrentBox">1 / 0</strong></div></div><div class="col-md-3"><div class="stat-card">Scanned Records<br><strong id="statScanned">0 / 0</strong></div></div><div class="col-md-3"><div class="stat-card">Completed Boxes<br><strong id="statBoxes">0 / 0</strong></div></div><div class="col-md-3"><div class="stat-card">Current Box Records<br><strong id="statCurrentCount">0</strong></div></div></div>
<div id="boxesContainer"></div>
<div class="text-right mt-3"><button type="button" id="saveAllBtn" class="btn btn-success btn-lg" disabled><i class="fa fa-save"></i> Save All Records</button></div>
</div></form>

<!-- Generic message modal: replaces browser alert() popups -->
<div class="modal fade" id="boxMessageModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="boxMessageTitle">Message</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
    <div class="modal-body" id="boxMessageBody"></div>
    <div class="modal-footer"><button type="button" class="btn btn-primary" data-dismiss="modal">OK</button></div>
  </div></div>
</div>

<!-- Generic confirmation modal: replaces browser confirm() popups -->
<div class="modal fade" id="boxConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="boxConfirmTitle">Confirm</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
    <div class="modal-body" id="boxConfirmBody"></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="button" class="btn btn-success" id="boxConfirmYes">Yes, Continue</button></div>
  </div></div>
</div>
</div></div></div></div>
<?php include "adminfooter.php";?><a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div>
<script>
(function(){
var startBtn=document.getElementById('startBtn'), workflow=document.getElementById('workflow'), scanner=document.getElementById('awbScanner'), completeBtn=document.getElementById('completeBoxBtn'), resetBtn=document.getElementById('resetBtn'), saveBtn=document.getElementById('saveAllBtn'), boxesContainer=document.getElementById('boxesContainer'), msg=document.getElementById('scanMessage');
var declaredBoxes=0,declaredAwbs=0,currentBox=0,boxes=[],scanned={},locked=false;
var endpoint=window.location.pathname;
function parseJsonResponse(r){return r.text().then(function(t){var clean=String(t||'').trim();if(!clean)throw new Error('Server returned an empty response (HTTP '+r.status+'). The AWB request reached '+endpoint+' but PHP produced no body.');try{return JSON.parse(clean);}catch(e){var plain=clean.replace(/<[^>]*>/g,' ').replace(/\s+/g,' ').trim();throw new Error('Server returned invalid JSON: '+plain.substring(0,500));}});}
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
function notice(type,text){if(type==='danger'||type==='warning'){showModalMessage(type==='danger'?'Error':'Warning',text);return;}msg.innerHTML='<div class="alert alert-'+type+' py-2 mb-0" style="font-size:15px;font-weight:600;white-space:pre-wrap">'+esc(text)+'</div>';setTimeout(function(){msg.innerHTML='';},5000);}
function showModalMessage(title,text){document.getElementById('boxMessageTitle').textContent=title||'Message';document.getElementById('boxMessageBody').textContent=text||'';$('#boxMessageModal').modal('show');}
function showModalConfirm(title,text,onYes){document.getElementById('boxConfirmTitle').textContent=title||'Confirm';document.getElementById('boxConfirmBody').textContent=text||'';var yes=document.getElementById('boxConfirmYes');var fresh=yes.cloneNode(true);yes.parentNode.replaceChild(fresh,yes);fresh.addEventListener('click',function(){ $('#boxConfirmModal').modal('hide'); if(typeof onYes==='function')onYes(); });$('#boxConfirmModal').modal('show');}
function scannedCount(){var unique={};Object.keys(scanned).forEach(function(k){unique[String(scanned[k].awb_no).trim()]=true;});return Object.keys(unique).length;}
 function productCount(){return Object.keys(scanned).length;}
function completedCount(){return boxes.filter(function(b){return b.completed;}).length;}
function refreshStats(){document.getElementById('statCurrentBox').textContent=(currentBox+1)+' / '+declaredBoxes;document.getElementById('statScanned').textContent=scannedCount()+' / '+declaredAwbs;document.getElementById('statBoxes').textContent=completedCount()+' / '+declaredBoxes;document.getElementById('statCurrentCount').textContent=boxes[currentBox]?boxes[currentBox].keys.length:0;document.getElementById('currentBoxNo').textContent=currentBox+1;saveBtn.disabled=!(completedCount()===declaredBoxes && scannedCount()===declaredAwbs);}
function renderBoxes(){boxesContainer.innerHTML='';boxes.forEach(function(b,i){var card=document.createElement('div');card.className='card mb-3 '+(b.completed?'box-complete':(i===currentBox?'active-box':''));var disabled=b.completed?' disabled':'';var rows=b.items.map(function(d,n){return '<tr><td>'+(n+1)+'</td><td><strong>'+esc(d.awb_no)+'</strong></td><td>'+esc(d.customer_name)+'</td><td>'+esc(d.consignee_name||'')+'</td><td>'+esc(d.asset_name||'')+'</td><td>'+((declaredAwbs===1&&declaredBoxes>1)?'<input type="number" min="1" step="1" class="form-control form-control-sm box-qty" data-box="'+i+'" value="'+esc(b.qty||'')+'"'+disabled+' style="min-width:90px">':esc(d.asset_qty||''))+'</td><td>'+esc(d.record_key)+'</td></tr>';}).join('');card.innerHTML='<div class="card-header d-flex justify-content-between"><strong>Box '+(i+1)+'</strong><span class="badge '+(b.completed?'badge-success':'badge-primary')+'">'+(b.completed?'Completed':'Scanning')+' - '+b.keys.length+' product(s)</span></div><div class="card-body pb-2"><div class="row"><div class="col-md-3"><div class="form-group"><label><strong>Weight (Kg)</strong></label><input type="number" step="0.001" min="0.001" class="form-control box-measure" data-box="'+i+'" data-field="weight" value="'+esc(b.weight||'')+'"'+disabled+' required></div></div><div class="col-md-3"><div class="form-group"><label><strong>Length (cm)</strong></label><input type="number" step="0.01" min="0.01" class="form-control box-measure" data-box="'+i+'" data-field="length" value="'+esc(b.length||'')+'"'+disabled+' required></div></div><div class="col-md-3"><div class="form-group"><label><strong>Width (cm)</strong></label><input type="number" step="0.01" min="0.01" class="form-control box-measure" data-box="'+i+'" data-field="width" value="'+esc(b.width||'')+'"'+disabled+' required></div></div><div class="col-md-3"><div class="form-group"><label><strong>Height (cm)</strong></label><input type="number" step="0.01" min="0.01" class="form-control box-measure" data-box="'+i+'" data-field="height" value="'+esc(b.height||'')+'"'+disabled+' required></div></div></div></div><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>#</th><th>AWB No</th><th>Customer</th><th>Consignee</th><th>Asset</th><th>Qty</th><th>Source Ref</th></tr></thead><tbody>'+rows+'</tbody></table></div>';boxesContainer.appendChild(card);});refreshStats();}
function beginWorkflow(){boxes=[];for(var i=0;i<declaredBoxes;i++)boxes.push({keys:[],items:[],completed:false,weight:'',length:'',width:'',height:'',qty:''});scanned={};currentBox=0;locked=true;document.getElementById('numberOfBoxes').readOnly=true;document.getElementById('totalAwbs').readOnly=true;startBtn.disabled=true;workflow.style.display='block';renderBoxes();scanner.focus();}
function start(){declaredBoxes=parseInt(document.getElementById('numberOfBoxes').value,10)||0;declaredAwbs=parseInt(document.getElementById('totalAwbs').value,10)||0;if(declaredBoxes<1||declaredAwbs<1){showModalMessage('Validation','Enter valid Number of Boxes and Total No. of AWB Records.');return;}if(declaredBoxes>declaredAwbs && declaredAwbs!==1){showModalConfirm('Confirm Box Count','Number of Boxes is greater than Total AWB Records. Continue?',beginWorkflow);return;}beginWorkflow();}
function singleMulti(){return declaredAwbs===1 && declaredBoxes>1;}
function lookup(awb){var b=boxes[currentBox];if(!b||b.completed)return;if(singleMulti() && Object.keys(scanned).length){var key=Object.keys(scanned)[0],d=scanned[key];if(String(d.awb_no).trim()!==awb && String(d.challan_no||'').trim()!==awb){showModalMessage('AWB Mismatch','Scan the same AWB for every box.');return;}if(b.keys.length){showModalMessage('Duplicate AWB','This AWB is already added to the current box.');return;}b.keys.push(key);b.items.push(d);scanner.value='';renderBoxes();notice('success','AWB '+d.awb_no+' added to Box '+(currentBox+1)+'.');scanner.focus();return;}if(scannedCount()>=declaredAwbs && !Object.keys(scanned).some(function(k){return String(scanned[k].awb_no).trim()===awb;})){showModalMessage('AWB Limit','Declared AWB count reached. You can still scan additional products under an already scanned AWB.');return;}scanner.disabled=true;fetch(endpoint+'?ajax_awb='+encodeURIComponent(awb)+'&exclude_keys='+encodeURIComponent(Object.keys(scanned).join(',')),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(parseJsonResponse).then(function(r){if(!r.success)throw new Error(r.message||'AWB not found.');var d=r.data,key=String(d.record_key||'');if(!key||scanned[key])throw new Error('This source record is already scanned.');scanned[key]=d;boxes[currentBox].keys.push(key);boxes[currentBox].items.push(d);scanner.value='';renderBoxes();notice('success','Product '+(d.asset_name||'')+' under AWB '+d.awb_no+' added to Box '+(currentBox+1)+'.');}).catch(function(e){showModalMessage('Unable to Add AWB',e.message);scanner.value='';}).finally(function(){scanner.disabled=false;scanner.focus();});}
startBtn.addEventListener('click',start);scanner.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();var v=scanner.value.trim();if(v)lookup(v);}});
boxesContainer.addEventListener('input',function(e){var el=e.target.closest('.box-measure');if(el){var i=parseInt(el.getAttribute('data-box'),10),f=el.getAttribute('data-field');if(boxes[i])boxes[i][f]=el.value;return;}var q=e.target.closest('.box-qty');if(q){var qi=parseInt(q.getAttribute('data-box'),10);if(boxes[qi])boxes[qi].qty=q.value;}});
completeBtn.addEventListener('click',function(){if(scanner.disabled)return;var b=boxes[currentBox];if(b&&b.completed)return;if(!b||!b.keys.length){notice('danger','Box '+(currentBox+1)+' is empty. Scan at least one AWB record.');return;}if(singleMulti()){var q=Number(b.qty);if(!Number.isInteger(q)||q<1){showModalMessage('Quantity Required','Enter a valid quantity greater than 0 for Box '+(currentBox+1)+'.');return;}}var fields=[['weight','Weight (Kg)'],['length','Length (cm)'],['width','Width (cm)'],['height','Height (cm)']];for(var fi=0;fi<fields.length;fi++){var v=parseFloat(b[fields[fi][0]]);if(!isFinite(v)||v<=0){notice('danger',fields[fi][1]+' is required and must be greater than 0 for Box '+(currentBox+1)+'.');var inp=boxesContainer.querySelector('[data-box="'+currentBox+'"][data-field="'+fields[fi][0]+'"]');if(inp)inp.focus();return;}}if(currentBox===declaredBoxes-1 && scannedCount()!==declaredAwbs){notice('danger','Cannot complete final box. Scanned '+scannedCount()+' of '+declaredAwbs+' declared AWB records.');return;}if(singleMulti()){var original=Number(b.items[0].asset_qty),used=boxes.reduce(function(sum,x,i){return sum+(i<=currentBox?Number(x.qty||0):0);},0),remaining=declaredBoxes-currentBox-1;if(used+remaining>original || (remaining===0 && used!==original)){showModalMessage('Quantity Mismatch','Allocated quantity '+used+' of '+original+'. Leave at least one item for each remaining box and match the original quantity on the final box.');return;}}b.completed=true;if(currentBox<declaredBoxes-1){currentBox++;renderBoxes();notice('success','Box '+currentBox+' completed. Now scanning Box '+(currentBox+1)+'.');scanner.focus();}else{renderBoxes();notice('success','All boxes completed. You can Save All Records.');}});
resetBtn.addEventListener('click',function(){showModalConfirm('Reset In-Scan','Clear all scanned records and restart this In-Scan?',function(){location.reload();});});
function performSave(){if(singleMulti()){var originalQty=parseInt(boxes[0].items[0]?boxes[0].items[0].asset_qty:0,10)||0,totalQty=boxes.reduce(function(sum,b){return sum+(parseInt(b.qty,10)||0);},0);if(totalQty!==originalQty){showModalMessage('Quantity Mismatch','Total quantity across all boxes ('+totalQty+') must equal the original AWB quantity ('+originalQty+').');return;}}document.getElementById('boxesJson').value=JSON.stringify(boxes.map(function(b){return {keys:b.keys,weight:b.weight,length:b.length,width:b.width,height:b.height,qty:b.qty};}));var form=document.getElementById('boxInscanForm'),fd=new FormData(form);fd.set('ajax_save','1');saveBtn.disabled=true;saveBtn.innerHTML='<i class="fa fa-spinner fa-spin"></i> Saving...';fetch(endpoint,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(parseJsonResponse).then(function(r){if(!r.success)throw new Error(r.message||'Save failed.');window.location.href=r.redirect||'operation_inscan.php';}).catch(function(e){showModalMessage('Save Failed',e.message);saveBtn.disabled=false;saveBtn.innerHTML='<i class="fa fa-save"></i> Save All Records';});}
saveBtn.addEventListener('click',function(){if(completedCount()!==declaredBoxes||scannedCount()!==declaredAwbs){showModalMessage('Incomplete In-Scan','Complete all declared boxes and AWB records before saving.');return;}var text=singleMulti()?('Save AWB '+(boxes[0].items[0]?boxes[0].items[0].awb_no:'')+' across '+declaredBoxes+' boxes under one In-Scan number?'):('Save '+productCount()+' product record(s) across '+scannedCount()+' AWB number(s) in '+declaredBoxes+' box(es) under one In-Scan number?');showModalConfirm('Confirm Save',text,performSave);});
})();
</script></body></html>

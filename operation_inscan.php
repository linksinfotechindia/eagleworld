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
function ins_col($c,$t,$names){
    if(!ins_table($c,$t))return '';
    foreach($names as $n){
        $r=ins_one($c,"SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?",'ss',array($t,$n));
        if($r && (int)$r['c']>0)return $n;
    }
    return '';
}
function ins_ident($s){return '`'.str_replace('`','``',$s).'`';}
function ins_optional($c,$table,$alias,$names,$output){
    $col=ins_col($c,$table,$names);
    return ($col!==''?$alias.'.'.ins_ident($col):"''").' AS '.ins_ident($output);
}
function ins_destination($c,$awb,$source,$id){
    $table=$source==='lp'?'lp_cartridge_movements':'tbl_movement_details';
    $alias='d';
    // Exact source-specific destination mapping.
    $fields=$source==='lp' ? array(
        'branch_code'=>array('branch_code'),
        'branch_name'=>array(),
        'address'=>array('full_address'),
        'city'=>array('city'),
        'state'=>array('state'),
        'pincode'=>array('pin_code'),
        'contact'=>array('contact_person_name'),
        'phone'=>array('contact_number')
    ) : array(
        'branch_code'=>array('to_branch_code'),
        'branch_name'=>array('to_branch_name'),
        'address'=>array('to_branch_delivery_address'),
        'city'=>array('to_branch_city'),
        'state'=>array('to_branch_state'),
        'pincode'=>array('to_branch_pincode'),
        'contact'=>array('contact_person_name_to'),
        'phone'=>array('contact_details_to')
    );
    $select=array();foreach($fields as $k=>$names)$select[]=ins_optional($c,$table,$alias,$names,$k);
    $r=ins_one($c,'SELECT '.implode(',',$select).' FROM '.ins_ident($table).' d WHERE d.id=? LIMIT 1','i',array((int)$id));
    if(!$r)return array();
    foreach(array('city'=>'city_master','state'=>'state_master') as $key=>$master){
        $nameCol=ins_col($c,$master,$key==='city'?array('cityname','city_name'):array('statename','state_name'));
        if($nameCol!=='' && ctype_digit(trim((string)$r[$key]))){
            $v=ins_one($c,'SELECT '.ins_ident($nameCol).' AS label FROM '.ins_ident($master).' WHERE CAST(id AS CHAR)=? LIMIT 1','s',array((string)$r[$key]));
            if($v && trim((string)$v['label'])!=='')$r[$key]=$v['label'];
        }
    }
    return $r;
}
function ins_manifest_history($c,$destination,$awb){
    if(!ins_table($c,'operation_manifest') || !ins_table($c,'operation_manifest_items'))return array();
    $mt='operation_manifest';$it='operation_manifest_items';
    $miManifest=ins_col($c,$it,array('manifest_id','operation_manifest_id'));
    $miAwb=ins_col($c,$it,array('awb_no','awb','docket_no'));
    $mhNo=ins_col($c,$mt,array('manifest_no'));
    $miNo=ins_col($c,$it,array('manifest_no'));
    $join='';
    if($miManifest!=='')$join='h.id=i.'.ins_ident($miManifest);
    elseif($miNo!=='' && $mhNo!=='')$join='h.'.ins_ident($mhNo).'=i.'.ins_ident($miNo);
    if($join==='' || $miAwb==='')return array();
    $dateCol=ins_col($c,$mt,array('manifest_date','added_date','created_at'));
    $vendorCol=ins_col($c,$mt,array('co_courier','vendor_name','vendor','courier_name'));
    $statusCol=ins_col($c,$mt,array('verification_status','manifest_status','status'));
    $daysCol=ins_col($c,$mt,array('days_for_delivery','delivery_days','expected_delivery_days','transit_days','tat_days'));
    $remarkCol=ins_col($c,$mt,array('remark','remarks','verification_remark','notes'));
    $columns=array(
        'awb_no'=>'i.'.ins_ident($miAwb),
        'awb_date'=>($dateCol!==''?'h.'.ins_ident($dateCol):'NULL'),
        'vendor_name'=>($vendorCol!==''?'h.'.ins_ident($vendorCol):"''"),
        'current_status'=>($statusCol!==''?'h.'.ins_ident($statusCol):"''"),
        'days_for_delivery'=>($daysCol!==''?'h.'.ins_ident($daysCol):'NULL'),
        'remark'=>($remarkCol!==''?'h.'.ins_ident($remarkCol):"''")
    );
    $select=array();foreach($columns as $k=>$expr)$select[]=$expr.' AS '.ins_ident($k);
    // Match historical shipments by destination branch code, not by AWB alone.
    $code=trim((string)($destination['branch_code']??''));
    $address=trim((string)($destination['address']??''));
    $pin=trim((string)($destination['pincode']??''));
    $where=array();$params=array();$types='';$extraJoin='';
    $miCode=ins_col($c,$it,array('to_branch_code','destination_branch_code','branch_code'));
    $mhCode=ins_col($c,$mt,array('to_branch_code','destination_branch_code','branch_code'));
    $miAddress=ins_col($c,$it,array('to_branch_address','to_address','destination_address','delivery_address'));
    $mhAddress=ins_col($c,$mt,array('to_branch_address','to_address','destination_address','delivery_address'));
    $miPin=ins_col($c,$it,array('to_branch_pincode','pincode','pin_code'));
    $mhPin=ins_col($c,$mt,array('to_branch_pincode','pincode','pin_code'));
    if($code!=='' && ($miCode!=='' || $mhCode!=='')){
        $where[]=($miCode!==''?'i.'.ins_ident($miCode):'h.'.ins_ident($mhCode)).'=?';$types.='s';$params[]=$code;
    }elseif($address!=='' && ($miAddress!=='' || $mhAddress!=='')){
        $where[]=($miAddress!==''?'i.'.ins_ident($miAddress):'h.'.ins_ident($mhAddress)).'=?';$types.='s';$params[]=$address;
    }elseif($pin!=='' && ($miPin!=='' || $mhPin!=='')){
        $where[]=($miPin!==''?'i.'.ins_ident($miPin):'h.'.ins_ident($mhPin)).'=?';$types.='s';$params[]=$pin;
    }else{
        // A destination match cannot be established safely: do not show unrelated vendors.
        return array();
    }
    $where[]='TRIM(i.'.ins_ident($miAwb).')<>?';$types.='s';$params[]=trim((string)$awb);
    $sql='SELECT '.implode(',',$select).' FROM '.ins_ident($it).' i INNER JOIN '.ins_ident($mt).' h ON '.$join.' WHERE '.implode(' AND ',$where).' ORDER BY '.($dateCol!==''?'h.'.ins_ident($dateCol).' DESC, ':'').'h.id DESC LIMIT 3';
    return ins_all($c,$sql,$types,$params);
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
                l.contact_person_name,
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
            m.contact_person_name_to AS contact_person_name,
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
         WHERE m.id=? AND LOWER(TRIM(COALESCE(m.operation_status,''))) IN ('ready for inscan','ready for in-scan')
         LIMIT 1",
        'i',array($id));

    if(!$m) return null;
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
            m.contact_person_name_to AS contact_person_name,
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
         WHERE m.awb_no=? AND LOWER(TRIM(COALESCE(m.operation_status,''))) IN ('ready for inscan','ready for in-scan')
         ORDER BY m.id ASC",
        's',array($awb));

    foreach($rows as $m){
        $key=ins_record_key('movement',$m['id']);
        if(isset($exclude[$key])) throw new Exception('Record already added for this AWB No: '.$awb.'.');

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
            l.id,l.awb_no,l.challan_no,l.movement_status,
            0 AS customer_id,
            'LP Cartridge Pvt. Ltd.' AS customer_name,
            l.company_name AS consignee_name,
            l.contact_person_name,
            l.city,l.state,l.pin_code,
            0 AS assets_type,l.qty AS asset_qty,'' AS asset_sr_no,
            l.model_no AS asset_name,
            NULL AS weight_kg,NULL AS length_cm,NULL AS width_cm,NULL AS height_cm
         FROM lp_cartridge_movements l ";

    $rows=ins_all($c,
        $lpSelect." WHERE TRIM(l.awb_no)=TRIM(?)
         ORDER BY l.id ASC",
        's',array($awb));

    /* Only when AWB No. has no matching row, search Challan No. */
    if(!$rows){
        $rows=ins_all($c,
            $lpSelect." WHERE TRIM(l.challan_no)=TRIM(?)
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

        /* LP row was found by AWB/challan. Do not hide a real row because of
           status-text differences. Only completed LP rows are unavailable. */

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
            throw new Exception('AWB No already added in Inscan: '.$awb.'.');
        if($lpExcludedCount>0)
            throw new Exception('Record already added for this AWB No: '.$awb.'.');
    }

    /* Give a precise reason for normal movement records which exist but are no longer Ready for In-scan. */
    $normalAny=ins_one($c,"SELECT id,awb_no,operation_status FROM tbl_movement_details WHERE TRIM(awb_no)=TRIM(?) LIMIT 1",'s',array($awb));
    if($normalAny){
        $normalInscan=ins_one($c,"SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$normalAny['id'],(string)$normalAny['awb_no']));
        if($normalInscan) throw new Exception('AWB No already added in Inscan: '.$awb.'.');
        $normalManifest=ins_one($c,"SELECT id,manifest_no FROM operation_manifest_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$normalAny['id'],(string)$normalAny['awb_no']));
        if($normalManifest){
            $mn=trim((string)($normalManifest['manifest_no']??''));
            throw new Exception('Already Manifest created for the AWB No: '.$awb.($mn!==''?' (Manifest No: '.$mn.')':'.'));
        }
    }

    /* Also detect LP rows that exist but have already completed In-scan. */
    $lpAny=ins_one($c,"SELECT id,awb_no,challan_no,movement_status FROM lp_cartridge_movements WHERE TRIM(awb_no)=TRIM(?) OR TRIM(challan_no)=TRIM(?) ORDER BY id ASC LIMIT 1",'ss',array($awb,$awb));
    if($lpAny){
        $lpInscan=ins_one($c,"SELECT id FROM operation_inscan_items WHERE movement_id=? AND awb_no=? LIMIT 1",'is',array((int)$lpAny['id'],(string)$lpAny['awb_no']));
        if($lpInscan) throw new Exception('AWB No already added in Inscan: '.$awb.'.');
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

/* Keep AJAX AWB responses as clean JSON. */
$isAjaxAwb=isset($_GET['ajax_awb']);
if($isAjaxAwb){ ini_set('display_errors','0'); if(ob_get_level()===0) ob_start(); }

foreach(array('operation_dimension_master','operation_inscan','operation_inscan_items') as $t){
    if(!ins_table($conn,$t))$errors[]="Required table {$t} is missing. Run operation_dimension_master.sql / required In-Scan table SQL.";
}

/* ---------------- Single AWB In-Scan ---------------- */
if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_single_inscan'])){
    try{
        ins_csrf();
        $mid=(int)ins_post('movement_id','0');
        $m=ins_one($conn,
            "SELECT m.id,m.awb_no,m.customer_id,m.customer_name,
                    m.customer_name AS consignee_name,
                    m.contact_person_name_to AS contact_person_name,
                    m.assets_type,m.asset_qty,m.asset_sr_no,
                    atm.asset_name
             FROM tbl_movement_details m
             LEFT JOIN asset_type_master atm ON atm.id=m.assets_type
             WHERE m.id=? AND LOWER(TRIM(COALESCE(m.operation_status,''))) IN ('ready for inscan','ready for in-scan') LIMIT 1",
            'i',array($mid));
        if(!$m)throw new Exception('AWB is not available for In-Scan.');

        $weight=ins_num(ins_post('weight_kg'),'Weight');
        $length=ins_num(ins_post('length_cm'),'Length');
        $width=ins_num(ins_post('width_cm'),'Width');
        $height=ins_num(ins_post('height_cm'),'Height');

        mysqli_begin_transaction($conn);
        $no=ins_next_no($conn);
        ins_exec($conn,
            "INSERT INTO operation_inscan
             (inscan_no,parcel_type,total_weight_kg,length_cm,width_cm,height_cm,total_assets,created_by,created_at)
             VALUES (?,'Single Asset',?,?,?,?,1,?,?)",
            'sddddss',array($no,$weight,$length,$width,$height,$employee_id,$ist_now));
        $iid=mysqli_insert_id($conn);

        $single_inscan_date=date('Y-m-d');
        $single_customer_id=(int)$m['customer_id'];
        $single_asset_type_id=(int)$m['assets_type'];
        ins_exec($conn,
            "INSERT INTO operation_inscan_items
             (inscan_id,movement_id,awb_no,customer_id,customer_name,consignee_customer,asset_type_id,asset_name,asset_qty,asset_serial_no,weight_kg,length_cm,width_cm,height_cm,inscan_date,inscan_by,inscan_save_datetime)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            'iisissisisddddsss',
            array($iid,(int)$m['id'],$m['awb_no'],$single_customer_id,(string)$m['customer_name'],(string)($m['consignee_name'] ?? ''),$single_asset_type_id,(string)$m['asset_name'],(int)$m['asset_qty'],$m['asset_sr_no'],$weight,$length,$width,$height,$single_inscan_date,$inscan_by,$ist_now));

        ins_exec($conn,"UPDATE tbl_movement_details SET operation_status='In-scan Completed' WHERE id=?",'i',array($m['id']));
        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='In-Scan completed successfully. In-Scan No: '.$no;
        header('Location: operation_inscan.php');exit;
    }catch(Throwable $e){@mysqli_rollback($conn);$errors[]=$e->getMessage();}
}

/* ---------------- Custom Parcel ---------------- */
if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_custom_parcel'])){
    try{
        ins_csrf();
        $ids=isset($_POST['custom_movement_ids'])?array_values(array_unique(array_filter(array_map('trim',(array)$_POST['custom_movement_ids'])))):array();
        if(count($ids)<2)throw new Exception('Select at least two AWB numbers for a Custom Parcel.');

        $weight=ins_num(ins_post('custom_weight_kg'),'Custom parcel weight');
        $length=ins_num(ins_post('custom_length_cm'),'Custom parcel length');
        $width=ins_num(ins_post('custom_width_cm'),'Custom parcel width');
        $height=ins_num(ins_post('custom_height_cm'),'Custom parcel height');
        $custom_inscan_date=ins_post('inscan_date',date('Y-m-d'));

        $rows=array();
        foreach($ids as $key){
            $parsed=ins_parse_record_key($key);
            if(!$parsed)throw new Exception('Invalid Custom Parcel AWB reference.');

            $m=ins_get_record($conn,$parsed['source'],$parsed['id']);
            if(!$m)throw new Exception('One selected AWB is no longer available for In-Scan.');

            $m['_source']=$parsed['source'];
            $rows[]=$m;
        }

        mysqli_begin_transaction($conn);
        $no=ins_next_no($conn);
        ins_exec($conn,
            "INSERT INTO operation_inscan
             (inscan_no,parcel_type,total_weight_kg,length_cm,width_cm,height_cm,total_assets,created_by,created_at)
             VALUES (?,'Custom Parcel',?,?,?,?,?,?,?)",
            'sddddiss',array($no,$weight,$length,$width,$height,count($rows),$employee_id,$ist_now));
        $iid=mysqli_insert_id($conn);

        foreach($rows as $m){
            $master=($m['_source']==='lp')
                ? ins_lp_dimensions($conn,$m['asset_name'],$m['asset_qty'])
                : ins_one($conn,"SELECT weight_kg,length_cm,width_cm,height_cm FROM operation_dimension_master WHERE source_type='ASSET' AND asset_type_id=? AND is_active=1 ORDER BY id DESC LIMIT 1",'i',array($m['assets_type']));
            $aw=$master?(float)$master['weight_kg']:0;
            $al=$master?(float)$master['length_cm']:0;$awi=$master?(float)$master['width_cm']:0;$ah=$master?(float)$master['height_cm']:0;
            $custom_customer_id=(int)$m['customer_id'];
            $custom_asset_type_id=(int)$m['assets_type'];
            ins_exec($conn,
                "INSERT INTO operation_inscan_items
                 (inscan_id,movement_id,awb_no,customer_id,customer_name,consignee_customer,asset_type_id,asset_name,asset_qty,asset_serial_no,weight_kg,length_cm,width_cm,height_cm,inscan_date,inscan_by,inscan_save_datetime)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                'iisissisisddddsss',array($iid,(int)$m['id'],$m['awb_no'],$custom_customer_id,(string)$m['customer_name'],(string)($m['consignee_name'] ?? ''),$custom_asset_type_id,(string)$m['asset_name'],(int)$m['asset_qty'],$m['asset_sr_no'],$aw,$al,$awi,$ah,$custom_inscan_date,$inscan_by,$ist_now));
            ins_mark_completed($conn,$m['_source'],$m['id'],$m['awb_no']);
        }
        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $_SESSION['msg']='Custom Parcel In-Scan completed successfully. In-Scan No: '.$no;
        header('Location: operation_inscan.php');exit;
    }catch(Throwable $e){@mysqli_rollback($conn);$errors[]=$e->getMessage();}
}

/* ---------------- AJAX AWB lookup ---------------- */
if(isset($_GET['ajax_awb'])){
    if(ob_get_level()>0) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    try{
        if($errors) throw new Exception(implode(' ', $errors));
        $awb=trim((string)$_GET['ajax_awb']);
        if($awb==='') throw new Exception('Please scan or enter AWB number.');
        $excludeRaw=isset($_GET['exclude_keys'])?trim((string)$_GET['exclude_keys']):'';
        $excludeKeys=$excludeRaw===''?array():array_values(array_filter(array_map('trim',explode(',',$excludeRaw))));
        $row=ins_find_awb($conn,$awb,$excludeKeys);
        if(!$row) throw new Exception('No AWB number found for: '.$awb.'.');
        $source=$row['source_table']==='lp_cartridge_movements'?'lp':'movement';
        $destination=ins_destination($conn,$row['awb_no'],$source,$row['id']);
        $history=ins_manifest_history($conn,$destination,$row['awb_no']);
        echo json_encode(array('success'=>true,'data'=>$row,'destination'=>$destination,'history'=>$history), JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    }catch(Throwable $e){
        http_response_code(200);
        echo json_encode(array('success'=>false,'message'=>$e->getMessage()), JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    }
    exit;
}

/* ---------------- Save All scanned AWBs + Boxes ---------------- */
if(!$errors && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_all_inscan'])){
    try{
        $ajaxSave=isset($_POST['ajax_save']) && $_POST['ajax_save']==='1';
        ins_csrf();

        $inscan_date=ins_post('inscan_date');
        $d=DateTime::createFromFormat('Y-m-d',$inscan_date);
        if(!$d || $d->format('Y-m-d')!==$inscan_date) throw new Exception('Please select a valid In-Scan Date.');

        $rawKeys=isset($_POST['movement_ids'])?(array)$_POST['movement_ids']:array();
        $keys=array_values(array_unique(array_filter(array_map('trim',$rawKeys))));
        if(!$keys) throw new Exception('Please scan at least one AWB before Save All.');

        $weights=isset($_POST['weight_kg'])?(array)$_POST['weight_kg']:array();
        $lengths=isset($_POST['length_cm'])?(array)$_POST['length_cm']:array();
        $widths=isset($_POST['width_cm'])?(array)$_POST['width_cm']:array();
        $heights=isset($_POST['height_cm'])?(array)$_POST['height_cm']:array();
        $types=isset($_POST['item_type'])?(array)$_POST['item_type']:array();

        /* Standard In-Scan: box grouping moved to operation_inscan_boxwise.php. */
        $boxByKey=array(); $boxSpecs=array();

        mysqli_begin_transaction($conn);
        $records=array();
        foreach($keys as $key){
            $parsed=ins_parse_record_key($key);
            if(!$parsed) throw new Exception('Invalid scanned AWB reference.');
            $m=ins_get_record($conn,$parsed['source'],$parsed['id']);
            if(!$m) throw new Exception('One scanned AWB is no longer available for In-Scan or has already been scanned.');
            $m['_source']=$parsed['source'];
            $records[$key]=$m;
        }

        $saved=0;$savedBoxes=0;
        foreach($keys as $key){
            $m=$records[$key];
            $boxAwbNo=(string)$m['awb_no'];
            $weight=ins_num(isset($weights[$key])?$weights[$key]:'','Weight for '.$m['awb_no']);
            $length=ins_num(isset($lengths[$key])?$lengths[$key]:'','Length for '.$m['awb_no']);
            $width=ins_num(isset($widths[$key])?$widths[$key]:'','Width for '.$m['awb_no']);
            $height=ins_num(isset($heights[$key])?$heights[$key]:'','Height for '.$m['awb_no']);
            $itemType=isset($types[$key])?trim((string)$types[$key]):'';
            if(!in_array($itemType,array('Dox','N-Dox'),true)) throw new Exception('Please select Type for AWB '.$m['awb_no'].'.');
            $parcelType='Single Asset';

            $no=ins_next_no($conn);
            ins_exec($conn,
                "INSERT INTO operation_inscan (inscan_no,parcel_type,total_weight_kg,length_cm,width_cm,height_cm,total_assets,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?)",
                'ssddddiss',array($no,$parcelType,$weight,$length,$width,$height,1,$employee_id,$ist_now));
            $iid=mysqli_insert_id($conn);

            ins_exec($conn,
                "INSERT INTO operation_inscan_items
                 (inscan_id,movement_id,awb_no,box_awb_no,customer_id,customer_name,consignee_customer,asset_type_id,asset_name,asset_qty,asset_serial_no,weight_kg,length_cm,width_cm,height_cm,item_type,inscan_date,inscan_by,inscan_save_datetime)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                'iississisisddddssss',
                array($iid,(int)$m['id'],$m['awb_no'],$boxAwbNo,(int)$m['customer_id'],(string)$m['customer_name'],(string)($m['consignee_name']??''),(int)$m['assets_type'],(string)$m['asset_name'],(int)$m['asset_qty'],(string)$m['asset_sr_no'],$weight,$length,$width,$height,$itemType,$inscan_date,$inscan_by,$ist_now));

            ins_mark_completed($conn,$m['_source'],$m['id'],$m['awb_no']);
            $saved++;
        }
        $savedBoxes=0;

        mysqli_commit($conn);
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        $successMsg=$saved.' AWB record(s) saved successfully for In-Scan.';
        $_SESSION['msg']=$successMsg;
        if(!empty($ajaxSave)){
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('success'=>true,'message'=>$successMsg,'redirect'=>'operation_inscan.php'));
            exit;
        }
        header('Location: operation_inscan.php');exit;
    }catch(Throwable $e){
        @mysqli_rollback($conn);
        if(!empty($ajaxSave)){
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('success'=>false,'message'=>$e->getMessage()));
            exit;
        }
        $errors[]=$e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>In-Scan</title>
<?php include "adminscripts.php";?>
<style>
.section-heading{
    background:#f1f3f5;
    padding:10px 12px;
    font-weight:600;
    border-left:4px solid #007bff;
    margin:10px 0 15px;
}

.dim{
    min-width:85px;
}

.nowrap{
    white-space:nowrap;
}

/* Type column */
.inscan-info-layout{display:grid;grid-template-columns:minmax(300px,1fr) minmax(350px,1.5fr);gap:18px;align-items:start}
.inscan-panel{border:1px solid #dce4ec;border-radius:6px;padding:15px;background:#fff;min-height:190px}
.inscan-panel h6{font-weight:700;border-bottom:1px solid #e9ecef;padding-bottom:9px}
.inscan-info-row{margin-bottom:8px;overflow-wrap:anywhere}
.inscan-info-row strong{display:block;font-size:12px;color:#657381}
.inscan-destination-compact{line-height:1.55;font-size:14px}
.inscan-destination-branch{font-weight:700;font-size:16px;margin-bottom:5px}
.inscan-destination-address{white-space:pre-line}
.inscan-destination-location{margin-top:3px}
.inscan-destination-contact{margin-top:8px;font-weight:500}
.inscan-history{margin-top:16px}
.inscan-history .table{font-size:12px}
#scanMessage{min-height:40px}
@media(max-width:991px){.inscan-info-layout{grid-template-columns:1fr}}
.type-column{
    min-width:120px !important;
    width:120px;
}

.item-type{
    min-width:105px !important;
    width:100% !important;
}


</style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
<div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink="index.php";$mainTitle="Home";$subTitleLink="";$subTitle="In-Scan";include "operation_breadcrumb.php";?>
<div class="card mb-3">
<div class="card-header"><div class="row"><div class="col-md-6"><i class="fa fa-barcode"></i><?php echo $pageheading;?></div>
<div class="col-md-6 text-right"><a href="operation_inscan_boxwise.php" class="btn btn-primary btn-sm mr-2"><i class="fa fa-cubes"></i> Add Boxes</a> Ready for In-Scan: <strong><?php echo isset($total)?$total:0;?></strong></div></div></div>
<div class="card-body">

<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['msg'],ENT_QUOTES,'UTF-8');unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e):?><li><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8');?></li><?php endforeach;?></ul></div><?php endif;?>

<div class="section-heading"><i class="fa fa-barcode"></i> Scan / Enter AWB Number</div>
<div class="inscan-info-layout mb-3">
  <div class="inscan-panel">
    <div class="form-group mb-2">
      <label for="awbScanner"><strong>AWB Number</strong></label>
      <input type="text" id="awbScanner" class="form-control" placeholder="Scan barcode or type AWB No. and press Enter" autocomplete="off" autofocus>
      <small class="form-text text-muted">Press Enter after scanning or typing an AWB number.</small>
    </div>
    <div id="scanMessage" role="status" aria-live="polite"></div>
  </div>
  <div class="inscan-panel" aria-live="polite">
    <div id="awbDestination"><span class="text-muted">Scan an AWB to view its destination details.</span></div>
  </div>
</div>
<div class="inscan-panel inscan-history mb-3">
  <h6><i class="fa fa-truck"></i> Last 3 Manifest Records for This Destination</h6>
  <div class="table-responsive">
    <table class="table table-bordered table-sm table-hover mb-0">
      <thead class="thead-light"><tr><th>Previous AWB No</th><th>AWB Date</th><th>Vendor Name</th><th>Current Status</th><th>Days for Delivery</th><th>Remark</th></tr></thead>
      <tbody id="manifestHistoryRows"><tr><td colspan="6" class="text-muted text-center">Scan an AWB to see previous shipments to this destination.</td></tr></tbody>
    </table>
  </div>
</div>

<form method="post" id="inscanBatchForm">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8');?>">

<div class="d-flex justify-content-between align-items-end mb-2 flex-wrap">
<div><strong>Scanned Assets</strong> &nbsp;<span class="badge badge-primary" id="scanCount">0</span></div>

<div class="d-flex align-items-end mt-2 mt-md-0">
    <div class="mr-2">
        <label for="inscan_date" class="mb-1"><strong>In-Scan Date</strong></label>
        <input type="date"
               name="inscan_date"
               id="inscan_date"
               class="form-control"
               value="<?php echo date('Y-m-d'); ?>"
               required>
    </div>

    <div>
        <button type="button" id="saveAllBtn" class="btn btn-success" disabled>
        <i class="fa fa-save"></i> Save All
        </button>
        <input type="hidden" name="save_all_inscan" value="1">
        <input type="hidden" name="boxes_json" id="boxesJson" value="[]">
    </div>
</div>
</div>

<div class="table-responsive">
<table class="table table-bordered table-hover">
<thead>
<tr>
<th>AWB No</th>
<th nowrap>Customer (Shipper Name)</th>
<th nowrap>Consignee</th>
<th>City</th>
<th>State</th>
<th nowrap>Pin Code</th>
<th nowrap>Asset Name</th>
<th>Qty</th>
<th>Serial No</th>
<th>Weight (Kg)</th>
<th>Length (cm)</th>
<th>Width (cm)</th>
<th>Height (cm)</th>
<th class="type-column">Type</th>
<th>Remove</th>
</tr>
</thead>
<tbody id="scanRows">
<tr id="emptyScanRow"><td colspan="15" class="text-center">Scan or enter an AWB number to add the record.</td></tr>
</tbody>
</table>
</div>
</form>


<style>
#saveAllInscanModal .modal-content,
#saveAllInscanModal .modal-content *,
#customParcelConfirmModal .modal-content,
#customParcelConfirmModal .modal-content * {
    text-decoration: none !important;
}
#saveAllInscanModal .modal-title,
#saveAllInscanModal .modal-body,
#customParcelConfirmModal .modal-title,
#customParcelConfirmModal .modal-body {
    color: #212529 !important;
    border-bottom: 0 !important;
}
#saveAllInscanModal .modal-footer,
#customParcelConfirmModal .modal-footer {
    border-top: 1px solid #dee2e6 !important;
}
#saveAllInscanModal .btn,
#customParcelConfirmModal .btn {
    text-decoration: none !important;
}
#saveAllInscanModal .btn-success,
#customParcelConfirmModal .btn-success,
#saveAllInscanModal .btn-secondary,
#customParcelConfirmModal .btn-secondary {
    color: #fff !important;
}
#saveAllInscanModal .close,
#customParcelConfirmModal .close {
    color: #000 !important;
}
</style>

<!-- SAVE ALL CONFIRMATION MODAL -->
<div class="modal fade" id="saveAllInscanModal" tabindex="-1" role="dialog" aria-labelledby="saveAllInscanModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="saveAllInscanModalLabel">Confirm In-Scan</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">Save all scanned AWB records for In-Scan?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="confirmSaveAllInscan"><i class="fa fa-save"></i> Yes, Save All</button>
      </div>
    </div>
  </div>
</div>

</div></div></div></div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
<script>
(function(){
 var scanner=document.getElementById('awbScanner'),
     rows=document.getElementById('scanRows'),
     count=document.getElementById('scanCount'),
     save=document.getElementById('saveAllBtn'),
     msg=document.getElementById('scanMessage'),
     scanned={}, noticeTimer=null;

 function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
 function val(v){return (v===null||typeof v==='undefined')?'':v;}
 function refresh(){
   var n=Object.keys(scanned).length;
   count.textContent=n; save.disabled=(n===0);
   var empty=document.getElementById('emptyScanRow');
   if(n>0 && empty)empty.remove();
   if(n===0 && !empty)rows.innerHTML='<tr id="emptyScanRow"><td colspan="15" class="text-center">Scan or enter an AWB number to add the record.</td></tr>';
 }
 function notice(type,text){
   msg.innerHTML='<div class="alert alert-'+type+' py-2">'+esc(text)+'</div>';
   clearTimeout(noticeTimer);
    noticeTimer=setTimeout(function(){msg.innerHTML='';},10000);
 }

 function showDestination(d){
   var panel=document.getElementById('awbDestination');
   if(!panel)return;
   d=d||{};
   function present(x){return String(x==null?'':x).trim();}
   var branch=[present(d.branch_code),present(d.branch_name)].filter(Boolean).join(' - ');
   var location=[present(d.city),present(d.state),present(d.pincode)].filter(Boolean).join(' - ');
   var person=[present(d.contact),present(d.phone)].filter(Boolean).join(' | ');
   panel.innerHTML='<div class="inscan-destination-compact">'+
     '<div class="inscan-destination-branch">'+esc(branch||'Branch not available')+'</div>'+
     '<div class="inscan-destination-address">'+esc(present(d.address)||'Address not available')+'</div>'+
     '<div class="inscan-destination-location">'+esc(location||'City / State / PIN not available')+'</div>'+
     '<div class="inscan-destination-contact"><i class="fa fa-user"></i> '+esc(person||'Contact details not available')+'</div>'+
     '</div>';
 }
 function showHistory(records){
   var body=document.getElementById('manifestHistoryRows');
   if(!body)return;
   if(!Array.isArray(records)||!records.length){body.innerHTML='<tr><td colspan="6" class="text-center text-muted">No previous manifest records found for this destination.</td></tr>';return;}
   body.innerHTML=records.slice(0,3).map(function(r){
     return '<tr>'+['awb_no','awb_date','vendor_name','current_status','days_for_delivery','remark'].map(function(k){return '<td>'+esc(r[k]==null||r[k]===''?'-':r[k])+'</td>';}).join('')+'</tr>';
   }).join('');
 }
 function isPositiveNumber(v){
   v=String(v==null?'':v).trim();
   return v!=='' && /^\d+(?:\.\d+)?$/.test(v) && parseFloat(v)>0;
 }
 function validateSaveAll(){
   var form=document.getElementById('inscanBatchForm');
   if(!form)return false;

   var date=document.getElementById('inscan_date');
   if(!date || !String(date.value).trim()){
     notice('danger','Please select In-Scan Date.');
     if(date)date.focus();
     return false;
   }

   var dims=form.querySelectorAll('.dim');
   for(var i=0;i<dims.length;i++){
     var field=dims[i];
     var value=String(field.value||'').trim();
     var label=field.getAttribute('data-label')||'Dimension';
     var awb=field.getAttribute('data-awb')||'';
     if(value===''){
       notice('danger',label+' is required for AWB '+awb+'.');
       field.focus();
       return false;
     }
     if(!isPositiveNumber(value)){
       notice('danger',label+' must be a valid number greater than 0 for AWB '+awb+'.');
       field.focus();
       return false;
     }
   }
   return true;
 }
 function customNotice(type,text){
   var box=document.getElementById('customParcelMessage');
   if(!box)return;
   box.innerHTML='<div class="alert alert-'+type+' py-2">'+esc(text)+'</div>';
 }
 function validateCustomParcel(){
   var fields=[
     ['custom_weight_kg','Weight'],
     ['custom_length_cm','Length'],
     ['custom_width_cm','Width'],
     ['custom_height_cm','Height']
   ];
   for(var i=0;i<fields.length;i++){
     var field=document.getElementById(fields[i][0]);
     var value=field?String(field.value||'').trim():'';
     if(value===''){
       customNotice('danger',fields[i][1]+' is required for Custom Parcel.');
       if(field)field.focus();
       return false;
     }
     if(!isPositiveNumber(value)){
       customNotice('danger',fields[i][1]+' must be a valid number greater than 0.');
       if(field)field.focus();
       return false;
     }
   }
   customNotice('','');
   return true;
 }
 function add(d){
   var id=String(d.record_key || '');
   if(!id){notice('danger','Invalid AWB reference returned by server.');scanner.value='';scanner.focus();return;}
   if(scanned[id]){notice('warning','AWB '+d.awb_no+' is already added.');scanner.value='';scanner.focus();return;}
   scanned[id]=true;
   var tr=document.createElement('tr');tr.id='scan-row-'+id;
   tr.innerHTML=
    '<td><strong>'+esc(d.awb_no)+'</strong><input type="hidden" name="movement_ids[]" value="'+esc(id)+'"></td>'+
    '<td>'+esc(d.customer_name)+'</td>'+
    '<td nowrap>'+esc(val(d.consignee_name))+(String(val(d.contact_person_name)).trim()!==''?' <br><small>('+esc(val(d.contact_person_name))+')</small>':'')+'</td>'+
    '<td>'+esc(val(d.city))+'</td>'+
    '<td>'+esc(val(d.state))+'</td>'+
    '<td>'+esc(val(d.pin_code))+'</td>'+
    '<td>'+esc(d.asset_name)+'</td>'+
    '<td>'+esc(d.asset_qty)+'</td>'+
    '<td>'+esc(d.asset_sr_no)+'</td>'+
    '<td><input required type="text" inputmode="decimal" class="form-control dim" data-label="Weight" data-awb="'+esc(d.awb_no)+'" name="weight_kg['+id+']" value="'+esc(val(d.weight_kg))+'"></td>'+
    '<td><input required type="text" inputmode="decimal" class="form-control dim" data-label="Length" data-awb="'+esc(d.awb_no)+'" name="length_cm['+id+']" value="'+esc(val(d.length_cm))+'"></td>'+
    '<td><input required type="text" inputmode="decimal" class="form-control dim" data-label="Width" data-awb="'+esc(d.awb_no)+'" name="width_cm['+id+']" value="'+esc(val(d.width_cm))+'"></td>'+
    '<td><input required type="text" inputmode="decimal" class="form-control dim" data-label="Height" data-awb="'+esc(d.awb_no)+'" name="height_cm['+id+']" value="'+esc(val(d.height_cm))+'"></td>'+
    '<td class="type-column"><select name="item_type['+id+']" class="form-control item-type" data-awb="'+esc(d.awb_no)+'" required><option value="">Select</option><option value="Dox">Dox</option><option value="N-Dox" selected>N-Dox</option></select></td>'+
    '<td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-awb" data-id="'+esc(id)+'" title="Delete"><i class="fa fa-trash"></i> Delete</button></td>';
   rows.insertBefore(tr,rows.firstChild);refresh();scanner.value='';scanner.focus();notice('success','AWB '+d.awb_no+' added.');
 }
 function lookup(awb){
   scanner.disabled=true;
   fetch('operation_inscan.php?ajax_awb='+encodeURIComponent(awb)+'&exclude_keys='+encodeURIComponent(Object.keys(scanned).join(','))+'&_='+Date.now(),{credentials:'same-origin',cache:'no-store'})
    .then(function(r){return r.text().then(function(txt){try{return JSON.parse(txt);}catch(e){throw new Error(txt.trim()||('Invalid server response (HTTP '+r.status+').'));}});})
    .then(function(r){if(r.success){showDestination(r.destination||{});showHistory(r.history||[]);add(r.data);}else{notice('danger',r.message||'AWB not found.');scanner.value='';}})
    .catch(function(err){notice('danger',err.message||'Unable to load AWB. Please try again.');scanner.value='';})
    .finally(function(){scanner.disabled=false;scanner.focus();});
 }
 scanner.addEventListener('keydown',function(e){
   if(e.key==='Enter'){e.preventDefault();var awb=scanner.value.trim();if(awb)lookup(awb);}
 });
 rows.addEventListener('click',function(e){
   var b=e.target.closest('.remove-awb');if(!b)return;
   var id=b.getAttribute('data-id'),r=document.getElementById('scan-row-'+id);
   if(r)r.remove();delete scanned[id];refresh();scanner.focus();
 });
 function validateBeforeCommonSave(){
   var form=document.getElementById('inscanBatchForm'), date=document.getElementById('inscan_date');
   if(!date || !String(date.value).trim()){notice('danger','Please select In-Scan Date.');if(date)date.focus();return false;}
   var dims=form.querySelectorAll('.dim');
   for(var k=0;k<dims.length;k++){
     var field=dims[k], value=String(field.value||'').trim(), label=field.getAttribute('data-label')||'Dimension', awb=field.getAttribute('data-awb')||'';
     if(value==='' || !isPositiveNumber(value)){notice('danger',label+' must be a valid number greater than 0 for AWB '+awb+'.');field.focus();return false;}
   }
   var typeFields=form.querySelectorAll('.item-type');
   for(var ti=0;ti<typeFields.length;ti++){
     var tf=typeFields[ti],tv=String(tf.value||'').trim(),tawb=tf.getAttribute('data-awb')||'';
     if(tv!=='Dox' && tv!=='N-Dox'){notice('danger','Please select Type for AWB '+tawb+'.');tf.focus();return false;}
   }
   return true;
 }
 if(save){
   save.addEventListener('click',function(){
     if(Object.keys(scanned).length===0){notice('danger','Please scan at least one AWB before Save All.');return;}
     if(!validateBeforeCommonSave())return;
     $('#saveAllInscanModal').modal('show');
   });
 }
 var confirmSaveAll=document.getElementById('confirmSaveAllInscan');
 if(confirmSaveAll){
   confirmSaveAll.addEventListener('click',function(){
     var form=document.getElementById('inscanBatchForm');
     if(form && validateBeforeCommonSave()){
       $('#saveAllInscanModal').modal('hide');
       confirmSaveAll.disabled=true;
       var oldHtml=confirmSaveAll.innerHTML;
       confirmSaveAll.innerHTML='<i class="fa fa-spinner fa-spin"></i> Saving...';
       var fd=new FormData(form);
       fd.set('ajax_save','1');
       fetch('operation_inscan.php',{method:'POST',body:fd,credentials:'same-origin'})
        .then(function(r){return r.json().catch(function(){throw new Error('Invalid server response while saving.');});})
        .then(function(r){
          if(!r.success) throw new Error(r.message||'Unable to save In-Scan records.');
          window.location.href=r.redirect||'operation_inscan.php';
        })
        .catch(function(err){
          /* Page is NOT submitted/reloaded on error, therefore every scanned
             row, checkbox, box assignment and entered dimension remains intact. */
          notice('danger',err.message||'Unable to save In-Scan records. Please check the data.');
          window.scrollTo({top:0,behavior:'smooth'});
          confirmSaveAll.disabled=false;
          confirmSaveAll.innerHTML=oldHtml;
        });
     }
   });
 }
 refresh();scanner.focus();
})();
</script>
</body></html>

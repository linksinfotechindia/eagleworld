<?php
include_once "db/mysql.php";
include_once "adminprotect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}

function obr_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function obr_bind($stmt,$types,&$vals){if($types==='')return;$p=array($types);foreach($vals as &$v)$p[]=&$v;call_user_func_array(array($stmt,'bind_param'),$p);}
function obr_all($conn,$sql,$types='',$params=array()){
    $st=mysqli_prepare($conn,$sql);if(!$st)throw new Exception(mysqli_error($conn));
    if($types!==''){$vals=$params;obr_bind($st,$types,$vals);}mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);$rows=array();if($res)while($r=mysqli_fetch_assoc($res))$rows[]=$r;
    mysqli_stmt_close($st);return $rows;
}
function obr_one($conn,$sql,$types='',$params=array()){$r=obr_all($conn,$sql,$types,$params);return $r?$r[0]:null;}
function obr_num($v,$d=2){return ($v===''||$v===null)?'':number_format((float)$v,$d,'.','');}
function obr_addlike(&$where,&$types,&$params,$col,$val){if($val!==''){$where[]="$col LIKE ?";$types.='s';$params[]='%'.$val.'%';}}

function ob_cols($conn,$table){static $cache=[];if(isset($cache[$table]))return $cache[$table];$a=[];foreach(obr_all($conn,"SHOW COLUMNS FROM `$table`") as $r)$a[$r['Field']]=1;return $cache[$table]=$a;}
function ob_expr($cols,$alias,$names){$parts=[];foreach($names as $n)if(isset($cols[$n]))$parts[]="NULLIF(TRIM(CAST($alias.`$n` AS CHAR)), '')";return count($parts)>1?'COALESCE('.implode(',',$parts).')':($parts[0]??'NULL');}
function ob_source($conn,$itemSource="operation_manifest_items"){
$m=ob_cols($conn,'tbl_movement_details');$l=ob_cols($conn,'lp_cartridge_movements');$i=ob_cols($conn,'operation_manifest_items');$h=ob_cols($conn,'operation_manifest');
$map=['booking'=>['booking_date','booking_datetime','booked_date','movement_date','added_date','created_at'],'customer'=>['customer_name','client_name','customer','client'],'movement'=>['movement_type'],'origin'=>['from_branch_city','from_city','origin','origin_city','pickup_city'],'city'=>['city','to_branch_city','destination'],'state'=>['state','to_state'],'asset'=>['asset_type','asset_type_name','asset_name','asset_category','assettype'],'weight'=>['weight','weight_kg','actual_weight','total_weight','shipment_weight']];
$s=['mi.*','mh.added_date AS forwarding_date'];foreach($map as $k=>$names){$a=ob_expr($m,'m',$names);$b=ob_expr($l,'l',$names);$s[]="COALESCE(NULLIF($a,''),NULLIF($b,'')".($k==='weight'?",mi.actual_weight":($k==='customer'?",CASE WHEN l.awb_no IS NOT NULL THEN 'LP Cartridge Pvt. Ltd.' END":"")).") AS ob_$k";}
foreach(['forwarding_type'=>['forwarding_type','delivery_type','forward_type'],'forwarding_charge'=>['forwarding_charge'],'fuel_charge'=>['fuel_charge'],'sub_total'=>['sub_total','subtotal'],'gst'=>['gst_amount','gst'],'final_total'=>['final_total','grand_total']] as $k=>$names){$s[]='COALESCE('.ob_expr($i,'mi',$names).','.ob_expr($h,'mh',$names).($k==='forwarding_type'?','.ob_expr($m,'m',$names).','.ob_expr($l,'l',$names):'').') AS ob_'.$k;}
return 'SELECT '.implode(',',$s)." FROM $itemSource mi INNER JOIN operation_manifest mh ON mh.id=mi.manifest_id LEFT JOIN tbl_movement_details m ON m.awb_no=mi.awb_no AND m.id=COALESCE((SELECT mm.id FROM tbl_movement_details mm WHERE mm.id=mi.movement_id AND mm.awb_no=mi.awb_no),(SELECT MIN(mm.id) FROM tbl_movement_details mm WHERE mm.awb_no=mi.awb_no)) LEFT JOIN lp_cartridge_movements l ON l.awb_no=mi.awb_no AND l.id=COALESCE((SELECT ll.id FROM lp_cartridge_movements ll WHERE ll.id=mi.movement_id AND ll.awb_no=mi.awb_no),(SELECT MIN(ll.id) FROM lp_cartridge_movements ll WHERE ll.awb_no=mi.awb_no))";
}
function ob_city($conn,$v){static $cache=[];if(!ctype_digit((string)$v))return $v;if(!isset($cache[$v])){$r=obr_one($conn,'SELECT cityname FROM city_master WHERE id=?','i',[(int)$v]);$cache[$v]=$r['cityname']??$v;}return $cache[$v];}
function ob_boxes($conn,$r){$a=obr_one($conn,'SELECT inscan_id FROM operation_inscan_items WHERE awb_no=? ORDER BY id LIMIT 1','s',[$r['awb_no']]);if(!$a)return ['',''];$n=obr_one($conn,'SELECT COUNT(*) c FROM operation_inscan_items WHERE inscan_id=?','i',[$a['inscan_id']]);$count=(int)$n['c'];$seq=obr_one($conn,'SELECT COUNT(*) c FROM operation_manifest_items WHERE manifest_id=? AND awb_no=? AND id<=?','isi',[$r['manifest_id'],$r['awb_no'],$r['id']]);return [$count,min($count,(int)$seq['c']).'/'.$count];}
function ob_values($conn,$r,$n,$includeBoxes=true){[$boxes,$box]=$includeBoxes?ob_boxes($conn,$r):['',''];return [$n,$r['ob_booking'],$r['ob_customer'],$r['awb_no'],$r['ob_movement'],ob_city($conn,$r['ob_origin']),ob_city($conn,$r['destination']),ob_city($conn,$r['ob_city']),$r['ob_state'],$r['ob_asset'],$r['quantity'],$boxes,$box,$r['ob_weight'],$r['actual_weight'],$r['length_cm'],$r['width_cm'],$r['height_cm'],$r['volumetric_weight'],substr($r['forwarding_date']??'',0,10),$r['forwarding_no'],$r['co_courier'],$r['ob_forwarding_type'],$r['mode'],$r['manifest_no'],$r['payment_mode']??'',$r['ob_forwarding_charge'],$r['ob_fuel_charge'],$r['ob_sub_total'],$r['ob_gst'],$r['ob_final_total']];}
function ob_actor(){foreach(['userid','user_id','uid','username','user_name','login_user'] as $k){if(isset($_SESSION[$k])&&is_scalar($_SESSION[$k])&&trim((string)$_SESSION[$k])!=='')return (string)$_SESSION[$k];}return '';}

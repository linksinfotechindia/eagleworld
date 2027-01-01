<?php
include "operation_common.php";
function pp_bind($s,$t,&$v){if($t==='')return;$p=array($t);foreach($v as &$x)$p[]=&$x;call_user_func_array(array($s,'bind_param'),$p);}
function pp_all($c,$q,$t='',$p=array()){$s=mysqli_prepare($c,$q);if(!$s)die(mysqli_error($c));if($t!==''){$v=$p;pp_bind($s,$t,$v);}mysqli_stmt_execute($s);$r=mysqli_stmt_get_result($s);$a=array();if($r)while($x=mysqli_fetch_assoc($r))$a[]=$x;mysqli_stmt_close($s);return $a;}
function pp_one($c,$q,$t='',$p=array()){$r=pp_all($c,$q,$t,$p);return $r?$r[0]:null;}
$id=isset($_GET['request_id'])?(int)$_GET['request_id']:0;
$r=$id?pp_one($conn,"SELECT * FROM operation_pickup_request WHERE id=? LIMIT 1",'i',array($id)):null;
if(!$r)die('Pickup Request not found.');
$items=pp_all($conn,"SELECT * FROM operation_pickup_request_items WHERE pickup_request_id=? ORDER BY id",'i',array($id));

/* Group display by Asset Type: sum quantity and combine unique serial numbers. */
$groupedItems=array();
foreach($items as $i){
    $assetName=trim((string)$i['asset_name']);
    $key=strtolower($assetName);
    if(!isset($groupedItems[$key])){
        $groupedItems[$key]=array('asset_name'=>$assetName,'asset_qty'=>0,'serials'=>array());
    }
    $groupedItems[$key]['asset_qty']+=(int)$i['asset_qty'];
    $serialText=trim((string)$i['asset_serial_no']);
    if($serialText!==''){
        foreach(preg_split('/\s*,\s*/',$serialText,-1,PREG_SPLIT_NO_EMPTY) as $serial){
            $serial=trim($serial);
            if($serial!=='' && !in_array($serial,$groupedItems[$key]['serials'],true)) $groupedItems[$key]['serials'][]=$serial;
        }
    }
}
$groupedItems=array_values($groupedItems);
?>
<!doctype html><html><head><meta charset="utf-8"><title><?php echo op_h($r['request_id']);?></title>
<style>body{font-family:Arial;font-size:13px;margin:25px}h2{text-align:center;margin:0}.sub{text-align:center;margin:5px 0 20px}table{border-collapse:collapse;width:100%;margin-bottom:15px}th,td{border:1px solid #000;padding:7px;vertical-align:top}th{background:#f3f3f3;text-align:left}.sign td{height:70px}@media print{.no-print{display:none}body{margin:10mm}}</style></head><body>
<div class="no-print" style="text-align:right"><button onclick="window.print()">Print</button></div>
<h2>EAGLE WORLD EXPRESS & LOGISTICS</h2><div class="sub"><strong>ASSET PICKUP REQUEST</strong></div>
<table>
<tr><th>Request ID</th><td><?php echo op_h($r['request_id']);?></td><th>Request Date</th><td><?php echo op_h($r['created_at']);?></td></tr>
<tr><th>Customer Name</th><td><?php echo op_h($r['customer_name']);?></td><th>Branch Code</th><td><?php echo op_h($r['branch_code']);?></td></tr>
<tr><th>Branch Name</th><td><?php echo op_h($r['branch_name']);?></td><th>Field Assistant</th><td><?php echo op_h($r['field_assistant_name']);?></td></tr>
<tr><th>Branch Address</th><td colspan="3"><?php echo op_h($r['branch_address']);?></td></tr></table>
<table><thead><tr><th>Sr.</th><th>Asset Type</th><th>Quantity</th><th>Asset Serial No.</th></tr></thead><tbody>
<?php $n=1;foreach($groupedItems as $i):?><tr><td><?php echo $n++;?></td><td><?php echo op_h($i['asset_name']);?></td><td><?php echo (int)$i['asset_qty'];?></td><td><?php echo op_h(implode(', ',$i['serials']));?></td></tr><?php endforeach;?>
</tbody></table>
<table><tr><th>Prepared By</th><th>Field Assistant</th><th>Branch / Customer Acknowledgement</th></tr><tr class="sign"><td></td><td></td><td></td></tr></table>
</body></html>

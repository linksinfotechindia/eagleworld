<?php
include "db/mysql.php";
include "adminprotect.php";
$itype=isset($_SESSION['itype'])?$_SESSION['itype']:'';
$employee_id=isset($_SESSION['employee_id'])?trim((string)$_SESSION['employee_id']):'';
if($itype=='3'||$itype=='5'){header('Location: index.php');exit;}
$pageheading='In-Scan Dimension Master';
$errors=array();
function odm_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

if(isset($_POST['save_dimension'])){
 try{
  $source=isset($_POST['source_type'])?strtoupper(trim($_POST['source_type'])):'';
  $assetId=isset($_POST['asset_type_id'])?(int)$_POST['asset_type_id']:0;
  $model=isset($_POST['model_no'])?trim($_POST['model_no']):'';
  $qty=isset($_POST['qty'])?(int)$_POST['qty']:1;
  $weight=(float)($_POST['weight_kg']??0); $length=(float)($_POST['length_cm']??0);
  $width=(float)($_POST['width_cm']??0); $height=(float)($_POST['height_cm']??0);
  if(!in_array($source,array('ASSET','LP'),true)) throw new Exception('Please select movement source.');
  if($source==='ASSET' && $assetId<1) throw new Exception('Please select Asset Name.');
  if($source==='LP' && $model==='') throw new Exception('Please enter LP Model No.');
  if($qty<1) throw new Exception('Quantity must be at least 1.');
  if($weight<=0||$length<=0||$width<=0||$height<=0) throw new Exception('Weight, Length, Width and Height must be greater than 0.');
  $vol=round(($length*$width*$height)/5000,3);
  $id=isset($_POST['id'])?(int)$_POST['id']:0;
  if($id){
   $st=$conn->prepare("UPDATE operation_dimension_master SET source_type=?,asset_type_id=?,model_no=?,qty=?,weight_kg=?,length_cm=?,width_cm=?,height_cm=?,volumetric_weight_kg=?,updated_at=NOW() WHERE id=?");
   $aid=$source==='ASSET'?$assetId:null; $mdl=$source==='LP'?$model:null;
   $st->bind_param('sisidddddi',$source,$aid,$mdl,$qty,$weight,$length,$width,$height,$vol,$id); $st->execute(); $st->close();
   $_SESSION['msg']='Dimension record updated successfully.';
  }else{
   if($source==='ASSET'){$ck=$conn->prepare("SELECT id FROM operation_dimension_master WHERE source_type='ASSET' AND asset_type_id=? LIMIT 1");$ck->bind_param('i',$assetId);}
   else{$ck=$conn->prepare("SELECT id FROM operation_dimension_master WHERE source_type='LP' AND TRIM(model_no)=TRIM(?) AND qty=? LIMIT 1");$ck->bind_param('si',$model,$qty);}
   $ck->execute();$dup=$ck->get_result()->fetch_assoc();$ck->close(); if($dup)throw new Exception('This dimension master record already exists. Please edit the existing record.');
   $st=$conn->prepare("INSERT INTO operation_dimension_master(source_type,asset_type_id,model_no,qty,weight_kg,length_cm,width_cm,height_cm,volumetric_weight_kg,is_active,created_by,created_at) VALUES(?,?,?,?,?,?,?,?,?,1,?,NOW())");
   $aid=$source==='ASSET'?$assetId:null; $mdl=$source==='LP'?$model:null;
   $st->bind_param('sisiddddds',$source,$aid,$mdl,$qty,$weight,$length,$width,$height,$vol,$employee_id);$st->execute();$st->close();
   $_SESSION['msg']='Dimension record added successfully.';
  }
  header('Location: operation_dimension_master.php');exit;
 }catch(Throwable $e){$errors[]=$e->getMessage();}
}
if(isset($_GET['toggle'])){$id=(int)$_GET['toggle'];$conn->query("UPDATE operation_dimension_master SET is_active=IF(is_active=1,0,1) WHERE id=".$id);header('Location: operation_dimension_master.php');exit;}
$edit=null;if(isset($_GET['edit'])){$id=(int)$_GET['edit'];$r=$conn->query("SELECT * FROM operation_dimension_master WHERE id=".$id." LIMIT 1");$edit=$r?$r->fetch_assoc():null;}
$assets=array();$r=$conn->query("SELECT id,asset_name FROM asset_type_master ORDER BY asset_name");if($r)while($x=$r->fetch_assoc())$assets[]=$x;
$rows=array();$r=$conn->query("SELECT d.*,a.asset_name FROM operation_dimension_master d LEFT JOIN asset_type_master a ON a.id=d.asset_type_id ORDER BY d.source_type,d.id DESC");if($r)while($x=$r->fetch_assoc())$rows[]=$x;
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge"><meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"><title><?=defined('META_TITLE')?META_TITLE:'Dimension Master';?></title><?php include "adminscripts.php";?></head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top"><?php include "leftpanel.php";?><div class="content-wrapper"><div class="container-fluid">
<?php $mainTitleLink='index.php';$mainTitle='Home';$subTitleLink='';$subTitle='In-Scan Dimension Master';include "adminbreadcrumb.php";?>
<div class="card mb-3"><div class="card-header"><div class="row"><div class="col-md-6"><i class="fa fa-cubes"></i> <?php echo $pageheading;?></div><div class="col-md-6 text-right"><a href="operation_inscan.php"><i class="fa fa-barcode"></i> In-Scan</a></div></div></div><div class="card-body">
<?php if(!empty($_SESSION['msg'])):?><div class="alert alert-success"><?php echo odm_h($_SESSION['msg']);unset($_SESSION['msg']);?></div><?php endif;?>
<?php if($errors):?><div class="alert alert-danger"><?php echo odm_h(implode(' ', $errors));?></div><?php endif;?>
<form method="post"><input type="hidden" name="id" value="<?php echo (int)($edit['id']??0);?>"><table class="table table-bordered"><tbody>
<tr><td style="width:30%">Movement Source</td><td><select name="source_type" id="source_type" class="form-control" required><option value="">Select Source</option><option value="ASSET" <?php echo (($edit['source_type']??'')==='ASSET')?'selected':'';?>>Asset Movement</option><option value="LP" <?php echo (($edit['source_type']??'')==='LP')?'selected':'';?>>LP Movement</option></select></td></tr>
<tr id="assetRow"><td>Asset Name</td><td><select name="asset_type_id" class="form-control"><option value="">Select Asset</option><?php foreach($assets as $a):?><option value="<?php echo (int)$a['id'];?>" <?php echo (int)($edit['asset_type_id']??0)===(int)$a['id']?'selected':'';?>><?php echo odm_h($a['asset_name']);?></option><?php endforeach;?></select></td></tr>
<tr id="lpRow"><td>LP Model No.</td><td><input type="text" name="model_no" class="form-control" value="<?php echo odm_h($edit['model_no']??'');?>" placeholder="Enter LP Model No."></td></tr>
<tr><td>Quantity</td><td><input type="number" min="1" name="qty" class="form-control" value="<?php echo (int)($edit['qty']??1);?>" required></td></tr>
<tr><td>Actual Weight (Kg)</td><td><input type="number" step="0.001" min="0.001" name="weight_kg" class="form-control" value="<?php echo odm_h($edit['weight_kg']??'');?>" required></td></tr>
<tr><td>Length (cm)</td><td><input type="number" step="0.01" min="0.01" name="length_cm" id="length_cm" class="form-control calc" value="<?php echo odm_h($edit['length_cm']??'');?>" required></td></tr>
<tr><td>Width (cm)</td><td><input type="number" step="0.01" min="0.01" name="width_cm" id="width_cm" class="form-control calc" value="<?php echo odm_h($edit['width_cm']??'');?>" required></td></tr>
<tr><td>Height (cm)</td><td><input type="number" step="0.01" min="0.01" name="height_cm" id="height_cm" class="form-control calc" value="<?php echo odm_h($edit['height_cm']??'');?>" required></td></tr>
<tr><td>Volumetric Weight (Kg)</td><td><input type="text" id="volumetric" class="form-control" readonly><small class="text-muted">Auto calculated: Length × Width × Height ÷ 5000</small></td></tr>
<tr><td></td><td><button type="submit" name="save_dimension" class="btn btn-primary"><i class="fa fa-save"></i> <?php echo $edit?'Update':'Submit';?></button> <a href="operation_dimension_master.php" class="btn btn-secondary">Reset</a></td></tr>
</tbody></table></form>
<hr><h5>Dimension Master Records</h5><div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>Source</th><th>Asset / Model</th><th>Qty</th><th>Weight</th><th>L</th><th>W</th><th>H</th><th>Vol. Weight</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="10" class="text-center">No records found.</td></tr><?php endif;?><?php foreach($rows as $x):?><tr><td><?php echo odm_h($x['source_type']==='ASSET'?'Asset Movement':'LP Movement');?></td><td><?php echo odm_h($x['source_type']==='ASSET'?$x['asset_name']:$x['model_no']);?></td><td><?php echo (int)$x['qty'];?></td><td><?php echo odm_h($x['weight_kg']);?></td><td><?php echo odm_h($x['length_cm']);?></td><td><?php echo odm_h($x['width_cm']);?></td><td><?php echo odm_h($x['height_cm']);?></td><td><?php echo odm_h($x['volumetric_weight_kg']);?></td><td><?php echo $x['is_active']?'Active':'Inactive';?></td><td><a class="btn btn-sm btn-primary" href="?edit=<?php echo (int)$x['id'];?>"><i class="fa fa-edit"></i></a> <a class="btn btn-sm btn-<?php echo $x['is_active']?'warning':'success';?>" href="?toggle=<?php echo (int)$x['id'];?>"><?php echo $x['is_active']?'Disable':'Enable';?></a></td></tr><?php endforeach;?></tbody></table></div>
</div></div></div></div><?php include "adminfooter.php";?><a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a><?php include "logoutpopup.php";?><?php include "bottomscript.php";?></div>
<script>function sourceRows(){var v=document.getElementById('source_type').value;document.getElementById('assetRow').style.display=v==='LP'?'none':'';document.getElementById('lpRow').style.display=v==='ASSET'?'none':'';}function calc(){var l=parseFloat(document.getElementById('length_cm').value)||0,w=parseFloat(document.getElementById('width_cm').value)||0,h=parseFloat(document.getElementById('height_cm').value)||0;document.getElementById('volumetric').value=(l&&w&&h)?((l*w*h)/5000).toFixed(3):'';}document.getElementById('source_type').addEventListener('change',sourceRows);document.querySelectorAll('.calc').forEach(function(x){x.addEventListener('input',calc);});sourceRows();calc();</script></body></html>

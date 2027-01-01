<?php 
include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

$createtime=date('Y-m-d h:i:s');

if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}

$q=(isset($_REQUEST["q"]))?cleartext($_REQUEST["q"]):"";

function getMissingBranchFields($branch){
    $required = array(
        'branch_code' => 'Branch Code',
        'branch_name' => 'Branch Name',
        'branch_address' => 'Branch Address',
        'state_id' => 'State',
        'city_id' => 'City',
        'gst_no' => 'GST Number',
        'pin_code' => 'PIN Code',
        'region' => 'Region/Zone',
        'grade_name' => 'Grade Name'
    );
    $missing = array();
    foreach($required as $key => $label){
        if(!isset($branch[$key]) || trim((string)$branch[$key]) === '' ||
           (in_array($key, array('state_id','city_id'), true) && (int)$branch[$key] < 1)){
            $missing[] = $label;
        }
    }
    return $missing;
}

//echo $q;

if($q=="checkawbnumber"){
$awb_no=(isset($_REQUEST["awb_no"]))?cleartext($_REQUEST["awb_no"]):"";

	$sql_awb_check="select count(*) as awb_no_count from tbl_movement_details where awb_no='".$awb_no."' ; ";
	$result_awbcount = mysqli_query($conn,$sql_awb_check);
	$row_awbcount = mysqli_fetch_array($result_awbcount);
	$awb_no_count=$row_awbcount['awb_no_count'];
	echo $awb_no_count;
}



if($q=="removecustomer"){
$clientid=(isset($_REQUEST["clientid"]))?($_REQUEST["clientid"]):"";
$userid=(isset($_REQUEST["userid"]))?($_REQUEST["userid"]):"";

$sqlclnt = "SELECT * FROM user_master where employeecode='".$userid."' ";
$resclient = mysqli_query($conn,$sqlclnt);
$rclnt = mysqli_fetch_array($resclient);
$prvsclients=$rclnt['user_clients']; 

echo $prvsclients;
//echo $clientid;
//echo $insvalues;
$insvalues = str_replace($clientid, '', $prvsclients);
$insvalues = implode(',',array_unique(explode(',', $insvalues)));

	$updatercd = "update user_master set user_clients='".$insvalues."' where employeecode='".$userid."' ";
	mysqli_query($conn,$updatercd);
?>	

<?php
$sqlclnt = "SELECT * FROM user_master where employeecode='".$userid."' ";
$resclient = mysqli_query($conn,$sqlclnt);
while($rclnt = mysqli_fetch_array($resclient)){
$cliendadded=$rclnt['user_clients']; 

$sub_str = explode(",", $cliendadded);
$array = [];
foreach ($sub_str as $string) {
   if($string){ ?>
   <input type="button" value="X" onclick="removecustomer('<?php echo $rwsel['employeecode'];?>','<?php echo $string;?>')">&nbsp;<?php echo getcustname($conn,$string); ?> <br/>
   <?php
   }
}
}
?>	

<?php	
}


if($q=="addclienttouser"){
$allvalues=(isset($_REQUEST["allvalues"]))?($_REQUEST["allvalues"]):"";
$userid=(isset($_REQUEST["userid"]))?($_REQUEST["userid"]):"";
$allvalues = trim($allvalues,",");

$sqlclnt = "SELECT * FROM user_master where employeecode='".$userid."' ";
$resclient = mysqli_query($conn,$sqlclnt);
$rclnt = mysqli_fetch_array($resclient);
$prvsclients=$rclnt['user_clients']; 

$insvalues=$allvalues.",".$prvsclients;
$insvalues = implode(',',array_unique(explode(',', $insvalues)));
	$updatercd = "update user_master set user_clients='".$insvalues."' where employeecode='".$userid."' ";
	mysqli_query($conn,$updatercd);
?>	
<?php
$sqlclnt = "SELECT * FROM user_master where employeecode='".$userid."' ";
$resclient = mysqli_query($conn,$sqlclnt);
while($rclnt = mysqli_fetch_array($resclient)){
$cliendadded=$rclnt['user_clients']; 
echo $cliendadded;
$sub_str = explode(",", $cliendadded);
$array = [];
foreach ($sub_str as $string) {
   if($string){ ?>
   <input type="button" value="X" onclick="removecustomer('<?php echo $rwsel['employeecode'];?>','<?php echo $string;?>')">&nbsp;<?php echo getcustname($conn,$string); ?> <br/>
   <?php
   }
}
}
?>	
<?php	
}




if($q=="getawbno"){
$getCustId=(isset($_REQUEST["getCustId"]))?cleartext($_REQUEST["getCustId"]):"";

//echo $getCustId;

$month= date('m'); 
$year= date('y');

$my=$month.''.$year;

//echo $my;

	$sqlAwbCode="select * from customer_master where id='".$getCustId."' ";
	$resultawb = mysqli_query($conn,$sqlAwbCode);
	while($rsAwbData = mysqli_fetch_array($resultawb)){
		$client_code=$rsAwbData["client_code"];
		}
		
		
				//$sqlLastId="select awb_no from tbl_movement_details where customer_id='".$getCustId."' ORDER BY id DESC LIMIT 1; ";
				
				$sqlLastId="SELECT awb_no FROM tbl_movement_details WHERE customer_id <>'' ORDER BY CAST(SUBSTRING(awb_no, CASE WHEN awb_no REGEXP '^[A-Z]{3}' THEN 8 ELSE 7 END ) AS UNSIGNED) DESC LIMIT 1; ";
				$resultLastID = mysqli_query($conn,$sqlLastId);
				while($rsGetID = mysqli_fetch_array($resultLastID)){
					$lastEntry=$rsGetID["awb_no"];
					}
					
					$pos = strcspn($lastEntry, '0123456789'); // position of first digit
					// extract last numeric part after MMYY
					$actualDigit = substr($lastEntry, $pos + 4);
					// increment
					$LastId = (int)$actualDigit + 1;
		
		
	if ($LastId<='9')
	{
		$LastId="000".$LastId;
	}
	elseif ($LastId<='99' && $LastId>='9' )
	{
		$LastId="00".$LastId;
	}
	elseif ($LastId<='999' && $LastId>='99' )
	{
		$LastId="0".$LastId;
	}
	$awbcode=$client_code.''.$my.''.$LastId;
	$pickupidref="EWE".$my.''.$LastId;

echo $awbcode."|".$pickupidref;
}

if($q=="getFromBranch"){
$cust_id=(isset($_REQUEST["cust_id"]))?cleartext($_REQUEST["cust_id"]):"";
$brnchid=(isset($_REQUEST["brnchid"]))?cleartext($_REQUEST["brnchid"]):"";

$stmt = mysqli_prepare($conn, "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "is", $cust_id, $brnchid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$branch = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if(!$branch){
    echo '<input type="hidden" id="from_branch_verified" value="0">';
    echo '<div class="alert alert-danger mb-0">The pickup branch code is invalid for the selected customer.</div>';
    exit;
}

$missingFields = getMissingBranchFields($branch);
if($missingFields){
    echo '<input type="hidden" id="from_branch_verified" value="0">';
    echo '<div class="alert alert-danger mb-0"><strong>Pickup branch master data is incomplete.</strong><br>Missing: '.htmlspecialchars(implode(', ', $missingFields), ENT_QUOTES, 'UTF-8').'. Please update Branch Master before creating movement.</div>';
    exit;
}

$branch_code=$branch["branch_code"];
$branch_name=$branch["branch_name"];
$branch_address=$branch["branch_address"];
$state_id=$branch["state_id"];
$city_id=$branch["city_id"];
$gst_no=$branch["gst_no"];
?>
<input type="hidden" id="from_branch_verified" value="1">
<table cellspacing="2" cellpadding="0" border="0" width="100%">
<tr>
<td width="15%">From Branch Code:</td><td width="15%"><?php echo htmlspecialchars($branch_code, ENT_QUOTES, 'UTF-8');?></td>
<td width="15%">From Branch Name:</td><td width="15%"><?php echo htmlspecialchars($branch_name, ENT_QUOTES, 'UTF-8');?></td>
<td width="20%">City/ State:</td><td width="20%"><?php echo htmlspecialchars(getcityname($conn,$city_id), ENT_QUOTES, 'UTF-8');?> / <?php echo htmlspecialchars(getstatename($conn,$state_id), ENT_QUOTES, 'UTF-8');?></td>
</tr>
<tr>
<td>From Branch Address:</td><td colspan="3"><?php echo htmlspecialchars($branch_address, ENT_QUOTES, 'UTF-8');?></td>
<td>GST No:</td><td><?php echo htmlspecialchars($gst_no, ENT_QUOTES, 'UTF-8');?></td>
</tr>
<tr>
<td>Contact Person Name</td>
<td><input type="text" name="contact_person_name" id="contact_person_name" placeholder="Enter Contact Person" class="form-control" maxlength="150" required></td>
<td>Contact Details</td>
<td><input type="text" name="contact_details" id="contact_details" placeholder="Enter Contact Details" class="form-control" maxlength="50" required></td>
<td>Contact Email ID</td>
<td><input type="email" name="contact_email_id" id="contact_email_id" placeholder="Enter Email ID" class="form-control" maxlength="150" required></td>
</tr>
</table>
<?php
exit;
}
?>


<?php

if($q=="getToBranch"){
$cust_id=(isset($_REQUEST["cust_id"]))?cleartext($_REQUEST["cust_id"]):"";
$brnchid=(isset($_REQUEST["brnchid"]))?cleartext($_REQUEST["brnchid"]):"";

$stmt = mysqli_prepare($conn, "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "is", $cust_id, $brnchid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$branch = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if(!$branch){
    echo '<input type="hidden" id="to_branch_verified" value="0">';
    echo '<div class="alert alert-danger mb-0">The delivery branch code is invalid for the selected customer.</div>';
    exit;
}

$missingFields = getMissingBranchFields($branch);
if($missingFields){
    echo '<input type="hidden" id="to_branch_verified" value="0">';
    echo '<div class="alert alert-danger mb-0"><strong>Delivery branch master data is incomplete.</strong><br>Missing: '.htmlspecialchars(implode(', ', $missingFields), ENT_QUOTES, 'UTF-8').'. Please update Branch Master before creating movement.</div>';
    exit;
}

$branch_code=$branch["branch_code"];
$branch_name=$branch["branch_name"];
$branch_address=$branch["branch_address"];
$state_id=$branch["state_id"];
$city_id=$branch["city_id"];
$gst_no=$branch["gst_no"];
?>
<input type="hidden" id="to_branch_verified" value="1">
<table cellspacing="2" cellpadding="2" border="0" width="100%">
<tr>
<td width="15%">To Branch Code:</td><td width="15%"><?php echo htmlspecialchars($branch_code, ENT_QUOTES, 'UTF-8');?></td>
<td width="15%">To Branch Name:</td><td width="15%"><?php echo htmlspecialchars($branch_name, ENT_QUOTES, 'UTF-8');?></td>
<td width="20%">City/ State:</td><td width="20%"><?php echo htmlspecialchars(getcityname($conn,$city_id), ENT_QUOTES, 'UTF-8');?> / <?php echo htmlspecialchars(getstatename($conn,$state_id), ENT_QUOTES, 'UTF-8');?></td>
</tr>
<tr>
<td>To Branch Address:</td><td colspan="3"><?php echo htmlspecialchars($branch_address, ENT_QUOTES, 'UTF-8');?></td>
<td>GST No:</td><td><?php echo htmlspecialchars($gst_no, ENT_QUOTES, 'UTF-8');?></td>
</tr>
<tr>
<td>Contact Person Name</td>
<td><input type="text" name="contact_person_name_to" id="contact_person_name_to" placeholder="Enter Contact Person" class="form-control" maxlength="150" required></td>
<td>Contact Details</td>
<td><input type="text" name="contact_details_to" id="contact_details_to" placeholder="Enter Contact Details" class="form-control" maxlength="50" required></td>
<td>Contact Email ID</td>
<td><input type="email" name="contact_email_id_to" id="contact_email_id_to" placeholder="Enter Email ID" class="form-control" maxlength="150" required></td>
</tr>
</table>
<?php
exit;
}
?>


<?php
if($q == 'get_sub_assets') {
    $asset_id = mysqli_real_escape_string($conn, $_POST['asset_id']);
    $sql = "SELECT * FROM asset_subtype_master WHERE asset_id = '$asset_id'";
    $result = mysqli_query($conn, $sql);
    
    $output = "";
    if(mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_array($result)) {
            $output .= '<div class="form-check">';
            $output .= '<input class="form-check-input" type="checkbox" name="asset_subcategory[]" value="'.$row['asset_subtype_name'].'" id="sub_'.$row['id'].'">';
            $output .= '<label class="form-check-label" for="sub_'.$row['id'].'" style="margin-left: 5px;">'.$row['asset_subtype_name'].'</label>';
            $output .= '</div>';
        }
    } else {
        $output = "No sub-assets found.";
    }
    echo $output;
    exit;
}
?>



<?php
function getcustname($conn,$id){ 
	$sqlc ="select * from customer_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$customer_name = $rows['customer_name'];
	return $customer_name;
}
?>

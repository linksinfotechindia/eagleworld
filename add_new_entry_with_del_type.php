<?php
include "db/mysql.php";
include "adminprotect.php";

// Throw mysqli errors as exceptions so every database failure is caught below.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$loginid     = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : '';
$itype       = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 0;
$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : '';


$userclient = '';
if ($user_clients !== '') {
    $clientIds = array_filter(array_map('intval', explode(',', $user_clients)));
    if ($clientIds) {
        $userclient = ' AND id IN (' . implode(',', $clientIds) . ') ';
    }
}

if ($itype == '3' || $itype == '5') {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tblName = 'tbl_movement_details';
$mode = isset($_REQUEST['m']) ? $_REQUEST['m'] : '';
$errors = array();

function post_value($key, $default = '') {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function valid_date_ymd($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function valid_time_hm($time) {
    return (bool)preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $time);
}

function validate_branch_master_data($branch, $branchLabel) {
    $required = array(
        'branch_code'    => 'Branch Code',
        'branch_name'    => 'Branch Name',
        'branch_address' => 'Branch Address',
        'state_id'       => 'State',
        'city_id'        => 'City',
        'gst_no'         => 'GST Number',
        'pin_code'       => 'PIN Code',
        'region'         => 'Region/Zone',
        'grade_name'     => 'Grade Name'
    );

    $missing = array();
    foreach ($required as $field => $label) {
        if (!array_key_exists($field, $branch) || trim((string)$branch[$field]) === '' ||
            (in_array($field, array('state_id', 'city_id'), true) && (int)$branch[$field] < 1)) {
            $missing[] = $label;
        }
    }

    return $missing
        ? $branchLabel . ' branch master data is incomplete. Missing: ' . implode(', ', $missing) . '.'
        : '';
}

function bind_dynamic_params($stmt, $types, &$values) {
    $params = array($types);
    foreach ($values as $key => &$value) {
        $params[] = &$value;
    }
    return call_user_func_array(array($stmt, 'bind_param'), $params);
}

function fetch_one_assoc($conn, $sql, $types, $params) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return null;
    if ($types !== '') {
        bind_dynamic_params($stmt, $types, $params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = post_value('csrf_token');
    if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Invalid or expired form request. Please refresh the page and try again.';
    }
	
	$employee_id = post_value('emp_login_id');

    $cust_id = filter_input(INPUT_POST, 'cust_id', FILTER_VALIDATE_INT);
    $customer_call_id = post_value('customer_call_id');
    $initiate_date = post_value('initiate_date');
    $initiate_time = post_value('initiate_time');
    $inititated_by = post_value('inititated_by');
    $initiated_email_id = post_value('initiated_email_id');
    $pickup_from_branch_code = post_value('pickupBranchCode');
    $pickupToBranchCode = post_value('pickupToBranchCode');
    $contact_person_name = post_value('contact_person_name');
    $contact_details = post_value('contact_details');
    $contact_email_id = post_value('contact_email_id');
    $contact_person_name_to = post_value('contact_person_name_to');
    $contact_details_to = post_value('contact_details_to');
    $contact_email_id_to = post_value('contact_email_id_to');
    $asset_type = filter_input(INPUT_POST, 'asset_type', FILTER_VALIDATE_INT);
    $asset_quantity = filter_input(INPUT_POST, 'asset_quantity', FILTER_VALIDATE_INT);
    $asset_sr_no = post_value('asset_sr_no');
    $cost_code = post_value('cost_code');
    $asset_value_raw = post_value('asset_value');
    $priority_type = post_value('priority_level');
	$delivery_type = post_value('delivery_type');

    $allowed_priorities = array('Regular', 'Priority', 'Express', 'Critical', 'Escalated');

    if (!$cust_id || $cust_id < 1) $errors[] = 'Please select a valid customer.';
    if ($customer_call_id === '' || mb_strlen($customer_call_id) > 100) $errors[] = 'Customer Call ID is required and must not exceed 100 characters.';
    if (!valid_date_ymd($initiate_date)) $errors[] = 'Please enter a valid initiate date.';
    elseif ($initiate_date > date('Y-m-d')) $errors[] = 'Initiate date cannot be in the future.';
    if (!valid_time_hm($initiate_time)) $errors[] = 'Please enter a valid initiate time.';
    if ($inititated_by === '' || mb_strlen($inititated_by) > 150) $errors[] = 'Initiated By is required and must not exceed 150 characters.';
    if ($initiated_email_id !== '' && !filter_var($initiated_email_id, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid initiated email address.';
    if ($pickup_from_branch_code === '' || mb_strlen($pickup_from_branch_code) > 150) $errors[] = 'Pickup branch code is required and must not exceed 50 characters.';
    if ($pickupToBranchCode === '' || mb_strlen($pickupToBranchCode) > 150) $errors[] = 'Delivery branch code is required and must not exceed 50 characters.';
    if ($pickup_from_branch_code !== '' && strcasecmp($pickup_from_branch_code, $pickupToBranchCode) === 0) $errors[] = 'Pickup and delivery branch codes must be different.';
    if ($contact_person_name === '' || mb_strlen($contact_person_name) > 150) $errors[] = 'Pickup branch contact person name is required and must not exceed 150 characters.';
    if ($contact_details === '' || mb_strlen($contact_details) > 150) $errors[] = 'Pickup branch contact number/details are required and must not exceed 50 characters.';
    if ($contact_email_id === '' || !filter_var($contact_email_id, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid pickup branch contact email address is required.';
    if ($contact_person_name_to === '' || mb_strlen($contact_person_name_to) > 150) $errors[] = 'Delivery branch contact person name is required and must not exceed 150 characters.';
    if ($contact_details_to === '' || mb_strlen($contact_details_to) > 150) $errors[] = 'Delivery branch contact number/details are required and must not exceed 50 characters.';
    if ($contact_email_id_to === '' || !filter_var($contact_email_id_to, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid delivery branch contact email address is required.';
    if (!$asset_type || $asset_type < 1) $errors[] = 'Please select a valid asset type.';
    if ($asset_quantity === false || $asset_quantity < 1 || $asset_quantity > 99999) $errors[] = 'Quantity must be a whole number between 1 and 99,999.';
    if ($asset_sr_no === '' || mb_strlen($asset_sr_no) > 255) $errors[] = 'Asset Serial No is required and must not exceed 255 characters.';
    if ($cost_code !== '' && mb_strlen($cost_code) > 100) $errors[] = 'Cost Code must not exceed 100 characters.';
    if ($asset_value_raw !== '' && (!is_numeric($asset_value_raw) || (float)$asset_value_raw < 0 || (float)$asset_value_raw > 9999999999.99)) $errors[] = 'Asset Value must be a valid non-negative amount.';
    if (!in_array($priority_type, $allowed_priorities, true)) $errors[] = 'Please select a valid priority level.';

    $sub_assets = isset($_POST['asset_subcategory']) && is_array($_POST['asset_subcategory']) ? $_POST['asset_subcategory'] : array();
    $clean_sub_assets = array();
    foreach ($sub_assets as $sub_asset) {
        $sub_asset = trim((string)$sub_asset);
        if ($sub_asset !== '' && mb_strlen($sub_asset) <= 100) $clean_sub_assets[] = $sub_asset;
    }
    $sub_asset_type = implode(', ', array_unique($clean_sub_assets));

    $customer = null;
    $fromBranch = null;
    $toBranch = null;

    if (!$errors) {
        $customer = fetch_one_assoc($conn,
            "SELECT id, customer_name, client_code FROM customer_master WHERE id=? AND isactive='1' AND isdeleted='0' LIMIT 1",
            'i', array($cust_id)
        );
        if (!$customer) $errors[] = 'The selected customer is invalid or inactive.';
        elseif (trim((string)$customer['client_code']) === '') $errors[] = 'Client code is missing in Customer Master.';
    }

    if (!$errors) {
        $fromBranch = fetch_one_assoc($conn,
            "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
            'is', array($cust_id, $pickup_from_branch_code)
        );
        if (!$fromBranch) $errors[] = 'Pickup branch code was not found for the selected customer.';

        $toBranch = fetch_one_assoc($conn,
            "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
            'is', array($cust_id, $pickupToBranchCode)
        );
        if (!$toBranch) $errors[] = 'Delivery branch code was not found for the selected customer.';

        if ($fromBranch) {
            $branchError = validate_branch_master_data($fromBranch, 'Pickup');
            if ($branchError !== '') $errors[] = $branchError;
        }
        if ($toBranch) {
            $branchError = validate_branch_master_data($toBranch, 'Delivery');
            if ($branchError !== '') $errors[] = $branchError;
        }
    }

    if (!$errors) {
        $assetRow = fetch_one_assoc($conn,
            "SELECT id FROM asset_type_master WHERE id=? AND isactive='1' LIMIT 1",
            'i', array($asset_type)
        );
        if (!$assetRow) $errors[] = 'The selected asset type is invalid or inactive.';
    }

    if (!$errors) {
        try {
            mysqli_begin_transaction($conn);
            /*
             * Generate AWB and Pickup Reference with the same logic used by
             * dataapi.php (q=getawbno). Values are generated again on the
             * server while saving so the displayed readonly fields cannot
             * become stale or be manipulated.
             */
            $month = date('m');
            $year = date('y');
            $my = $month . $year;
            $client_code = trim((string)$customer['client_code']);

            if ($client_code === '') {
                throw new Exception('Client code is missing in Customer Master.');
            }

            $lastEntry = '';
            $lastRow = fetch_one_assoc(
                $conn,
                "SELECT awb_no
                 FROM tbl_movement_details
                 WHERE customer_id <> ''
                   AND awb_no IS NOT NULL
                   AND awb_no <> ''
                 ORDER BY CAST(
                     SUBSTRING(
                         awb_no,
                         CASE WHEN awb_no REGEXP '^[A-Z]{3}' THEN 8 ELSE 7 END
                     ) AS UNSIGNED
                 ) DESC
                 LIMIT 1
                 FOR UPDATE",
                '',
                array()
            );

            if ($lastRow && !empty($lastRow['awb_no'])) {
                $lastEntry = trim((string)$lastRow['awb_no']);
            }

            $lastId = 1;
            if ($lastEntry !== '') {
                $pos = strcspn($lastEntry, '0123456789');
                $actualDigit = substr($lastEntry, $pos + 4);

                if ($actualDigit !== '' && ctype_digit($actualDigit)) {
                    $lastId = (int)$actualDigit + 1;
                }
            }

            if ($lastId > 99999) {
                throw new Exception('AWB sequence limit reached.');
            }

            $lastIdText = str_pad((string)$lastId, 4, '0', STR_PAD_LEFT);
            $awbcode = $client_code . $my . $lastIdText;
            $pickupidref = 'EWE' . $my . $lastIdText;

            /*
             * In case historical data contains an irregular sequence, move
             * forward until both generated values are unique.
             */
            $attempts = 0;
            while (true) {
                $duplicateAwb = fetch_one_assoc(
                    $conn,
                    "SELECT id
                     FROM tbl_movement_details
                     WHERE awb_no = ? OR pickup_id_ref_no = ?
                     LIMIT 1",
                    'ss',
                    array($awbcode, $pickupidref)
                );

                if (!$duplicateAwb) {
                    break;
                }

                $lastId++;
                $attempts++;

                if ($lastId > 9999 || $attempts > 9999) {
                    throw new Exception('Unable to generate a unique AWB and Pickup Reference.');
                }

                $lastIdText = str_pad((string)$lastId, 4, '0', STR_PAD_LEFT);
                $awbcode = $client_code . $my . $lastIdText;
                $pickupidref = 'EWE' . $my . $lastIdText;
            }

            $movement_category = ((string)$fromBranch['city_id'] === (string)$toBranch['city_id']) ? 'Within city' :
                (((string)$fromBranch['state_id'] === (string)$toBranch['state_id']) ? 'Within state' : 'Rest of India');

            if ($fromBranch['branch_type'] === 'Zone') $movement_type = 'Forward';
            elseif ($toBranch['branch_type'] === 'Zone') $movement_type = 'Reverse';
            else $movement_type = 'Out to Out';

            $location_ft = trim((string)$fromBranch['grade_name']) . ' to ' . trim((string)$toBranch['grade_name']);
            $createtime = date('Y-m-d H:i:s');
            $asset_value = ($asset_value_raw === '') ? null : number_format((float)$asset_value_raw, 2, '.', '');

            $data = array(
                'initate_date' => $initiate_date,
                'initiate_time' => $initiate_time,
                'awb_no' => $awbcode,
                'pickup_id_ref_no' => $pickupidref,
                'customer_call_id' => $customer_call_id,
                'movement_type' => $movement_type,
                'movement_category' => $movement_category,
                'location_f_and_t' => $location_ft,
                'customer_id' => $cust_id,
                'customer_name' => $customer['customer_name'],
                'inititated_by' => $inititated_by,
                'initiated_email_id' => $initiated_email_id,
                'pickup_from_branch_code' => $pickup_from_branch_code,
                'pickup_from_branch_name' => $fromBranch['branch_name'],
                'pickup_from_branch_address' => $fromBranch['branch_address'],
                'pickup_from_branch_contact' => $contact_details,
                'from_branch_gstno' => $fromBranch['gst_no'],
                'from_branch_city' => $fromBranch['city_id'],
                'from_branch_state' => $fromBranch['state_id'],
                'from_branch_pincode' => $fromBranch['pin_code'],
                'from_branch_zone' => $fromBranch['region'],
                'from_location_type' => $fromBranch['grade_name'],
                'to_branch_code' => $pickupToBranchCode,
                'to_branch_name' => $toBranch['branch_name'],
                'to_branch_delivery_address' => $toBranch['branch_address'],
                'to_branch_contact_details' => $contact_details_to,
                'to_branch_gst_no' => $toBranch['gst_no'],
                'to_branch_city' => $toBranch['city_id'],
                'to_branch_state' => $toBranch['state_id'],
                'to_branch_pincode' => $toBranch['pin_code'],
                'to_branch_zone' => $toBranch['region'],
                'to_location_type' => $toBranch['grade_name'],
                'assets_type' => $asset_type,
                'sub_asset_type' => $sub_asset_type,
                'asset_qty' => $asset_quantity,
                'asset_sr_no' => $asset_sr_no,
                'contact_person_name' => $contact_person_name,
                'contact_details' => $contact_details,
                'contact_email_id' => $contact_email_id,
                'contact_person_name_to' => $contact_person_name_to,
                'contact_details_to' => $contact_details_to,
                'contact_email_id_to' => $contact_email_id_to,
                'cost_code' => $cost_code,
                'asset_value' => $asset_value,
                'current_status' => 'Movement Received',
                'current_status_date' => $createtime,
                'added_by_ewel_employee' => $employee_id,
                'added_date_time' => $createtime,
                'current_status_order' => 1,
                'priority_type' => $priority_type,
				'delivery_type' => $delivery_type
				
            );

            $columns = array_keys($data);
            $placeholders = implode(',', array_fill(0, count($columns), '?'));
            $sql = "INSERT INTO {$tblName} (`" . implode('`,`', $columns) . "`) VALUES ({$placeholders})";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) throw new Exception('Unable to prepare movement insert.');

            $types = '';
            $values = array_values($data);
            foreach ($values as $value) {
                $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            }
            
            if ($types !== '') {
                if (!bind_dynamic_params($stmt, $types, $values)) {
                    throw new Exception('Unable to bind movement insert parameters.');
                }
            }
			
            if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_stmt_error($stmt));
            $last_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $trailSql = "INSERT INTO tbl_status_trails
                (movement_id, awb_no, old_status, new_status, old_status_date, remark, vendor_id, added_by, added_date)
                VALUES (?, ?, '', 'Movement Received', ?, 'New Entry Added', '', ?, ?)";
            $trailStmt = mysqli_prepare($conn, $trailSql);
            if (!$trailStmt) throw new Exception('Unable to prepare status trail insert.');
            mysqli_stmt_bind_param($trailStmt, 'issss', $last_id, $awbcode, $createtime, $employee_id, $createtime);
            if (!mysqli_stmt_execute($trailStmt)) throw new Exception(mysqli_stmt_error($trailStmt));
            mysqli_stmt_close($trailStmt);

            mysqli_commit($conn);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['msg'] = 'New Movement Entry added successfully. AWB No: ' . $awbcode;
            header('Location: all_movement_task.php?saved=1&awb=' . urlencode($awbcode));
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $technicalError = $e->getMessage();
            error_log('Add movement error: ' . $technicalError);
            $errors[] = 'The movement could not be saved. Database error: ' . $technicalError;
        }
    }
}

$pageheading = ' Add New Movement Entry';
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$id = isset($_REQUEST['id']) ? MyDecoder($_REQUEST['id']) : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  
  
<script type="text/javascript">
function fetch_select(val)
{
 $.ajax({
 type: 'post',
 url: 'fetch_data.php',
 data: {
  get_option:val
 },
 success: function (response) {
  document.getElementById("new_select").innerHTML=response; 
 }
 });
}


function getawbno(val)
{

	var branchTable = document.getElementById('BrMaster_All');
	if (branchTable) branchTable.style.display = 'table';
	
	
 q="getawbno";
 $.ajax({
 type: 'post',
 url: 'dataapi.php',
 data: {
  q:q,
  getCustId:val
 },
 success: function (response) {
	//alert(response);
	let text = response;
	const myArray = text.split("|");
	let awb_no = myArray[0];
	let pickup_ref_no = myArray[1];
	
	
	$("#awb_no").val(awb_no);
	$("#pickup_ref_no").val(pickup_ref_no);
 }
 });
}


function getFromBranch(){
	var cust_id=$("#cust_id").val();
	
	if (cust_id=="")
	{
		alert("Please select customer name.");
		return false;
	}
	var brnchid=$("#pickupBranchCode").val();
	if (brnchid=="")
	{
		alert("Please Enter Branch Code.");
		return false;
	}
	var q='getFromBranch';
	
	var form_data = new FormData();
	form_data.append('brnchid', brnchid);
	form_data.append('cust_id', cust_id);
	form_data.append('q', q);
		$.ajax({
			url: "dataapi.php",
			cache: false,
			contentType: false,
			processData: false,
			data: form_data,
			type: 'post',
			success: function(data){
			//alert(data);
			$('#divFromBranchDetails').html(data).show();
            if ($('#from_branch_verified').val() !== '1') {
               // alert('Pickup branch is invalid or its master data is incomplete.');
            }	
			}
		});
}



function checkAwbNumber(){
	var awb_no=$("#awb_no").val();
	
	if (awb_no=="")
	{
		alert("Please Enter AWB Number.");
		return false;
	}
	
	var q='checkawbnumber';
	
	var form_data = new FormData();
	form_data.append('awb_no', awb_no);
	form_data.append('q', q);
		$.ajax({
			url: "dataapi.php",
			cache: false,
			contentType: false,
			processData: false,
			data: form_data,
			type: 'post',
			success: function(data){
			//alert(data);
				if(data>0){
					alert("Duplicate AWB Number.");
					return false;
					
				}
				else
				{
					
				}
			}
		});
}





function getToBranch(){
	var cust_id=$("#cust_id").val();;
	
	if (cust_id=="")
	{
		alert("Please select customer name.");
		return false;
	}
	var brnchid=$("#pickupToBranchCode").val();
	if (brnchid=="")
	{
		alert("Please Enter Branch Code.");
		return false;
	}
	var q='getToBranch';
	
	var form_data = new FormData();
	form_data.append('brnchid', brnchid);
	form_data.append('cust_id', cust_id);
	form_data.append('q', q);
		$.ajax({
			url: "dataapi.php",
			cache: false,
			contentType: false,
			processData: false,
			data: form_data,
			type: 'post',
			success: function(data){
			//alert(data);
			$('#divToBranchDetails').html(data).show();
            if ($('#to_branch_verified').val() !== '1') {
               // alert('Delivery branch is invalid or its master data is incomplete.');
            }	
			}
		});
}


function fetchSubAssets(asset_id) {
    if (asset_id == "") {
        $("#sub_asset_container").html("");
        return;
    }
    
    var q = 'get_sub_assets'; // Action identifier for your PHP handler
    
    $.ajax({
        type: 'post',
        url: 'dataapi.php', // Assuming you use dataapi.php for your queries
        data: {
            q: q,
            asset_id: asset_id
        },
        success: function (response) {
            $("#sub_asset_container").html(response);
        }
    });
}

</script>



    
<title>Add New Movement Entry</title>
<?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?
$catid = isset($_REQUEST['catid']) ? $_REQUEST['catid'] : '';
?>
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
      <?php  
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Add New Movement Entry";
 include "adminbreadcrumb.php";?>
       <div class="card mb-3">
        <div class="card-header">
		<div class="row">
		<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading?>
		  </div><div class="col-md-6" style="text-align:right">
		
<i class="fa fa-table"></i><a href="listcustomer.php"> List All Movements</a> 
</div>
</div>
<div class="card-body">
<?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?>
<div class="alert alert-success"><strong>Success!</strong> Movement entry saved successfully.<?php if (!empty($_GET['awb'])): ?> AWB No: <?php echo htmlspecialchars($_GET['awb'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="table-responsive">
<form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8');?>" method="post" name="add_movement_entry" id="add_movement_entry" novalidate>


<input type="hidden" value="<?php echo $employee_id; ?>" name="emp_login_id">

<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

<table class="table" width="100%" cellspacing="0">
<tr>
<td>Customer Name </td>
<td>

<?php // echo "LOGIN ID". $employee_id; ?>
<?
$sqlheader = "SELECT * FROM customer_master WHERE isactive='1' ".$userclient." ";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="cust_id" id="cust_id" class="form-control" onchange="getawbno(this.value)" required>
<option value="">Select Customer</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>"><?=$rheader['customer_name']?></option>
<?}?>
</select>
</td>

<td>Customer Call ID </td>
<td>
<input type="text" name="customer_call_id" id="customer_call_id" placeholder="Enter Customer Call ID" class="form-control" maxlength="100" required />
</td>
</tr>
 
<tr>
<td>Initate Date </td>
<td>
<input type="date" name="initiate_date" id="initiate_date" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo date("Y-m-d");?>" required />
</td>
<td>Initate Time </td>
<td>
<input type="time" name="initiate_time" id="initiate_time" class="form-control" required />
</td>
</tr>

<tr>
<td>Inititated By </td>
<td>
<input type="text" name="inititated_by" id="inititated_by" placeholder="Enter Initiated By" class="form-control" maxlength="150" required />
</td>

<td>Initiated Email ID </td>
<td>
<input type="email" name="initiated_email_id" id="initiated_email_id" placeholder="Enter Initiated Email ID" class="form-control" maxlength="150" />
</td>
</tr>
</table>



<table class="table" width="100%" cellspacing="0" id="BrMaster_All">
<tr>
<td><strong>Pickup From Branch Code</strong></td>
<td>
<input type="text" name="pickupBranchCode" id="pickupBranchCode" placeholder="From Branch Code" class="form-control" maxlength="50" required /> 
</td>
<td>
<input type="button" name="btnFromBranchCode" value="Search" onclick="getFromBranch();" class="form-control" style="width: 150px; background-color: #999b88; color: #fff;"  />
</td>
<td></td>
</tr>

<tr>
<td colspan="4">
<div id="divFromBranchDetails" style="display:none">

</div>
</td>
</tr>

<tr>
<td><strong>Delivery To Branch Code</strong></td>
<td>
<input type="text" name="pickupToBranchCode" id="pickupToBranchCode" placeholder="To Branch Code" class="form-control" maxlength="50" required /> 
</td>
<td>
<input type="button" name="btnToBranchCode" value="Search" onclick="getToBranch();" class="form-control" style="width: 150px; background-color: #999b88; color: #fff;"  />
</td>
<td></td>
</tr>

<tr>
<td colspan="4">
<div id="divToBranchDetails" style="display:none">

</div>
</td>
</tr>
</table>

<table class="table" width="100%" cellspacing="0">
<tr>
<td>Select Assets Type</td>
<td>
<?
$sqlasset = "SELECT * FROM asset_type_master WHERE isactive='1'";
$resAsset = mysqli_query($conn,$sqlasset);
?>
<select name="asset_type" id="asset_type" class="form-control" required onchange="fetchSubAssets(this.value)">
<option value="">Select Asset Type</option>
<? while($rastp = mysqli_fetch_array($resAsset)){?>
<option value="<?=$rastp['id']?>"><?=$rastp['asset_name']?></option>
<?}?>
</select>
</td>
<td>Asset Sub Category</td>
<!--
<td>
<input type="text" name="asset_subcategory" placeholder="Enter Subcategory" class="form-control" required />
</td>
-->
<td>
        <div id="sub_asset_container" style="max-height: 150px; overflow-y: auto; border: 1px solid #ced4da; padding: 10px; border-radius: 4px;">
            <small class="text-muted">Select an asset type first</small>
        </div>
    </td>

</tr>

<tr>
<td>Qty</td>
<td>
<input type="number" name="asset_quantity" id="asset_quantity" placeholder="Enter Quantity" class="form-control" min="1" max="99999" step="1" required />
</td>
<td>Asset SR No </td>
<td>
<input type="text" name="asset_sr_no" id="asset_sr_no" placeholder="Enter Asset Serial No" class="form-control" maxlength="255" required />
</td>

</tr>
<tr>
<td>AWB No</td>
<td><input type="text" name="awb_no" class="form-control" id="awb_no" maxlength="100" readonly /></td>

<td>Pickup Id Ref No</td>
<td>
<input type="text" name="pickup_ref_no" class="form-control" id="pickup_ref_no" maxlength="100" readonly /></td>
</tr>



</tr>
<tr>
<td>Cost Code</td>
<td><input type="text" name="cost_code" class="form-control" id="cost_code" maxlength="100" /></td>

<td>Asset Value</td>
<td><input type="number" name="asset_value" class="form-control" id="asset_value" min="0" step="0.01" max="9999999999.99" /></td>

</tr>


</tr>
<tr>
<td>Priority Level</td>
<td>
<select name="priority_level" id="priority_level" class="form-control" required>
<option value="">Select Priority Level</option>
<option value="Regular">Regular</option>
<option value="Priority">Priority</option>
<option value="Express">Express</option>
<option value="Critical">Critical</option>
<option value="Escalated">Escalated</option>
</select>
</td>

<td>Delivery Type</td>
<td>
<select name="delivery_type" id="delivery_type" class="form-control" required>
<option value="">Select Delivery Type</option>
<option value="Direct">Direct Delivery</option>
<option value="Intransit">Intransit</option>
</select>
</td>

</tr>



<tr>
<td colspan="4" style="align:center;">
<input type="submit" name="submit" id="submitBtn" value="Submit" class="btn btn-primary"/>
<input type="reset" name="reset" value="Reset" class="btn btn-secondary"/>
</td>

</tr>

</table>
</form>
</div>
</div>

</div>
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>

<script>
(function () {
    'use strict';
    var form = document.getElementById('add_movement_entry');
    if (!form) return;

    function trimValue(id) {
        var el = document.getElementById(id);
        if (el) el.value = el.value.trim();
    }

    function clearBranchVerification(type) {
        var box = document.getElementById(type === 'from' ? 'divFromBranchDetails' : 'divToBranchDetails');
        if (box) { box.innerHTML = ''; box.style.display = 'none'; }
    }

    document.getElementById('pickupBranchCode').addEventListener('input', function(){ clearBranchVerification('from'); });
    document.getElementById('pickupToBranchCode').addEventListener('input', function(){ clearBranchVerification('to'); });
    document.getElementById('cust_id').addEventListener('change', function(){ clearBranchVerification('from'); clearBranchVerification('to'); });

    form.addEventListener('submit', function (event) {
        ['customer_call_id','inititated_by','initiated_email_id','pickupBranchCode','pickupToBranchCode','asset_sr_no','cost_code','contact_person_name','contact_details','contact_email_id','contact_person_name_to','contact_details_to','contact_email_id_to'].forEach(trimValue);

        var fromCode = document.getElementById('pickupBranchCode').value.trim();
        var toCode = document.getElementById('pickupToBranchCode').value.trim();
        var quantity = Number(document.getElementById('asset_quantity').value);
        var assetValue = document.getElementById('asset_value').value;
        var email = document.getElementById('initiated_email_id').value.trim();
        var errors = [];

        if (!form.checkValidity()) errors.push('Please fill all mandatory fields in the correct format.');
        if (!document.getElementById('from_branch_verified') || document.getElementById('from_branch_verified').value !== '1') errors.push('Search and verify a valid pickup branch with complete master data.');
        if (!document.getElementById('to_branch_verified') || document.getElementById('to_branch_verified').value !== '1') errors.push('Search and verify a valid delivery branch with complete master data.');
        if (fromCode && toCode && fromCode.toLowerCase() === toCode.toLowerCase()) errors.push('Pickup and delivery branch codes must be different.');
        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99999) errors.push('Quantity must be a whole number between 1 and 99,999.');
        if (assetValue !== '' && (isNaN(assetValue) || Number(assetValue) < 0)) errors.push('Asset value must be a valid non-negative number.');
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Initiated email address is invalid.');

        if (errors.length) {
            event.preventDefault();
            event.stopPropagation();
            alert(errors.join('\n'));
        } else {
            var btn = document.getElementById('submitBtn');
            if (btn) { btn.value = 'Submitting...'; }
        }
        form.classList.add('was-validated');
    }, false);
})();
</script>

</body>
</html>
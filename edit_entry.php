<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$loginid      = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : '';
$itype        = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id  = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 0;
$user_clients = isset($_SESSION['user_clients']) ? trim((string)$_SESSION['user_clients']) : '';

if ($itype == '3' || $itype == '5') {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tblName = 'tbl_movement_details';
$errors = array();

function post_value($key, $default = '')
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function valid_date_ymd($date)
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function valid_time_hm($time)
{
    return (bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time);
}

function bind_dynamic_params($stmt, $types, &$values)
{
    $params = array($types);
    foreach ($values as &$value) {
        $params[] = &$value;
    }
    return call_user_func_array(array($stmt, 'bind_param'), $params);
}

function fetch_one_assoc($conn, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        bind_dynamic_params($stmt, $types, $params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function validate_branch_master_data($branch, $branchLabel)
{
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
        $valueMissing = !array_key_exists($field, $branch) || trim((string)$branch[$field]) === '';
        if (in_array($field, array('state_id', 'city_id'), true)) {
            $valueMissing = $valueMissing || (int)$branch[$field] < 1;
        }
        if ($valueMissing) {
            $missing[] = $label;
        }
    }

    return $missing
        ? $branchLabel . ' branch master data is incomplete. Missing: ' . implode(', ', $missing) . '.'
        : '';
}

function allowed_customer_ids($user_clients)
{
    if ($user_clients === '') {
        return array();
    }
    return array_values(array_filter(array_map('intval', explode(',', $user_clients))));
}

/* Resolve the movement ID for GET and POST. */
$id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'hiddenId', FILTER_VALIDATE_INT);
} elseif (isset($_GET['id'])) {
    $decodedId = MyDecoder($_GET['id']);
    $id = ctype_digit((string)$decodedId) ? (int)$decodedId : 0;
}

if (!$id || $id < 1) {
    $_SESSION['msg'] = 'Invalid movement entry.';
    header('Location: list_movements.php');
    exit;
}

$currentRow = fetch_one_assoc(
    $conn,
    "SELECT * FROM {$tblName} WHERE id=? LIMIT 1",
    'i',
    array($id)
);

if (!$currentRow) {
    $_SESSION['msg'] = 'Movement entry not found.';
    header('Location: list_movements.php');
    exit;
}

/* Restrict users assigned to selected customers. */
$allowedClients = allowed_customer_ids($user_clients);
if ($allowedClients && !in_array((int)$currentRow['customer_id'], $allowedClients, true)) {
    $_SESSION['msg'] = 'You are not authorised to edit this movement.';
    header('Location: list_movements.php');
    exit;
}

$form = $currentRow;
$form['cust_id'] = $currentRow['customer_id'];
$form['pickupBranchCode'] = $currentRow['pickup_from_branch_code'];
$form['pickupToBranchCode'] = $currentRow['to_branch_code'];
$form['asset_type'] = $currentRow['assets_type'];
$form['asset_quantity'] = $currentRow['asset_qty'];
$form['asset_subcategory'] = $currentRow['sub_asset_type'];
$form['priority_level'] = $currentRow['priority_type'];
$form['pickup_ref_no'] = $currentRow['pickup_id_ref_no'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = post_value('csrf_token');
    if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Invalid or expired form request. Please refresh the page and try again.';
    }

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

    /* AWB and Pickup Reference are intentionally preserved from the current row. */
    $awb_no = trim((string)$currentRow['awb_no']);
    $pickup_ref_no = trim((string)$currentRow['pickup_id_ref_no']);

    $subAssets = isset($_POST['asset_subcategory']) ? $_POST['asset_subcategory'] : array();
    if (!is_array($subAssets)) {
        $subAssets = array($subAssets);
    }
    $cleanSubAssets = array();
    foreach ($subAssets as $subAsset) {
        $subAsset = trim((string)$subAsset);
        if ($subAsset !== '' && mb_strlen($subAsset) <= 100) {
            $cleanSubAssets[] = $subAsset;
        }
    }
    $asset_subcategory = implode(', ', array_unique($cleanSubAssets));

    $allowedPriorities = array('Regular', 'Priority', 'Express', 'Critical', 'Escalated');

    if (!$cust_id || $cust_id < 1) $errors[] = 'Please select a valid customer.';
    if ($allowedClients && $cust_id && !in_array((int)$cust_id, $allowedClients, true)) $errors[] = 'You are not authorised to use the selected customer.';
    if ($customer_call_id === '' || mb_strlen($customer_call_id) > 100) $errors[] = 'Customer Call ID is required and must not exceed 100 characters.';
    if (!valid_date_ymd($initiate_date)) $errors[] = 'Please enter a valid initiate date.';
    elseif ($initiate_date > date('Y-m-d')) $errors[] = 'Initiate date cannot be in the future.';
    if (!valid_time_hm($initiate_time)) $errors[] = 'Please enter a valid initiate time.';
    if ($inititated_by === '' || mb_strlen($inititated_by) > 150) $errors[] = 'Initiated By is required and must not exceed 150 characters.';
    if ($initiated_email_id !== '' && !filter_var($initiated_email_id, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid initiated email address.';
    if ($pickup_from_branch_code === '' || mb_strlen($pickup_from_branch_code) > 50) $errors[] = 'Pickup branch code is required and must not exceed 50 characters.';
    if ($pickupToBranchCode === '' || mb_strlen($pickupToBranchCode) > 50) $errors[] = 'Delivery branch code is required and must not exceed 50 characters.';
    if ($pickup_from_branch_code !== '' && strcasecmp($pickup_from_branch_code, $pickupToBranchCode) === 0) $errors[] = 'Pickup and delivery branch codes must be different.';

    if ($contact_person_name === '' || mb_strlen($contact_person_name) > 150) $errors[] = 'Pickup contact person name is required and must not exceed 150 characters.';
    if ($contact_details === '' || mb_strlen($contact_details) > 150) $errors[] = 'Pickup contact details are required and must not exceed 150 characters.';
    if ($contact_email_id === '' || !filter_var($contact_email_id, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid pickup contact email address is required.';
    if ($contact_person_name_to === '' || mb_strlen($contact_person_name_to) > 150) $errors[] = 'Delivery contact person name is required and must not exceed 150 characters.';
    if ($contact_details_to === '' || mb_strlen($contact_details_to) > 150) $errors[] = 'Delivery contact details are required and must not exceed 150 characters.';
    if ($contact_email_id_to === '' || !filter_var($contact_email_id_to, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid delivery contact email address is required.';

    if (!$asset_type || $asset_type < 1) $errors[] = 'Please select a valid asset type.';
    if ($asset_quantity === false || $asset_quantity < 1 || $asset_quantity > 99999) $errors[] = 'Quantity must be a whole number between 1 and 99,999.';
    if ($asset_sr_no === '' || mb_strlen($asset_sr_no) > 255) $errors[] = 'Asset Serial No is required and must not exceed 255 characters.';
    if ($cost_code !== '' && mb_strlen($cost_code) > 100) $errors[] = 'Cost Code must not exceed 100 characters.';
    if ($asset_value_raw !== '' && (!is_numeric($asset_value_raw) || (float)$asset_value_raw < 0 || (float)$asset_value_raw > 9999999999.99)) $errors[] = 'Asset Value must be a valid non-negative amount.';
    if (!in_array($priority_type, $allowedPriorities, true)) $errors[] = 'Please select a valid priority level.';

    $customer = null;
    $fromBranch = null;
    $toBranch = null;

    if (!$errors) {
        $customer = fetch_one_assoc(
            $conn,
            "SELECT id, customer_name FROM customer_master WHERE id=? AND isactive='1' AND isdeleted='0' LIMIT 1",
            'i',
            array($cust_id)
        );
        if (!$customer) {
            $errors[] = 'The selected customer is invalid or inactive.';
        }
    }

    if (!$errors) {
        $fromBranch = fetch_one_assoc(
            $conn,
            "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
            'is',
            array($cust_id, $pickup_from_branch_code)
        );
        if (!$fromBranch) {
            $errors[] = 'Pickup branch code was not found for the selected customer.';
        }

        $toBranch = fetch_one_assoc(
            $conn,
            "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
            'is',
            array($cust_id, $pickupToBranchCode)
        );
        if (!$toBranch) {
            $errors[] = 'Delivery branch code was not found for the selected customer.';
        }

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
        $assetRow = fetch_one_assoc(
            $conn,
            "SELECT id FROM asset_type_master WHERE id=? AND isactive='1' LIMIT 1",
            'i',
            array($asset_type)
        );
        if (!$assetRow) {
            $errors[] = 'The selected asset type is invalid or inactive.';
        }
    }

    if (!$errors) {
        $movement_category = ((string)$fromBranch['city_id'] === (string)$toBranch['city_id'])
            ? 'Within city'
            : (((string)$fromBranch['state_id'] === (string)$toBranch['state_id']) ? 'Within state' : 'Rest of India');

        if ((string)$fromBranch['branch_type'] === 'Zone') {
            $movement_type = 'Forward';
        } elseif ((string)$toBranch['branch_type'] === 'Zone') {
            $movement_type = 'Reverse';
        } else {
            $movement_type = 'Out to Out';
        }

        $location_ft = trim((string)$fromBranch['grade_name']) . ' to ' . trim((string)$toBranch['grade_name']);
        $asset_value = ($asset_value_raw === '') ? null : number_format((float)$asset_value_raw, 2, '.', '');
        $updatedAt = date('Y-m-d H:i:s');

        try {
            mysqli_begin_transaction($conn);

            $data = array(
                'initate_date' => $initiate_date,
                'initiate_time' => $initiate_time,
                'customer_call_id' => $customer_call_id,
                'movement_type' => $movement_type,
                'movement_category' => $movement_category,
                'location_f_and_t' => $location_ft,
                'customer_id' => (int)$cust_id,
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

                'assets_type' => (int)$asset_type,
                'sub_asset_type' => $asset_subcategory,
                'asset_qty' => (int)$asset_quantity,
                'asset_sr_no' => $asset_sr_no,
                'contact_person_name' => $contact_person_name,
                'contact_details' => $contact_details,
                'contact_email_id' => $contact_email_id,
                'contact_person_name_to' => $contact_person_name_to,
                'contact_details_to' => $contact_details_to,
                'contact_email_id_to' => $contact_email_id_to,
                'cost_code' => $cost_code,
                'asset_value' => $asset_value,
                'priority_type' => $priority_type
            );

            $setParts = array();
            foreach (array_keys($data) as $column) {
                $setParts[] = "`{$column}`=?";
            }

            $sql = "UPDATE {$tblName} SET " . implode(', ', $setParts) . " WHERE id=?";
            $stmt = mysqli_prepare($conn, $sql);

            $types = '';
            $values = array_values($data);
            foreach ($values as $value) {
                if (is_int($value)) $types .= 'i';
                elseif (is_float($value)) $types .= 'd';
                else $types .= 's';
            }
            $types .= 'i';
            $values[] = $id;

            bind_dynamic_params($stmt, $types, $values);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            /* Add an audit trail without changing the movement status. */
            $status = isset($currentRow['current_status']) ? (string)$currentRow['current_status'] : '';
            $statusDate = isset($currentRow['current_status_date']) && $currentRow['current_status_date'] !== ''
                ? (string)$currentRow['current_status_date']
                : $updatedAt;
            $remark = 'Movement entry details updated';
            $vendorId = isset($currentRow['vendor_id']) ? (string)$currentRow['vendor_id'] : '';
            $addedBy = (string)$employee_id;

            $trailSql = "INSERT INTO tbl_status_trails
                (movement_id, awb_no, old_status, new_status, old_status_date, remark, vendor_id, added_by, added_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $trailStmt = mysqli_prepare($conn, $trailSql);
            mysqli_stmt_bind_param(
                $trailStmt,
                'issssssss',
                $id,
                $awb_no,
                $status,
                $status,
                $statusDate,
                $remark,
                $vendorId,
                $addedBy,
                $updatedAt
            );
            mysqli_stmt_execute($trailStmt);
            mysqli_stmt_close($trailStmt);

            mysqli_commit($conn);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['msg'] = 'Movement Entry updated successfully.';
            header('Location: list_movements.php');
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log('Edit movement error: ' . $e->getMessage());
            $errors[] = 'The movement could not be updated. Database error: ' . $e->getMessage();
        }
    }

    /* Keep submitted values on validation/database errors. */
    $form = array_merge($form, array(
        'cust_id' => $cust_id,
        'customer_call_id' => $customer_call_id,
        'initate_date' => $initiate_date,
        'initiate_time' => $initiate_time,
        'inititated_by' => $inititated_by,
        'initiated_email_id' => $initiated_email_id,
        'pickupBranchCode' => $pickup_from_branch_code,
        'pickupToBranchCode' => $pickupToBranchCode,
        'contact_person_name' => $contact_person_name,
        'contact_details' => $contact_details,
        'contact_email_id' => $contact_email_id,
        'contact_person_name_to' => $contact_person_name_to,
        'contact_details_to' => $contact_details_to,
        'contact_email_id_to' => $contact_email_id_to,
        'asset_type' => $asset_type,
        'asset_quantity' => $asset_quantity,
        'asset_sr_no' => $asset_sr_no,
        'asset_subcategory' => $asset_subcategory,
        'cost_code' => $cost_code,
        'asset_value' => $asset_value_raw,
        'priority_level' => $priority_type,
        'awb_no' => $awb_no,
        'pickup_ref_no' => $pickup_ref_no
    ));
}

$pageheading = ' Edit Movement Entry';

/* Existing branch display information. */
$displayFromBranch = fetch_one_assoc(
    $conn,
    "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
    'is',
    array((int)$form['cust_id'], (string)$form['pickupBranchCode'])
);
$displayToBranch = fetch_one_assoc(
    $conn,
    "SELECT * FROM branch_master WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
    'is',
    array((int)$form['cust_id'], (string)$form['pickupToBranchCode'])
);

$fromVerified = $displayFromBranch && validate_branch_master_data($displayFromBranch, 'Pickup') === '';
$toVerified = $displayToBranch && validate_branch_master_data($displayToBranch, 'Delivery') === '';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Edit Movement Entry</title>
    <?php include "adminscripts.php"; ?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php"; ?>
<div class="content-wrapper">
    <div class="container-fluid">
        <?php
        $mainTitleLink = 'index.php';
        $mainTitle = 'Home';
        $subTitleLink = '';
        $subTitle = 'Edit Movement Entry';
        include "adminbreadcrumb.php";
        ?>

        <div class="card mb-3">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-6"><i class="fa fa-table"></i><?php echo h($pageheading); ?></div>
                    <div class="col-md-6" style="text-align:right"><i class="fa fa-table"></i> <a href="list_movements.php">List All Movements</a></div>
                </div>
            </div>

            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Please correct the following:</strong>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo h($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <form action="<?php echo h($_SERVER['PHP_SELF']); ?>" method="post" name="edit_movement_entry" id="edit_movement_entry" novalidate>
                        <input type="hidden" name="hiddenId" value="<?php echo (int)$id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_token']); ?>">

                        <table class="table" width="100%" cellspacing="0">
                            <tr>
                                <td>Customer Name</td>
                                <td>
                                    <?php
                                    $customerSql = "SELECT id, customer_name FROM customer_master WHERE isactive='1' AND isdeleted='0'";
                                    $customerParams = array();
                                    $customerTypes = '';
                                    if ($allowedClients) {
                                        $customerSql .= ' AND id IN (' . implode(',', array_fill(0, count($allowedClients), '?')) . ')';
                                        $customerParams = $allowedClients;
                                        $customerTypes = str_repeat('i', count($allowedClients));
                                    }
                                    $customerSql .= ' ORDER BY customer_name';
                                    $customerStmt = mysqli_prepare($conn, $customerSql);
                                    if ($customerTypes !== '') bind_dynamic_params($customerStmt, $customerTypes, $customerParams);
                                    mysqli_stmt_execute($customerStmt);
                                    $customerResult = mysqli_stmt_get_result($customerStmt);
                                    ?>
                                    <select name="cust_id" id="cust_id" class="form-control" required>
                                        <option value="">Select Customer</option>
                                        <?php while ($customerRow = mysqli_fetch_assoc($customerResult)): ?>
                                            <option value="<?php echo (int)$customerRow['id']; ?>" <?php echo ((int)$form['cust_id'] === (int)$customerRow['id']) ? 'selected' : ''; ?>><?php echo h($customerRow['customer_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                    <?php mysqli_stmt_close($customerStmt); ?>
                                </td>
                                <td>Customer Call ID</td>
                                <td><input type="text" name="customer_call_id" id="customer_call_id" maxlength="100" value="<?php echo h($form['customer_call_id']); ?>" class="form-control" required></td>
                            </tr>
                            <tr>
                                <td>Initiate Date</td>
                                <td><input type="date" name="initiate_date" id="initiate_date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo h($form['initate_date']); ?>" class="form-control" required></td>
                                <td>Initiate Time</td>
                                <td><input type="time" name="initiate_time" id="initiate_time" value="<?php echo h(substr((string)$form['initiate_time'], 0, 5)); ?>" class="form-control" required></td>
                            </tr>
                            <tr>
                                <td>Initiated By</td>
                                <td><input type="text" name="inititated_by" id="inititated_by" maxlength="150" value="<?php echo h($form['inititated_by']); ?>" class="form-control" required></td>
                                <td>Initiated Email ID</td>
                                <td><input type="email" name="initiated_email_id" id="initiated_email_id" maxlength="150" value="<?php echo h($form['initiated_email_id']); ?>" class="form-control"></td>
                            </tr>
                        </table>

                        <table class="table" width="100%" cellspacing="0" id="BrMaster_All">
                            <tr>
                                <td><strong>Pickup From Branch Code</strong></td>
                                <td><input type="text" name="pickupBranchCode" id="pickupBranchCode" maxlength="50" value="<?php echo h($form['pickupBranchCode']); ?>" class="form-control" required></td>
                                <td><input type="button" value="Search" onclick="getFromBranch();" class="form-control" style="width:150px;background-color:#999b88;color:#fff;"></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="4">
                                    <div id="divFromBranchDetails" style="display:block">
                                        <input type="hidden" id="from_branch_verified" value="<?php echo $fromVerified ? '1' : '0'; ?>">
                                        <div class="row">
                                            <div class="col-md-2"><strong>Branch:</strong><br><?php echo h($displayFromBranch ? $displayFromBranch['branch_name'] : $form['pickup_from_branch_name']); ?></div>
                                            <div class="col-md-4"><strong>Address:</strong><br><?php echo h($displayFromBranch ? $displayFromBranch['branch_address'] : $form['pickup_from_branch_address']); ?></div>
                                            <div class="col-md-2"><strong>GST:</strong><br><?php echo h($displayFromBranch ? $displayFromBranch['gst_no'] : $form['from_branch_gstno']); ?></div>
                                            <div class="col-md-2"><strong>PIN:</strong><br><?php echo h($displayFromBranch ? $displayFromBranch['pin_code'] : $form['from_branch_pincode']); ?></div>
                                            <div class="col-md-2"><strong>Zone/Grade:</strong><br><?php echo h($displayFromBranch ? ($displayFromBranch['region'] . ' / ' . $displayFromBranch['grade_name']) : ($form['from_branch_zone'] . ' / ' . $form['from_location_type'])); ?></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Contact Person Name</td>
                                <td><input type="text" name="contact_person_name" id="contact_person_name" maxlength="150" value="<?php echo h($form['contact_person_name']); ?>" class="form-control" required></td>
                                <td>Contact Details</td>
                                <td><input type="text" name="contact_details" id="contact_details" maxlength="150" value="<?php echo h($form['contact_details']); ?>" class="form-control" required></td>
                            </tr>
                            <tr>
                                <td>Contact Email ID</td>
                                <td><input type="email" name="contact_email_id" id="contact_email_id" maxlength="150" value="<?php echo h($form['contact_email_id']); ?>" class="form-control" required></td>
                                <td colspan="2"></td>
                            </tr>

                            <tr>
                                <td><strong>Delivery To Branch Code</strong></td>
                                <td><input type="text" name="pickupToBranchCode" id="pickupToBranchCode" maxlength="50" value="<?php echo h($form['pickupToBranchCode']); ?>" class="form-control" required></td>
                                <td><input type="button" value="Search" onclick="getToBranch();" class="form-control" style="width:150px;background-color:#999b88;color:#fff;"></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="4">
                                    <div id="divToBranchDetails" style="display:block">
                                        <input type="hidden" id="to_branch_verified" value="<?php echo $toVerified ? '1' : '0'; ?>">
                                        <div class="row">
                                            <div class="col-md-2"><strong>Branch:</strong><br><?php echo h($displayToBranch ? $displayToBranch['branch_name'] : $form['to_branch_name']); ?></div>
                                            <div class="col-md-4"><strong>Address:</strong><br><?php echo h($displayToBranch ? $displayToBranch['branch_address'] : $form['to_branch_delivery_address']); ?></div>
                                            <div class="col-md-2"><strong>GST:</strong><br><?php echo h($displayToBranch ? $displayToBranch['gst_no'] : $form['to_branch_gst_no']); ?></div>
                                            <div class="col-md-2"><strong>PIN:</strong><br><?php echo h($displayToBranch ? $displayToBranch['pin_code'] : $form['to_branch_pincode']); ?></div>
                                            <div class="col-md-2"><strong>Zone/Grade:</strong><br><?php echo h($displayToBranch ? ($displayToBranch['region'] . ' / ' . $displayToBranch['grade_name']) : ($form['to_branch_zone'] . ' / ' . $form['to_location_type'])); ?></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Contact Person Name</td>
                                <td><input type="text" name="contact_person_name_to" id="contact_person_name_to" maxlength="150" value="<?php echo h($form['contact_person_name_to']); ?>" class="form-control" required></td>
                                <td>Contact Details</td>
                                <td><input type="text" name="contact_details_to" id="contact_details_to" maxlength="150" value="<?php echo h($form['contact_details_to']); ?>" class="form-control" required></td>
                            </tr>
                            <tr>
                                <td>Contact Email ID</td>
                                <td><input type="email" name="contact_email_id_to" id="contact_email_id_to" maxlength="150" value="<?php echo h($form['contact_email_id_to']); ?>" class="form-control" required></td>
                                <td colspan="2"></td>
                            </tr>
                        </table>

                        <table class="table" width="100%" cellspacing="0">
                            <tr>
                                <td>Select Assets Type</td>
                                <td>
                                    <?php
                                    $assetResult = mysqli_query($conn, "SELECT id, asset_name FROM asset_type_master WHERE isactive='1' ORDER BY asset_name");
                                    ?>
                                    <select name="asset_type" id="asset_type" class="form-control" required onchange="fetchSubAssets(this.value)">
                                        <option value="">Select Asset Type</option>
                                        <?php while ($assetRow = mysqli_fetch_assoc($assetResult)): ?>
                                            <option value="<?php echo (int)$assetRow['id']; ?>" <?php echo ((int)$form['asset_type'] === (int)$assetRow['id']) ? 'selected' : ''; ?>><?php echo h($assetRow['asset_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </td>
                                <td>Asset Sub Category</td>
                                <td>
                                    <div id="sub_asset_container" style="max-height:150px;overflow-y:auto;border:1px solid #ced4da;padding:10px;border-radius:4px;">
                                        <input type="text" name="asset_subcategory" class="form-control" value="<?php echo h($form['asset_subcategory']); ?>" placeholder="Enter or select sub category">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Qty</td>
                                <td><input type="number" name="asset_quantity" id="asset_quantity" min="1" max="99999" step="1" value="<?php echo h($form['asset_quantity']); ?>" class="form-control" required></td>
                                <td>Asset SR No</td>
                                <td><input type="text" name="asset_sr_no" id="asset_sr_no" maxlength="255" value="<?php echo h($form['asset_sr_no']); ?>" class="form-control" required></td>
                            </tr>
                            <tr>
                                <td>AWB No</td>
                                <td><input type="text" name="awb_no" id="awb_no" maxlength="100" value="<?php echo h($form['awb_no']); ?>" class="form-control" readonly></td>
                                <td>Pickup Id Ref No</td>
                                <td><input type="text" name="pickup_ref_no" id="pickup_ref_no" maxlength="100" value="<?php echo h($form['pickup_ref_no']); ?>" class="form-control" readonly></td>
                            </tr>
                            <tr>
                                <td>Cost Code</td>
                                <td><input type="text" name="cost_code" id="cost_code" maxlength="100" value="<?php echo h($form['cost_code']); ?>" class="form-control"></td>
                                <td>Asset Value</td>
                                <td><input type="number" name="asset_value" id="asset_value" min="0" max="9999999999.99" step="0.01" value="<?php echo h($form['asset_value']); ?>" class="form-control"></td>
                            </tr>
                            <tr>
                                <td>Priority Level</td>
                                <td>
                                    <select name="priority_level" id="priority_level" class="form-control" required>
                                        <option value="">Select Priority Level</option>
                                        <?php foreach (array('Regular', 'Priority', 'Express', 'Critical', 'Escalated') as $priority): ?>
                                            <option value="<?php echo h($priority); ?>" <?php echo ((string)$form['priority_level'] === $priority) ? 'selected' : ''; ?>><?php echo h($priority); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    <input type="submit" name="submit" id="submitBtn" value="Update" class="btn btn-primary">
                                    <input type="reset" name="reset" value="Reset" class="btn btn-secondary">
                                </td>
                            </tr>
                        </table>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include "adminfooter.php"; ?>
    <a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
    <?php include "logoutpopup.php"; ?>
    <?php include "bottomscript.php"; ?>
</div>

<script>
function getFromBranch() {
    var custId = $('#cust_id').val();
    var branchCode = $('#pickupBranchCode').val().trim();
    if (!custId) { alert('Please select customer name.'); return false; }
    if (!branchCode) { alert('Please enter pickup branch code.'); return false; }

    var formData = new FormData();
    formData.append('brnchid', branchCode);
    formData.append('cust_id', custId);
    formData.append('q', 'getFromBranch');

    $.ajax({
        url: 'dataapi.php',
        type: 'post',
        data: formData,
        cache: false,
        contentType: false,
        processData: false,
        success: function (data) {
            $('#divFromBranchDetails').html(data).show();
        },
        error: function () {
            alert('Unable to load pickup branch details.');
        }
    });
}

function getToBranch() {
    var custId = $('#cust_id').val();
    var branchCode = $('#pickupToBranchCode').val().trim();
    if (!custId) { alert('Please select customer name.'); return false; }
    if (!branchCode) { alert('Please enter delivery branch code.'); return false; }

    var formData = new FormData();
    formData.append('brnchid', branchCode);
    formData.append('cust_id', custId);
    formData.append('q', 'getToBranch');

    $.ajax({
        url: 'dataapi.php',
        type: 'post',
        data: formData,
        cache: false,
        contentType: false,
        processData: false,
        success: function (data) {
            $('#divToBranchDetails').html(data).show();
        },
        error: function () {
            alert('Unable to load delivery branch details.');
        }
    });
}

function fetchSubAssets(assetId) {
    if (!assetId) {
        $('#sub_asset_container').html('<small class="text-muted">Select an asset type first</small>');
        return;
    }

    $.ajax({
        type: 'post',
        url: 'dataapi.php',
        data: { q: 'get_sub_assets', asset_id: assetId },
        success: function (response) {
            $('#sub_asset_container').html(response);
        },
        error: function () {
            alert('Unable to load asset subcategories.');
        }
    });
}

(function () {
    'use strict';
    var form = document.getElementById('edit_movement_entry');
    if (!form) return;

    function clearBranchVerification(type) {
        var box = document.getElementById(type === 'from' ? 'divFromBranchDetails' : 'divToBranchDetails');
        if (box) {
            box.innerHTML = '';
            box.style.display = 'none';
        }
    }

    document.getElementById('pickupBranchCode').addEventListener('input', function () { clearBranchVerification('from'); });
    document.getElementById('pickupToBranchCode').addEventListener('input', function () { clearBranchVerification('to'); });
    document.getElementById('cust_id').addEventListener('change', function () {
        clearBranchVerification('from');
        clearBranchVerification('to');
    });

    form.addEventListener('submit', function (event) {
        var errors = [];
        var fromCode = document.getElementById('pickupBranchCode').value.trim();
        var toCode = document.getElementById('pickupToBranchCode').value.trim();
        var quantity = Number(document.getElementById('asset_quantity').value);
        var fromVerified = document.getElementById('from_branch_verified');
        var toVerified = document.getElementById('to_branch_verified');

        if (!form.checkValidity()) errors.push('Please fill all mandatory fields in the correct format.');
        if (!fromVerified || fromVerified.value !== '1') errors.push('Search and verify a valid pickup branch with complete master data.');
        if (!toVerified || toVerified.value !== '1') errors.push('Search and verify a valid delivery branch with complete master data.');
        if (fromCode && toCode && fromCode.toLowerCase() === toCode.toLowerCase()) errors.push('Pickup and delivery branch codes must be different.');
        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99999) errors.push('Quantity must be a whole number between 1 and 99,999.');

        if (errors.length) {
            event.preventDefault();
            event.stopPropagation();
            alert(errors.join('\n'));
        } else {
            var button = document.getElementById('submitBtn');
            if (button) {
                button.disabled = true;
                button.value = 'Updating...';
            }
        }

        form.classList.add('was-validated');
    }, false);
})();
</script>
</body>
</html>

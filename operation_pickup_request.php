<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Use Indian Standard Time for all PHP-generated dates/timestamps.
date_default_timezone_set('Asia/Kolkata');

$loginid      = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : '';
$itype        = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id  = isset($_SESSION['employee_id']) ? (string)$_SESSION['employee_id'] : '';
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

$pageheading = ' Pickup Request';
$errors = array();
$success = '';

function pr_post($key, $default='') {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function pr_bind_dynamic_params($stmt, $types, &$values) {
    $params = array($types);
    foreach ($values as $key => &$value) {
        $params[] = &$value;
    }
    return call_user_func_array(array($stmt, 'bind_param'), $params);
}

function pr_fetch_all($conn, $sql, $types='', $params=array()) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) throw new Exception(mysqli_error($conn));

    if ($types !== '') {
        $values = $params;
        pr_bind_dynamic_params($stmt, $types, $values);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = array();
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
    return $rows;
}

function pr_fetch_one($conn, $sql, $types='', $params=array()) {
    $rows = pr_fetch_all($conn, $sql, $types, $params);
    return $rows ? $rows[0] : null;
}

function pr_exec($conn, $sql, $types='', $params=array()) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) throw new Exception(mysqli_error($conn));

    if ($types !== '') {
        $values = $params;
        pr_bind_dynamic_params($stmt, $types, $values);
    }

    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}

function pr_table_exists($conn, $table) {
    $row = pr_fetch_one(
        $conn,
        "SELECT COUNT(*) AS c
         FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?",
        's',
        array($table)
    );
    return $row && (int)$row['c'] > 0;
}

function pr_generate_request_id($conn) {
    $prefix = 'EWE/PR/' . date('Ym') . '/';

    $row = pr_fetch_one(
        $conn,
        "SELECT request_id
         FROM operation_pickup_request
         WHERE request_id LIKE ?
         ORDER BY id DESC
         LIMIT 1",
        's',
        array($prefix . '%')
    );

    $seq = 1;
    if ($row && !empty($row['request_id'])) {
        $parts = explode('/', $row['request_id']);
        $last = end($parts);
        if (ctype_digit((string)$last)) {
            $seq = (int)$last + 1;
        }
    }

    return $prefix . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
}

function pr_get_branch($conn, $customer_id, $branch_code) {
    return pr_fetch_one(
        $conn,
        "SELECT *
         FROM branch_master
         WHERE customer_id = ?
           AND branch_code = ?
           AND isdeleted = '0'
         LIMIT 1",
        'is',
        array((int)$customer_id, $branch_code)
    );
}

/* ---------------------------------------------------------
   Check module tables
--------------------------------------------------------- */
$moduleTablesOk = true;

foreach (array(
    'operation_pickup_request',
    'operation_pickup_request_items',
    'operation_field_assistant_master',
    'operation_status_trails'
) as $table) {
    if (!pr_table_exists($conn, $table)) {
        $errors[] = 'Required table ' . $table . ' is missing. Please run operation_pickup_request_tables.sql.';
        $moduleTablesOk = false;
    }
}

/* ---------------------------------------------------------
   Search Customer + Branch for Movement Received
--------------------------------------------------------- */
$search_customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$search_branch_code = isset($_GET['branch_code']) ? trim((string)$_GET['branch_code']) : '';

$branch_info = null;
$movement_rows = array();

if ($moduleTablesOk && $search_customer_id > 0 && $search_branch_code !== '') {
    try {
        $branch_info = pr_get_branch($conn, $search_customer_id, $search_branch_code);

        if (!$branch_info) {
            $errors[] = 'Branch Code was not found for the selected customer.';
        } else {
            $movement_rows = pr_fetch_all(
                $conn,
                "SELECT
                    m.assets_type,
                    atm.asset_name,
                    GROUP_CONCAT(DISTINCT NULLIF(TRIM(m.sub_asset_type), '') ORDER BY m.sub_asset_type SEPARATOR ', ') AS sub_asset_types,
                    SUM(COALESCE(m.asset_qty,0)) AS total_qty,
                    GROUP_CONCAT(DISTINCT NULLIF(TRIM(m.asset_sr_no), '') ORDER BY m.asset_sr_no SEPARATOR ', ') AS asset_serial_numbers,
                    GROUP_CONCAT(m.id ORDER BY m.id SEPARATOR ',') AS movement_ids
                 FROM tbl_movement_details m
                 LEFT JOIN asset_type_master atm ON atm.id = m.assets_type
                 WHERE m.customer_id = ?
                   AND m.pickup_from_branch_code = ?
                   AND m.current_status IN ('Movement Received','Aligned vendor For pickup')
                   AND LOWER(TRIM(COALESCE(m.operation_status,''))) IN ('','movement received','aligned vendor for pickup')
                 GROUP BY m.assets_type, atm.asset_name
                 ORDER BY atm.asset_name ASC",
                'is',
                array($search_customer_id, $search_branch_code)
            );
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

/* ---------------------------------------------------------
   Save Pickup Request
--------------------------------------------------------- */
if ($moduleTablesOk && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_request'])) {
    try {
        $csrf = pr_post('csrf_token');
        if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            throw new Exception('Invalid or expired form request. Please refresh the page and try again.');
        }

        $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
        $branch_code = pr_post('branch_code');
        $request_remarks = pr_post('request_remarks');
        if (preg_match('/^.{0,500}$/us', $request_remarks) !== 1) {
            throw new Exception('Request remarks must not exceed 500 characters.');
        }

        if (!$customer_id || $customer_id < 1) {
            $errors[] = 'Please select a valid customer.';
        }

        if ($branch_code === '') {
            $errors[] = 'Branch Code is required.';
        }

        $customer = null;
        $branch = null;

        if (!$errors) {
            $customer = pr_fetch_one(
                $conn,
                "SELECT id, customer_name
                 FROM customer_master
                 WHERE id = ?
                   AND isactive = '1'
                   AND isdeleted = '0'
                 LIMIT 1",
                'i',
                array($customer_id)
            );

            if (!$customer) {
                $errors[] = 'Selected customer is invalid or inactive.';
            }
        }

        if (!$errors) {
            $branch = pr_get_branch($conn, $customer_id, $branch_code);

            if (!$branch) {
                $errors[] = 'Branch Code was not found for selected customer.';
            }
        }

        $items = array();

        /* Movement based items */
        $movement_ids = isset($_POST['movement_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', (array)$_POST['movement_ids']))))
            : array();

        if (!$errors && $movement_ids) {
            foreach ($movement_ids as $movement_id) {
                $movement = pr_fetch_one(
                    $conn,
                    "SELECT
                        m.id,
                        m.awb_no,
                        m.assets_type,
                        atm.asset_name,
                        m.asset_qty,
                        m.asset_sr_no
                     FROM tbl_movement_details m
                     LEFT JOIN asset_type_master atm
                        ON atm.id = m.assets_type
                     WHERE m.id = ?
                       AND m.customer_id = ?
                       AND m.pickup_from_branch_code = ?
                       AND m.current_status in ('Movement Received','Aligned vendor For pickup')
                     LIMIT 1",
                    'iis',
                    array($movement_id, $customer_id, $branch_code)
                );

                if (!$movement) {
                    $errors[] = 'One of the selected movement records is no longer available.';
                    break;
                }

                $items[] = array(
                    'source_type' => 'MOVEMENT',
                    'movement_id' => (int)$movement['id'],
                    'awb_no' => $movement['awb_no'] === null ? null : (string)$movement['awb_no'],
                    'asset_type_id' => (int)$movement['assets_type'],
                    'asset_name' => (string)$movement['asset_name'],
                    'asset_qty' => (int)$movement['asset_qty'],
                    'asset_serial_no' => (string)$movement['asset_sr_no']
                );
            }
        }

        /* Manual items */
        $manual_asset_types = isset($_POST['manual_asset_type_id'])
            ? (array)$_POST['manual_asset_type_id']
            : array();

        $manual_asset_qtys = isset($_POST['manual_asset_qty'])
            ? (array)$_POST['manual_asset_qty']
            : array();

        $manual_serials = isset($_POST['manual_asset_serial_no'])
            ? (array)$_POST['manual_asset_serial_no']
            : array();

        if (!$errors) {
            foreach ($manual_asset_types as $index => $asset_type_id) {
                $asset_type_id = (int)$asset_type_id;
                $qty = isset($manual_asset_qtys[$index]) ? (int)$manual_asset_qtys[$index] : 0;
                $serial = isset($manual_serials[$index]) ? trim((string)$manual_serials[$index]) : '';

                if ($asset_type_id < 1 && $qty < 1 && $serial === '') {
                    continue;
                }

                if ($asset_type_id < 1) {
                    $errors[] = 'Please select Asset Type in manual row ' . ($index + 1) . '.';
                    continue;
                }

                if ($qty < 1 || $qty > 99999) {
                    $errors[] = 'Quantity must be between 1 and 99,999 in manual row ' . ($index + 1) . '.';
                    continue;
                }

                $asset = pr_fetch_one(
                    $conn,
                    "SELECT id, asset_name
                     FROM asset_type_master
                     WHERE id = ?
                       AND isactive = '1'
                     LIMIT 1",
                    'i',
                    array($asset_type_id)
                );

                if (!$asset) {
                    $errors[] = 'Invalid Asset Type in manual row ' . ($index + 1) . '.';
                    continue;
                }

                $items[] = array(
                    'source_type' => 'MANUAL',
                    'movement_id' => null,
                    'awb_no' => null,
                    'asset_type_id' => $asset_type_id,
                    'asset_name' => $asset['asset_name'],
                    'asset_qty' => $qty,
                    'asset_serial_no' => $serial
                );
            }
        }

        if (!$errors && !$items) {
            $errors[] = 'Select at least one Movement Received entry or add at least one manual asset.';
        }

        if (!$errors) {
            if (trim($employee_id) === '') throw new Exception('Employee session is missing. Please log in again.');
            mysqli_begin_transaction($conn);

            $request_id = pr_generate_request_id($conn);
            $created_by = $employee_id;
            $created_at_ist = date('Y-m-d H:i:s');

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO operation_pickup_request
                (
                    request_id,
                    customer_id,
                    customer_name,
                    branch_code,
                    branch_name,
                    branch_address,
                    request_status,
                    request_remarks,
                    created_by,
                    created_at
                )
                VALUES
                (?, ?, ?, ?, ?, ?, 'Open', ?, ?, ?)"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                'sisssssss',
                $request_id,
                $customer_id,
                $customer['customer_name'],
                $branch['branch_code'],
                $branch['branch_name'],
                $branch['branch_address'],
                $request_remarks,
                $created_by,
                $created_at_ist
            );

            mysqli_stmt_execute($stmt);
            $pickup_request_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $itemStmt = mysqli_prepare(
                $conn,
                "INSERT INTO operation_pickup_request_items
                (
                    pickup_request_id,
                    source_type,
                    movement_id,
                    awb_no,
                    asset_type_id,
                    asset_name,
                    asset_qty,
                    asset_serial_no,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$itemStmt) {
                throw new Exception(mysqli_error($conn));
            }

            foreach ($items as $item) {
                $source_type = $item['source_type'];
                $movement_id = $item['movement_id'];
                $awb_no = $item['awb_no'];
                $asset_type_id = $item['asset_type_id'];
                $asset_name = $item['asset_name'];
                $asset_qty = $item['asset_qty'];
                $asset_serial_no = $item['asset_serial_no'];

                $old_status = null;
                $old_date = null;
                $movement_source = null;
                if ($source_type === 'MOVEMENT') {
                    $movement = pr_fetch_one($conn,
                        "SELECT awb_no, operation_status, ops_status_datetime
                         FROM tbl_movement_details WHERE id=? AND customer_id=?
                         AND pickup_from_branch_code=?
                         AND current_status IN ('Movement Received','Aligned vendor For pickup') FOR UPDATE",
                        'iis', array($movement_id, $customer_id, $branch_code));
                    if (!$movement) throw new Exception('Movement '.$movement_id.' is no longer available.');
                    $awb_no = $movement['awb_no'];
                    $old_status = $movement['operation_status'];
                    $old_date = $movement['ops_status_datetime'];
                    if (!$old_date || substr($old_date,0,10)==='0000-00-00') $old_date=null;
                    if (!in_array(strtolower(trim((string)$old_status)), array('', 'movement received', 'aligned vendor for pickup'), true)) {
                        throw new Exception('Movement '.$movement_id.' already has operation status: '.$old_status.'.');
                    }
                    $movement_source = 'tbl_movement_details';
                }

                mysqli_stmt_bind_param(
                    $itemStmt,
                    'isisisiss',
                    $pickup_request_id,
                    $source_type,
                    $movement_id,
                    $awb_no,
                    $asset_type_id,
                    $asset_name,
                    $asset_qty,
                    $asset_serial_no,
                    $created_at_ist
                );

                mysqli_stmt_execute($itemStmt);
                $item_id = mysqli_insert_id($conn);
                $new_status = 'Pickup Request Created';
                if ($source_type === 'MOVEMENT') {
                    pr_exec($conn, "UPDATE tbl_movement_details SET operation_status=?, ops_status_by=?, ops_status_datetime=? WHERE id=?",
                        'sssi', array($new_status, $employee_id, $created_at_ist, $movement_id));
                }
                // Manual items have no base movement or AWB yet; reference the saved item.
                $trail_remark = $request_remarks;
                pr_exec($conn, "INSERT INTO operation_status_trails
                    (movement_id, awb_no, movement_source, operation_stage, action_type,
                     old_status, new_status, old_status_date, new_status_date,
                     reference_table, reference_id, remark, added_by, added_date, ip_address)
                    VALUES (?, ?, ?, 'Pickup Request', 'CREATE', ?, ?, ?, ?, 'operation_pickup_request_items', ?, ?, ?, ?, ?)",
                    'issssssissss', array($movement_id, (string)$awb_no, $movement_source,
                    $old_status, $new_status, $old_date, $created_at_ist, $item_id,
                    $trail_remark, $employee_id, $created_at_ist, $_SERVER['REMOTE_ADDR'] ?? null));
            }

            mysqli_stmt_close($itemStmt);

            mysqli_commit($conn);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['msg'] = 'Pickup Request created successfully. Request ID: ' . $request_id;

            header('Location: operation_pickup_request.php?created=1&request_id=' . urlencode($request_id));
            exit;
        }

    } catch (Throwable $e) {
        @mysqli_rollback($conn);
        $errors[] = $e->getMessage();
    }
}

/* ---------------------------------------------------------
   Page Data
--------------------------------------------------------- */
$customers = array();
$assetTypes = array();

if ($moduleTablesOk) {
    $customers = pr_fetch_all(
        $conn,
        "SELECT id, customer_name
         FROM customer_master
         WHERE isactive = '1'
           AND isdeleted = '0'
           {$userclient}
         ORDER BY customer_name"
    );

    $assetTypes = pr_fetch_all(
        $conn,
        "SELECT id, asset_name
         FROM asset_type_master
         WHERE isactive = '1'
         ORDER BY asset_name"
    );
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

<title>Pickup Request</title>
<?php include "adminscripts.php";?>

<style>
.section-heading{
    background:#f1f3f5;
    padding:10px 12px;
    font-weight:600;
    border-left:4px solid #007bff;
    margin:10px 0 15px;
}
.small-note{
    color:#6c757d;
    font-size:12px;
}
.manual-row td{
    vertical-align:middle;
}
</style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php
$catid = isset($_REQUEST['catid']) ? $_REQUEST['catid'] : '';
?>

<?php include "leftpanel.php";?>

<div class="content-wrapper">
<div class="container-fluid">

<?php
$mainTitleLink = "index.php";
$mainTitle = "Home";
$subTitleLink = "";
$subTitle = "Pickup Request";
include "operation_breadcrumb.php";
?>

<div class="card mb-3">
<div class="card-header">
<div class="row">
<div class="col-md-6">
<i class="fa fa-table"></i><?php echo $pageheading; ?>
</div>
<div class="col-md-6" style="text-align:right">
<i class="fa fa-list"></i><a href="operation_pickup_request_list.php"> View Pickup Requests</a>
</div>
</div>
</div>

<div class="card-body">

<?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
<div class="alert alert-success">
<strong>Success!</strong>
Pickup Request created successfully.
<?php if (!empty($_GET['request_id'])): ?>
Request ID: <?php echo htmlspecialchars($_GET['request_id'], ENT_QUOTES, 'UTF-8'); ?>
<?php endif; ?>
</div>
<?php endif; ?>

<?php if (isset($_GET['assigned']) && $_GET['assigned'] === '1'): ?>
<div class="alert alert-success">
<strong>Success!</strong> Pickup Request assigned successfully.
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
<strong>Please correct the following:</strong>
<ul class="mb-0">
<?php foreach ($errors as $error): ?>
<li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>

<!-- ======================================================
     CREATE PICKUP REQUEST
====================================================== -->
<div class="section-heading">
<i class="fa fa-search"></i> Create Pickup Request
</div>

<form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
<table class="table" width="100%" cellspacing="0">

<tr>
<td width="18%">Customer Name</td>
<td width="32%">
<select name="customer_id" id="customer_id" class="form-control" required>
<option value="">Select Customer</option>
<?php foreach ($customers as $customer): ?>
<option value="<?php echo (int)$customer['id']; ?>"
<?php echo $search_customer_id === (int)$customer['id'] ? 'selected' : ''; ?>>
<?php echo htmlspecialchars($customer['customer_name'], ENT_QUOTES, 'UTF-8'); ?>
</option>
<?php endforeach; ?>
</select>
</td>

<td width="18%">Branch Code</td>
<td width="32%">
<input type="text"
       name="branch_code"
       id="branch_code"
       value="<?php echo htmlspecialchars($search_branch_code, ENT_QUOTES, 'UTF-8'); ?>"
       class="form-control"
       placeholder="Enter Pickup Branch Code"
       maxlength="100"
       required>
</td>
</tr>

<tr>
<td colspan="4">
<input type="submit" value="Search Movement Received" class="btn btn-primary">
</td>
</tr>

</table>
</form>

<?php if ($search_customer_id > 0 && $search_branch_code !== ''): ?>

<form method="post"
      action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>"
      id="pickup_request_form">

<input type="hidden" name="csrf_token"
       value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

<input type="hidden" name="customer_id"
       value="<?php echo (int)$search_customer_id; ?>">

<input type="hidden" name="branch_code"
       value="<?php echo htmlspecialchars($search_branch_code, ENT_QUOTES, 'UTF-8'); ?>">

<?php if ($branch_info): ?>
<table class="table table-bordered">
<tr>
<td width="18%"><strong>Branch Code</strong></td>
<td><?php echo htmlspecialchars($branch_info['branch_code'], ENT_QUOTES, 'UTF-8'); ?></td>
<td width="18%"><strong>Branch Name</strong></td>
<td><?php echo htmlspecialchars($branch_info['branch_name'], ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<tr>
<td><strong>Branch Address</strong></td>
<td colspan="3">
<?php echo htmlspecialchars($branch_info['branch_address'], ENT_QUOTES, 'UTF-8'); ?>
</td>
</tr>
</table>
<?php endif; ?>

<?php if ($movement_rows): ?>

<div class="section-heading">
<i class="fa fa-list"></i> Movement Received Entries
</div>

<div class="table-responsive">
<table class="table table-bordered table-hover" width="100%" cellspacing="0">
<thead><tr>
<th style="width:45px;"><input type="checkbox" id="selectAllMovements"></th>
<th>Asset Type</th><th>Sub Asset Type</th><th>Total Qty</th><th>Asset Serial No</th>
</tr></thead>
<tbody>
<?php foreach ($movement_rows as $movement): ?>
<tr>
<td><input type="checkbox" class="movement-group-checkbox" data-movement-ids="<?php echo htmlspecialchars($movement['movement_ids'], ENT_QUOTES, 'UTF-8'); ?>"></td>
<td><?php echo htmlspecialchars($movement['asset_name'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php $subAssets=trim((string)$movement['sub_asset_types']); echo $subAssets!==''?htmlspecialchars($subAssets,ENT_QUOTES,'UTF-8'):'-'; ?></td>
<td><?php echo (int)$movement['total_qty']; ?></td>
<td><?php $serials=trim((string)$movement['asset_serial_numbers']); echo $serials!==''?htmlspecialchars($serials,ENT_QUOTES,'UTF-8'):'-'; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<div id="selectedMovementIds"></div>

<?php else: ?>

<div class="alert alert-warning">
No movement entries found for the selected Customer and Branch with
<strong>Current Status = Movement Received</strong>.
Please add the asset details manually below.
</div>

<?php endif; ?>

<div class="section-heading">
<i class="fa fa-plus"></i>
Manual Asset Entry <?php echo $movement_rows ? '(Optional)' : ''; ?>
</div>

<div class="table-responsive">

<table class="table table-bordered" id="manualAssetTable">

<thead>
<tr>
<th style="width:35%;">Asset Type</th>
<th style="width:15%;">Quantity</th>
<th>Asset Serial No <span class="small-note">(Optional)</span></th>
<th style="width:70px;">Action</th>
</tr>
</thead>

<tbody id="manualAssetRows">

<tr class="manual-row">

<td>
<select name="manual_asset_type_id[]" class="form-control">
<option value="">Select Asset Type</option>
<?php foreach ($assetTypes as $asset): ?>
<option value="<?php echo (int)$asset['id']; ?>">
<?php echo htmlspecialchars($asset['asset_name'], ENT_QUOTES, 'UTF-8'); ?>
</option>
<?php endforeach; ?>
</select>
</td>

<td>
<input type="number"
       name="manual_asset_qty[]"
       class="form-control"
       min="1"
       max="99999">
</td>

<td>
<input type="text"
       name="manual_asset_serial_no[]"
       class="form-control"
       placeholder="Serial No if available">
</td>

<td style="text-align:center;">
<button type="button"
        class="btn btn-danger btn-sm removeManualRow"
        disabled>
<i class="fa fa-trash"></i>
</button>
</td>

</tr>

</tbody>

</table>

</div>

<input type="button"
       id="addManualRow"
       class="btn btn-secondary"
       value="+ Add Another Asset">

<br><br>

<table class="table">

<tr>
<td width="18%">Request Remarks</td>
<td>
<textarea name="request_remarks" maxlength="500"
          class="form-control"
          rows="3"></textarea>
</td>
</tr>

<tr>
<td colspan="2">
<input type="submit"
       name="save_request"
       value="Save Pickup Request"
       class="btn btn-primary">
</td>
</tr>

</table>

</form>

<?php endif; ?>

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

    var selectAll = document.getElementById('selectAllMovements');
    var selectedMovementIds = document.getElementById('selectedMovementIds');
    function syncMovementIds() {
        if (!selectedMovementIds) return;
        selectedMovementIds.innerHTML = '';
        var used = {};
        document.querySelectorAll('.movement-group-checkbox:checked').forEach(function (box) {
            (box.getAttribute('data-movement-ids') || '').split(',').forEach(function (id) {
                id=id.trim(); if(!id || used[id]) return; used[id]=true;
                var hidden=document.createElement('input'); hidden.type='hidden'; hidden.name='movement_ids[]'; hidden.value=id; selectedMovementIds.appendChild(hidden);
            });
        });
    }
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.movement-group-checkbox').forEach(function (box) { box.checked=selectAll.checked; });
            syncMovementIds();
        });
        document.querySelectorAll('.movement-group-checkbox').forEach(function (box) {
            box.addEventListener('change', function () {
                var boxes=document.querySelectorAll('.movement-group-checkbox');
                var checked=document.querySelectorAll('.movement-group-checkbox:checked');
                selectAll.checked=boxes.length>0 && boxes.length===checked.length;
                syncMovementIds();
            });
        });
    }

    var tbody = document.getElementById('manualAssetRows');
    var addBtn = document.getElementById('addManualRow');

    function refreshRemoveButtons() {
        if (!tbody) return;

        var rows = tbody.querySelectorAll('.manual-row');

        rows.forEach(function (row) {
            var btn = row.querySelector('.removeManualRow');

            if (btn) {
                btn.disabled = rows.length === 1;
            }
        });
    }

    if (tbody && addBtn) {

        addBtn.addEventListener('click', function () {
            var first = tbody.querySelector('.manual-row');
            var clone = first.cloneNode(true);

            clone.querySelectorAll('select,input,textarea').forEach(function (element) {
                if (element.tagName === 'SELECT') {
                    element.selectedIndex = 0;
                } else {
                    element.value = '';
                }
            });

            tbody.appendChild(clone);
            refreshRemoveButtons();
        });

        tbody.addEventListener('click', function (event) {
            var btn = event.target.closest('.removeManualRow');

            if (!btn) return;

            var rows = tbody.querySelectorAll('.manual-row');

            if (rows.length > 1) {
                btn.closest('.manual-row').remove();
                refreshRemoveButtons();
            }
        });

        refreshRemoveButtons();
    }
})();
</script>

</body>
</html>

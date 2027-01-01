<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$loginid     = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : '';
$itype       = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? $_SESSION['employee_id'] : '';

if ($itype === '3' || $itype === '5') {
    header('Location: index.php');
    exit;
}

$pageErrors = array();
$successMessage = '';

function normaliseCsvHeader($value)
{
    $value = preg_replace('/^\xEF\xBB\xBF/', '', (string)$value);
    $value = strtolower(trim($value));
    return preg_replace('/[\s\-]+/', '_', $value);
}

function addCsvError(&$errors, $row, $column, $message, $value = '')
{
    $errors[] = array(
        'row' => (int)$row,
        'column' => (string)$column,
        'value' => (string)$value,
        'message' => (string)$message
    );
}

function bindDynamicParams($stmt, $types, &$values)
{
    $params = array($types);
    foreach ($values as &$value) {
        $params[] = &$value;
    }
    return call_user_func_array(array($stmt, 'bind_param'), $params);
}

function fetchOneAssoc($conn, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        bindDynamicParams($stmt, $types, $params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function canonicalPriority($value)
{
    $allowed = array('Regular', 'Priority', 'Express', 'Critical', 'Escalated');
    foreach ($allowed as $item) {
        if (strcasecmp(trim((string)$value), $item) === 0) {
            return $item;
        }
    }
    return null;
}

function parseCsvDate($value)
{
    $value = trim((string)$value);
    foreach (array('d-m-Y', 'Y-m-d') as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);
        if ($date && $date->format($format) === $value) {
            return $date->format('Y-m-d');
        }
    }
    return null;
}

function parseCsvTime($value)
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    foreach (array('H:i:s', 'H:i') as $format) {
        $time = DateTime::createFromFormat('!' . $format, $value);
        if ($time && $time->format($format) === $value) {
            return $time->format('H:i:s');
        }
    }
    return null;
}

function validateBranchData(&$errors, $rowNumber, $columnLabel, $branchCode, $branch)
{
    $required = array(
        'branch_name' => 'Branch Name',
        'branch_address' => 'Branch Address',
        'state_id' => 'State',
        'city_id' => 'City',
        'gst_no' => 'GST Number',
        'pin_code' => 'PIN Code',
        'region' => 'Region/Zone',
        'grade_name' => 'Grade Name',
        'branch_type' => 'Branch Type'
    );

    foreach ($required as $field => $label) {
        $missing = !array_key_exists($field, $branch) || trim((string)$branch[$field]) === '';
        if (in_array($field, array('state_id', 'city_id'), true)) {
            $missing = $missing || (int)$branch[$field] < 1;
        }
        if ($missing) {
            addCsvError(
                $errors,
                $rowNumber,
                $columnLabel,
                "Branch '{$branchCode}' has missing/invalid {$label} in Branch Master.",
                $branchCode
            );
        }
    }
}

function getStartingMovementSequence($conn)
{
    $lastRow = fetchOneAssoc(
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
         FOR UPDATE"
    );

    $nextSequence = 1;
    if ($lastRow && !empty($lastRow['awb_no'])) {
        $lastEntry = trim((string)$lastRow['awb_no']);
        $position = strcspn($lastEntry, '0123456789');
        $actualDigit = substr($lastEntry, $position + 4);

        if ($actualDigit !== '' && ctype_digit($actualDigit)) {
            $nextSequence = (int)$actualDigit + 1;
        }
    }

    return $nextSequence;
}

function generateMovementReferences($conn, $clientCode, &$nextSequence)
{
    $clientCode = trim((string)$clientCode);
    if ($clientCode === '') {
        throw new Exception('Client code is missing in Customer Master.');
    }

    $monthYear = date('m') . date('y');
    $attempts = 0;

    while (true) {
        if ($nextSequence > 99999 || $attempts > 99999) {
            throw new Exception('Unable to generate a unique AWB and Pickup Reference. Sequence limit reached.');
        }

        $sequenceText = str_pad((string)$nextSequence, 4, '0', STR_PAD_LEFT);
        $awbNo = $clientCode . $monthYear . $sequenceText;
        $pickupRef = 'EWE' . $monthYear . $sequenceText;

        $duplicate = fetchOneAssoc(
            $conn,
            "SELECT id FROM tbl_movement_details
             WHERE awb_no = ? OR pickup_id_ref_no = ? LIMIT 1",
            'ss',
            array($awbNo, $pickupRef)
        );

        $nextSequence++;
        $attempts++;

        if (!$duplicate) {
            return array($awbNo, $pickupRef);
        }
    }
}

function insertAssociativeRow($conn, $table, $data)
{
    $columns = array_keys($data);
    $values = array_values($data);
    $types = '';

    foreach ($values as $value) {
        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
    }

    $sql = "INSERT INTO `{$table}` (`" . implode('`,`', $columns) . "`) VALUES (" .
        implode(',', array_fill(0, count($columns), '?')) . ")";

    $stmt = mysqli_prepare($conn, $sql);
    bindDynamicParams($stmt, $types, $values);
    mysqli_stmt_execute($stmt);
    $insertId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $insertId;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_file'])) {
    $validatedRows = array();
    $file = null;
    $transactionStarted = false;

    try {
        if (!isset($_FILES['excel'])) {
            throw new Exception('Please select a CSV file.');
        }
        if ($_FILES['excel']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('CSV upload failed. Upload error code: ' . (int)$_FILES['excel']['error']);
        }
        if ((int)$_FILES['excel']['size'] <= 0) {
            throw new Exception('The uploaded CSV file is empty.');
        }
        if ((int)$_FILES['excel']['size'] > 10 * 1024 * 1024) {
            throw new Exception('CSV file is too large. Maximum allowed size is 10 MB.');
        }

        $extension = strtolower(pathinfo($_FILES['excel']['name'], PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            throw new Exception('Invalid file type. Please upload only a .csv file.');
        }

        $file = fopen($_FILES['excel']['tmp_name'], 'r');
        if ($file === false) {
            throw new Exception('Unable to open the uploaded CSV file.');
        }

        $expectedHeaders = array(
            'initiate_date', 'initiate_time', 'customer_call_id', 'customer_id',
            'initiated_by', 'initiated_email_id',
            'pickup_from_branch_code', 'to_branch_code', 'asset_type', 'sub_asset_type',
            'asset_qty', 'asset_sr_no', 'contact_person_name', 'contact_details',
            'contact_email_id', 'contact_person_name_to', 'contact_details_to',
            'contact_email_id_to', 'cost_code', 'asset_value', 'priority_type'
        );

        $header = fgetcsv($file, 0, ',');
        if ($header === false) {
            throw new Exception('The CSV file does not contain a header row.');
        }

        if (count($header) !== count($expectedHeaders)) {
            throw new Exception('CSV header must contain exactly ' . count($expectedHeaders) .
                ' columns; found ' . count($header) . '.');
        }

        foreach ($expectedHeaders as $index => $expected) {
            $actual = normaliseCsvHeader($header[$index]);
            if ($actual !== $expected) {
                addCsvError($pageErrors, 1, 'CSV Header ' . ($index + 1),
                    "Expected '{$expected}' but found '{$actual}'.", $header[$index]);
            }
        }

        if (!empty($pageErrors)) {
            throw new Exception('CSV header validation failed.');
        }

        $rowNumber = 1;
        $dataRowCount = 0;
        while (($csv = fgetcsv($file, 0, ',')) !== false) {
            $rowNumber++;
            $notBlank = array_filter($csv, function ($value) {
                return trim((string)$value) !== '';
            });
            if (empty($notBlank)) {
                continue;
            }
            $dataRowCount++;

            if (count($csv) !== count($expectedHeaders)) {
                addCsvError($pageErrors, $rowNumber, 'CSV Format',
                    'Expected ' . count($expectedHeaders) . ' columns but found ' . count($csv) . '.');
                continue;
            }

            $v = array_map(function ($item) { return trim((string)$item); }, $csv);
            list(
                $initiateDateRaw, $initiateTimeRaw, $customerCallId, $customerIdRaw,
                $initiatedBy, $initiatedEmail, $fromBranchCode, $toBranchCode,
                $assetTypeRaw, $subAssetType, $assetQtyRaw, $assetSrNo, $fromContactName,
                $fromContactDetails, $fromContactEmail, $toContactName, $toContactDetails,
                $toContactEmail, $costCode, $assetValueRaw, $priorityRaw
            ) = $v;

            $rowErrorStart = count($pageErrors);

            $initiateDate = parseCsvDate($initiateDateRaw);
            if ($initiateDate === null) {
                addCsvError($pageErrors, $rowNumber, 'Initiate Date',
                    'Enter a valid date in DD-MM-YYYY or YYYY-MM-DD format.', $initiateDateRaw);
            } elseif ($initiateDate > date('Y-m-d')) {
                addCsvError($pageErrors, $rowNumber, 'Initiate Date',
                    'Initiate date cannot be in the future.', $initiateDateRaw);
            }

            $initiateTime = parseCsvTime($initiateTimeRaw);
            if ($initiateTime === null) {
                addCsvError($pageErrors, $rowNumber, 'Initiate Time',
                    'Enter time in HH:MM or HH:MM:SS 24-hour format.', $initiateTimeRaw);
            }

            $requiredStrings = array(
                'Customer Call ID' => $customerCallId,
                'Initiated By' => $initiatedBy,
                'From Branch Code' => $fromBranchCode,
                'To Branch Code' => $toBranchCode,
                'Asset Type' => $assetTypeRaw,
                'Asset Serial No' => $assetSrNo,
                'From Contact Person Name' => $fromContactName,
                'From Contact Details' => $fromContactDetails,
                'From Contact Email ID' => $fromContactEmail,
                'To Contact Person Name' => $toContactName,
                'To Contact Details' => $toContactDetails,
                'To Contact Email ID' => $toContactEmail,
                'Priority Type' => $priorityRaw
            );
            foreach ($requiredStrings as $column => $value) {
                if ($value === '') {
                    addCsvError($pageErrors, $rowNumber, $column, 'Value is required.', $value);
                }
            }

            if ($fromBranchCode !== '' && $toBranchCode !== '' && strcasecmp($fromBranchCode, $toBranchCode) === 0) {
                addCsvError($pageErrors, $rowNumber, 'To Branch Code',
                    'Pickup and delivery branch codes must be different.', $toBranchCode);
            }

            if ($customerIdRaw === '' || !ctype_digit($customerIdRaw) || (int)$customerIdRaw < 1) {
                addCsvError($pageErrors, $rowNumber, 'Customer ID',
                    'A positive numeric Customer ID is required.', $customerIdRaw);
                $customerId = 0;
            } else {
                $customerId = (int)$customerIdRaw;
            }

            if ($assetQtyRaw === '' || !ctype_digit($assetQtyRaw) || (int)$assetQtyRaw < 1 || (int)$assetQtyRaw > 99999) {
                addCsvError($pageErrors, $rowNumber, 'Asset Quantity',
                    'Enter a whole number between 1 and 99,999.', $assetQtyRaw);
                $assetQty = 0;
            } else {
                $assetQty = (int)$assetQtyRaw;
            }

            if ($initiatedEmail !== '' && !filter_var($initiatedEmail, FILTER_VALIDATE_EMAIL)) {
                addCsvError($pageErrors, $rowNumber, 'Initiated Email ID', 'Invalid email address.', $initiatedEmail);
            }
            if ($fromContactEmail !== '' && !filter_var($fromContactEmail, FILTER_VALIDATE_EMAIL)) {
                addCsvError($pageErrors, $rowNumber, 'From Contact Email ID', 'Invalid email address.', $fromContactEmail);
            }
            if ($toContactEmail !== '' && !filter_var($toContactEmail, FILTER_VALIDATE_EMAIL)) {
                addCsvError($pageErrors, $rowNumber, 'To Contact Email ID', 'Invalid email address.', $toContactEmail);
            }

            if (mb_strlen($costCode) > 100) {
                addCsvError($pageErrors, $rowNumber, 'Cost Code', 'Maximum length is 100 characters.', $costCode);
            }

            $assetValue = null;
            if ($assetValueRaw !== '') {
                $normalisedAssetValue = str_replace(array(',', ' '), '', $assetValueRaw);
                if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $normalisedAssetValue) ||
                    (float)$normalisedAssetValue > 9999999999.99) {
                    addCsvError($pageErrors, $rowNumber, 'Asset Value',
                        'Enter a non-negative number with maximum two decimal places.', $assetValueRaw);
                } else {
                    $assetValue = (float)$normalisedAssetValue;
                }
            }

            $priorityType = canonicalPriority($priorityRaw);
            if ($priorityRaw !== '' && $priorityType === null) {
                addCsvError($pageErrors, $rowNumber, 'Priority Type',
                    'Allowed values: Regular, Priority, Express, Critical, Escalated.', $priorityRaw);
            }

            $customer = null;
            $fromBranch = null;
            $toBranch = null;
            $assetTypeId = 0;

            if ($customerId > 0) {
                $customer = fetchOneAssoc($conn,
                    "SELECT id, customer_name, client_code FROM customer_master
                     WHERE id=? AND isactive='1' AND isdeleted='0' LIMIT 1",
                    'i', array($customerId));
                if (!$customer) {
                    addCsvError($pageErrors, $rowNumber, 'Customer ID',
                        'Customer was not found or is inactive/deleted.', $customerIdRaw);
                } elseif (trim((string)$customer['client_code']) === '') {
                    addCsvError($pageErrors, $rowNumber, 'Customer ID',
                        'Client code is missing in Customer Master.', $customerIdRaw);
                }
            }

            if ($assetTypeRaw !== '') {
                if (ctype_digit($assetTypeRaw)) {
                    $asset = fetchOneAssoc($conn,
                        "SELECT id, asset_name FROM asset_type_master WHERE id=? AND isactive='1' LIMIT 1",
                        'i', array((int)$assetTypeRaw));
                } else {
                    $asset = fetchOneAssoc($conn,
                        "SELECT id, asset_name FROM asset_type_master
                         WHERE TRIM(LOWER(asset_name))=TRIM(LOWER(?)) AND isactive='1' LIMIT 1",
                        's', array($assetTypeRaw));
                }
                if (!$asset) {
                    addCsvError($pageErrors, $rowNumber, 'Asset Type',
                        'Asset Type ID/name was not found in active Asset Type Master.', $assetTypeRaw);
                } else {
                    $assetTypeId = (int)$asset['id'];
                }
            }

            if ($customerId > 0 && $fromBranchCode !== '') {
                $fromBranch = fetchOneAssoc($conn,
                    "SELECT branch_code, branch_name, branch_address, state_id, city_id, gst_no,
                            pin_code, region, grade_name, branch_type
                     FROM branch_master
                     WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
                    'is', array($customerId, $fromBranchCode));
                if (!$fromBranch) {
                    addCsvError($pageErrors, $rowNumber, 'From Branch Code',
                        'Branch was not found for the selected Customer ID.', $fromBranchCode);
                } else {
                    validateBranchData($pageErrors, $rowNumber, 'From Branch Code', $fromBranchCode, $fromBranch);
                }
            }

            if ($customerId > 0 && $toBranchCode !== '') {
                $toBranch = fetchOneAssoc($conn,
                    "SELECT branch_code, branch_name, branch_address, state_id, city_id, gst_no,
                            pin_code, region, grade_name, branch_type
                     FROM branch_master
                     WHERE customer_id=? AND branch_code=? AND isdeleted='0' LIMIT 1",
                    'is', array($customerId, $toBranchCode));
                if (!$toBranch) {
                    addCsvError($pageErrors, $rowNumber, 'To Branch Code',
                        'Branch was not found for the selected Customer ID.', $toBranchCode);
                } else {
                    validateBranchData($pageErrors, $rowNumber, 'To Branch Code', $toBranchCode, $toBranch);
                }
            }

            if (count($pageErrors) === $rowErrorStart && $customer && $fromBranch && $toBranch && $assetTypeId > 0) {
                $movementCategory = ((int)$fromBranch['city_id'] === (int)$toBranch['city_id'])
                    ? 'Within city'
                    : (((int)$fromBranch['state_id'] === (int)$toBranch['state_id'])
                        ? 'Within state' : 'Rest of India');

                // Exact same condition as the working single-entry page.
                if (strcasecmp(trim((string)$fromBranch['branch_type']), 'Zone') === 0) {
                    $movementType = 'Forward';
                } elseif (strcasecmp(trim((string)$toBranch['branch_type']), 'Zone') === 0) {
                    $movementType = 'Reverse';
                } else {
                    $movementType = 'Out to Out';
                }

                $validatedRows[] = array(
                    'csv_row_number' => $rowNumber,
                    'initate_date' => $initiateDate,
                    'initiate_time' => $initiateTime,
                    'client_code_for_awb' => trim((string)$customer['client_code']),
                    'customer_call_id' => $customerCallId,
                    'movement_type' => $movementType,
                    'movement_category' => $movementCategory,
                    'location_f_and_t' => trim($fromBranch['grade_name']) . ' to ' . trim($toBranch['grade_name']),
                    'customer_id' => (int)$customer['id'],
                    'customer_name' => $customer['customer_name'],
                    'inititated_by' => $initiatedBy,
                    'initiated_email_id' => $initiatedEmail,
                    'pickup_from_branch_code' => $fromBranchCode,
                    'pickup_from_branch_name' => $fromBranch['branch_name'],
                    'pickup_from_branch_address' => $fromBranch['branch_address'],
                    'pickup_from_branch_contact' => $fromContactDetails,
                    'from_branch_gstno' => $fromBranch['gst_no'],
                    'from_branch_city' => (int)$fromBranch['city_id'],
                    'from_branch_state' => (int)$fromBranch['state_id'],
                    'from_branch_pincode' => $fromBranch['pin_code'],
                    'from_branch_zone' => $fromBranch['region'],
                    'from_location_type' => $fromBranch['grade_name'],
                    'to_branch_code' => $toBranchCode,
                    'to_branch_name' => $toBranch['branch_name'],
                    'to_branch_delivery_address' => $toBranch['branch_address'],
                    'to_branch_contact_details' => $toContactDetails,
                    'to_branch_gst_no' => $toBranch['gst_no'],
                    'to_branch_city' => (int)$toBranch['city_id'],
                    'to_branch_state' => (int)$toBranch['state_id'],
                    'to_branch_pincode' => $toBranch['pin_code'],
                    'to_branch_zone' => $toBranch['region'],
                    'to_location_type' => $toBranch['grade_name'],
                    'assets_type' => (int)$assetTypeId,
                    'sub_asset_type' => $subAssetType,
                    'asset_qty' => (int)$assetQty,
                    'asset_sr_no' => $assetSrNo,
                    'contact_person_name' => $fromContactName,
                    'contact_details' => $fromContactDetails,
                    'contact_email_id' => $fromContactEmail,
                    'contact_person_name_to' => $toContactName,
                    'contact_details_to' => $toContactDetails,
                    'contact_email_id_to' => $toContactEmail,
                    'cost_code' => $costCode,
                    'asset_value' => $assetValue,
                    'priority_type' => $priorityType
                );
            }
        }

        fclose($file);
        $file = null;

        if ($dataRowCount === 0) {
            throw new Exception('The CSV file does not contain any data rows.');
        }

        // Nothing is inserted if even one validation error exists.
        if (!empty($pageErrors)) {
            throw new Exception('Validation failed. Correct all listed errors and upload the file again.');
        }

        if (count($validatedRows) !== $dataRowCount) {
            throw new Exception('Validation did not complete for every CSV row. No data was imported.');
        }

        mysqli_begin_transaction($conn);
        $transactionStarted = true;
        $createTime = date('Y-m-d H:i:s');
        $successCount = 0;
        $nextSequence = getStartingMovementSequence($conn);

        foreach ($validatedRows as $row) {
            $csvRowNumber = $row['csv_row_number'];
            $clientCode = $row['client_code_for_awb'];
            unset($row['csv_row_number'], $row['client_code_for_awb']);

            list($generatedAwbNo, $generatedPickupRef) = generateMovementReferences(
                $conn,
                $clientCode,
                $nextSequence
            );
            $row['awb_no'] = $generatedAwbNo;
            $row['pickup_id_ref_no'] = $generatedPickupRef;

            $row['current_status'] = 'Movement Received';
            $row['current_status_date'] = $createTime;
            $row['added_by_ewel_employee'] = $employee_id;
            $row['added_date_time'] = $createTime;
            $row['current_status_order'] = 1;

            try {
                $movementId = insertAssociativeRow($conn, 'tbl_movement_details', $row);

                $trail = array(
                    'movement_id' => (int)$movementId,
                    'awb_no' => $row['awb_no'],
                    'old_status' => '',
                    'new_status' => 'Movement Received',
                    'old_status_date' => $createTime,
                    'remark' => 'Bulk Import Entry Added',
                    'vendor_id' => '',
                    'added_by' => $employee_id,
                    'added_date' => $createTime
                );
                insertAssociativeRow($conn, 'tbl_status_trails', $trail);
                $successCount++;
            } catch (Throwable $rowException) {
                throw new Exception('CSV Row ' . $csvRowNumber . ': database save failed: ' . $rowException->getMessage());
            }
        }

        mysqli_commit($conn);
        $transactionStarted = false;
        $successMessage = 'Bulk import completed successfully. Total records inserted: ' . $successCount . '.';

    } catch (Throwable $e) {
        if (is_resource($file)) {
            fclose($file);
        }
        if ($transactionStarted) {
            mysqli_rollback($conn);
        }
        if (empty($pageErrors)) {
            $pageErrors[] = array('row' => 0, 'column' => 'Import', 'value' => '', 'message' => $e->getMessage());
        }
        error_log('Bulk movement import error: ' . $e->getMessage());
    }
}

$pageheading = ' Import Bulk Movement';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Upload Bulk Movement</title>
    <?php include "adminscripts.php"; ?>
    <style>
        .error-table td, .error-table th { vertical-align: top; font-size: 13px; }
        .error-value { max-width: 280px; overflow-wrap: anywhere; }
        .import-note { font-size: 13px; color: #555; }
    </style>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php"; ?>
<div class="content-wrapper">
    <div class="container-fluid">
        <?php
        $mainTitleLink = 'index.php';
        $mainTitle = 'Home';
        $subTitleLink = '';
        $subTitle = 'Import Data';
        include "adminbreadcrumb.php";
        ?>

        <div class="card mb-3">
            <div class="card-header"><i class="fa fa-upload"></i><?php echo htmlspecialchars($pageheading, ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="card-body">
                <?php if ($successMessage !== ''): ?>
                    <div class="alert alert-success">
                        <strong>Success:</strong> <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
                        <a class="alert-link" href="all_movement_task.php">View all movements</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pageErrors)): ?>
                    <div class="alert alert-danger">
                        <strong>Import not completed.</strong> No rows were inserted. Found <?php echo count($pageErrors); ?> error(s).
                    </div>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm error-table">
                            <thead class="thead-light">
                            <tr>
                                <th style="width:80px;">CSV Row</th>
                                <th style="width:190px;">Column</th>
                                <th>Problem</th>
                                <th style="width:280px;">File Value</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($pageErrors as $error): ?>
                                <tr>
                                    <td><?php echo $error['row'] > 0 ? (int)$error['row'] : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($error['column'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($error['message'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="error-value"><?php echo htmlspecialchars($error['value'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

<?php // echo "LOGIN IS" . $employee_id; ?>
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>"
                      method="post" enctype="multipart/form-data">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <tr>
                            <td style="width:30%;">Upload CSV File</td>
                            <td><input type="file" name="excel" class="form-control" accept=".csv,text/csv" required></td>
                        </tr>
                        <tr>
                            <td>CSV Format</td>
                            <td>
                                <a href="movement_upload_file_new.csv">Download/view sample CSV format</a>
                                <div class="import-note mt-2">
                                    Asset Type accepts either the numeric Asset Type ID or the exact Asset Type Name.
                                    Movement Type, Movement Category, branch grades and locations are calculated from Branch Master.
                                    All rows are validated before any database insert.
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><button type="submit" name="submit_file" class="btn btn-primary">
                                <i class="fa fa-check-circle"></i> Validate &amp; Import
                            </button></td>
                        </tr>
                    </table>
                </form>
            </div>
        </div>
    </div>

    <?php include "adminfooter.php"; ?>
    <a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
    <?php include "logoutpopup.php"; ?>
    <?php include "bottomscript.php"; ?>
</div>
</body>
</html>

<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid     = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype       = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";
$employee_id = isset($_SESSION['employee_id']) ? $_SESSION['employee_id'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

$tblName = "tbl_movement_details";
$popupMessage = "";
$popupType = "success";

/**
 * Remove leading/trailing whitespace and normalize accidental repeated spaces.
 */
function normalizeCsvValue($value)
{
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return $value;
}

/**
 * Escape message for JavaScript alert.
 */
function jsAlertValue($value)
{
    return json_encode(
        (string)$value,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    );
}

/**
 * Validate optional CSV date in strict DD-MM-YYYY format and return Y-m-d.
 *
 * Blank CSV date returns an empty string. An empty string means:
 * do not change the existing database date.
 */
function validateCsvDate($value, $rowNumber, $columnName)
{
    $value = normalizeCsvValue($value);

    if ($value === "") {
        return "";
    }

    if (!preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column '{$columnName}': " .
            "Invalid date '{$value}'. Required format is DD-MM-YYYY."
        );
    }

    $dateObject = DateTime::createFromFormat('d-m-Y', $value);
    $dateErrors = DateTime::getLastErrors();

    $hasErrors = is_array($dateErrors) &&
        ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if (
        !$dateObject ||
        $hasErrors ||
        $dateObject->format('d-m-Y') !== $value
    ) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column '{$columnName}': " .
            "Invalid calendar date '{$value}'."
        );
    }

    return $dateObject->format('Y-m-d');
}

/**
 * Check whether a database date already contains a usable value.
 */
function hasExistingDate($value)
{
    $value = trim((string)$value);

    return (
        $value !== "" &&
        $value !== "0000-00-00" &&
        $value !== "0000-00-00 00:00:00"
    );
}

/**
 * Check whether a database value already exists.
 */
function hasExistingValue($value)
{
    $value = trim((string)$value);
    return ($value !== "" && $value !== "0");
}

/**
 * Bind dynamic prepared statement parameters.
 */
function bindDynamicParams($statement, $types, array &$params)
{
    $bindArguments = array($statement, $types);

    foreach ($params as $key => $value) {
        $bindArguments[] = &$params[$key];
    }

    return call_user_func_array("mysqli_stmt_bind_param", $bindArguments);
}

/**
 * Lookup a vendor by vendor name.
 * Blank vendor names are allowed and return an empty string.
 */
function getStrictVendorId($conn, $vendorName, $rowNumber, $columnName)
{
    $vendorName = normalizeCsvValue($vendorName);

    if ($vendorName === "") {
        return "";
    }

    $statement = mysqli_prepare(
        $conn,
        "SELECT id
         FROM vendor_master
         WHERE TRIM(LOWER(vendor_name)) = TRIM(LOWER(?))
         LIMIT 2"
    );

    if (!$statement) {
        throw new Exception("Unable to validate vendor names.");
    }

    mysqli_stmt_bind_param($statement, "s", $vendorName);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);

    $matches = array();

    while ($row = mysqli_fetch_assoc($result)) {
        $matches[] = $row;
    }

    mysqli_stmt_close($statement);

    if (count($matches) === 0) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column '{$columnName}': " .
            "Vendor '{$vendorName}' was not found in Vendor Master."
        );
    }

    if (count($matches) > 1) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column '{$columnName}': " .
            "Multiple vendors matched '{$vendorName}'. Vendor names must be unique."
        );
    }

    return (string)$matches[0]['id'];
}

/**
 * Get movement by AWB and ensure the AWB identifies exactly one record.
 */
function getMovementByAwb($conn, $awbNo, $rowNumber)
{
    $statement = mysqli_prepare(
        $conn,
        "SELECT *
         FROM tbl_movement_details
         WHERE awb_no=?
         LIMIT 2"
    );

    if (!$statement) {
        throw new Exception("Unable to validate AWB numbers.");
    }

    mysqli_stmt_bind_param($statement, "s", $awbNo);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);

    $records = array();

    while ($row = mysqli_fetch_assoc($result)) {
        $records[] = $row;
    }

    mysqli_stmt_close($statement);

    if (count($records) === 0) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column 'AWB No': " .
            "AWB '{$awbNo}' was not found."
        );
    }

    if (count($records) > 1) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column 'AWB No': " .
            "AWB '{$awbNo}' matches multiple database records."
        );
    }

    return $records[0];
}

/**
 * Get status details using an exact case-insensitive status-name match.
 */
function getStatusDetails($conn, $statusName, $rowNumber)
{
    $statement = mysqli_prepare(
        $conn,
        "SELECT id,statusname,status_order
         FROM status_master
         WHERE TRIM(LOWER(statusname)) = TRIM(LOWER(?))
         LIMIT 2"
    );

    if (!$statement) {
        throw new Exception("Unable to validate statuses.");
    }

    mysqli_stmt_bind_param($statement, "s", $statusName);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);

    $matches = array();

    while ($row = mysqli_fetch_assoc($result)) {
        $matches[] = $row;
    }

    mysqli_stmt_close($statement);

    if (count($matches) === 0) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column 'Status': " .
            "Status '{$statusName}' was not found in Status Master."
        );
    }

    if (count($matches) > 1) {
        throw new Exception(
            "CSV Row {$rowNumber} - Column 'Status': " .
            "Multiple status records matched '{$statusName}'."
        );
    }

    return $matches[0];
}

/**
 * Validate status-specific mandatory fields.
 *
 * An existing database value satisfies the requirement when the matching CSV
 * cell is blank. Blank CSV values never overwrite existing database values.
 */
function validateStatusConditions(
    array $movement,
    array $status,
    array $rowData,
    $rowNumber
) {
    $statusName = strtolower(trim($status['statusname']));
    $statusName = preg_replace('/\s+/u', ' ', $statusName);

    $hasPickupVendor =
        $rowData['pickup_vendor_id'] !== "" ||
        hasExistingValue($movement['pickup_vendor_name']);

    $hasPickupConfirmation =
        $rowData['pickup_confirmation_date'] !== "" ||
        hasExistingDate($movement['pickup_confirmation_date_user']);

    $hasAlignDate =
        $rowData['pickup_vendor_align_date'] !== "" ||
        hasExistingDate($movement['pickup_vendor_align_date']);

    $hasForwardVendor =
        $rowData['dispatched_vendor_id'] !== "" ||
        hasExistingValue($movement['dispatched_through_vendor']);

    $hasForwardingNo =
        $rowData['forwarding_no'] !== "" ||
        hasExistingValue($movement['dispatched_through_vendor_fwd_awb_no']);

    $existingDispatchDate = "";

    if (array_key_exists('dispatched_date', $movement)) {
        $existingDispatchDate = $movement['dispatched_date'];
    } elseif (array_key_exists('forwarding_date', $movement)) {
        $existingDispatchDate = $movement['forwarding_date'];
    }

    $hasDispatchDate =
        $rowData['dispatched_date'] !== "" ||
        hasExistingDate($existingDispatchDate);

    $hasPickupDate =
        $rowData['pickup_date'] !== "" ||
        hasExistingDate($movement['pickup_date']) ||
        hasExistingDate($movement['awb_date']);

    $hasDeliveredVendor =
        $rowData['delivered_vendor_id'] !== "" ||
        hasExistingValue($movement['delivered_by_vendor']);

    $hasDeliveredDate =
        $rowData['delivered_date'] !== "" ||
        hasExistingDate($movement['delivered_date']);

    $deliveredStatuses = array(
        "delivered",
        "delivered but required delivery proof",
        "delivered_confirm on call",
        "delivered_confirm on pod/drs",
        "delivered_mail 1",
        "delivered_mail 2",
        "delivered_final remainder",
        "delivered_online status"
    );

    if (in_array($statusName, $deliveredStatuses, true)) {
        if (!$hasDeliveredVendor) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Delivered By Vendor': " .
                "Required for status '{$status['statusname']}'."
            );
        }

        if (!$hasDeliveredDate) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Delivered Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        return;
    }

    $alignedStatuses = array(
        "aligned vendor for pickup",
        "re-aligned vendor for pickup"
    );

    if (in_array($statusName, $alignedStatuses, true)) {
        if (!$hasPickupVendor) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Vendor Name': " .
                "Required for status '{$status['statusname']}'."
            );
        }

        if (!$hasPickupConfirmation) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Confirmation Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        if (!$hasAlignDate) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Vendor Align Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        return;
    }

    if ($statusName === "in transit") {
        if (!$hasForwardVendor) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Dispatched Through Vendor': " .
                "Required for status '{$status['statusname']}'."
            );
        }

        if (!$hasForwardingNo) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Forwarding No': " .
                "Required for status '{$status['statusname']}'."
            );
        }

        if (!$hasDispatchDate) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Dispatched Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        if (!$hasPickupDate) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        return;
    }

    if ($statusName === "pending for dispatch") {
        if (!$hasPickupDate) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        return;
    }

    if ($statusName === "need to align") {
        if (!$hasPickupConfirmation) {
            throw new Exception(
                "CSV Row {$rowNumber} - Column 'Pickup Confirmation Date': " .
                "Required for status '{$status['statusname']}' because no existing date is available."
            );
        }

        return;
    }
}

if (isset($_POST['Update'])) {
    $fileHandle = null;

    try {
        if (
            !isset($_FILES['excel']) ||
            !isset($_FILES['excel']['error']) ||
            $_FILES['excel']['error'] !== UPLOAD_ERR_OK
        ) {
            throw new Exception("Please upload a valid CSV file.");
        }

        if (
            empty($_FILES['excel']['tmp_name']) ||
            !is_uploaded_file($_FILES['excel']['tmp_name'])
        ) {
            throw new Exception("The uploaded CSV file could not be verified.");
        }

        $extension = strtolower(
            pathinfo($_FILES['excel']['name'], PATHINFO_EXTENSION)
        );

        if ($extension !== "csv") {
            throw new Exception("Only CSV files are allowed.");
        }

        if ((int)$_FILES['excel']['size'] <= 0) {
            throw new Exception("The uploaded CSV file is empty.");
        }

        $fileHandle = fopen($_FILES['excel']['tmp_name'], "r");

        if (!$fileHandle) {
            throw new Exception("Unable to open the uploaded CSV file.");
        }

        $expectedHeaders = array(
            "awb_no",
            "current_status",
            "remark",
            "pickup_vendor_name",
            "pickup_confirmation_date",
            "pickup_vendor_align_date",
            "dispatched_through_vendor",
            "dispatched_through_vendor_fwd_awb_no",
            "dispatched_date",
            "pickup_date",
            "delivered_by_vendor",
            "delivered_date"
        );



        $header = fgetcsv($fileHandle, 10000, ",");

        if ($header === false) {
            throw new Exception("CSV header row is missing.");
        }

        // Remove UTF-8 BOM from first heading.
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $normalizedHeaders = array();

        foreach ($header as $heading) {
            $heading = strtolower(normalizeCsvValue($heading));
            $heading = str_replace(array(" ", "-"), "_", $heading);
            $normalizedHeaders[] = $heading;
        }

        if (count($normalizedHeaders) !== count($expectedHeaders)) {
            throw new Exception(
                "Invalid CSV header. Expected exactly " .
                count($expectedHeaders) . " columns, but found " .
                count($normalizedHeaders) . "."
            );
        }

        foreach ($expectedHeaders as $index => $expectedHeader) {
            if ($normalizedHeaders[$index] !== $expectedHeader) {
                throw new Exception(
                    "Invalid CSV header at Column " . ($index + 1) .
                    ". Expected '{$expectedHeader}', found '" .
                    $normalizedHeaders[$index] . "'."
                );
            }
        }

        $validatedRows = array();
        $fileAwbNumbers = array();
        $rowNumber = 1;

        while (($csv = fgetcsv($fileHandle, 10000, ",")) !== false) {
            $rowNumber++;

            // Ignore a completely blank final/empty line.
            $hasAnyValue = false;

            foreach ($csv as $cellValue) {
                if (normalizeCsvValue($cellValue) !== "") {
                    $hasAnyValue = true;
                    break;
                }
            }

            if (!$hasAnyValue) {
                continue;
            }

            if (count($csv) !== count($expectedHeaders)) {
                throw new Exception(
                    "CSV Row {$rowNumber}: Expected exactly " .
                    count($expectedHeaders) . " columns, but found " .
                    count($csv) . "."
                );
            }

            $awbNo = normalizeCsvValue($csv[0]);
            $statusName = normalizeCsvValue($csv[1]);
            $remark = normalizeCsvValue($csv[2]);

            if ($awbNo === "") {
                throw new Exception(
                    "CSV Row {$rowNumber} - Column 'AWB No': Value is required."
                );
            }

            if ($statusName === "") {
                throw new Exception(
                    "CSV Row {$rowNumber} - Column 'Status': Value is required."
                );
            }

            if ($remark === "") {
                throw new Exception(
                    "CSV Row {$rowNumber} - Column 'Remark': Value is required."
                );
            }

            $awbKey = strtolower($awbNo);

            if (isset($fileAwbNumbers[$awbKey])) {
                throw new Exception(
                    "CSV Row {$rowNumber} - Column 'AWB No': " .
                    "Duplicate AWB '{$awbNo}' is already present at CSV Row " .
                    $fileAwbNumbers[$awbKey] . "."
                );
            }

            $fileAwbNumbers[$awbKey] = $rowNumber;

            $movement = getMovementByAwb($conn, $awbNo, $rowNumber);
            $status = getStatusDetails($conn, $statusName, $rowNumber);

            $rowData = array(
                "csv_row" => $rowNumber,
                "movement" => $movement,
                "status" => $status,
                "awb_no" => $awbNo,
                "remark" => $remark,

                "pickup_vendor_id" => getStrictVendorId(
                    $conn,
                    $csv[3],
                    $rowNumber,
                    "Pickup Vendor Name"
                ),

                "pickup_confirmation_date" => validateCsvDate(
                    $csv[4],
                    $rowNumber,
                    "Pickup Confirmation Date"
                ),

                "pickup_vendor_align_date" => validateCsvDate(
                    $csv[5],
                    $rowNumber,
                    "Pickup Vendor Align Date"
                ),

                "dispatched_vendor_id" => getStrictVendorId(
                    $conn,
                    $csv[6],
                    $rowNumber,
                    "Dispatched Through Vendor"
                ),

                "forwarding_no" => normalizeCsvValue($csv[7]),

                "dispatched_date" => validateCsvDate(
                    $csv[8],
                    $rowNumber,
                    "Dispatched Date"
                ),

                "pickup_date" => validateCsvDate(
                    $csv[9],
                    $rowNumber,
                    "Pickup Date"
                ),

                "delivered_vendor_id" => getStrictVendorId(
                    $conn,
                    $csv[10],
                    $rowNumber,
                    "Delivered By Vendor"
                ),

                "delivered_date" => validateCsvDate(
                    $csv[11],
                    $rowNumber,
                    "Delivered Date"
                )
            );

            validateStatusConditions(
                $movement,
                $status,
                $rowData,
                $rowNumber
            );

            $validatedRows[] = $rowData;
        }

        fclose($fileHandle);
        $fileHandle = null;

        if (count($validatedRows) === 0) {
            throw new Exception("The CSV file does not contain any data rows.");
        }

        // All CSV rows passed validation. Only now begin updates.
        mysqli_begin_transaction($conn);

        $createdAt = date('Y-m-d H:i:s');
        $successCount = 0;

        foreach ($validatedRows as $rowData) {
            $movement = $rowData['movement'];
            $status = $rowData['status'];

            $movementId = (int)$movement['Id'];
            $newStatusName = $status['statusname'];
            $statusOrder = (int)$status['status_order'];

            $setParts = array(
                "current_status=?",
                "current_status_order=?",
                "current_status_date=?",
                "remark=?",
                "added_by_ewel_employee=?"
            );

            $types = "sisss";
            $params = array(
                $newStatusName,
                $statusOrder,
                $createdAt,
                $rowData['remark'],
                $employee_id
            );

            // Optional fields are added only when the CSV contains a value.
            // Therefore, blank CSV values never overwrite existing database values.
            if ($rowData['pickup_vendor_id'] !== "") {
                $setParts[] = "pickup_vendor_name=?";
                $types .= "i";
                $params[] = (int)$rowData['pickup_vendor_id'];
            }

            if ($rowData['pickup_confirmation_date'] !== "") {
                $setParts[] = "pickup_confirmation_date_user=?";
                $types .= "s";
                $params[] = $rowData['pickup_confirmation_date'];
            }

            if ($rowData['pickup_vendor_align_date'] !== "") {
                $setParts[] = "pickup_vendor_align_date=?";
                $types .= "s";
                $params[] = $rowData['pickup_vendor_align_date'];
            }

            if ($rowData['dispatched_vendor_id'] !== "") {
                $setParts[] = "dispatched_through_vendor=?";
                $types .= "i";
                $params[] = (int)$rowData['dispatched_vendor_id'];
            }

            if ($rowData['forwarding_no'] !== "") {
                $setParts[] = "dispatched_through_vendor_fwd_awb_no=?";
                $types .= "s";
                $params[] = $rowData['forwarding_no'];
            }

            if ($rowData['dispatched_date'] !== "") {
                $setParts[] = "dispatched_date=?";
                $types .= "s";
                $params[] = $rowData['dispatched_date'];
            }

            if ($rowData['pickup_date'] !== "") {
                $setParts[] = "pickup_date=?";
                $types .= "s";
                $params[] = $rowData['pickup_date'];

                $setParts[] = "awb_date=?";
                $types .= "s";
                $params[] = $rowData['pickup_date'];
            }

            if ($rowData['delivered_vendor_id'] !== "") {
                $setParts[] = "delivered_by_vendor=?";
                $types .= "i";
                $params[] = (int)$rowData['delivered_vendor_id'];
            }

            if ($rowData['delivered_date'] !== "") {
                $setParts[] = "delivered_date=?";
                $types .= "s";
                $params[] = $rowData['delivered_date'];
            }

            $types .= "i";
            $params[] = $movementId;

            $updateSql = "
                UPDATE {$tblName}
                SET " . implode(", ", $setParts) . "
                WHERE Id=?
            ";

            $updateStatement = mysqli_prepare($conn, $updateSql);

            if (!$updateStatement) {
                throw new Exception(
                    "CSV Row {$rowData['csv_row']}: " .
                    "Unable to prepare the movement update."
                );
            }

            bindDynamicParams($updateStatement, $types, $params);

            if (!mysqli_stmt_execute($updateStatement)) {
                $databaseError = mysqli_stmt_error($updateStatement);
                mysqli_stmt_close($updateStatement);

                throw new Exception(
                    "CSV Row {$rowData['csv_row']} - AWB '{$rowData['awb_no']}': " .
                    "Database update failed. {$databaseError}"
                );
            }

            mysqli_stmt_close($updateStatement);

            // Vendor stored in trail according to the most advanced supplied stage.
            $trailVendorId = "";

            if ($rowData['delivered_vendor_id'] !== "") {
                $trailVendorId = $rowData['delivered_vendor_id'];
            } elseif ($rowData['dispatched_vendor_id'] !== "") {
                $trailVendorId = $rowData['dispatched_vendor_id'];
            } elseif ($rowData['pickup_vendor_id'] !== "") {
                $trailVendorId = $rowData['pickup_vendor_id'];
            }

            $trailStatement = mysqli_prepare(
                $conn,
                "INSERT INTO tbl_status_trails
                (
                    movement_id,
                    awb_no,
                    old_status,
                    new_status,
                    old_status_date,
                    remark,
                    vendor_id,
                    added_by,
                    added_date
                )
                VALUES (?,?,?,?,?,?,?,?,?)"
            );

            if (!$trailStatement) {
                throw new Exception(
                    "CSV Row {$rowData['csv_row']}: " .
                    "Unable to prepare status history."
                );
            }

            mysqli_stmt_bind_param(
                $trailStatement,
                "issssssss",
                $movementId,
                $rowData['awb_no'],
                $movement['current_status'],
                $newStatusName,
                $movement['current_status_date'],
                $rowData['remark'],
                $trailVendorId,
                $employee_id,
                $createdAt
            );

            if (!mysqli_stmt_execute($trailStatement)) {
                $databaseError = mysqli_stmt_error($trailStatement);
                mysqli_stmt_close($trailStatement);

                throw new Exception(
                    "CSV Row {$rowData['csv_row']} - AWB '{$rowData['awb_no']}': " .
                    "Status history insert failed. {$databaseError}"
                );
            }

            mysqli_stmt_close($trailStatement);

            // Retain the application's existing docket-status rule.
            if ((int)$status['id'] >= 27) {
                $docketStatement = mysqli_prepare(
                    $conn,
                    "UPDATE {$tblName}
                     SET docket_status='Y'
                     WHERE Id=?"
                );

                if (!$docketStatement) {
                    throw new Exception(
                        "CSV Row {$rowData['csv_row']}: " .
                        "Unable to prepare docket status update."
                    );
                }

                mysqli_stmt_bind_param(
                    $docketStatement,
                    "i",
                    $movementId
                );

                if (!mysqli_stmt_execute($docketStatement)) {
                    $databaseError = mysqli_stmt_error($docketStatement);
                    mysqli_stmt_close($docketStatement);

                    throw new Exception(
                        "CSV Row {$rowData['csv_row']} - AWB '{$rowData['awb_no']}': " .
                        "Docket status update failed. {$databaseError}"
                    );
                }

                mysqli_stmt_close($docketStatement);
            }

            $successCount++;
        }

        mysqli_commit($conn);

        $popupType = "success";
        $popupMessage =
            "All records updated successfully.\n" .
            "Total records updated: " . $successCount;

    } catch (Exception $exception) {
        if ($fileHandle !== null && is_resource($fileHandle)) {
            fclose($fileHandle);
        }

        // Roll back only when a transaction is active.
        if (method_exists($conn, 'rollback')) {
            @mysqli_rollback($conn);
        }

        $popupType = "error";
        $popupMessage =
            "No records were updated.\n\n" .
            $exception->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Bulk Details</title>
<?php include "adminscripts.php"; ?>

<style>
.upload-note {
    padding: 12px 15px;
    border-radius: 6px;
    background: #f8f9fa;
    border-left: 4px solid #007bff;
    font-size: 13px;
    line-height: 1.7;
}

.upload-note code {
    font-size: 12px;
}

.csv-heading-list {
    overflow-x: auto;
    white-space: nowrap;
}
</style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
<div class="container-fluid">

<?php
$mainTitleLink = "index.php";
$mainTitle = "Home";
$subTitleLink = "";
$subTitle = "Edit Bulk Data";
include "adminbreadcrumb.php";
?>

<div class="card mb-3">

<div class="card-header">
<i class="fa fa-table"></i> Edit Bulk Details
</div>

<div class="card-body">

<div class="upload-note mb-3">
<strong>Important:</strong>
All CSV rows are validated before updating any record.
If one row contains an error, no records will be updated.
Blank optional date or vendor fields will not overwrite existing database values.

<div class="csv-heading-list mt-2">
<strong>Date format:</strong> DD-MM-YYYY
<br>
<strong>Required CSV header:</strong>
<code>awb_no,current_status,remark,pickup_vendor_name,pickup_confirmation_date,pickup_vendor_align_date,dispatched_through_vendor,dispatched_through_vendor_fwd_awb_no,dispatched_date,pickup_date,delivered_by_vendor,delivered_date</code>
</div>
</div>

<div class="table-responsive">

<form
action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"
method="post"
enctype="multipart/form-data">

<table class="table table-bordered">

<tr>
<td width="220">Upload CSV File</td>
<td>
<input
type="file"
name="excel"
class="form-control"
accept=".csv,text/csv"
required>
</td>
</tr>

<tr>
<td colspan="2" class="text-center">
Upload .csv file
<a href="bulk_update_upload_file.csv">
(Click here to view file format)
</a>
</td>
</tr>

<tr>
<td></td>
<td>
<input
type="submit"
name="Update"
value="Validate & Update"
class="btn btn-primary">
</td>
</tr>

</table>
</form>

</div>
</div>
</div>

</div>

<?php include "adminfooter.php"; ?>

<?php if ($popupMessage !== "") { ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    alert(<?php echo jsAlertValue($popupMessage); ?>);
});
</script>
<?php } ?>

</div>
</body>
</html>

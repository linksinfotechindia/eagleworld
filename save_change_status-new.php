<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid    = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype      = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";
$employee_id = isset($_SESSION['employee_id']) ? $_SESSION['employee_id'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

$tblName = "tbl_movement_details";

$trailVendorId = isset($_POST['trail_vendor_id']) ? (int)$_POST['trail_vendor_id'] : 0;
	
/**
 * Return only to a local page on the same website.
 * Query-string filters and pagination are preserved.
 */
function getSafeReturnUrl($requestedUrl)
{
    $defaultUrl = "all_movement_task.php";

    $requestedUrl = trim((string)$requestedUrl);

    if ($requestedUrl === "") {
        return $defaultUrl;
    }

    // Prevent header injection.
    $requestedUrl = str_replace(array("\r", "\n"), "", $requestedUrl);

    $parts = parse_url($requestedUrl);

    if ($parts === false) {
        return $defaultUrl;
    }

    // Reject external absolute URLs.
    if (isset($parts['scheme']) || isset($parts['host'])) {
        return $defaultUrl;
    }

    $path = isset($parts['path']) ? $parts['path'] : "";

    if ($path === "") {
        return $defaultUrl;
    }

    $allowedPages = [
    "all_movement_task.php",
    "list_movements_status.php",
    "vendor_dashboard.php",
    "dashboard.php"
];

if (!in_array(basename($path), $allowedPages)) {
    return $defaultUrl;
}

    $safeUrl = $path;

    if (!empty($parts['query'])) {
        $safeUrl .= "?" . $parts['query'];
    }

    return $safeUrl;
}

function redirectWithMessage($url, $message, $type = "success")
{
    $_SESSION[$type === "success" ? "msg" : "error_msg"] = $message;
    header("Location: " . $url);
    exit;
}

function postValue($key)
{
    return isset($_POST[$key]) ? trim($_POST[$key]) : "";
}

function validateOptionalDate($value, $columnLabel)
{
    if ($value === "") {
        return "";
    }

    $dateObject = DateTime::createFromFormat('Y-m-d', $value);
    $dateErrors = DateTime::getLastErrors();

    $hasErrors = is_array($dateErrors) &&
        ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if (!$dateObject || $hasErrors || $dateObject->format('Y-m-d') !== $value) {
        throw new Exception($columnLabel . " must be a valid date.");
    }

    return $value;
}

$returnUrl = getSafeReturnUrl(postValue("return_url"));

if (!isset($_POST['btnSubmit'])) {
    redirectWithMessage($returnUrl, "Invalid update request.", "error");
}

mysqli_begin_transaction($conn);

try {
    $hiddenId = postValue("hidden_modal_id");
    $movementStatusData = postValue("movement_status");
    $statusRemarks = postValue("status_remarks");

    if ($hiddenId === "" || !ctype_digit((string)$hiddenId)) {
        throw new Exception("Invalid movement record.");
    }

    if ($movementStatusData === "") {
        throw new Exception("Please select the movement status.");
    }

    if ($statusRemarks === "") {
        throw new Exception("Status Remark is required.");
    }

    $statusParts = explode("|", $movementStatusData, 2);
    $movementStatusId = isset($statusParts[0]) ? trim($statusParts[0]) : "";

    if ($movementStatusId === "" || !ctype_digit((string)$movementStatusId)) {
        throw new Exception("Invalid movement status.");
    }

    // Read and lock the movement record.
    $movementStmt = mysqli_prepare(
        $conn,
        "SELECT awb_no,current_status,current_status_date
         FROM tbl_movement_details
         WHERE id=?
         LIMIT 1
         FOR UPDATE"
    );

    if (!$movementStmt) {
        throw new Exception("Unable to prepare movement query.");
    }

    mysqli_stmt_bind_param($movementStmt, "i", $hiddenId);
    mysqli_stmt_execute($movementStmt);
    $movementResult = mysqli_stmt_get_result($movementStmt);
    $movementRow = mysqli_fetch_assoc($movementResult);
    mysqli_stmt_close($movementStmt);

    if (!$movementRow) {
        throw new Exception("Movement record was not found.");
    }

    // Get the status name and order from the database.
    // Do not trust the status order posted by the browser.
    $statusStmt = mysqli_prepare(
        $conn,
        "SELECT statusname,status_order
         FROM status_master
         WHERE id=?
         LIMIT 1"
    );

    if (!$statusStmt) {
        throw new Exception("Unable to prepare status query.");
    }

    mysqli_stmt_bind_param($statusStmt, "i", $movementStatusId);
    mysqli_stmt_execute($statusStmt);
    $statusResult = mysqli_stmt_get_result($statusStmt);
    $statusRow = mysqli_fetch_assoc($statusResult);
    mysqli_stmt_close($statusStmt);

    if (!$statusRow) {
        throw new Exception("Selected status was not found.");
    }

    $newStatusName = trim($statusRow['statusname']);
    $movementStatusOrder = (int)$statusRow['status_order'];

    $awbNo = $movementRow['awb_no'];
    $oldStatus = $movementRow['current_status'];
    $oldStatusDate = $movementRow['current_status_date'];

    $vendorId = postValue("vendor_id");
    $pickupConfirmationDate = validateOptionalDate(
        postValue("pickup_confirmation_date"),
        "Pickup Confirmation Date"
    );
    $alignDate = validateOptionalDate(
        postValue("align_date"),
        "Align Date"
    );
    $pickupDate = validateOptionalDate(
        postValue("pickup_date"),
        "Pickup Date"
    );

    $forwardingVendorId = postValue("forwarding_vendor_id");
    $forwardingNo = postValue("forwarding_no");
    $forwardingDate = validateOptionalDate(
        postValue("forwarding_date"),
        "Forwarding Date"
    );

    $deliveredVendorId = postValue("delivered_vendor_id");
    $deliveredDate = validateOptionalDate(
        postValue("delivered_date"),
        "Delivered Date"
    );



    foreach (
        array(
            "Vendor" => $vendorId,
            "Forwarding Vendor" => $forwardingVendorId,
            "Delivered Vendor" => $deliveredVendorId
        ) as $label => $vendorValue
    ) {
        if ($vendorValue !== "" && !ctype_digit((string)$vendorValue)) {
            throw new Exception($label . " selection is invalid.");
        }
    }

    // Parse and validate the routing stages before modifying shipment data.
    $isIntransit = in_array(strtolower(preg_replace('/[\s-]+/', '', $newStatusName)), ['intransit'], true);
    $deliveryType = postValue('delivery_type');
    $stages = [];
    if ($isIntransit) {
        if (!in_array($deliveryType, ['direct', 'transhipment'], true)) {
            throw new Exception('Select Direct Delivery or Transhipment.');
        }
        $submittedStages = $_POST['shipment_stages'] ?? [];
        if (!is_array($submittedStages) || count($submittedStages) < 1 || count($submittedStages) > 30) {
            throw new Exception('Enter between 1 and 30 vendor stages.');
        }
        if ($deliveryType === 'direct' && count($submittedStages) !== 1) {
            throw new Exception('Direct Delivery must have exactly one vendor stage.');
        }
        $stageIndex = 0;
        foreach ($submittedStages as $item) {
            if (!is_array($item)) throw new Exception('Invalid vendor stage.');
            $stageIndex++;
            $role = trim((string)($item['role'] ?? ''));
            $stageVendor = trim((string)($item['vendor_id'] ?? ''));
            $service = trim((string)($item['service_type'] ?? ''));
            $number = trim((string)($item['forwarding_no'] ?? ''));
            $handover = validateOptionalDate(trim((string)($item['handover_date'] ?? '')), 'Stage handover date');
            $stageStatus = trim((string)($item['stage_status'] ?? ''));
            $stageRemark = trim((string)($item['remarks'] ?? ''));
            if (!in_array($role, ['pickup','intermediate','final'], true) ||
                !ctype_digit($stageVendor) || (int)$stageVendor <= 0 ||
                !in_array($service, ['only_pickup','pickup_delivery','only_delivery'], true) ||
                !in_array($stageStatus, ['pending','in_transit','received','completed'], true)) {
                throw new Exception('Invalid details in vendor stage ' . $stageIndex . '.');
            }
            if (strlen($number) > 100 || strlen($stageRemark) > 500) {
                throw new Exception('Vendor stage ' . $stageIndex . ' has text exceeding the limit.');
            }
            $vendorCheck = mysqli_prepare($conn, 'SELECT id FROM vendor_master WHERE id=? LIMIT 1');
            if (!$vendorCheck) throw new Exception('Unable to validate stage vendor.');
            $stageVendorInt = (int)$stageVendor;
            mysqli_stmt_bind_param($vendorCheck, 'i', $stageVendorInt);
            mysqli_stmt_execute($vendorCheck);
            $exists = mysqli_stmt_get_result($vendorCheck)->fetch_assoc();
            mysqli_stmt_close($vendorCheck);
            if (!$exists) throw new Exception('Vendor in stage ' . $stageIndex . ' was not found.');
            $stages[] = compact('role','service','number','handover','stageStatus','stageRemark') + ['vendor' => $stageVendorInt];
        }
        if ($deliveryType === 'direct' && $stages[0]['role'] !== 'final') {
            throw new Exception('Direct Delivery stage must have Final Delivery role.');
        }
        if ($deliveryType === 'transhipment' && count($stages) < 2) {
            throw new Exception('Transhipment requires at least two vendor stages.');
        }
        // Use the first vendor as the dispatch vendor for compatibility with existing reports.
        $forwardingVendorId = (string)$stages[0]['vendor'];
        if ($stages[0]['number'] !== '') $forwardingNo = $stages[0]['number'];
        if ($stages[0]['handover'] !== '') $forwardingDate = $stages[0]['handover'];
        // Keep trail vendor associated with the actual selected first stage.
        $trailVendorId = $stages[0]['vendor'];
    }

    $createdAt = date('Y-m-d H:i:s');

    // Dynamic update: only submitted non-empty optional fields are changed.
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
        $movementStatusOrder,
        $createdAt,
        $statusRemarks,
        $employee_id
    );

    if ($vendorId !== "") {
        $setParts[] = "pickup_vendor_name=?";
        $types .= "i";
        $params[] = (int)$vendorId;
    }

    if ($pickupConfirmationDate !== "") {
        $setParts[] = "pickup_confirmation_date_user=?";
        $types .= "s";
        $params[] = $pickupConfirmationDate;
    }

    if ($alignDate !== "") {
        $setParts[] = "pickup_vendor_align_date=?";
        $types .= "s";
        $params[] = $alignDate;
    }

    if ($pickupDate !== "") {
        $setParts[] = "pickup_date=?";
        $types .= "s";
        $params[] = $pickupDate;

        $setParts[] = "awb_date=?";
        $types .= "s";
        $params[] = $pickupDate;
    }

    if ($forwardingVendorId !== "") {
        $setParts[] = "dispatched_through_vendor=?";
        $types .= "i";
        $params[] = (int)$forwardingVendorId;
    }

    if ($forwardingNo !== "") {
        $setParts[] = "dispatched_through_vendor_fwd_awb_no=?";
        $types .= "s";
        $params[] = $forwardingNo;
    }

    if ($forwardingDate !== "") {
        // Existing application field used by save_change_status.php.
        $setParts[] = "dispatched_date=?";
        $types .= "s";
        $params[] = $forwardingDate;
    }

    if ($deliveredVendorId !== "") {
        $setParts[] = "delivered_by_vendor=?";
        $types .= "i";
        $params[] = (int)$deliveredVendorId;
    }

    if ($deliveredDate !== "") {
        $setParts[] = "delivered_date=?";
        $types .= "s";
        $params[] = $deliveredDate;
    }

    $types .= "i";
    $params[] = (int)$hiddenId;

    $updateSql = "
        UPDATE $tblName
        SET " . implode(", ", $setParts) . "
        WHERE id=?
    ";

    $updateStmt = mysqli_prepare($conn, $updateSql);

    if (!$updateStmt) {
        throw new Exception("Unable to prepare the movement update.");
    }

    $bindParams = array($updateStmt, $types);

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array("mysqli_stmt_bind_param", $bindParams);

    if (!mysqli_stmt_execute($updateStmt)) {
        throw new Exception("Unable to update the movement record.");
    }

    mysqli_stmt_close($updateStmt);

    
	/*
	$trailVendorId = "";

	if ($vendorId !== "") {
        $trailVendorId = $vendorId;
    }
	
    if ($forwardingVendorId !== "") {
        $trailVendorId = $forwardingVendorId;
    }
	
	if ($deliveredVendorId !== "") {
        $trailVendorId = $deliveredVendorId;
    } 	
	*/
	
	

    if ($isIntransit) {
        // Do not overwrite existing stages: each submission is a new routing event.
        $sequenceResult = mysqli_query($conn, 'SELECT COALESCE(MAX(stage_sequence),0) AS seq FROM tbl_movement_transhipment_stages WHERE movement_id=' . (int)$hiddenId);
        if (!$sequenceResult) throw new Exception('Transhipment table missing. Import the supplied SQL first.');
        $sequence = (int)mysqli_fetch_assoc($sequenceResult)['seq'];
        $stageStmt = mysqli_prepare($conn, 'INSERT INTO tbl_movement_transhipment_stages (movement_id,stage_sequence,delivery_type,stage_role,vendor_id,service_type,forwarding_no,handover_date,stage_status,remarks,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        if (!$stageStmt) throw new Exception('Unable to prepare transhipment stage insert.');
        foreach ($stages as $stage) {
            $sequence++;
            $role = $stage['role']; $stageVendor = $stage['vendor']; $service = $stage['service'];
            $number = $stage['number']; $handover = $stage['handover'] ?: null;
            $stageStatus = $stage['stageStatus']; $stageRemark = $stage['stageRemark'];
            mysqli_stmt_bind_param($stageStmt, 'iississssss', $hiddenId, $sequence, $deliveryType, $role, $stageVendor, $service, $number, $handover, $stageStatus, $stageRemark, $employee_id);
            if (!mysqli_stmt_execute($stageStmt)) throw new Exception('Unable to save transhipment stage ' . $sequence . '.');
        }
        mysqli_stmt_close($stageStmt);
    }

    if (!$isIntransit) {
        if ($deliveredVendorId !== '') $trailVendorId = (int)$deliveredVendorId;
        elseif ($forwardingVendorId !== '') $trailVendorId = (int)$forwardingVendorId;
        elseif ($vendorId !== '') $trailVendorId = (int)$vendorId;
    }

    $trailStmt = mysqli_prepare(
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

    if (!$trailStmt) {
        throw new Exception("Unable to prepare status history.");
    }

    mysqli_stmt_bind_param(
        $trailStmt,
        "isssssiss",
        $hiddenId,
        $awbNo,
        $oldStatus,
        $newStatusName,
        $oldStatusDate,
        $statusRemarks,
        $trailVendorId,
        $employee_id,
        $createdAt
    );

    if (!mysqli_stmt_execute($trailStmt)) {
        throw new Exception("Unable to save status history.");
    }

    mysqli_stmt_close($trailStmt);
	
	
	
	/*
|--------------------------------------------------------------------------
| CORRECT VENDOR ID IN STATUS TRAIL
|--------------------------------------------------------------------------
| tbl_movement_details is the source of truth.
|
| Pickup statuses       -> pickup_vendor_name
| Intransit             -> dispatched_through_vendor
| Delivery statuses     -> delivered_by_vendor
|
| Only updates trail rows for the CURRENT movement where vendor_id
| does not already match the correct vendor.
|--------------------------------------------------------------------------
*/

// Historical trail vendor IDs must remain as recorded at the time of each event.
// Never rewrite prior status trail vendors from the latest movement fields.

	
	
	
	

    // Retain the existing docket-status business rule.
    if ((int)$movementStatusId >= 27) {
        $docketStmt = mysqli_prepare(
            $conn,
            "UPDATE $tblName SET docket_status='Y' WHERE id=?"
        );

        if (!$docketStmt) {
            throw new Exception("Unable to prepare docket update.");
        }

        mysqli_stmt_bind_param($docketStmt, "i", $hiddenId);

        if (!mysqli_stmt_execute($docketStmt)) {
            throw new Exception("Unable to update docket status.");
        }

        mysqli_stmt_close($docketStmt);
    }

    mysqli_commit($conn);

    redirectWithMessage(
        $returnUrl,
        "Status changed successfully.",
        "success"
    );
	
	
	
	
	
	

} catch (Exception $e) {
    mysqli_rollback($conn);

    redirectWithMessage(
        $returnUrl,
        $e->getMessage(),
        "error"
    );
}
?>

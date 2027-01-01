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

$correctTrailVendorSql = "
    UPDATE tbl_status_trails st
    JOIN tbl_movement_details md
        ON st.movement_id = md.id

    SET st.vendor_id =
        CASE

            /* Pickup Vendor */
            WHEN st.new_status IN (
                'Aligned vendor For pickup',
                'Re-Aligned vendor For pickup',
                'Pending for dispatch'
            )
            THEN md.pickup_vendor_name

            /* Dispatch Vendor */
            WHEN st.new_status = 'Intransit'
            THEN md.dispatched_through_vendor

            /* Delivery Vendor */
            WHEN st.new_status IN (
                'DELIVERED_Online status',
                'Delivered_Confirm on call',
                'Delivered_Mail 1',
                'Delivered_Mail 2',
                'Delivered_Final remainder',
                'Delivered But Required Delivery Proof',
                'Damage Delivered',
                'Damage Repair And Delivered',
                'Delivered',
                'Rto Delivered',
                'Delivered_confirm on POD/DRS',
                'Delivered_Confirm On Whatsapp'
            )
            THEN md.delivered_by_vendor

            ELSE st.vendor_id
        END

    WHERE st.movement_id = ?

    AND st.new_status IN (
        'Aligned vendor For pickup',
        'Re-Aligned vendor For pickup',
        'Pending for dispatch',
        'Intransit',
        'DELIVERED_Online status',
        'Delivered_Confirm on call',
        'Delivered_Mail 1',
        'Delivered_Mail 2',
        'Delivered_Final remainder',
        'Delivered But Required Delivery Proof',
        'Damage Delivered',
        'Damage Repair And Delivered',
        'Delivered',
        'Rto Delivered',
        'Delivered_confirm on POD/DRS',
        'Delivered_Confirm On Whatsapp'
    )

    AND NOT (
        st.vendor_id <=> CASE

            WHEN st.new_status IN (
                'Aligned vendor For pickup',
                'Re-Aligned vendor For pickup',
                'Pending for dispatch'
            )
            THEN md.pickup_vendor_name

            WHEN st.new_status = 'Intransit'
            THEN md.dispatched_through_vendor

            WHEN st.new_status IN (
                'DELIVERED_Online status',
                'Delivered_Confirm on call',
                'Delivered_Mail 1',
                'Delivered_Mail 2',
                'Delivered_Final remainder',
                'Delivered But Required Delivery Proof',
                'Damage Delivered',
                'Damage Repair And Delivered',
                'Delivered',
                'Rto Delivered',
                'Delivered_confirm on POD/DRS',
                'Delivered_Confirm On Whatsapp'
            )
            THEN md.delivered_by_vendor

            ELSE st.vendor_id
        END
    )
";

$correctTrailVendorStmt = mysqli_prepare(
    $conn,
    $correctTrailVendorSql
);

if (!$correctTrailVendorStmt) {
    throw new Exception(
        "Unable to prepare trail vendor correction: " .
        mysqli_error($conn)
    );
}

mysqli_stmt_bind_param(
    $correctTrailVendorStmt,
    "i",
    $hiddenId
);

if (!mysqli_stmt_execute($correctTrailVendorStmt)) {
    throw new Exception(
        "Unable to correct status trail vendor: " .
        mysqli_stmt_error($correctTrailVendorStmt)
    );
}

mysqli_stmt_close($correctTrailVendorStmt);
	
	
	
	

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

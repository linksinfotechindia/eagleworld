<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "db/mysql.php";
include "adminprotect.php";

$tblName = "tbl_movement_details";
$login_name = isset($_SESSION['login_name']) ? $_SESSION['login_name'] : "";
$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : "";

$client_name = isset($_GET['client_name']) ? trim($_GET['client_name']) : "";
$statusname = isset($_GET['statusname']) && is_array($_GET['statusname']) ? $_GET['statusname'] : array();
$fromdate = isset($_GET['fromdate']) ? trim($_GET['fromdate']) : "";
$todate = isset($_GET['todate']) ? trim($_GET['todate']) : "";

$wherecondition = "";

// Restrict non-admin users to their assigned clients.
if ($login_name !== 'admin' && $user_clients !== '') {
    $allowedClientIds = array_filter(array_map('intval', explode(',', $user_clients)));
    if (!empty($allowedClientIds)) {
        $wherecondition .= " AND customer_id IN (" . implode(',', $allowedClientIds) . ") ";
    }
}

if ($client_name !== '') {
    $clientEsc = mysqli_real_escape_string($conn, $client_name);
    $wherecondition .= " AND customer_id='" . $clientEsc . "' ";
}

if (!empty($statusname)) {
    $statusList = array();
    foreach ($statusname as $status) {
        $status = trim($status);
        if ($status !== '') {
            $statusList[] = "'" . mysqli_real_escape_string($conn, $status) . "'";
        }
    }
    if (!empty($statusList)) {
        $wherecondition .= " AND current_status IN (" . implode(',', $statusList) . ") ";
    }
}

if ($fromdate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromdate)) {
    $wherecondition .= " AND current_status_date >= '" . mysqli_real_escape_string($conn, $fromdate) . " 00:00:00' ";
}
if ($todate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $todate)) {
    $wherecondition .= " AND current_status_date <= '" . mysqli_real_escape_string($conn, $todate) . " 23:59:59' ";
}

$sql = "SELECT * FROM " . $tblName . " WHERE id<>'' " . $wherecondition . " ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    exit('Unable to generate report: ' . htmlspecialchars(mysqli_error($conn)));
}

function excelDateValue($value)
{
    if (empty($value) || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('d-m-Y', $timestamp) : '';
}

function excelSafeValue($value)
{
    $value = (string)$value;
    // Prevent Excel formula injection while preserving normal values.
    if ($value !== '' && in_array($value[0], array('=', '+', '-', '@'), true)) {
        $value = "'" . $value;
    }
    return $value;
}

$filename = 'statuswise_report_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
// UTF-8 BOM for correct opening in Microsoft Excel.
fwrite($output, "\xEF\xBB\xBF");

$headers = array(
    'Initate Date',
    'AWB_No',
    'Pickup_ID_ Ref_no#',
    'Customer_ Call_ID',
    'Movement type',
    'Movement Category',
    'Location (F&T)',
    'Customer_ Name',
    'Inititated_By',
    'Pickup_ From_Branch_ Code',
    'Pickup_ From_Branch_ Name',
    'Pickup_From_Branch_Address',
    'Pickup_From_ branch_Contact_Details',
    'From_Branch_city',
    'From_Branch_Pincode',
    'From_Branch_state',
    'From_Branch_GST No',
    'From_Branch_Zone',
    'From Location Type',
    'To_Branch_Code',
    'To_Branch_Name',
    'TO_Branch_Delivery_Address',
    'To_branch_Contact_Details',
    'To_Branch_city',
    'To_Branch_Pincode',
    'To_Branch_State',
    'To_Branch_GST_No',
    'To_Branch_Zone',
    'TO Location Type',
    'Main Assets_Type',
    'Sub Assets_Type',
    'Qty',
    'Asset_SR_No#',
    'PRIORITY',
    'Packing Instructions',
    'Pickup_Confirmation_Date_from_User',
    'AWB_Date',
    'Delivered_Date',
    'EWE_Status',
    'EWE_Status_ Date',
    'Pickup_Vendor_Align_Date',
    'Pickup_Vendor_name',
    'Dispatched_Through_Vendor_Name',
    'Dispatched_Through_Forwarding_No',
    'Dispatched_date',
    'Delivered_by_vendor',
    'Pickup_&_Delivery_Exp#',
    'Value of Asset',
    'Visit_Charges',
    'Remark',
    'Bill No',
    'cost code'
);
fputcsv($output, $headers);

while ($row = mysqli_fetch_assoc($result)) {
    $fromBranchContact = trim(
        $row['contact_person_name'] .
        ($row['contact_details'] !== '' ? ' | ' . $row['contact_details'] : '') .
        ($row['contact_email_id'] !== '' ? ' | ' . $row['contact_email_id'] : '')
    );

    $toBranchContact = trim(
        $row['contact_person_name_to'] .
        ($row['contact_details_to'] !== '' ? ' | ' . $row['contact_details_to'] : '') .
        ($row['contact_email_id_to'] !== '' ? ' | ' . $row['contact_email_id_to'] : '')
    );

    $csvRow = array(
        excelDateValue($row['initate_date']) ." ". $row['initiate_time'],
        excelSafeValue($row['awb_no']),
        excelSafeValue($row['pickup_id_ref_no']),
        excelSafeValue($row['customer_call_id']),
        excelSafeValue($row['movement_type']),
        excelSafeValue($row['movement_category']),
        excelSafeValue($row['location_f_and_t']),
        excelSafeValue($row['customer_name'] !== '' ? $row['customer_name'] : getcustomername($conn, $row['customer_id'])),
        excelSafeValue($row['inititated_by']),
        excelSafeValue($row['pickup_from_branch_code']),
        excelSafeValue($row['pickup_from_branch_name']),
        excelSafeValue($row['pickup_from_branch_address']),
        excelSafeValue($fromBranchContact),
        excelSafeValue(getcityname($conn, $row['from_branch_city'])),
        excelSafeValue($row['from_branch_pincode']),
        excelSafeValue(getstatename($conn, $row['from_branch_state'])),
        excelSafeValue($row['from_branch_gstno']),
        excelSafeValue($row['from_branch_zone']),
        excelSafeValue($row['from_location_type']),
        excelSafeValue($row['to_branch_code']),
        excelSafeValue($row['to_branch_name']),
        excelSafeValue($row['to_branch_delivery_address']),
        excelSafeValue($toBranchContact),
        excelSafeValue(getcityname($conn, $row['to_branch_city'])),
        excelSafeValue($row['to_branch_pincode']),
        excelSafeValue(getstatename($conn, $row['to_branch_state'])),
        excelSafeValue($row['to_branch_gst_no']),
        excelSafeValue($row['to_branch_zone']),
        excelSafeValue($row['to_location_type']),
        excelSafeValue(getassetname($conn, $row['assets_type'])),
        excelSafeValue($row['sub_asset_type']),
        excelSafeValue($row['asset_qty']),
        excelSafeValue($row['asset_sr_no']),
        excelSafeValue($row['priority_type']),
        excelSafeValue($row['packing_details']),
        excelDateValue($row['pickup_confirmation_date_user']),
        excelDateValue($row['awb_date']),
        excelDateValue($row['delivered_date']),
        excelSafeValue($row['current_status'] !== '' ? $row['current_status'] : $row['current_status']),
        excelDateValue($row['ewe_status_date'] !== '0000-00-00 00:00:00' ? $row['ewe_status_date'] : $row['current_status_date']),
        excelDateValue($row['pickup_vendor_align_date']),
        excelSafeValue(getvendorname($conn, $row['pickup_vendor_name'])),
        excelSafeValue(getvendorname($conn, $row['dispatched_through_vendor'])),
        excelSafeValue($row['dispatched_through_vendor_fwd_awb_no']),
        excelDateValue($row['dispatched_date']),
        excelSafeValue(getvendorname($conn, $row['delivered_by_vendor'])),
        excelDateValue($row['pickup_delivery_exp']),
        excelSafeValue($row['asset_value']),
        excelSafeValue($row['visit_charges']),
        excelSafeValue($row['remark']),
        excelSafeValue($row['bill_no']),
        excelSafeValue($row['cost_code'])
    );
    fputcsv($output, $csvRow);
}

fclose($output);
exit;

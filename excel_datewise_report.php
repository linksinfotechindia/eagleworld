<?php
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="Movement_details_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

include "db/mysql.php";

$sqlQuery = isset($_REQUEST['sqlQuery']) ? trim($_REQUEST['sqlQuery']) : '';
if ($sqlQuery === '') {
    http_response_code(400);
    exit('SQL query is missing.');
}

$result = mysqli_query($conn, $sqlQuery);
if (!$result) {
    http_response_code(500);
    exit('Unable to generate report: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
}

function excelHtml($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function excelDate($value)
{
    if (empty($value) || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('d-m-Y', $timestamp) : '';
}

function combinedContact($name, $phone, $email)
{
    $parts = array_filter(array(trim((string)$name), trim((string)$phone), trim((string)$email)), function ($value) {
        return $value !== '';
    });
    return implode(' - ', $parts);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px; vertical-align: top; }
        th { background-color: #87CEEB; font-weight: bold; white-space: nowrap; }
        td.nowrap { white-space: nowrap; }
        .text { mso-number-format:"\@"; }
    </style>
</head>
<body>
<table>
<thead>
<tr>
    <th>Initate Date</th>
    <th>AWB_No</th>
    <th>Pickup_ID_ Ref_no#</th>
    <th>Customer_ Call_ID</th>
    <th>Movement type</th>
    <th>Movement Category</th>
    <th>Location (F&amp;T)</th>
    <th>Customer_ Name</th>
    <th>Inititated_By</th>
    <th>Pickup_ From_Branch_ Code</th>
    <th>Pickup_ From_Branch_ Name</th>
    <th>Pickup_From_Branch_Address</th>
    <th>Pickup_From_ branch_Contact_Details</th>
    <th>From_Branch_city</th>
    <th>From_Branch_Pincode</th>
    <th>From_Branch_state</th>
    <th>From_Branch_GST No</th>
    <th>From_Branch_Zone</th>
    <th>From Location Type</th>
    <th>To_Branch_Code</th>
    <th>To_Branch_Name</th>
    <th>TO_Branch_Delivery_Address</th>
    <th>To_branch_Contact_Details</th>
    <th>To_Branch_city</th>
    <th>To_Branch_Pincode</th>
    <th>To_Branch_State</th>
    <th>To_Branch_GST_No</th>
    <th>To_Branch_Zone</th>
    <th>TO Location Type</th>
    <th>Main Assets_Type</th>
    <th>Sub Assets_Type</th>
    <th>Qty</th>
    <th>Asset_SR_No#</th>
    <th>PRIORITY</th>
    <th>Packing Instructions</th>
    <th>Pickup_Confirmation_Date_from_User</th>
    <th>AWB_Date</th>
    <th>Delivered_Date</th>
    <th>EWE_Status</th>
    <th>EWE_Status_ Date</th>
    <th>Pickup_Vendor_Align_Date</th>
    <th>Pickup_Vendor_name</th>
    <th>Dispatched_Through_Vendor_Name</th>
    <th>Dispatched_Through_Forwarding_No</th>
    <th>Dispatched_date</th>
    <th>Delivered_by_vendor</th>
    <th>Pickup_&amp;_Delivery_Exp#</th>
    <th>Value of Asset</th>
    <th>Visit_Charges</th>
    <th>Remark</th>
    <th>Bill No</th>
    <th>cost code</th>
</tr>
</thead>
<tbody>
<?php while ($row = mysqli_fetch_assoc($result)) { ?>
<tr>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['initate_date'])." ".$row['initiate_time']); ?></td>
    <td class="text"><?php echo excelHtml($row['awb_no']); ?></td>
    <td class="text"><?php echo excelHtml($row['pickup_id_ref_no']); ?></td>
    <td class="text"><?php echo excelHtml($row['customer_call_id']); ?></td>
    <td><?php echo excelHtml($row['movement_type']); ?></td>
    <td><?php echo excelHtml($row['movement_category']); ?></td>
    <td><?php echo excelHtml($row['location_f_and_t']); ?></td>
    <td><?php echo excelHtml($row['customer_name']); ?></td>
    <td><?php echo excelHtml($row['inititated_by']); ?></td>
    <td class="text"><?php echo excelHtml($row['pickup_from_branch_code']); ?></td>
    <td><?php echo excelHtml($row['pickup_from_branch_name']); ?></td>
    <td><?php echo excelHtml($row['pickup_from_branch_address']); ?></td>
    <td><?php echo excelHtml(combinedContact($row['contact_person_name'], $row['contact_details'], $row['contact_email_id'])); ?></td>
    <td><?php echo excelHtml(getcityname($conn, $row['from_branch_city'])); ?></td>
    <td class="text"><?php echo excelHtml($row['from_branch_pincode']); ?></td>
    <td><?php echo excelHtml(getstatename($conn, $row['from_branch_state'])); ?></td>
    <td class="text"><?php echo excelHtml($row['from_branch_gstno']); ?></td>
    <td><?php echo excelHtml($row['from_branch_zone']); ?></td>
    <td><?php echo excelHtml($row['from_location_type']); ?></td>
    <td class="text"><?php echo excelHtml($row['to_branch_code']); ?></td>
    <td><?php echo excelHtml($row['to_branch_name']); ?></td>
    <td><?php echo excelHtml($row['to_branch_delivery_address']); ?></td>
    <td><?php echo excelHtml(combinedContact($row['contact_person_name_to'], $row['contact_details_to'], $row['contact_email_id_to'])); ?></td>
    <td><?php echo excelHtml(getcityname($conn, $row['to_branch_city'])); ?></td>
    <td class="text"><?php echo excelHtml($row['to_branch_pincode']); ?></td>
    <td><?php echo excelHtml(getstatename($conn, $row['to_branch_state'])); ?></td>
    <td class="text"><?php echo excelHtml($row['to_branch_gst_no']); ?></td>
    <td><?php echo excelHtml($row['to_branch_zone']); ?></td>
    <td><?php echo excelHtml($row['to_location_type']); ?></td>
    <td><?php echo excelHtml(getassetname($conn, $row['assets_type'])); ?></td>
    <td><?php echo excelHtml($row['sub_asset_type']); ?></td>
    <td><?php echo excelHtml($row['asset_qty']); ?></td>
    <td class="text"><?php echo excelHtml($row['asset_sr_no']); ?></td>
    <td><?php echo excelHtml($row['priority_type']); ?></td>
    <td><?php echo excelHtml($row['packing_details']); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['pickup_confirmation_date_user'])); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['awb_date'])); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['delivered_date'])); ?></td>
    <td><?php echo excelHtml($row['ewe_status'] !== '' ? $row['ewe_status'] : $row['current_status']); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['ewe_status_date'] !== '0000-00-00 00:00:00' ? $row['ewe_status_date'] : $row['current_status_date'])); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['pickup_vendor_align_date'])); ?></td>
    <td><?php echo excelHtml(getvendorname($conn, $row['pickup_vendor_name'])); ?></td>
    <td><?php echo excelHtml(getvendorname($conn, $row['dispatched_through_vendor'])); ?></td>
    <td class="text"><?php echo excelHtml($row['dispatched_through_vendor_fwd_awb_no']); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['dispatched_date'])); ?></td>
    <td><?php echo excelHtml(getvendorname($conn, $row['delivered_by_vendor'])); ?></td>
    <td class="nowrap"><?php echo excelHtml(excelDate($row['pickup_delivery_exp'])); ?></td>
    <td><?php echo excelHtml($row['asset_value']); ?></td>
    <td><?php echo excelHtml($row['visit_charges']); ?></td>
    <td><?php echo excelHtml($row['remark']); ?></td>
    <td class="text"><?php echo excelHtml($row['bill_no']); ?></td>
    <td class="text"><?php echo excelHtml($row['cost_code']); ?></td>
</tr>
<?php } ?>
</tbody>
</table>
</body>
</html>

<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype   = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";

// Get and sanitize row ID
$record_id = isset($_GET['hdnId']) ? mysqli_real_escape_string($conn, $_GET['hdnId']) : "";

if (empty($record_id)) {
    die("❌ Error: Invalid or missing record ID.");
}

// Fetch LP Movement details
$sql = "SELECT * FROM lp_cartridge_movements WHERE id = '$record_id' LIMIT 1";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    die("❌ Error: No record found matching ID: " . htmlspecialchars($record_id));
}

$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>View LP Movement Details - #<?php echo $row['id']; ?></title>
<?php include "adminscripts.php"; ?>

<style>
    body {
        background-color: #f8f9fa;
    }
    .details-card {
        background: #ffffff;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        margin-top: 30px;
        margin-bottom: 30px;
        padding: 25px;
    }
    .section-title {
        font-size: 16px;
        font-weight: 700;
        text-transform: uppercase;
        color: #495057;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 5px;
        margin-bottom: 15px;
        margin-top: 20px;
    }
    .table-details th {
        width: 30%;
        background-color: #f1f3f5;
        color: #495057;
        font-weight: 600;
    }
    .table-details td, .table-details th {
        padding: 10px 15px !important;
        font-size: 13px;
        vertical-align: middle !important;
    }
    .badge-inward { background-color: #28a745; color: white; }
    .badge-outward { background-color: #fd7e14; color: white; }
    @media print {
        .no-print { display: none; }
        .details-card { box-shadow: none; margin: 0; padding: 0; }
    }
</style>
</head>

<body >


<div>
<div class="container-fluid">

    <div class="no-print">
        <?php 
        $mainTitleLink = "list_lp_movements.php";
        $mainTitle = "LP Movements Ledger";
        $subTitle = "View Details";
       
        ?>
    </div>

    <div class="details-card">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h3 class="mb-0 text-primary">LP Movement Profile <small class="text-muted">#<?php echo $row['id']; ?></small></h3>
            <div>
                <button onclick="window.print();" class="btn btn-secondary btn-sm mr-2">
                    <i class="fa fa-print"></i> Print Details
                </button>
                <a href="list_lp_movements.php" class="btn btn-dark btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="section-title">📦 Consignment & Material Info</div>
                <table class="table table-bordered table-details">
                    <tr>
                        <th>AWB Number</th>
                        <td class="font-weight-bold text-dark"><?php echo htmlspecialchars($row['awb_no']); ?></td>
                    </tr>
                    <tr>
                        <th>Challan Number</th>
                        <td><?php echo htmlspecialchars($row['challan_no'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Entry Date</th>
                        <td><?php echo (!empty($row['entry_date']) && $row['entry_date'] != '0000-00-00') ? date('d-M-Y', strtotime($row['entry_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Movement Type</th>
                        <td>
                            <span class="badge px-3 py-1 <?php echo ($row['movement_type'] == 'Inward') ? 'badge-inward' : 'badge-outward'; ?>">
                                <?php echo $row['movement_type']; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Item Description</th>
                        <td><?php echo htmlspecialchars($row['item_description'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Model Number</th>
                        <td><code class="text-danger font-weight-bold"><?php echo htmlspecialchars($row['model_no']); ?></code></td>
                    </tr>
                    <tr>
                        <th>Quantity</th>
                        <td class="font-weight-bold text-success"><?php echo (int)$row['qty']; ?></td>
                    </tr>
                </table>
                
                <div class="section-title">🏢 Client / Destination Information</div>
                <table class="table table-bordered table-details">
                    <tr>
                        <th>Company Name</th>
                        <td><?php echo htmlspecialchars($row['company_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Branch Code</th>
                        <td><?php echo htmlspecialchars($row['branch_code'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Full Address</th>
                        <td><?php echo $row['full_address']; ?></td>
                    </tr>
                    <tr>
                        <th>City / State / Pin</th>
                        <td>
                            <?php echo htmlspecialchars($row['city']); ?>, 
                            <?php echo htmlspecialchars($row['state']); ?> - 
                            <?php echo htmlspecialchars($row['pin_code']); ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Contact Person</th>
                        <td><?php echo htmlspecialchars($row['contact_person_name'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Contact Number</th>
                        <td><?php echo htmlspecialchars($row['contact_number'] ?: 'N/A'); ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-md-6">
                <div class="section-title">⚙️ Processing & Status Details</div>
                <table class="table table-bordered table-details">
                    <tr>
                        <th>Current Status</th>
                        <td>
                            <span class="badge badge-info px-3 py-1 font-weight-bold">
                                <?php echo htmlspecialchars($row['movement_status'] ?: 'Pending'); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Status Update Date</th>
                        <td><?php echo (!empty($row['current_status_date']) && $row['current_status_date'] != '0000-00-00 00:00:00') ? date('d-M-Y h:i A', strtotime($row['current_status_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Latest Remark</th>
                        <td><em><?php echo htmlspecialchars($row['remark'] ?: 'No remark added'); ?></em></td>
                    </tr>
                    <tr>
                        <th>Uploaded / Managed By</th>
                        <td>User ID: <?php echo htmlspecialchars($row['uploaded_by'] ?: 'System'); ?></td>
                    </tr>
                    <tr>
                        <th>Docket Generated?</th>
                        <td>
                            <?php if(($row['docket_status'] ?? 'N') == 'Y'): ?>
                                <span class="text-success font-weight-bold"><i class="fa fa-check-circle"></i> Yes</span>
                            <?php else: ?>
                                <span class="text-muted"><i class="fa fa-times-circle"></i> No</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <div class="section-title">🚚 Logistic & Vendor Tracking</div>
                <table class="table table-bordered table-details">
                    <tr>
                        <th>Pickup Vendor</th>
                        <td><?php echo isset($row['pickup_vendor_name']) && $row['pickup_vendor_name'] ? getvendorname($conn, $row['pickup_vendor_name']) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Pickup Confirm Date</th>
                        <td><?php echo (!empty($row['pickup_confirmation_date_user']) && $row['pickup_confirmation_date_user'] != '0000-00-00 00:00:00') ? date('d-M-Y', strtotime($row['pickup_confirmation_date_user'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Vendor Align Date</th>
                        <td><?php echo (!empty($row['pickup_vendor_align_date']) && $row['pickup_vendor_align_date'] != '0000-00-00 00:00:00') ? date('d-M-Y', strtotime($row['pickup_vendor_align_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Actual Pickup Date</th>
                        <td><?php echo (!empty($row['pickup_date']) && $row['pickup_date'] != '0000-00-00 00:00:00') ? date('d-M-Y', strtotime($row['pickup_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Forwarding Vendor</th>
                        <td><?php echo isset($row['dispatched_through_vendor']) && $row['dispatched_through_vendor'] ? getvendorname($conn, $row['dispatched_through_vendor']) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Forwarding No (AWB)</th>
                        <td><?php echo htmlspecialchars($row['dispatched_through_vendor_fwd_awb_no'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Dispatched Date</th>
                        <td><?php echo (!empty($row['dispatched_date']) && $row['dispatched_date'] != '0000-00-00 00:00:00') ? date('d-M-Y', strtotime($row['dispatched_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Delivered Date</th>
                        <td><?php echo (!empty($row['delivered_date']) && $row['delivered_date'] != '0000-00-00 00:00:00') ? date('d-M-Y', strtotime($row['delivered_date'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Delivered Carrier / Person</th>
                        <td><?php echo htmlspecialchars($row['delivered_by_vendor'] ?: 'N/A'); ?></td>
                    </tr>
                </table>
            </div>
        </div>

    </div>

</div>
<?php include "bottomscript.php"; ?>
</div>

</body>
</html>
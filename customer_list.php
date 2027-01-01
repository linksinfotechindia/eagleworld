<?php
include "db/mysql.php";
include "adminprotect.php";

if (isset($conn) && $conn) {
    mysqli_set_charset($conn, "utf8mb4");
}

$loginid = isset($_SESSION['adminlogin_id']) ? (int)$_SESSION['adminlogin_id'] : 0;
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

$pageheading = "Customer List & Billing Details";

/* 1. Fetch all active customers */
$customers = array();
$customerQuery = "SELECT id, customer_name, client_code 
                  FROM customer_master 
                  WHERE isactive = 1 
                  ORDER BY customer_name ASC";

$customerResult = mysqli_query($conn, $customerQuery);

if (!$customerResult) {
    die("Customer Query Failed: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($customerResult)) {
    $cust_id = (int)$row['id'];
    $customers[$cust_id] = $row;
    $customers[$cust_id]['contacts'] = array();
    $customers[$cust_id]['gst'] = array();
}

/* 2. Fetch all contact details */
if (!empty($customers)) {
    $contactQuery = "SELECT * FROM billing_customer_contacts 
                     ORDER BY is_primary DESC, contact_name ASC";

    $contactResult = mysqli_query($conn, $contactQuery);

    if (!$contactResult) {
        die("Contact Query Failed: " . mysqli_error($conn));
    }

    while ($row = mysqli_fetch_assoc($contactResult)) {
        $c_id = (int)$row['customer_id'];
        if (isset($customers[$c_id])) {
            $customers[$c_id]['contacts'][] = $row;
        }
    }

    /* 3. Fetch all statewise GST details with state and branch names */
    $gstQuery = "SELECT g.*, s.statename, b.branch_name 
                 FROM billing_customer_gst_details g
                 LEFT JOIN state_master s ON g.state_id = s.id
                 LEFT JOIN branch_master b ON g.branch_id = b.id
                 WHERE g.is_active = 1
                 ORDER BY s.statename ASC";

    $gstResult = mysqli_query($conn, $gstQuery);

    if (!$gstResult) {
        die("GST Query Failed: " . mysqli_error($conn));
    }

    while ($row = mysqli_fetch_assoc($gstResult)) {
        $g_cust_id = (int)$row['customer_id'];
        if (isset($customers[$g_cust_id])) {
            $customers[$g_cust_id]['gst'][] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo $pageheading; ?></title>
    <?php include "adminscripts.php"; ?>
    <style>
        .clickable-row {
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .clickable-row:hover {
            background-color: #f8f9fa !important;
        }
        .detail-card {
            border: 1px solid #dee2e6;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            background-color: #ffffff;
        }
        .badge-primary-contact {
            background-color: #28a745;
            color: #fff;
            font-size: 10px;
            padding: 3px 6px;
            border-radius: 3px;
        }
        .table-nested th {
            background-color: #e9ecef;
            font-size: 12px;
            text-transform: uppercase;
        }
        .table-nested td {
            font-size: 13px;
        }
		
		a,
a:hover,
a:focus,
a:active {
    text-decoration: none !important;
    border-bottom: none !important;
    box-shadow: none !important;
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
        $subTitle = $pageheading;
        include "adminbreadcrumb.php";
        ?>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa fa-list"></i> <?php echo $pageheading; ?></span>
                <a href="billing_customer_management.php" class="btn btn-sm btn-primary">
                    <i class="fa fa-plus"></i> Add Customer Billing Details
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="customerTable">
                        <thead class="thead-dark">
                            <tr>
                                <th style="width: 50px;" class="text-center">#</th>
                                <th>Client Code</th>
                                <th>Customer Name <small class="text-warning">(Click name to view details)</small></th>
                                <th class="text-center">Total Contacts</th>
                                <th class="text-center">GST Registrations</th>
                                <th class="text-center" style="width: 100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($customers)) { 
                                $srNo = 1;
                                foreach ($customers as $cId => $cust) { 
                            ?>
                                <tr class="clickable-row">
                                    <td class="text-center"><?php echo $srNo++; ?></td>
                                    <td>
                                        <span class="badge badge-secondary">
                                            <?php echo !empty($cust['client_code']) ? htmlspecialchars($cust['client_code']) : 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0);" 
                                           class="font-weight-bold text-primary toggle-details" 
                                           data-target="#detail-row-<?php echo $cId; ?>">
                                            <i class="fa fa-plus-circle text-success mr-1 toggle-icon"></i>
                                            <?php echo htmlspecialchars($cust['customer_name']); ?>
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info">
                                            <?php echo count($cust['contacts']); ?> Contacts
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-success">
                                            <?php echo count($cust['gst']); ?> GST Locations
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-info toggle-details" 
                                                data-target="#detail-row-<?php echo $cId; ?>">
                                            <i class="fa fa-eye"></i> Details
                                        </button>
                                    </td>
                                </tr>

                                <!-- Expandable Details Row -->
                                <tr id="detail-row-<?php echo $cId; ?>" class="collapse bg-light">
                                    <td colspan="6" class="p-3">
                                        <div class="detail-card p-3">
                                            <h5 class="border-bottom pb-2 text-dark mb-3">
                                                <i class="fa fa-building text-primary"></i> 
                                                <?php echo htmlspecialchars($cust['customer_name']); ?>
                                                <?php if (!empty($cust['client_code'])) { ?>
                                                    <small class="text-muted">(Code: <?php echo htmlspecialchars($cust['client_code']); ?>)</small>
                                                <?php } ?>
                                            </h5>

                                            <!-- 1. Contact Persons Table -->
                                            <div class="mb-4">
                                                <h6 class="text-secondary font-weight-bold">
                                                    <i class="fa fa-users"></i> Contact Persons Details
                                                </h6>
                                                <?php if (!empty($cust['contacts'])) { ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-nested mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>Contact Name</th>
                                                                    <th>Email ID</th>
                                                                    <th>Contact No</th>
                                                                    <th>Department</th>
                                                                    <th>Designation</th>
                                                                    <th>Zone</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($cust['contacts'] as $contact) { ?>
                                                                    <tr>
                                                                        <td>
                                                                            <strong><?php echo htmlspecialchars($contact['contact_name']); ?></strong>
                                                                            <?php if (!empty($contact['is_primary'])) { ?>
                                                                                <span class="badge-primary-contact ml-1">PRIMARY</span>
                                                                            <?php } ?>
                                                                        </td>
                                                                        <td><?php echo htmlspecialchars($contact['email_id'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($contact['contact_no'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($contact['department'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($contact['designation'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($contact['zone'] ?: '-'); ?></td>
                                                                    </tr>
                                                                <?php } ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php } else { ?>
                                                    <p class="text-muted small mb-0"><i class="fa fa-info-circle"></i> No contact persons recorded for this customer.</p>
                                                <?php } ?>
                                            </div>

                                            <!-- 2. Statewise GST Details Table -->
                                            <div>
                                                <h6 class="text-secondary font-weight-bold">
                                                    <i class="fa fa-map-marker"></i> Statewise GST & Branch Details
                                                </h6>
                                                <?php if (!empty($cust['gst'])) { ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-nested mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>State</th>
                                                                    <th>Branch</th>
                                                                    <th>GST Number</th>
                                                                    <th>Address</th>
                                                                    <th>GST Contact Person</th>
                                                                    <th>Email ID</th>
                                                                    <th>Contact No</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($cust['gst'] as $gst) { ?>
                                                                    <tr>
                                                                        <td><strong class="text-dark"><?php echo htmlspecialchars($gst['statename'] ?: '-'); ?></strong></td>
                                                                        <td><?php echo htmlspecialchars($gst['branch_name'] ?: '-'); ?></td>
                                                                        <td><span class="badge badge-warning text-dark"><?php echo htmlspecialchars($gst['gst_no'] ?: '-'); ?></span></td>
                                                                        <td><small><?php echo nl2br(htmlspecialchars($gst['address'] ?: '-')); ?></small></td>
                                                                        <td><?php echo htmlspecialchars($gst['contact_person'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($gst['email_id'] ?: '-'); ?></td>
                                                                        <td><?php echo htmlspecialchars($gst['contact_no'] ?: '-'); ?></td>
                                                                    </tr>
                                                                <?php } ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php } else { ?>
                                                    <p class="text-muted small mb-0"><i class="fa fa-info-circle"></i> No GST details recorded for this customer.</p>
                                                <?php } ?>
                                            </div>

                                        </div>
                                    </td>
                                </tr>
                            <?php } 
                            } else { ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted p-4">No customers found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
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
$(document).ready(function() {
    $(document).on('click', '.toggle-details', function(e) {
        e.preventDefault();
        var targetSelector = $(this).data('target');
        var targetRow = $(targetSelector);
        var parentRow = $(this).closest('tr');
        var icon = parentRow.find('.toggle-icon');

        if (targetRow.hasClass('show')) {
            targetRow.collapse('hide');
            icon.removeClass('fa-minus-circle text-danger').addClass('fa-plus-circle text-success');
        } else {
            $('.collapse.show').not(targetRow).collapse('hide');
            $('.toggle-icon').removeClass('fa-minus-circle text-danger').addClass('fa-plus-circle text-success');

            targetRow.collapse('show');
            icon.removeClass('fa-plus-circle text-success').addClass('fa-minus-circle text-danger');
        }
    });
});
</script>
</body>
</html>
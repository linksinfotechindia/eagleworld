<?php
include "db/mysql.php";
include "adminprotect.php";

// Ensure UTF-8 encoding so json_encode and htmlspecialchars do not break
if (isset($conn) && $conn) {
    mysqli_set_charset($conn, "utf8mb4");
}

$loginid = isset($_SESSION['adminlogin_id']) ? (int)$_SESSION['adminlogin_id'] : 0;
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

$pageheading  = "Customer Billing Management";
$errorMessage = "";

function postedArray($key)
{
    return isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : array();
}

/* Existing customers from original customer_master table */
$customers = array();
$customerResult = mysqli_query(
    $conn,
    "SELECT id, customer_name, client_code
     FROM customer_master
     WHERE isactive = 1 ORDER BY customer_name ASC"
);
if ($customerResult) {
    while ($row = mysqli_fetch_assoc($customerResult)) {
        $customers[] = $row;
    }
}

/* State master - Check both isactive and is_active column names */
$states = array();
$stateResult = mysqli_query(
    $conn,
    "SELECT id, statename
     FROM state_master
     WHERE isactive = 1 ORDER BY statename ASC"
);
if (!$stateResult) {
    // Fallback if isactive column doesn't exist
    $stateResult = mysqli_query($conn, "SELECT id, statename FROM state_master ORDER BY statename ASC");
}
if ($stateResult) {
    while ($row = mysqli_fetch_assoc($stateResult)) {
        $states[] = $row;
    }
}

/* Branch master used for statewise GST details */
$branches = array();
$branchResult = mysqli_query(
    $conn,
    "SELECT id, branch_name, state_id
     FROM branch_master
     WHERE isactive = 1 ORDER BY branch_name ASC"
);
if (!$branchResult) {
    // Fallback if isactive column doesn't exist
    $branchResult = mysqli_query($conn, "SELECT id, branch_name, state_id FROM branch_master ORDER BY branch_name ASC");
}
if ($branchResult) {
    while ($row = mysqli_fetch_assoc($branchResult)) {
        $branches[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $customerId = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
    $createdAt  = date('Y-m-d H:i:s');
    $ipAddress  = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

    if ($customerId <= 0) {
        $errorMessage = "Please select a customer.";
    }

    if ($errorMessage === '') {
        $verifyCustomer = mysqli_prepare(
            $conn,
            "SELECT id FROM customer_master WHERE id = ? AND isactive = 1 LIMIT 1"
        );
        if ($verifyCustomer) {
            mysqli_stmt_bind_param($verifyCustomer, "i", $customerId);
            mysqli_stmt_execute($verifyCustomer);
            mysqli_stmt_store_result($verifyCustomer);

            if (mysqli_stmt_num_rows($verifyCustomer) === 0) {
                $errorMessage = "Selected customer was not found.";
            }
            mysqli_stmt_close($verifyCustomer);
        }
    }

    if ($errorMessage === '') {
        mysqli_begin_transaction($conn);

        try {
            /* Customer contact details */
            $contactNames  = postedArray('contact_name');
            $contactEmails = postedArray('contact_email');
            $contactNos    = postedArray('contact_no');
            $departments   = postedArray('department');
            $designations  = postedArray('designation');
            $zones         = postedArray('zone');

            $contactStmt = mysqli_prepare(
                $conn,
                "INSERT INTO billing_customer_contacts
                (customer_id, contact_name, email_id, contact_no, department, designation, zone,
                 is_primary, is_active, created_by, created_ip, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)"
            );

            if (!$contactStmt) {
                throw new Exception(mysqli_error($conn));
            }

            $savedContactCount = 0;
            foreach ($contactNames as $index => $contactNameValue) {
                $contactName = trim($contactNameValue);
                $email       = trim(isset($contactEmails[$index]) ? $contactEmails[$index] : '');
                $contactNo   = trim(isset($contactNos[$index]) ? $contactNos[$index] : '');
                $department  = trim(isset($departments[$index]) ? $departments[$index] : '');
                $designation = trim(isset($designations[$index]) ? $designations[$index] : '');
                $zone        = trim(isset($zones[$index]) ? $zones[$index] : '');

                if ($contactName === '' && $email === '' && $contactNo === '' &&
                    $department === '' && $designation === '' && $zone === '') {
                    continue;
                }

                if ($contactName === '') {
                    throw new Exception("Contact name is required in every entered contact row.");
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Invalid contact email address: " . $email);
                }

                $isPrimary = ($savedContactCount === 0) ? 1 : 0;

                mysqli_stmt_bind_param(
                    $contactStmt,
                    "issssssiiss",
                    $customerId,
                    $contactName,
                    $email,
                    $contactNo,
                    $department,
                    $designation,
                    $zone,
                    $isPrimary,
                    $loginid,
                    $ipAddress,
                    $createdAt
                );

                if (!mysqli_stmt_execute($contactStmt)) {
                    throw new Exception(mysqli_stmt_error($contactStmt));
                }
                $savedContactCount++;
            }
            mysqli_stmt_close($contactStmt);

            /* Statewise GST details */
            $gstStateIds       = postedArray('gst_state_id');
            $gstBranchIds      = postedArray('gst_branch_id');
            $gstAddresses      = postedArray('gst_address');
            $gstNumbers        = postedArray('gst_no');
            $gstContactPersons = postedArray('gst_contact_person');
            $gstEmails         = postedArray('gst_email');
            $gstContactNos     = postedArray('gst_contact_no');

            $gstStmt = mysqli_prepare(
                $conn,
                "INSERT INTO billing_customer_gst_details
                (customer_id, state_id, branch_id, address, gst_no, contact_person, email_id,
                 contact_no, is_active, created_by, created_ip, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)"
            );

            if (!$gstStmt) {
                throw new Exception(mysqli_error($conn));
            }

            foreach ($gstStateIds as $index => $stateIdValue) {
                $stateId       = (int)$stateIdValue;
                $branchId      = isset($gstBranchIds[$index]) ? (int)$gstBranchIds[$index] : 0;
                $address       = trim(isset($gstAddresses[$index]) ? $gstAddresses[$index] : '');
                $gstNo         = strtoupper(trim(isset($gstNumbers[$index]) ? $gstNumbers[$index] : ''));
                $contactPerson = trim(isset($gstContactPersons[$index]) ? $gstContactPersons[$index] : '');
                $email         = trim(isset($gstEmails[$index]) ? $gstEmails[$index] : '');
                $contactNo     = trim(isset($gstContactNos[$index]) ? $gstContactNos[$index] : '');

                if ($stateId === 0 && $branchId === 0 && $address === '' && $gstNo === '' &&
                    $contactPerson === '' && $email === '' && $contactNo === '') {
                    continue;
                }

                if ($stateId <= 0 || $branchId <= 0 || $address === '' || $gstNo === '') {
                    throw new Exception("State, branch, address and GST number are required in every entered GST row.");
                }

                if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstNo)) {
                    throw new Exception("Invalid GST number format: " . $gstNo);
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Invalid GST contact email address: " . $email);
                }

                mysqli_stmt_bind_param(
                    $gstStmt,
                    "iiisssssiss",
                    $customerId,
                    $stateId,
                    $branchId,
                    $address,
                    $gstNo,
                    $contactPerson,
                    $email,
                    $contactNo,
                    $loginid,
                    $ipAddress,
                    $createdAt
                );

                if (!mysqli_stmt_execute($gstStmt)) {
                    if (mysqli_stmt_errno($gstStmt) == 1062) {
                        throw new Exception("GST number already exists: " . $gstNo);
                    }
                    throw new Exception(mysqli_stmt_error($gstStmt));
                }
            }
            mysqli_stmt_close($gstStmt);

            if ($savedContactCount === 0 && count(array_filter($gstStateIds)) === 0) {
                throw new Exception("Please enter at least one contact or one statewise GST detail.");
            }

            mysqli_commit($conn);
            $_SESSION['msg'] = "Customer billing details saved successfully.";
            header("Location: addcustomer_billing.php");
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $errorMessage = $e->getMessage();
        }
    }
}

$postedContacts = array();
if (!empty($_POST['contact_name']) && is_array($_POST['contact_name'])) {
    foreach ($_POST['contact_name'] as $i => $value) {
        $postedContacts[] = array(
            'contact_name'  => $value,
            'contact_email' => isset($_POST['contact_email'][$i]) ? $_POST['contact_email'][$i] : '',
            'contact_no'    => isset($_POST['contact_no'][$i]) ? $_POST['contact_no'][$i] : '',
            'department'    => isset($_POST['department'][$i]) ? $_POST['department'][$i] : '',
            'designation'   => isset($_POST['designation'][$i]) ? $_POST['designation'][$i] : '',
            'zone'          => isset($_POST['zone'][$i]) ? $_POST['zone'][$i] : ''
        );
    }
}
if (empty($postedContacts)) {
    $postedContacts[] = array();
}

$postedGstRows = array();
if (!empty($_POST['gst_state_id']) && is_array($_POST['gst_state_id'])) {
    foreach ($_POST['gst_state_id'] as $i => $value) {
        $postedGstRows[] = array(
            'gst_state_id'       => $value,
            'gst_branch_id'      => isset($_POST['gst_branch_id'][$i]) ? $_POST['gst_branch_id'][$i] : '',
            'gst_address'        => isset($_POST['gst_address'][$i]) ? $_POST['gst_address'][$i] : '',
            'gst_no'             => isset($_POST['gst_no'][$i]) ? $_POST['gst_no'][$i] : '',
            'gst_contact_person' => isset($_POST['gst_contact_person'][$i]) ? $_POST['gst_contact_person'][$i] : '',
            'gst_email'          => isset($_POST['gst_email'][$i]) ? $_POST['gst_email'][$i] : '',
            'gst_contact_no'     => isset($_POST['gst_contact_no'][$i]) ? $_POST['gst_contact_no'][$i] : ''
        );
    }
}
if (empty($postedGstRows)) {
    $postedGstRows[] = array();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Customer Billing Management</title>
    <?php include "adminscripts.php"; ?>
    <style>
        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            margin-bottom: 0;
            background: #343a40;
            color: #fff;
            border-radius: 4px 4px 0 0;
        }
        .details-table th {
            background: #f2f4f7;
            white-space: nowrap;
            font-size: 13px;
            vertical-align: middle;
        }
        .details-table td { vertical-align: middle; min-width: 135px; }
        .details-table .action-column { min-width: 75px; width: 75px; text-align: center; }
        .details-table textarea { min-width: 220px; }
        .add-row-btn { color: #fff !important; }
        .required-label:after { content: " *"; color: #dc3545; }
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
        $subTitle = "Customer Billing Management";
        include "adminbreadcrumb.php";
        ?>

        <?php if ($errorMessage !== '') { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php } ?>

        <?php if (isset($_SESSION['msg']) && $_SESSION['msg'] !== '') { ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['msg']); unset($_SESSION['msg']); ?>
            </div>
        <?php } ?>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="billingCustomerForm">
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fa fa-building"></i> <?php echo $pageheading; ?>
                </div>
                <div class="card-body">
                    <div class="form-group row mb-0">
                        <label class="col-md-3 col-form-label required-label">Customer Name</label>
                        <div class="col-md-7">
                            <select name="customer_id" id="customer_id" class="form-control" required>
                                <option value="">Select Customer</option>
                                <?php foreach ($customers as $customer) { ?>
                                    <option value="<?php echo (int)$customer['id']; ?>"
                                        <?php echo ((string)($_POST['customer_id'] ?? '') === (string)$customer['id']) ? 'selected' : ''; ?>>
                                        <?php
                                        echo htmlspecialchars($customer['customer_name']);
                                        if (!empty($customer['client_code'])) {
                                            echo ' (' . htmlspecialchars($customer['client_code']) . ')';
                                        }
                                        ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="section-heading">
                    <strong><i class="fa fa-users"></i> Customer Contact Details</strong>
                    <button type="button" class="btn btn-success btn-sm add-row-btn" id="addContactRow">
                        <i class="fa fa-plus"></i> Add Contact
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered details-table mb-0" id="contactTable">
                            <thead>
                                <tr>
                                    <th>Contact Name</th>
                                    <th>Email ID</th>
                                    <th>Contact No</th>
                                    <th>Department</th>
                                    <th>Designation</th>
                                    <th>Zone</th>
                                    <th class="action-column">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($postedContacts as $contact) { ?>
                                <tr class="contact-row">
                                    <td><input type="text" name="contact_name[]" class="form-control" value="<?php echo htmlspecialchars($contact['contact_name'] ?? ''); ?>"></td>
                                    <td><input type="email" name="contact_email[]" class="form-control" value="<?php echo htmlspecialchars($contact['contact_email'] ?? ''); ?>"></td>
                                    <td><input type="text" name="contact_no[]" maxlength="20" class="form-control" value="<?php echo htmlspecialchars($contact['contact_no'] ?? ''); ?>"></td>
                                    <td><input type="text" name="department[]" class="form-control" value="<?php echo htmlspecialchars($contact['department'] ?? ''); ?>"></td>
                                    <td><input type="text" name="designation[]" class="form-control" value="<?php echo htmlspecialchars($contact['designation'] ?? ''); ?>"></td>
                                    <td><input type="text" name="zone[]" class="form-control" value="<?php echo htmlspecialchars($contact['zone'] ?? ''); ?>"></td>
                                    <td class="action-column">
                                        <button type="button" class="btn btn-danger btn-sm remove-contact-row" title="Remove row">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="section-heading">
                    <strong><i class="fa fa-map-marker"></i> Statewise GST Details</strong>
                    <button type="button" class="btn btn-success btn-sm add-row-btn" id="addGstRow">
                        <i class="fa fa-plus"></i> Add GST Detail
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered details-table mb-0" id="gstTable">
                            <thead>
                                <tr>
                                    <th>State Name</th>
                                    <th>Branch Name</th>
                                    <th>Address</th>
                                    <th>GST No</th>
                                    <th>Contact Person</th>
                                    <th>Email ID</th>
                                    <th>Contact No</th>
                                    <th class="action-column">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($postedGstRows as $gstRow) { ?>
                                <tr class="gst-row">
                                    <td>
                                        <select name="gst_state_id[]" class="form-control gst-state">
                                            <option value="">Select State</option>
                                            <?php foreach ($states as $state) { ?>
                                                <option value="<?php echo (int)$state['id']; ?>"
                                                    <?php echo ((string)($gstRow['gst_state_id'] ?? '') === (string)$state['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($state['statename']); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="gst_branch_id[]" class="form-control gst-branch" data-selected="<?php echo htmlspecialchars($gstRow['gst_branch_id'] ?? ''); ?>">
                                            <option value="">Select Branch</option>
                                        </select>
                                    </td>
                                    <td><textarea name="gst_address[]" rows="2" class="form-control"><?php echo htmlspecialchars($gstRow['gst_address'] ?? ''); ?></textarea></td>
                                    <td><input type="text" name="gst_no[]" maxlength="15" class="form-control text-uppercase" value="<?php echo htmlspecialchars($gstRow['gst_no'] ?? ''); ?>"></td>
                                    <td><input type="text" name="gst_contact_person[]" class="form-control" value="<?php echo htmlspecialchars($gstRow['gst_contact_person'] ?? ''); ?>"></td>
                                    <td><input type="email" name="gst_email[]" class="form-control" value="<?php echo htmlspecialchars($gstRow['gst_email'] ?? ''); ?>"></td>
                                    <td><input type="text" name="gst_contact_no[]" maxlength="20" class="form-control" value="<?php echo htmlspecialchars($gstRow['gst_contact_no'] ?? ''); ?>"></td>
                                    <td class="action-column">
                                        <button type="button" class="btn btn-danger btn-sm remove-gst-row" title="Remove row">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body text-right">
                    <button type="submit" name="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save Details
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fa fa-refresh"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php include "adminfooter.php"; ?>
    <a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
    <?php include "logoutpopup.php"; ?>
    <?php include "bottomscript.php"; ?>
</div>

<script>
// JSON Encoding with fallback to prevent JS execution break
var billingBranches = <?php echo json_encode(!empty($branches) ? $branches : array(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> || [];

function escapeOptionText(value) {
    return $('<div>').text(value == null ? '' : value).html();
}

function loadBranchesForRow(row) {
    var stateId = $(row).find('.gst-state').val();
    var branchSelect = $(row).find('.gst-branch');
    var selectedBranch = branchSelect.attr('data-selected') || '';
    var options = '<option value="">Select Branch</option>';

    if (Array.isArray(billingBranches)) {
        $.each(billingBranches, function(index, branch) {
            if (stateId !== '' && String(branch.state_id) === String(stateId)) {
                var selected = String(branch.id) === String(selectedBranch) ? ' selected' : '';
                options += '<option value="' + branch.id + '"' + selected + '>' +
                    escapeOptionText(branch.branch_name) + '</option>';
            }
        });
    }

    branchSelect.html(options);
    branchSelect.attr('data-selected', '');
}

function clearRowFields(row) {
    $(row).find('input, textarea').val('');
    $(row).find('select').val('');
    $(row).find('.gst-branch').html('<option value="">Select Branch</option>');
}

$(document).ready(function() {
    // Initial branch loading for existing rows
    $('#gstTable tbody tr').each(function() {
        loadBranchesForRow(this);
    });

    // Delegated click event for Add Contact
    $(document).on('click', '#addContactRow', function(e) {
        e.preventDefault();
        var firstRow = $('#contactTable tbody tr:first');
        if (firstRow.length > 0) {
            var newRow = firstRow.clone(true);
            clearRowFields(newRow);
            $('#contactTable tbody').append(newRow);
        }
    });

    // Delegated click event for Add GST Row
    $(document).on('click', '#addGstRow', function(e) {
        e.preventDefault();
        var firstRow = $('#gstTable tbody tr:first');
        if (firstRow.length > 0) {
            var newRow = firstRow.clone(true);
            clearRowFields(newRow);
            $(newRow).find('.gst-branch').attr('data-selected', '');
            $('#gstTable tbody').append(newRow);
        }
    });

    // Remove Contact Row
    $(document).on('click', '.remove-contact-row', function(e) {
        e.preventDefault();
        var tbody = $('#contactTable tbody');
        if (tbody.find('tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            clearRowFields($(this).closest('tr'));
        }
    });

    // Remove GST Row
    $(document).on('click', '.remove-gst-row', function(e) {
        e.preventDefault();
        var tbody = $('#gstTable tbody');
        if (tbody.find('tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            clearRowFields($(this).closest('tr'));
        }
    });

    // State change event for loading dynamic branches
    $(document).on('change', '.gst-state', function() {
        var row = $(this).closest('tr');
        row.find('.gst-branch').attr('data-selected', '');
        loadBranchesForRow(row);
    });
});
</script>
</body>
</html>
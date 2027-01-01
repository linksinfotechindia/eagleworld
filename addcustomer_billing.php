<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid    = isset($_SESSION['adminlogin_id']) ? (int)$_SESSION['adminlogin_id'] : 0;
$itype      = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

$pageheading = "Add Billing Customer";
$errorMessage = "";

/*
 * IMPORTANT:
 * The following dropdown queries assume:
 * state_master: id, state_name
 * branch_master: id, branch_name, state_id
 * Change only these queries/array keys if your existing column names differ.
 */
$states = [];
$stateResult = mysqli_query($conn, "SELECT id, state_name FROM state_master WHERE isactive = 1 ORDER BY state_name ASC");
if ($stateResult) {
    while ($row = mysqli_fetch_assoc($stateResult)) {
        $states[] = $row;
    }
}

$branches = [];
$branchResult = mysqli_query($conn, "SELECT id, branch_name, state_id FROM branch_master WHERE isactive = 1 ORDER BY branch_name ASC");
if ($branchResult) {
    while ($row = mysqli_fetch_assoc($branchResult)) {
        $branches[] = $row;
    }
}

function postArrayValue($key)
{
    return isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $clientName     = trim($_POST['client_name'] ?? '');
    $clientCode     = strtoupper(trim($_POST['client_code'] ?? ''));
    $primaryContact = trim($_POST['primary_contact'] ?? '');
    $billingAddress = trim($_POST['billing_address'] ?? '');
    $createdAt      = date('Y-m-d H:i:s');
    $ipAddress      = $_SERVER['REMOTE_ADDR'] ?? '';
    $logoFileName   = '';

    if ($clientName === '' || $clientCode === '' || $billingAddress === '') {
        $errorMessage = "Customer name, customer code and primary billing address are required.";
    }

    if ($errorMessage === '') {
        $check = mysqli_prepare($conn, "SELECT id FROM customer_master WHERE client_code = ? LIMIT 1");
        mysqli_stmt_bind_param($check, "s", $clientCode);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $errorMessage = "Customer code already exists. Please enter a unique customer code.";
        }
        mysqli_stmt_close($check);
    }

    if ($errorMessage === '' && isset($_FILES['pic']) && $_FILES['pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['pic']['error'] !== UPLOAD_ERR_OK) {
            $errorMessage = "Customer logo upload failed.";
        } else {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $extension = strtolower(pathinfo($_FILES['pic']['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, $allowedExtensions, true)) {
                $errorMessage = "Only JPG, JPEG, PNG and WEBP logo files are allowed.";
            } else {
                $random = time() . '_' . mt_rand(1000, 9999);
                $uploaded = uploadFileWidthoutResizenew("pic", "images/", $random, "addcustomer_billing.php");

                if (is_array($uploaded)) {
                    $logoFileName = (string)reset($uploaded);
                }

                if ($logoFileName === '') {
                    $errorMessage = "Unable to save the uploaded customer logo.";
                }
            }
        }
    }

    if ($errorMessage === '') {
        mysqli_begin_transaction($conn);

        try {
            $customerSql = "INSERT INTO customer_master
                (customer_name, client_code, client_logo, primary_contact, billing_address, isactive, createtime)
                VALUES (?, ?, ?, ?, ?, 1, ?)";

            $customerStmt = mysqli_prepare($conn, $customerSql);
            if (!$customerStmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $customerStmt,
                "ssssss",
                $clientName,
                $clientCode,
                $logoFileName,
                $primaryContact,
                $billingAddress,
                $createdAt
            );

            if (!mysqli_stmt_execute($customerStmt)) {
                throw new Exception(mysqli_stmt_error($customerStmt));
            }

            $customerId = mysqli_insert_id($conn);
            mysqli_stmt_close($customerStmt);

            /* Save multiple customer contacts */
            $contactNames = postArrayValue('contact_name');
            $contactEmails = postArrayValue('contact_email');
            $contactNos = postArrayValue('contact_no');
            $departments = postArrayValue('department');
            $designations = postArrayValue('designation');
            $zones = postArrayValue('zone');

            $contactStmt = mysqli_prepare($conn, "INSERT INTO billing_customer_contacts
                (customer_id, contact_name, email_id, contact_no, department, designation, zone, is_primary, is_active, created_by, created_ip, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)");

            if (!$contactStmt) {
                throw new Exception(mysqli_error($conn));
            }

            foreach ($contactNames as $index => $contactNameRaw) {
                $contactName = trim($contactNameRaw);
                $email = trim($contactEmails[$index] ?? '');
                $contactNo = trim($contactNos[$index] ?? '');
                $department = trim($departments[$index] ?? '');
                $designation = trim($designations[$index] ?? '');
                $zone = trim($zones[$index] ?? '');
                $isPrimary = ($index === 0) ? 1 : 0;

                if ($contactName === '' && $email === '' && $contactNo === '') {
                    continue;
                }

                if ($contactName === '') {
                    throw new Exception("Contact name is required for every entered contact row.");
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Invalid email address entered for contact: " . $contactName);
                }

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
            }
            mysqli_stmt_close($contactStmt);

            /* Save multiple statewise GST records */
            $gstStateIds = postArrayValue('gst_state_id');
            $gstBranchIds = postArrayValue('gst_branch_id');
            $gstAddresses = postArrayValue('gst_address');
            $gstNumbers = postArrayValue('gst_no');
            $gstContactPersons = postArrayValue('gst_contact_person');
            $gstEmails = postArrayValue('gst_email');
            $gstContactNos = postArrayValue('gst_contact_no');

            $gstStmt = mysqli_prepare($conn, "INSERT INTO billing_customer_gst_details
                (customer_id, state_id, branch_id, address, gst_no, contact_person, email_id, contact_no, is_active, created_by, created_ip, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)");

            if (!$gstStmt) {
                throw new Exception(mysqli_error($conn));
            }

            foreach ($gstStateIds as $index => $stateIdRaw) {
                $stateId = (int)$stateIdRaw;
                $branchId = (int)($gstBranchIds[$index] ?? 0);
                $address = trim($gstAddresses[$index] ?? '');
                $gstNo = strtoupper(trim($gstNumbers[$index] ?? ''));
                $contactPerson = trim($gstContactPersons[$index] ?? '');
                $email = trim($gstEmails[$index] ?? '');
                $contactNo = trim($gstContactNos[$index] ?? '');

                if ($stateId === 0 && $branchId === 0 && $address === '' && $gstNo === '') {
                    continue;
                }

                if ($stateId === 0 || $branchId === 0 || $address === '' || $gstNo === '') {
                    throw new Exception("State, branch, address and GST number are required for every GST row.");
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

            mysqli_commit($conn);
            $_SESSION['msg'] = "Billing customer added successfully.";
            header("Location: listcustomer.php");
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $errorMessage = $e->getMessage();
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
    <title>Add Billing Customer</title>
    <?php include "adminscripts.php"; ?>
    <style>
        .section-title { background: #f5f7fa; border-left: 4px solid #343a40; padding: 12px 15px; margin-bottom: 15px; }
        .repeat-row { border: 1px solid #dee2e6; border-radius: 4px; padding: 15px; margin-bottom: 12px; background: #fff; }
        .remove-row { margin-top: 30px; }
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
        $subTitle = "Add Billing Customer";
        include "adminbreadcrumb.php";
        ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" enctype="multipart/form-data" id="customerForm">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fa fa-building"></i> <?php echo $pageheading; ?></span>
                    <a href="listcustomer.php"><i class="fa fa-list"></i> List Customers</a>
                </div>
                <div class="card-body">
                    <div class="section-title"><strong>Basic Customer Details</strong></div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="required-label">Customer Name</label>
                            <input type="text" name="client_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['client_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="required-label">Customer Code</label>
                            <input type="text" name="client_code" maxlength="20" class="form-control text-uppercase" required value="<?php echo htmlspecialchars($_POST['client_code'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Customer Logo</label>
                            <input type="file" name="pic" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Primary Contact Summary</label>
                            <input type="text" name="primary_contact" class="form-control" value="<?php echo htmlspecialchars($_POST['primary_contact'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label class="required-label">Primary Billing Address</label>
                            <textarea name="billing_address" rows="3" class="form-control" required><?php echo htmlspecialchars($_POST['billing_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="fa fa-users"></i> Customer Contact Details</div>
                <div class="card-body">
                    <div id="contactRows"></div>
                    <button type="button" class="btn btn-info btn-sm" id="addContactBtn">
                        <i class="fa fa-plus"></i> Add Contact
                    </button>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="fa fa-map-marker"></i> Statewise GST Details</div>
                <div class="card-body">
                    <div id="gstRows"></div>
                    <button type="button" class="btn btn-info btn-sm" id="addGstBtn">
                        <i class="fa fa-plus"></i> Add GST Detail
                    </button>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body text-right">
                    <button type="submit" name="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save Customer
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
(function () {
    var states = <?php echo json_encode($states, JSON_UNESCAPED_UNICODE); ?>;
    var branches = <?php echo json_encode($branches, JSON_UNESCAPED_UNICODE); ?>;

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function stateOptions(selectedValue) {
        var html = '<option value="">Select State</option>';
        states.forEach(function (state) {
            var selected = String(state.id) === String(selectedValue || '') ? ' selected' : '';
            html += '<option value="' + escapeHtml(state.id) + '"' + selected + '>' + escapeHtml(state.state_name) + '</option>';
        });
        return html;
    }

    function branchOptions(stateId, selectedValue) {
        var html = '<option value="">Select Branch</option>';
        branches.forEach(function (branch) {
            if (!stateId || String(branch.state_id) === String(stateId)) {
                var selected = String(branch.id) === String(selectedValue || '') ? ' selected' : '';
                html += '<option value="' + escapeHtml(branch.id) + '"' + selected + '>' + escapeHtml(branch.branch_name) + '</option>';
            }
        });
        return html;
    }

    function addContactRow(data) {
        data = data || {};
        var wrapper = document.createElement('div');
        wrapper.className = 'repeat-row contact-row';
        wrapper.innerHTML =
            '<div class="row">' +
                '<div class="form-group col-md-3"><label>Contact Name</label><input type="text" name="contact_name[]" class="form-control" value="' + escapeHtml(data.contact_name) + '"></div>' +
                '<div class="form-group col-md-3"><label>Email ID</label><input type="email" name="contact_email[]" class="form-control" value="' + escapeHtml(data.contact_email) + '"></div>' +
                '<div class="form-group col-md-2"><label>Contact No</label><input type="text" name="contact_no[]" maxlength="20" class="form-control" value="' + escapeHtml(data.contact_no) + '"></div>' +
                '<div class="form-group col-md-2"><label>Department</label><input type="text" name="department[]" class="form-control" value="' + escapeHtml(data.department) + '"></div>' +
                '<div class="form-group col-md-2"><label>Designation</label><input type="text" name="designation[]" class="form-control" value="' + escapeHtml(data.designation) + '"></div>' +
                '<div class="form-group col-md-3"><label>Zone</label><input type="text" name="zone[]" class="form-control" placeholder="North / South / East / West" value="' + escapeHtml(data.zone) + '"></div>' +
                '<div class="form-group col-md-2"><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i> Remove</button></div>' +
            '</div>';
        document.getElementById('contactRows').appendChild(wrapper);
    }

    function addGstRow(data) {
        data = data || {};
        var wrapper = document.createElement('div');
        wrapper.className = 'repeat-row gst-row';
        wrapper.innerHTML =
            '<div class="row">' +
                '<div class="form-group col-md-3"><label>State Name</label><select name="gst_state_id[]" class="form-control gst-state">' + stateOptions(data.gst_state_id) + '</select></div>' +
                '<div class="form-group col-md-3"><label>Branch Name</label><select name="gst_branch_id[]" class="form-control gst-branch">' + branchOptions(data.gst_state_id, data.gst_branch_id) + '</select></div>' +
                '<div class="form-group col-md-6"><label>Address</label><textarea name="gst_address[]" rows="2" class="form-control">' + escapeHtml(data.gst_address) + '</textarea></div>' +
                '<div class="form-group col-md-3"><label>GST No</label><input type="text" name="gst_no[]" maxlength="15" class="form-control text-uppercase" value="' + escapeHtml(data.gst_no) + '"></div>' +
                '<div class="form-group col-md-3"><label>Contact Person</label><input type="text" name="gst_contact_person[]" class="form-control" value="' + escapeHtml(data.gst_contact_person) + '"></div>' +
                '<div class="form-group col-md-2"><label>Email ID</label><input type="email" name="gst_email[]" class="form-control" value="' + escapeHtml(data.gst_email) + '"></div>' +
                '<div class="form-group col-md-2"><label>Contact No</label><input type="text" name="gst_contact_no[]" maxlength="20" class="form-control" value="' + escapeHtml(data.gst_contact_no) + '"></div>' +
                '<div class="form-group col-md-2"><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i> Remove</button></div>' +
            '</div>';
        document.getElementById('gstRows').appendChild(wrapper);
    }

    document.getElementById('addContactBtn').addEventListener('click', function () { addContactRow(); });
    document.getElementById('addGstBtn').addEventListener('click', function () { addGstRow(); });

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.remove-row');
        if (!button) return;
        var row = button.closest('.repeat-row');
        var container = row.parentNode;
        if (container.querySelectorAll('.repeat-row').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input, textarea, select').forEach(function (field) { field.value = ''; });
        }
    });

    document.addEventListener('change', function (event) {
        if (!event.target.classList.contains('gst-state')) return;
        var gstRow = event.target.closest('.gst-row');
        var branchSelect = gstRow.querySelector('.gst-branch');
        branchSelect.innerHTML = branchOptions(event.target.value, '');
    });

    <?php
    $postedContactNames = isset($_POST['contact_name']) && is_array($_POST['contact_name']) ? $_POST['contact_name'] : [];
    $postedGstStates = isset($_POST['gst_state_id']) && is_array($_POST['gst_state_id']) ? $_POST['gst_state_id'] : [];
    ?>

    var postedContacts = <?php
        $contactData = [];
        foreach ($postedContactNames as $i => $name) {
            $contactData[] = [
                'contact_name' => $name,
                'contact_email' => $_POST['contact_email'][$i] ?? '',
                'contact_no' => $_POST['contact_no'][$i] ?? '',
                'department' => $_POST['department'][$i] ?? '',
                'designation' => $_POST['designation'][$i] ?? '',
                'zone' => $_POST['zone'][$i] ?? ''
            ];
        }
        echo json_encode($contactData, JSON_UNESCAPED_UNICODE);
    ?>;

    var postedGstRows = <?php
        $gstData = [];
        foreach ($postedGstStates as $i => $stateId) {
            $gstData[] = [
                'gst_state_id' => $stateId,
                'gst_branch_id' => $_POST['gst_branch_id'][$i] ?? '',
                'gst_address' => $_POST['gst_address'][$i] ?? '',
                'gst_no' => $_POST['gst_no'][$i] ?? '',
                'gst_contact_person' => $_POST['gst_contact_person'][$i] ?? '',
                'gst_email' => $_POST['gst_email'][$i] ?? '',
                'gst_contact_no' => $_POST['gst_contact_no'][$i] ?? ''
            ];
        }
        echo json_encode($gstData, JSON_UNESCAPED_UNICODE);
    ?>;

    if (postedContacts.length) {
        postedContacts.forEach(addContactRow);
    } else {
        addContactRow();
    }

    if (postedGstRows.length) {
        postedGstRows.forEach(addGstRow);
    } else {
        addGstRow();
    }
})();
</script>
</body>
</html>

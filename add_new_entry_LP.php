<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db/mysql.php";
include "adminprotect.php";

$loginid     = $_SESSION['adminlogin_id'] ?? "";
$itype       = $_SESSION['itype'] ?? "";
$employee_id = $_SESSION['employee_id'] ?? "";

$message = "";
$error   = "";


// =========================================================
// AJAX: LOAD CITIES BASED ON SELECTED STATE
// =========================================================
if (isset($_POST['ajax_state'])) {
    header('Content-Type: application/json; charset=utf-8');
    $selected_state = trim((string)$_POST['ajax_state']);
    $cities = [];

    if ($selected_state !== '') {
        try {
            $cityColumns = [];
            $result = mysqli_query($conn, "SHOW COLUMNS FROM city_master");
            while ($col = mysqli_fetch_assoc($result)) {
                $cityColumns[] = $col['Field'];
            }

            $cityNameColumn = '';
            foreach (['cityname', 'city_name', 'name'] as $candidate) {
                if (in_array($candidate, $cityColumns, true)) {
                    $cityNameColumn = $candidate;
                    break;
                }
            }

            // A city master may contain more than one state reference column.
            // Check every available reference instead of always preferring state_id.
            $stateLinkColumns = array_values(array_intersect(
                ['state_id', 'stateid', 'state', 'state_name', 'statename'],
                $cityColumns
            ));

            $stateIds = [];
            $stateNames = [$selected_state];
            $stateColumns = [];
            $stateResult = mysqli_query($conn, "SHOW COLUMNS FROM state_master");
            while ($col = mysqli_fetch_assoc($stateResult)) {
                $stateColumns[] = $col['Field'];
            }
            $stateIdColumn = '';
            $stateNameColumn = '';
            foreach (['id', 'state_id', 'stateid'] as $candidate) {
                if (in_array($candidate, $stateColumns, true)) {
                    $stateIdColumn = $candidate;
                    break;
                }
            }
            foreach (['statename', 'state_name', 'name'] as $candidate) {
                if (in_array($candidate, $stateColumns, true)) {
                    $stateNameColumn = $candidate;
                    break;
                }
            }

            if ($stateIdColumn !== '' && $stateNameColumn !== '') {
                $stmt = mysqli_prepare($conn,
                    "SELECT `$stateIdColumn` AS state_id, `$stateNameColumn` AS state_name
                     FROM state_master
                     WHERE UPPER(TRIM(`$stateNameColumn`)) = UPPER(TRIM(?))");
                mysqli_stmt_bind_param($stmt, 's', $selected_state);
                mysqli_stmt_execute($stmt);
                $matches = mysqli_stmt_get_result($stmt);
                while ($stateRow = mysqli_fetch_assoc($matches)) {
                    $stateIds[] = (string)$stateRow['state_id'];
                    $stateNames[] = trim((string)$stateRow['state_name']);
                }
                mysqli_stmt_close($stmt);
            }
            // Also support a form that submits the state ID directly.
            if (ctype_digit($selected_state)) {
                $stateIds[] = $selected_state;
            }

            if ($cityNameColumn !== '' && $stateLinkColumns) {
                $conditions = [];
                $params = [];
                $types = '';
                foreach ($stateLinkColumns as $column) {
                    // Some databases store a numeric state ID in `state`, while
                    // others store its name; compare both representations.
                    foreach (array_unique(array_merge($stateIds, $stateNames)) as $value) {
                        if ($value === '') continue;
                        $conditions[] = "UPPER(TRIM(CAST(`$column` AS CHAR))) = UPPER(TRIM(?))";
                        $params[] = $value;
                        $types .= 's';
                    }
                }
                if ($conditions) {
                    $sql = "SELECT DISTINCT `$cityNameColumn` AS cityname FROM city_master
                            WHERE (" . implode(' OR ', $conditions) . ")
                            AND `$cityNameColumn` IS NOT NULL
                            AND TRIM(`$cityNameColumn`) <> ''
                            ORDER BY `$cityNameColumn` ASC";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, $types, ...$params);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    while ($row = mysqli_fetch_assoc($result)) {
                        $cities[] = $row['cityname'];
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Unable to load cities. Please check the state/city master mapping.']);
            exit;
        }
    }

    echo json_encode($cities, JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| SAVE FORM
|--------------------------------------------------------------------------
*/

if(isset($_POST['submit'])){

    // =========================================================
    // GET FORM DATA
    // =========================================================
    $movement_type       = trim($_POST['movement_type'] ?? '');
    $awb_no              = trim($_POST['awb_no'] ?? '');
    $entry_date_raw      = trim($_POST['entry_date'] ?? '');
    $challan_no          = trim($_POST['challan_no'] ?? '');
    $company_name        = trim($_POST['company_name'] ?? '');
    $branch_code         = trim($_POST['branch_code'] ?? '');
    $full_address        = trim($_POST['full_address'] ?? '');
    $state               = trim($_POST['state'] ?? '');
    $city                = trim($_POST['city'] ?? '');
    $pin_code            = trim($_POST['pin_code'] ?? '');
    $contact_person_name = trim($_POST['contact_person_name'] ?? '');
    $contact_number      = trim($_POST['contact_number'] ?? '');
    $item_description    = trim($_POST['item_description'] ?? '');
    $model_no            = trim($_POST['model_no'] ?? '');
    $qty_raw             = trim($_POST['qty'] ?? '');

    // =========================================================
    // SERVER-SIDE VALIDATION - ALL FIELDS COMPULSORY
    // =========================================================
    $requiredFields = [
        'Movement Type'        => $movement_type,
        'Entry Date'           => $entry_date_raw,
        'AWB No'               => $awb_no,
        'Challan No'           => $challan_no,
        'Company Name'         => $company_name,
        'Branch Code'          => $branch_code,
        'Pin Code'             => $pin_code,
        'Full Address'         => $full_address,
        'State'                => $state,
        'City'                 => $city,
        'Contact Person Name'  => $contact_person_name,
        'Contact Number'       => $contact_number,
        'Item Description'     => $item_description,
        'Model No'             => $model_no,
        'Quantity'             => $qty_raw
    ];

    foreach ($requiredFields as $fieldName => $fieldValue) {
        if ($fieldValue === '') {
            $error = $fieldName . " is required.";
            break;
        }
    }

    // Entry date must be a valid YYYY-MM-DD date.
    if ($error === '') {
        $dateObj = DateTime::createFromFormat('Y-m-d', $entry_date_raw);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $entry_date_raw) {
            $error = "Entry Date must be in YYYY-MM-DD format.";
        }
    }

    // PIN must contain exactly 6 digits.
    if ($error === '' && !preg_match('/^[0-9]{6}$/', $pin_code)) {
        $error = "Pin Code must contain exactly 6 digits.";
    }

    // Quantity must be numeric and at least 1.
    if ($error === '' && (!ctype_digit($qty_raw) || (int)$qty_raw < 1)) {
        $error = "Quantity must be a valid numeric value greater than 0.";
    }

    // Check duplicate AWB before insert.
    if ($error === '') {
        $safeAwb = mysqli_real_escape_string($conn, $awb_no);
        $dupQry = mysqli_query(
            $conn,
            "SELECT id FROM lp_cartridge_movements WHERE awb_no='$safeAwb' LIMIT 1"
        );

        if ($dupQry && mysqli_num_rows($dupQry) > 0) {
            $error = "Duplicate AWB No: " . htmlspecialchars($awb_no) . ". This AWB already exists.";
        }
    }

    if ($error === '') {
        $entry_date         = $entry_date_raw;
        $qty                = (int)$qty_raw;

        $movement_type       = mysqli_real_escape_string($conn, $movement_type);
        $awb_no              = mysqli_real_escape_string($conn, $awb_no);
        $challan_no          = mysqli_real_escape_string($conn, $challan_no);
        $company_name        = mysqli_real_escape_string($conn, $company_name);
        $branch_code         = mysqli_real_escape_string($conn, $branch_code);
        $full_address        = mysqli_real_escape_string($conn, $full_address);
        $state               = mysqli_real_escape_string($conn, $state);
        $city                = mysqli_real_escape_string($conn, $city);
        $pin_code            = mysqli_real_escape_string($conn, $pin_code);
        $contact_person_name = mysqli_real_escape_string($conn, $contact_person_name);
        $contact_number      = mysqli_real_escape_string($conn, $contact_number);
        $item_description    = mysqli_real_escape_string($conn, $item_description);
        $model_no            = mysqli_real_escape_string($conn, $model_no);

        // =====================================================
        // INSERT INTO LP TABLE
        // =====================================================
        $sql = "INSERT INTO lp_cartridge_movements(
                    awb_no, entry_date, challan_no,
                    company_name, branch_code,
                    full_address, city, state, pin_code,
                    contact_person_name, contact_number,
                    item_description, model_no, qty,
                    movement_type, uploaded_by
                ) VALUES (
                    '$awb_no', '$entry_date', '$challan_no',
                    '$company_name', '$branch_code',
                    '$full_address', '$city', '$state', '$pin_code',
                    '$contact_person_name', '$contact_number',
                    '$item_description', '$model_no', '$qty',
                    '$movement_type', '$employee_id'
                )";

        if(mysqli_query($conn,$sql)){
            $message = "Record Added Successfully";
        } else {
            $error = mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">

<title>Add Single LP Movement</title>

<?php include "adminscripts.php"; ?>

<style>

.form-section{
    background:#fff;
    padding:20px;
    border-radius:6px;
    margin-bottom:20px;
    border:1px solid #ddd;
}

.form-title{
    font-size:18px;
    font-weight:600;
    margin-bottom:15px;
    border-bottom:1px solid #ddd;
    padding-bottom:10px;
}

label{
    font-weight:600;
    margin-bottom:5px;
}

</style>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">

<div class="container-fluid">

<?php

$mainTitleLink = "index.php";
$mainTitle     = "Home";
$subTitle      = "Add LP Cartridge Movement";

include "adminbreadcrumb.php";

?>

<!-- ========================================================= -->
<!-- SUCCESS MESSAGE -->
<!-- ========================================================= -->

<?php if($message!=""){ ?>

<div class="alert alert-success">

    <?php echo $message; ?>

</div>

<?php } ?>

<!-- ========================================================= -->
<!-- ERROR MESSAGE -->
<!-- ========================================================= -->

<?php if($error!=""){ ?>

<div class="alert alert-danger">

    <?php echo $error; ?>

</div>

<?php } ?>

<!-- ========================================================= -->
<!-- FORM START -->
<!-- ========================================================= -->

<form method="post">

<!-- ========================================================= -->
<!-- MOVEMENT DETAILS -->
<!-- ========================================================= -->

<div class="form-section">

<div class="form-title">

Movement Details

</div>

<div class="row">

    <div class="col-md-3">

        <label>Movement Type</label>

        <select
            name="movement_type"
            class="form-control"
            required
        >
            <option value="">Select</option>

            <option value="Inward" <?php echo (($_POST['movement_type'] ?? '') === 'Inward') ? 'selected' : ''; ?>>
                Inward
            </option>

            <option value="Outward" <?php echo (($_POST['movement_type'] ?? '') === 'Outward') ? 'selected' : ''; ?>>
                Outward
            </option>

        </select>

    </div>

    <div class="col-md-3">

        <label>Entry Date</label>

        <input
            type="date"
            name="entry_date"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['entry_date'] ?? date('Y-m-d')); ?>"
            required
        >

    </div>

    <div class="col-md-3">

        <label>AWB No</label>

        <input
            type="text"
            name="awb_no"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['awb_no'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-3">

        <label>Challan No</label>

        <input
            type="text"
            name="challan_no"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['challan_no'] ?? ''); ?>"
            required
        >

    </div>

</div>

</div>

<!-- ========================================================= -->
<!-- COMPANY DETAILS -->
<!-- ========================================================= -->

<div class="form-section">

<div class="form-title">

Company Details

</div>

<div class="row">

    <div class="col-md-4">

        <label>Company Name</label>

        <input
            type="text"
            name="company_name"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-4">

        <label>Branch Code</label>

        <input
            type="text"
            name="branch_code"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['branch_code'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-4">

        <label>Pin Code</label>

        <input
            type="text"
            name="pin_code"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['pin_code'] ?? ''); ?>"
            maxlength="6"
            minlength="6"
            pattern="[0-9]{6}"
            inputmode="numeric"
            title="Pin Code must contain exactly 6 digits"
            required
        >

    </div>

</div>

<div class="row mt-3">

    <div class="col-md-12">

        <label>Full Address</label>

        <textarea
            name="full_address"
            class="form-control"
            rows="3"
            required
        ><?php echo htmlspecialchars($_POST['full_address'] ?? ''); ?></textarea>

    </div>

</div>

<div class="row mt-3">

    <!-- STATE DROPDOWN -->
    <div class="col-md-6">

        <label>State</label>

        <select
            name="state"
            id="state"
            class="form-control"
            required
        >

            <option value="">Select State</option>

            <?php

            $stateqry = mysqli_query(
                            $conn,
                            "SELECT statename
                             FROM state_master
                             ORDER BY statename ASC"
                        );

            while($stateRow = mysqli_fetch_assoc($stateqry)){

                ?>

                <option
                    value="<?php echo $stateRow['statename']; ?>"
                    <?php echo (($_POST['state'] ?? '') === $stateRow['statename']) ? 'selected' : ''; ?>
                >
                    <?php echo $stateRow['statename']; ?>
                </option>

            <?php } ?>

        </select>

    </div>

    <!-- CITY DROPDOWN -->
    <div class="col-md-6">

        <label>City</label>

        <select
            name="city"
            id="city"
            class="form-control"
            data-selected="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>"
            required
        >

            <option value="">Select City</option>

            <!-- Cities are loaded dynamically after State selection -->

        </select>

    </div>

</div>

</div>

<!-- ========================================================= -->
<!-- CONTACT DETAILS -->
<!-- ========================================================= -->

<div class="form-section">

<div class="form-title">

Contact Details

</div>

<div class="row">

    <div class="col-md-6">

        <label>Contact Person Name</label>

        <input
            type="text"
            name="contact_person_name"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['contact_person_name'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-6">

        <label>Contact Number</label>

        <input
            type="text"
            name="contact_number"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>"
            required
        >

    </div>

</div>

</div>

<!-- ========================================================= -->
<!-- ITEM DETAILS -->
<!-- ========================================================= -->

<div class="form-section">

<div class="form-title">

Item Details

</div>

<div class="row">

    <div class="col-md-4">

        <label>Item Description</label>

        <input
            type="text"
            name="item_description"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['item_description'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-4">

        <label>Model No</label>

        <input
            type="text"
            name="model_no"
            class="form-control"
            value="<?php echo htmlspecialchars($_POST['model_no'] ?? ''); ?>"
            required
        >

    </div>

    <div class="col-md-4">

        <label>Quantity</label>

        <input
            type="number"
            name="qty"
            class="form-control"
            min="1"
            value="<?php echo htmlspecialchars($_POST['qty'] ?? '1'); ?>"
            required
        >

    </div>

</div>

</div>

<!-- ========================================================= -->
<!-- SUBMIT BUTTON -->
<!-- ========================================================= -->

<div class="form-section">

<div class="text-center">

    <button
        type="submit"
        name="submit"
        class="btn btn-primary btn-lg"
    >
        Save Record
    </button>

</div>

</div>

</form>

</div>

<?php include "adminfooter.php"; ?>

<a class="scroll-to-top rounded" href="#page-top">
    <i class="fa fa-angle-up"></i>
</a>

<?php include "logoutpopup.php"; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stateSelect = document.getElementById('state');
    const citySelect  = document.getElementById('city');

    function loadCities(stateName, selectedCity = '') {
        citySelect.innerHTML = '<option value="">Loading...</option>';
        citySelect.disabled = true;

        if (!stateName) {
            citySelect.innerHTML = '<option value="">Select City</option>';
            citySelect.disabled = false;
            return;
        }

        const formData = new FormData();
        formData.append('ajax_state', stateName);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(cities => {
            if (!Array.isArray(cities)) throw new Error('Invalid city response');
            citySelect.innerHTML = '<option value="">Select City</option>';

            cities.forEach(function (city) {
                const option = document.createElement('option');
                option.value = city;
                option.textContent = city;
                if (city === selectedCity) {
                    option.selected = true;
                }
                citySelect.appendChild(option);
            });

            citySelect.disabled = false;
        })
        .catch(() => {
            citySelect.innerHTML = '<option value="">Unable to load cities</option>';
            citySelect.disabled = false;
        });
    }

    stateSelect.addEventListener('change', function () {
        loadCities(this.value, '');
    });

    if (stateSelect.value) {
        loadCities(stateSelect.value, citySelect.dataset.selected || '');
    }
});
</script>

<?php include "bottomscript.php"; ?>

</div>

</body>

</html>
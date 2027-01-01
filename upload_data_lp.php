<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";

$message = "";
$errors = [];

// HANDLE FORM SUBMIT
if (isset($_POST['submit'])) {

    $movement_type = isset($_POST['movement_type']) ? trim($_POST['movement_type']) : '';

    if (!empty($_FILES['file']['name'])) {

        $file_name = $_FILES['file']['name'];
        $file_tmp  = $_FILES['file']['tmp_name'];

        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // VALIDATE FILE TYPE
        if ($file_ext != 'csv') {
            $message = "❌ Only CSV file allowed.";
        } else {

            $handle = fopen($file_tmp, "r");

            if ($handle !== FALSE) {

                $row_count = 0;
                $success = 0;
                $failed = 0;
                $headers = [];

                // Track AWB + Model No. combinations inside the current CSV.
                // The same AWB may appear more than once, but only with a different Model No.
                $file_awb_model_keys = [];

                // Fallback names are used only if a CSV header is blank/missing.
                $default_headers = [
                    'AWB No',
                    'Date',
                    'Challan No.',
                    'Company Name',
                    'Branch code',
                    'Full Address',
                    'City',
                    'State',
                    'Pin Code',
                    'Branch Contact Person name',
                    'Branch/office Person Contact No.',
                    'Item Description',
                    'Model No.',
                    'Qty'
                ];

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {

                    // Read and store header row for user-friendly validation errors.
                    if ($row_count == 0) {
                        for ($i = 0; $i < 14; $i++) {
                            $header_name = isset($data[$i]) ? trim(preg_replace('/\\s+/', ' ', $data[$i])) : '';
                            $header_name = preg_replace('/^\\xEF\\xBB\\xBF/', '', $header_name); // Remove UTF-8 BOM if present
                            $headers[$i] = ($header_name !== '') ? $header_name : $default_headers[$i];
                        }
                        $row_count++;
                        continue;
                    }

                    // Ignore completely empty CSV lines (including trailing blank lines).
                    $non_empty_values = array_filter($data, function ($value) {
                        return trim((string)$value) !== '';
                    });
                    if (empty($non_empty_values)) {
                        $row_count++;
                        continue;
                    }

                    $csv_row_number = $row_count + 1;

                    // Keep current minimum column-count validation.
                    if (count($data) < 14) {
                        $failed++;
                        $missing_headers = [];
                        for ($i = count($data); $i < 14; $i++) {
                            $missing_headers[] = $headers[$i];
                        }
                        $errors[] = "Row ".$csv_row_number." → Column missing: ".implode(', ', $missing_headers);
                        $row_count++;
                        continue;
                    }

                    // Trim raw values first so validation is performed before escaping/conversion.
                    $raw = [];
                    for ($i = 0; $i < 14; $i++) {
                        $raw[$i] = trim((string)$data[$i]);
                    }

                    // ALL CSV FIELDS ARE COMPULSORY.
                    // Report every blank field in the row with exact header name and row number.
                    $row_validation_errors = [];
                    for ($i = 0; $i < 14; $i++) {
                        if ($raw[$i] === '') {
                            $row_validation_errors[] = "Row ".$csv_row_number." → ".$headers[$i]." is blank";
                        }
                    }

                    // Date must be exactly DD-MM-YYYY and must be a real calendar date.
                    // Convert it to YYYY-MM-DD only when saving to MySQL.
                    $entry_date_db = '';
                    if ($raw[1] !== '') {
                        $date_obj = DateTime::createFromFormat('!d-m-Y', $raw[1]);
                        $date_errors = DateTime::getLastErrors();
                        $date_is_valid = $date_obj && $date_obj->format('d-m-Y') === $raw[1];

                        if (is_array($date_errors) && ($date_errors['warning_count'] > 0 || $date_errors['error_count'] > 0)) {
                            $date_is_valid = false;
                        }

                        if (!$date_is_valid) {
                            $row_validation_errors[] = "Row ".$csv_row_number." → ".$headers[1]." must be in DD-MM-YYYY format";
                        } else {
                            $entry_date_db = $date_obj->format('Y-m-d');
                        }
                    }

                    // Pin Code: compulsory, numbers only, exactly 6 digits.
                    if ($raw[8] !== '' && !preg_match('/^\\d{6}$/', $raw[8])) {
                        $row_validation_errors[] = "Row ".$csv_row_number." → ".$headers[8]." must contain only numbers and be exactly 6 digits";
                    }

                    // Quantity: compulsory, numbers only, maximum 3 digits.
                    if ($raw[13] !== '' && !preg_match('/^\\d{1,3}$/', $raw[13])) {
                        $row_validation_errors[] = "Row ".$csv_row_number." → ".$headers[13]." must contain only numbers and be maximum 3 digits";
                    }

                    // Duplicate rule inside current CSV:
                    // AWB may repeat, but the same AWB + Model No. combination is not allowed.
                    if ($raw[0] !== '' && $raw[12] !== '') {
                        $file_key = strtolower($raw[0]).'|'.strtolower($raw[12]);
                        if (isset($file_awb_model_keys[$file_key])) {
                            $row_validation_errors[] = "Row ".$csv_row_number." → Duplicate AWB No. + Model No. combination: ".$raw[0]." / ".$raw[12];
                        } else {
                            $file_awb_model_keys[$file_key] = $csv_row_number;
                        }
                    }

                    // Do not insert this row if any validation failed.
                    if (!empty($row_validation_errors)) {
                        $failed++;
                        foreach ($row_validation_errors as $validation_error) {
                            $errors[] = $validation_error;
                        }
                        $row_count++;
                        continue;
                    }

                    // Assign validated values safely.
                    $awb_no      = $conn->real_escape_string($raw[0]);
                    $entry_date  = $conn->real_escape_string($entry_date_db);
                    $challan_no  = $conn->real_escape_string($raw[2]);
                    $company     = $conn->real_escape_string($raw[3]);
                    $branch_code = $conn->real_escape_string($raw[4]);
                    $address     = $conn->real_escape_string($raw[5]);
                    $city        = $conn->real_escape_string($raw[6]);
                    $state       = $conn->real_escape_string($raw[7]);
                    $pin         = $conn->real_escape_string($raw[8]);
                    $contact_person = $conn->real_escape_string($raw[9]);
                    $contact_no     = $conn->real_escape_string($raw[10]);
                    $item_desc   = $conn->real_escape_string($raw[11]);
                    $model_no    = $conn->real_escape_string($raw[12]);
                    $qty         = (int)$raw[13];

                    // DATABASE DUPLICATE VALIDATION:
                    // AWB No. itself may repeat, but the same AWB No. + Model No. cannot already exist.
                    $check_awb_model = $conn->query("
                        SELECT id
                        FROM lp_cartridge_movements
                        WHERE awb_no='$awb_no'
                          AND model_no='$model_no'
                        LIMIT 1
                    ");

                    if ($check_awb_model && $check_awb_model->num_rows > 0) {
                        $failed++;
                        $errors[] = "Row ".$csv_row_number." → AWB No. ".$awb_no." with Model No. ".$model_no." already exists in database";
                        $row_count++;
                        continue;
                    }

                    // INSERT QUERY
                    $sql = "INSERT INTO lp_cartridge_movements (
                                awb_no,
                                entry_date,
                                challan_no,
                                company_name,
                                branch_code,
                                full_address,
                                city,
                                state,
                                pin_code,
                                contact_person_name,
                                contact_number,
                                item_description,
                                model_no,
                                qty,
                                movement_type,
                                uploaded_by
                            ) VALUES (
                                '$awb_no',
                                '$entry_date',
                                '$challan_no',
                                '$company',
                                '$branch_code',
                                '$address',
                                '$city',
                                '$state',
                                '$pin',
                                '$contact_person',
                                '$contact_no',
                                '$item_desc',
                                '$model_no',
                                $qty,
                                '".$conn->real_escape_string($movement_type)."',
                                '$employee_id'
                            )";

                    if ($conn->query($sql)) {
                        $success++;
                    } else {
                        $failed++;
                        $errors[] = "Row ".$csv_row_number." → ".$conn->error;
                    }

                    $row_count++;
                }

                fclose($handle);

                $message = "✅ Upload Completed | Success: $success | Failed: $failed";

            } else {
                $message = "❌ Unable to open file.";
            }
        }

    } else {
        $message = "❌ Please select a file.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Upload Bulk Movement</title>
<?php include "adminscripts.php";?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php";?>

<div class="content-wrapper">
<div class="container-fluid">

<?php 
$mainTitleLink = "index.php";
$mainTitle = "Home";
$subTitle = "Import LP Data";
include "adminbreadcrumb.php";
?>

<div class="card mb-3">
<div class="card-header">Upload CSV</div>

<div class="card-body">

<h4>Upload LP Cartridge Data</h4>

<a href="add_new_entry_LP.php">Add Single Entry</a>

<!-- MESSAGE -->
<?php if (!empty($message)) { ?>
<div style="padding:10px;background:#e9ffe9;border:1px solid green;margin-bottom:10px;">
    <?php echo $message; ?>
</div>
<?php } ?>

<!-- ERROR LIST -->
<?php if (!empty($errors)) { ?>
<div style="padding:10px;background:#ffe9e9;border:1px solid red;">
    <strong>Errors:</strong><br>
    <?php foreach ($errors as $err) {
        echo $err."<br>";
    } ?>
</div>
<?php } ?>

<div class="table-responsive">

<form method="post" enctype="multipart/form-data">
<table class="table table-bordered">

<tr>
<td>Upload CSV File</td>
<td><input type="file" name="file" class="form-control" required></td>
</tr>

<tr>
<td>Movement Type</td>
<td>
<select name="movement_type" required>
    <option value="">Select</option>
    <option value="Outward" selected >Forward</option>
</select>
</td>
</tr>

<tr>
<td colspan="2" style="text-align:center;">
Upload .csv file 
<a href="lp_upload.csv">(Download Sample Format)</a>
</td>
</tr>

<tr>
<td></td>
<td><input type="submit" name="submit" value="Submit" class="btn btn-primary"></td>
</tr>

</table>
</form>

</div>
</div>
</div>

</div>

<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>

</body>
</html>
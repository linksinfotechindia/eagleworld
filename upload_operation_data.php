<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

// Permission Check
if(($itype == '3') || ($itype == '5'))
{
    header("location:index.php");
    exit;
}

$pageheading = "Bulk Upload Operation Data";

if(isset($_POST['upload']))
{
    if(isset($_FILES['csv_file']) && $_FILES['csv_file']['name'] != '')
    {
        $fileName = $_FILES['csv_file']['tmp_name'];

        $file = fopen($fileName, "r");

        $successCount = 0;
        $duplicateCount = 0;
        $errorCount = 0;

        // Skip Header Row
        fgetcsv($file);

        while(($row = fgetcsv($file, 10000, ",")) !== FALSE)
        {
            $shipment_date     = mysqli_real_escape_string($conn, trim($row[0]));
            $forwarding_no     = mysqli_real_escape_string($conn, trim($row[1]));
            $courier_name      = mysqli_real_escape_string($conn, trim($row[2]));
            $destination       = mysqli_real_escape_string($conn, trim($row[3]));
            $pcs               = mysqli_real_escape_string($conn, trim($row[4]));
            $actual_weight     = mysqli_real_escape_string($conn, trim($row[5]));
            $length            = mysqli_real_escape_string($conn, trim($row[6]));
            $width             = mysqli_real_escape_string($conn, trim($row[7]));
            $height            = mysqli_real_escape_string($conn, trim($row[8]));
            $volumetric_weight = mysqli_real_escape_string($conn, trim($row[9]));
            $mode              = mysqli_real_escape_string($conn, trim($row[10]));
            $awb_no            = mysqli_real_escape_string($conn, trim($row[11]));
			$manifest_no       = mysqli_real_escape_string($conn, trim($row[12]));
            $amount            = mysqli_real_escape_string($conn, trim($row[13]));
            $co_loader         = mysqli_real_escape_string($conn, trim($row[14]));
            $payment_mode      = mysqli_real_escape_string($conn, trim($row[15]));
            $total_dox         = mysqli_real_escape_string($conn, trim($row[16]));
            $transhipment      = mysqli_real_escape_string($conn, trim($row[17]));
            $rto               = mysqli_real_escape_string($conn, trim($row[18]));
            $remarks           = mysqli_real_escape_string($conn, trim($row[19]));

            if($awb_no == "")
            {
                $errorCount++;
                continue;
            }

            // Date Conversion
           if(trim($shipment_date) != '')
			{
				$shipment_date = trim($shipment_date);

				$dateObj = DateTime::createFromFormat('Y-m-d', $shipment_date);

				if($dateObj)
				{
					$shipment_date = $dateObj->format('Y-m-d');
				}
				else
				{
					$shipment_date = NULL;
				}
			}
			else
			{
				$shipment_date = NULL;
			}

            // Duplicate Check
            $dupQuery = mysqli_query($conn,"SELECT id FROM tbl_outbound_cs_data WHERE awb_no='$awb_no' LIMIT 1");
			if(mysqli_num_rows($dupQuery) > 0)
            {
                $duplicateCount++;
                continue;
            }

            $createdate = date('Y-m-d H:i:s');

            $insert = mysqli_query($conn,"
                INSERT INTO tbl_outbound_cs_data
                (
                    shipment_date,
                    forwarding_no,
                    courier_name,
                    destination,
                    pcs,
                    actual_weight,
                    length,
                    width,
                    height,
                    volumetric_weight,
                    mode,
                    awb_no,
                    manifest_no,
                    amount,
                    co_loader,
                    payment_mode,
                    total_dox,
                    transhipment,
                    rto,
                    remarks,
                    added_date,
                    added_by,
                    isdeleted
                )
                VALUES
                (
                    ".($shipment_date ? "'$shipment_date'" : "NULL").",
                    '$forwarding_no',
                    '$courier_name',
                    '$destination',
                    '$pcs',
                    '$actual_weight',
                    '$length',
                    '$width',
                    '$height',
                    '$volumetric_weight',
                    '$mode',
                    '$awb_no',
                    '$manifest_no',
                    '$amount',
                    '$co_loader',
                    '$payment_mode',
                    '$total_dox',
                    '$transhipment',
                    '$rto',
                    '$remarks',
                    '$createdate',
                    '$loginid',
                    '0'
                )
            ");

            if($insert)
            {
                $successCount++;
            }
            else
            {
                $errorCount++;
            }
        }

        fclose($file);

        $msg = "
            Total Inserted : $successCount <br>
            Duplicate AWB Skipped : $duplicateCount <br>
            Errors : $errorCount
        ";
    }
    else
    {
        $msg = "Please Select CSV File";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<title>Bulk Upload Outbound CS Data | <?php echo META_TITLE; ?></title>

<?php include "adminscripts.php"; ?>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">

<div class="container-fluid">

<?php

$mainTitleLink = "index.php";
$mainTitle = "Home";

$subTitleLink = "";
$subTitle = "Bulk Upload Outbound CS Data";

include "adminbreadcrumb_lp.php";

?>

<div class="card mb-3">

<div class="card-header">

<div class="row">

<div class="col-md-6">

<i class="fa fa-upload"></i>
<?php echo $pageheading; ?>

</div>

<div class="col-md-6 text-right">

<a href="manage_cs_data.php" class="btn btn-primary btn-sm">

<i class="fa fa-list"></i>
List Data

</a>

</div>

</div>

</div>

<div class="card-body">

<?php if(isset($msg)){ ?>

<div class="alert alert-info">
<?php echo $msg; ?>
</div>

<?php } ?>

<div class="alert alert-warning">

<strong>CSV Format:</strong>

<br><br>
<a href="Outbound-CS-Data.csv">Download Sample File </a>

</div>

<form method="post" enctype="multipart/form-data">

<div class="form-group">

<label>Select CSV File</label>

<input
type="file"
name="csv_file"
accept=".csv"
class="form-control"
required>

</div>

<button
type="submit"
name="upload"
class="btn btn-success">

<i class="fa fa-upload"></i>

Upload CSV

</button>

</form>

</div>

</div>

</div>

<?php include "adminfooter.php"; ?>

<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>

<?php include "logoutpopup.php"; ?>
<?php include "bottomscript.php"; ?>

</div>

</body>
</html>

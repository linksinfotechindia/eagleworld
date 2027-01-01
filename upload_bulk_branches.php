<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if(($itype=='3')||($itype=='5')){
	header("location:index.php");
	exit;
}

$pageheading = "Upload Branch CSV";

$msg = "";
$errorRows = array();

if(isset($_POST['upload']))
{
    if(isset($_FILES['csv_file']) && $_FILES['csv_file']['name'] != '')
    {

        $fileName = $_FILES['csv_file']['tmp_name'];

        $file = fopen($fileName, "r");

        // SKIP HEADER
        fgetcsv($file);

        $success = 0;
        $failed  = 0;
		$rowNo = 1;

        while(($data = fgetcsv($file, 10000, ",")) !== FALSE)
        {
			$rowNo++;

            /*
            CSV FORMAT

            customer_name,
            branch_code,
            branch_name,
            branch_address,
            region,
            state_name,
            city_name,
            pin_code,
            gst_no,
            city_grade
            */

            $customer_name = mysqli_real_escape_string($conn, trim($data[0]));
            $branch_code   = mysqli_real_escape_string($conn, trim($data[1]));
            $branch_name   = mysqli_real_escape_string($conn, trim($data[2]));
            $branch_address= mysqli_real_escape_string($conn, trim($data[3]));
            $region        = mysqli_real_escape_string($conn, trim($data[4]));
            $state_name    = mysqli_real_escape_string($conn, trim($data[5]));
            $city_name     = mysqli_real_escape_string($conn, trim($data[6]));
            $pin_code      = mysqli_real_escape_string($conn, trim($data[7]));
            $gst_no        = strtoupper(mysqli_real_escape_string($conn, trim($data[8])));
            $city_grade    = mysqli_real_escape_string($conn, trim($data[9]));

            // REQUIRED VALIDATION
            if(
                $customer_name == '' ||
                $branch_code == '' ||
                $branch_name == '' ||
                $state_name == '' ||
                $city_name == ''
            )
            {
                $errorRows[] = "Row $rowNo : Required fields missing";
				$failed++;
				continue;
            }

            // FETCH CUSTOMER ID
            $customerQry = mysqli_query($conn,"
                SELECT id
                FROM customer_master
                WHERE customer_name='$customer_name'
                AND isactive='1'
                LIMIT 1
            ");

            if(mysqli_num_rows($customerQry) == 0)
            {
               $errorRows[] = "Row $rowNo : Customer not found - $customer_name";
				$failed++;
				continue;
            }

            $customerData = mysqli_fetch_assoc($customerQry);
            $customer_id  = $customerData['id'];

            // FETCH STATE ID
            $stateQry = mysqli_query($conn,"
                SELECT id
                FROM state_master
                WHERE statename='$state_name'
                AND isactive='1'
                LIMIT 1
            ");

            if(mysqli_num_rows($stateQry) == 0)
            {
                $errorRows[] = "Row $rowNo : State not found - $state_name";
				$failed++;
				continue;
            }

            $stateData = mysqli_fetch_assoc($stateQry);
            $state_id  = $stateData['id'];

            // FETCH CITY ID
            $cityQry = mysqli_query($conn,"
                SELECT id
                FROM city_master
                WHERE cityname='$city_name'
                AND state_id='$state_id'
                AND isactive='1'
                LIMIT 1
            ");

            if(mysqli_num_rows($cityQry) == 0)
            {
                $errorRows[] = "Row $rowNo : City not found - $city_name";
				$failed++;
				continue;
            }

            $cityData = mysqli_fetch_assoc($cityQry);
            $city_id  = $cityData['id'];

            // DUPLICATE BRANCH CODE CHECK
            $dupQry = mysqli_query($conn,"
                SELECT id
                FROM branch_master
                WHERE branch_code='$branch_code' and customer_id='$customer_id'
                AND isdeleted='0'
            ");

            if(mysqli_num_rows($dupQry) > 0)
            {
               $errorRows[] = "Row $rowNo : Duplicate Branch Code - $branch_code";
				$failed++;
				continue;
            }

            // PINCODE VALIDATION
            if(!preg_match('/^[0-9]{6}$/',$pin_code))
            {
               $errorRows[] = "Row $rowNo : Invalid Pincode - $pin_code";
				$failed++;
				continue;
            }

            // GST VALIDATION
           /* if(!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[A-Z0-9]{1}Z[A-Z0-9]{1}$/',$gst_no))
            {
                $failed++;
                continue;
            }
			*/
			
            $createtime = date('Y-m-d H:i:s');

            $insert = "
            INSERT INTO branch_master
            (
                customer_id,
                branch_type,
                branch_code,
                branch_name,
                branch_address,
                state_id,
                city_id,
                pin_code,
                gst_no,
                region,
                grade_name,
                isactive,
                isdeleted,
                added_date
            )
            VALUES
            (
                '$customer_id',
                'Branch',
                '$branch_code',
                '$branch_name',
                '$branch_address',
                '$state_id',
                '$city_id',
                '$pin_code',
                '$gst_no',
                '$region',
                '$city_grade',
                '1',
                '0',
                '$createtime'
            )";

            $result = mysqli_query($conn, $insert);

            if($result)
            {
                $success++;
            }
            else
            {
                $errorRows[] = "Row $rowNo : Database Error - ".mysqli_error($conn);
				$failed++;
            }
        }

        fclose($file);

					   $msg = "
				<div class='alert alert-success'>
					<b>Total Imported:</b> $success
					<br>
					<b>Failed Records:</b> $failed
				</div>";

				if(count($errorRows) > 0)
				{
					$msg .= "<div class='alert alert-danger'>";
					$msg .= "<b>Upload Errors:</b><hr>";

					foreach($errorRows as $err)
					{
						$msg .= $err."<br>";
					}

					$msg .= "</div>";
				}
    }
    else
    {
        $msg = "
        <div class='alert alert-danger'>
            Please Select CSV File
        </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Upload Branch CSV</title>

<?php include "adminscripts.php";?>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php";?>

<div class="content-wrapper">

<div class="container-fluid">

<?php
$mainTitleLink = "index.php";
$mainTitle = "Home";
$subTitleLink = "";
$subTitle = "Upload Branch CSV";

include "adminbreadcrumb.php";
?>

<div class="card mb-3">

<div class="card-header">

<div class="row">

<div class="col-md-6">
    <i class="fa fa-upload"></i>
    Upload Branch CSV
</div>

<div class="col-md-6 text-right">

    <a href="sample_branch.csv"
       class="btn btn-primary btn-sm">

       Download Sample CSV

    </a>

</div>

</div>

</div>

<div class="card-body">

<?php echo $msg; ?>

<form method="post" enctype="multipart/form-data">

<div class="form-group">

<label>Select CSV File</label>

<input type="file"
       name="csv_file"
       accept=".csv"
       class="form-control"
       required>

</div>

<br>

<button type="submit"
        name="upload"
        class="btn btn-success">

    Upload CSV

</button>

</form>

<br><br>

<div class="alert alert-info">

<b>CSV Format:</b>

<hr>

customer_name,<br>
branch_code,<br>
branch_name,<br>
branch_address,<br>
region,<br>
state_name,<br>
city_name,<br>
pin_code,<br>
gst_no,<br>
city_grade

</div>

</div>

</div>

</div>

<?php include "adminfooter.php";?>

</div>

</body>
</html>
<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

// Permission Check
if(($itype == '3') || ($itype == '5')) {
    header("location:index.php");
    exit;
}

$pageheading = "Bulk Upload Cities";

if(isset($_POST['upload'])) {

    if(isset($_FILES['csv_file']) && $_FILES['csv_file']['name'] != '') {

        $fileName = $_FILES['csv_file']['tmp_name'];

        $file = fopen($fileName, "r");

        $successCount = 0;
        $duplicateCount = 0;
        $errorCount = 0;

        // Skip Header Row
        fgetcsv($file);

        while(($row = fgetcsv($file, 1000, ",")) !== FALSE) {

            /*
            CSV FORMAT:
            State Name, City Name, City Grade

            Example:
            Maharashtra,Mumbai,Metro
            Gujarat,Ahmedabad,Major City
            */

            $stateName = trim($row[0]);
            $cityName  = trim($row[1]);
            $cityGrade = trim($row[2]);

            if($stateName == '' || $cityName == '') {
                $errorCount++;
                continue;
            }

            // Find State ID from State Name
            $stateQuery = mysqli_query($conn, "
                SELECT id 
                FROM state_master 
                WHERE statename = '$stateName'
                AND isdeleted='0'
                LIMIT 1
            ");

            if(mysqli_num_rows($stateQuery) == 0) {
                $errorCount++;
                continue;
            }

            $stateData = mysqli_fetch_assoc($stateQuery);
            $stateid = $stateData['id'];

            // Duplicate Check
            $dupQuery = mysqli_query($conn, "
                SELECT id 
                FROM city_master
                WHERE cityname = '$cityName'
                AND state_id = '$stateid'
                AND isdeleted='0'
            ");

            if(mysqli_num_rows($dupQuery) > 0) {
                $duplicateCount++;
                continue;
            }

            // Insert Record
            $createdate = date('Y-m-d H:i:s');

            $insert = mysqli_query($conn, "
                INSERT INTO city_master
                (
                    state_id,
                    cityname,
                    city_grade,
                    isactive,
                    isdeleted,
                    added_date
                )
                VALUES
                (
                    '$stateid',
                    '$cityName',
                    '$cityGrade',
                    '1',
                    '0',
                    '$createdate'
                )
            ");

            if($insert) {
                $successCount++;
            } else {
                $errorCount++;
            }
        }

        fclose($file);

        $msg =  "
            Total Inserted: $successCount <br>
            Duplicate Cities Skipped: $duplicateCount <br>
            Errors: $errorCount
        ";

        
    } else {

        $msg =  "Please Select CSV File";

        
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Bulk Upload Cities | <?php echo META_TITLE; ?></title>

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
        $subTitle = "Bulk Upload Cities";

        include "adminbreadcrumb.php";
        ?>

        <div class="card mb-3">

            <div class="card-header">

                <div class="row">

                    <div class="col-md-6">
                        <i class="fa fa-upload"></i>
                        <?php echo $pageheading; ?>
                    </div>

                    <div class="col-md-6 text-right">
                        <a href="listcities.php" class="btn btn-primary btn-sm">
                            <i class="fa fa-list"></i>
                            List Cities
                        </a>
                    </div>

                </div>

            </div>

            <div class="card-body">

                <?php if(isset($msg)) { ?>

                    <div class="alert alert-info">
                        <?php
                        echo $msg;
                        ?>
                    </div>

                <?php } ?>

                <div class="alert alert-warning">
                    <strong>CSV Format:</strong><br><br>

                    Example:<br>
                    <a href="sample_cities.csv">Click for File Format</a>
                </div>

                <form method="post" enctype="multipart/form-data">

                    <div class="form-group">

                        <label>Select CSV File</label>

                        <input
                            type="file"
                            name="csv_file"
                            accept=".csv"
                            class="form-control"
                            required
                        >

                    </div>

                    <button
                        type="submit"
                        name="upload"
                        class="btn btn-success"
                    >
                        <i class="fa fa-upload"></i>
                        Upload Cities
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
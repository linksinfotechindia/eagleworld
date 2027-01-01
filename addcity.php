<?php 
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

// Permission check
if(($itype == '3') || ($itype == '5')) {
    header("location:index.php"); 
    exit;
}

$tblName = "city_master";

if(isset($_POST['submit'])) {
    $title = cleartext($_POST['title']);
    $stateid = cleartext($_POST['stateid']);	
    $city_grade = cleartext($_POST['city_grade']);	

    // Basic Validation
    if($title == '' || $stateid == '') {
        $_SESSION['msg'] = "Please Enter valid name/code";
        echo ("<SCRIPT LANGUAGE='JavaScript'>
            window.location.href='addcity.php';
            </SCRIPT>");
        exit;
    }

    // --- DUPLICATE CHECK LOGIC ---
    // Check if city already exists in the same state (excluding deleted ones)
    $check_dup = "SELECT id FROM city_master WHERE cityname = '$title' AND state_id = '$stateid' AND isdeleted = '0'";
    $res_dup = mysqli_query($conn, $check_dup);

    if(mysqli_num_rows($res_dup) > 0) {
        $_SESSION['msg'] = "Error: City '$title' already exists in the selected state.";
        echo ("<SCRIPT LANGUAGE='JavaScript'>
            window.alert('Duplicate Entry: This city already exists in the selected state.');
            window.location.href='addcity.php';
            </SCRIPT>");
        exit;
    }

    // Process Insertion
    $createtime = date('Y-m-d H:i:s');
    $ip_address = getHostByName(getHostName());

    $insert = "INSERT INTO city_master (state_id, cityname, city_grade, isactive, isdeleted, added_date) 
               VALUES ('$stateid', '$title', '$city_grade', '1', '0', '$createtime')"; 
    
    $result = mysqli_query($conn, $insert);

    if($result) {
        $_SESSION['msg'] = "Record Added Successfully";
        echo ("<SCRIPT LANGUAGE='JavaScript'>
            window.location.href='listcities.php';
            </SCRIPT>");
        exit;
    } else {
        $_SESSION['msg'] = "Database Error. Please try again.";
        echo ("<SCRIPT LANGUAGE='JavaScript'>
            window.location.href='addcity.php';
            </SCRIPT>");
        exit;
    }
}

$pageheading = " Add City";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add City | <?php echo META_TITLE; ?></title>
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
    $subTitle = "Add City";
    include "adminbreadcrumb.php"; 
    ?>

    <div class="card mb-3">
        <div class="card-header">
            <div class="row">
                <div class="col-md-6">
                    <i class="fa fa-plus-circle"></i> <?php echo $pageheading; ?>
                </div>
                <div class="col-md-6" style="text-align:right">
				<a href="bulk_upload_cities.php" class="btn btn-sm btn-primary"><i class="fa fa-list"></i> Bulk Upload City</a> |
                    <a href="listcities.php" class="btn btn-sm btn-primary"><i class="fa fa-list"></i> List Cities</a> 
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <?php if(isset($_SESSION['msg'])) { ?>
                <div class="alert alert-info"><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></div>
            <?php } ?>

            <div class="table-responsive">
                <form action="<?php echo $_SERVER['PHP_SELF'];?>" method="post">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <tbody>
                            <tr>
                                <td width="30%">Select State</td>
                                <td>
                                    <?php
                                    $sqlheader = "SELECT * FROM state_master WHERE isactive='1' AND isdeleted='0' ORDER BY statename ASC";
                                    $resheader = mysqli_query($conn, $sqlheader);
                                    ?>
                                    <select name="stateid" class="form-control" required>
                                        <option value="">-- Select State --</option>
                                        <?php while($rheader = mysqli_fetch_array($resheader)){ ?>
                                            <option value="<?php echo $rheader['id']; ?>"><?php echo $rheader['statename']; ?></option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <td>Enter City Name</td>
                                <td><input type="text" name="title" placeholder="e.g. Mumbai" class="form-control" required /></td>
                            </tr>

                            <tr>
                                <td>City Grade</td>
                                <td>
                                    <select name="city_grade" required class="form-control">
                                        <option value="">-- Select Grade --</option>
                                        <option value="Rural">Rural</option>
                                        <option value="Major City">Major City</option>
                                        <option value="Remote">Remote</option>
                                        <option value="Metro">Metro</option>
                                        <option value="Special Destination">Special Destination</option>
                                        <option value="Non-Metro">Non-Metro</option>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <td></td>
                                <td>
                                    <button type="submit" name="submit" class="btn btn-success">
                                        <i class="fa fa-check"></i> Submit Record
                                    </button>
                                </td>
                            </tr>
                        </tbody>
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
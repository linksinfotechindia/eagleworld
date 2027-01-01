<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("location:index.php");
    exit;
}

$tblName = "asset_type_master";
$mode    = isset($_REQUEST['m']) ? $_REQUEST['m'] : "";
$action  = isset($_REQUEST['action']) ? $_REQUEST['action'] : "";
$id      = isset($_REQUEST['id']) ? MyDecoder($_REQUEST['id']) : "";


/* =========================
   EXPORT TO EXCEL
========================= */
if (isset($_REQUEST['export']) && $_REQUEST['export'] == "excel") {

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=asset_list.xls");

    echo "<table border='1'>";

    echo "<tr>
            <th>Sr No</th>
            <th>Asset Code</th>
            <th>Asset Name</th>
          </tr>";

    $export_sql = "SELECT * FROM $tblName ORDER BY id DESC";
    $export_result = mysqli_query($conn, $export_sql);

    $sr = 1;

    while ($export_row = mysqli_fetch_array($export_result)) {

        echo "<tr>
                <td>" . $sr . "</td>
                <td>" . $export_row['main_bill_category'] . "</td>
                <td>" . $export_row['id'] . "</td>
                <td>" . $export_row['asset_name'] . "</td>
              </tr>";

        $sr++;
    }

    echo "</table>";
    exit;
}


/* =========================
   ADD RECORD
========================= */
if (isset($_REQUEST['submit'])) {

    $title = cleartext($_REQUEST['title']);
	$billing_asset_category = $_REQUEST['billing_asset_category'];
	

    if (($title == '')) {

        $_SESSION['msg'] = "Please Enter valid name/code";

        echo ("<SCRIPT LANGUAGE='JavaScript'>
        window.location.href='addasset.php';
        </SCRIPT>");

        exit;
    }

    $createtime = date('Y-m-d h:i:s');
    $ip_address = getHostByName(getHostName());

    if ($title) {

        $insert = "INSERT INTO asset_type_master(asset_name,main_bill_category,isactive,isdeleted)
                   VALUES('$title','$billing_asset_category','1','0')";

        $result = mysqli_query($conn, $insert);

        $_SESSION['msg'] = "Record Added Successfully";

        echo ("<SCRIPT LANGUAGE='JavaScript'>
        window.location.href='addasset.php';
        </SCRIPT>");

        exit;
    }
}


/* =========================
   DELETE / RESTORE
========================= */

if ($action == MyEncoder('trash')) {

    mysqli_query($conn, "UPDATE $tblName SET isdeleted='1' WHERE id='$id'");

    $_SESSION['msg'] = "Record Trashed Successfully";

    header("location:addasset.php");
    exit;
}

if ($action == MyEncoder('restore')) {

    mysqli_query($conn, "UPDATE $tblName SET isdeleted='0' WHERE id='$id'");

    $_SESSION['msg'] = "Record Restored Successfully";

    header("location:addasset.php");
    exit;
}

if ($action == MyEncoder('delete')) {

    mysqli_query($conn, "DELETE FROM $tblName WHERE id='$id'");

    $_SESSION['msg'] = "Record Deleted Successfully";

    header("location:addasset.php");
    exit;
}

$pageheading = "Add Asset";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Add Asset</title>

    <?php include "adminscripts.php"; ?>

</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

    <!-- Navigation -->
    <?php include "leftpanel.php"; ?>

    <div class="content-wrapper">

        <div class="container-fluid">

            <!-- Breadcrumb -->
            <?php

            $mainTitleLink = "index.php";
            $mainTitle     = "Home";
            $subTitleLink  = "";
            $subTitle      = "Add Asset";

            include "adminbreadcrumb.php";
            ?>

            <div class="card mb-3">

                <div class="card-header">
                    <i class="fa fa-plus"></i> Add Asset
                </div>

                <div class="card-body">

                    <!-- MESSAGE -->
                    <?php
                    if (isset($_SESSION['msg']) && $_SESSION['msg'] != "") {
                    ?>
                        <div class="alert alert-success">
                            <?php
                            echo $_SESSION['msg'];
                            unset($_SESSION['msg']);
                            ?>
                        </div>
                    <?php } ?>


                    <!-- ADD FORM -->
                    <div class="table-responsive">

                        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">

                            <table class="table table-bordered" width="90%" cellspacing="0">

                                <tr>
                                    <td width="50%">Asset Name</td>

                                    <td>
                                        <input type="text"
                                            name="title"
                                            placeholder="Enter Asset Name"
                                            class="form-control"
                                            required />
                                    </td>
                                </tr>
							
								<tr>
                                    <td width="50%">Billing Asset Category Name</td>

                                    <td>
                                        <?
										$sqlheader = "SELECT * FROM bill_asset_categories_movement WHERE isactive='1'";
										$resheader = mysqli_query($conn,$sqlheader);
										?>
										<select name="billing_asset_category" class="form-control" required>
										<option value="">Select Category</option>
										<? while($rheader = mysqli_fetch_array($resheader)){?>
										<option value="<?=$rheader['asset_category_name']?>"><?=$rheader['asset_category_name']?></option>
										<?}?>
										</select>
                                    </td>
                                </tr>

                                <tr>
                                    <td></td>

                                    <td>
                                        <input type="submit"
                                            name="submit"
                                            value="Submit"
                                            class="btn btn-primary" />
                                    </td>
                                </tr>

                            </table>

                        </form>

                    </div>


                    <!-- EXPORT BUTTON -->
                    <div class="mb-3">

                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>?export=excel"
                            class="btn btn-success">

                            <i class="fa fa-file-excel-o"></i>
                            Export To Excel

                        </a>

                    </div>


                    <!-- DATA TABLE -->
                    <div class="table-responsive">

                        <table class="table table-bordered"
                            id="dataTable"
                            width="100%"
                            cellspacing="0">

                            <thead>

                                <tr>
                                    <th>Sr No.</th>
                                    <th>Billing Category</th>
                                    <th>Asset Code</th>
                                    <th>Asset Type</th>
                                    <th>Delete</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $sql = "SELECT * FROM $tblName where isactive='1' ORDER BY id DESC";

                                $result = mysqli_query($conn, $sql);

                                $i = 1;

                                while ($row = mysqli_fetch_array($result)) {
                                ?>

                                    <tr>

                                        <td><?php echo $i; ?></td>

                                        <td><?php echo $row['main_bill_category']; ?></td> 
										
										<td><?php echo $row['id']; ?></td>

                                        <td><?php echo $row['asset_name']; ?></td>

                                        <td>

                                            <?php if ($row['isdeleted'] == '0') { ?>

                                                <a href="<?php echo $_SERVER['PHP_SELF']; ?>?action=<?php echo MyEncoder('trash'); ?>&id=<?php echo MyEncoder($row['id']); ?>"
                                                    class="btn btn-danger btn-sm"
                                                    title="Delete"
                                                    onclick="return confirm('Are you sure you want to trash this record?')">

                                                    <i class="fa fa-trash-o"></i>

                                                </a>

                                            <?php } else { ?>

                                                <a href="<?php echo $_SERVER['PHP_SELF']; ?>?action=<?php echo MyEncoder('restore'); ?>&id=<?php echo MyEncoder($row['id']); ?>"
                                                    class="btn btn-primary btn-sm"
                                                    title="Restore"
                                                    onclick="return confirm('Are you sure you want to restore this record?')">

                                                    <i class="fa fa-refresh"></i>

                                                </a>

                                                <a href="<?php echo $_SERVER['PHP_SELF']; ?>?action=<?php echo MyEncoder('delete'); ?>&id=<?php echo MyEncoder($row['id']); ?>"
                                                    class="btn btn-info btn-sm"
                                                    title="Delete Permanently"
                                                    onclick="return confirm('Are you sure you want to permanently delete this record?')">

                                                    <i class="fa fa-trash-o"></i>

                                                </a>

                                            <?php } ?>

                                        </td>

                                    </tr>

                                <?php
                                    $i++;
                                }
                                ?>

                            </tbody>

                        </table>

                    </div>

                </div>

                <div class="card-footer small text-muted"></div>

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
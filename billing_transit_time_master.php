<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? (int)$_SESSION['adminlogin_id'] : 0;
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

function esc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectPage($message, $type = "success") {
    $_SESSION['transit_time_msg'] = $message;
    $_SESSION['transit_time_msg_type'] = $type;
    header("Location: billing_transit_time_master.php");
    exit;
}

$message = isset($_SESSION['transit_time_msg']) ? $_SESSION['transit_time_msg'] : "";
$messageType = isset($_SESSION['transit_time_msg_type']) ? $_SESSION['transit_time_msg_type'] : "success";

unset($_SESSION['transit_time_msg'], $_SESSION['transit_time_msg_type']);

$action = isset($_GET['action']) ? trim($_GET['action']) : "";
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* Delete record */
if ($action === "delete" && $id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM billing_transit_time_master WHERE id = ?"
    );

    if (!$stmt) {
        redirectPage("Delete query preparation failed: " . mysqli_error($conn), "danger");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        redirectPage("Unable to delete record: " . $error, "danger");
    }

    if (mysqli_stmt_affected_rows($stmt) < 1) {
        mysqli_stmt_close($stmt);
        redirectPage("Transit Time record not found.", "danger");
    }

    mysqli_stmt_close($stmt);
    redirectPage("Transit Time record deleted successfully.");
}

/* Default form values */
$formId = 0;
$movementType = "";
$fromLocation = "";
$toLocation = "";
$transitDays = "";
$specification = "";
$isActive = 1;
$isView = false;

/* Load record for edit/view */
if (($action === "edit" || $action === "view") && $id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, movement_type, from_location, to_location,
                transit_days, specification, isactive
         FROM billing_transit_time_master
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        redirectPage("Unable to load record: " . mysqli_error($conn), "danger");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $record = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$record) {
        redirectPage("Transit Time record not found.", "danger");
    }

    $formId = (int)$record['id'];
    $movementType = $record['movement_type'];
    $fromLocation = $record['from_location'];
    $toLocation = $record['to_location'];
    $transitDays = $record['transit_days'];
    $specification = $record['specification'];
    $isActive = (int)$record['isactive'];
    $isView = ($action === "view");
}

/* Add / Update */
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $formId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $movementType = isset($_POST['movement_type']) ? trim($_POST['movement_type']) : "";
    $fromLocation = isset($_POST['from_location']) ? trim($_POST['from_location']) : "";
    $toLocation = isset($_POST['to_location']) ? trim($_POST['to_location']) : "";
    $transitDays = isset($_POST['transit_days']) ? trim($_POST['transit_days']) : "";
    $specification = isset($_POST['specification']) ? trim($_POST['specification']) : "";
    $isActive = isset($_POST['isactive']) ? (int)$_POST['isactive'] : 1;

    if ($movementType === "") {
        $message = "Movement Type is required.";
        $messageType = "danger";
    } elseif ($fromLocation === "") {
        $message = "From Location is required.";
        $messageType = "danger";
    } elseif ($toLocation === "") {
        $message = "To Location is required.";
        $messageType = "danger";
    } elseif ($transitDays === "" || !is_numeric($transitDays) || (int)$transitDays < 0) {
        $message = "Enter a valid Transit Time in days.";
        $messageType = "danger";
    } else {
        $transitDays = (int)$transitDays;

        /* Duplicate check */
        if ($formId > 0) {
            $duplicateSql = "
                SELECT id
                FROM billing_transit_time_master
                WHERE movement_type = ?
                  AND from_location = ?
                  AND to_location = ?
                  AND id <> ?
                LIMIT 1
            ";

            $stmt = mysqli_prepare($conn, $duplicateSql);

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sssi",
                    $movementType,
                    $fromLocation,
                    $toLocation,
                    $formId
                );
            }
        } else {
            $duplicateSql = "
                SELECT id
                FROM billing_transit_time_master
                WHERE movement_type = ?
                  AND from_location = ?
                  AND to_location = ?
                LIMIT 1
            ";

            $stmt = mysqli_prepare($conn, $duplicateSql);

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sss",
                    $movementType,
                    $fromLocation,
                    $toLocation
                );
            }
        }

        if (!$stmt) {
            $message = "Duplicate validation query failed: " . mysqli_error($conn);
            $messageType = "danger";
        } else {
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            $duplicateFound = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);

            if ($duplicateFound) {
                $message = "The same Movement Type, From Location and To Location combination already exists.";
                $messageType = "danger";
            } else {
                $ipAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : "";

                if ($formId > 0) {
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE billing_transit_time_master
                         SET movement_type = ?,
                             from_location = ?,
                             to_location = ?,
                             transit_days = ?,
                             specification = ?,
                             isactive = ?,
                             updated_by = ?,
                             updated_ip = ?,
                             updated_at = NOW()
                         WHERE id = ?"
                    );

                    if (!$stmt) {
                        $message = "Update query preparation failed: " . mysqli_error($conn);
                        $messageType = "danger";
                    } else {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "sssisiisi",
                            $movementType,
                            $fromLocation,
                            $toLocation,
                            $transitDays,
                            $specification,
                            $isActive,
                            $loginid,
                            $ipAddress,
                            $formId
                        );

                        if (mysqli_stmt_execute($stmt)) {
                            mysqli_stmt_close($stmt);
                            redirectPage("Transit Time record updated successfully.");
                        }

                        $message = "Unable to update record: " . mysqli_stmt_error($stmt);
                        $messageType = "danger";
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO billing_transit_time_master
                            (
                                movement_type,
                                from_location,
                                to_location,
                                transit_days,
                                specification,
                                isactive,
                                created_by,
                                created_ip,
                                created_at
                            )
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                    );

                    if (!$stmt) {
                        $message = "Insert query preparation failed: " . mysqli_error($conn);
                        $messageType = "danger";
                    } else {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "sssisiis",
                            $movementType,
                            $fromLocation,
                            $toLocation,
                            $transitDays,
                            $specification,
                            $isActive,
                            $loginid,
                            $ipAddress
                        );

                        if (mysqli_stmt_execute($stmt)) {
                            mysqli_stmt_close($stmt);
                            redirectPage("Transit Time record added successfully.");
                        }

                        $message = "Unable to add record: " . mysqli_stmt_error($stmt);
                        $messageType = "danger";
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}

/* Listing */
$listResult = mysqli_query(
    $conn,
    "SELECT id, movement_type, from_location, to_location,
            transit_days, specification, isactive, created_at
     FROM billing_transit_time_master
     ORDER BY id DESC"
);

$listError = "";

if (!$listResult) {
    $listError = mysqli_error($conn);
}

$pageheading = "Transit Time Master";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Transit Time Master</title>

    <?php include "adminscripts.php"; ?>

    <style>
        .required {
            color: #dc3545;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        .action-buttons .btn {
            margin-right: 3px;
            margin-bottom: 3px;
        }

        .specification-cell {
            min-width: 230px;
            white-space: normal;
        }
    </style>

    <script>
        function confirmTransitDelete(name) {
            return window.confirm(
                'Delete Transit Time record for "' + name + '"?\n\nThis action cannot be undone.'
            );
        }
    </script>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
    <div class="container-fluid">

        <?php
        $mainTitleLink = "index.php";
        $mainTitle = "Home";
        $subTitleLink = "";
        $subTitle = "Transit Time Master";
        include "adminbreadcrumb.php";
        ?>

        <?php if ($message !== "") { ?>
            <div class="alert alert-<?php echo esc($messageType); ?> alert-dismissible fade show">
                <?php echo esc($message); ?>

                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php } ?>

        <div class="card mb-3">
            <div class="card-header">
                <i class="fa fa-clock-o"></i>
                <?php echo esc($pageheading); ?>
            </div>

            <div class="card-body">
                <form method="post" action="billing_transit_time_master.php">
                    <input type="hidden" name="id" value="<?php echo (int)$formId; ?>">

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">
                            Movement Type <span class="required">*</span>
                        </label>

                        <div class="col-md-9">
                            <input
                                type="text"
                                name="movement_type"
                                class="form-control"
                                maxlength="150"
                                value="<?php echo esc($movementType); ?>"
                                placeholder="Enter Movement Type"
                                <?php echo $isView ? "readonly" : "required"; ?>
                            >
                        </div>
                    </div>

                   

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">
                            Transit Time (Days) <span class="required">*</span>
                        </label>

                        <div class="col-md-9">
                            <input
                                type="text"
                                name="transit_days"
                                class="form-control"
                                value="<?php echo esc($transitDays); ?>"
                                placeholder="Enter Value"
                                <?php echo $isView ? "readonly" : "required"; ?>
                            >
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">
                            Specification
                        </label>

                        <div class="col-md-9">
                            <textarea
                                name="specification"
                                class="form-control"
                                rows="4"
                                maxlength="1000"
                                placeholder="Enter transit time terms or specification"
                                <?php echo $isView ? "readonly" : ""; ?>
                            ><?php echo esc($specification); ?></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">
                            Status
                        </label>

                        <div class="col-md-9">
                            <select
                                name="isactive"
                                class="form-control"
                                <?php echo $isView ? "disabled" : ""; ?>
                            >
                                <option value="1" <?php echo $isActive === 1 ? "selected" : ""; ?>>
                                    Active
                                </option>

                                <option value="0" <?php echo $isActive === 0 ? "selected" : ""; ?>>
                                    Inactive
                                </option>
                            </select>

                            <?php if ($isView) { ?>
                                <input
                                    type="hidden"
                                    name="isactive"
                                    value="<?php echo (int)$isActive; ?>"
                                >
                            <?php } ?>
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <div class="col-md-9 offset-md-3">

                            <?php if ($isView) { ?>
                                <a
                                    href="billing_transit_time_master.php?action=edit&id=<?php echo (int)$formId; ?>"
                                    class="btn btn-primary"
                                >
                                    <i class="fa fa-edit"></i> Edit
                                </a>

                                <a href="billing_transit_time_master.php" class="btn btn-secondary">
                                    <i class="fa fa-arrow-left"></i> Back
                                </a>
                            <?php } else { ?>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i>
                                    <?php echo $formId > 0 ? "Update Transit Time" : "Save Transit Time"; ?>
                                </button>

                                <a href="billing_transit_time_master.php" class="btn btn-secondary">
                                    <i class="fa fa-refresh"></i> Reset
                                </a>
                            <?php } ?>

                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <i class="fa fa-list"></i>
                Transit Time List
            </div>

            <div class="card-body">
                <?php if ($listError !== "") { ?>
                    <div class="alert alert-danger">
                        List query error: <?php echo esc($listError); ?>
                    </div>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" width="100%">
                        <thead>
                            <tr>
                                <th style="width:70px;">Sr. No.</th>
                                <th>Movement Type</th>
                                <th>From</th>
                                <th>To</th>
                                <th style="width:110px;">Transit Days</th>
                                <th>Specification</th>
                                <th style="width:100px;">Status</th>
                                <th style="width:180px;">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $srNo = 1;

                            if ($listResult && mysqli_num_rows($listResult) > 0) {
                                while ($row = mysqli_fetch_assoc($listResult)) {
                            ?>
                                <tr>
                                    <td><?php echo $srNo++; ?></td>
                                    <td><?php echo esc($row['movement_type']); ?></td>
                                    <td><?php echo esc($row['from_location']); ?></td>
                                    <td><?php echo esc($row['to_location']); ?></td>
                                    <td><?php echo (int)$row['transit_days']; ?></td>
                                    <td class="specification-cell">
                                        <?php echo esc($row['specification'] ?: "-"); ?>
                                    </td>
                                    <td>
                                        <?php if ((int)$row['isactive'] === 1) { ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php } else { ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php } ?>
                                    </td>
                                    <td class="action-buttons">
                                        <a
                                            href="billing_transit_time_master.php?action=view&id=<?php echo (int)$row['id']; ?>"
                                            class="btn btn-info btn-sm"
                                            title="View"
                                        >
                                            <i class="fa fa-eye"></i>
                                        </a>

                                        <a
                                            href="billing_transit_time_master.php?action=edit&id=<?php echo (int)$row['id']; ?>"
                                            class="btn btn-primary btn-sm"
                                            title="Edit"
                                        >
                                            <i class="fa fa-edit"></i>
                                        </a>

                                        <a
                                            href="billing_transit_time_master.php?action=delete&id=<?php echo (int)$row['id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            title="Delete"
                                            onclick="return confirmTransitDelete('<?php echo esc(addslashes($row['movement_type'])); ?>');"
                                        >
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="8" class="text-center">
                                        No Transit Time records found.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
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

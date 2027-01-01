<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? (int)$_SESSION['adminlogin_id'] : 0;
$itype   = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

if (($itype == '3') || ($itype == '5')) {
    header("Location: index.php");
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($message, $type = 'success') {
    $_SESSION['billing_movement_msg'] = $message;
    $_SESSION['billing_movement_msg_type'] = $type;
    header("Location: biiling_movement_type.php");
    exit;
}

$message = $_SESSION['billing_movement_msg'] ?? '';
$messageType = $_SESSION['billing_movement_msg_type'] ?? 'success';
unset($_SESSION['billing_movement_msg'], $_SESSION['billing_movement_msg_type']);

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* Delete record */
if ($action === 'delete' && $id > 0) {
    $stmt = mysqli_prepare($conn, "DELETE FROM billing_movement_types WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        redirectWithMessage("Movement type deleted successfully.");
    }

    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    redirectWithMessage($error !== '' ? $error : "Movement type not found.", "danger");
}

$formId = 0;
$formMovementType = '';
$formSpecification = '';
$isView = ($action === 'view');

/* Save add/edit */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formId = isset($_POST['movement_id']) ? (int)$_POST['movement_id'] : 0;
    $formMovementType = trim($_POST['movement_type'] ?? '');
    $formSpecification = trim($_POST['specification'] ?? '');

    if ($formMovementType === '') {
        $message = "Movement Type is required.";
        $messageType = "danger";
    } elseif ($formSpecification === '') {
        $message = "Specification is required.";
        $messageType = "danger";
    } else {
        if ($formId > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM billing_movement_types WHERE movement_type = ? AND id <> ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, "si", $formMovementType, $formId);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM billing_movement_types WHERE movement_type = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, "s", $formMovementType);
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $duplicate = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($duplicate) {
            $message = "Movement Type already exists.";
            $messageType = "danger";
        } else {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

            if ($formId > 0) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE billing_movement_types
                     SET movement_type = ?, specification = ?, updated_by = ?, updated_ip = ?, updated_at = NOW()
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssisi",
                    $formMovementType,
                    $formSpecification,
                    $loginid,
                    $ipAddress,
                    $formId
                );
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO billing_movement_types
                        (movement_type, specification, isactive, created_by, created_ip, created_at)
                     VALUES (?, ?, 1, ?, ?, NOW())"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssis",
                    $formMovementType,
                    $formSpecification,
                    $loginid,
                    $ipAddress
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                $wasUpdate = $formId > 0;
                mysqli_stmt_close($stmt);
                redirectWithMessage(
                    $wasUpdate
                        ? "Movement type updated successfully."
                        : "Movement type added successfully."
                );
            }

            $message = mysqli_stmt_error($stmt);
            $messageType = "danger";
            mysqli_stmt_close($stmt);
        }
    }
}

/* Load edit/view record */
if (($action === 'edit' || $action === 'view') && $id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, movement_type, specification
         FROM billing_movement_types
         WHERE id = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$row) {
        redirectWithMessage("Movement type not found.", "danger");
    }

    $formId = (int)$row['id'];
    $formMovementType = $row['movement_type'];
    $formSpecification = $row['specification'];
}

$listResult = mysqli_query(
    $conn,
    "SELECT id, movement_type, specification, isactive, created_at
     FROM billing_movement_types
     ORDER BY id DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Billing Movement Type Master</title>
    <?php include "adminscripts.php"; ?>
    <style>
        .required { color: #dc3545; }
        .table td, .table th { vertical-align: middle; }
        .action-buttons a { margin-right: 4px; margin-bottom: 4px; }
        .specification-cell { min-width: 300px; white-space: pre-line; }
    </style>
    <script>
        function confirmMovementDelete(name) {
            return window.confirm('Delete movement type "' + name + '"?\n\nThis action cannot be undone.');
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
        $subTitle = "Billing Movement Type";
        include "adminbreadcrumb.php";
        ?>

        <?php if ($message !== '') { ?>
            <div class="alert alert-<?php echo h($messageType); ?> alert-dismissible fade show">
                <?php echo h($message); ?>
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
            </div>
        <?php } ?>

        <div class="card mb-3">
            <div class="card-header">
                <i class="fa fa-exchange"></i> Billing Movement Type Master
            </div>

            <div class="card-body">
                <form method="post" action="biiling_movement_type.php">
                    <input type="hidden" name="movement_id" value="<?php echo (int)$formId; ?>">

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
                                placeholder="Enter Movement Type"
                                value="<?php echo h($formMovementType); ?>"
                                <?php echo $isView ? 'readonly' : 'required'; ?>
                            >
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">
                            Specification <span class="required">*</span>
                        </label>
                        <div class="col-md-9">
                            <textarea
                                name="specification"
                                class="form-control"
                                rows="5"
                                maxlength="2000"
                                placeholder="Enter Specification"
                                <?php echo $isView ? 'readonly' : 'required'; ?>
                            ><?php echo h($formSpecification); ?></textarea>
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <div class="col-md-9 offset-md-3">
                            <?php if ($isView) { ?>
                                <a href="biiling_movement_type.php?action=edit&id=<?php echo (int)$formId; ?>" class="btn btn-primary">
                                    <i class="fa fa-edit"></i> Edit
                                </a>
                                <a href="biiling_movement_type.php" class="btn btn-secondary">
                                    <i class="fa fa-arrow-left"></i> Back
                                </a>
                            <?php } else { ?>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i>
                                    <?php echo $formId > 0 ? 'Update Movement Type' : 'Save Movement Type'; ?>
                                </button>
                                <a href="biiling_movement_type.php" class="btn btn-secondary">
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
                <i class="fa fa-list"></i> Movement Type List
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" width="100%">
                        <thead>
                            <tr>
                                <th style="width:70px;">Sr. No.</th>
                                <th style="width:220px;">Movement Type</th>
                                <th>Specification</th>
                                <th style="width:100px;">Status</th>
                                <th style="width:190px;">Action</th>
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
                                <td><?php echo h($row['movement_type']); ?></td>
                                <td class="specification-cell"><?php echo h($row['specification']); ?></td>
                                <td>
                                    <?php if ((int)$row['isactive'] === 1) { ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php } else { ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php } ?>
                                </td>
                                <td class="action-buttons">
                                    <a href="biiling_movement_type.php?action=view&id=<?php echo (int)$row['id']; ?>"
                                       class="btn btn-info btn-sm" title="View">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a href="biiling_movement_type.php?action=edit&id=<?php echo (int)$row['id']; ?>"
                                       class="btn btn-primary btn-sm" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <a href="biiling_movement_type.php?action=delete&id=<?php echo (int)$row['id']; ?>"
                                       class="btn btn-danger btn-sm" title="Delete"
                                       onclick="return confirmMovementDelete('<?php echo h(addslashes($row['movement_type'])); ?>');">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr>
                                <td colspan="5" class="text-center">No movement types found.</td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include "adminfooter.php"; ?>
    <a class="scroll-to-top rounded" href="#page-top"><i class="fa fa-angle-up"></i></a>
    <?php include "logoutpopup.php"; ?>
    <?php include "bottomscript.php"; ?>
</div>
</body>
</html>

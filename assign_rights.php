<?php
include "db/mysql.php";
include "adminprotect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$loginid     = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : '';
$itype       = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 0;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageheading = ' Assign Access Rights';
$errors = array();
$success_message = '';

if (!empty($_SESSION['rights_success'])) {
    $success_message = (string)$_SESSION['rights_success'];
    unset($_SESSION['rights_success']);
}

/*
|--------------------------------------------------------------------------
| User Master
|--------------------------------------------------------------------------
| Actual structure confirmed from listuser.php:
|   Table: user_master
|   Primary ID: id
|   Employee Name: employeename
|   Employee Code: employeecode
|   Email: emailid
|   Phone: phoneno
|   Active: isactive
|   Deleted: isdeleted
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Save Rights
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['form_action'])
    && $_POST['form_action'] === 'save_rights') {

    $csrf = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';

    if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Invalid or expired form request. Please refresh the page and try again.';
    }

    $selected_user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $menu_ids = isset($_POST['menu_ids']) && is_array($_POST['menu_ids'])
        ? array_values(array_unique(array_filter(array_map('intval', $_POST['menu_ids']))))
        : array();

    if ($selected_user_id <= 0) {
        $errors[] = 'Please select a valid user.';
    }

    if (!$errors) {
        try {
            mysqli_begin_transaction($conn);

            $deleteStmt = mysqli_prepare(
                $conn,
                "DELETE FROM user_menu_rights WHERE user_id = ?"
            );
            mysqli_stmt_bind_param($deleteStmt, 'i', $selected_user_id);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);

            if (!empty($menu_ids)) {
                $insertStmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO user_menu_rights
                        (user_id, menu_id, assigned_by, assigned_at)
                     SELECT ?, m.menu_id, ?, NOW()
                     FROM menu_master m
                     WHERE m.menu_id = ?
                       AND m.active_status = 1
                     LIMIT 1"
                );

                foreach ($menu_ids as $menu_id) {
                    if ($menu_id <= 0) {
                        continue;
                    }

                    mysqli_stmt_bind_param(
                        $insertStmt,
                        'iii',
                        $selected_user_id,
                        $employee_id,
                        $menu_id
                    );
                    mysqli_stmt_execute($insertStmt);
                }

                mysqli_stmt_close($insertStmt);
            }

            mysqli_commit($conn);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['rights_success'] = 'Access rights saved successfully.';

            header(
                'Location: assign_rights.php?user_id=' .
                urlencode((string)$selected_user_id)
            );
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log('Assign rights error: ' . $e->getMessage());
            $errors[] = 'Unable to save access rights. Database error: ' . $e->getMessage();
        }
    }
}

/*
|--------------------------------------------------------------------------
| Selected User
|--------------------------------------------------------------------------
*/
$selected_user_id = 0;

if (isset($_GET['user_id'])) {
    $selected_user_id = (int)$_GET['user_id'];
}

if (isset($_POST['user_id'])) {
    $selected_user_id = (int)$_POST['user_id'];
}

/*
|--------------------------------------------------------------------------
| Fetch Users
|--------------------------------------------------------------------------
*/
$users = array();

$userSql = "
    SELECT
        id AS user_id,
        employeename AS user_name,
        employeecode,
        emailid
    FROM user_master
    WHERE isactive = '1'
      AND isdeleted = '0'
    ORDER BY employeename ASC
";

try {
    $userResult = mysqli_query($conn, $userSql);

    while ($user = mysqli_fetch_assoc($userResult)) {
        $users[] = $user;
    }
} catch (Throwable $e) {
    $errors[] = 'Unable to load users from user_master.';
    error_log('Assign rights user query error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| Fetch Existing Assigned Rights
|--------------------------------------------------------------------------
*/
$assigned_rights = array();

if ($selected_user_id > 0) {

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT menu_id
             FROM user_menu_rights
             WHERE user_id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $selected_user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $assigned_rights[] = (int)$row['menu_id'];
        }

        mysqli_stmt_close($stmt);

    } catch (Throwable $e) {
        $errors[] = 'Unable to load existing access rights.';
        error_log('Assign rights load rights error: ' . $e->getMessage());
    }
}

/*
|--------------------------------------------------------------------------
| Fetch Menu Master
|--------------------------------------------------------------------------
*/
$menus = array();

try {
    $menuSql = "
        SELECT
            menu_id,
            menu_heading,
            menu_name,
            php_link,
            icon_class,
            target,
            active_status,
            menu_order
        FROM menu_master
        WHERE active_status = 1
        ORDER BY
            menu_order ASC,
            menu_heading ASC,
            menu_name ASC
    ";

    $menuResult = mysqli_query($conn, $menuSql);

    while ($menu = mysqli_fetch_assoc($menuResult)) {

        $heading = trim((string)$menu['menu_heading']);

        if ($heading === '') {
            $heading = 'Other';
        }

        if (!isset($menus[$heading])) {
            $menus[$heading] = array();
        }

        $menus[$heading][] = $menu;
    }

} catch (Throwable $e) {
    $errors[] = 'Unable to load menu master. Database error: ' . $e->getMessage();
    error_log('Assign rights menu query error: ' . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">

  <title>Assign Access Rights</title>

  <?php include "adminscripts.php";?>

  <style>
    .rights-section {
        border: 1px solid #e1e1e1;
        margin-bottom: 15px;
        background: #fff;
    }

    .rights-section-heading {
        background: #f3f3f3;
        border-bottom: 1px solid #ddd;
        padding: 10px 12px;
        font-weight: 600;
    }

    .rights-section-body {
        padding: 10px 15px;
    }

    .rights-item {
        padding: 8px 5px;
        border-bottom: 1px solid #eeeeee;
        min-height: 52px;
    }

    .rights-item:last-child {
        border-bottom: 0;
    }

    .rights-item label {
        margin-bottom: 0;
        cursor: pointer;
        font-weight: 500;
    }

    .rights-link {
        display: block;
        font-size: 12px;
        color: #888;
        margin-left: 22px;
        margin-top: 2px;
        word-break: break-all;
    }

    .heading-check-wrap {
        float: right;
        font-weight: normal;
        font-size: 13px;
    }

    .rights-actions {
        margin-bottom: 15px;
    }

    .rights-actions .btn {
        margin-right: 5px;
    }

    .save-row {
        border-top: 1px solid #e5e5e5;
        padding-top: 15px;
        margin-top: 10px;
    }

    .user-select-row td {
        vertical-align: middle;
    }

    .menu-count {
        font-size: 12px;
        color: #777;
        margin-left: 8px;
    }

    @media (max-width: 767px) {
        .heading-check-wrap {
            float: none;
            display: block;
            margin-top: 8px;
        }
    }
  </style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php";?>

<div class="content-wrapper">
  <div class="container-fluid">

    <!-- Breadcrumbs -->
    <?php
      $mainTitleLink = "index.php";
      $mainTitle = "Home";
      $subTitleLink = "";
      $subTitle = "Assign Access Rights";
      include "adminbreadcrumb.php";
    ?>

    <div class="card mb-3">

      <div class="card-header">
        <div class="row">
          <div class="col-md-6">
            <i class="fa fa-lock"></i><?php echo $pageheading; ?>
          </div>

          <div class="col-md-6" style="text-align:right">
            <i class="fa fa-users"></i>
            User Menu Access Management
          </div>
        </div>
      </div>

      <div class="card-body">

        <?php if ($success_message !== '') { ?>
          <div class="alert alert-success">
            <strong>Success!</strong>
            <?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php } ?>

        <?php if (!empty($errors)) { ?>
          <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0">
              <?php foreach ($errors as $error) { ?>
                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
              <?php } ?>
            </ul>
          </div>
        <?php } ?>

        <div class="table-responsive">

          <!-- User Selection -->
          <table class="table" width="100%" cellspacing="0">

            <tr class="user-select-row">
              <td style="width:20%;">
                <strong>Select User</strong>
              </td>

              <td style="width:40%;">
                <select
                    name="user_filter"
                    id="user_filter"
                    class="form-control"
                    onchange="loadUserRights(this.value)"
                >
                    <option value="">Select User</option>

                    <?php foreach ($users as $user) { ?>
                      <option
                        value="<?php echo (int)$user['user_id']; ?>"
                        <?php echo ($selected_user_id === (int)$user['user_id']) ? 'selected' : ''; ?>
                      >
                        <?php
                          echo htmlspecialchars($user['user_name'], ENT_QUOTES, 'UTF-8');

                          if (!empty($user['employeecode'])) {
                              echo ' - ' . htmlspecialchars($user['employeecode'], ENT_QUOTES, 'UTF-8');
                          }
                        ?>
                      </option>
                    <?php } ?>

                </select>
              </td>

              <td style="width:40%;"></td>
            </tr>

          </table>

          <?php if ($selected_user_id > 0) { ?>

          <form
            action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>"
            method="post"
            name="assign_rights_form"
            id="assign_rights_form"
          >

            <input
              type="hidden"
              name="csrf_token"
              value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <input
              type="hidden"
              name="user_id"
              value="<?php echo (int)$selected_user_id; ?>"
            >

            <input
              type="hidden"
              name="form_action"
              value="save_rights"
            >

            <div class="rights-actions">
              <input
                type="button"
                value="Select All"
                class="btn btn-primary btn-sm"
                onclick="selectAllMenus();"
              >

              <input
                type="button"
                value="Clear All"
                class="btn btn-secondary btn-sm"
                onclick="clearAllMenus();"
              >
            </div>

            <?php foreach ($menus as $heading => $items) { ?>

              <?php $heading_key = 'heading_' . md5($heading); ?>

              <div class="rights-section">

                <div class="rights-section-heading">

                  <i class="fa fa-bars"></i>

                  <?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>

                  <span class="menu-count">
                    (<?php echo count($items); ?> Menu<?php echo count($items) == 1 ? '' : 's'; ?>)
                  </span>

                  <span class="heading-check-wrap">
                    <label style="margin-bottom:0;">
                      <input
                        type="checkbox"
                        class="heading-checkbox"
                        data-heading="<?php echo $heading_key; ?>"
                      >
                      Select All
                    </label>
                  </span>

                </div>

                <div class="rights-section-body">

                  <div class="row">

                    <?php foreach ($items as $menu) { ?>

                      <?php
                        $menu_id = (int)$menu['menu_id'];
                        $checked = in_array($menu_id, $assigned_rights, true);
                      ?>

                      <div class="col-md-4">

                        <div class="rights-item">

                          <label>

                            <input
                              type="checkbox"
                              name="menu_ids[]"
                              value="<?php echo $menu_id; ?>"
                              class="menu-checkbox <?php echo $heading_key; ?>"
                              <?php echo $checked ? 'checked' : ''; ?>
                            >

                            <?php if (!empty($menu['icon_class'])) { ?>
                              <i class="<?php echo htmlspecialchars($menu['icon_class'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                            <?php } ?>

                            <?php echo htmlspecialchars($menu['menu_name'], ENT_QUOTES, 'UTF-8'); ?>

                          </label>

                          <span class="rights-link">
                            <?php echo htmlspecialchars($menu['php_link'], ENT_QUOTES, 'UTF-8'); ?>
                          </span>

                        </div>

                      </div>

                    <?php } ?>

                  </div>

                </div>

              </div>

            <?php } ?>

            <div class="save-row text-center">

              <input
                type="submit"
                name="save_rights"
                id="saveBtn"
                value="Save Access Rights"
                class="btn btn-primary"
              >

              <input
                type="button"
                value="Reset"
                class="btn btn-secondary"
                onclick="window.location.reload();"
              >

            </div>

          </form>

          <?php } else { ?>

            <div class="alert alert-info">
              <i class="fa fa-info-circle"></i>
              Please select a user to view and assign menu access rights.
            </div>

          <?php } ?>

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

<script>
function loadUserRights(userId)
{
    if (userId === '') {
        window.location.href = 'assign_rights.php';
        return;
    }

    window.location.href =
        'assign_rights.php?user_id=' +
        encodeURIComponent(userId);
}

function selectAllMenus()
{
    var boxes = document.querySelectorAll('.menu-checkbox');

    boxes.forEach(function(box) {
        box.checked = true;
    });

    document.querySelectorAll('.heading-checkbox').forEach(function(box) {
        box.checked = true;
    });
}

function clearAllMenus()
{
    var boxes = document.querySelectorAll('.menu-checkbox');

    boxes.forEach(function(box) {
        box.checked = false;
    });

    document.querySelectorAll('.heading-checkbox').forEach(function(box) {
        box.checked = false;
    });
}

document.addEventListener('DOMContentLoaded', function() {

    var headingBoxes = document.querySelectorAll('.heading-checkbox');

    headingBoxes.forEach(function(headingBox) {

        var headingClass = headingBox.getAttribute('data-heading');

        function updateHeadingCheck()
        {
            var menuBoxes =
                document.querySelectorAll('.' + headingClass);

            var total = menuBoxes.length;
            var checked = 0;

            menuBoxes.forEach(function(box) {
                if (box.checked) {
                    checked++;
                }
            });

            headingBox.checked =
                total > 0 &&
                checked === total;

            headingBox.indeterminate =
                checked > 0 &&
                checked < total;
        }

        headingBox.addEventListener('change', function() {

            var checked = headingBox.checked;

            document
                .querySelectorAll('.' + headingClass)
                .forEach(function(box) {
                    box.checked = checked;
                });
        });

        document
            .querySelectorAll('.' + headingClass)
            .forEach(function(box) {
                box.addEventListener(
                    'change',
                    updateHeadingCheck
                );
            });

        updateHeadingCheck();
    });


    var form = document.getElementById('assign_rights_form');

    if (form) {
        form.addEventListener('submit', function() {

            var btn = document.getElementById('saveBtn');

            if (btn) {
                btn.value = 'Saving...';
                btn.disabled = true;
            }
        });
    }

});
</script>

</body>
</html>

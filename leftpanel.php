<?php
$adminlogin_type = isset($_SESSION['adminlogin_type']) ? $_SESSION['adminlogin_type'] : '';
$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : '';
$employee_code = isset($_SESSION['employee_id']) ? trim((string)$_SESSION['employee_id']) : '';
$employee_user_id = 0;
$logtype = isset($_SESSION['logtype']) ? $_SESSION['logtype'] : '';
$current_page_name = basename($_SERVER['PHP_SELF']);

/*
|--------------------------------------------------------------------------
| Resolve logged-in employee code to user_master.id
|--------------------------------------------------------------------------
| Login session stores employeecode in $_SESSION['employee_id'].
| user_menu_rights stores user_master.id in user_id.
|--------------------------------------------------------------------------
*/
if ($employee_code !== '') {
    try {
        $userIdStmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM user_master
             WHERE employeecode = ?
               AND isactive = '1'
               AND isdeleted = '0'
             LIMIT 1"
        );

        mysqli_stmt_bind_param($userIdStmt, 's', $employee_code);
        mysqli_stmt_execute($userIdStmt);
        $userIdResult = mysqli_stmt_get_result($userIdStmt);

        if ($userIdRow = mysqli_fetch_assoc($userIdResult)) {
            $employee_user_id = (int)$userIdRow['id'];
        }

        mysqli_stmt_close($userIdStmt);

    } catch (Throwable $e) {
        error_log('Leftpanel user resolve error: ' . $e->getMessage());
    }
}

$menuGroups = array();

try {
    if ($logtype === 'Admin') {
        $sql = "SELECT menu_id, menu_heading, menu_name, php_link, icon_class, target, menu_order
                FROM menu_master
                WHERE active_status=1
                ORDER BY menu_order ASC, menu_heading ASC, menu_name ASC";
        $stmt = mysqli_prepare($conn, $sql);
    } else {
        $sql = "SELECT m.menu_id, m.menu_heading, m.menu_name, m.php_link, m.icon_class, m.target, m.menu_order
                FROM menu_master m
                INNER JOIN user_menu_rights umr ON umr.menu_id=m.menu_id
                WHERE m.active_status=1 AND umr.user_id=?
                ORDER BY m.menu_order ASC, m.menu_heading ASC, m.menu_name ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $employee_user_id);
    }

    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($res)) {
        $heading = trim((string)$row['menu_heading']);
        if ($heading === '') $heading = 'Other';

        // Always render account links separately below.
        if (strcasecmp($heading, 'Account') === 0) continue;

        if (!isset($menuGroups[$heading])) $menuGroups[$heading] = array();
        $menuGroups[$heading][] = $row;
    }

    mysqli_stmt_close($stmt);
} catch (Throwable $e) {
    error_log('Leftpanel menu load error: '.$e->getMessage());
}

function lp_safe_id($heading) {
    return 'menu_' . substr(md5($heading), 0, 12);
}

function lp_heading_icon($heading) {
    $icons = array(
        'Dashboard'=>'fa-dashboard',
        'Asset Movement'=>'fa-list',
        'Operation and CS'=>'fa-list',
        'Operation Module'=>'fa-cogs',
        'Customer Management'=>'fa-user',
        'Reports'=>'fa-list',
        'Masters Management'=>'fa-list',
        'Branch Master'=>'fa-map-marker',
        'Client Billing'=>'fa-money',
        'Vendor Billing'=>'fa-money'
    );
    return isset($icons[$heading]) ? $icons[$heading] : 'fa-list';
}

function lp_group_active($items, $current_page_name) {
    foreach ($items as $item) {
        if (basename($item['php_link']) === $current_page_name) return true;
    }
    return false;
}
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top" id="mainNav">
<a class="navbar-brand" href="index.php"><?php echo getadminheader($conn);?></a>

<button class="navbar-toggler navbar-toggler-right" type="button"
        data-toggle="collapse" data-target="#navbarResponsive"
        aria-controls="navbarResponsive" aria-expanded="false"
        aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navbarResponsive">
<ul class="navbar-nav navbar-sidenav" id="exampleAccordion">

<?php foreach ($menuGroups as $heading => $items) { ?>
<?php
    $isDashboard = (strcasecmp($heading, 'Dashboard') === 0);
    $groupId = lp_safe_id($heading);
    $groupActive = lp_group_active($items, $current_page_name);
    $headingIcon = lp_heading_icon($heading);
?>

<?php if ($isDashboard) { ?>

    <?php foreach ($items as $item) { ?>
    <?php
        $itemActive = (basename($item['php_link']) === $current_page_name);
        $target = !empty($item['target']) ? $item['target'] : '_self';
        $icon = !empty($item['icon_class']) ? $item['icon_class'] : 'fa fa-fw fa-dashboard';
    ?>
    <li class="nav-item<?php echo $itemActive ? ' active' : ''; ?>"
        data-toggle="tooltip" data-placement="right"
        title="<?php echo htmlspecialchars($item['menu_name'], ENT_QUOTES, 'UTF-8'); ?>">

        <a class="nav-link"
           href="<?php echo htmlspecialchars($item['php_link'], ENT_QUOTES, 'UTF-8'); ?>"
           target="<?php echo htmlspecialchars($target, ENT_QUOTES, 'UTF-8'); ?>">

            <i class="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>"></i>
            <span class="nav-link-text">
                <?php echo htmlspecialchars($item['menu_name'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </a>
    </li>
    <?php } ?>

<?php } else { ?>

    <li class="nav-item<?php echo $groupActive ? ' active' : ''; ?>"
        data-toggle="tooltip" data-placement="right"
        title="<?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>">

        <a class="nav-link nav-link-collapse<?php echo $groupActive ? '' : ' collapsed'; ?>"
           data-toggle="collapse"
           href="#<?php echo $groupId; ?>"
           data-parent="#exampleAccordion"
           aria-expanded="<?php echo $groupActive ? 'true' : 'false'; ?>">

            <i class="fa fa-fw <?php echo htmlspecialchars($headingIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
            <span class="nav-link-text">
                <?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </a>

        <ul class="sidenav-second-level collapse<?php echo $groupActive ? ' show' : ''; ?>"
            id="<?php echo $groupId; ?>">

            <?php foreach ($items as $item) { ?>
            <?php
                $itemActive = (basename($item['php_link']) === $current_page_name);
                $target = !empty($item['target']) ? $item['target'] : '_self';
            ?>
            <li<?php echo $itemActive ? ' class="active"' : ''; ?>>
                <a href="<?php echo htmlspecialchars($item['php_link'], ENT_QUOTES, 'UTF-8'); ?>"
                   target="<?php echo htmlspecialchars($target, ENT_QUOTES, 'UTF-8'); ?>">

                    <?php if (!empty($item['icon_class'])) { ?>
                        <i class="<?php echo htmlspecialchars($item['icon_class'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                    <?php } ?>

                    <?php echo htmlspecialchars($item['menu_name'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </li>
            <?php } ?>

        </ul>
    </li>

<?php } ?>
<?php } ?>


<?php if (($logtype === 'Admin') || ($employee_code === 'BAP') || ($employee_code === 'ShwetaA')) { ?>

<li class="nav-item<?php echo ($current_page_name === 'assign_rights.php') ? ' active' : ''; ?>" title="Rights">
    <a class="nav-link" href="assign_rights.php">
        <i class="fa fa-fw fa-user-plus"></i>
        <span class="nav-link-text">Assign Rights</span>
    </a>
</li>

<li class="nav-item<?php echo ($current_page_name === 'breadcrumb_permissions.php') ? ' active' : ''; ?>" title="Rights">
    <a class="nav-link" href="breadcrumb_permissions.php" target="_blank">
        <i class="fa fa-fw fa-user-plus"></i>
        <span class="nav-link-text">Link Access</span>
    </a>
</li>

<li class="nav-item<?php echo ($current_page_name === 'user_activity_logs.php') ? ' active' : ''; ?>" title="Rights">
    <a class="nav-link" href="user_activity_logs.php" target="_blank">
        <i class="fa fa-fw fa-user-plus"></i>
        <span class="nav-link-text">User Activity Logs</span>
    </a>
</li>


<li class="nav-item<?php echo ($current_page_name === 'operation_dimension_master.php') ? ' active' : ''; ?>" title="Rights">
    <a class="nav-link" href="operation_dimension_master.php">
        <i class="fa fa-fw fa-user-plus"></i>
        <span class="nav-link-text">Dimension Master</span>
    </a>
</li>



<li class="nav-item<?php echo ($current_page_name === 'operation_manual_inscan_submission.php') ? ' active' : ''; ?>" title="Rights">
    <a class="nav-link" href="operation_manual_inscan_submission.php">
        <i class="fa fa-fw fa-user-plus"></i>
        <span class="nav-link-text">Manual Inscan Submission</span>
    </a>
</li>




<?php } ?>


<li class="nav-item<?php echo ($current_page_name === 'change-password.php') ? ' active' : ''; ?>" title="Change Password">
    <a class="nav-link" href="change-password.php">
        <i class="fa fa-fw fa-lock"></i>
        <span class="nav-link-text">Change Password</span>
    </a>
</li>

<li class="nav-item" title="Logout">
    <a class="nav-link" href="logout.php">
        <i class="fa fa-fw fa-sign-out"></i>
        <span class="nav-link-text">Logout</span>
    </a>
</li>

</ul>

<?php include "admintop.php";?>
</div>
</nav>

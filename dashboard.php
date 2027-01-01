<?php
require __DIR__ . '/db/mysql.php';
define('EAGLE360_DASHBOARD_VIEW', true);
$canViewDashboard = (require __DIR__ . '/adminprotect.php') === true;

$user_clients = $_SESSION['user_clients'] ?? '';
$itype = $_SESSION['itype'] ?? '';
if ($itype != '1') {
    $clientFilter = $canViewDashboard ? $user_clients : $conn->real_escape_string((string)$user_clients);
    $clientcondition = "and user_clients in ('" . $clientFilter . "')";
}

if ($canViewDashboard) {
    $updateStatusOrder = "UPDATE tbl_movement_details a JOIN status_master b ON a.current_status = b.statusname
                          SET a.current_status_order = b.status_order WHERE a.current_status_order <> b.status_order";
    mysqli_query($conn, $updateStatusOrder);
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
  <title><?php echo META_TITLE;?></title>
  <!-- Bootstrap core CSS-->
<?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
<?php include "leftpanel.php"; ?>
  <div class="content-wrapper">
    <div class="container-fluid">
<?php if ($canViewDashboard): ?>
      <?php
      $mainTitle = "Home";
      $subTitle = "Dashboard";
      include "adminbreadcrumb.php";
      include "topadminheadermenus.php";
      ?>
<?php else: ?>
      <main style="min-height:65vh;display:flex;align-items:center;justify-content:center;text-align:center">
        <h1 style="font-size:clamp(24px,3vw,36px);font-weight:500;color:#253b55">Welcome to Eagle360</h1>
      </main>
<?php endif; ?>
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
<?php
// Include after db/mysql.php and before output or processing requests.
if ((static function ($db) {
    $stop = static function ($status) {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        exit($status === 503 ? 'Unable to verify permissions.' : 'Access denied.');
    };
    if (!headers_sent()) header('Cache-Control: private, no-store');
    $root = __DIR__ . DIRECTORY_SEPARATOR;
    $path = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    if (!$path || strncmp($path, $root, strlen($root)) !== 0 || !is_file($path)
        || !empty($_SERVER['PATH_INFO']) || $path === __FILE__) $stop(403);
    $script = str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen($root)));
    if ($script === 'index.php') return;

    $login = static function () use ($script, $stop) {
        // index.php redirects straight to dashboard whenever employee_id exists.
        // End the denied session first, including any stale admin credentials.
        if (isset($_SESSION['employee_id'])) {
            if (session_status() !== PHP_SESSION_ACTIVE) $stop(403);
            $_SESSION = [];
            if (!session_destroy()) $stop(503);
        }
        if (headers_sent()) $stop(403);
        header('Location: ' . str_repeat('../', substr_count($script, '/')) . 'index.php', true, 303);
        exit;
    };
    if (!isset($_SESSION['employee_id'])) $login();
    if ($script === 'logout.php') return;

    $code = $_SESSION['employee_id'];
    $kind = $_SESSION['logtype'] ?? '';
    if ((!is_string($code) && !is_int($code)) || trim((string)$code) === '') $login();
    $code = (string)$code;
    $parents = [
        // 'reports/export.php' => 'reports/list.php',
    ];
    $page = $parents[$script] ?? $script;
    $relative = './' . $page;
    $absolute = '/eagleworld/' . $page;
    $legacy = '/admin/' . $page;

    try {
        if (!$db) throw new RuntimeException('Missing database connection');
        if ($kind === 'User') {
            // Login stores employeecode. Assign Rights stores user_master.id.
            // An ambiguous employee code must never combine two users' rights.
            $rightsSql = " FROM user_master u
                 JOIN user_menu_rights r ON r.user_id = u.id
                 JOIN menu_master m ON m.menu_id = r.menu_id
                 WHERE u.employeecode = ? AND u.isactive = '1' AND u.isdeleted = '0'
                   AND NOT EXISTS (SELECT 1 FROM user_master other_user
                       WHERE other_user.employeecode = u.employeecode
                       AND other_user.isdeleted = '0' AND other_user.id <> u.id)
                   AND m.active_status = 1";
            $stmt = $db->prepare(
                "SELECT 1" . $rightsSql . "
                   AND CAST(TRIM(m.php_link) AS BINARY) IN (?, ?, ?, ?)
                 LIMIT 1"
            );
            $bound = $stmt && $stmt->bind_param('sssss', $code, $page, $relative, $absolute, $legacy);
        } elseif ($kind === 'Admin' && $code === 'admin') {
            // Verified adminlogin accounts have full page access without menu grants.
            $adminId = filter_var($_SESSION['adminlogin_id'] ?? null, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]);
            $name = $_SESSION['login_name'] ?? '';
            if (!$adminId || !is_string($name) || $name === '') $login();
            $stmt = $db->prepare(
                "SELECT 1 FROM adminlogin WHERE id = ? AND username = ? AND isdeleted = 0 LIMIT 1"
            );
            $bound = $stmt && $stmt->bind_param('is', $adminId, $name);
        } else {
            $login();
        }
        if (!$bound || !$stmt->execute() || !$stmt->store_result()) {
            throw new RuntimeException('Permission query failed');
        }
        $allowed = $stmt->num_rows === 1;
        $stmt->close();
        // A missing grant may also mean the account is no longer active.
        if (!$allowed && $kind === 'User' && $script === 'dashboard.php'
            && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $account = $db->prepare(
                "SELECT isactive FROM user_master WHERE employeecode = ? AND isdeleted = '0' LIMIT 2"
            );
            if (!$account || !$account->bind_param('s', $code) || !$account->execute()
                || !$account->store_result() || !$account->bind_result($active)) {
                throw new RuntimeException('Account verification failed');
            }
            $welcome = $account->num_rows === 1 && $account->fetch() && (string)$active === '1';
            $account->close();
            if ($welcome) return true;
        }
    } catch (Throwable $e) {
        error_log('Page permission lookup failed for ' . $script . ': ' . $e->getMessage());
        $stop(503);
    }
    if (!$allowed) $login();
})($conn ?? null) === true) {
    // Reuse the dashboard shell in the caller's scope. End the request before
    // dashboard.php runs its status update or loads dashboard-only menus.
    $user_clients = $_SESSION['user_clients'] ?? '';
    $itype = $_SESSION['itype'] ?? '';
    if ($itype != '1') {
        $clientcondition = "and user_clients in ('" . $conn->real_escape_string((string)$user_clients) . "')";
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
<?php require __DIR__ . "/adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
<?php require __DIR__ . "/leftpanel.php"; ?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <main style="min-height:65vh;display:flex;align-items:center;justify-content:center;text-align:center">
        <h1 style="font-size:clamp(24px,3vw,36px);font-weight:500;color:#253b55">Welcome to Eagle360</h1>
      </main>
    </div>
<?php require __DIR__ . "/adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php require __DIR__ . "/logoutpopup.php";?>
<?php require __DIR__ . "/bottomscript.php";?>
</div>
</body>
</html>
<?php
    exit;
}

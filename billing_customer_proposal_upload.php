<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "db/mysql.php";
include "adminprotect.php";

if (!isset($conn)) {
    die("Database connection not available.");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($customerId, $message, $type = 'success') {
    $url = 'billing_customer_proposal_upload.php?customer_id=' . intval($customerId)
         . '&msg=' . urlencode($message)
         . '&type=' . urlencode($type);
    header('Location: ' . $url);
    exit;
}

$customers = [];
$res = $conn->query("SELECT id, customer_name FROM customer_master ORDER BY customer_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $customers[] = $row;
    }
}

$selectedCustomerId = intval($_GET['customer_id'] ?? $_POST['customer_id'] ?? 0);
$selectedCustomerName = '';
foreach ($customers as $customer) {
    if (intval($customer['id']) === $selectedCustomerId) {
        $selectedCustomerName = $customer['customer_name'];
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_proposal') {
    $customerId = intval($_POST['customer_id'] ?? 0);
    $customerName = '';
    foreach ($customers as $customer) {
        if (intval($customer['id']) === $customerId) {
            $customerName = $customer['customer_name'];
            break;
        }
    }

    $userId = (string)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? '');

    if ($customerId <= 0 || $customerName === '') {
        redirectWithMessage($customerId, 'Please select a valid customer.', 'danger');
    }

    if (!isset($_FILES['proposal_pdf']) || $_FILES['proposal_pdf']['error'] !== UPLOAD_ERR_OK) {
        redirectWithMessage($customerId, 'Please select a valid PDF proposal file.', 'danger');
    }

    $file = $_FILES['proposal_pdf'];
    if ($file['size'] <= 0 || $file['size'] > 10 * 1024 * 1024) {
        redirectWithMessage($customerId, 'PDF file size must be between 1 byte and 10 MB.', 'danger');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }

    if ($extension !== 'pdf' || ($mime !== '' && $mime !== 'application/pdf')) {
        redirectWithMessage($customerId, 'Only PDF proposal files are allowed.', 'danger');
    }

    $uploadDir = __DIR__ . '/uploads/customer_proposals/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        redirectWithMessage($customerId, 'Unable to create proposal upload directory.', 'danger');
    }

    $safeFileName = 'proposal_customer_' . $customerId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $diskPath = $uploadDir . $safeFileName;
    $webPath = 'uploads/customer_proposals/' . $safeFileName;

    if (!move_uploaded_file($file['tmp_name'], $diskPath)) {
        redirectWithMessage($customerId, 'Unable to save uploaded proposal.', 'danger');
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO billing_customer_proposals
            (customer_id, customer_name, original_file_name, stored_file_name, file_path, uploaded_by, uploaded_at, rate_update_enabled)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)");
        $originalName = basename($file['name']);
        $stmt->bind_param('isssss', $customerId, $customerName, $originalName, $safeFileName, $webPath, $userId);
        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }
        $conn->commit();
        redirectWithMessage($customerId, 'Customer proposal uploaded successfully. Rate contract is now locked.');
    } catch (Throwable $ex) {
        $conn->rollback();
        if (is_file($diskPath)) {
            @unlink($diskPath);
        }
        redirectWithMessage($customerId, 'Unable to save proposal record: ' . $ex->getMessage(), 'danger');
    }
}

$proposalHistory = [];
if ($selectedCustomerId > 0) {
    $stmt = $conn->prepare("SELECT * FROM billing_customer_proposals WHERE customer_id = ? ORDER BY id DESC");
    $stmt->bind_param('i', $selectedCustomerId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $proposalHistory[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Proposal Upload</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--navy:#0f2742;--soft:#f4f7fb;}
body{background:var(--soft);font-size:13px;color:#24364b;}
.page-shell{max-width:1200px;margin:0 auto;padding:22px;}
.hero{background:linear-gradient(135deg,#0f2742,#183b60);color:#fff;border-radius:18px;padding:24px 28px;box-shadow:0 12px 35px rgba(15,39,66,.18);}
.card{border:0;border-radius:16px;box-shadow:0 5px 22px rgba(15,39,66,.07);}
.card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:17px 20px;font-weight:800;color:var(--navy);}
.form-label{font-weight:700;font-size:12px}.form-control,.form-select{min-height:41px;font-size:13px;}
.btn-primary{background:var(--navy);border-color:var(--navy)}
</style>
</head>
<body>
<div class="page-shell">
    <div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h3 class="mb-1"><i class="bi bi-file-earmark-pdf me-2"></i>Customer Proposal Upload</h3>
            <div class="opacity-75">Upload the approved/customer-facing proposal PDF. Uploading a proposal locks rate-card saving.</div>
        </div>
        <a href="billing_rate_master.php<?= $selectedCustomerId ? '?customer_id=' . $selectedCustomerId : '' ?>" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back to Rate Card</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-<?= e($_GET['type'] ?? 'success') ?> alert-dismissible fade show">
            <?= e($_GET['msg']) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-building me-2"></i>Select Customer</div>
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-lg-8">
                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= intval($customer['id']) ?>" <?= intval($customer['id']) === $selectedCustomerId ? 'selected' : '' ?>><?= e($customer['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-primary px-4">Load Customer</button></div>
            </form>
        </div>
    </div>

    <?php if ($selectedCustomerId > 0): ?>
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-cloud-arrow-up me-2"></i>Upload Proposal — <?= e($selectedCustomerName) ?></div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" class="row g-3 align-items-end">
                <input type="hidden" name="action" value="upload_proposal">
                <input type="hidden" name="customer_id" value="<?= $selectedCustomerId ?>">
                <div class="col-lg-8">
                    <label class="form-label">Proposal PDF <span class="text-danger">*</span></label>
                    <input type="file" name="proposal_pdf" class="form-control" accept="application/pdf,.pdf" required>
                    <div class="form-text">PDF only. Maximum file size: 10 MB.</div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary px-4" type="submit"><i class="bi bi-upload me-1"></i>Upload Proposal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="bi bi-clock-history me-2"></i>Proposal History</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr><th>#</th><th>File</th><th>Uploaded By</th><th>Uploaded At</th><th>Rate Card Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$proposalHistory): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No proposal uploaded for this customer.</td></tr>
                    <?php else: foreach ($proposalHistory as $row): ?>
                        <tr>
                            <td><?= intval($row['id']) ?></td>
                            <td><?= e($row['original_file_name']) ?></td>
                            <td><?= e($row['uploaded_by']) ?></td>
                            <td><?= e($row['uploaded_at']) ?></td>
                            <td><?= intval($row['rate_update_enabled']) === 1 ? '<span class="badge text-bg-success">Update Enabled</span>' : '<span class="badge text-bg-danger">Locked</span>' ?></td>
                            <td><a class="btn btn-sm btn-outline-dark" target="_blank" href="<?= e($row['file_path']) ?>"><i class="bi bi-eye"></i> View</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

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
function money($value) {
    return number_format((float)$value, 2);
}
function redirectPage($customerId, $message, $type = 'success') {
    $url = 'customer_billing_rates.php?customer_id=' . intval($customerId)
         . '&msg=' . urlencode($message)
         . '&type=' . urlencode($type);
    header('Location: ' . $url);
    exit;
}

/* =========================================================
   UPLOAD CUSTOMER PROPOSAL PDF
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_proposal') {
    $customerId = intval($_POST['customer_id'] ?? 0);
    $proposalTitle = trim((string)($_POST['proposal_title'] ?? 'Rate Contract / Proposal'));
    $effectiveFrom = trim((string)($_POST['effective_from'] ?? ''));
    $effectiveTo = trim((string)($_POST['effective_to'] ?? ''));
    $userId = intval($_SESSION['user_id'] ?? 0);

    if ($customerId <= 0) {
        redirectPage(0, 'Please select a customer.', 'danger');
    }

    if (!isset($_FILES['proposal_pdf']) || $_FILES['proposal_pdf']['error'] !== UPLOAD_ERR_OK) {
        redirectPage($customerId, 'Please select a valid PDF proposal file.', 'danger');
    }

    $file = $_FILES['proposal_pdf'];
    if ($file['size'] > 10 * 1024 * 1024) {
        redirectPage($customerId, 'PDF file size cannot exceed 10 MB.', 'danger');
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if ($extension !== 'pdf' || $mime !== 'application/pdf') {
        redirectPage($customerId, 'Only genuine PDF files are allowed.', 'danger');
    }

    $uploadDir = __DIR__ . '/uploads/billing_proposals';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        redirectPage($customerId, 'Unable to create proposal upload folder.', 'danger');
    }

    $storedName = 'proposal_' . $customerId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $absolutePath = $uploadDir . '/' . $storedName;
    $relativePath = 'uploads/billing_proposals/' . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        redirectPage($customerId, 'Unable to upload proposal PDF.', 'danger');
    }

    $stmt = $conn->prepare("\n        INSERT INTO billing_customer_proposals\n        (customer_id, proposal_title, original_file_name, file_path, effective_from, effective_to, uploaded_by, uploaded_at)\n        VALUES (?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), ?, NOW())\n    ");
    $stmt->bind_param('isssssi', $customerId, $proposalTitle, $originalName, $relativePath, $effectiveFrom, $effectiveTo, $userId);

    if (!$stmt->execute()) {
        @unlink($absolutePath);
        redirectPage($customerId, 'Unable to save proposal record: ' . $stmt->error, 'danger');
    }

    redirectPage($customerId, 'Proposal PDF uploaded successfully.');
}

/* =========================================================
   DELETE PROPOSAL
   ========================================================= */
if (isset($_GET['delete_proposal'])) {
    $proposalId = intval($_GET['delete_proposal']);
    $customerId = intval($_GET['customer_id'] ?? 0);

    $stmt = $conn->prepare("SELECT file_path, customer_id FROM billing_customer_proposals WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $proposalId);
    $stmt->execute();
    $proposal = $stmt->get_result()->fetch_assoc();

    if ($proposal) {
        $customerId = intval($proposal['customer_id']);
        $del = $conn->prepare("DELETE FROM billing_customer_proposals WHERE id=?");
        $del->bind_param('i', $proposalId);
        if ($del->execute()) {
            $fullPath = __DIR__ . '/' . ltrim($proposal['file_path'], '/');
            if (is_file($fullPath)) @unlink($fullPath);
            redirectPage($customerId, 'Proposal deleted successfully.');
        }
    }
    redirectPage($customerId, 'Unable to delete proposal.', 'danger');
}

$search = trim((string)($_GET['search'] ?? ''));
$selectedCustomerId = intval($_GET['customer_id'] ?? 0);

/* =========================================================
   CUSTOMER SUMMARY LIST
   ========================================================= */
$sql = "\n    SELECT cm.id, cm.customer_name,\n           COUNT(DISTINCT CASE WHEN br.is_active=1 THEN br.id END) AS active_rate_count,\n           MAX(br.updated_at) AS last_rate_update,\n           COUNT(DISTINCT bp.id) AS proposal_count,\n           MAX(bp.uploaded_at) AS last_proposal_upload\n    FROM customer_master cm\n    LEFT JOIN billing_rate_master br ON br.customer_id=cm.id\n    LEFT JOIN billing_customer_proposals bp ON bp.customer_id=cm.id\n";
$params = [];
$types = '';
if ($search !== '') {
    $sql .= " WHERE cm.customer_name LIKE ? ";
    $params[] = '%' . $search . '%';
    $types .= 's';
}
$sql .= " GROUP BY cm.id, cm.customer_name ORDER BY cm.customer_name ASC ";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$customerList = $stmt->get_result();

$customer = null;
$rates = [];
$proposals = [];
if ($selectedCustomerId > 0) {
    $stmt = $conn->prepare("SELECT id, customer_name FROM customer_master WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $selectedCustomerId);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();

    if ($customer) {
        $stmt = $conn->prepare("\n            SELECT br.*, bm.movement_type, bm.specification, ba.category_name\n            FROM billing_rate_master br\n            JOIN billing_movement_types bm ON bm.id=br.movement_category_id\n            JOIN billing_asset_categories ba ON ba.id=br.billing_asset_category_id\n            INNER JOIN (\n                SELECT movement_category_id, billing_asset_category_id, MAX(id) AS max_id\n                FROM billing_rate_master\n                WHERE customer_id=?\n                GROUP BY movement_category_id, billing_asset_category_id\n            ) x ON x.max_id=br.id\n            WHERE br.customer_id=?\n            ORDER BY ba.category_name ASC, bm.movement_type ASC, bm.specification ASC\n        ");
        $stmt->bind_param('ii', $selectedCustomerId, $selectedCustomerId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $rates[] = $row;

        $stmt = $conn->prepare("\n            SELECT * FROM billing_customer_proposals\n            WHERE customer_id=?\n            ORDER BY uploaded_at DESC, id DESC\n        ");
        $stmt->bind_param('i', $selectedCustomerId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $proposals[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Customer-wise Billing Rates & Proposals</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--navy:#102a45;--wine:#91382f;--soft:#f4f7fb;--line:#dfe6ee}
body{background:var(--soft);font-size:13px;color:#25384d}.page{max-width:1900px;margin:auto;padding:22px}.hero{background:linear-gradient(135deg,#102a45,#1b456f);color:#fff;border-radius:18px;padding:24px 28px;box-shadow:0 12px 32px rgba(16,42,69,.16)}.card{border:0;border-radius:16px;box-shadow:0 4px 20px rgba(20,42,65,.07)}.card-header{background:#fff;border-bottom:1px solid #edf1f5;padding:16px 18px;font-weight:800;color:var(--navy)}.table thead th{background:#102a45;color:#fff;font-size:11px;white-space:nowrap}.table td{vertical-align:middle}.customer-row{cursor:pointer}.customer-row:hover{background:#f3f7fb}.badge-soft{background:#edf4fb;color:#1c4d7e}.rate-table{min-width:1450px}.rate-table td,.rate-table th{font-size:11px}.amount{text-align:right;font-weight:700}.proposal-card{border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff}.pdf-icon{font-size:28px;color:#c92a2a}.empty{padding:50px;text-align:center;color:#7a8794}.btn-primary{background:var(--navy);border-color:var(--navy)}
@media(max-width:991px){.page{padding:12px}.hero{padding:18px}}
</style>
</head>
<body>
<div class="page">
    <div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><h3 class="mb-1 fw-bold"><i class="bi bi-people me-2"></i>Customer-wise Billing Rates</h3><div class="opacity-75">View active/inactive rates and manage uploaded customer proposal PDFs.</div></div>
        <a href="billing_rate_master.php" class="btn btn-light"><i class="bi bi-plus-circle me-1"></i> Manage Billing Rates</a>
    </div>

    <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?= e($_GET['type'] ?? 'success') ?> alert-dismissible fade show"><?= e($_GET['msg']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-building me-2"></i>Customers</div>
                <div class="card-body border-bottom">
                    <form method="get" class="input-group">
                        <input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search customer...">
                        <button class="btn btn-primary"><i class="bi bi-search"></i></button>
                        <?php if($search!==''): ?><a href="customer_billing_rates.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a><?php endif; ?>
                    </form>
                </div>
                <div class="table-responsive" style="max-height:72vh">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Customer</th><th class="text-center">Rates</th><th class="text-center">PDFs</th><th></th></tr></thead>
                        <tbody>
                        <?php while($c=$customerList->fetch_assoc()): ?>
                        <tr class="customer-row <?= intval($c['id'])===$selectedCustomerId?'table-primary':'' ?>" onclick="location.href='customer_billing_rates.php?customer_id=<?= intval($c['id']) ?>'">
                            <td><strong><?= e($c['customer_name']) ?></strong><div class="text-muted small"><?= $c['last_proposal_upload'] ? 'Last proposal: '.date('d-m-Y',strtotime($c['last_proposal_upload'])) : 'No proposal uploaded' ?></div></td>
                            <td class="text-center"><span class="badge badge-soft"><?= intval($c['active_rate_count']) ?></span></td>
                            <td class="text-center"><span class="badge text-bg-light border"><?= intval($c['proposal_count']) ?></span></td>
                            <td><i class="bi bi-chevron-right"></i></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
        <?php if($customer): ?>
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-person-vcard me-2"></i><?= e($customer['customer_name']) ?></span>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="billing_rate_master.php?customer_id=<?= $selectedCustomerId ?>"><i class="bi bi-pencil me-1"></i>Edit Rates</a>
                        <a class="btn btn-sm btn-dark" target="_blank" href="billing_rate_proposal.php?customer_id=<?= $selectedCustomerId ?>"><i class="bi bi-file-earmark-text me-1"></i>Generate Proposal</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover rate-table mb-0">
                        <thead><tr><th>#</th><th>Asset Category</th><th>Movement</th><th class="text-end">Freight</th><th class="text-end">Fuel %</th><th class="text-end">Fuel Min.</th><th class="text-end">E/L</th><th class="text-end">ODA</th><th class="text-end">FOV %</th><th class="text-end">FOV Min.</th><th class="text-end">Discount</th><th>Transit Time</th><th>Effective</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if($rates): $sr=1; foreach($rates as $r): ?>
                        <tr>
                            <td><?= $sr++ ?></td>
                            <td><strong><?= e($r['category_name']) ?></strong></td>
                            <td><?= e($r['movement_type']) ?><?= !empty($r['specification'])?'<div class="text-muted small">'.e($r['specification']).'</div>':'' ?></td>
                            <td class="amount">₹<?= money($r['unit_rate']) ?></td>
                            <td class="amount"><?= money($r['fuel_percentage']) ?>%</td>
                            <td class="amount">₹<?= money($r['fuel_minimum']) ?></td>
                            <td class="amount">₹<?= money($r['el_charge']) ?></td>
                            <td class="amount">₹<?= money($r['oda_charge']) ?></td>
                            <td class="amount"><?= money($r['fov_percentage']) ?>%</td>
                            <td class="amount">₹<?= money($r['fov_minimum']) ?></td>
                            <td class="amount"><?= money($r['discount_percentage']) ?>%</td>
                            <td><?= e($r['transit_time'] ?: '-') ?></td>
                            <td><?= $r['effective_from'] ? date('d-m-Y',strtotime($r['effective_from'])) : '-' ?><?= $r['effective_to'] ? '<br><span class="text-muted">to '.date('d-m-Y',strtotime($r['effective_to'])).'</span>' : '' ?></td>
                            <td><?= intval($r['is_active'])===1?'<span class="badge text-bg-success">Active</span>':'<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="14" class="empty">No billing rates are configured for this customer.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-pdf me-2"></i>Uploaded Rate Contract / Proposal PDFs</span>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadProposalModal"><i class="bi bi-cloud-arrow-up me-1"></i>Upload Proposal PDF</button>
                </div>
                <div class="card-body">
                    <?php if($proposals): ?>
                    <div class="row g-3">
                        <?php foreach($proposals as $p): ?>
                        <div class="col-md-6">
                            <div class="proposal-card h-100 d-flex gap-3">
                                <i class="bi bi-file-earmark-pdf-fill pdf-icon"></i>
                                <div class="flex-grow-1 min-width-0">
                                    <strong class="d-block text-truncate"><?= e($p['proposal_title']) ?></strong>
                                    <div class="small text-muted text-truncate"><?= e($p['original_file_name']) ?></div>
                                    <div class="small mt-1">Uploaded: <?= date('d-m-Y h:i A',strtotime($p['uploaded_at'])) ?></div>
                                    <?php if($p['effective_from'] || $p['effective_to']): ?><div class="small text-muted">Validity: <?= $p['effective_from']?date('d-m-Y',strtotime($p['effective_from'])):'-' ?> to <?= $p['effective_to']?date('d-m-Y',strtotime($p['effective_to'])):'-' ?></div><?php endif; ?>
                                    <div class="mt-3 d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-danger" target="_blank" href="<?= e($p['file_path']) ?>"><i class="bi bi-eye me-1"></i>View PDF</a>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= e($p['file_path']) ?>" download><i class="bi bi-download me-1"></i>Download</a>
                                        <a class="btn btn-sm btn-outline-dark" href="customer_billing_rates.php?customer_id=<?= $selectedCustomerId ?>&delete_proposal=<?= intval($p['id']) ?>" onclick="return confirm('Delete this proposal PDF?')"><i class="bi bi-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty"><i class="bi bi-file-earmark-pdf fs-1 d-block mb-2"></i>No proposal PDF has been uploaded for this customer.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card"><div class="empty"><i class="bi bi-arrow-left-circle fs-1 d-block mb-3"></i>Select a customer to view rates and uploaded proposal PDFs.</div></div>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php if($customer): ?>
<div class="modal fade" id="uploadProposalModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0 rounded-4">
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="action" value="upload_proposal"><input type="hidden" name="customer_id" value="<?= $selectedCustomerId ?>">
<div class="modal-header"><h5 class="modal-title"><i class="bi bi-file-earmark-arrow-up me-2"></i>Upload Proposal — <?= e($customer['customer_name']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3"><label class="form-label fw-bold">Proposal Title</label><input class="form-control" name="proposal_title" value="Rate Contract / Business Proposal" required></div>
    <div class="row g-3 mb-3"><div class="col-md-6"><label class="form-label fw-bold">Effective From</label><input type="date" class="form-control" name="effective_from"></div><div class="col-md-6"><label class="form-label fw-bold">Effective To</label><input type="date" class="form-control" name="effective_to"></div></div>
    <div><label class="form-label fw-bold">Proposal PDF <span class="text-danger">*</span></label><input type="file" class="form-control" name="proposal_pdf" accept="application/pdf,.pdf" required><div class="form-text">PDF only, maximum 10 MB.</div></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-1"></i>Upload Proposal</button></div>
</form></div></div></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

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
    $_SESSION['billing_asset_msg'] = $message;
    $_SESSION['billing_asset_msg_type'] = $type;
    header("Location: billing_asset_master.php");
    exit;
}

$message = $_SESSION['billing_asset_msg'] ?? '';
$messageType = $_SESSION['billing_asset_msg_type'] ?? 'success';
unset($_SESSION['billing_asset_msg'], $_SESSION['billing_asset_msg_type']);

$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ---------------------------------------------------------
   CLIENTS
   Assumption: customer_master has columns id, customer_name.
   If your name column is different, change customer_name below.
---------------------------------------------------------- */
$clients = [];
$clientQuery = mysqli_query($conn, "SELECT id, customer_name FROM customer_master ORDER BY customer_name ASC");
if ($clientQuery) {
    while ($row = mysqli_fetch_assoc($clientQuery)) {
        $clients[] = $row;
    }
}

/* Active MAIN BILL categories - show each category only once */
$assets = [];
$assetQuery = mysqli_query($conn, "SELECT DISTINCT TRIM(main_bill_category) AS main_bill_category
                                  FROM asset_type_master
                                  WHERE isactive = 1
                                    AND main_bill_category IS NOT NULL
                                    AND TRIM(main_bill_category) <> ''
                                  ORDER BY main_bill_category ASC");
if ($assetQuery) {
    while ($row = mysqli_fetch_assoc($assetQuery)) {
        $assets[] = $row;
    }
}

/*
 * Build client-wise assignment map for JavaScript.
 * Format: [customer_id][main_bill_category] = category_id
 * This prevents repeated asset_type rows having the same main_bill_category
 * from appearing/behaving as separate selectable records.
 */
$assetAssignmentMap = [];
$assignmentSql = "SELECT DISTINCT c.customer_id,
                         TRIM(a.main_bill_category) AS main_bill_category,
                         c.id AS category_id
                  FROM billing_asset_categories c
                  INNER JOIN billing_asset_category_items i ON i.category_id = c.id
                  INNER JOIN asset_type_master a ON a.id = i.asset_type_id
                  WHERE c.customer_id IS NOT NULL
                    AND c.customer_id > 0
                    AND a.main_bill_category IS NOT NULL
                    AND TRIM(a.main_bill_category) <> ''";
$assignmentResult = mysqli_query($conn, $assignmentSql);
if ($assignmentResult) {
    while ($r = mysqli_fetch_assoc($assignmentResult)) {
        $customerId = (int)$r['customer_id'];
        $mainBillCategory = trim($r['main_bill_category']);
        $categoryId = (int)$r['category_id'];
        if (!isset($assetAssignmentMap[$customerId])) {
            $assetAssignmentMap[$customerId] = [];
        }
        $assetAssignmentMap[$customerId][$mainBillCategory] = $categoryId;
    }
}

/* Delete */
if ($action === 'delete' && $id > 0) {
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM billing_asset_category_items WHERE category_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "DELETE FROM billing_asset_categories WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) < 1) {
            throw new Exception("Billing asset category not found.");
        }
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        redirectWithMessage("Billing asset category deleted successfully.");
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        redirectWithMessage($e->getMessage(), "danger");
    }
}

/* Save / Update */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $customerId = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
    $categoryName = trim($_POST['category_name'] ?? '');
    $selectedMainCategories = isset($_POST['main_bill_categories']) && is_array($_POST['main_bill_categories'])
        ? array_values(array_unique(array_filter(array_map('trim', $_POST['main_bill_categories']))))
        : [];
    $assetIds = [];

    /* Resolve selected main_bill_category values to all matching active asset_type IDs. */
    if (!empty($selectedMainCategories)) {
        $escapedCategories = [];
        foreach ($selectedMainCategories as $selectedCategory) {
            $escapedCategories[] = "'" . mysqli_real_escape_string($conn, $selectedCategory) . "'";
        }
        $categoryIn = implode(',', $escapedCategories);
        $resolvedResult = mysqli_query($conn, "SELECT id FROM asset_type_master
                                               WHERE isactive = 1
                                                 AND TRIM(main_bill_category) IN ($categoryIn)");
        if ($resolvedResult) {
            while ($resolved = mysqli_fetch_assoc($resolvedResult)) {
                $assetIds[] = (int)$resolved['id'];
            }
            $assetIds = array_values(array_unique($assetIds));
        }
    }

    if ($customerId <= 0) {
        $message = "Client is required.";
        $messageType = "danger";
    } elseif ($categoryName === '') {
        $message = "Billing Category Name is required.";
        $messageType = "danger";
    } elseif (empty($selectedMainCategories) || empty($assetIds)) {
        $message = "Select at least one Main Bill Category.";
        $messageType = "danger";
    } else {
        mysqli_begin_transaction($conn);
        try {
            /* Validate client exists */
            $stmt = mysqli_prepare($conn, "SELECT id FROM customer_master WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $customerId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) < 1) {
                throw new Exception("Selected client is invalid.");
            }
            mysqli_stmt_close($stmt);

            /* Category name must be unique only within the selected client */
            if ($categoryId > 0) {
                $stmt = mysqli_prepare($conn, "SELECT id FROM billing_asset_categories WHERE customer_id = ? AND category_name = ? AND id <> ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "isi", $customerId, $categoryName, $categoryId);
            } else {
                $stmt = mysqli_prepare($conn, "SELECT id FROM billing_asset_categories WHERE customer_id = ? AND category_name = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "is", $customerId, $categoryName);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                throw new Exception("Billing Category Name already exists for this client.");
            }
            mysqli_stmt_close($stmt);

            /*
             * IMPORTANT SERVER-SIDE RULE:
             * Selected asset cannot already belong to another category
             * for the same client. Current category is excluded on edit.
             */
            foreach ($assetIds as $assetId) {
                if ($categoryId > 0) {
                    $stmt = mysqli_prepare($conn, "SELECT c.category_name
                                                   FROM billing_asset_categories c
                                                   INNER JOIN billing_asset_category_items i ON i.category_id = c.id
                                                   WHERE c.customer_id = ?
                                                     AND i.asset_type_id = ?
                                                     AND c.id <> ?
                                                   LIMIT 1");
                    mysqli_stmt_bind_param($stmt, "iii", $customerId, $assetId, $categoryId);
                } else {
                    $stmt = mysqli_prepare($conn, "SELECT c.category_name
                                                   FROM billing_asset_categories c
                                                   INNER JOIN billing_asset_category_items i ON i.category_id = c.id
                                                   WHERE c.customer_id = ?
                                                     AND i.asset_type_id = ?
                                                   LIMIT 1");
                    mysqli_stmt_bind_param($stmt, "ii", $customerId, $assetId);
                }
                mysqli_stmt_execute($stmt);
                $dupResult = mysqli_stmt_get_result($stmt);
                if ($dup = mysqli_fetch_assoc($dupResult)) {
                    mysqli_stmt_close($stmt);
                    throw new Exception("One or more selected assets are already assigned to category: " . $dup['category_name'] . " for this client.");
                }
                mysqli_stmt_close($stmt);
            }

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

            if ($categoryId > 0) {
                $stmt = mysqli_prepare($conn, "UPDATE billing_asset_categories
                                               SET customer_id = ?, category_name = ?, updated_by = ?, updated_ip = ?, updated_at = NOW()
                                               WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "isisi", $customerId, $categoryName, $loginid, $ipAddress, $categoryId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare($conn, "DELETE FROM billing_asset_category_items WHERE category_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $categoryId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO billing_asset_categories
                                               (customer_id, category_name, isactive, created_by, created_ip, created_at)
                                               VALUES (?, ?, 1, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt, "isis", $customerId, $categoryName, $loginid, $ipAddress);
                mysqli_stmt_execute($stmt);
                $categoryId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
            }

            $stmt = mysqli_prepare($conn, "INSERT INTO billing_asset_category_items (category_id, asset_type_id, created_at) VALUES (?, ?, NOW())");
            foreach ($assetIds as $assetId) {
                mysqli_stmt_bind_param($stmt, "ii", $categoryId, $assetId);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            redirectWithMessage(isset($_POST['category_id']) && (int)$_POST['category_id'] > 0
                ? "Billing asset category updated successfully."
                : "Billing asset category added successfully.");
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $message = $e->getMessage();
            $messageType = "danger";
        }
    }
}

/* Form values */
$formId = 0;
$formCustomerId = 0;
$formCategoryName = '';
$formAssetIds = [];
$formMainBillCategories = [];

if (($action === 'edit' || $action === 'view') && $id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, customer_id, category_name FROM billing_asset_categories WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($category = mysqli_fetch_assoc($result)) {
        $formId = (int)$category['id'];
        $formCustomerId = (int)$category['customer_id'];
        $formCategoryName = $category['category_name'];

        $stmtItems = mysqli_prepare($conn, "SELECT asset_type_id FROM billing_asset_category_items WHERE category_id = ?");
        mysqli_stmt_bind_param($stmtItems, "i", $formId);
        mysqli_stmt_execute($stmtItems);
        $itemResult = mysqli_stmt_get_result($stmtItems);
        while ($item = mysqli_fetch_assoc($itemResult)) {
            $formAssetIds[] = (int)$item['asset_type_id'];
        }
        mysqli_stmt_close($stmtItems);

        /* Resolve saved asset IDs to unique main_bill_category values for edit/view. */
        if (!empty($formAssetIds)) {
            $idList = implode(',', array_map('intval', $formAssetIds));
            $catResult = mysqli_query($conn, "SELECT DISTINCT TRIM(main_bill_category) AS main_bill_category
                                              FROM asset_type_master
                                              WHERE id IN ($idList)
                                                AND main_bill_category IS NOT NULL
                                                AND TRIM(main_bill_category) <> ''
                                              ORDER BY main_bill_category ASC");
            if ($catResult) {
                while ($catRow = mysqli_fetch_assoc($catResult)) {
                    $formMainBillCategories[] = trim($catRow['main_bill_category']);
                }
            }
        }
    } else {
        redirectWithMessage("Billing asset category not found.", "danger");
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $messageType === 'danger') {
    $formId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $formCustomerId = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
    $formCategoryName = trim($_POST['category_name'] ?? '');
    $formMainBillCategories = isset($_POST['main_bill_categories']) && is_array($_POST['main_bill_categories'])
        ? array_values(array_unique(array_filter(array_map('trim', $_POST['main_bill_categories']))))
        : [];
}

/* Listing */
$listSql = "SELECT c.id, c.customer_id, c.category_name, c.isactive, c.created_at,
                   cm.customer_name,
                   GROUP_CONCAT(DISTINCT TRIM(a.main_bill_category) ORDER BY TRIM(a.main_bill_category) SEPARATOR ', ') AS asset_names,
                   COUNT(DISTINCT NULLIF(TRIM(a.main_bill_category), '')) AS asset_count
            FROM billing_asset_categories c
            LEFT JOIN customer_master cm ON cm.id = c.customer_id
            LEFT JOIN billing_asset_category_items i ON i.category_id = c.id
            LEFT JOIN asset_type_master a ON a.id = i.asset_type_id
            GROUP BY c.id, c.customer_id, c.category_name, c.isactive, c.created_at, cm.customer_name
            ORDER BY cm.customer_name ASC, c.id DESC";
$listResult = mysqli_query($conn, $listSql);
$isView = ($action === 'view');
$pageheading = "Billing Asset Category Master";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Billing Asset Category Master</title>
    <?php include "adminscripts.php"; ?>
    <style>
        .asset-grid {display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px;max-height:340px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;padding:12px;background:#fafafa}
        .asset-option {display:flex;align-items:flex-start;gap:8px;padding:9px 10px;background:#fff;border:1px solid #e5e5e5;border-radius:4px;cursor:pointer;margin:0}
        .asset-option:hover {border-color:#999}
        .asset-option input {margin-top:3px}
        .asset-option.asset-disabled {background:#f1f1f1;color:#888;cursor:not-allowed}
        .asset-option .used-note {display:block;font-size:11px;color:#b45f06;margin-top:2px}
        .action-buttons a {margin-right:4px;margin-bottom:4px}
        .selected-count {font-weight:600}
        .required {color:#dc3545}
        .table td,.table th {vertical-align:middle}
    </style>
    <script>
        var assetAssignments = <?php echo json_encode($assetAssignmentMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        var currentCategoryId = <?php echo (int)$formId; ?>;
        var currentSelectedAssets = <?php echo json_encode(array_values($formMainBillCategories), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        var isViewMode = <?php echo $isView ? 'true' : 'false'; ?>;

        function confirmDelete(categoryName) {
            return window.confirm('Delete billing asset category "' + categoryName + '"?\n\nThis action cannot be undone.');
        }

        function toggleAllAssets(source) {
            var boxes = document.querySelectorAll('.asset-checkbox');
            for (var i = 0; i < boxes.length; i++) {
                if (!boxes[i].disabled) boxes[i].checked = source.checked;
            }
            updateSelectedCount();
        }

        function updateSelectedCount() {
            var boxes = document.querySelectorAll('.asset-checkbox');
            var enabledBoxes = [];
            var enabledChecked = 0;
            var count = 0;

            for (var i = 0; i < boxes.length; i++) {
                if (boxes[i].checked) count++;
                if (!boxes[i].disabled) {
                    enabledBoxes.push(boxes[i]);
                    if (boxes[i].checked) enabledChecked++;
                }
            }

            var counter = document.getElementById('selectedAssetCount');
            if (counter) counter.innerHTML = count;

            var selectAll = document.getElementById('selectAllAssets');
            if (selectAll) {
                selectAll.checked = enabledBoxes.length > 0 && enabledChecked === enabledBoxes.length;
                selectAll.disabled = enabledBoxes.length === 0;
            }
        }

        function refreshAssetAvailability() {
            var clientSelect = document.getElementById('customer_id');
            if (!clientSelect) return;

            var customerId = parseInt(clientSelect.value || '0', 10);
            var boxes = document.querySelectorAll('.asset-checkbox');

            for (var i = 0; i < boxes.length; i++) {
                var box = boxes[i];
                var mainBillCategory = box.value;
                var assignedCategoryId = 0;

                if (assetAssignments[customerId] && assetAssignments[customerId][mainBillCategory]) {
                    assignedCategoryId = parseInt(assetAssignments[customerId][mainBillCategory], 10);
                }

                var usedByOtherCategory = assignedCategoryId > 0 && assignedCategoryId !== currentCategoryId;
                var label = box.closest('.asset-option');
                var note = label ? label.querySelector('.used-note') : null;

                if (isViewMode) {
                    box.disabled = true;
                } else if (customerId <= 0) {
                    box.disabled = true;
                    if (currentCategoryId === 0) box.checked = false;
                } else if (usedByOtherCategory) {
                    box.disabled = true;
                    box.checked = false;
                } else {
                    box.disabled = false;
                }

                if (label) {
                    if (!isViewMode && customerId > 0 && usedByOtherCategory) {
                        label.classList.add('asset-disabled');
                        if (note) note.style.display = 'block';
                    } else {
                        label.classList.remove('asset-disabled');
                        if (note) note.style.display = 'none';
                    }
                }
            }

            updateSelectedCount();
        }

        function filterBillingCategoryList() {
            var clientSelect = document.getElementById('customer_id');
            var listCard = document.getElementById('billingCategoryListCard');
            var rows = document.querySelectorAll('#billingCategoryTableBody tr.billing-category-row');
            var noCategoryRow = document.getElementById('noBillingCategoryRow');

            if (!clientSelect || !listCard) return;

            var customerId = parseInt(clientSelect.value || '0', 10);

            /* Do not display Billing Asset Categories until a customer is selected. */
            if (customerId <= 0) {
                listCard.style.display = 'none';
                for (var i = 0; i < rows.length; i++) {
                    rows[i].style.display = 'none';
                }
                if (noCategoryRow) noCategoryRow.style.display = 'none';
                return;
            }

            listCard.style.display = '';
            var visibleCount = 0;

            for (var i = 0; i < rows.length; i++) {
                var rowCustomerId = parseInt(rows[i].getAttribute('data-customer-id') || '0', 10);
                if (rowCustomerId === customerId) {
                    rows[i].style.display = '';
                    visibleCount++;
                } else {
                    rows[i].style.display = 'none';
                }
            }

            if (noCategoryRow) {
                noCategoryRow.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var clientSelect = document.getElementById('customer_id');
            if (clientSelect) {
                clientSelect.addEventListener('change', function () {
                    /* On add/new record, changing client clears old selections */
                    if (currentCategoryId === 0) {
                        var boxes = document.querySelectorAll('.asset-checkbox');
                        for (var i = 0; i < boxes.length; i++) boxes[i].checked = false;
                    }
                    refreshAssetAvailability();
                    filterBillingCategoryList();
                });
            }

            refreshAssetAvailability();
            filterBillingCategoryList();

            var form = document.getElementById('billingAssetForm');
            if (form) {
                form.addEventListener('submit', function (event) {
                    var clientId = document.getElementById('customer_id').value;
                    if (!clientId || parseInt(clientId, 10) <= 0) {
                        event.preventDefault();
                        alert('Please select a client.');
                        return;
                    }
                    if (document.querySelectorAll('.asset-checkbox:checked').length === 0) {
                        event.preventDefault();
                        alert('Please select at least one Main Bill Category.');
                    }
                });
            }
        });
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
        $subTitle = "Billing Asset Master";
        include "adminbreadcrumb.php";
        ?>

        <?php if ($message !== '') { ?>
            <div class="alert alert-<?php echo h($messageType); ?> alert-dismissible fade show">
                <?php echo h($message); ?>
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
            </div>
        <?php } ?>

        <div class="card mb-3">
            <div class="card-header"><i class="fa fa-tags"></i> <?php echo h($pageheading); ?></div>
            <div class="card-body">
                <form method="post" action="billing_asset_master.php" id="billingAssetForm">
                    <input type="hidden" name="category_id" value="<?php echo (int)$formId; ?>">

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">Client <span class="required">*</span></label>
                        <div class="col-md-9">
                            <select name="customer_id" id="customer_id" class="form-control" <?php echo $isView ? 'disabled' : 'required'; ?>>
                                <option value="">-- Select Client --</option>
                                <?php foreach ($clients as $client) { ?>
                                    <option value="<?php echo (int)$client['id']; ?>" <?php echo ((int)$client['id'] === (int)$formCustomerId) ? 'selected' : ''; ?>>
                                        <?php echo h($client['customer_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <?php if ($isView) { ?>
                                <input type="hidden" name="customer_id" value="<?php echo (int)$formCustomerId; ?>">
                            <?php } ?>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">Billing Category Name <span class="required">*</span></label>
                        <div class="col-md-9">
                            <input type="text" name="category_name" class="form-control" maxlength="150"
                                   value="<?php echo h($formCategoryName); ?>"
                                   placeholder="Enter Billing Category Name"
                                   <?php echo $isView ? 'readonly' : 'required'; ?>>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">Select Main Bill Categories <span class="required">*</span></label>
                        <div class="col-md-9">
                            <?php if (!$isView) { ?>
                                <div class="mb-2">
                                    <label class="mb-0"><input type="checkbox" id="selectAllAssets" onclick="toggleAllAssets(this)"> Select All Available</label>
                                    <span class="ml-3">Selected: <span id="selectedAssetCount" class="selected-count">0</span></span>
                                    <small class="text-muted ml-3">Main Bill Categories already mapped to another category for this client are disabled.</small>
                                </div>
                            <?php } ?>

                            <div class="asset-grid">
                                <?php if (count($assets) > 0) { ?>
                                    <?php foreach ($assets as $asset) {
                                        $mainBillCategory = trim($asset['main_bill_category']);
                                        $checked = in_array($mainBillCategory, $formMainBillCategories, true);
                                    ?>
                                        <label class="asset-option">
                                            <input type="checkbox" class="asset-checkbox" name="main_bill_categories[]"
                                                   value="<?php echo h($mainBillCategory); ?>"
                                                   onchange="updateSelectedCount()"
                                                   <?php echo $checked ? 'checked' : ''; ?>>
                                            <span>
                                                <?php echo h($mainBillCategory); ?>
                                                <small class="used-note" style="display:none;">Already added in another category for this client</small>
                                            </span>
                                        </label>
                                    <?php } ?>
                                <?php } else { ?>
                                    <div class="alert alert-warning mb-0">No active Main Bill Categories found in asset_type_master.</div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <div class="col-md-9 offset-md-3">
                            <?php if ($isView) { ?>
                                <a href="billing_asset_master.php?action=edit&id=<?php echo (int)$formId; ?>" class="btn btn-primary"><i class="fa fa-edit"></i> Edit</a>
                                <a href="billing_asset_master.php" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Back</a>
                            <?php } else { ?>
                                <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> <?php echo $formId > 0 ? 'Update Category' : 'Save Category'; ?></button>
                                <a href="billing_asset_master.php" class="btn btn-secondary"><i class="fa fa-refresh"></i> Reset</a>
                            <?php } ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3" id="billingCategoryListCard" style="display:none;">
            <div class="card-header"><i class="fa fa-list"></i> Billing Asset Categories</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" width="100%">
                        <thead>
                        <tr>
                            <th style="width:70px">Sr. No.</th>
                            <th>Client</th>
                            <th>Billing Category Name</th>
                            <th>Main Bill Categories</th>
                            <th style="width:90px">Category Count</th>
                            <th style="width:110px">Status</th>
                            <th style="width:210px">Action</th>
                        </tr>
                        </thead>
                        <tbody id="billingCategoryTableBody">
                        <?php $srNo = 1; if ($listResult && mysqli_num_rows($listResult) > 0) { while ($row = mysqli_fetch_assoc($listResult)) { ?>
                            <tr class="billing-category-row" data-customer-id="<?php echo (int)$row['customer_id']; ?>" style="display:none;">
                                <td><?php echo $srNo++; ?></td>
                                <td><?php echo h($row['customer_name'] ?: '-'); ?></td>
                                <td><?php echo h($row['category_name']); ?></td>
                                <td><?php echo h($row['asset_names'] ?: '-'); ?></td>
                                <td><?php echo (int)$row['asset_count']; ?></td>
                                <td><?php echo (int)$row['isactive'] === 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>'; ?></td>
                                <td class="action-buttons">
                                    <a href="billing_asset_master.php?action=view&id=<?php echo (int)$row['id']; ?>" class="btn btn-info btn-sm" title="View"><i class="fa fa-eye"></i></a>
                                    <a href="billing_asset_master.php?action=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-primary btn-sm" title="Edit"><i class="fa fa-edit"></i></a>
                                    <a href="billing_asset_master.php?action=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" title="Delete" onclick="return confirmDelete('<?php echo h(addslashes($row['category_name'])); ?>');"><i class="fa fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php } } ?>
                            <tr id="noBillingCategoryRow" style="display:none;">
                                <td colspan="7" class="text-center">No billing asset category added for this customer</td>
                            </tr>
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

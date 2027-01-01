<?php 
include "db/mysql.php";
include "adminprotect.php";

// ==========================
// BASIC VARIABLES
// ==========================

$loginid      = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype        = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";
$employee_id  = isset($_SESSION['employee_id']) ? mysqli_real_escape_string($conn, $_SESSION['employee_id']) : "System";

$tblName      = "lp_customer_support_data";
$mode         = isset($_REQUEST['m']) ? mysqli_real_escape_string($conn, $_REQUEST['m']) : "";

$id           = isset($_REQUEST['id']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['id'])) : "";
$category     = isset($_REQUEST['category']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['category'])) : "";

// ========================================================
// POSTBACK INLINE SAVE HANDLER (Saves on the same page)
// ========================================================
$message = "";
if (isset($_POST['btnSaveInline'])) {
    $hidden_row_id  = mysqli_real_escape_string($conn, $_POST['hidden_row_id']);
    $complaint_date = mysqli_real_escape_string($conn, $_POST['complaint_date']);
    $sub_status     = mysqli_real_escape_string($conn, $_POST['sub_status']);
    $status         = mysqli_real_escape_string($conn, $_POST['status']);
    $status_date    = mysqli_real_escape_string($conn, $_POST['status_date']);
    $remark         = mysqli_real_escape_string($conn, $_POST['remark']);
    $edd            = mysqli_real_escape_string($conn, $_POST['edd']);

    $sql_complaint_date = !empty($complaint_date) ? "'$complaint_date'" : "NULL";
    $sql_status_date    = !empty($status_date) ? "'$status_date'" : "NULL";
    $sql_edd            = !empty($edd) ? "'$edd'" : "NULL";

    $updateSql = "UPDATE $tblName SET 
                    complaint_date = $sql_complaint_date,
                    sub_status = '$sub_status',
                    status = '$status',
                    status_date = $sql_status_date,
                    remark = '$remark',
                    edd = $sql_edd,
                    confirm_by = '$employee_id',
                    updated_at = NOW()
                  WHERE id = '$hidden_row_id'";
    
    if(mysqli_query($conn, $updateSql)) {
        $message = "Row #$hidden_row_id successfully updated.";
    }
}

// ==========================
// SEARCH FILTERS
// ==========================

$filter_awb      = isset($_GET['filter_awb']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_awb'])) : "";
$filter_courier  = isset($_GET['filter_courier']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_courier'])) : "";
$filter_status   = isset($_GET['filter_status']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_status'])) : "";
$filter_complaint= isset($_GET['filter_complaint']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_complaint'])) : "";
$filter_mode     = isset($_GET['filter_mode']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_mode'])) : "";

// ==========================
// STATUS CATEGORY CONDITIONS
// ==========================

$wherecondition = "";

if($id)
{
    $wherecondition .= " AND status='$id' ";
}
elseif($category)
{
    $wherecondition .= "
    AND status IN
    (
        SELECT statusname
        FROM status_master
        WHERE status_category='$category'
    )
    ";
}

// ==========================
// SEARCH CONDITIONS
// ==========================

$searchCondition = "";

if($filter_awb != "")
{
    $searchCondition .= " AND fwd_awb_no LIKE '%$filter_awb%' ";
}

if($filter_courier != "")
{
    $searchCondition .= " AND courier_name LIKE '%$filter_courier%' ";
}

if($filter_status != "")
{
    $searchCondition .= " AND status LIKE '%$filter_status%' ";
}

if($filter_complaint != "")
{
    $searchCondition .= " AND complaint_id LIKE '%$filter_complaint%' ";
}

if($filter_mode != "")
{
    $searchCondition .= " AND mode = '$filter_mode' ";
}

// ==========================
// PAGINATION
// ==========================

$limit  = 20;
$page   = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ==========================
// COUNT QUERY
// ==========================

$countSql = "
SELECT COUNT(*) as total
FROM ".$tblName."
WHERE id IS NOT NULL
$wherecondition
$searchCondition
";

$countRes     = mysqli_query($conn, $countSql);
$totalRow     = mysqli_fetch_assoc($countRes);
$totalRecords = $totalRow['total'];

$totalPages = ceil($totalRecords / $limit);

// ==========================
// FINAL QUERY
// ==========================

$sql = "
SELECT *
FROM ".$tblName."
WHERE id IS NOT NULL
$wherecondition
$searchCondition
ORDER BY id DESC
LIMIT $offset,$limit
";

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="utf-8">
<title>Customer Support Ledger</title>
<?php include "adminscripts.php"; ?>

<style>
.table td,
.table th{
    padding:0.30rem !important;
    font-size:11px;
    vertical-align:middle;
}
.pagination-container{
    padding:10px;
    background:#f8f9fa;
    border-top:1px solid #dee2e6;
}
.table td form{
    margin:0;
}
.form-control-sm{
    font-size:11px;
    padding: 2px 4px;
    height: calc(1.8125rem + 2px);
}
.btn-sm{
    font-size:11px;
}
.editable-cell-input {
    min-width: 110px;
}
.editable-cell-textarea {
    min-width: 140px;
    font-size: 11px;
}
</style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">

<?php include "leftpanel.php"; ?>

<div class="content-wrapper">
<div class="container-fluid">

<?php 
$mainTitleLink = "index.php";
$mainTitle = "Home";
$subTitle = "Customer Support Core Ledger";
include "adminbreadcrumb.php";
?>

<?php if(!empty($message)): ?>
    <div class="alert alert-success py-2 px-3 mb-2" id="msgAlert"><small><strong><?php echo $message; ?></strong></small></div>
    <script>setTimeout(() => { $("#msgAlert").fadeOut(); }, 3000);</script>
<?php endif; ?>

<div class="card mb-3">
<div class="card-body">
<div class="table-responsive">

<form method="GET" id="searchForm">
<table class="table table-bordered" width="100%">

<tr class="bg-light">
<td></td>
<td>
<input type="text" name="filter_awb" value="<?php echo htmlspecialchars($filter_awb); ?>" class="form-control form-control-sm" placeholder="Search AWB" onkeyup="autoSearch()">
</td>
<td></td>
<td>
<input type="text" name="filter_courier" value="<?php echo htmlspecialchars($filter_courier); ?>" class="form-control form-control-sm" placeholder="Courier" onkeyup="autoSearch()">
</td>
<td>
<select name="filter_mode" class="form-control form-control-sm" onchange="autoSearch()">
    <option value="">All Modes</option>
    <option value="Air" <?php echo ($filter_mode == 'Air') ? 'selected' : ''; ?>>Air</option>
    <option value="Surface" <?php echo ($filter_mode == 'Surface') ? 'selected' : ''; ?>>Surface</option>
</select>
</td>
<td></td>
<td></td>
<td></td>
<td>
<input type="text" name="filter_complaint" value="<?php echo htmlspecialchars($filter_complaint); ?>" class="form-control form-control-sm" placeholder="Complaint ID" onkeyup="autoSearch()">
</td>
<td></td>
<td>
<input type="text" name="filter_status" value="<?php echo htmlspecialchars($filter_status); ?>" class="form-control form-control-sm" placeholder="Status" onkeyup="autoSearch()">
</td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td>
<a href="customer_support_ledger.php" class="btn btn-secondary btn-sm">Reset</a>
</td>
</tr>

<thead>
<tr>
<th nowrap>Booking Date</th>
<th>Fwd AWB No</th>
<th nowrap>Dispatch Date</th>
<th>Courier Name</th>
<th>Mode</th>
<th>Weight</th>
<th>Pc</th>
<th>Qty</th>
<th>Complaint ID</th>
<th class="bg-warning text-dark">Complaint Date</th>
<th class="bg-warning text-dark">Status</th>
<th class="bg-warning text-dark">Sub Status</th>
<th class="bg-warning text-dark">Status Date</th>
<th>Status Age</th>
<th>Status Age Cat.</th>
<th class="bg-warning text-dark">EDD</th>
<th class="bg-warning text-dark">Remark</th>
<th>Confirm By</th>
<th width="80">Action</th>
</tr>
</thead>

<tbody>
<?php while($row = mysqli_fetch_array($result)){ ?>
<tr>
<td nowrap>
<?php echo (!empty($row['booking_date']) && $row['booking_date'] != '0000-00-00') ? date('d-M-Y', strtotime($row['booking_date'])) : 'N/A'; ?>
</td>

<td nowrap class="font-weight-bold text-primary">
<?php echo htmlspecialchars($row['fwd_awb_no']); ?>
</td>

<td nowrap>
<?php echo (!empty($row['dispatch_date']) && $row['dispatch_date'] != '0000-00-00') ? date('d-M-Y', strtotime($row['dispatch_date'])) : 'N/A'; ?>
</td>

<td><?php echo htmlspecialchars($row['courier_name']); ?></td>
<td><?php echo htmlspecialchars($row['mode']); ?></td>
<td><?php echo number_format($row['weight'], 3); ?></td>
<td><?php echo $row['pc']; ?></td>
<td><?php echo $row['qty']; ?></td>

<td><code><?php echo htmlspecialchars($row['complaint_id']); ?></code></td>

<form action="" method="POST">
<input type="hidden" name="hidden_row_id" value="<?php echo $row['id']; ?>">

<td>
    <input type="date" name="complaint_date" value="<?php echo $row['complaint_date'] ?: ''; ?>" class="form-control form-control-sm editable-cell-input">
</td>

<td>
    <input type="text" name="status" value="<?php echo htmlspecialchars($row['status']); ?>" class="form-control form-control-sm editable-cell-input" placeholder="Status">
</td>

<td>
    <input type="text" name="sub_status" value="<?php echo htmlspecialchars($row['sub_status']); ?>" class="form-control form-control-sm editable-cell-input" placeholder="Sub Status">
</td>

<td>
    <input type="date" name="status_date" value="<?php echo $row['status_date'] ?: ''; ?>" class="form-control form-control-sm editable-cell-input">
</td>

<td><?php echo $row['status_age']; ?> Days</td>
<td><small><?php echo htmlspecialchars($row['status_age_cat']); ?></small></td>

<td>
    <input type="date" name="edd" value="<?php echo $row['edd'] ?: ''; ?>" class="form-control form-control-sm editable-cell-input">
</td>

<td>
    <textarea name="remark" class="form-control form-control-sm editable-cell-textarea" rows="1" placeholder="Add log..."><?php echo htmlspecialchars($row['remark']); ?></textarea>
</td>

<td><small class="text-muted"><?php echo htmlspecialchars($row['confirm_by'] ?: 'N/A'); ?></small></td>

<td>
    <button type="submit" name="btnSaveInline" class="btn btn-success btn-sm btn-block"><i class="fa fa-save"></i> Save</button>
</td>
</form>

</tr>
<?php } ?>
</tbody>

</table>
</div>

<div class="pagination-container d-flex justify-content-between align-items-center">
    <div>
        Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?> entries
    </div>
    <nav>
        <ul class="pagination mb-0">
            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
            </li>
            <?php
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);
            for($i = $start; $i <= $end; $i++):
            ?>
            <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>

<div class="mt-3 text-center">
    <form action="excel_customer_support.php" method="POST">
        <input type="hidden" name="sqlquery" value="<?php echo htmlspecialchars($sql); ?>">
        <input type="submit" value="Export To Excel" class="btn btn-success">
    </form>
</div>

</div>
</div>
</div>

<?php include "bottomscript.php"; ?>
</div>

<script>
let typingTimer;
function autoSearch() {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(function(){
        document.getElementById("searchForm").submit();
    }, 500);
}
</script>
</body>
</html>
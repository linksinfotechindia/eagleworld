<?php 
include "db/mysql.php";
include "adminprotect.php";
 
// ==========================
// BASIC VARIABLES
// ==========================

$loginid      = isset($_SESSION['adminlogin_id']) ? mysqli_real_escape_string($conn, $_SESSION['adminlogin_id']) : "";
$itype        = isset($_SESSION['itype']) ? mysqli_real_escape_string($conn, $_SESSION['itype']) : "";
$employee_id  = isset($_SESSION['employee_id']) ? mysqli_real_escape_string($conn, $_SESSION['employee_id']) : "";

$tblName      = "lp_cartridge_movements";
$mode         = isset($_REQUEST['m']) ? mysqli_real_escape_string($conn, $_REQUEST['m']) : "";

$id           = isset($_REQUEST['id']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['id'])) : "";
$category     = isset($_REQUEST['category']) ? mysqli_real_escape_string($conn, MyDecoder($_REQUEST['category'])) : "";

// ==========================
// SEARCH FILTERS
// ==========================

$filter_awb      = isset($_GET['filter_awb']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_awb'])) : "";
$filter_challan  = isset($_GET['filter_challan']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_challan'])) : "";
$filter_company  = isset($_GET['filter_company']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_company'])) : "";
$filter_city     = isset($_GET['filter_city']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_city'])) : "";
$filter_model    = isset($_GET['filter_model']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_model'])) : "";
$filter_type     = isset($_GET['filter_type']) ? trim(mysqli_real_escape_string($conn, $_GET['filter_type'])) : "";

// ==========================
// STATUS FILTER
// ==========================

$wherecondition = "";

if($id)
{
    $wherecondition .= " AND movement_status='$id' ";
}
elseif($category)
{
    $wherecondition .= "
    AND movement_status IN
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
    $searchCondition .= " AND awb_no LIKE '%$filter_awb%' ";
}

if($filter_challan != "")
{
    $searchCondition .= " AND challan_no LIKE '%$filter_challan%' ";
}

if($filter_company != "")
{
    $searchCondition .= " AND company_name LIKE '%$filter_company%' ";
}

if($filter_city != "")
{
    $searchCondition .= " AND city LIKE '%$filter_city%' ";
}

if($filter_model != "")
{
    $searchCondition .= " AND model_no LIKE '%$filter_model%' ";
}

if($filter_type != "")
{
    $searchCondition .= " AND movement_type = '$filter_type' ";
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

// Export directly from this page; never accept executable SQL from the browser.
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $exportSql = "SELECT entry_date,awb_no,challan_no,company_name,branch_code,full_address,city,state,pin_code,contact_person_name,contact_number,item_description,model_no,qty,movement_type,movement_status FROM " . $tblName . " WHERE id IS NOT NULL $wherecondition $searchCondition ORDER BY id DESC";
    $exportResult = mysqli_query($conn, $exportSql);
    if (!$exportResult) { http_response_code(500); exit('Unable to export records.'); }
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="lp_movements_'.date('Ymd_His').'.csv"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, array('Entry Date','AWB No','Challan No','Company Name','Branch Code','Full Address','City','State','Pin Code','Contact Person','Contact Number','Item Description','Model No','Qty','Type','Current Status'));
    while ($record = mysqli_fetch_assoc($exportResult)) {
        $values = array_values($record);
        foreach ($values as &$value) {
            $value = (string)($value ?? '');
            if (preg_match('/^[\x00-\x20]*[=+@\-]/u', $value)) { $value = "'".$value; }
        }
        unset($value);
        fputcsv($output, $values);
    }
    fclose($output);
    exit;
}

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="utf-8">
<title>List LP Cartridge Movements</title>
<?php include "adminscripts.php"; ?>

<style>
.table td,
.table th{
    padding:0.30rem !important;
    font-size:12px;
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
}
.btn-sm{
    font-size:11px;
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
$subTitle = "LP Movements Ledger";
include "adminbreadcrumb_lp.php";
?>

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
<td>
<input type="text" name="filter_challan" value="<?php echo htmlspecialchars($filter_challan); ?>" class="form-control form-control-sm" placeholder="Search Challan" onkeyup="autoSearch()">
</td>
<td>
<input type="text" name="filter_company" value="<?php echo htmlspecialchars($filter_company); ?>" class="form-control form-control-sm" placeholder="Search Company" onkeyup="autoSearch()">
</td>
<td>
<input type="text" name="filter_city" value="<?php echo htmlspecialchars($filter_city); ?>" class="form-control form-control-sm" placeholder="Search City" onkeyup="autoSearch()">
</td>
<td>
<input type="text" name="filter_model" value="<?php echo htmlspecialchars($filter_model); ?>" class="form-control form-control-sm" placeholder="Search Model" onkeyup="autoSearch()">
</td>
<td>
<select name="filter_type" class="form-control form-control-sm" onchange="autoSearch()">
    <option value="">All Types</option>
    <option value="Inward" <?php echo ($filter_type == 'Inward') ? 'selected' : ''; ?>>Inward</option>
    <option value="Outward" <?php echo ($filter_type == 'Outward') ? 'selected' : ''; ?>>Outward</option>
</select>
</td>
<td></td>
<td></td>
<td>
<a href="list_lp_movements.php" class="btn btn-secondary btn-sm">Reset</a>
</td>
</tr>

<thead>
<tr>
<th nowrap>Entry Date</th>
<th>AWB No</th>
<th>Challan No</th>
<th>Company Name</th>
<th>Branch Code</th>
<th>Full Address</th>
<th>City</th>
<th>State</th>
<th>Pin Code</th>
<th>Contact Person</th>
<th>Contact Number</th>
<th>Item Description</th>
<th>Model No</th>
<th>Qty</th>
<th>Type</th>
<th>Current Status</th>
</tr>
</thead>

<tbody>
<?php while($row = mysqli_fetch_array($result)){ ?>
<tr>
<td nowrap>
<?php echo (!empty($row['entry_date']) && $row['entry_date'] != '0000-00-00') ? date('d-M-Y', strtotime($row['entry_date'])) : 'N/A'; ?>
</td>

<td nowrap>
<a href="view_lp_movement_details.php?hdnId=<?php echo $row['id']; ?>" target="_blank">
    <?php echo htmlspecialchars($row['awb_no']); ?>
</a>
</td>

<td><?php echo htmlspecialchars($row['challan_no']); ?></td>
<td nowrap><?php echo htmlspecialchars($row['company_name']); ?></td>
<td><?php echo htmlspecialchars($row['branch_code']); ?></td>
<td style="min-width:220px; white-space:normal;"><?php echo nl2br(htmlspecialchars($row['full_address'] ?? '',
    ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')); ?></td>
<td><?php echo htmlspecialchars($row['city']); ?></td>
<td><?php echo htmlspecialchars($row['state']); ?></td>
<td nowrap><?php echo htmlspecialchars($row['pin_code']); ?></td>
<td nowrap><?php echo htmlspecialchars($row['contact_person_name']); ?></td>
<td nowrap><?php echo htmlspecialchars($row['contact_number']); ?></td>
<td style="min-width:180px; white-space:normal;"><?php echo htmlspecialchars($row['item_description']); ?></td>
<td nowrap><?php echo htmlspecialchars($row['model_no']); ?></td>
<td><?php echo htmlspecialchars($row['qty']); ?></td>
<td>
    <span class="badge <?php echo ($row['movement_type']=='Inward') ? 'badge-success' : 'badge-warning'; ?>">
        <?php echo htmlspecialchars($row['movement_type']); ?>
    </span>
</td>
<td nowrap>
    <?php echo !empty($row['movement_status']) ? htmlspecialchars($row['movement_status']) : '<em class="text-muted">Pending</em>'; ?>
</td>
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
    <a class="btn btn-success" href="?<?php echo htmlspecialchars(http_build_query(array_merge(array_diff_key($_GET, array('page'=>1,'export'=>1)), array('export'=>'excel'))), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa fa-file-excel-o"></i> Export To Excel (All Filtered Records)</a>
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
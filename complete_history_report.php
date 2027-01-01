<?php 
include "db/mysql.php";
include "adminprotect.php";

$tblName = "tbl_movement_details";
// Use $_GET for everything so pagination links work with your filters
$statusname = isset($_GET['statusname']) ? $_GET['statusname'] : "";
$client_id = isset($_GET['client_name']) ? $_GET['client_name'] : "";
$fromdate = isset($_GET['fromdate']) ? $_GET['fromdate'] : "";
$todate = isset($_GET['todate']) ? $_GET['todate'] : "";
$searchClicked = isset($_GET['searchdata']); // Check if user clicked "Get Data"

// --- PAGINATION LOGIC ---
$limit = 20; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$wherecondition = " WHERE 1=1 ";
if ($statusname) { $wherecondition .= " AND current_status='$statusname' "; }
if ($client_id)  { $wherecondition .= " AND customer_id='$client_id' "; }
if ($fromdate && $todate) { 
    $wherecondition .= " AND initate_date BETWEEN '$fromdate' AND '$todate' "; 
}

// Get Totals
$countSql = "SELECT COUNT(id) as total FROM $tblName $wherecondition";
$countRes = mysqli_query($conn, $countSql);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

// Query for the table
$sql = "SELECT * FROM $tblName $wherecondition ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);

// Build URL string for pagination links
$queryParams = "&client_name=$client_id&statusname=$statusname&fromdate=$fromdate&todate=$todate&searchdata=1";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Statuswise Report</title>
    <?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
    <?php include "leftpanel.php";?>
    <div class="content-wrapper">
        <div class="container-fluid">
            <?php include "adminbreadcrumb.php";?>
            
            <div class="card mb-3">
                <div class="card-body">
                    <form action="<?php echo $_SERVER['PHP_SELF']?>" method="GET">
                        <table class="table table-bordered">
                            <tr>
                                <td>Select Client</td>
                                <td>
                                    <select name="client_name" class="form-control">
                                        <option value="">ALL</option>
                                        <?php 
                                        $resC = mysqli_query($conn, "SELECT id, customer_name FROM customer_master WHERE isactive='1'");
                                        while($rc = mysqli_fetch_array($resC)){
                                            $sel = ($client_id == $rc['id']) ? "selected" : "";
                                            echo "<option value='".$rc['id']."' $sel>".$rc['customer_name']."</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>Select Status</td>
                                <td>
                                    <select name="statusname" class="form-control">
                                        <option value="">All</option>
                                        <?php 
                                        $resS = mysqli_query($conn, "SELECT statusname FROM status_master");
                                        while($rs = mysqli_fetch_array($resS)){
                                            $sel = ($statusname == $rs['statusname']) ? "selected" : "";
                                            echo "<option value='".$rs['statusname']."' $sel>".$rs['statusname']."</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>From</td>
                                <td><input type="date" name="fromdate" value="<?=$fromdate?>" class="form-control"></td>
                                <td>To</td>
                                <td><input type="date" name="todate" value="<?=$todate?>" class="form-control"></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-center">
                                    <input type="submit" value="Get Data" name="searchdata" class="btn btn-primary">
                                </td>
                            </tr>
                        </table>
                    </form>

                    <hr>

                    <?php if($searchClicked): ?>
                        <?php if($totalRows > 0): ?>
                        <form action="excel_statuswise_report.php" method="POST" class="mb-3">
                            <input type="hidden" name="sqlQuery" value="<?= base64_encode("SELECT * FROM $tblName $wherecondition ORDER BY id DESC") ?>">
                            <input type="submit" name="submit" value="Export To Excel" class="btn btn-success">
                        </form>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" width="100%">
                                <thead>
                                    <tr>
                                        <th>AWB No</th>
                                        <th>Call ID</th>
                                        <th>Customer Name</th>
                                        <th>Initiated Date</th>
                                        <th>Asset Type</th>
                                        <th>Quantity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($result) > 0): ?>
                                        <?php while($row = mysqli_fetch_array($result)): ?>
                                        <tr>
                                            <td><a href="awb_detailed_history.php?awb=<?=MyEncoder($row['awb_no'])?>"><?=$row['awb_no']?></a></td>
                                            <td><?=$row['customer_call_id']?></td>
                                            <td><?=getcustomername($conn,$row['customer_id'])?></td>
                                            <td><?=date('Y-m-d', strtotime($row['initate_date']))?></td>
                                            <td><?=getassetname($conn,$row['assets_type'])?></td>
                                            <td><?=$row['asset_qty']?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No Data Found for this selection.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if($totalPages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page - 1 ?><?=$queryParams?>">Previous</a>
                                </li>

                                <?php 
                                $start = max(1, $page - 2);
                                $end = min($totalPages, $page + 2);
                                for($i = $start; $i <= $end; $i++): 
                                ?>
                                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?=$i?><?=$queryParams?>"><?=$i?></a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page + 1 ?><?=$queryParams?>">Next</a>
                                </li>
                            </ul>
                            <div class="text-center mt-2">
                                <small class="text-muted">Showing Page <?=$page?> of <?=$totalPages?> (Total <?=$totalRows?> records)</small>
                            </div>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="alert alert-info text-center">Please select filters and click "Get Data" to generate the report.</div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
    <?php include "adminfooter.php";?>
</body>
</html>
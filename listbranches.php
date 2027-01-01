<?php 
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id']) ? $_SESSION['adminlogin_id'] : "";
$tblName = "branch_master";
$mode = isset($_REQUEST['m']) ? $_REQUEST['m'] : "active";
$title = isset($_REQUEST['title']) ? $_REQUEST['title'] : "";

// --- EXCEL EXPORT LOGIC ---
if (isset($_REQUEST['export']) && $_REQUEST['export'] == 'excel') {
    $filename = "branches_export_" . date('Y-m-d') . ".csv";
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=$filename");
    
    $output = fopen('php://output', 'w');
    // Column Headers
    fputcsv($output, array('Sr No.', 'Customer Name', 'Branch Code', 'Branch Name', 'Branch Address', 'State', 'City', 'Pin Code', 'Grade', 'ODA', 'Status'));

    $export_condition = ($mode == 'trash') ? "isdeleted='1'" : "isdeleted='0'";
    if ($title) { $export_condition .= " AND branch_name LIKE '%".mysqli_real_escape_string($conn, $title)."%'"; }
    
    $export_sql = "SELECT * FROM $tblName WHERE $export_condition ORDER BY id DESC";
    $export_res = mysqli_query($conn, $export_sql);
    $count = 1;
    
    while ($row = mysqli_fetch_assoc($export_res)) {
        // Fetching names for the CSV
        $resS = mysqli_query($conn, "SELECT statename FROM state_master WHERE id='".$row['state_id']."'");
        $rowS = mysqli_fetch_assoc($resS);
        $resC = mysqli_query($conn, "SELECT cityname FROM city_master WHERE id='".$row['city_id']."'");
        $rowC = mysqli_fetch_assoc($resC);

        fputcsv($output, array(
            $count++,
            getcustomername($conn, $row['customer_id']),
            $row['branch_code'],
            $row['branch_name'],
            $row['branch_address'],
            $rowS['statename'] ?? 'N/A',
            $rowC['cityname'] ?? 'N/A',
            $row['pin_code'],
            $row['grade_name'],
            $row['oda_type'],
            ($row['isactive'] ? 'Active' : 'Inactive')
        ));
    }
    fclose($output);
    exit;
}

// --- PAGINATION SETTINGS ---
$limit = 25; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// --- ACTION LOGIC (Trash, Restore, Delete, Status) ---
if (isset($_REQUEST['action'])) {
    $id = MyDecoder($_REQUEST['id']);
    $action = MyDecoder($_REQUEST['action']);
    
    if ($action == 'trash') {
        mysqli_query($conn, "UPDATE $tblName SET isdeleted='1' WHERE id='$id'");
    } else if ($action == 'restore') {
        mysqli_query($conn, "UPDATE $tblName SET isdeleted='0' WHERE id='$id'");
    } else if ($action == 'delete') {
        mysqli_query($conn, "DELETE FROM $tblName WHERE id='$id'");
    } else if ($action == 'changeStatus') {
        $newstat = $_REQUEST['newstatus'];
        mysqli_query($conn, "UPDATE $tblName SET isactive = '$newstat' WHERE id = '$id'");
    }
    header("location:" . $_SERVER['HTTP_REFERER']);
    exit;
}

// --- DATA FETCHING ---
$condition = ($mode == 'trash') ? "isdeleted='1'" : "isdeleted='0'";
if ($title) { 
    $safe_title = mysqli_real_escape_string($conn, $title);
    $condition .= " AND (branch_name LIKE '%$safe_title%' OR branch_code LIKE '%$safe_title%')"; 
}

// Get total count for pagination
$total_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM $tblName WHERE $condition");
$total_row = mysqli_fetch_assoc($total_res);
$total_rows = $total_row['total'];
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT * FROM $tblName WHERE $condition ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo META_TITLE; ?></title>
    <?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
    <?php include "leftpanel.php"; ?>
    <div class="content-wrapper">
        <div class="container-fluid">
            <?php 
            $mainTitle = "Home"; $subTitle = "List Branches";
            include "adminbreadcrumb.php"; 
            ?>

            <div class="card mb-3">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <i class="fa fa-table"></i> All Branches (Showing <?php echo $limit; ?> per page)
                        </div>
                        <div class="col-md-8 text-right">
                            <form method="GET" action="" style="display:inline-block; margin-right: 10px;">
                                <input type="hidden" name="m" value="<?php echo $mode; ?>">
                                <input type="text" name="title" class="form-control-sm" placeholder="Search..." value="<?php echo htmlspecialchars($title); ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Go</button>
                            </form>
                            <a href="?export=excel&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>" class="btn btn-sm btn-success"><i class="fa fa-file-excel-o"></i> Excel</a>
                            <a href="?m=trash" class="btn btn-sm btn-warning <?php echo ($mode=='trash')?'active':''; ?>">Trash</a>
                            <a href="?m=active" class="btn btn-sm btn-info <?php echo ($mode!='trash')?'active':''; ?>">Active</a>
                            <a href="addbranch.php" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> Add New</a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Sr No.</th>
                                    <th>Customer Name</th>
                                    <th>Branch Code</th>
                                    <th>Branch Name</th>
                                    <th>State</th>
                                    <th>City</th>
                                    <th>Grade</th>
                                    <th>ODA</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $i = $offset + 1;
                                if(mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_array($result)) { 
                                ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo getcustomername($conn, $row['customer_id']); ?></td>
                                    <td><?php echo $row['branch_code']; ?></td>
                                    <td><?php echo $row['branch_name']; ?></td>
                                    <td>
                                        <?php 
                                        $resS = mysqli_query($conn, "SELECT statename FROM state_master WHERE id='".$row['state_id']."'");
                                        $rowS = mysqli_fetch_assoc($resS);
                                        echo $rowS['statename'] ?? '--';
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $resC = mysqli_query($conn, "SELECT cityname FROM city_master WHERE id='".$row['city_id']."'");
                                        $rowC = mysqli_fetch_assoc($resC);
                                        echo $rowC['cityname'] ?? '--';
                                        ?>
                                    </td>
									<td><?php echo $row['grade_name']; ?></td>
									<td><?php echo $row['oda_type']; ?></td>
									
                                    <td align="center">
                                        <a href="?action=<?php echo MyEncoder('changeStatus'); ?>&id=<?php echo MyEncoder($row['id']); ?>&newstatus=<?php echo ($row['isactive']) ? 0 : 1; ?>" title="Toggle Status">
                                            <img src="images/<?php echo ($row['isactive']) ? "on" : "off"; ?>.png" width="20" />
                                        </a>
                                    </td>
                                    <td align="center">
                                        <a href="editbranch.php?id=<?php echo MyEncoder($row['id']); ?>" class="btn btn-info btn-sm"><i class="fa fa-pencil"></i></a>
                                        <?php if ($row['isdeleted'] == '0') { ?>
                                            <a href="?action=<?php echo MyEncoder('trash'); ?>&id=<?php echo MyEncoder($row['id']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Move to trash?')"><i class="fa fa-trash"></i></a>
                                        <?php } else { ?>
                                            <a href="?action=<?php echo MyEncoder('restore'); ?>&id=<?php echo MyEncoder($row['id']); ?>" class="btn btn-primary btn-sm" onclick="return confirm('Restore this record?')"><i class="fa fa-refresh"></i></a>
                                            <a href="?action=<?php echo MyEncoder('delete'); ?>&id=<?php echo MyEncoder($row['id']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete?')"><i class="fa fa-times"></i></a>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <?php 
                                    } 
                                } else {
                                    echo "<tr><td colspan='8' class='text-center'>No records found.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>

                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php if($page <= 1) echo 'disabled'; ?>">
                                    <a class="page-link" href="?page=1&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>">First</a>
                                </li>
                                <li class="page-item <?php if($page <= 1) echo 'disabled'; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>">Previous</a>
                                </li>

                                <?php 
                                $show_pages = 5;
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                
                                for ($p = $start; $p <= $end; $p++): ?>
                                    <li class="page-item <?php echo ($p == $page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $p; ?>&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>"><?php echo $p; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?php if($page >= $total_pages) echo 'disabled'; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>">Next</a>
                                </li>
                                <li class="page-item <?php if($page >= $total_pages) echo 'disabled'; ?>">
                                    <a class="page-link" href="?page=<?php echo $total_pages; ?>&m=<?php echo $mode; ?>&title=<?php echo urlencode($title); ?>">Last</a>
                                </li>
                            </ul>
                        </nav>
                        <div class="text-center text-muted">
                            Total Records: <?php echo $total_rows; ?> | Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
        <?php include "adminfooter.php"; ?>
    </div>
    <?php include "bottomscript.php"; ?>
</body>
</html>
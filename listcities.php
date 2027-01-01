<?php 
include "db/mysql.php";
include "adminprotect.php";

$tblName = "city_master";
$mode = isset($_GET['m']) ? $_GET['m'] : "active";
$pageheading = ($mode == 'trash') ? "Trashed Cities" : "List All Cities";

// --- ACTION LOGIC ---
if(isset($_GET['action']) && $_GET['action'] != "") {
    $action = MyDecoder($_GET['action']);
    $id = MyDecoder($_GET['id']);

    if($action == 'trash') {
        mysqli_query($conn, "UPDATE $tblName SET isdeleted='1' WHERE id='$id'");
    } else if($action == 'restore') {
        mysqli_query($conn, "UPDATE $tblName SET isdeleted='0' WHERE id='$id'");
    } else if($action == 'delete') {
        mysqli_query($conn, "DELETE FROM $tblName WHERE id='$id'");
    } else if($action == 'changeStatus') {
        $newstat = $_GET['newstatus'];
        mysqli_query($conn, "UPDATE $tblName SET isactive = '$newstat' WHERE id = '$id'");
    }
    header("location: listcities.php?m=" . $mode);
    exit;
}

// --- PAGINATION & SEARCH LOGIC ---
$limit = 20; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Capture Search Term
$search = isset($_REQUEST['search']) ? mysqli_real_escape_string($conn, $_REQUEST['search']) : "";

$condition = ($mode == 'trash') ? " WHERE isdeleted='1'" : " WHERE isdeleted='0'";

// Append Search Filter
if($search != "") {
    // This searches city name OR state name (via subquery)
    $condition .= " AND (cityname LIKE '%$search%' OR state_id IN (SELECT id FROM state_master WHERE statename LIKE '%$search%'))";
}

// Get Total Records for Pagination
$countRes = mysqli_query($conn, "SELECT COUNT(id) as total FROM $tblName $condition");
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

// Main Query
$sql = "SELECT * FROM $tblName $condition ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo META_TITLE; ?></title>
    <?php include "adminscripts.php";?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
    <?php include "leftpanel.php";?>
    <div class="content-wrapper">
        <div class="container-fluid">
            <?php 
            $mainTitleLink = "index.php"; $mainTitle = "Home";
            $subTitleLink = ""; $subTitle = "List Cities";
            include "adminbreadcrumb.php"; 
            ?>
            
            <div class="card mb-3">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <i class="fa fa-table"></i> <strong><?php echo $pageheading; ?></strong>
                        </div>
                        <div class="col-md-8 text-right">
                            <form action="export_cities.php" method="POST" style="display:inline;">
                                <input type="hidden" name="mode" value="<?php echo $mode; ?>">
                                <input type="hidden" name="search" value="<?php echo $search; ?>">
                                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-file-excel-o"></i> Export Excel</button>
                            </form>
                            &nbsp; | &nbsp;
                            <a href="?m=trash" class="btn btn-outline-warning btn-sm <?php echo ($mode=='trash')?'active':''; ?>">Trash</a>
                            <a href="?m=active" class="btn btn-outline-primary btn-sm <?php echo ($mode=='active')?'active':''; ?>">Active</a>
                            &nbsp; | &nbsp;
                            <a href="addcity.php" class="btn btn-dark btn-sm"><i class="fa fa-plus"></i> Add City</a>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <form method="GET" action="" class="form-inline">
                                <input type="hidden" name="m" value="<?php echo $mode; ?>">
                                <div class="input-group input-group-sm w-100">
                                    <input type="text" name="search" class="form-control" placeholder="Search City or State..." value="<?php echo htmlspecialchars($search); ?>">
                                    <div class="input-group-append">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fa fa-search"></i> Search
                                        </button>
                                        <?php if($search != ""): ?>
                                            <a href="?m=<?php echo $mode; ?>" class="btn btn-secondary">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Sr No.</th>
                                    <th>State Name</th>
                                    <th>City Name</th>
                                    <th>City Grade</th>
                                    <th class="text-center">Active</th>
                                    <th class="text-center">Edit</th>
                                    <th class="text-center">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $i = $offset + 1;
                                if(mysqli_num_rows($result) > 0) {
                                    while($row = mysqli_fetch_array($result)) { ?>
                                    <tr>
                                        <td><?php echo $i;?></td>
                                        <td><?php echo getstatename($conn, $row['state_id']);?></td>
                                        <td><?php echo $row['cityname'];?></td>
										<td><?php echo $row['city_grade'];?></td>
									    <td class="text-center">
                                            <a href="?action=<?php echo MyEncoder('changeStatus');?>&id=<?php echo MyEncoder($row['id']);?>&newstatus=<?php echo ($row['isactive'])? 0 : 1;?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>">
                                                <img src="images/<?php echo ($row['isactive'])? "on" : "off";?>.png" />
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <a href="editcity.php?id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode;?>" class="btn btn-info btn-xs"><i class="fa fa-pencil"></i></a>
                                        </td>
                                        <td class="text-center">
                                            <?php if($row['isdeleted'] == '0'){?>
                                                <a href="?action=<?php echo MyEncoder('trash');?>&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Trash record?')"><i class="fa fa-trash-o"></i></a>
                                            <?php } else { ?>
                                                <a href="?action=<?php echo MyEncoder('restore');?>&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-primary btn-xs" onclick="return confirm('Restore record?')"><i class="fa fa-refresh"></i></a>
                                                <a href="?action=<?php echo MyEncoder('delete');?>&id=<?php echo MyEncoder($row['id']);?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Permanent delete?')"><i class="fa fa-times"></i></a>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php $i++; } 
                                } else { echo "<tr><td colspan='6' class='text-center'>No records found.</td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if($totalPages > 1): ?>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p class="text-muted">Showing page <?php echo $page; ?> of <?php echo $totalPages; ?> (Total <?php echo $totalRows; ?> entries)</p>
                        </div>
                        <div class="col-md-6">
                            <nav aria-label="Pagination">
                                <ul class="pagination justify-content-end">
                                    <li class="page-item <?php if($page <= 1) echo 'disabled'; ?>">
                                        <a class="page-link" href="?page=<?php echo ($page - 1); ?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>">
                                            <i class="fa fa-chevron-left"></i> Previous
                                        </a>
                                    </li>

                                    <?php 
                                    $start = max(1, $page - 2);
                                    $end = min($totalPages, $page + 2);
                                    for($p = $start; $p <= $end; $p++): ?>
                                        <li class="page-item <?php echo ($page == $p) ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $p; ?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>"><?php echo $p; ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <li class="page-item <?php if($page >= $totalPages) echo 'disabled'; ?>">
                                        <a class="page-link" href="?page=<?php echo ($page + 1); ?>&m=<?php echo $mode; ?>&search=<?php echo urlencode($search); ?>">
                                            Next <i class="fa fa-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
        <?php include "adminfooter.php"; ?>
        <?php include "bottomscript.php"; ?>
    </div>
</body>
</html>
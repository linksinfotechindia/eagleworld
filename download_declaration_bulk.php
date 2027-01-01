<?php
include "db/mysql.php";
include "adminprotect.php";

$loginid = isset($_SESSION['adminlogin_id'])
    ? $_SESSION['adminlogin_id']
    : "";

$itype = isset($_SESSION['itype'])
    ? $_SESSION['itype']
    : "";

$tblName = "tbl_movement_details";

$pageheading = "List Movements";

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

$searchAwb = isset($_GET['awb_no'])
    ? trim($_GET['awb_no'])
    : "";

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

$recordsPerPage = 20;

$page = isset($_GET['page'])
    ? (int)$_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

/*
|--------------------------------------------------------------------------
| Build database condition
|--------------------------------------------------------------------------
*/

$whereSql = " WHERE docket_status = 'Y' ";

$searchTypes  = "";
$searchParams = array();

if ($searchAwb !== "") {
    $whereSql .= " AND awb_no LIKE ? ";
    $searchTypes .= "s";
    $searchParams[] = "%" . $searchAwb . "%";
}

/*
|--------------------------------------------------------------------------
| Count all matching records
|--------------------------------------------------------------------------
*/

$countSql = "SELECT COUNT(*) AS total_records
             FROM ".$tblName."
             ".$whereSql;

$countStmt = mysqli_prepare($conn, $countSql);

if (!$countStmt) {
    die("Count query preparation failed: ".mysqli_error($conn));
}

if (!empty($searchParams)) {
    mysqli_stmt_bind_param(
        $countStmt,
        $searchTypes,
        $searchParams[0]
    );
}

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);

$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = isset($countRow['total_records'])
    ? (int)$countRow['total_records']
    : 0;

mysqli_stmt_close($countStmt);

$totalPages = $totalRecords > 0
    ? (int)ceil($totalRecords / $recordsPerPage)
    : 1;

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

/*
|--------------------------------------------------------------------------
| Fetch matching paginated records
|--------------------------------------------------------------------------
*/

$sql = "SELECT *
        FROM ".$tblName."
        ".$whereSql."
        ORDER BY id DESC
        LIMIT ?, ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Data query preparation failed: ".mysqli_error($conn));
}

if ($searchAwb !== "") {

    $searchValue = "%" . $searchAwb . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $searchValue,
        $offset,
        $recordsPerPage
    );

} else {

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $offset,
        $recordsPerPage
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$recordStart = $totalRecords > 0
    ? $offset + 1
    : 0;

$recordEnd = min(
    $offset + $recordsPerPage,
    $totalRecords
);

$i = $recordStart;

/*
|--------------------------------------------------------------------------
| Function to preserve search while changing page
|--------------------------------------------------------------------------
*/

function paginationUrl($pageNumber, $searchAwb)
{
    $parameters = array(
        'page' => (int)$pageNumber
    );

    if ($searchAwb !== '') {
        $parameters['awb_no'] = $searchAwb;
    }

    return '?' . http_build_query($parameters);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <meta name="viewport"
          content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Download Declaration</title>

    <?php include "adminscripts.php"; ?>

    <style>
        .table td,
        .table th {
            vertical-align: middle;
        }

        .pagination {
            flex-wrap: wrap;
        }

        .pagination .page-link {
            font-size: 14px;
        }

        .record-summary {
            font-size: 14px;
            color: #6c757d;
        }

        .search-box {
            max-width: 650px;
        }

        .search-box .form-control {
            height: 38px;
        }

        .search-result-info {
            font-size: 13px;
            color: #6c757d;
        }

        .bulk-action-bar {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 12px;
        }

        .select-column {
            width: 55px;
            text-align: center;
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
        $subTitleLink = "";
        $subTitle = "Download Declaration";

        include "adminbreadcrumb.php";
        ?>

        <div class="card mb-3">

            <div class="card-header">

                <i class="fa fa-file-pdf-o"></i>
                Download Declaration

            </div>

            <div class="card-body">

                <!-- Search form -->
                <form method="get"
                      action="<?php echo htmlspecialchars(
                          $_SERVER['PHP_SELF'],
                          ENT_QUOTES,
                          'UTF-8'
                      ); ?>"
                      class="mb-4">

                    <div class="form-row align-items-end search-box">

                        <div class="col-md-7 mb-2">

                            <label for="awb_no">
                                Search AWB Number
                            </label>

                            <input type="text"
                                   name="awb_no"
                                   id="awb_no"
                                   class="form-control"
                                   placeholder="Enter full or partial AWB number"
                                   value="<?php echo htmlspecialchars(
                                       $searchAwb,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ); ?>">

                        </div>

                        <div class="col-md-5 mb-2">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fa fa-search"></i>
                                Search

                            </button>

                            <?php if ($searchAwb !== "") { ?>

                                <a href="<?php echo htmlspecialchars(
                                    $_SERVER['PHP_SELF'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                   class="btn btn-secondary">

                                    <i class="fa fa-times"></i>
                                    Reset

                                </a>

                            <?php } ?>

                        </div>

                    </div>

                </form>

                <?php if ($searchAwb !== "") { ?>

                    <div class="alert alert-info py-2">

                        Search results for AWB number:

                        <strong>
                            <?php echo htmlspecialchars(
                                $searchAwb,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </strong>

                        — <?php echo $totalRecords; ?> matching record(s).

                    </div>

                <?php } ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">

                    <div class="record-summary">

                        Showing

                        <strong>
                            <?php echo $recordStart; ?>
                        </strong>

                        to

                        <strong>
                            <?php echo $recordEnd; ?>
                        </strong>

                        of

                        <strong>
                            <?php echo $totalRecords; ?>
                        </strong>

                        records

                    </div>

                    <div class="record-summary">

                        Page

                        <strong>
                            <?php echo $page; ?>
                        </strong>

                        of

                        <strong>
                            <?php echo $totalPages; ?>
                        </strong>

                    </div>

                </div>

                <form method="post" action="view_docket_bulk.php" target="_blank" id="bulkDocketForm">

                    <div class="bulk-action-bar d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div>
                            <strong>Bulk Docket:</strong>
                            Select multiple AWB numbers from the list.
                            <span id="selectedCount" class="badge badge-info ml-2">0 selected</span>
                        </div>
                        <button type="submit" class="btn btn-success" id="generateBulkDocket" disabled>
                            <i class="fa fa-files-o"></i> Generate Selected Dockets
                        </button>
                    </div>

                    <div class="table-responsive">

                    <table class="table table-bordered table-striped"
                           width="100%"
                           cellspacing="0">

                        <thead>

                        <tr>

                            <th class="select-column"><input type="checkbox" id="selectAllAwb" title="Select all records on this page"></th>

                            <th style="width:60px;">#</th>

                            <th>Customer Name</th>

                            <th>Pickup Ref No</th>

                            <th>Call ID</th>

                            <th>AWB No</th>

                            <th style="width:130px;">Download</th>

                        </tr>

                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($result) > 0) { ?>

                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                                <?php
                                $customerId = isset($row['customer_id'])
                                    ? $row['customer_id']
                                    : "";

                                $pickupRefNo = isset($row['pickup_id_ref_no'])
                                    ? $row['pickup_id_ref_no']
                                    : "";

                                $customerCallId = isset($row['customer_call_id'])
                                    ? $row['customer_call_id']
                                    : "";

                                $awbNo = isset($row['awb_no'])
                                    ? $row['awb_no']
                                    : "";
                                ?>

                                <tr>

                                    <td class="select-column">
                                        <input type="checkbox"
                                               class="awb-checkbox"
                                               name="awbno[]"
                                               value="<?php echo htmlspecialchars($awbNo, ENT_QUOTES, 'UTF-8'); ?>">
                                    </td>

                                    <td>
                                        <?php echo $i; ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            getcustomername(
                                                $conn,
                                                $customerId
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $pickupRefNo,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $customerCallId,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $awbNo,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </td>

                                    <td>

                                        <a href="view_docket_bulk.php?awbno=<?php
                                        echo urlencode($awbNo);
                                        ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-primary">

                                            <i class="fa fa-download"></i>
                                            Docket

                                        </a>

                                    </td>

                                </tr>

                                <?php $i++; ?>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>

                                <td colspan="7"
                                    class="text-center text-muted py-4">

                                    <?php if ($searchAwb !== "") { ?>

                                        No declaration found for AWB number
                                        <strong>
                                            <?php
                                            echo htmlspecialchars(
                                                $searchAwb,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>
                                        </strong>.

                                    <?php } else { ?>

                                        No declaration records found.

                                    <?php } ?>

                                </td>

                            </tr>

                        <?php } ?>

                        </tbody>

                    </table>

                    </div>

                </form>

                <?php if ($totalRecords > 0 && $totalPages > 1) { ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <nav aria-label="Declaration pagination">

                        <ul class="pagination justify-content-center mt-3">

                            <!-- First -->
                            <li class="page-item <?php
                            echo $page <= 1 ? 'disabled' : '';
                            ?>">

                                <a class="page-link"
                                   href="<?php
                                   echo $page > 1
                                       ? htmlspecialchars(
                                           paginationUrl(
                                               1,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       )
                                       : '#';
                                   ?>">

                                    First

                                </a>

                            </li>

                            <!-- Previous -->
                            <li class="page-item <?php
                            echo $page <= 1 ? 'disabled' : '';
                            ?>">

                                <a class="page-link"
                                   href="<?php
                                   echo $page > 1
                                       ? htmlspecialchars(
                                           paginationUrl(
                                               $page - 1,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       )
                                       : '#';
                                   ?>">

                                    Previous

                                </a>

                            </li>

                            <?php if ($startPage > 1) { ?>

                                <li class="page-item">

                                    <a class="page-link"
                                       href="<?php
                                       echo htmlspecialchars(
                                           paginationUrl(
                                               1,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       );
                                       ?>">

                                        1

                                    </a>

                                </li>

                                <?php if ($startPage > 2) { ?>

                                    <li class="page-item disabled">

                                        <span class="page-link">
                                            ...
                                        </span>

                                    </li>

                                <?php } ?>

                            <?php } ?>

                            <?php
                            for (
                                $pageNumber = $startPage;
                                $pageNumber <= $endPage;
                                $pageNumber++
                            ) {
                            ?>

                                <li class="page-item <?php
                                echo $pageNumber === $page
                                    ? 'active'
                                    : '';
                                ?>">

                                    <a class="page-link"
                                       href="<?php
                                       echo htmlspecialchars(
                                           paginationUrl(
                                               $pageNumber,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       );
                                       ?>">

                                        <?php echo $pageNumber; ?>

                                    </a>

                                </li>

                            <?php } ?>

                            <?php if ($endPage < $totalPages) { ?>

                                <?php if ($endPage < $totalPages - 1) { ?>

                                    <li class="page-item disabled">

                                        <span class="page-link">
                                            ...
                                        </span>

                                    </li>

                                <?php } ?>

                                <li class="page-item">

                                    <a class="page-link"
                                       href="<?php
                                       echo htmlspecialchars(
                                           paginationUrl(
                                               $totalPages,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       );
                                       ?>">

                                        <?php echo $totalPages; ?>

                                    </a>

                                </li>

                            <?php } ?>

                            <!-- Next -->
                            <li class="page-item <?php
                            echo $page >= $totalPages
                                ? 'disabled'
                                : '';
                            ?>">

                                <a class="page-link"
                                   href="<?php
                                   echo $page < $totalPages
                                       ? htmlspecialchars(
                                           paginationUrl(
                                               $page + 1,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       )
                                       : '#';
                                   ?>">

                                    Next

                                </a>

                            </li>

                            <!-- Last -->
                            <li class="page-item <?php
                            echo $page >= $totalPages
                                ? 'disabled'
                                : '';
                            ?>">

                                <a class="page-link"
                                   href="<?php
                                   echo $page < $totalPages
                                       ? htmlspecialchars(
                                           paginationUrl(
                                               $totalPages,
                                               $searchAwb
                                           ),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       )
                                       : '#';
                                   ?>">

                                    Last

                                </a>

                            </li>

                        </ul>

                    </nav>

                <?php } ?>

            </div>

        </div>

    </div>

    <?php
    mysqli_stmt_close($stmt);
    ?>

    <?php include "adminfooter.php"; ?>

    <a class="scroll-to-top rounded"
       href="#page-top">

        <i class="fa fa-angle-up"></i>

    </a>

    <?php include "logoutpopup.php"; ?>

    <script>
    (function () {
        var selectAll = document.getElementById('selectAllAwb');
        var checkboxes = document.querySelectorAll('.awb-checkbox');
        var submitButton = document.getElementById('generateBulkDocket');
        var selectedCount = document.getElementById('selectedCount');
        var form = document.getElementById('bulkDocketForm');

        function updateSelectionState() {
            var checked = document.querySelectorAll('.awb-checkbox:checked').length;
            selectedCount.textContent = checked + ' selected';
            submitButton.disabled = checked === 0;

            if (selectAll) {
                selectAll.checked = checkboxes.length > 0 && checked === checkboxes.length;
                selectAll.indeterminate = checked > 0 && checked < checkboxes.length;
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });
                updateSelectionState();
            });
        }

        checkboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', updateSelectionState);
        });

        if (form) {
            form.addEventListener('submit', function (event) {
                if (document.querySelectorAll('.awb-checkbox:checked').length === 0) {
                    event.preventDefault();
                    alert('Please select at least one AWB number.');
                }
            });
        }

        updateSelectionState();
    })();
    </script>

    <?php include "bottomscript.php"; ?>

</div>

</body>

</html>
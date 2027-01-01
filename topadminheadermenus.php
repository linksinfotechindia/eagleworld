<?php
$wherecond = "";
$client_name = cleartext($_REQUEST['client_name']);
if ($client_name) {
    $wherecond = " AND customer_id='" . $client_name . "' ";
}

if ((!$client_name) && ($user_clients)){
	$wherecond=" and customer_id in ($user_clients) ";
}

$userclient="";
if($user_clients){
	$userclient=" and id in ($user_clients) ";
}
 

// Function to fetch the total count for the header badges
function getCategoryCount($conn, $cat, $where) {
    $sql = "SELECT count(*) as total FROM tbl_movement_details 
            WHERE current_status IN (SELECT statusname FROM status_master WHERE status_category='$cat') $where order by current_status_order";
    $res = mysqli_query($conn, $sql);
    $row = mysqli_fetch_array($res);
    return $row['total'] ?? 0;
}

$counts = [
    'L1' => getCategoryCount($conn, 'L1', $wherecond),
    'L2' => getCategoryCount($conn, 'L2', $wherecond),
    'L3' => getCategoryCount($conn, 'L3', $wherecond),
    'L4' => getCategoryCount($conn, 'L4', $wherecond),
    'Closed' => getCategoryCount($conn, 'Closed', $wherecond)
];
?>

<form name="frmDashboard" method="POST" action="dashboard.php">
    <div class="row mb-4">
        <div class="col-xl-2 col-sm-6"></div>
        <div class="col-xl-2 col-sm-6">Select Client</div>
        <div class="col-xl-6 col-sm-6">
            <?php
            $sqlheader = "SELECT * FROM customer_master WHERE isactive='1' ".$userclient."  ";
            $resheader = mysqli_query($conn, $sqlheader);
            ?>
            <select name="client_name" id="client_name" class="form-control" onchange="this.form.submit()" required>
                <option value="">ALL</option>
                <?php while ($rheader = mysqli_fetch_array($resheader)) { ?>
                    <option value="<?php echo $rheader['id']; ?>" <?php if ($client_name == $rheader['id']) echo "selected"; ?>>
                        <?php echo $rheader['customer_name']; ?>
                    </option>
                <?php } ?>
            </select>
        </div>
    </div>
</form>

<?php
// Define the categories to loop through for the tables
$categories = [
    ['id' => 'L1', 'label' => 'L1'],
    ['id' => 'L2', 'label' => 'L2'],
    ['id' => 'L3', 'label' => 'L3'],
    ['id' => 'L4', 'label' => 'L4'],
    ['id' => 'Closed', 'label' => 'Closed']
];

foreach ($categories as $cat) {
?>
    <div class="row mb-4">
        <div class="col-xl-12 col-sm-12">
            <div class="card text-black bg-white o-hidden">
                <div class="card-body">
                    <div class="mr-5"><strong><?php echo $cat['label']; ?> 
					(<a href="list_movements_status.php?category=<?php echo MyEncoder($cat['label']); ?>&custid=<?php echo MyEncoder($client_name); ?>">
					<?php echo $counts[$cat['id']]; ?>
					</a>)
					
					</strong></div>
                </div>
               <table class='table table-bordered table-sm' style='font-size:12px;'>
                    <thead>
                        <tr>
                            <th>Status Name</th>
                            <th>Todays</th>
                            <th>0-1 Day</th>
                            <th>0-2 Days</th>
                            <th>0-3 Days</th>
                            <th>0-4 Days</th>
                            <th>0-5 Days</th>
                            <th>6-7 Days</th>
                            <th>8-10 Days</th>
                            <th>11-15 Days</th>
                            <th>16-30 Days</th>
                            <th>31-90 Days</th>
                            <th>>90 Days</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                       $sql_status = "SELECT current_status, count(*) as cnt 
                                       FROM `tbl_movement_details` 
                                       WHERE current_status IN (SELECT statusname FROM status_master WHERE status_category='" . $cat['id'] . "') 
                                       $wherecond GROUP BY current_status_order ";
                        $res_status = mysqli_query($conn, $sql_status);

                        while ($rowcnt = mysqli_fetch_array($res_status)) {
                            // The SQL logic: 0-1 is Day 1, 0-2 is Day 2, etc.
                            $sql_days = "SELECT 
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 0 THEN 1 ELSE 0 END) AS d0,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 1 THEN 1 ELSE 0 END) AS d1,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 2 THEN 1 ELSE 0 END) AS d2,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 3 THEN 1 ELSE 0 END) AS d3,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 4 THEN 1 ELSE 0 END) AS d4,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) = 5 THEN 1 ELSE 0 END) AS d5,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) BETWEEN 6 AND 7 THEN 1 ELSE 0 END) AS d6_7,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) BETWEEN 8 AND 10 THEN 1 ELSE 0 END) AS d8_10,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) BETWEEN 11 AND 15 THEN 1 ELSE 0 END) AS d11_15,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) BETWEEN 16 AND 30 THEN 1 ELSE 0 END) AS d16_30,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) BETWEEN 31 AND 90 THEN 1 ELSE 0 END) AS d31_90,
                                SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) > 90 THEN 1 ELSE 0 END) AS d90plus
                                FROM `tbl_movement_details` 
                                WHERE current_status = '" . $rowcnt['current_status'] . "' $wherecond";

                            $res_days = mysqli_query($conn, $sql_days);
                            $days = mysqli_fetch_assoc($res_days);
                            
                            // Array for easy rendering of the cells
                            $columns = [
                                '0' => $days['d0'],'1' => $days['d1'], '2' => $days['d2'], '3' => $days['d3'], 
                                '4' => $days['d4'], '5' => $days['d5'], '6' => $days['d6_7'], 
                                '8' => $days['d8_10'], '11' => $days['d11_15'], '16' => $days['d16_30'], 
                                '31' => $days['d31_90'], '91' => $days['d90plus']
                            ];
                        ?>
                            <tr>
                                <td><?php echo $rowcnt['current_status']; ?></td>
                                <?php foreach ($columns as $day_param => $val) { ?>
                                    <td>
                                        <?php if ($val == 0) { echo "0"; } else { ?>
                                            <a href="list_movements_status.php?days_db=<?php echo $day_param; ?>&id=<?php echo MyEncoder($rowcnt['current_status']); ?>&custid=<?php echo MyEncoder($client_name); ?>">
                                                <span class="float-right"><?php echo $val; ?></span>
                                            </a>
                                        <?php } ?>
                                    </td>
                                <?php } ?>
                                <td>
                                    <a href="list_movements_status.php?days_db=all&id=<?php echo MyEncoder($rowcnt['current_status']); ?>&custid=<?php echo MyEncoder($client_name); ?>">
                                        <strong><?php echo $rowcnt['cnt']; ?></strong>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php } ?>
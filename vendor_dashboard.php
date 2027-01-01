<?php 
include "db/mysql.php";
include "adminprotect.php";

$user_clients = isset($_SESSION['user_clients']) ? $_SESSION['user_clients'] : "";
$itype = isset($_SESSION['itype']) ? $_SESSION['itype'] : "";

$vendor_filter = cleartext($_REQUEST['vendor_id'] ?? "");


// ... (keep all your existing PHP logic at the top)

// Helper function to create the drill-down link
function getAgingLink($vendor_id, $type, $days) {
    // Using MyEncoder to match your existing security pattern
    $v = MyEncoder($vendor_id);
    $t = MyEncoder($type);
    return "list_movements_status_vendor.php?vid=$v&type=$t&days_db=$days";
}


/**
 * Optimized function using specific day logic for d1-d5 
 * and range logic for the rest.
 */
function getVendorAgingData($conn, $vendor_id, $where_extra = "") {
    $categories = [
        'align' => "pickup_vendor_name = '$vendor_id' AND current_status in ('Aligned vendor For pickup','Re-Aligned vendor For pickup')",
        'dispatch' => "pickup_vendor_name = '$vendor_id' AND current_status = 'PENDING FOR DISPATCH'",
        'transit' => "dispatched_through_vendor = '$vendor_id' AND current_status = 'Intransit'"
    ];

    $select_parts = [];
    foreach ($categories as $prefix => $condition) {
        $select_parts[] = "SUM(CASE WHEN $condition THEN 1 ELSE 0 END) as {$prefix}_total";
        
        // Specific Days
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) <= 1 THEN 1 ELSE 0 END) as {$prefix}_d1";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) = 2 THEN 1 ELSE 0 END) as {$prefix}_d2";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) = 3 THEN 1 ELSE 0 END) as {$prefix}_d3";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) = 4 THEN 1 ELSE 0 END) as {$prefix}_d4";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) = 5 THEN 1 ELSE 0 END) as {$prefix}_d5";
        
        // Ranges
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) BETWEEN 6 AND 7 THEN 1 ELSE 0 END) as {$prefix}_d6_7";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) BETWEEN 8 AND 10 THEN 1 ELSE 0 END) as {$prefix}_d8_10";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) BETWEEN 11 AND 15 THEN 1 ELSE 0 END) as {$prefix}_d11_15";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) BETWEEN 16 AND 30 THEN 1 ELSE 0 END) as {$prefix}_d16_30";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) BETWEEN 31 AND 90 THEN 1 ELSE 0 END) as {$prefix}_d31_90";
        $select_parts[] = "SUM(CASE WHEN $condition AND DATEDIFF(CURDATE(), initate_date) > 90 THEN 1 ELSE 0 END) as {$prefix}_d90plus";
    }

    $sql = "SELECT " . implode(", ", $select_parts) . " FROM `tbl_movement_details` WHERE 1=1 $where_extra";
    $res = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($res);
}

// 1. Fetch vendors
$vendor_list = [];
$v_sql = "SELECT id, vendor_name FROM vendor_master WHERE isactive='1'";
if($vendor_filter) $v_sql .= " AND id = '$vendor_filter'";
$v_res = mysqli_query($conn, $v_sql);

while($v = mysqli_fetch_assoc($v_res)) {
    $stats = getVendorAgingData($conn, $v['id']);
    $grand_total = ($stats['align_total'] ?? 0) + ($stats['dispatch_total'] ?? 0) + ($stats['transit_total'] ?? 0);
    
    if ($grand_total > 0) {
        $vendor_list[] = [
            'id' => $v['id'],
            'name' => $v['vendor_name'],
            'grand_total' => $grand_total,
            'stats' => $stats
        ];
    }
}

usort($vendor_list, function($a, $b) {
    return $b['grand_total'] <=> $a['grand_total'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo META_TITLE;?></title>
    <?php include "adminscripts.php"; ?>
    <style>
        .aging-table { font-size: 11px; border: 1px solid #dee2e6; width: 100%; }
        .vendor-card { border: 1px solid #4e73df; border-radius: 5px; margin-bottom: 25px; }
        .vendor-header { background: #4e73df; color: white; padding: 8px 12px; display: flex; justify-content: space-between; align-items: center; }
        .aging-table th, .aging-table td { text-align: center; padding: 4px !important; border: 1px solid #eee; }
        .text-left-align { text-align: left !important; padding-left: 10px !important; font-weight: 600; }
    </style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
    <?php include "leftpanel.php"; ?>
    <div class="content-wrapper">
        <div class="container-fluid">
            <?php include "adminbreadcrumb.php"; ?>

            <form method="POST" class="mb-4">
                <div class="row">
                    <div class="col-md-4">
                        <select name="vendor_id" class="form-control" onchange="this.form.submit()">
                            <option value="">-- ALL ACTIVE VENDORS --</option>
                            <?php
                            $dropdown_res = mysqli_query($conn, "SELECT id, vendor_name FROM vendor_master WHERE isactive='1'");
                            while($dv = mysqli_fetch_array($dropdown_res)) {
                                $sel = ($vendor_filter == $dv['id']) ? "selected" : "";
                                echo "<option value='{$dv['id']}' $sel>{$dv['vendor_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </form>

            <?php if(empty($vendor_list)): ?>
                <div class="alert alert-info">No records found.</div>
            <?php else: ?>
                <?php foreach($vendor_list as $v_data): 
                    $s = $v_data['stats'];
                ?>
                    <div class="vendor-card">
                       <div class="vendor-header">
							<span><?php echo $v_data['name']; ?></span>
							<span class="badge badge-light">
							<a href="<?php echo getAgingLink($v_data['id'], 'all', 'all'); ?>"
							style="text-decoration:none;color:#000;font-weight:bold;">
							Total: <?php echo $v_data['grand_total']; ?>
							</a>
							</span>
						</div>
						
						
                        <div class="table-responsive">
                            <table class="table table-sm aging-table mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="text-left-align">Status Name</th>
                                        <th>1 Day</th>
                                        <th>2 Days</th>
                                        <th>3 Days</th>
                                        <th>4 Days</th>
                                        <th>5 Days</th>
                                        <th>6-7 Days</th>
                                        <th>8-10 Days</th>
                                        <th>11-15 Days</th>
                                        <th>16-30 Days</th>
                                        <th>31-90 Days</th>
                                        <th>>90 Days</th>
                                        <th class="table-primary">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $rows = [
                                        ['Align for Pickup', 'align'],
                                        ['Pending for Dispatch', 'dispatch'],
                                        ['Intransit', 'transit']
                                    ];
                                   

								  foreach($rows as $row): 
									$lbl = $row[0]; $p = $row[1];
									?>
			<tr>
					<td class="text-left-align"><?php echo $lbl; ?></td>
					<!-- Wrap each count in a link -->
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '1'); ?>"><?php echo $s[$p.'_d1'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '2'); ?>"><?php echo $s[$p.'_d2'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '3'); ?>"><?php echo $s[$p.'_d3'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '4'); ?>"><?php echo $s[$p.'_d4'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '5'); ?>"><?php echo $s[$p.'_d5'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '6'); ?>"><?php echo $s[$p.'_d6_7'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '8'); ?>"><?php echo $s[$p.'_d8_10'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '11'); ?>"><?php echo $s[$p.'_d11_15'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '16'); ?>"><?php echo $s[$p.'_d16_30'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '31'); ?>"><?php echo $s[$p.'_d31_90'] ?: 0; ?></a></td>
					<td><a href="<?php echo getAgingLink($v_data['id'], $p, '91'); ?>"><?php echo $s[$p.'_d90plus'] ?: 0; ?></a></td>
					<td class="table-primary">
						<a href="<?php echo getAgingLink($v_data['id'], $p, 'all'); ?>">
							<strong><?php echo $s[$p.'_total'] ?: 0; ?></strong>
						</a>
					</td>
				</tr>
				<?php endforeach; ?>
													
									
									
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php include "adminfooter.php";?>
</body>
</html>
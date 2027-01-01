<?php include "db/mysql.php";
include "adminprotect.php";
 $user_clients = isset($_SESSION['user_clients'])?$_SESSION['user_clients']:"";
 $itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
 if($itype!='1')
 {
 $clientcondition="and user_clients in ('".$user_clients."')";
 }
 
$userclient="";
if($user_clients){
	$userclient=" and id in ($user_clients) ";
}
 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?php echo META_TITLE;?></title>
<?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php"; ?>
  <div class="content-wrapper">
    <div class="container-fluid">
<?php 
$mainTitle = "Home";
$subTitle = "Dashboard";
include "adminbreadcrumb.php";?>
      
<?php
 $wherecond="";
 $client_name = cleartext($_REQUEST['client_name']);
 if($client_name)
 {
	 $wherecond=" and customer_id='".$client_name."' ";
 }


if ((!$client_name) && ($user_clients)){
	$wherecond=" and customer_id in ($user_clients) ";
}



 // Helper function to render the table for each Level (L1, L2, etc)
 function renderStatusTable($conn, $categoryName, $countValue, $wherecond, $client_name) {
    echo "
    <div class='col-xl-10 col-sm-10 mb-10 mx-auto'>
        <div class='card text-black bg-white o-hidden mb-4'>
            <div class='card-body'>
                <div class='mr-5'><strong>$categoryName ($countValue)</strong></div>
            </div>
            <table class='table table-bordered table-sm' style='font-size:12px;'>
                <thead>
                    <tr>
                        <th>Status Name</th>
                        <th>Today</th>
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
                <tbody>";

    $sql_scnt = "SELECT current_status, count(*) as cnt FROM `tbl_movement_details` 
                 WHERE current_status in (SELECT statusname FROM status_master WHERE status_category='$categoryName') 
                 $wherecond GROUP BY current_status";
    $resultscnt = mysqli_query($conn, $sql_scnt);

    while($rowcnt = mysqli_fetch_array($resultscnt)){
        $status = $rowcnt['current_status'];
        // Updated logic using current_status_date and new day ranges
        $sql = "SELECT 
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 0 THEN 1 ELSE 0 END) AS `d0`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 1 THEN 1 ELSE 0 END) AS `d1`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 2 THEN 1 ELSE 0 END) AS `d2`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 3 THEN 1 ELSE 0 END) AS `d3`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 4 THEN 1 ELSE 0 END) AS `d4`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) = 5 THEN 1 ELSE 0 END) AS `d5`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) BETWEEN 6 AND 7 THEN 1 ELSE 0 END) AS `d6_7`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) BETWEEN 8 AND 10 THEN 1 ELSE 0 END) AS `d8_10`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) BETWEEN 11 AND 15 THEN 1 ELSE 0 END) AS `d11_15`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) BETWEEN 16 AND 30 THEN 1 ELSE 0 END) AS `d16_30`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) BETWEEN 31 AND 90 THEN 1 ELSE 0 END) AS `d31_90`,
            SUM(CASE WHEN DATEDIFF(CURDATE(), current_status_date) > 90 THEN 1 ELSE 0 END) AS `d90_plus`
            FROM `tbl_movement_details` WHERE current_status = '$status' $wherecond";
        
        $res = mysqli_query($conn, $sql);
        $data = $res->fetch_assoc();

        echo "<tr>";
        echo "<td>$status</td>";
        
        $columns = [
            'd0' => 0,'d1' => 1, 'd2' => 2, 'd3' => 3, 'd4' => 4, 'd5' => 5, 
            'd6_7' => 6, 'd8_10' => 8, 'd11_15' => 11, 'd16_30' => 16, 
            'd31_90' => 31, 'd90_plus' => 91
        ];

        foreach($columns as $colKey => $dayVal) {
            echo "<td>";
            if($data[$colKey] == 0) { echo "0"; } 
            else {
                echo "<a href='list_movements_status.php?days=$dayVal&id=".MyEncoder($status)."&custid=".MyEncoder($client_name)."'>".$data[$colKey]."</a>";
            }
            echo "</td>";
        }

        echo "<td><a href='list_movements_status.php?days=all&id=".MyEncoder($status)."&custid=".MyEncoder($client_name)."'>".$rowcnt['cnt']."</a></td>";
        echo "</tr>";
    }
    echo "</tbody></table></div></div>";
 }

 // Summary counts (Updated to current_status_date)
 function getSummaryCount($conn, $statuses, $wherecond) {
     $statusList = "'" . implode("','", $statuses) . "'";
     $sql = "SELECT count(*) as total FROM tbl_movement_details 
             WHERE current_status in ($statusList) $wherecond";
     $res = mysqli_query($conn, $sql);
     $row = mysqli_fetch_array($res);
     return $row['total'];
 }

 $L1_count = getSummaryCount($conn, ['Movement Received','Movement assin to co-ordinator','Pending','Pickup Confirmation pending from User','Incorrect Contact Details','Wrong details','User not responding_1','User not responding_2','User not responding_3','Asset not ready for pickup','Asset not available','Pending For New Asset Delivery','Asset Handover After New Asset Receipt','Need To Allign','asset use in branch','User will confirm later_1','User will confirm later_2','User will confirm later_3','Highlighted to initiator','No Response - Initiator Informed','No Response - Awaiting Initiator Action','No Response - Movement hold','Highlighted to superior','No Asset Confirmation –  Initiator Informed','No Asset Confirmation – Awaiting Initiator Action','No Asset Confirmation – Movement hold','data backup pending_1','data backup pending_2','data backup pending_3','Movement On Hold','Picked Up By Other Vendor','Asset Remap','Pending For Cancellation','Asset In IT custady'], $wherecond);
 $L2_count = getSummaryCount($conn, ['Aligned vendor For pickup','Refuse to Handover pickup','Re-Aligned vendor For pickup','Pending for Packing','Aligned For Packing','Pending for dispatch','Dispatch Hold by Initiator','Intransit','RTO_Intransit','Refuse To Accept Delivery','Delivered But Required Delivery Proof'], $wherecond);
 $L3_count = getSummaryCount($conn, ['DELIVERED_Online status','Delivered_Confirm on call','Delivered_Mail 1','Delivered_Mail 2','Delivered_Final remainder','Damage Repair And Delivered','Delivered Rto Delivered','Delivered_confirm on POD/DRS','No Response - Awaiting Initiator Action','DELIVERED'], $wherecond);
 $L4_count = getSummaryCount($conn, ['Vendor not available','Damage Delivered','Lost'], $wherecond);
 $L5_count = getSummaryCount($conn, ['Closed','DUPLICATE ENTRY','MOVEMENT CANCELLED'], $wherecond);
?>

<form name="frmDashboard" method="POST" action="statuswise_dashboard.php">
    <div class="row mb-4">
        <div class="col-xl-2 col-sm-6"></div>
        <div class="col-xl-2 col-sm-6 text-right">Select Client:</div>
        <div class="col-xl-4 col-sm-6">
            <?php
            $sqlheader = "SELECT * FROM customer_master WHERE isactive='1' $userclient ";
            $resheader = mysqli_query($conn,$sqlheader);
            ?>
            <select name="client_name" id="client_name" class="form-control" onchange="this.form.submit()">
                <option value="">ALL</option>
                <?php while($rheader = mysqli_fetch_array($resheader)){ ?>
                <option value="<?php echo $rheader['id']; ?>" <?php if($client_name==$rheader['id']){ echo "selected"; }?>><?php echo $rheader['customer_name']; ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
</form> 

<div class="row">
    <h5 style="padding-left:50px; width:100%;">AGE FROM STATUS UPDATE</h5>
    <?php 
        renderStatusTable($conn, 'L1', $L1_count, $wherecond, $client_name); 
        renderStatusTable($conn, 'L2', $L2_count, $wherecond, $client_name); 
        renderStatusTable($conn, 'L3', $L3_count, $wherecond, $client_name); 
        renderStatusTable($conn, 'L4', $L4_count, $wherecond, $client_name); 
        renderStatusTable($conn, 'Closed', $L5_count, $wherecond, $client_name); 
    ?>
</div>
      
</div>
<?php include "adminfooter.php";?>
<?php include "bottomscript.php";?>
</div>
</body>
</html>
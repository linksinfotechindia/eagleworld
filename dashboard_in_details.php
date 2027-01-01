<?php include "db/mysql.php";
include "adminprotect.php";
 $user_clients = isset($_SESSION['user_clients'])?$_SESSION['user_clients']:"";
 $itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
 if($itype!='1')
 {
 $clientcondition="and user_clients in ('".$user_clients."')";
 }
 
 $vid = isset($_REQUEST['vid'])?$_REQUEST['vid']:"";
//echo "Client are " .$clientcondition;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title><?php echo META_TITLE;?></title>
  <!-- Bootstrap core CSS-->
<?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
<?php include "leftpanel.php"; ?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 
$mainTitle = "Home";
$subTitle = "Dashboard";
include "adminbreadcrumb.php";?>
   
 
 <div class="row" style="padding-left:10px;">
    <div class="col-xl-12 col-sm-12 mb-12">
          <div class="card text-black bg-white o-hidden">
            <table>
			<tr>
			<td><strong>VENDOR NAME</strong></td>
			<td><?php  echo getvendorname($conn,$vid); ?></td>
			</tr>
			</table><br>
			
<?php
$sql = "SELECT 
	'Align Vendor For Pickup' as STATUSNAME,
    SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=0 THEN 1 ELSE 0 END) AS days_0,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=1 THEN 1 ELSE 0 END) AS days_1,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=2 THEN 1 ELSE 0 END) AS days_2,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=3 THEN 1 ELSE 0 END) AS days_3,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=4 THEN 1 ELSE 0 END) AS days_4,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=5 THEN 1 ELSE 0 END) AS days_5,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) > 5 THEN 1 ELSE 0 END) AS days_greater_than_5,
	count(*) as GTotal
FROM `tbl_movement_details` where pickup_vendor_name= '".$vid."' and current_status <> 'PENDING FOR DISPATCH'
union 
SELECT 
	'Pending for Dispatch' as STATUSNAME,
    SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=0 THEN 1 ELSE 0 END) AS days_0,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=1 THEN 1 ELSE 0 END) AS days_1,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=2 THEN 1 ELSE 0 END) AS days_2,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=3 THEN 1 ELSE 0 END) AS days_3,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=4 THEN 1 ELSE 0 END) AS days_4,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=5 THEN 1 ELSE 0 END) AS days_5,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) > 5 THEN 1 ELSE 0 END) AS days_greater_than_5,
	count(*) as GTotal
FROM `tbl_movement_details` where pickup_vendor_name= '".$vid."' and current_status = 'PENDING FOR DISPATCH'
union 
SELECT 
	'Intransit' as STATUSNAME,
    SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=0 THEN 1 ELSE 0 END) AS days_0,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=1 THEN 1 ELSE 0 END) AS days_1,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=2 THEN 1 ELSE 0 END) AS days_2,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=3 THEN 1 ELSE 0 END) AS days_3,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=4 THEN 1 ELSE 0 END) AS days_4,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date)=5 THEN 1 ELSE 0 END) AS days_5,
	SUM(CASE WHEN DATEDIFF(CURDATE(), initate_date) > 5 THEN 1 ELSE 0 END) AS days_greater_than_5,
	count(*) as GTotal
FROM `tbl_movement_details` where dispatched_through_vendor= '".$vid."' ";
$result = mysqli_query($conn,$sql);

if ($result->num_rows > 0) {
    // Print headers
    echo "<table border='1' cellpadding='5' cellspacing='0' class='table table-bordered'>";
    echo "<tr>";
    while ($fieldinfo = $result->fetch_field()) {
        echo "<th>" . $fieldinfo->name . "</th>";
    }
    echo "</tr>";

    // Print rows
		$stsid=1;
       while ($row = $result->fetch_assoc()) { ?>
        <tr>
        <td><?php echo $row['STATUSNAME']; ?></td>
        <td>
		<?php if ($row['days_0']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=0'><?php echo $row['days_0']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['days_1']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=1'><?php echo $row['days_1']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['days_2']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=2'><?php echo $row['days_2']; ?></a>
		<?php } ?>
		</td>
		
		<td>
		<?php if ($row['days_3']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=3'><?php echo $row['days_3']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['days_4']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=4'><?php echo $row['days_4']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['days_5']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=5'><?php echo $row['days_5']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['days_greater_than_5']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=6'><?php echo $row['days_greater_than_5']; ?></a>
		<?php } ?>
		</td>
		<td>
		<?php if ($row['GTotal']=='0'){ echo '0'; } else { ?>
		<a href='view_details_from_dashboard.php?stsid=<?php echo MyEncoder($stsid); ?>&vid=<?php echo MyEncoder($vid); ?>&type=7'><?php echo $row['GTotal']; ?></a>
		<?php } ?>
		</td>
        </tr>
    
	<?php 
	$stsid=$stsid+1;
	}

    echo "</table>";
} else {
    echo "No records found.";
}

?>

			
			
			
			
		  </div>
		  
		  
        </div>
		
     
</div>
      
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
</body>
</html>
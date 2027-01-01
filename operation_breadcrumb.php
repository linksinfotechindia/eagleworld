 <?php
 $mainTitleLink = isset($mainTitleLink)?$mainTitleLink:"";
 $mainTitle = isset($mainTitle)?$mainTitle:"";
 $subTitleLink = isset($subTitleLink)?$subTitleLink:"";
 $subTitle = isset($subTitle)?$subTitle:"";
 $login_name = isset($_SESSION['adminlogin_type'])?$_SESSION['adminlogin_type']:"";
 ?>
 
<ol class="breadcrumb">
        <li class="breadcrumb-item"> &nbsp;<span><a href="operation_dashboard.php">Dashboard</a></span> &nbsp;</li>
		<li class="breadcrumb-item"> &nbsp;<span><a href="operation_movement_tracking.php">All Task</a></span> &nbsp;</li>
		<li class="breadcrumb-item"> &nbsp;<span><a href="operation_pickup_request.php">Pickup Request</a></span> &nbsp;</li>
		<li class="breadcrumb-item">&nbsp;<span><a href="operation_inscan.php">In Scan</a></span>&nbsp; </li>
		<li class="breadcrumb-item">&nbsp;<span><a href="operation_dashboard_records.php?view=manifest_created">Menifest</a></span> &nbsp; </li>
		
</ol>

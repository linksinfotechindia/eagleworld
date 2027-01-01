 <?php
 $mainTitleLink = isset($mainTitleLink)?$mainTitleLink:"";
 $mainTitle = isset($mainTitle)?$mainTitle:"";
 $subTitleLink = isset($subTitleLink)?$subTitleLink:"";
 $subTitle = isset($subTitle)?$subTitle:"";
 $login_name = isset($_SESSION['adminlogin_type'])?$_SESSION['adminlogin_type']:"";
 ?>
 
<ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo $mainTitleLink;?>"><?php echo $mainTitle;?></a></li>
		<li class="breadcrumb-item"> &nbsp;<span><a href="all_movement_task.php">All Task</a></span> &nbsp;</li>
        <li class="breadcrumb-item active"><?php echo $subTitle;?></li>
		<?php if ($subTitle=="Dashboard") { ?> 
		<li class="breadcrumb-item"> &nbsp;<span><a href="vendor_dashboard.php">Vendor Dashboard</a></span> &nbsp;</li>
		<li class="breadcrumb-item">&nbsp;<span><a href="statuswise_dashboard.php">Statuswise Dashboard</a></span>&nbsp; </li>
		<li class="breadcrumb-item">&nbsp;<span><a href="cocourier_dashboard.php">Co-courier Dashboard</a></span> &nbsp; </li>
		<?php } ?>
		<li class="breadcrumb-item" style="padding-left:100px;"><span><a href="search_query.php">Search Query</a></span></li>
		
</ol>

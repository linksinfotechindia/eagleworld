 <?php
 $mainTitleLink = isset($mainTitleLink)?$mainTitleLink:"";
 $mainTitle = isset($mainTitle)?$mainTitle:"";
 $subTitleLink = isset($subTitleLink)?$subTitleLink:"";
 $subTitle = isset($subTitle)?$subTitle:"";
 $login_name = isset($_SESSION['adminlogin_type'])?$_SESSION['adminlogin_type']:"";
 ?>
 
<ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo $mainTitleLink;?>"><?php echo $mainTitle;?></a></li>
		<li class="breadcrumb-item"> &nbsp;<span><a href="list_lp_movements.php">All Task</a></span> &nbsp;</li>
        <li class="breadcrumb-item active"><?php echo $subTitle;?></li>
		<?php if ($subTitle=="Dashboard") { ?> 
		<li class="breadcrumb-item"> &nbsp;<span><a href="#">Vendor Dashboard</a></span> &nbsp;</li>
		<li class="breadcrumb-item">&nbsp;<span><a href="#">State-wise Dashboard</a></span>&nbsp; </li>
		<?php } ?>
</ol>

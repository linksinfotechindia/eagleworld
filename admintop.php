<?php
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";
?>
<ul class="navbar-nav sidenav-toggler">
<li class="nav-item">
<a class="nav-link text-center" id="sidenavToggler">
<i class="fa fa-fw fa-angle-left"></i>
</a>
</li>
</ul>
<ul class="navbar-nav ml-auto">
<li class="nav-item"> 
<a  href="logout.php" class="nav-link" data-toggle="modal" data-target="#exampleModal">

Welcome 
<?php echo $employee_id; ?>&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;

<i class="fa fa-fw fa-sign-out"></i>Logout</a>
</li>

</ul>
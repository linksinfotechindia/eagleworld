<?php
session_start();
//session_unset($_SESSION['adminlogin_id']);
unset($_SESSION['adminlogin_id']);
session_destroy();
header("location:index.php");exit;
?>
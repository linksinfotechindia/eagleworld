<?php 
session_start(); 	

//if(($_SERVER['SERVER_NAME'] == "eagleworldexpress.com")||($_SERVER['SERVER_NAME'] == "www.eagleworldexpress.com")){
	$db_pass = "Eagle@world#2027";
	$db_user = "eagleworldadmin";
	$db_host = "localhost:3306";
	$db_name ="eagleworldexpress";
//}
	
	define('META_TITLE', 'Asset Etrack');
	date_default_timezone_set('Asia/Kolkata');
$conn = mysqli_connect($db_host,$db_user,$db_pass,$db_name);

$dbconnect = mysqli_select_db($conn,$db_name);
if(mysqli_connect_errno()){
    echo "Error".mysqli_connect_errno();
}
include "function.php";
?>
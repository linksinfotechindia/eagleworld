<?php
include "db/mysql.php";
$cityid = $_POST['get_id'];
$sqldealer = "select id,city_grade from city_master where id=$cityid";
$resdealer = mysqli_query($conn,$sqldealer);
$sqldealer = "SELECT id, state_id, city_grade FROM city_master WHERE id = $cityid";
$resdealer = mysqli_query($conn, $sqldealer);
$dealer = mysqli_fetch_assoc($resdealer);
$city_id=$dealer['id'];
$city_grade=$dealer['city_grade'];
echo $city_grade;
exit;
?>
<?php
include "db/mysql.php";
 $stateid = $_POST['get_option'];
 
 echo $sqldealer = "select id,state_id,cityname from city_master where state_id=$stateid";
 $resdealer = mysqli_query($conn,$sqldealer);

 echo "<option value=''>Select City Name</option>";
 while($row=mysqli_fetch_array($resdealer))
 {
 echo "<option value='".$row['id']."'>".$row['cityname']."</option>";
 }
 exit;
?>
<?php
include "db/mysql.php";
 $subcatid = $_POST['get_option'];
 
 $sqlsubcat = "select * from city_master where state_id=$subcatid";
 $ressubcat = mysqli_query($conn,$sqlsubcat);

 echo "<option value=''>Select City</option>";
 while($row=mysqli_fetch_array($ressubcat))
 {
 echo "<option value='".$row['id']."'>".$row['cityname']."</option>";
 }
 exit;
?>
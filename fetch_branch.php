<?php
include "db/mysql.php";
 $cityid = $_POST['get_option'];
 
 $sqlsubcat = "select * from branch_master where city_id=$cityid";
 $ressubcat = mysqli_query($conn,$sqlsubcat);

 echo "<option value=''>Select Branch</option>";
 while($row=mysqli_fetch_array($ressubcat))
 {
 echo "<option value='".$row['id']."'>".$row['branchname']."</option>";
 }
 exit;
?>
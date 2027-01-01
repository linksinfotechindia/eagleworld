<?php include "db/mysql.php";
include "adminprotect.php";
 $user_clients = isset($_SESSION['user_clients'])?$_SESSION['user_clients']:"";
 $itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
 if($itype!='1')
 {
 $clientcondition="and user_clients in ('".$user_clients."')";
 }
//echo "Client are " .$clientcondition;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title><?php echo META_TITLE;?></title>
  <!-- Bootstrap core CSS-->
<?php include "adminscripts.php"; ?>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
<?php include "leftpanel.php"; ?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
<?php 
$mainTitle = "Home";
$subTitle = "Dashboard";
include "adminbreadcrumb.php";?>
   
 
 <div class="row">
    <div class="col-xl-11 col-sm-11 mb-11">
          <div class="card text-black bg-white o-hidden">
            
			<table border="1" style="padding-left:10px;">
			<tr>
			<th>Vendor Name</th>
			<th>Intransit</th>
			<th>Total</th>
			
			</tr>
			<?php
			$sqlheader = "SELECT * FROM vendor_master WHERE isactive='1' and id in (select distinct dispatched_through_vendor from tbl_movement_details)";
			$resheader = mysqli_query($conn,$sqlheader);
			?>
			<tr>
			<?php while($rheader = mysqli_fetch_array($resheader)){ ?>
			<td> <?php echo $rheader['vendor_name']; ?></td>
			
			<td> 
			<?php
			$intransitcnt="";
			$sql_scnt1 = "SELECT dispatched_through_vendor, count(*) as intransitcnt FROM `tbl_movement_details` where dispatched_through_vendor= '".$rheader['id']."' group by dispatched_through_vendor";
			$resultscnt1 = mysqli_query($conn,$sql_scnt1);
			while($rowcnt1 = mysqli_fetch_array($resultscnt1)){
				$intransitcnt=$rowcnt1['intransitcnt'];
				?>
			<a  href="#"><?php echo $intransitcnt;?></a>
			<?php } ?>
			</td>
			
			<td>
			<?php
			$totalCount="";
			$totalCount=$alignCount + $dispatchcnt + $intransitcnt;
			echo $totalCount;
			
			?>
			</td>
			
			
			
			</tr>
			<?php } ?>
			
			</table>

			
			
			
			
		  </div>
		  
		  
        </div>
		
     
</div>
      
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
</body>
</html>
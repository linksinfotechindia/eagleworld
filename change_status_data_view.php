<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$tblName = "tbl_movement_details";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title>Change Status</title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
 
 <link href="css/bootstrap.min.css" rel="stylesheet">
 <link href="css/select2.min.css" rel="stylesheet">
 <style>
        .select2-container .select2-selection--single {
            height: 38px;
            padding: 6px 12px;
        }
    </style>
</head>

<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
 <?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
      <?php 
	   $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Change Status";
	?>
	  
	  <div class="card mb-3">
        <div class="card-header" style="padding: 0.1rem 0.25rem !important;">
		

 <?php include "show_modal_data.php";?>
        
</div>
</div>


  
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
    
</div>

<script src="js/jquery-3.6.0.min.js"></script>
<script src="js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize both comboboxes
    $('#movement_status').select2({
        placeholder: "Select Status",
        allowClear: true
    });

    $('#vendor').select2({
        placeholder: "Select Vendor",
        allowClear: true
    });
});
</script>

</body>
</html>
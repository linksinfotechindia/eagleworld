<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";

date_default_timezone_set('Asia/Kolkata');
$currdt = date('d-m-Y H:i');

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title>Statuswise Report</title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
<style>
.table td, .table th {
    padding: 0.2rem !important;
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
 $subTitle = "List User Report";
	?>
<div class="card mb-3">
    <div class="card-header">
	<div class="card-body">
	
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF']?>" method="post">


<table class="table table-bordered" id="dataTable" width="60%" cellspacing="0">


<tr>
<td colspan="2"> <strong>Stauswise Count as on <?php echo $currdt; ?> </strong></td>
</tr>
<tr>
<td> <strong>Status Name </strong></td>
<td> <strong>Total Count </strong></td>
</tr>

<?php
$sql_scnt = "select '1' as id, current_status as statusname, count(*) as stscnt from tbl_movement_details where current_status='New Entry' union select e.id, e.statusname, (select count(*) as stscnt from tbl_status_trails d where d.new_status=e.id) ttl_count from status_master e ";
$resultscnt = mysqli_query($conn,$sql_scnt);
while($rowcnt = mysqli_fetch_array($resultscnt)){?>
<tr>
<td><?php echo $rowcnt['statusname'];?></td>
<td><?php echo $rowcnt['stscnt'];?></td>
</tr>

<?php } 
?>
</table></form>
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
    <script>
	
	function getDisplayField(val)
	{
		//alert(val);
		if (val=='9' || val=='11')
		{
			$("#hideRow").show();
		}
		else
		{
			$("#hideRow").hide();
		}
	}

	
	function changeMovementStaus(val)
	{
		var hdnId=val;
		$.ajax({
				url: "show_modal_data.php",
				type: "POST",
				data: {
				hdnId:hdnId
				},
				success: function(data){
				//alert(data);
				//var modal = document.getElementById("ViewActivityData");   
				//modal.style.display = "none";
				var modal = document.getElementById("divStatusChange");
				$('#divStatusChange').html(data);
				modal.style.display = "block"; 
				}
			});
			//span.onclick = function() {
			//modal.style.display = "none";
			//}
	}
	
	
	function closeWinModal() {
			var modal = document.getElementById("divStatusChange"); 
			modal.style.display = "none";
	}

	
$(document).ready(function(){
    $('#myModal').on('show.bs.modal', function (e) {
       // var rowid = $(e.btnClick).data('id');
		var hdnId=$("#btnClick").attr("data-id"); 
		alert(hdnId);
		$.ajax({
            type : 'post',
            url : 'show_modal_data.php', //Here you will fetch records 
            data :  'hdnId='+ hdnId, //Pass $id
            success : function(data){
			//alert(data);
            //$('.fetched-data').html(data);//Show fetched data from database
			$('#fetched-data').html(data);
            }
        });
     });
});

function getStatusData()
{
	alert("SAC");
}

</script>


</div>
</body>
</html>
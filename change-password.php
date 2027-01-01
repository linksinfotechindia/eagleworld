<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
if((isset($_REQUEST['oldpassword']))&&(isset($_REQUEST['newpassword']))&&(isset($_REQUEST['confirmpassword']))){
	$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
	$username = isset($_SESSION['login_name'])?$_SESSION['login_name']:"";
	 $oldpassword = $_REQUEST['oldpassword'];
	 $oldEncode = MyEncoder($oldpassword);
	 $newpassword = $_REQUEST['newpassword']; //neew password
	 $confirmpassword = $_REQUEST['confirmpassword'];
	
	 $sql = "select * from adminlogin where username='".$username."'";
	$result = mysqli_query($conn,$sql);//exit;
	$rw = mysqli_fetch_array($result);
	  $ipassword = $rw['password'];//exit;
	    $ipassworden = MyDecoder($rw['password']);//exit;///old passord
	 
	  $newpassword1  = MyEncoder($newpassword);
	  
	if($ipassword==$oldEncode){
		if($ipassworden == $newpassword){
		  echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.alert('Old and new passwords are same');
		window.location.href='change-password.php';
		</SCRIPT>");exit;
	  }
		if($newpassword===$confirmpassword){
			$newpassword  = MyEncoder($newpassword);
		 $update = "update adminlogin set password ='".$newpassword."' where username ='".$username."'";
	$res = mysqli_query($conn,$update); 
	echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.alert('Password Sucussfully Changed');
		window.location.href='index.php';
		</SCRIPT>");
		}
		else{ 
			echo "<script>alert('Your new and Retype Password is not match'); window.location='change-password.php'</script>";
		}
		}
		else
		{
		echo "<script>alert('Your old password is wrong'); window.location='change-password.php'</script>";
		}
		}
	
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title><?php echo META_TITLE; ?></title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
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
 $subTitle = "Change Password";
	  include "adminbreadcrumb.php";?>
      <div class="row">
        <div class="col-12">
          <h3>Change Password</h3>
          <div id="page-wrapper">
<div class="graphs">
		<div class="tab-content">
<div class="tab-pane active" id="horizontal-form">
	<form class="form-horizontal" action="<?php echo $_SERVER['PHP_SELF'];?>" method="post"  enctype="multipart/form-data">

	   <div class="form-group">
<label class="control-label col-md-3 col-sm-3 col-xs-12">Old Password</label>
<div class="col-md-5 col-sm-5 col-xs-12">
  <input type="password" class="form-control" name = "oldpassword" id = "oldpassword"  placeholder="Enter Old password" required>
</div>
                      </div>
	   <div class="form-group">
<label class="control-label col-md-3 col-sm-3 col-xs-12">New Password</label>
<div class="col-md-5 col-sm-5 col-xs-12">
  <input type="password" class="form-control" name = "newpassword" id = "newpassword"  placeholder="Enter new password" required>
</div>
                      </div>
	   <div class="form-group">
<label class="control-label col-md-3 col-sm-3 col-xs-12">Confirm Password</label>
<div class="col-md-5 col-sm-5 col-xs-12">
  <input type="password" class="form-control" name = "confirmpassword" id = "confirmpassword"  placeholder="Confirm password" required>
</div>
                      </div>
	   
	  
	 <div class="panel-footer">
	<div class="row">
		<div class="col-sm-8 col-sm-offset-2">
			<button class="btn-success btn" name="submit">Submit</button>
			<input type="reset" class="btn-success btn" name="reset" value="Reset"/>
		</div>
	</div>
 </div>
	
	</form>
</div>
	</div>
	
  

</div>
			</div>
        </div>
      </div>
    </div>
    <!-- /.container-fluid-->
    <!-- /.content-wrapper-->
    <?php include "adminfooter.php";?>
    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
      <i class="fa fa-angle-up"></i>
    </a>
    <!-- Logout Modal-->
    <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
            <button class="close" type="button" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">×</span>
            </button>
          </div>
          <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
            <a class="btn btn-primary" href="logout.php">Logout</a>
          </div>
        </div>
      </div>
    </div>
    <!-- Bootstrap core JavaScript-->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/popper/popper.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.min.js"></script>
    <!-- Core plugin JavaScript-->
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <!-- Custom scripts for all pages-->
    <script src="js/sb-admin.min.js"></script>
  </div>
</body>

</html>

<?php include "db/mysql.php";
$currenturl = $_SERVER['QUERY_STRING'];
//$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$id = isset($_SESSION['adminlogin_id'])?($_SESSION['adminlogin_id']):"";

    if(isset($_REQUEST['submit'])){
		 $catname = cleartext($_REQUEST['catname']);
		 $admintitle = cleartext($_REQUEST['admintitle']);
		 $frontfooter = cleartext($_REQUEST['frontfooter']);
		 $backfooter = cleartext($_REQUEST['backfooter']);
		 $isactive = isset($_REQUEST['isactive'])?$_REQUEST['isactive']:"0";
		
		$image = $_FILES['pic']['name'];
		$ispic="";
		$random=rand();
		if($image != "") {
			$image = uploadFileWidthoutResizenew("pic", "images/logo/", $random,"uploadlogo.php"); 
			$val = reset($image);
			if($val){
			echo $ispic = " , logo = '".$val."'";
			}
		}
		//echo $image; exit;
		$createtime=date('Y-m-d h:i:s');
		$user_ip = getUserIP();
		$insert = "update copyright set admintitle='".$admintitle."',frontfooter='".$frontfooter."', backfooter='".$backfooter."' ";
		$result = mysqli_query($conn,$insert);
		echo ("<SCRIPT LANGUAGE='JavaScript'>
    window.alert('Record Updated Sucussfully')
    window.location.href='".$currenturl."';
    </SCRIPT>");
	}
	$sql = "select * from copyright where id='".$id."'";
	$res = mysqli_query($conn,$sql);
	$lg = mysqli_fetch_array($res);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title>Bombay Tubes | A Leading EPC Company in India</title>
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
 $subTitle = "Copyrights";
 $pageHeading = "Copyrights";
	  include "adminbreadcrumb.php";?>
      <div class="row">
        <div class="col-12">
          <h1><?php echo $pageHeading;?></h1>
          <div id="page-wrapper">
				<div class="graphs">
						<div class="tab-content">
						<div class="tab-pane active" id="horizontal-form">
						<form class="form-horizontal" action="<?php echo $_SERVER['PHP_SELF'];?>" method="post"  enctype="multipart/form-data">
						
					   <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Login Page heading</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
						 
                          <input type="text" name="admintitle" class="form-control" value="<?php echo $lg['admintitle'];?>"/>
                        </div>
                      </div>
					   	   <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Frontend Copyright Footer</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
						 
                          <input type="text" name="frontfooter" class="form-control" value="<?php echo $lg['frontfooter'];?>"/>
                        </div>
                      </div>	   <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Backend Copyright Footer</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
						 
                          <input type="text" name="backfooter" class="form-control" value="<?php echo $lg['backfooter'];?>"/>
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
    <?php include "logoutpopup.php";?>
    <!-- Bootstrap core JavaScript-->
   <?php include "adminbottomscript.php";?>
  </div>
</body>

</html>

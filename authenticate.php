<?php include "admin/db/mysql.php";
//include "adminprotect.php";
echo $id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
echo $regid = isset($_SESSION['regid'])?MyDecoder($_SESSION['regid']):"";
	 $sqlotp = "select * from otp_expiry where id = '".$id."'";
	$resotp = mysqli_query($conn,$sqlotp);
	$rowotp = mysqli_fetch_array($resotp);
	 $otp = $rowotp['otp'];
	/*$sqlsel = "select * from icompanynew where id='".$id."'";
	$ressel = mysqli_query($conn,$sqlsel);
	 $nr = mysqli_num_rows($ressel);
	 $icomprow = mysqli_fetch_array($ressel);
	if($nr=='0'){
		if($id!=$regid){
		header("location:".HTTP_SERVER."register/");exit;
		}
	}*/

if(isset($_REQUEST['submit'])){ //exit;
	$id = MyDecoder($_REQUEST['id']);
	$otp1 = cleartext($_REQUEST['otp1']);
	$otp2 = cleartext($_REQUEST['otp2']);
	$otp3 = cleartext($_REQUEST['otp3']);
	$otp4 = cleartext($_REQUEST['otp4']);
	$otp5 = cleartext($_REQUEST['otp5']);
	$otp6 = cleartext($_REQUEST['otp6']);
	$otp = MyDecoder($_REQUEST['otp']);
	
	echo $newotp = $otp1."".$otp2."".$otp3."".$otp4."".$otp5."".$otp6;
	if($newotp ==$otp){
		$up = "update otp_expiry set is_expired='1' where id='".$id."'";
		$res = mysqli_query($conn,$up);//exit;
		echo ("<SCRIPT LANGUAGE='JavaScript'>

    window.alert('Authentication matched')

    window.location.href='".HTTP_SERVER."';

    </SCRIPT>");exit;
	}else{
		echo ("<SCRIPT LANGUAGE='JavaScript'>

    window.alert('Authentication not matched')
 window.location.href='".HTTP_SERVER."';
  return false;
    </SCRIPT>");
	}
	
	//header("location:authenticate.php?id=".$encodeinsertid);
	
}
?>
<html>
<head>
<meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title>Admin Panel</title>
  <style>
  
  </style>
  
<?php include "admin/adminscripts.php";?>

</head>
<body>
<div class="container">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method="post" id="myForm">
<div class="row" style="margin-top:10px;">

<?php include "leftheader.php";?>
<div class="col-md-11 nopadding rightalign" style="margin:0px;width:85%;border:2px solid #e8e8e8;">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method="post">
<div class="row whitebackground heading" style="margin:0px;">
	<div class="col-md-6 nopadding" style="text-align:left;">
	<img src="<?php echo HTTP_SERVER;?>images/slsignblue.png"/>
	<span href="register.php" class="breadtext" style="font-weight:bold">New user registration</span></div>
	<div class="col-md-6"><a href="#">X</a></div>
</div>




<div class="row whitebackground bluetext" style="margin:0px;padding-left:20px;padding-right:20px;" id="details1">
	<div class="col-md-12 " >
	<div style="text-align:left">Please provide OTP sent to you on your mobile no/Email id</div>
	<p>
	<input type="text" name="otp1" id="otp1" class="form-control" maxlength= "1" style="width:40px;float:left" required/>
	<input type="text" name="otp2" id="otp2" class="form-control" maxlength= "1"style="width:40px;float:left" required/>
	<input type="text" name="otp3" id="otp1" class="form-control"  maxlength= "1" style="width:40px;float:left" required/>
	<input type="text" name="otp4" id="otp1" class="form-control" maxlength= "1" style="width:40px;float:left" required/>
	<input type="text" name="otp5" id="otp1" class="form-control" maxlength= "1" style="width:40px;float:left" required/>
	<input type="text" name="otp6" id="otp1" class="form-control" maxlength= "1" style="width:40px" required/>
	</p>
	
	</div>
	<div class="col-md-6 " >
	<a href="#" >Resend OTP<a>
	</div><div class="col-md-6 " >
<input type="hidden" name="id" value="<?php echo MyEncoder($id);?>" class="bluebutton"/>
<input type="hidden" name="otp" value="<?php echo MyEncoder($otp);?>" class="bluebutton"/>
<input type="submit" name="submit" value="Go" class="bluebutton"/>
	</div>
	</div>
	
	
</div><br/>

<br/>
</form>
</div> <!--  row-->
</div>
<div class="row" style="margin-top:10px;">
<div class="col-md-1 nopadding" style="width:15%"></div>
<div class="col-md-11 nopadding rightalign" style="margin:0px;width:85%;">

<div class="row whitebackground bluetext" style="margin:0px;">
	<div class="col-md-4 registerbox" >
	<div style="text-align:left"></div>
	<p style="font-weight:bold"><img src="<?php echo HTTP_SERVER;?>images/qmark.png"/>Individual User</p><br/>
	<p>Selecting  individual user allows you to create contracts effortless for yourself. We will enable you to reuse your information in a click of a button while creating your contracts</p>
	</div><div class="col-md-4 registerbox" >
	<div style="text-align:left"></div>
	<p style="font-weight:bold"img src="<?php echo HTTP_SERVER;?>images/qmark.png"/>Corporate User</p><br/>
	<p>Selecting  individual user allows you to create contracts effortless for yourself. We will enable you to reuse your information in a click of a button while creating your contracts</p>
	</div><div class="col-md-4 registerbox" >
	<div style="text-align:left"></div>
	<p style="font-weight:bold"><img src="<?php echo HTTP_SERVER;?>images/qmark.png"/>Professional User</p><br/>
	<p>Selecting  individual user allows you to create contracts effortless for yourself. We will enable you to reuse your information in a click of a button while creating your contracts</p>
	</div>
	
</div>
<br/>
</div> <!--  row-->
</div><!--  container-->
</form>
</div><!--  container-->

<?php include "ffooter.php";?>
</body>
</html>

<?php 
include "db/mysql.php";
if(isset($_SESSION['employee_id']))
{ 
header("location:dashboard.php"); 
exit;
}

if(isset($_POST['btnLogin'])) {
$username = str_replace("'", "''", $_POST['txtUsername']);
$password = str_replace("'", "''", $_POST['txtPassword']);
$password = MyEncoder($password);
$type = "SuperAdmin";
$sql = "SELECT * FROM adminlogin WHERE username = '".$username."' and password = '".$password."' and isdeleted = 0 ";
$result = mysqli_query($conn,$sql);
if(mysqli_num_rows($result)){ 
while($r = mysqli_fetch_array($result)){
$_SESSION['login_name'] = $r['username'];
$_SESSION['login_password'] = $r['password'];
$_SESSION['adminlogin_id'] = $r['id'];
$_SESSION['employee_id'] = 'admin';
$_SESSION['adminlogin_type'] = $r['type'];
$_SESSION['itype'] = $r['itype'];
$_SESSION['logtype'] = "Admin"; 
echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='index.php';
</SCRIPT>");
}
}
else
{
	$password = MyDecoder($password);
	$sql = "SELECT * FROM user_master WHERE employeecode = '".$username."' and epassword = '".$password."' and isdeleted = 0 ";
	$result = mysqli_query($conn,$sql);
	if(mysqli_num_rows($result)){ 
	while($r = mysqli_fetch_array($result)){
	$_SESSION['employeename'] = $r['employeename'];
	$_SESSION['emailid'] = $r['emailid'];
	$_SESSION['employee_id'] = $r['employeecode'];
	$_SESSION['adminlogin_type'] = $r['type'];
	$_SESSION['itype'] = $r['itype'];
	$_SESSION['logtype'] = "User"; 
	$_SESSION['user_clients'] = $r['user_clients'];
	
	
	//die();
	echo ("<SCRIPT LANGUAGE='JavaScript'>
	window.location.href='index.php';
	</SCRIPT>");
	}
	}
	
		/*	
		echo ("<SCRIPT LANGUAGE='JavaScript'>
		window.alert('Wrong username or password')
		window.location.href='index.php';
		</SCRIPT>");
		*/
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
  <title>Login Panel</title>
  <script language="javascript" type="text/javascript">
function CheckLoginValidation() {
if(document.getElementById("txtUsername").value == "") {
alert("Please enter: Username");
document.getElementById("txtUsername").focus();
return false;
}

if(document.getElementById("txtPassword").value == "") {
alert("Please enter: Password");
document.getElementById("txtPassword").focus();
return false;
}
}
</script>
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="vendor/font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
  <link href="css/sb-admin.css" rel="stylesheet">
</head>
<body class="bg-dark">
<div class="container" style="width:500px!important;">
<div class="card card-login mx-auto mt-5">
<div class="card-header">Login</div>
<div class="card-body">
<form action ="" method="post" onSubmit="javascript:return CheckLoginValidation()">
<div class="form-group">
<label for="exampleInputEmail1">Username</label>
<input class="form-control" id="txtUsername" type="text" name="txtUsername"  placeholder="Username" required>
</div>
<div class="form-group">
<label for="exampleInputPassword1">Password</label>
<input class="form-control" id="txtPassword" type="password"  name="txtPassword" placeholder="Password" required>
</div>
<input type="submit" name ="btnLogin" class="btn btn-primary btn-block" value="Log In"/>
</form>
</div>
</div>
</div>
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/popper/popper.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
</body>
</html>
<?php 
error_reporting(0);
$path =  $_SERVER['HTTP_REFERER']; 
	function cleartext($id){
		$id = trim(str_replace("'", "", $id));
		$id = strip_tags($id);
		return $id;
		
	}function cleartext1($id){
		$id = trim(str_replace("'", "", $id));
		//$id = strip_tags($id);
		return $id;
		
	}
	
	function MyEncoder($getval){

		$myencoderval = base64_encode(base64_encode(base64_encode($getval)));

		return $myencoderval;

	}//function MyEncoder($getval){

		

	function MyDecoder($getval){

		$mydecoderval = base64_decode(base64_decode(base64_decode($getval)));

		return $mydecoderval;

	}
	function uploadFileWidthoutResizenew($inputName, $uploadDir, $maxid, $redirecturl) {
		$image = $_FILES[$inputName];
		$filename = stripslashes($_FILES[$inputName]['name']);
		$imagePath = '';
		$mimetype = mime_content_type($_FILES[$inputName]['tmp_name']);
		$valid_formats = array("jpg","jpeg", "png", "gif", "zip", "bmp");
        $valid_content = array('image/jpeg','image/jpg', 'image/gif', 'image/png');
		$max_file_size = 1024*10000; //100 kb
		$filename = str_replace(' ', '_', $filename);
		$filename = $rand."_".$filename;		
		if ($_FILES[$inputName]['error'] == 0) {
			if ($_FILES[$inputName]['size'] > $max_file_size) { //echo "size error";
			$message[] = "$filename is too large!.";	          
			header("location:".$redirecturl);	exit;			
			//continue; // Skip large files	       
			}
			elseif( (! in_array(pathinfo($filename, PATHINFO_EXTENSION), $valid_formats)) || (!in_array($mimetype, $valid_content)) ){
				$filename = '';//echo "hi";	
				//AlertandRedirect('file not in a valid format',$redirecturl);		
				echo ("<SCRIPT LANGUAGE='JavaScript'>				
				window.alert('file not in a valid format')			
				window.location.href=".$redirecturl.";				
				</SCRIPT>");							}
				else{ // No error found! Move uploaded files 
	            if(move_uploaded_file($_FILES[$inputName]["tmp_name"], $uploadDir.$filename)) //echo $path.$name;
				$nameArr[] = $filename;	 
				// Number of successfully uploaded file	     
				}	    }				
				return array('image' => $filename,'message'=>$message);	}						
	function Alert($message) {
		print "<script language='javascript'>";
		print " alert('".$message."');";
		print "</script>";
	}
	
	function uploadFileWidthoutResize($inputName, $uploadDir, $maxid) {
		$image = $_FILES[$inputName];
		$filename = stripslashes($_FILES[$inputName]['name']);
		$imagePath = '';
		// if a file is given
		if (trim($image['tmp_name']) != '') {
			$ext = substr(strrchr($image['name'], "."), 1); //$extensions[$image['type']];
			// generate a random new file name to avoid name conflict
			//$imagePath = md5(rand() * time()) . ".$ext";
			$imagePath = $maxid.$filename ;
			// make sure the image width does not exceed the
			// maximum allowed width
			$result = move_uploaded_file($image['tmp_name'], $uploadDir . $imagePath);
			//$imagePath = $result;
		}
		//return $imagePath;
		return array('image' => $imagePath);
	}
	
	function getUserIP()
	{
    $client  = @$_SERVER['HTTP_CLIENT_IP'];
    $forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
    $remote  = $_SERVER['REMOTE_ADDR'];

    if(filter_var($client, FILTER_VALIDATE_IP))
    {
        $ip = $client;
    }
    elseif(filter_var($forward, FILTER_VALIDATE_IP))
    {
        $ip = $forward;
    }
    else
    {
        $ip = $remote;
    }

    return $ip;
}

function deleterecord($tablename,$colname,$val){
	 $sql1 = "delete from '".$tablename."' where '".$colname."'='".$val."'";
	$result1 = mysqli_query($conn,$sql1);
		Alert("Record Deleted succussfully!");
		header("location:".$_SERVER['HTTP_REFERER']);
exit;
	
}

function getcityname($conn,$id){ 
	$sqlc ="select * from city_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$cityname = $rows['cityname'];
	return $cityname;
}

function getbranchname($conn,$id){ 
	$sqlc ="select * from branch_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$branchname = $rows['branchname'];
	return $branchname;
}

function getvendoremailid($conn,$id){ 
	$sqlc ="select * from vendor_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$vendoremail = $rows['vendor_email'];
	return $vendoremail;
}

function getvendorname($conn,$id){ 
	$sqlc ="select * from vendor_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$vendorname = $rows['vendor_name'];
	return $vendorname;
}


function getvendorid($conn,$vname){ 
	$sqlc ="select * from vendor_master where vendor_name='".$vname."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$vendor_id = $rows['id'];
	return $vendor_id;
}




function getstatename($conn,$id){ 
	$sqlc ="select * from state_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$statename = $rows['statename'];
	return $statename;
}

function getemployeename($conn,$id){ 
	$sqlc ="select * from user_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$employeename = $rows['employeename'];
	return $employeename;
}

function getempnamefromcode($conn,$code){ 
	$sqlc ="select * from user_master where employeecode='".$code."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$employeename = $rows['employeename'];
	return $employeename;
}


function getstatusname($conn,$id){ 
	$sqlc ="select * from status_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$statusname = $rows['statusname'];
	return $statusname;
}


function getcustlogo($conn,$id){ 
	$sqlc ="select * from customer_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$client_logo = $rows['client_logo'];
	return $client_logo;
}


function getgstnumber($conn,$id){ 
	$sqlc ="select * from branch_master where branch_code='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$gst_no = $rows['gst_no'];
	return $gst_no;
}


function getcustomername($conn,$id){ 
	$sqlc ="select * from customer_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$customername = $rows['customer_name'];
	return $customername;
}

function getassetname($conn,$id){ 
	$sqlc ="select * from asset_type_master where id='".$id."'";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$asset_name = $rows['asset_name'];
	return $asset_name;
}






function getadminfooter($conn){
	$sql = "select * from copyright where id='".$_SESSION['adminlogin_id']."'";
	$result = mysqli_query($conn,$sql);
	$row = mysqli_fetch_array($result);
	$backfooter = $row['backfooter'];
	return $backfooter	;
	
}

function getadminheader($conn){
	$sql = "select * from copyright ";
	$result = mysqli_query($conn,$sql);
	$row = mysqli_fetch_array($result);
	$admintitle = $row['admintitle'];
	return $admintitle	;
	
}


function SendEmail($fromName, $fromEmail, $toEmail, $strSubject, $strBody) {
		$from = $fromName." ".$fromEmail;
		$to = $toEmail;
		$subject = $strSubject;
		
		// First we have to build our email headers
		// Set out "from" address
		$headers = "From: $from\r\n"; 
		// Now we specify our MIME version
		$headers .= "MIME-Version: 1.0\r\n"; 
		// Create a boundary so we know where to look for
		// the start of the data
		$boundary = uniqid("HTMLEMAIL"); 
		// First we be nice and send a non-html version of our email
		$headers .= "Content-Type: multipart/alternative;".
				"boundary = $boundary\r\n\r\n"; 
		$headers .= "This is a MIME encoded message.\r\n\r\n"; 
		$headers .= "--$boundary\r\n".
				"Content-Type: text/plain; charset=ISO-8859-1\r\n".
				"Content-Transfer-Encoding: base64\r\n\r\n"; 
		   
		$headers .= chunk_split(base64_encode(strip_tags($strBody))); 
		// Now we attach the HTML version
		$headers .= "--$boundary\r\n".
				"Content-Type: text/html; charset=ISO-8859-1\r\n".
				"Content-Transfer-Encoding: base64\r\n\r\n"; 
		$headers .= chunk_split(base64_encode($strBody)); 
		// And then send the email ....
		//mail($to,$subject,"",$headers);
		/*$pageurl = $strHostName."/index.php";*/
		return	mail($to, $subject, "", $headers);
	}
?>
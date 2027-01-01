<?php include "db/mysql.php";

$campaignid = cleartext($_REQUEST['campaignid']);
$customerid = cleartext($_REQUEST['customerid']);
$pmtstatus = cleartext($_REQUEST['pmtstatus']);
$custremark = cleartext($_REQUEST['custremark']);


$createtime=date('Y-m-d h:i:s');
$userIP = $_SERVER['REMOTE_ADDR'];

$apiURL = 'https://freegeoip.app/json/'.$userIP; 
$ch = curl_init($apiURL); 
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
$apiResponse = curl_exec($ch); 
curl_close($ch); 
$ipData = json_decode($apiResponse, true); 
 
if(!empty($ipData)){ 
    $country_name = $ipData['country_name']; 
    $region_name = $ipData['region_name']; 
    $city = $ipData['city']; 
 }
 
 
$insert = "insert into campaign_view_click (campaign_id,cust_id,action_type,action_date,ipaddress,cityname,statename,country) values('$campaignid','$customerid','ST','$createtime','$userIP','$city','$region_name','$country_name')";
$result = mysqli_query($conn,$insert);

 
$insert = "insert into campaign_details (campaign_id,cust_id,cust_status,cust_remark,reply_date,ip_address,cityname,statename,country) 
values('$campaignid','$customerid','$pmtstatus','$custremark','$createtime','$userIP','$city','$region_name','$country_name')"; 
$result = mysqli_query($conn,$insert);

echo ("<SCRIPT LANGUAGE='JavaScript'>
window.location.href='http://linksinfotech.in.net/HDBFinance/feedback-thanks.php';
</SCRIPT>");exit;
?>
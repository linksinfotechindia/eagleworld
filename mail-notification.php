<?php
$to = 'sach.chaudhari@yahoo.co.in'; 
$from = 'notification@hdbfinance.com'; 
$fromName = 'HDB Finance'; 
 
$subject = "Email for Payment Notification"; 
 
$htmlContent = ' 
<!DOCTYPE html>
<html>
<head>
<style type="text/css">
body {
    font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
    font-size: 14px;
    line-height: 1.42857143;
    color: #333333;
	}

.form-control {
    display: block;
    width: 100%;
    height: 34px;
    padding: 6px 12px;
    font-size: 14px;
    line-height: 1.42857143;
    color: #555555;
    background-color: #fff;
    background-image: none;
    border: 1px solid #ccc;
    border-radius: 4px;
	}
	
.hdb_pn {
    display: table;
    margin: 0 auto;
}

.print {
    background-color: #22598A;
    border: none;
    color: #fff;
    padding: 6px 30px;
    border-radius: 4px;
    margin-right: 8px;
}

.please_note {
    border: 1px solid #ccc;
    margin: 0 auto 4px;
    padding: 6px;
    width: 98%;
    background: #fff;
    margin-bottom: 14px;
}

.pay_online {
    border: 1px solid #ccc;
    margin: 0 auto 4px;
    padding: 6px;
    width: 98%;
    background: rgba(0, 75, 143, 0.05);
    margin-bottom: 14px;
}		
		
table {
    border-collapse: separate;
    border-spacing: 1em;
}

.hdb_pn a {
    background: #004a8f none repeat scroll 0 0;
    border-radius: 4px;
    color: #fff;
    font-size: 14px;
    font-weight: bold;
    padding: 6px 12px;
    text-transform: uppercase;
}
#main_cnt {
    width: 676px;
    margin: 20px auto;
    padding: 0px;
    background: #ffffff;
    box-shadow: 0 1px 3px #c1c1c1;
    border-radius: 3px;
}

    </style>

</head>
<body>
<form action="send-email.php" name="form" method="POST">

<div id="main_cnt">
<div class="banner">
<img src="http://linksinfotech.in.net/HDBFinance/email/logo.png" />
<br>
<img src="http://linksinfotech.in.net/HDBFinance/email/RazorPayBanner.png" />
</div>
<div class="pay_online">
<p>
Dear Sachin Chaudhari, <br>
Please note that there is an outstanding of Rs. 1,00,000 against your HDB Home Loan HDBHL00012345. Please visit www.hdbfinance.com/payment to pay online. <br>
Please ignore if already paid.
</p>
<div class="hdb_pn">
    <a href="make-payment.php" class="print">PAY NOW</a>
</div>
<br>
</div>
<div class="please_note">
<div class="faq_disc">
<div class="faq"><h4>Kindly give your feedback to provide better service.</h4></div>
<div class="disc">
<table cellspacing="5px"><tr><td>
Select Payment Status: </td>
<td>
<select name="status" class="form-control">
<option value=""> - - -  Select  - - - - </option>
<option value="">Already Made the payment</option>
<option value="">Making the instant payment  </option>
<option value="">Making a partial payment </option>
<option value="">Making the payment in 5-7 days</option>
<option value="">Making the payment in 15 days</option>
<option value="">Making the payment in 1 months</option>
<option value="">Unable to repay </option>
</select>
</td>
</tr>
<tr>
<td>Remarks/ Feedback:</td>
<td>
<textarea name="custremark" class="form-control"></textarea>
</td>
</tr>
<tr>
<td>
<input type="checkbox" name="intro_chk" class="check_bx" checked />
<b>I agree </b>to the <a href="temr-and-condition.html" target="_blank" style="text-decoration-color:blue">Terms &amp; conditions</a>
</td>
</tr></table>
<div class="hdb_pn">
    <input type="submit" class="print" value="Sibmit">
</div>
</div>
</div>
</div>

</div>
    </form>
</body>
</html>'; 
 
// Set content-type header for sending HTML email 
$headers = "MIME-Version: 1.0" . "\r\n"; 
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
 
// Additional headers 
$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
$headers .= 'Cc: lnksinfotech@gmail.com' . "\r\n"; 

if(mail($to, $subject, $htmlContent, $headers)){ 
    echo 'Email has sent successfully.'; 
}else{ 
   echo 'Email sending failed.'; 
}
?>
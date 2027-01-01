<?php

$cust_name= "Yes Bank";
		$initate_date="2026-01-25";
		$awb_no="AWB2026YBL4589";
		$pickupref="12345";
		$customer_call_id="CALLID123456";
		$assettype="Desktop";
		$currstatus="Delivered";
		$movement_type="Type";

		$movement_category="Category";
		$customer_name="Yes Bank";
		$inititated_by="Sachin C";
		$initiated_email_id="sachin@gmail.com";
		$pickup_from_branch_code="1234";
		$pickup_from_branch_name="Kamothe";
		$pickup_from_branch_address="Sector 7, Kamothe, Navi Mumbai";
		$pickup_from_branch_contact="9870944865";
		$from_branch_gstno="GSTIN123456";
		$from_branch_city="Vashi";
		$from_branch_state="Maharashtra";
		$from_branch_pincode="410209";
		$from_branch_zone="West";
		$from_location_type="Location";
		$to_branch_code="5689";
		$to_branch_name="Pune";
		$to_branch_delivery_address="Tilak Road, Pune";
		$to_branch_contact_details="9136826867";
		$to_branch_gst_no="GSTIN58956";
		$to_branch_city="Pune";
		$to_branch_state="Maharashtra";
		$to_branch_pincode="414305";
		$to_branch_zone="West";
		$to_location_type="Urban";
		$assets_type="Desktop";
		$sub_asset_type="CPU, Monitor";
		$asset_qty="2";
		$asset_sr_no="SR4568";

		$contact_person_name="Sachin Chaudhari";
		$contact_details="8596254678";

		$contact_person_name_to="Shubhnagi C";
		$contact_details_to="9702802202";

		$pickup_vendor_name="DTDC Courier";
		$dispatched_through_vendor="Mahesh";
		$dispatched_through_vendor_fwd_awb_no="FRD458";
		$dispatched_date="2026-02-04";
		$delivered_by_vendor="Maruti Courier";
		$current_status="Delivered";
		$current_status_date="2026-02-04";

		$pickup_date="2026-01-24";
		
		
// Load dompdf
require_once "dompdf/autoload.inc.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// DOMPDF options
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans'); // supports UTF-8

$dompdf = new Dompdf($options);


// Your HTML content
$html = '
<html>
<head>
<style>
    body { 
        font-family: "DejaVu Sans", sans-serif; 
        font-size: 10px; 
        margin: 0; 
        padding: 0; 
        /* Reduced line-height to prevent vertical stretching */
        line-height: 1.0; 
    }
    table { 
        width: 100%; 
        border-collapse: collapse; 
        table-layout: fixed; 
    }
    td { 
        padding: 1px 2px; 
        vertical-align: middle; /* Changed from top for better centering in small cells */
        border: 1px solid #000;
        word-wrap: break-word;
    }
    .header-bg { 
        background-color: #00B0F0; 
        color: #ffffff; 
        font-weight: bold; 
    }
     .small-cell {
        height: 12px;
        font-size: 8px;
    }
</style>
</head>
<body>


<table border="1" cellspacing="0" cellpadding="2" width="690px">
<tr>
<td style="background-color:#00B0F0;color:#fff;width:30%;font-size:12px;text-align:center;font-weight:600;">ORIGIN</td>
<td colspan="2" rowspan="4" style="width:30%;"><br>
<img src="https://linkstechnologies.in/eagleworld/logo.png" width="120" height="60" align="center"> <br>
<span style="font-size:10px;">B-31, Giriraj Ind. Estate, Mahakali caves rd, Andheri (E), Mumbai93. <br>
helpdesk@eagleworldexpress.com &nbsp;&nbsp; www.eagleworldexpress.com </span>
</td>
<td style="background-color:#00B0F0;color:#fff;width:30%;font-size:12px;text-align:center;font-weight:600;">AIRWAY BILL NO</td>
</tr>

<tr>
<td style="font-size:12px;text-align:center;">'.$pickup_from_branch_name.'</td>
<td> <span style="font-size:19px;font-weight:600;text-align:center;">&nbsp;&nbsp;'.$awb_no.'</span></td>
</tr>

<tr>
<td style="background-color:#00B0F0;color:#fff;font-size:12px;text-align:center;font-weight:600;">DESTINATION</td>
<td style="background-color:#00B0F0;color:#fff;font-size:12px;text-align:center;font-weight:600;">DATE</td>
</tr>

<tr>
<td style="font-size:12px;text-align:center;">'.$to_branch_name.'</td>
<td style="font-size:12px;">'.date('d-m-Y', strtotime($pickup_date)).'</td>
</tr>

<tr>
<td style="background-color:#00B0F0;color:#fff;font-size:12px;text-align:center;font-weight:600;" colspan="2">CONSIGNOR</td>
<td style="background-color:#00B0F0;color:#fff;font-size:12px;text-align:center;font-weight:600;" colspan="2">CONSIGNEE</td>
</tr>

<tr>
<td colspan="2" style="font-size:12px;">
Call ID- '.$customer_call_id.' <br>
BR Code- '.$pickup_from_branch_code.' <br>
'.$customer_name.'<br>
'.$pickup_from_branch_address.' </td>
<td colspan="2" style="font-size:12px;">BR Code- '.$to_branch_code.' <br>
'.$customer_name.' <br>
'.$to_branch_delivery_address.' <br>
'.$contact_person_name.'&nbsp;'.$contact_details.'</td>
</tr>

</table>

<table border="1" cellspacing="0" cellpadding="0" width="690px" style="border-top:none;">
<tr>
<td style="background-color:#00B0F0;color:#fff;width:15%;font-size:10px;text-align:center;font-weight:600;">Asset Type</td>
<td style="background-color:#00B0F0;color:#fff;width:10%;font-size:10px;text-align:center;font-weight:600;">PCS </td>
<td style="background-color:#00B0F0;color:#fff;width:20%;font-size:10px;text-align:center;font-weight:600;">Assets Serial No.</td>
<td style="background-color:#00B0F0;color:#fff;width:8%;font-size:8px;">By Air <br>BY Surface </td>
<td style="width:5%;">&nbsp;<br>&nbsp;</td>
<td style="background-color:#00B0F0;color:#fff;width:42%;font-size:10px;text-align:center;font-weight:600;">CONDITIONS OF CARRIDGE</td>
</tr>

<tr>
<td style="font-size:10px;">&nbsp;'.$assets_type.'</td>
<td style="font-size:10px;">&nbsp;'.$asset_qty.'</td>
<td colspan="3" style="font-size:10px;">&nbsp;'.$asset_sr_no.'</td>
<td style="font-size:8px;">&nbsp; 1). This is non-negotiable consignment Note,2) Standard Conditions of Carriage
are given on reverse of the shipper’s copy, (3) We carry under the carrier acts</td>
</tr>
</table>

<table border="1" cellspacing="0" cellpadding="0" width="690px">
<tr>
<td rowspan="3" colspan="3" style="font-size:10px;width:30%;vertical-align:top;">&nbsp;
Declaration of the Consignor: <br>
&nbsp;I agree to abide by terms conditions printer overleaf <br><br>
&nbsp;Consignor Name Signature
</td>
<td style="background-color:#00B0F0;color:#fff;font-size:10px;">&nbsp;Charges</td>
<td colspan="2" style="background-color:#00B0F0;color:#fff;font-size:12px;">Amount
Rs. P.</td>
<td style="background-color:#00B0F0;color:#fff;width:18%;font-size:8px;">&nbsp;Declared Value(by
consignor)of this shipment</td>
<td rowspan="5" style="width:30%;font-size:9px;vertical-align:top;">&nbsp;RECEIVED IN GOOD CONDITION <br>
(CONSIGNEE) <br>
NAME <br><br>
STAMP <br>
PHONE No. <br>
DATE TIME SIGNATURE</td>
</tr>

<tr>
    <td class="small-cell" style="font-size:9px;">&nbsp;Service &nbsp;Charges</td>
    <td></td>
    <td></td>
    <td rowspan="4"></td>
</tr>

<tr>
    <td class="small-cell" style="font-size:9px;">&nbsp;Fuel Charges</td>
    <td></td>
    <td></td>
</tr>

<tr>
    <td rowspan="2" style="font-size:10px;width:250px;">&nbsp;RECEIVED BY EAGLE WORLD EXPRESS AND LOGISTICS <br>
		NAME <br>
		DATE  &nbsp;&nbsp;&nbsp; TIME</td>
    <td class="small-cell" style="background-color:#00B0F0;color:#fff;font-size:9px;">&nbsp;AM</td>
    <td class="small-cell" style="background-color:#00B0F0;color:#fff;font-size:9px;">&nbsp;PM</td>
    <td class="small-cell" style="font-size:9px;">&nbsp;GST </td>
    <td></td>
    <td></td>
</tr>

<tr>
    <td class="small-cell">&nbsp;</td>
    <td class="small-cell">&nbsp;</td>
    <td class="small-cell" style="font-size:9px;">&nbsp;Grand Total</td>
    <td></td>
    <td></td>
</tr>
</table>

<br><br>


<table style="margin-top:10px;">
    <tr>
        <td colspan="4" style="font-size:28px; font-weight:600; text-align:center; background:#eee;">'.$awb_no.'</td>
    </tr>
    <tr><td colspan="4" style="padding:2px;">&nbsp;TO</td></tr>
    <tr>
        <td style="font-weight:bold; width:20%;">&nbsp;Person Name</td>
        <td>&nbsp;'.$contact_person_name_to.' '.$contact_details_to.'</td>
        <td style="font-weight:bold; width:15%;">&nbsp;Br Code</td>
        <td>&nbsp;'.$to_branch_code.'</td>
    </tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;Company Name</td>
        <td>&nbsp;Yes Bank</td>
		<td style="font-weight:bold;">&nbsp;Ref No</td>
        <td>&nbsp;EWE022619953</td>
	</tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;Address</td>
        <td colspan="3">&nbsp;'.$to_branch_delivery_address.', '.$to_branch_city.' - '.$to_branch_pincode.'</td>
    </tr>
	<tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;City Pin Code</td>
        <td colspan="3">&nbsp;'.$to_branch_delivery_address.', '.$to_branch_city.' - '.$to_branch_pincode.'</td>
    </tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;Contact No</td>
        <td>&nbsp;Ashok Badola +919958804844</td>
		<td style="font-weight:bold;">&nbsp;Call ID</td>
        <td>&nbsp;RF2683880</td>
	</tr>
	
	<tr>
	<td colspan="4" style="height:50px;">&nbsp;</td>
	</tr>
    <tr><td colspan="4" class="header-bg" style="padding:2px;">&nbsp;FROM</td></tr>
    <tr>
        <td style="font-weight:bold;">&nbsp;From Address</td>
        <td colspan="3">&nbsp;'.$pickup_from_branch_address.'</td>
    </tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;Contact No</td>
        <td>&nbsp;Ashok Badola +919958804844</td>
		<td style="font-weight:bold;">&nbsp;Email ID</td>
        <td>&nbsp;sachin@gmail.com</td>
	</tr>
	<tr>
	<td colspan="4">&nbsp;</td>
	</tr>
	<tr>
        <td style="font-weight:bold;">&nbsp;Contain</td>
        <td>&nbsp;Printer</td>
		<td style="font-weight:bold;">&nbsp;Qty</td>
        <td>&nbsp;2</td>
	</tr>
	
	
	
</table>


<br><br><br><br>


<br><br>
</body>
</html>
';

// Load the HTML content
$dompdf->loadHtml($html);

// Set paper size
$dompdf->setPaper('A4', 'portrait');

// Render HTML as PDF
$dompdf->render();

// Output as PDF binary content
$pdf = $dompdf->output();

// Directory to save PDF
$save_path = "pdfdocuments";
if (!is_dir($save_path)) {
    mkdir($save_path, 0777, true);
}

// File name
$file_name = $save_path . "/".$awb_no.".pdf";

// Save the PDF on the server
file_put_contents($file_name, $pdf);

//echo "PDF saved successfully: " . $file_name;
?>

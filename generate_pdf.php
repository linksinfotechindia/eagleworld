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
    /* Global resets for PDF */
    body { 
        font-family: "DejaVu Sans", sans-serif; 
        font-size: 10px; 
        margin: 0; 
        padding: 0; 
        line-height: 1.1; 
    }
    table { 
        width: 100%; 
        border-collapse: collapse; 
        margin-bottom: 5px; 
    }
    td { 
        padding: 2px 4px; /* Reduced padding to minimize height */
        vertical-align: top;
        border: 1px solid #000;
    }
    .header-bg { 
        background-color: #4169E1; 
        color: #ffffff; 
        font-weight: bold; 
    }
    h3 { 
        margin: 5px 0; 
        padding: 0; 
    }
    .no-border { border: none; }
</style>
</head>
<body>

<table cellspacing="0">
    <tr>
        <td class="header-bg" style="width:30%; font-size:11px;">ORIGIN</td>
        <td colspan="2" rowspan="4" style="width:40%; text-align:center;">
            <img src="https://linkstechnologies.in/eagleworld/logo.png" width="100" height="50"><br>
            <span style="font-size:8px;">B-31, Giriraj Ind. Estate, Mahakali caves rd, Mumbai 93.<br>
            helpdesk@eagleworldexpress.com | www.eagleworldexpress.com</span>
        </td>
        <td class="header-bg" style="width:30%; font-size:11px;">AIRWAY BILL NO</td>
    </tr>
    <tr>
        <td style="font-size:11px;">'.$pickup_from_branch_name.'</td>
        <td style="font-size:18px; font-weight:bold;">'.$awb_no.'</td>
    </tr>
    <tr>
        <td class="header-bg">DESTINATION</td>
        <td class="header-bg">DATE</td>
    </tr>
    <tr>
        <td style="font-size:11px;">'.$to_branch_name.'</td>
        <td style="font-size:11px;">'.date('d-m-Y', strtotime($pickup_date)).'</td>
    </tr>
    <tr>
        <td colspan="2" class="header-bg">CONSIGNOR</td>
        <td colspan="2" class="header-bg">CONSIGNEE</td>
    </tr>
    <tr>
        <td colspan="2">
            <b>Call ID:</b> '.$customer_call_id.' | <b>BR:</b> '.$pickup_from_branch_code.'<br>
            '.$customer_name.'<br>
            '.$pickup_from_branch_address.'
        </td>
        <td colspan="2">
            <b>BR Code:</b> '.$to_branch_code.'<br>
            '.$customer_name.'<br>
            '.$to_branch_delivery_address.'<br>
            '.$contact_person_name.' '.$contact_details.'
        </td>
    </tr>
</table>

<table cellspacing="0">
    <tr class="header-bg">
        <td style="width:15%;">Asset Type</td>
        <td style="width:10%;">PCS</td>
        <td style="width:25%;">Assets Serial No.</td>
        <td style="width:10%; font-size:8px;">Mode</td>
        <td style="width:40%;">CONDITIONS OF CARRIAGE</td>
    </tr>
    <tr>
        <td>'.$assets_type.'</td>
        <td>'.$asset_qty.'</td>
        <td>'.$asset_sr_no.'</td>
        <td style="font-size:8px;">By Air/Surface</td>
        <td style="font-size:8px;">1) Non-negotiable 2) Standard conditions on reverse 3) Carrier acts applied.</td>
    </tr>
</table>

<table cellspacing="0">
    <tr>
        <td rowspan="3" colspan="2" style="width:35%;">
            <b>Declaration:</b> I agree to terms overleaf.<br><br><br>
            _________________________<br>Consignor Signature
        </td>
        <td class="header-bg">Charges</td>
        <td class="header-bg">Amt (Rs)</td>
        <td class="header-bg">Declared Value</td>
        <td rowspan="5" style="width:30%;">
            <b>RECEIVED IN GOOD CONDITION</b><br>
            NAME:<br>STAMP:<br>PHONE:<br>DATE/TIME:<br>SIGN:
        </td>
    </tr>
    <tr>
        <td>Service</td>
        <td></td>
        <td rowspan="4" style="text-align:center; vertical-align:middle;">'.$declared_value.'</td>
    </tr>
    <tr>
        <td>Fuel</td>
        <td></td>
    </tr>
    <tr>
        <td rowspan="2" style="font-size:8px;">
            RECEIVED BY EAGLE WORLD<br>NAME:<br>DATE/TIME:
        </td>
        <td class="header-bg">GST</td>
        <td></td>
    </tr>
    <tr>
        <td class="header-bg">Total</td>
        <td></td>
    </tr>
</table>

<table style="margin-top:10px;">
    <tr>
        <td colspan="4" style="font-size:22px; font-weight:bold; text-align:center; background:#eee;">'.$awb_no.'</td>
    </tr>
    <tr><td colspan="4" class="header-bg" style="padding:2px;">TO</td></tr>
    <tr>
        <td style="font-weight:bold; width:20%;">Person</td>
        <td>'.$contact_person_name_to.' '.$contact_details_to.'</td>
        <td style="font-weight:bold; width:15%;">Br Code</td>
        <td>'.$to_branch_code.'</td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Address</td>
        <td colspan="3">'.$to_branch_delivery_address.', '.$to_branch_city.' - '.$to_branch_pincode.'</td>
    </tr>
    <tr><td colspan="4" class="header-bg" style="padding:2px;">FROM</td></tr>
    <tr>
        <td style="font-weight:bold;">Address</td>
        <td colspan="3">'.$pickup_from_branch_address.'</td>
    </tr>
</table>

<div style="text-align:center; margin-top:10px;">
    <h3 style="text-decoration:underline;">TO WHOMSOEVER IT MAY CONCERN</h3>
</div>
<p style="font-size:9px; margin:5px 0;">
    We declare that equipment from Yes Bank Pvt Ltd is for internal use and not for re-sale. 
    Value for transportation: 35,000/- | Ref: '.$pickupref.'
</p>

<table cellspacing="0">
    <tr class="header-bg"><td colspan="2">Locations</td></tr>
    <tr>
        <td><b>Pickup:</b> '.$customer_name.'<br>GST: '.$from_branch_gstno.'</td>
        <td><b>Delivery:</b> '.$customer_name.'<br>GST: '.$to_branch_gst_no.'</td>
    </tr>
</table>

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

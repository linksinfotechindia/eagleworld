<?php
include "db/mysql.php";
include "adminprotect.php";

$awb_no = $_GET['awbno'];
 $sqldealer = "select * from tbl_movement_details where awb_no='".$awb_no."' ";
		 $resdealer = mysqli_query($conn,$sqldealer);
		 while($row=mysqli_fetch_array($resdealer))
		 {
		$cust_name= getcustomername($conn,$row['customer_id']);
		$initate_date=$row['initate_date'];
		$awb_no=$row['awb_no'];
		$pickupref=$row['pickup_id_ref_no'];
		$customer_call_id=$row['customer_call_id'];
		$assettype=$row['assets_type'];
		$currstatus=$row['current_status'];
		$movement_type=$row['movement_type'];

		$movement_category=$row['movement_category'];
		$location_f_and_t=$row['location_f_and_t'];
		$customer_id=$row['customer_id'];
		
		$customer_name=$row['customer_name'];
		$inititated_by=$row['inititated_by'];
		$initiated_email_id=$row['initiated_email_id'];
		$pickup_from_branch_code=$row['pickup_from_branch_code'];
		$pickup_from_branch_name=$row['pickup_from_branch_name'];
		$pickup_from_branch_address=$row['pickup_from_branch_address'];
		$pickup_from_branch_contact=$row['pickup_from_branch_contact'];
		$from_branch_gstno=$row['from_branch_gstno'];
		$from_branch_city=$row['from_branch_city'];
		$from_branch_state=$row['from_branch_state'];
		$from_branch_pincode=$row['from_branch_pincode'];
		$from_branch_zone=$row['from_branch_zone'];
		$from_location_type=$row['from_location_type'];
		$to_branch_code=$row['to_branch_code'];
		$to_branch_name=$row['to_branch_name'];
		$to_branch_delivery_address=$row['to_branch_delivery_address'];
		$to_branch_contact_details=$row['to_branch_contact_details'];
		$to_branch_gst_no=$row['to_branch_gst_no'];
		$to_branch_city=$row['to_branch_city'];
		$to_branch_state=$row['to_branch_state'];
		$to_branch_pincode=$row['to_branch_pincode'];
		$to_branch_zone=$row['to_branch_zone'];
		$to_location_type=$row['to_location_type'];
		$assets_type=$row['assets_type'];
		$sub_asset_type=$row['sub_asset_type'];
		$asset_qty=$row['asset_qty'];
		$asset_sr_no=$row['asset_sr_no'];

		$contact_person_name=$row['contact_person_name'];
		$contact_details=$row['contact_details'];

		$contact_person_name_to=$row['contact_person_name_to'];
		$contact_details_to=$row['contact_details_to'];

		$pickup_confirmation_date_user=$row['pickup_confirmation_date_user'];

		$pickup_vendor_name=$row['pickup_vendor_name'];
		$dispatched_through_vendor=$row['dispatched_through_vendor'];
		$dispatched_through_vendor_fwd_awb_no=$row['dispatched_through_vendor_fwd_awb_no'];
		$dispatched_date=$row['dispatched_date'];
		$delivered_by_vendor=$row['delivered_by_vendor'];
		$current_status=$row['current_status'];
		$current_status_date=$row['current_status_date'];

		$pickup_date=$row['pickup_date'];
		$awb_date=$row['awb_date'];

		}
		
?>

<html>
<head>
<title>Docket</title>
<style>
body {
    font-family: Verdana, Geneva, sans-serif;
}

td {
  font-size: 13px; 
}

.awb-center {
    height: 100%;
    width: 100%;
    display: table;
}

.awb-center-inner {
    display: table-cell;
    vertical-align: middle;
    text-align: center;
    font-size: 28px;
    font-weight: 800;
		padding-top:20px;
}


@media print {
    .page-break {
        page-break-before: always;
        break-before: page;
    }
}


.awb-number {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 4px;
}

#awbBarcode {
    display: block;
    margin: 0 auto;
    max-width: 95%;
    height: 45px;
}
</style>

<style>
       
	   
.label-container {
    width: 900px;
    border: 1px solid #000;
    display: flex;
    box-sizing: border-box;
    align-items: stretch;
}

.main-content {
    width:800px;
}

.vertical-text-container {
    width: 120px !important;
    min-width: 120px !important;
    flex: 0 0 120px !important;
    border-left: 1px solid #000;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.vertical-barcode-wrap {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
}

	   
	   
	   
	   
	   
	   
	   
	   /*
        .label-container {
            width: 900px;
            border: 1px solid #000;
            display: flex;
        }
        .main-content {
            /*flex: 1; */
            border-right: 0px solid #000;
			width:1000px;
        }
        .vertical-text-container {
            width: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-left: 1px solid #000;
        }
		
		*/
		
        .vertical-text {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            font-size: 34px;
            font-weight: bold;
            letter-spacing: 2px;
        }
		
        table {
           border-collapse: collapse;
          
        }
		
        .table-two td {
            border: 1px dashed #999;
            padding: 4px 8px;
            vertical-align: top;
            font-size: 18px;
        }
		
        .section-header {
            font-weight: bold;
            font-size: 18px;
            padding: 5px;
            border: none;
        }
        .label-cell {
            font-weight: bold;
            text-align: left;
            width: 130px;
            border-left: none;
        }
        .value-cell {
            font-weight: bold;
            border-right: none;
        }
        .inner-label {
            font-weight: bold;
        }
        .solid-border-bottom {
            border-bottom: 2px solid #000 !important;
        }
        .no-border-top { border-top: none; }
        .no-border-bottom { border-bottom: none; }
        .no-border-left { border-left: none; }
        .no-border-right { border-right: none; }
        
        .to-section {
            border-bottom: 2px solid #000;
        }
        .spacer {
            height: 60px;
            border: none;
        }
        .from-header {
            padding-top: 20px;
        }
		
		
		
		
		  .logo {
        text-align: center;
        margin-bottom: 20px;
    }

    .title {
        text-align: center;
        font-weight: bold;
        text-decoration: underline;
        margin: 20px 0;
    }

    p {
        font-size: 15px;
        line-height: 1.6;
    }

    .info {
        margin-top: 20px;
        font-size: 15px;
    }

    .section-title {
        margin-top: 20px;
        font-weight: bold;
        font-size: 15px;
    }

    .declaration table {
        width: 80%;
        border-collapse: collapse;
        margin-top: 5px;
        font-size: 15px;
    }

    .declaration th {
        background: #8fa1b3;
        color: #000;
        padding: 5px;
        border: 1px solid #000;
        text-align: center;
    }

    .declaration td {
        border: 1px solid #000;
        padding: 10px;
        vertical-align: top;
    }

    .footer {
        margin-top: 40px;
        font-size: 15px;
    }
		
    </style>

<style>
/* Right-side vertical AWB barcode + number - layout matching docket strip */


/*
.vertical-text-container {
    width: 120px !important;
    min-width: 120px !important;
    flex: 0 0 50px !important;
    border-left: 1px solid #000;
    display: flex !important;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    overflow: hidden !important;
    box-sizing: border-box;
}

.vertical-barcode-wrap {
    width: 100%;
    height: 100%;
    min-height: 365px;
    display: flex;
    flex-direction: column;
    align-items: center;
    overflow: hidden;
    box-sizing: border-box;
}
*/

.vertical-barcode-area {
    position: relative;
    width: 50px;
    height: 255px;
    min-height: 255px;
    overflow: hidden;
    flex: 0 0 255px;
}

#awbBarcodeVertical {
    position: absolute;
    left: 50%;
    top: 50%;
    width: 245px !important;
    height: 42px !important;
    transform: translate(-50%, -50%) rotate(90deg);
    transform-origin: center center;
    display: block;
}

.vertical-awb-number-area {
    position: relative;
    width: 90px;
    flex: 1 1 auto;
    min-height: 530px;
    overflow: hidden;
}

.vertical-text-container .vertical-text {
    position: absolute !important;
    left: 24%;
    top: 26%;
    writing-mode: horizontal-tb !important;
    transform: translate(-50%, -50%) rotate(-90deg) !important;
    transform-origin: center center;
    font-size: 25px !important;
    font-weight: 800;
    letter-spacing: 1px !important;
    line-height: 1;
    white-space: nowrap;
}

.vertical-text-container .vertical-barcode {
    position: absolute !important;
    left: 40%;
    top: 45%;
    writing-mode: horizontal-tb !important;
    transform: translate(-50%, -50%) rotate(-90deg) !important;
    transform-origin: center center;
    font-size: 25px !important;
    font-weight: 800;
    letter-spacing: 1px !important;
    line-height: 1;
    white-space: nowrap;
}



@media print {
    .vertical-text-container {
        width: 80px !important;
        min-width: 80px !important;
        flex-basis: 50px !important;
        overflow: hidden !important;
    }

    #awbBarcodeVertical {
        width: 245px !important;
        height: 42px !important;
    }
}
</style>

<style>
/* A4 portrait: first page holds BOTH docket and delivery label. */
:root { color-scheme: light; }
html, body { background: #fff; }
body { margin: 8px; }
.print-first-page { width: 900px; }
.declaration-sheet { width: 900px; padding: 30px; box-sizing: border-box; }
@page { size: A4 portrait; margin: 10mm; }
@media print {
  html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }
  *, *::before, *::after { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  table { border-collapse: collapse !important; }
  tr, td, th { break-inside: avoid; page-break-inside: avoid; }
  /* Fit both 900px-wide sections within the 190mm printable width.
     0.77 x 900 = 693px, leaving symmetric margins. */
  .print-first-page { width: 900px !important; zoom: .77 !important;
    margin: 0 auto !important; padding: 0 !important;
    break-after: page !important; page-break-after: always !important; }
  .docket-sheet { width: 900px !important; zoom: 1 !important; margin: 0 !important;
    break-after: auto !important; page-break-after: auto !important; }
  .docket-sheet > table { width: 900px !important; max-width: 900px !important; }
  .label-container { width: 900px !important; zoom: 1 !important; margin: 12px 0 0 !important;
    break-before: auto !important; page-break-before: auto !important;
    break-after: auto !important; page-break-after: auto !important; }
  .main-content { width: 780px !important; flex: 0 0 780px !important; }
  .vertical-text-container { width: 120px !important; min-width: 120px !important; flex: 0 0 120px !important; }
  .print-first-page > br { display: none !important; }
  .print-first-page .spacer { height: 22px !important; }
  .print-first-page .from-header { padding-top: 6px !important; }
  .print-first-page .table-two td { padding: 3px 6px !important; }
  .declaration-sheet { box-sizing: border-box !important; width: 100% !important;
    max-width: 190mm !important; padding: 0 !important; margin: 0 auto !important;
    break-before: auto !important; page-break-before: auto !important; }
  .declaration-sheet .page { break-before: auto !important; page-break-before: auto !important; }
  .declaration-sheet .declaration { width: 100% !important; table-layout: fixed; }
  .declaration-sheet .declaration td { overflow-wrap: anywhere; padding: 7px !important; }
  .declaration-sheet .logo { margin-bottom: 10px !important; }
  .declaration-sheet .title { margin: 10px 0 !important; }
  .declaration-sheet p { margin: 8px 0 !important; line-height: 1.35 !important; }
  .declaration-sheet .info { margin-top: 10px !important; }
  .declaration-sheet .section-title { margin-top: 12px !important; }
  .declaration-sheet .footer { margin-top: 15px !important; break-inside: avoid !important; page-break-inside: avoid !important; }
  #awbBarcode, #awbBarcodeVertical { overflow: visible; }
  body > br { display: none !important; }
}
</style>
<style>
/* Consistent cyan grid for the FIRST docket section (both joined tables).
   The delivery label and declaration retain their original borders. */
.docket-sheet > table {
    border-collapse: collapse !important;
    border-color: #00B0F0 !important;
    border-style: solid !important;
    border-width: 1px !important;
}
.docket-sheet > table > tbody > tr > td,
.docket-sheet > table > tbody > tr > th,
.docket-sheet > table > tr > td,
.docket-sheet > table > tr > th {
    border: 1px solid #00B0F0 !important;
}
/* Keep the embedded company details table borderless. */
.docket-sheet > table table,
.docket-sheet > table table td,
.docket-sheet > table table th {
    border: 0 !important;
}
/* The two main docket tables touch as a single continuous cyan grid. */
.docket-sheet > table:first-child { border-bottom: 0 !important; }
.docket-sheet > table:nth-child(2) { border-top: 0 !important; }
.docket-sheet > table:first-child > tbody > tr:last-child > td,
.docket-sheet > table:first-child > tr:last-child > td { border-bottom-color: #00B0F0 !important; }
@media print {
    .docket-sheet > table,
    .docket-sheet > table > tbody > tr > td,
    .docket-sheet > table > tbody > tr > th,
    .docket-sheet > table > tr > td,
    .docket-sheet > table > tr > th {
        border-color: #00B0F0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>
<style>
/* Requested single-docket refinements; scope to the first docket only. */
.docket-sheet .awb-barcode-cell { border-bottom: 0 !important; }
.docket-sheet > table:first-child > tbody > tr:nth-child(2) > td:last-child,
.docket-sheet > table:first-child > tr:nth-child(2) > td:last-child {
  border-bottom: 0 !important; /* No horizontal rule directly beneath AWB barcode */
}
/* Bigger text throughout the main docket without changing the delivery label. */
.docket-sheet > table { font-size: 16px !important; }
.docket-sheet > table > tbody > tr > td,
.docket-sheet > table > tr > td { font-size: 16px !important; line-height: 1.2; }
.docket-sheet > table > tbody > tr > td[style*="font-size:10px"],
.docket-sheet > table > tbody > tr > td[style*="font-size:9px"],
.docket-sheet > table > tbody > tr > td[style*="font-size:6px"] { font-size: 12px !important; }
.docket-sheet > table table td { font-size: 12px !important; }
.docket-sheet .awb-number { font-size: 32px !important; }
/* 100px clear separation on the printed sheet (print zoom is 0.77). */
.print-first-page .label-container { margin-top: 130px !important; }
@media print {
  .print-first-page .label-container { margin-top: 130px !important; }
}
</style>
<!-- JsBarcode - CODE128 barcode generator -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
</head>
<body>
<div class="print-first-page">
<div class="docket-sheet">
<table border="1" cellspacing="0" cellpadding="2" width="900px" style="border-bottom: none;">
<tr>
<td width="35%" height="30px;" colspan="2" style="background-color:#00B0F0;color:#fff;font-weight:600;text-align:center;">ORIGION</td>
<td width="30%" rowspan="5" style="text-align:center;">
<span style="padding-left:100px;"> 022-61271114 </span> <br>
<span style="padding-left:100px;"> 022-61271115 </span> <br>
<img src="logo_1767882893.png" width="150">

<hr style="width:100%;border:0.5 solid #454545;margin:6px 0;">
<table border="0" width="102%" cellspacing="0" cellpadding="0">
<tr>
<td style="font-size:10px;text-align:center;">B-31, Giriraj Ind. Estate,  <br> 
Mahakali caves rd, Andheri (E),Mumbai 93. <br>
helpdesk@eagleworldexpress.com <br> 
www. eagleworldexpress.com</td>
</tr>

<tr>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;text-align:center;height:20px;font-size:13px;">D A T E</td>
</tr>
<tr>
<td style="font-weight:600;text-align:center;height:20px;font-size:13px;"><?php echo date('d-m-Y', strtotime($pickup_confirmation_date_user)); ?></td>
</tr>

</table>
</td>
<td  width="35%" colspan="2" style="background-color:#00B0F0;color:#fff;font-weight:600;text-align:center;">AIRWAY BILL NO</td>
</tr>

<tr>
<td colspan="2" style="text-align:center;"><?php echo $pickup_from_branch_name; ?></td>

<td class="awb-barcode-cell" colspan="2" style="padding:0;border-bottom:none;">
    <div class="awb-center">
        <div class="awb-center-inner">
            <div class="awb-number"><?php echo htmlspecialchars($awb_no); ?></div>
            <svg id="awbBarcode"></svg>
        </div>
    </div>
</td>

</tr>


<tr>
<td colspan="2" height="30px;" style="background-color:#00B0F0;color:#fff;font-weight:600;text-align:center;">DESTINATION</td>
</tr>

<tr>
<td colspan="2" style="text-align:center;"><?php echo $to_branch_name; ?> </td>
</tr>

<tr>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;">
C <br>
O <br>
N <br>
S <br>
I <br>
G <br>
N <br>
O <br>
R
</td>
<td style="vertical-align:top;padding-left:5px;"><strong>Call ID:</strong><?php echo $customer_call_id; ?> <br>
BR Code - <?php echo $pickup_from_branch_code; ?>  <br>
<strong><?php echo $cust_name; ?></strong> <br>
<?php echo $pickup_from_branch_address; ?>
</td>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;">
C <br>
O <br>
N <br>
S <br>
I <br>
G <br>
N <br>
E <br>
E
</td>
<td style="vertical-align:top;padding-left:5px;">
To, BR Code - <?php echo $to_branch_code; ?> <br>
<strong><?php echo $cust_name; ?></strong> <br>
<?php echo $to_branch_delivery_address; ?> <br>
<?php echo $contact_person_name_to; ?> <?php echo $contact_details_to; ?> <br>
</td>
</tr>

</table>


<table border="1" cellspacing="0" cellpadding="2" width="900px" style="border-top: none;">
<tr>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;">Asset Type</td>
<td  colspan="3" style="background-color:#00B0F0;color:#fff;font-weight:600;" nowrap>Sub Asset Type</td>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;">PCS</td>
<td colspan="5" style="background-color:#00B0F0;color:#fff;font-weight:600;">
Assets Serial No.
</td>
<td style="background-color:#00B0F0;color:#fff;font-size:6px;">By Air <br>by Surface</td>
<td style="padding:0;width:30px;"><hr style="
        border: none;
        border-top: 1px solid #000;
        margin: 0;
        width: 100%;
        transform: scaleY(0.5);
        transform-origin: center;
    "></td>

<td style="background-color:#00B0F0;color:#fff;font-weight:600;">CONDITIONS OF CARRIDGE </td>
</tr>
<tr>
<td><?php echo getassetname($conn,$assets_type); ?></td>
<td colspan="3"><?php echo $sub_asset_type; ?></td>
<td><?php echo $asset_qty; ?></td>
<td colspan="7"><?php echo $asset_sr_no; ?></td>
<td style="font-size:9px;color:#00B0F0;">1). This is non-negotiable consignment Note,2) Standard Conditions of Carriage
are given on reverse of the shipper’s copy, (3) We carry under the carrier acts
</td>
</tr>


<tr>
<td colspan="6" rowspan="3" style="vertical-align:top;color:#00B0F0;">Declaration of the Consignor: <br>
I agree to abide by terms conditions printer overleaf <br><br>
<strong>Consignor Name</strong> &nbsp;&nbsp;&nbsp;&nbsp; <strong>Signature</strong> </td>
<td style="background-color:#00B0F0;color:#fff;font-weight:600;">Charges</td>
<td colspan="2" style="background-color:#00B0F0;color:#fff;font-weight:600;">Amount</td>
<td colspan="3" style="font-size:10px;background-color:#00B0F0;color:#fff;">Declared Value(by
consignor)of this shipment</td>
<td rowspan="5" style="vertical-align:top;color:#00B0F0;">
RECEIVED IN GOOD CONDITION (CONSIGNEE)  <br><br><br>
NAME <br><br>
STAMP <br><br>
PHONE No. <br><br>
DATE &nbsp;&nbsp;&nbsp; TIME &nbsp;&nbsp;&nbsp; SIGNATURE
</td>
</tr>

<tr>
<td style="font-size:10px;color:#00B0F0;">Service Charges</td>
<td></td>
<td></td>
<td colspan="3" rowspan="4"></td>

</tr>

<tr>
<td style="font-size:10px;color:#00B0F0;">Fuel Charges</td>
<td></td>
<td></td>
</tr>


<tr style="height:22px;">
<td colspan="4" rowspan="2" style="font-size:10px;vertical-align:top;color:#00B0F0;">
RECEIVED BY EAGLE WORLD EXPRESS AND
LOGISTICS <br><br>
NAME <br><br>
DATE &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; TIME 
</td>
<td style="background-color:#00B0F0;color:#fff;font-size:10px;padding:2px;">AM</td>
<td style="background-color:#00B0F0;color:#fff;font-size:10px;padding:2px;">PM</td>
<td style="font-size:10px;padding:2px;color:#00B0F0;">GST</td>
<td></td>
<td></td>
</tr>

<tr style="height:22px;">
<td></td>
<td></td>
<td style="font-size:10px;padding:2px;color:#00B0F0;">Grand Total</td>
<td></td>
<td></td>
</tr>

</table>

</div>

<br><br>


<div class="label-container">
    <div class="main-content">
        <div class="section-header">TO.</div>
        <table class="to-section table-two">
            <tr>
                <td class="label-cell">Person Name</td>
                <td class="value-cell" colspan="2"><?php echo $contact_person_name_to; ?> &nbsp; <?php echo $contact_details_to; ?></td>
                <td style="width: 80px;"><span class="inner-label">Br Code:</span></td>
                <td class="no-border-right"><strong><?php echo $to_branch_code; ?></strong></td>
            </tr>
            <tr>
                <td class="label-cell">Company Name</td>
                <td class="value-cell" colspan="2"><?php echo $cust_name; ?></td>
                <td><span class="inner-label">Ref No</span></td>
                <td class="no-border-right"><strong><?php echo $pickupref; ?></strong></td>
            </tr>
            <tr>
                <td class="label-cell">Address</td>
                <td class="value-cell" colspan="4"><?php echo $to_branch_delivery_address; ?></td>
            </tr>
            <tr>
                <td class="label-cell">City, Pin Code,</td>
                <td class="value-cell" colspan="2"><?php echo getcityname($conn,$to_branch_city); ?>,&nbsp; <?php echo $to_branch_pincode; ?></td>
                <td colspan="2" class="no-border-right"></td>
            </tr>
            <tr>
                <td class="label-cell no-border-bottom">Contact No.</td>
                <td class="label-cell no-border-bottom" colspan="2"><?php echo $contact_details_to; ?></td>
                <td class="label-cell no-border-bottom"><span class="inner-label">Call ID</span></td>
                <td  class="label-cell no-border-bottom"><strong><?php echo $customer_call_id; ?></strong></td>
            </tr>
        </table>

        <div class="spacer"></div>

        <div class="section-header from-header">From</div>
        <table class="table-two" width="100%">
            <tr>
                <td class="label-cell" style="vertical-align: middle; height: 80px; font-size: 18px;">ADDRESS</td>
                <td class="value-cell no-border-right" colspan="4">
                    <strong><?php echo $customer_name; ?></strong><br>
                    <?php echo $pickup_from_branch_address; ?>
                </td>
            </tr>
            <tr>
                <td class="label-cell">TEL. No.</td>
                <td class="value-cell" colspan="2"><?php echo $contact_person_name; ?> &nbsp; <?php echo $contact_details; ?></td>
                <td><span class="inner-label">Email id.</span></td>
                <td class="no-border-right"></td>
            </tr>
            <tr>
                <td colspan="5" style="height: 10px; border: none; border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
                <td class="label-cell no-border-bottom" style="text-align: center;">Contain</td>
                <td class="value-cell no-border-bottom" colspan="2"><?php echo getassetname($conn,$assets_type); ?></td>
                <td class="no-border-bottom"><span class="inner-label">Qty-</span></td>
                <td class="value-cell no-border-bottom no-border-right"><?php echo $asset_qty; ?></td>
            </tr>
        </table>
    </div>
    
    <div class="vertical-text-container">
        <div class="vertical-barcode-wrap">
           <!-- <div class="vertical-barcode-area">
                <svg id="awbBarcodeVertical"></svg>
            </div>
			-->
            <div class="vertical-awb-number-area">
                <div class="vertical-text"><?php echo htmlspecialchars($awb_no); ?></div>
				
				<div class="vertical-barcode"><svg id="awbBarcodeVertical"></svg></div>
				
            </div>
        </div>
    </div>
</div>
<br><br>


</div><!-- end first printed page -->
<div class="declaration-sheet">
<div class="page page-break">
<?php
$logo = "";

$sql = "SELECT client_logo FROM customer_master where id='".$customer_id."' ";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $logo = $row['client_logo'];
}

// Now $logo contains the value
//echo $logo;
?>

    <div class="logo">
        <!-- Replace with your actual logo -->
        <img src="images/<?php echo $logo; ?>" alt="Client Logo" height="60">
    </div>

    <div class="title">TO WHOMSOEVER IT MAY CONCERN</div>

    <p>Dear Sir / Madam,</p>

    <p>
        We declare that the equipment procured from <?php echo $cust_name; ?> is for our internal use
        and not for re-sale or any other commercial activities. Value for transportation is 35000/-.
    </p>

    <div class="info">
        <strong>Asset type:</strong> <?php echo getassetname($conn,$assets_type); ?><br>
        <strong>Asset Sub type:</strong> <?php echo $sub_asset_type; ?><br>
        <strong>REF No.:</strong> <?php echo $pickupref; ?> <br>
        <strong>Serial Number:</strong> <?php echo $asset_sr_no; ?>
    </div>
	

    <div class="section-title">Pickup location :-</div>
    <table class="declaration" width="90%">
        <tr>
            <th colspan="2"><?php echo $cust_name; ?></th>
        </tr>
        <tr>
            <td width="60%">
                <?php echo $pickup_from_branch_name; ?>, <?php echo $pickup_from_branch_address; ?><br>
                <?php echo getcityname($conn, $from_branch_city); ?> <?php echo getstatename($conn, $from_branch_state); ?> - <?php echo $from_branch_pincode; ?>
			   <br><br>
                GSTIN No:- <?php echo $from_branch_gstno; ?> 
            </td>
			<td style="vertical-align: middle; text-align:center;" width="40%">
               <?php echo $contact_person_name; ?> &nbsp; <?php echo $contact_details; ?> 
            </td>
            
        </tr>
    </table>

    <div class="section-title">Delivery Location :-</div>
    <table class="declaration" width="90%">
        <tr>
            <th colspan="2"><?php echo $cust_name; ?></th>
        </tr>
        <tr>
            <td width="60%">
                <?php echo $to_branch_name?>,<?php echo $to_branch_delivery_address?><br>
                <?php echo getcityname($conn,$to_branch_city); ?>, <?php echo $to_branch_pincode?><br>
                <?php echo getstatename($conn, $to_branch_state); ?><br><br>
                GSTIN No:- <?php echo $to_branch_gst_no?>
            </td>
            <td style="vertical-align: middle; text-align:center;" width="40%">
			<?php echo $contact_person_name_to; ?> &nbsp; <?php echo $contact_details_to; ?> 
            </td>
        </tr>
    </table>
    <div class="footer">
        Thanking You<br>
        <?php echo $cust_name; ?>
    </div>

</div>
</div>


<script>
document.addEventListener("DOMContentLoaded", function () {
    if (typeof JsBarcode !== "undefined" && document.getElementById("awbBarcode")) {
        JsBarcode("#awbBarcode", <?php echo json_encode((string)$awb_no); ?>, {
            format: "CODE128",
            width: 2,
            height: 45,
            displayValue: false,
            margin: 5
        });

        if (document.getElementById("awbBarcodeVertical")) {
            JsBarcode("#awbBarcodeVertical", <?php echo json_encode((string)$awb_no); ?>, {
                format: "CODE128",
                width: 1.35,
                height: 42,
                displayValue: false,
                margin: 1
            });
        }
    }
});
</script>
</body>
</html>
<?php
include "db/mysql.php";
include "adminprotect.php";

$awbNumbers = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['awbno'])) {
    $postedAwb = is_array($_POST['awbno']) ? $_POST['awbno'] : array($_POST['awbno']);

    foreach ($postedAwb as $awbValue) {
        $awbValue = trim((string)$awbValue);
        if ($awbValue !== '') {
            $awbNumbers[] = $awbValue;
        }
    }
} elseif (isset($_GET['awbno'])) {
    $awbValue = trim((string)$_GET['awbno']);
    if ($awbValue !== '') {
        $awbNumbers[] = $awbValue;
    }
}

$awbNumbers = array_values(array_unique($awbNumbers));

if (empty($awbNumbers)) {
    die('No AWB number selected.');
}

$placeholders = implode(',', array_fill(0, count($awbNumbers), '?'));
$sql = "SELECT * FROM tbl_movement_details WHERE awb_no IN (".$placeholders.")";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Docket query preparation failed: '.mysqli_error($conn));
}

$types = str_repeat('s', count($awbNumbers));
$bindParams = array($types);

foreach ($awbNumbers as $key => $awbNumber) {
    $bindParams[] = &$awbNumbers[$key];
}

call_user_func_array(array($stmt, 'bind_param'), $bindParams);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$recordsByAwb = array();
while ($record = mysqli_fetch_assoc($result)) {
    $recordsByAwb[(string)$record['awb_no']] = $record;
}
mysqli_stmt_close($stmt);

$records = array();
foreach ($awbNumbers as $awbNumber) {
    if (isset($recordsByAwb[$awbNumber])) {
        $records[] = $recordsByAwb[$awbNumber];
    }
}

if (empty($records)) {
    die('No matching docket records found.');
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
  font-size: 11px; 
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
    font-size: 26px;
    font-weight: 800;
		padding-top:20px;
}


@media print {
    .page-break {
        page-break-before: always;
        break-before: page;
    }
}

</style>

<style>
       
        .label-container {
            width: 900px;
            border: 1px solid #000;
            display: flex;
        }
        .main-content {
            flex: 1;
            border-right: 0px solid #000;
        }
        .vertical-text-container {
            width: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-left: 1px solid #000;
        }
        .vertical-text {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            font-size: 32px;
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
            font-size: 16px;
        }
		
        .section-header {
            font-weight: bold;
            font-size: 16px;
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
        font-size: 13px;
        line-height: 1.6;
    }

    .info {
        margin-top: 20px;
        font-size: 13px;
    }

    .section-title {
        margin-top: 20px;
        font-weight: bold;
        font-size: 13px;
    }

    .declaration table {
        width: 80%;
        border-collapse: collapse;
        margin-top: 5px;
        font-size: 13px;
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
        font-size: 13px;
    }
		
    </style>
<style>
.print-toolbar {
    width: 900px;
    margin: 0 auto 15px auto;
    text-align: right;
}
.docket-record + .docket-record {
    page-break-before: always;
    break-before: page;
}
@media print {
    .print-toolbar { display: none !important; }
    .docket-record + .docket-record {
        page-break-before: always;
        break-before: page;
    }
}
</style>
<style>
/* CODE128 AWB barcodes, independently rendered for each bulk docket. */
.awb-number { font-size:28px; font-weight:800; margin-bottom:4px; }
.awb-barcode { display:block; margin:0 auto; max-width:95%; height:45px; }
.label-container { box-sizing:border-box; align-items:stretch; }
.main-content { min-width:0; }
.vertical-text-container {
    width:120px; min-width:120px; flex:0 0 120px;
    box-sizing:border-box; overflow:hidden;
}
.vertical-barcode-wrap {
    width:100%; height:100%; display:flex; flex-direction:column;
    align-items:center; justify-content:center; overflow:hidden;
}
.vertical-awb-number-area {
    position:relative; width:100%; min-height:340px; flex:1 1 auto;
}
.vertical-awb-number-area .vertical-text {
    position:absolute; left:20%; top:30%;
    writing-mode:horizontal-tb; transform:translate(-50%,-50%) rotate(-90deg);
    transform-origin:center; font-size:25px; font-weight:800;
    letter-spacing:1px; white-space:nowrap;
}
.vertical-barcode {
    position:absolute; left:60%; top:25%;
    transform:translate(-50%,-50%) rotate(-90deg);
    transform-origin:center; white-space:nowrap;
}
.awb-barcode-vertical { display:block; width:245px; height:42px; }
@media print {
    .awb-barcode, .awb-barcode-vertical { print-color-adjust:exact; -webkit-print-color-adjust:exact; }
}
</style>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
</head>
<body>
<div class="print-toolbar">
    <button type="button" onclick="window.print()">Print / Save PDF</button>
</div>
<?php foreach ($records as $recordIndex => $row) {
    $cust_name = getcustomername($conn, $row['customer_id']);
    $initate_date = $row['initate_date'];
    $awb_no = $row['awb_no'];
    $pickupref = $row['pickup_id_ref_no'];
    $customer_call_id = $row['customer_call_id'];
    $assettype = $row['assets_type'];
    $currstatus = $row['current_status'];
    $movement_type = $row['movement_type'];
    $movement_category = $row['movement_category'];
    $location_f_and_t = $row['location_f_and_t'];
    $customer_id = $row['customer_id'];
    $customer_name = $row['customer_name'];
    $inititated_by = $row['inititated_by'];
    $initiated_email_id = $row['initiated_email_id'];
    $pickup_from_branch_code = $row['pickup_from_branch_code'];
    $pickup_from_branch_name = $row['pickup_from_branch_name'];
    $pickup_from_branch_address = $row['pickup_from_branch_address'];
    $pickup_from_branch_contact = $row['pickup_from_branch_contact'];
    $from_branch_gstno = $row['from_branch_gstno'];
    $from_branch_city = $row['from_branch_city'];
    $from_branch_state = $row['from_branch_state'];
    $from_branch_pincode = $row['from_branch_pincode'];
    $from_branch_zone = $row['from_branch_zone'];
    $from_location_type = $row['from_location_type'];
    $to_branch_code = $row['to_branch_code'];
    $to_branch_name = $row['to_branch_name'];
    $to_branch_delivery_address = $row['to_branch_delivery_address'];
    $to_branch_contact_details = $row['to_branch_contact_details'];
    $to_branch_gst_no = $row['to_branch_gst_no'];
    $to_branch_city = $row['to_branch_city'];
    $to_branch_state = $row['to_branch_state'];
    $to_branch_pincode = $row['to_branch_pincode'];
    $to_branch_zone = $row['to_branch_zone'];
    $to_location_type = $row['to_location_type'];
    $assets_type = $row['assets_type'];
    $sub_asset_type = $row['sub_asset_type'];
    $asset_qty = $row['asset_qty'];
    $asset_sr_no = $row['asset_sr_no'];
    $contact_person_name = $row['contact_person_name'];
    $contact_details = $row['contact_details'];
    $contact_person_name_to = $row['contact_person_name_to'];
    $contact_details_to = $row['contact_details_to'];
    $pickup_confirmation_date_user = $row['pickup_confirmation_date_user'];
    $pickup_vendor_name = $row['pickup_vendor_name'];
    $dispatched_through_vendor = $row['dispatched_through_vendor'];
    $dispatched_through_vendor_fwd_awb_no = $row['dispatched_through_vendor_fwd_awb_no'];
    $dispatched_date = $row['dispatched_date'];
    $delivered_by_vendor = $row['delivered_by_vendor'];
    $current_status = $row['current_status'];
    $current_status_date = $row['current_status_date'];
    $pickup_date = $row['pickup_date'];
    $awb_date = $row['awb_date'];
?>
<div class="docket-record">
<table border="1" cellspacing="0" cellpadding="2" width="900px" style="border-bottom: none;">
<tr>
<td width="35%" height="30px;" colspan="2" style="background-color:#00B0F0;color:#fff;font-weight:600;text-align:center;">ORIGION</td>
<td width="30%" rowspan="5" style="text-align:center;">
<span style="padding-left:160px;"> 022-61271114 </span> <br>
<span style="padding-left:160px;"> 022-61271115 </span> <br>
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

<td colspan="2" style="padding:0;border-bottom:none;">
    <div class="awb-center">
        <div class="awb-center-inner">
            <div class="awb-number"><?php echo htmlspecialchars((string)$awb_no, ENT_QUOTES, 'UTF-8'); ?></div>
            <svg class="awb-barcode" data-awb="<?php echo htmlspecialchars((string)$awb_no, ENT_QUOTES, 'UTF-8'); ?>"></svg>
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
<?php echo $pickup_from_branch_address; ?><br>
<?php echo $contact_person_name; ?> Mob- <?php echo $contact_details; ?> 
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
            <div class="vertical-awb-number-area">
                <div class="vertical-text"><?php echo htmlspecialchars((string)$awb_no, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="vertical-barcode"><svg class="awb-barcode-vertical" data-awb="<?php echo htmlspecialchars((string)$awb_no, ENT_QUOTES, 'UTF-8'); ?>"></svg></div>
            </div>
        </div>
    </div>
</div>
<br><br>


<div style="width:900px;padding:50px;">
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

</div>
<?php } ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof JsBarcode === 'undefined') {
        console.error('JsBarcode library could not be loaded.');
        return;
    }
    document.querySelectorAll('.awb-barcode, .awb-barcode-vertical').forEach(function (svg) {
        var awb = svg.getAttribute('data-awb');
        if (!awb) return;
        var vertical = svg.classList.contains('awb-barcode-vertical');
        try {
            JsBarcode(svg, awb, {
                format: 'CODE128',
                width: vertical ? 1.35 : 2,
                height: vertical ? 42 : 45,
                displayValue: false,
                margin: vertical ? 1 : 5
            });
        } catch (error) {
            console.error('Barcode generation failed for AWB ' + awb, error);
        }
    });
});
</script>
</body>
</html>
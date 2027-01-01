<?php
require 'dompdf/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Recommended options for better font support
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);

// Use DejaVuSans to ensure robust glyph support (bundled with dompdf)
$dompdf = new Dompdf($options);

// Data extracted from your attached PDF (you can replace these variables dynamically)
$airwayBillNo = 'YBL07245918';
$origin = 'B-31, Giriraj Ind. Estate, Mahakali caves rd, Andheri (E), Mumbai-93.';
$helpEmail = 'helpdesk@eagleworldexpress.com';
$website = 'www.eagleworldexpress.com';
$destination = 'UDYOG VIHAR Office, GURUGRAM';
$date = '05-08-2024';

$consignor = [
    'call_id' => 'RF1888306',
    'br_code' => '15',
    'company' => 'Yes Bank Ltd',
    'name' => 'Sumeet Verma',
    'phone' => '919316767833',
    'address' => 'Sco 151-152 Sector 9C Chandigarh 160017'
];

$consignee = [
    'br_code' => '1355',
    'company' => 'Yes Bank Ltd',
    'name' => 'Mahesh Singh',
    'phone' => '8750073575',
    'address' => "Basement, GF +4 Floors, Plot No-444, Udyog Vihar, Phase-5,\nGurugram, Haryana 122008"
];

$asset = [
    'type' => 'Laptop',
    'qty'  => '1',
    'serial' => 'DRHB6Y2',
    'value' => '35000/-'
];

$fromAddress = "Yes Bank Ltd, Sco 151-152 Sector 9C Chandigarh 160017";
$toAddress   = "Yes Bank Ltd, Basement, GF +4 Floors, Plot No-444, Udyog Vihar, Phase-5, Gurugram, Haryana 122008";

$html = <<<HTML
<!doctype html>
<html>
<head>
  <meta charset="utf-8"/>
  <style>
    @page { margin: 20mm 15mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #000; line-height:1.2; }
    .header { display:flex; justify-content:space-between; align-items:flex-start; }
    .company { width:60%; }
    .awb { text-align:right; width:35%; border:1px solid #000; padding:8px; }
    .title { font-weight:bold; font-size:18px; margin-bottom:6px; }
    .sub { font-size:10px; margin-top:4px; color:#333; }
    .two-col { display:flex; gap:12px; margin-top:10px; }
    .panel { border:1px solid #000; padding:8px; flex:1; }
    .panel h4 { margin:0 0 6px 0; font-size:13px; }
    table { width:100%; border-collapse: collapse; margin-top:6px; }
    td, th { vertical-align:top; padding:4px; }
    .small { font-size:11px; }
    .center { text-align:center; }
    .section-title { font-weight:bold; margin-top:10px; margin-bottom:6px; }
    .footer-note { font-size:11px; margin-top:10px; }
    .declaration { border-top:1px dashed #000; padding-top:8px; margin-top:12px; }
    .two-col .left { width:48%; }
    .two-col .right { width:48%; }
    .big-serial { font-weight:bold; font-size:16px; margin-top:8px; }
    .address-block { white-space: pre-wrap; }
  </style>
</head>
<body>
  <div class="header">
    <div class="company">
      <!-- Optional logo -->
      <!-- <img src="images/logo.png" style="height:60px" alt="logo"> -->
      <div class="title">ORIGION</div>
      <div class="small">{$origin}</div>
      <div class="sub">{$helpEmail} &nbsp; {$website}</div>
    </div>
    <div class="awb">
      <div style="font-size:11px;">AIRWAY BILL NO</div>
      <div style="font-size:20px; font-weight:bold; margin-top:6px;">{$airwayBillNo}</div>
      <div class="small" style="margin-top:8px;">DESTINATION &nbsp; DATE</div>
      <div style="margin-top:6px; font-size:12px;">{$destination}<br/>{$date}</div>
    </div>
  </div>

  <div class="two-col" style="margin-top:12px;">
    <div class="panel">
      <h4>CONSIGNOR</h4>
      <table>
        <tr><td class="small">Call ID</td><td class="small">{$consignor['call_id']}</td></tr>
        <tr><td class="small">BR Code</td><td class="small">{$consignor['br_code']}</td></tr>
        <tr><td class="small">Company</td><td class="small">{$consignor['company']}</td></tr>
        <tr><td class="small">Name</td><td class="small">{$consignor['name']} &nbsp; {$consignor['phone']}</td></tr>
        <tr><td class="small">Address</td><td class="small">{$consignor['address']}</td></tr>
      </table>
    </div>

    <div class="panel">
      <h4>CONSIGNEE</h4>
      <table>
        <tr><td class="small">BR Code</td><td class="small">{$consignee['br_code']}</td></tr>
        <tr><td class="small">Company</td><td class="small">{$consignee['company']}</td></tr>
        <tr><td class="small">Name</td><td class="small">{$consignee['name']} &nbsp; {$consignee['phone']}</td></tr>
        <tr><td class="small">Address</td><td class="small address-block">{$consignee['address']}</td></tr>
      </table>
    </div>
  </div>

  <div style="margin-top:10px;">
    <table border="0">
      <tr>
        <td style="width:60%;">
          <div class="section-title">Asset Type PCS Assets Serial No. CONDITIONS OF CARRIAGE</div>
          <div class="small"><strong>{$asset['type']}</strong> &nbsp; {$asset['qty']} &nbsp; {$asset['serial']}</div>
          <div class="declaration small">
            1) This is non-negotiable consignment Note, 2) Standard Conditions of Carriage are given on reverse of the shipper’s copy, (3) We carry under the carrier acts
          </div>
        </td>
        <td style="width:40%; vertical-align:top;">
          <div class="big-serial center">{$airwayBillNo}</div>
          <div style="margin-top:8px;">
            <strong>To</strong><br/>
            Person Name: {$consignee['name']} {$consignee['phone']}<br/>
            Company Name: {$consignee['company']} Ref No EWE07245918<br/>
            <div class="address-block">{$consignee['address']}</div>
          </div>
        </td>
      </tr>
    </table>
  </div>

  <div style="margin-top:10px;">
    <strong>From</strong><br/>
    <div class="address-block">{$fromAddress}</div>
    <div style="margin-top:6px;">TEL. No. {$consignor['name']} {$consignor['phone']}</div>
  </div>

  <div style="margin-top:10px;">
    <strong>Contain</strong> {$asset['type']} Qty {$asset['qty']}
  </div>

  <div class="section-title">TO WHOMSOEVER IT MAY CONCERN</div>
  <div class="small">
    Dear Sir / Madam,<br/><br/>
    We declare that the equipment procured from Yes Bank Pvt Ltd. is for our internal use and not for re-sale or any other commercial activities. Value for transportation is {$asset['value']}<br/><br/>
    Asset type: - {$asset['type']}<br/>
    REF No: EWE07245918<br/>
    Serial Number: {$asset['serial']}<br/><br/>
    <strong>Pickup location:</strong><br/>
    {$fromAddress}<br/>
    GSTIN No: 04AAACY2068DIZO<br/><br/>
    <strong>Delivery Location:</strong><br/>
    {$toAddress}<br/>
    GSTIN No: 06AAACY2068DIZK<br/><br/>
    Contact: {$consignee['name']} {$consignee['phone']}
  </div>

  <div style="margin-top:18px; font-size:10px; color:#444;">
    RECEIVED IN GOOD CONDITION (CONSIGNEE) <br/>
    Name _______ Stamp _______ Phone No. ______ Date ______ Signature ______
  </div>

</body>
</html>
HTML;

// load html
$dompdf->loadHtml($html);

// set paper size and orientation (A4 portrait)
$dompdf->setPaper('A4', 'portrait');

// render and stream to browser (change Attachment => 1 to force download)
$dompdf->render();
$dompdf->stream("{$airwayBillNo}.pdf", ["Attachment" => 0]);
exit;

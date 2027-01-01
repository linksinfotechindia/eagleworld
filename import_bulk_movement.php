<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";
if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}

$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";

if(isset($_POST["submit_file"]))
if(isset($_POST["submit_file"]))
{
    $createtime = date('Y-m-d H:i:s');
    $filename = $_FILES["excel"]["tmp_name"];
    
    if($_FILES["excel"]["size"] > 0)
    {
        $file = fopen($filename, "r");
        $rowCount = 0;
        $errorMessage = "";
        $successCount = 0;

        while (($csv = fgetcsv($file, 10000, ",")) !== FALSE)
        {
            $rowCount++;

            // Skip header row
            if($rowCount == 1) { continue; }

            $initate_date = trim($csv[0]);

            if (!empty($initate_date) && strtotime($initate_date) !== false)
            {
                $initate_date = date('Y-m-d', strtotime($initate_date));
                $initiate_time = mysqli_real_escape_string($conn, trim($csv[1]));
                $awb_no = mysqli_real_escape_string($conn, trim($csv[2]));
                $pickup_id_ref_no = mysqli_real_escape_string($conn, trim($csv[3]));
                $customer_call_id = mysqli_real_escape_string($conn, trim($csv[4]));
                $customer_id = mysqli_real_escape_string($conn, trim($csv[5]));

                // ================= DUPLICATE CHECK =================
                $checkQuery = "SELECT id FROM tbl_movement_details 
                               WHERE awb_no='$awb_no' 
                               OR pickup_id_ref_no='$pickup_id_ref_no'";
                $checkResult = mysqli_query($conn,$checkQuery);

                if(mysqli_num_rows($checkResult) > 0)
                {
                    $errorMessage = "Duplicate entry found for AWB No: ".$awb_no.
                                    " OR Pickup Ref No: ".$pickup_id_ref_no;
                    break;
                }
                // ====================================================

                $customer_name = getcustomername($conn,$customer_id);
                $inititated_by = mysqli_real_escape_string($conn, trim($csv[6]));
                $initiated_email_id = mysqli_real_escape_string($conn, trim($csv[7]));
                $pickup_from_branch_code = mysqli_real_escape_string($conn, trim($csv[8]));
                $to_branch_code = mysqli_real_escape_string($conn, trim($csv[9]));
                $assets_type = mysqli_real_escape_string($conn, trim($csv[10]));
                $sub_asset_type = mysqli_real_escape_string($conn, trim($csv[11]));
                $asset_qty = mysqli_real_escape_string($conn, trim($csv[12]));
                $asset_sr_no = mysqli_real_escape_string($conn, trim($csv[13]));
                $contact_person_name = mysqli_real_escape_string($conn, trim($csv[14]));
                $contact_details = mysqli_real_escape_string($conn, trim($csv[15]));
                $contact_email_id = mysqli_real_escape_string($conn, trim($csv[16]));
                $contact_person_name_to = mysqli_real_escape_string($conn, trim($csv[17]));
                $contact_details_to = mysqli_real_escape_string($conn, trim($csv[18]));
                $contact_email_id_to = mysqli_real_escape_string($conn, trim($csv[19]));
				

                // Fetch Branch Details
                $pickup_from_branch_name = "";
                $pickup_from_branch_address = "";
                $from_branch_city = "";
                $from_branch_state = "";
                $from_grade_name = "";
				$from_pin_code = "";
				$from_gst_no = "";

                $sql = "SELECT * FROM branch_master 
                        WHERE customer_id='$customer_id' 
                        AND branch_code='$pickup_from_branch_code'";
                $result = mysqli_query($conn,$sql);
                if($rsData = mysqli_fetch_array($result)){
                    $pickup_from_branch_name=$rsData["branch_name"];
                    $pickup_from_branch_address=$rsData["branch_address"];
                    $from_branch_city=$rsData["city_id"];
                    $from_branch_state=$rsData["state_id"];
                    $from_grade_name=$rsData["grade_name"];
					$from_pin_code=$rsData["pin_code"];
					$from_gst_no=$rsData["gst_no"];
                } 

                $to_branch_name = "";
                $to_branch_delivery_address = "";
                $to_branch_city = "";
                $to_branch_state = "";
                $to_grade_name = "";
				$to_pin_code = "";
				$to_gst_no = "";
				

                $sql1 = "SELECT * FROM branch_master 
                         WHERE customer_id='$customer_id' 
                         AND branch_code='$to_branch_code'";
                $result1 = mysqli_query($conn,$sql1);
                if($rsData1 = mysqli_fetch_array($result1)){
                    $to_branch_name=$rsData1["branch_name"];
                    $to_branch_delivery_address=$rsData1["branch_address"];
                    $to_branch_city=$rsData1["city_id"];
                    $to_branch_state=$rsData1["state_id"];
                    $to_grade_name=$rsData1["grade_name"];
					$to_pin_code=$rsData1["pin_code"];
					$to_gst_no=$rsData1["gst_no"];
					
					
                }

                // Movement Category
                if($from_branch_city==$to_branch_city) 
                    $movement_category="Within city";
                elseif ($from_branch_state==$to_branch_state) 
                    $movement_category="Within state";
                else 
                    $movement_category="Rest of India";

                $movement_type="Out to Out";
                $location_ft = $from_grade_name." to ".$to_grade_name;

                // INSERT DATA
                $insert = "INSERT INTO tbl_movement_details
                (initate_date,initiate_time,awb_no,pickup_id_ref_no,
                customer_call_id,movement_type,movement_category,
                location_f_and_t,customer_id,customer_name,
                inititated_by,initiated_email_id,
                pickup_from_branch_code,pickup_from_branch_name,
                pickup_from_branch_address,from_branch_city,from_branch_state,from_branch_pincode,from_branch_gstno, 
                to_branch_code,to_branch_name,
                to_branch_delivery_address,to_branch_city,to_branch_state,to_branch_pincode,to_branch_gst_no,
                assets_type,sub_asset_type,asset_qty,
                asset_sr_no,contact_person_name,contact_details,
                contact_email_id,contact_person_name_to,
                contact_details_to,contact_email_id_to,
                current_status,current_status_date,
                added_by_ewel_employee,added_date_time, current_status_order)

                VALUES
                ('$initate_date','$initiate_time','$awb_no','$pickup_id_ref_no',
                '$customer_call_id','$movement_type','$movement_category',
                '$location_ft','$customer_id','$customer_name',
                '$inititated_by','$initiated_email_id',
                '$pickup_from_branch_code','$pickup_from_branch_name',
                '$pickup_from_branch_address','$from_branch_city','$from_branch_state','$from_pin_code','$from_gst_no',
                '$to_branch_code','$to_branch_name',
                '$to_branch_delivery_address','$to_branch_city','$to_branch_state','$to_pin_code','$to_gst_no',
                '$assets_type','$sub_asset_type','$asset_qty',
                '$asset_sr_no','$contact_person_name','$contact_details',
                '$contact_email_id','$contact_person_name_to',
                '$contact_details_to','$contact_email_id_to',
                'Movement Received','$createtime',
                '$employee_id','$createtime', '1')";


                mysqli_query($conn,$insert);
                $successCount++;
            }
        }

        fclose($file);

        // ===== SHOW MESSAGE =====
        if($errorMessage != "")
        {
            echo "<script>alert('$errorMessage'); window.location.href='import_bulk_movement.php';</script>";
            exit;
        }
        else
        {
            echo "<script>alert('Data uploaded successfully. Total Records Inserted: $successCount'); window.location.href='list_movements.php';</script>";
            exit;
        }
    }
}

  

$pageheading = " Import Bulk Movement";
$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";



function writetofile($myFile)
{

        header('HTTP/1.1 200 OK');
        header('Cache-Control: no-cache, must-revalidate');
        header("Pragma: no-cache");
        header("Expires: 0");
        header("Content-type: text/csv");
        header("Content-Disposition: attachment; filename=$myFile");
        readfile($myFile);
        exit;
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
  <title>Upload Bulk Movement</title>
  <!-- Bootstrap core CSS-->
 <?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
  <!-- Navigation-->
 <?php include "leftpanel.php";?>
  <div class="content-wrapper">
    <div class="container-fluid">
      <!-- Breadcrumbs-->
      <?php 
	   $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Import Data";
	  include "adminbreadcrumb.php";?>
      <div class="card mb-3">
      <div class="card-header">
	
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" enctype="multipart/form-data">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Upload Excel File</td>
<td><input type="file" name="excel" class="form-control" required /></td>
</tr>
<tr>
<td colspan="2" style="text-align:center;">Upload .csv file <a href="movement_upload_file.csv">(Click here to view file format)</a></td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="submit_file" value="Submit"/>
</td>
</tr>
</thead>
</table>
</form>
</div>
</div>
</div>
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
</body>
</html>
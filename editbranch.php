<?php include "db/mysql.php";
include "adminprotect.php";
$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";
$itype = isset($_SESSION['itype'])?$_SESSION['itype']:"";
$employee_id = isset($_SESSION['employee_id'])?$_SESSION['employee_id']:"";

if(($itype=='3')||($itype=='5')){
	header("location:index.php");exit;
}
$tblName = "branch_master";
$mode = isset($_REQUEST['m'])?$_REQUEST['m']:"";
$encodeid = isset($_REQUEST['id'])?$_REQUEST['id']:"";
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";

if (isset($_POST['submit'])) {

    $customer_id   = isset($_POST['customer_id']) ? (int) $_POST['customer_id'] : 0;
    $branch_code   = isset($_POST['branch_code']) ? trim($_POST['branch_code']) : '';
    $region        = isset($_POST['region']) ? trim($_POST['region']) : '';
    $branch_name   = isset($_POST['branch_name']) ? trim($_POST['branch_name']) : '';
    $branch_address = isset($_POST['branch_address']) ? trim($_POST['branch_address']) : '';
    $stateid       = isset($_POST['stateid']) ? (int) $_POST['stateid'] : 0;
    $cityid        = isset($_POST['cityid']) ? (int) $_POST['cityid'] : 0;
    $pin_code      = isset($_POST['pin_code']) ? trim($_POST['pin_code']) : '';
    $gst_no        = isset($_POST['gst_no']) ? strtoupper(trim($_POST['gst_no'])) : '';
    $edit_reason   = isset($_POST['edit_reason']) ? trim($_POST['edit_reason']) : '';
	$oda_type      = isset($_POST['oda_type']) ? trim($_POST['oda_type']) : '';
	

    $id = isset($_POST['id']) ? (int) MyDecoder($_POST['id']) : 0;

    $edit_date = date('Y-m-d H:i:s');

    /*
     * Fetch city grade from city_master.
     * Do not accept grade directly from the form because the user
     * could modify a readonly field through browser developer tools.
     */
    $cityStmt = mysqli_prepare(
        $conn,
        "SELECT city_grade 
         FROM city_master 
         WHERE id = ? 
           AND state_id = ? 
           AND isactive = '1'
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cityStmt, "ii", $cityid, $stateid);
    mysqli_stmt_execute($cityStmt);

    $cityResult = mysqli_stmt_get_result($cityStmt);
    $cityData = mysqli_fetch_assoc($cityResult);

    mysqli_stmt_close($cityStmt);

    if (
        $id <= 0 ||
        $customer_id <= 0 ||
        $branch_code === '' ||
        $branch_name === '' ||
        $branch_address === '' ||
        $region === '' ||
        $stateid <= 0 ||
        $cityid <= 0 ||
        $pin_code === '' ||
        $gst_no === '' ||
        $edit_reason === ''
    ) {
        $_SESSION['msg'] = "Please fill all mandatory fields.";
    } elseif (!$cityData) {
        $_SESSION['msg'] = "Selected city does not belong to the selected state.";
    } else {

        $grade_name = trim($cityData['city_grade'] ?? '');

        if ($grade_name === '') {
            $_SESSION['msg'] = "City grade is not configured for the selected city.";
        } else {

            /*
             * Optional duplicate branch-code validation.
             * The same branch code cannot be used for another branch
             * under the same customer.
             */
            $duplicateStmt = mysqli_prepare(
                $conn,
                "SELECT id
                 FROM branch_master
                 WHERE customer_id = ?
                   AND branch_code = ?
                   AND id != ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $duplicateStmt,
                "isi",
                $customer_id,
                $branch_code,
                $id
            );

            mysqli_stmt_execute($duplicateStmt);
            $duplicateResult = mysqli_stmt_get_result($duplicateStmt);
            $duplicateBranch = mysqli_fetch_assoc($duplicateResult);

            mysqli_stmt_close($duplicateStmt);

            if ($duplicateBranch) {
                $_SESSION['msg'] = "This branch code already exists for the selected customer.";
            } else {

                $updateStmt = mysqli_prepare(
                    $conn,
                    "UPDATE branch_master SET
                        customer_id = ?,
                        branch_code = ?,
                        branch_name = ?,
                        branch_address = ?,
                        state_id = ?,
                        city_id = ?,
                        pin_code = ?,
                        gst_no = ?,
                        region = ?,
                        grade_name = ?,
                        oda_type = ?,
                        edit_reason = ?,
                        edit_by = ?,
                        edit_date = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "isssiissssssssi",
                    $customer_id,
                    $branch_code,
                    $branch_name,
                    $branch_address,
                    $stateid,
                    $cityid,
                    $pin_code,
                    $gst_no,
                    $region,
                    $grade_name,
                    $oda_type,
                    $edit_reason,
                    $employee_id,
                    $edit_date,
                    $id
                );

                if (mysqli_stmt_execute($updateStmt)) {
                    mysqli_stmt_close($updateStmt);

                    $_SESSION['msg'] = "Record updated successfully.";

                    header("Location: listbranches.php");
                    exit;
                } else {
                    $_SESSION['msg'] = "Unable to update branch: " . mysqli_stmt_error($updateStmt);
                    mysqli_stmt_close($updateStmt);
                }
            }
        }
    }
}

$pageheading = "Edit Branch";

$action = isset($_REQUEST['action'])?$_REQUEST['action']:"";//exit;
$id = isset($_REQUEST['id'])?MyDecoder($_REQUEST['id']):"";
$selectbr ="select * from branch_master where id ='".$id."'";
$resselbr=mysqli_query($conn,$selectbr);
$rwselbranch=mysqli_fetch_array($resselbr);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <title><?php echo META_TITLE; ?> </title>
 <?php include "adminscripts.php";?>
</head>
<body class="fixed-nav sticky-footer bg-dark" id="page-top">
<?php include "leftpanel.php";?>
  <div class="content-wrapper">
  <div class="container-fluid">
      <?php 
 $mainTitleLink = "index.php";
 $mainTitle = "Home";
 $subTitleLink = "";
 $subTitle = "Edit Branch";

 include "adminbreadcrumb.php";?>
 <div class="card mb-3">
 <div class="card-header">
 <div class="row">
 <div class="col-md-6">
 <i class="fa fa-table"></i> <?php echo $pageheading?>
 </div><div class="col-md-6" style="text-align:right">
 <i class="fa fa-table"></i><a href="addbranch.php"> Add Branch</a> |  <a href="listbranches.php"> List Branches</a> 
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<form action="<?php echo $_SERVER['PHP_SELF'];?>" method = "post" name="add_branch">
<table class="table table-bordered" width="100%" cellspacing="0">
<thead>
<tr>
<td>Customer Name</td>
<td>
<?
$sqlheader = "SELECT * FROM customer_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="customer_id" class="form-control" required>
<option value="">Select Customer</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>" <?php if ($rheader['id']==$rwselbranch['customer_id']){ ?> selected <?php } ?>><?=$rheader['customer_name']?></option>
<?}?>
</select>
</td>
</tr>

<tr>
  <td>Branch Code</td>
  <td><input type="text" name="branch_code" placeholder="Enter Branch Code" value="<?php echo $rwselbranch['branch_code'];?>" class="form-control" required /></td>
</tr>

<tr>
  <td>Branch Name</td>
  <td><input type="text" name="branch_name" placeholder="Enter Branch Name" class="form-control" value="<?php echo $rwselbranch['branch_name'];?>" required /></td>
</tr>


<tr>
  <td>Branch Address</td>
  <td><input type="text" name="branch_address" placeholder="Enter Branch Address" value="<?php echo $rwselbranch['branch_address'];?>" class="form-control" required /></td>
</tr>


<tr>
<td style="width:30%">Select Region</td>
<td>
<select name="region" class="form-control" required>
<option value="">Select Region</option>
<option value="East" <?php if ($rwselbranch['region']=='East'){?> selected <?php }?>>East</option>
<option value="West" <?php if ($rwselbranch['region']=='West'){?> selected <?php }?>>West</option>
<option value="South" <?php if ($rwselbranch['region']=='South'){?> selected <?php }?>>South</option>
<option value="North" <?php if ($rwselbranch['region']=='North'){?> selected <?php }?>>North</option>

</select>
</td>
</tr>


<tr>
<td style="width:30%">Select State</td>
<td>
<?
$sqlheader = "SELECT * FROM state_master WHERE isactive='1'";
$resheader = mysqli_query($conn,$sqlheader);
?>
<select name="stateid" class="form-control" onchange="fetch_select(this.value);" required>
<option value="">Select State</option>
<? while($rheader = mysqli_fetch_array($resheader)){?>
<option value="<?=$rheader['id']?>" <?php if ($rheader['id']==$rwselbranch['state_id']){ ?> selected <?php } ?>><?=$rheader['statename']?></option>
<?}?>
</select>
</td>
</tr>


<tr>
    <td>Select City Name</td>
    <td>
        <select
            id="new_select"
            name="cityid"
            class="form-control"
            onchange="updateCityGrade();"
            required
        >
            <option value="">Select City</option>

            <?php
            $cityStmt = mysqli_prepare(
                $conn,
                "SELECT id, cityname, city_grade
                 FROM city_master
                 WHERE state_id = ?
                   AND isactive = '1'
                 ORDER BY cityname ASC"
            );

            $selectedStateId = (int) $rwselbranch['state_id'];

            mysqli_stmt_bind_param($cityStmt, "i", $selectedStateId);
            mysqli_stmt_execute($cityStmt);

            $cityResult = mysqli_stmt_get_result($cityStmt);

            while ($cityrow = mysqli_fetch_assoc($cityResult)) {
                $selected = (
                    (int) $cityrow['id'] === (int) $rwselbranch['city_id']
                ) ? 'selected' : '';
            ?>
                <option
                    value="<?php echo (int) $cityrow['id']; ?>"
                    data-grade="<?php echo htmlspecialchars(
                        $cityrow['city_grade'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    <?php echo $selected; ?>
                >
                    <?php echo htmlspecialchars(
                        $cityrow['cityname'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </option>
            <?php
            }

            mysqli_stmt_close($cityStmt);
            ?>
        </select>
    </td>
</tr>

<tr>
    <td>Branch Grade</td>
    <td>
        <input
            type="text"
            id="city_grade"
            name="city_grade_display"
            class="form-control"
            value="<?php echo htmlspecialchars(
                $rwselbranch['grade_name'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            ); ?>"
            placeholder="Grade will be selected automatically"
            readonly
        >

        <small class="form-text text-muted">
            Branch grade is automatically taken from the selected city.
        </small>
    </td>
</tr>

<tr>
  <td>Pin Code</td>
  <td><input type="text" name="pin_code" placeholder="Enter Pin Code" value="<?php echo $rwselbranch['pin_code'];?>" class="form-control" required /></td>
</tr>

<tr>
  <td>GST No</td>
  <td><input type="text" name="gst_no" placeholder="Enter GST No" value="<?php echo $rwselbranch['gst_no'];?>" class="form-control" required /></td>
</tr>


<tr>
<td style="width:30%">ODA Type</td>
<td>
<select name="oda_type" class="form-control" required>
<option value="">Select Type</option>
<option value="Y" <?php if ($rwselbranch['oda_type']=='Y'){?> selected <?php }?>>ODA</option>
<option value="N" <?php if ($rwselbranch['oda_type']=='N'){?> selected <?php }?>>Non ODA</option>
</select>
</td>
</tr>


<tr>
<td style="width:30%">Branch Type</td>
<td>
<select name="region" class="form-control" required>
<option value="">Select Branch Type</option>
<option value="Branch" <?php if ($rwselbranch['branch_type']=='Branch'){?> selected <?php }?>>Branch</option>
<option value="Zone" <?php if ($rwselbranch['branch_type']=='Zone'){?> selected <?php }?>>Zone</option>
</select>
</td>
</tr>


<tr>
  <td>Reason to Edit </td>
  <td><input type="text" name="edit_reason" placeholder="Enter Reason" class="form-control" required /></td>
</tr>

<tr>
<td></td>
<td>
<input type="submit" name="submit" value="Submit"/>
<input type="hidden" name="id" value="<?php echo $encodeid;?>"/>
<input type="hidden" name="m" value="<?php echo $mode;?>"/>
</td>

</tr>
</thead>
</table>
</form>

</div>
</div>
<div class="card-footer small text-muted"></div>
</div>
</div>
<?php include "adminfooter.php";?>
<a class="scroll-to-top rounded" href="#page-top">
<i class="fa fa-angle-up"></i>
</a>
<?php include "logoutpopup.php";?>
<?php include "bottomscript.php";?>
</div>
<script type="text/javascript">
function fetch_select(stateId)
{
    $('#new_select').html('<option value="">Loading cities...</option>');
    $('#city_grade').val('');

    if (!stateId) {
        $('#new_select').html('<option value="">Select City</option>');
        return;
    }

    $.ajax({
        type: 'POST',
        url: 'fetch_edit_branch.php',
        data: {
            get_option: stateId
        },
        success: function(response) {
            $('#new_select').html(response);
            updateCityGrade();
        },
        error: function() {
            $('#new_select').html(
                '<option value="">Unable to load cities</option>'
            );

            $('#city_grade').val('');
        }
    });
}

function updateCityGrade()
{
    var selectedOption = $('#new_select option:selected');
    var cityGrade = selectedOption.attr('data-grade') || '';

    $('#city_grade').val(cityGrade);
}

$(document).ready(function() {
    updateCityGrade();
});
</script>
</body>
</html>

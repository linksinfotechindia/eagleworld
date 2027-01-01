<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

include "db/mysql.php";
include "adminprotect.php";

$loginid     = $_SESSION['adminlogin_id'] ?? '';
$itype       = $_SESSION['itype'] ?? '';
$employee_id = $_SESSION['employee_id'] ?? '';

if(($itype == '3') || ($itype == '5'))
{
    header("Location:index.php");
    exit;
}

$tblName = "lp_cartridge_movements";

if(isset($_POST['btnSubmit']))
{
    $hidden_id = intval($_POST['hidden_modal_id']);

    if($hidden_id <= 0)
    {
        die("Invalid Record ID");
    }

    $sql = "SELECT *
            FROM $tblName
            WHERE id='$hidden_id'
            LIMIT 1";

    $res = mysqli_query($conn,$sql);

    if(!$res || mysqli_num_rows($res)==0)
    {
        die("Movement record not found");
    }

    $oldRow = mysqli_fetch_assoc($res);

    $awb_no              = $oldRow['awb_no'];
    $current_status      = $oldRow['movement_status'];
    $current_status_date = $oldRow['current_status_date'];

    $status_remarks = mysqli_real_escape_string(
        $conn,
        trim($_POST['status_remarks'] ?? '')
    );

    $movement_status_data = trim($_POST['movement_status'] ?? '');

    if(empty($movement_status_data))
    {
        die("Please select status");
    }

    $parts = explode('|',$movement_status_data);

    $movement_status_id    = $parts[0] ?? '';
    $movement_status_order = $parts[1] ?? 0;

    if(empty($movement_status_id))
    {
        die("Invalid Status");
    }

    // Fetch status name

    $statusSql = "
        SELECT statusname
        FROM status_master
        WHERE id='$movement_status_id'
        LIMIT 1
    ";

    $statusRes = mysqli_query($conn,$statusSql);

    if(!$statusRes || mysqli_num_rows($statusRes)==0)
    {
        die("Status not found");
    }

    $statusRow = mysqli_fetch_assoc($statusRes);

    $newstatusname = $statusRow['statusname'];

    $vendor_id            = intval($_POST['vendor_id'] ?? 0);
    $forwarding_vendor_id = intval($_POST['forwarding_vendor_id'] ?? 0);

    $forwarding_no = mysqli_real_escape_string(
        $conn,
        trim($_POST['forwarding_no'] ?? '')
    );

    $intransit_vendor_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['intransit_vendor_name'] ?? '')
    );

    $createtime = date('Y-m-d H:i:s');

    // Dynamic Update Fields

    $updateFields = [];

    $updateFields[] = "movement_status='$newstatusname'";
    $updateFields[] = "current_status_order='$movement_status_order'";
    $updateFields[] = "current_status_date='$createtime'";
    $updateFields[] = "remark='$status_remarks'";
    $updateFields[] = "uploaded_by='$employee_id'";

    if(!empty($_POST['vendor_id']))
    {
        $updateFields[] = "pickup_vendor_name='$vendor_id'";
    }

    if(!empty($_POST['pickup_confirmation_date']))
    {
        $date = date('Y-m-d H:i:s',strtotime($_POST['pickup_confirmation_date']));
        $updateFields[] = "pickup_confirmation_date_user='$date'";
        $updateFields[] = "awb_date='$date'";
    }

    if(!empty($_POST['align_date']))
    {
        $date = date('Y-m-d H:i:s',strtotime($_POST['align_date']));
        $updateFields[] = "pickup_vendor_align_date='$date'";
    }

    if(!empty($_POST['pickup_date']))
    {
        $date = date('Y-m-d H:i:s',strtotime($_POST['pickup_date']));
        $updateFields[] = "pickup_date='$date'";
    }

    if(!empty($_POST['forwarding_vendor_id']))
    {
        $updateFields[] = "dispatched_through_vendor='$forwarding_vendor_id'";
    }

    if(!empty($_POST['forwarding_no']))
    {
        $updateFields[] = "dispatched_through_vendor_fwd_awb_no='$forwarding_no'";
    }

    if(!empty($_POST['forwarding_date']))
    {
        $date = date('Y-m-d H:i:s',strtotime($_POST['forwarding_date']));
        $updateFields[] = "dispatched_date='$date'";
    }

    if(!empty($_POST['delivered_date']))
    {
        $date = date('Y-m-d H:i:s',strtotime($_POST['delivered_date']));
        $updateFields[] = "delivered_date='$date'";
        $updateFields[] = "delivered_by_vendor='$intransit_vendor_name'";
    }

    $updateQuery = "
        UPDATE $tblName
        SET ".implode(",",$updateFields)."
        WHERE id='$hidden_id'
    ";

    if(!mysqli_query($conn,$updateQuery))
    {
        die(
            "Update Error : ".
            mysqli_error($conn).
            "<br><br>".$updateQuery
        );
    }

    $trailQuery = "
        INSERT INTO tbl_lp_status_trails
        (
            movement_id,
            awb_no,
            old_status,
            new_status,
            old_status_date,
            remark,
            vendor_id,
            added_by,
            added_date
        )
        VALUES
        (
            '$hidden_id',
            '$awb_no',
            '$current_status',
            '$newstatusname',
            '$current_status_date',
            '$status_remarks',
            '$vendor_id',
            '$employee_id',
            '$createtime'
        )
    ";

    if(!mysqli_query($conn,$trailQuery))
    {
        die(
            "Trail Error : ".
            mysqli_error($conn).
            "<br><br>".$trailQuery
        );
    }

    $_SESSION['msg'] = "Status updated successfully";

    header("Location:list_lp_movements.php");
    exit;
}
?>
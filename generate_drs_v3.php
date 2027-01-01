<?php
/*
===============================================================================
EAGLE WORLD EXPRESS - GENERATE DRS
FILE VERSION: EWEL_DRS_V2_2026_08_12
===============================================================================

THIS PAGE CONTAINS:
1. Movement date selection
2. Bulk From Branch -> To Branch dropdown
3. ADD TO DRS button for every AWB No.
4. Exact DRS columns:
   Sr No.
   AWB Number
   Initiated By
   Call ID
   From Branch Code
   From Branch
   To Branch Code
   To Branch Name
   Asset Type
   Serial Number
   Qty
   Remark
   Make
5. Delivered By dropdown on DRS Entries window
6. Auto generated DRS Number
7. INSERT INTO tbl_drs save code
8. generated_by
9. generated_datetime
10. Printable Eagle World Express DRS
===============================================================================
*/

include "db/mysql.php";
include "adminprotect.php";

// Keep MySQL text returned to AJAX in UTF-8.
if ($conn instanceof mysqli) {
    @mysqli_set_charset($conn, 'utf8mb4');
}

$movementDateColumn = 'initate_date';

/* ---------------------------------------------------------------------------
   HELPERS
--------------------------------------------------------------------------- */

function ewel_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function ewel_get_user()
{
    $keys = array(
        'username',
        'user_name',
        'name',
        'employee_name',
        'login_name',
        'loginid',
        'userid',
        'user_id',
        'employee_id'
    );

    foreach ($keys as $key) {
        if (isset($_SESSION[$key]) && trim((string)$_SESSION[$key]) !== '') {
            return trim((string)$_SESSION[$key]);
        }
    }

    return 'Admin';
}

function ewel_table_exists($conn, $table)
{
    $sql = "
        SELECT COUNT(*) AS total
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $table);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return ((int)$row['total'] > 0);
}

function ewel_column_exists($conn, $table, $column)
{
    $sql = "
        SELECT COUNT(*) AS total
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return ((int)$row['total'] > 0);
}

function ewel_first_column($conn, $table, array $names)
{
    foreach ($names as $name) {
        if (ewel_column_exists($conn, $table, $name)) {
            return $name;
        }
    }

    return '';
}

/*
Convert any of these to YYYY-MM-DD:
2026-08-12
2026-08-12 10:30:00
12-08-2026
12/08/2026
*/
function ewel_normalize_date($value)
{
    $value = trim((string)$value);

    if ($value === '') {
        return '';
    }

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
        if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
    }

    if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $value, $m)) {
        if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
    }

    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $m)) {
        if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
    }

    return '';
}

function ewel_display_date($value)
{
    $value = ewel_normalize_date($value);

    if ($value === '') {
        return '';
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);

    return $date ? $date->format('d-m-Y') : '';
}

function ewel_json($data)
{
    // Always return valid JSON, even when old database text contains
    // malformed/non-UTF8 bytes. Without JSON_INVALID_UTF8_SUBSTITUTE,
    // json_encode() can return false and the browser receives an empty body.
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    $options = JSON_UNESCAPED_UNICODE;

    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $options |= JSON_INVALID_UTF8_SUBSTITUTE;
    }

    $json = json_encode($data, $options);

    if ($json === false) {
        $jsonError = function_exists('json_last_error_msg')
            ? json_last_error_msg()
            : 'Unknown JSON encoding error';

        // Last-resort ASCII-safe response.
        $fallback = array(
            'success' => false,
            'message' => 'Unable to encode movement data as JSON: ' . $jsonError,
            'movements' => array()
        );

        $json = json_encode($fallback);

        if ($json === false) {
            $json = '{"success":false,"message":"Unable to encode server response.","movements":[]}';
        }
    }

    echo $json;
    exit;
}

/* ---------------------------------------------------------------------------
   REQUIRED DRS TABLE
--------------------------------------------------------------------------- */

if (!ewel_table_exists($conn, 'tbl_drs')) {
    die(
        '<div style="font-family:Arial;padding:20px;color:#b91c1c">
            <h3>tbl_drs table not found.</h3>
            <p>Please import the supplied <b>tbl_drs.sql</b> file first.</p>
        </div>'
    );
}

/* ---------------------------------------------------------------------------
   DATE EXPRESSION
   Supports DATE, DATETIME and DD-MM-YYYY varchar values.
--------------------------------------------------------------------------- */

$movementDateExpr = "
CASE
    WHEN TRIM(t.`{$movementDateColumn}`) REGEXP '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
        THEN STR_TO_DATE(TRIM(t.`{$movementDateColumn}`), '%d-%m-%Y')

    WHEN TRIM(t.`{$movementDateColumn}`) REGEXP '^[0-9]{2}/[0-9]{2}/[0-9]{4}$'
        THEN STR_TO_DATE(TRIM(t.`{$movementDateColumn}`), '%d/%m/%Y')

    WHEN TRIM(t.`{$movementDateColumn}`) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
        THEN DATE(t.`{$movementDateColumn}`)

    ELSE NULL
END
";

/* ---------------------------------------------------------------------------
   DETECT COLUMN NAMES FROM YOUR EXISTING MOVEMENT TABLE
--------------------------------------------------------------------------- */

$initiatedByColumn = ewel_first_column(
    $conn,
    'tbl_movement_details',
    array(
        'initiated_by',
        'inititated_by',
        'initiated_by_name',
        'initiatedby'
    )
);

$remarkColumn = ewel_first_column(
    $conn,
    'tbl_movement_details',
    array(
        'remarks',
        'remark',
        'movement_remarks'
    )
);

$makeColumn = ewel_first_column(
    $conn,
    'tbl_movement_details',
    array(
        'make',
        'asset_make',
        'brand',
        'asset_brand'
    )
);

$initiatedByExpr = ($initiatedByColumn !== '')
    ? "COALESCE(t.`{$initiatedByColumn}`, '')"
    : "''";

$remarkExpr = ($remarkColumn !== '')
    ? "COALESCE(t.`{$remarkColumn}`, '')"
    : "''";

$makeExpr = ($makeColumn !== '')
    ? "COALESCE(t.`{$makeColumn}`, '')"
    : "''";

$eligibleStatusSql = "REPLACE(REPLACE(UPPER(TRIM(COALESCE(t.current_status,''))), ' ', ''), '-', '') IN ('REACHATMUMBAI','INTRANSIT','PENDINGFORDISPATCH')";
$customerNameColumn = '';
if (ewel_table_exists($conn, 'customer_master')) {
    $customerNameColumn = ewel_first_column($conn, 'customer_master', array('customer_name','company_name','name','customername'));
}

/* ---------------------------------------------------------------------------
   AJAX: SEARCH MOVEMENTS
--------------------------------------------------------------------------- */
if (isset($_GET['ajax']) && $_GET['ajax'] === 'search_movements') {
    // AJAX must always return clean JSON. Do not allow PHP warnings/notices
    // to corrupt the response and cause a JavaScript JSON parse error.
    ini_set('display_errors', '0');

    $customerId = (int)($_GET['customer_id'] ?? 0);
    $toCode     = trim((string)($_GET['to_branch_code'] ?? ''));
    $awbNo      = trim((string)($_GET['awb_no'] ?? ''));

    if ($awbNo === '' && ($customerId <= 0 || $toCode === '')) {
        ewel_json(array(
            'success' => false,
            'message' => 'Please select Customer Name and enter To Branch Code, or enter an AWB Number.',
            'movements' => array()
        ));
    }

    try {
        $baseSelect = "
            SELECT
                t.id,
                COALESCE(t.awb_no,'') AS awb_no,
                {$initiatedByExpr} AS initiated_by,
                COALESCE(t.customer_call_id,'') AS call_id,
                COALESCE(t.pickup_from_branch_code,'') AS from_branch_code,
                COALESCE(t.pickup_from_branch_name,'') AS from_branch_name,
                COALESCE(t.to_branch_code,'') AS to_branch_code,
                COALESCE(t.to_branch_name,'') AS to_branch_name,
                COALESCE(
                    (
                        SELECT atm.asset_name
                        FROM asset_type_master atm
                        WHERE atm.id = CAST(t.assets_type AS UNSIGNED)
                        LIMIT 1
                    ),
                    CAST(t.assets_type AS CHAR),
                    ''
                ) AS asset_type,
                COALESCE(t.asset_sr_no,'') AS serial_number,
                COALESCE(t.asset_qty,0) AS qty,
                {$remarkExpr} AS remark,
                {$makeExpr} AS make,
                COALESCE(t.current_status,'') AS current_status,
                t.customer_id
            FROM tbl_movement_details t
            LEFT JOIN tbl_drs d ON d.movement_id = t.id
        ";

        if ($awbNo !== '') {
            // AWB search is deliberately independent of Customer/To Branch.
            $sql = $baseSelect . "
                WHERE UPPER(TRIM(COALESCE(t.awb_no,''))) = UPPER(TRIM(?))
                  AND {$eligibleStatusSql}
                  AND d.id IS NULL
                ORDER BY t.id ASC
            ";

            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                throw new Exception('Search query prepare failed: ' . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt, 's', $awbNo);
        } else {
            // Branch codes sometimes contain leading/trailing spaces or vary in case.
            $sql = $baseSelect . "
                WHERE t.customer_id = ?
                  AND UPPER(TRIM(COALESCE(t.to_branch_code,''))) = UPPER(TRIM(?))
                  AND REPLACE(REPLACE(UPPER(TRIM(COALESCE(t.current_status,''))), ' ', ''), '-', '') = 'REACHATMUMBAI'
                  AND d.id IS NULL
                ORDER BY t.id ASC
            ";

            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                throw new Exception('Search query prepare failed: ' . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt, 'is', $customerId, $toCode);
        }

        if (!mysqli_stmt_execute($stmt)) {
            $msg = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception('Search query execution failed: ' . $msg);
        }

        $result = mysqli_stmt_get_result($stmt);
        if ($result === false) {
            $msg = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception('Unable to read search result: ' . $msg);
        }

        $movements = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $movements[] = $row;
        }
        mysqli_stmt_close($stmt);

        ewel_json(array(
            'success' => true,
            'message' => count($movements) > 0 ? count($movements) . ' movement(s) found.' : 'No eligible movements found.',
            'movements' => $movements,
            'search_type' => ($awbNo !== '' ? 'awb' : 'customer_branch')
        ));

    } catch (Throwable $e) {
        ewel_json(array(
            'success' => false,
            'message' => $e->getMessage(),
            'movements' => array()
        ));
    }
}

/* ---------------------------------------------------------------------------
   SAVE DRS
--------------------------------------------------------------------------- */

$errorMessage = '';
$successMessage = '';

$generatedDrsNo = '';
$generatedDate = '';
$generatedDeliveredBy = '';
$generatedRows = array();

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['generate_drs'])
) {

    $selectedDate = date('Y-m-d');
    $deliveredBy  = trim($_POST['delivered_by'] ?? '');

    $selectedIds = (
        isset($_POST['movement_ids']) &&
        is_array($_POST['movement_ids'])
    )
        ? $_POST['movement_ids']
        : array();

    $postedRemarks = (
        isset($_POST['remark']) &&
        is_array($_POST['remark'])
    )
        ? $_POST['remark']
        : array();

    $postedMakes = (
        isset($_POST['make']) &&
        is_array($_POST['make'])
    )
        ? $_POST['make']
        : array();

    if ($deliveredBy === '') {
        $errorMessage = 'Please enter Delivered By.';
    } elseif (count($selectedIds) === 0) {
        $errorMessage = 'Please select at least one AWB number.';
    } else {
        $cleanIds = array();

            foreach ($selectedIds as $selectedId) {
                $selectedId = (int)$selectedId;

                if ($selectedId > 0) {
                    $cleanIds[$selectedId] = $selectedId;
                }
            }

            $cleanIds = array_values($cleanIds);

            if (count($cleanIds) === 0) {

                $errorMessage = 'Please select at least one valid AWB number.';

            } else {

                /*
                ----------------------------------------------------------------
                Validate each selected movement separately.
                This avoids complicated dynamic IN() binding and keeps code easy.
                ----------------------------------------------------------------
                */

                $movementSql = "
                    SELECT
                        t.id,

                        COALESCE(t.awb_no,'') AS awb_no,

                        {$initiatedByExpr} AS initiated_by,

                        COALESCE(t.customer_call_id,'') AS call_id,

                        COALESCE(t.pickup_from_branch_code,'') AS from_branch_code,
                        COALESCE(t.pickup_from_branch_name,'') AS from_branch_name,

                        COALESCE(t.to_branch_code,'') AS to_branch_code,
                        COALESCE(t.to_branch_name,'') AS to_branch_name,

                        COALESCE(
                            (
                                SELECT atm.asset_name
                                FROM asset_type_master atm
                                WHERE atm.id = CAST(t.assets_type AS UNSIGNED)
                                LIMIT 1
                            ),
                            CAST(t.assets_type AS CHAR),
                            ''
                        ) AS asset_type,

                        COALESCE(t.asset_sr_no,'') AS serial_number,
                        COALESCE(t.asset_qty,0) AS qty

                    FROM tbl_movement_details t

                    LEFT JOIN tbl_drs d
                           ON d.movement_id = t.id

                    WHERE t.id = ?
                      AND {$eligibleStatusSql}
                      AND d.id IS NULL

                    LIMIT 1
                ";

                $movementStmt = mysqli_prepare($conn, $movementSql);

                if (!$movementStmt) {

                    $errorMessage = mysqli_error($conn);

                } else {

                    $validMovements = array();

                    foreach ($cleanIds as $movementId) {

                        mysqli_stmt_bind_param($movementStmt, 'i', $movementId);

                        mysqli_stmt_execute($movementStmt);

                        $movementResult = mysqli_stmt_get_result($movementStmt);
                        $movement = mysqli_fetch_assoc($movementResult);

                        if (!$movement) {
                            $validMovements = array();
                            $errorMessage =
                                'One selected movement is invalid or already added to a DRS.';
                            break;
                        }

                        $validMovements[] = $movement;
                    }

                    mysqli_stmt_close($movementStmt);

                    if (
                        $errorMessage === '' &&
                        count($validMovements) === count($cleanIds)
                    ) {

                        $generatedBy = ewel_get_user();
                        $generatedDatetime = date('Y-m-d H:i:s');

                        mysqli_begin_transaction($conn);

                        try {

                            /*
                            ----------------------------------------------------
                            Lock DRS number generation.
                            ----------------------------------------------------
                            */

                            $lockResult = mysqli_query(
                                $conn,
                                "SELECT GET_LOCK('EAGLE_WORLD_DRS_LOCK',10) AS lock_status"
                            );

                            if (!$lockResult) {
                                throw new Exception('Could not lock DRS number.');
                            }

                            $lockRow = mysqli_fetch_assoc($lockResult);

                            if ((int)$lockRow['lock_status'] !== 1) {
                                throw new Exception(
                                    'DRS number generation is busy. Please try again.'
                                );
                            }

                            /*
                            ----------------------------------------------------
                            AUTO GENERATED DRS NUMBER

                            Format:
                            EWE/DRS/MUM/08261001

                            EWE/DRS/MUM/ = fixed prefix
                            0826         = current month + 2 digit year (MMYY)
                            1001         = continuous sequence starting once at 1001

                            IMPORTANT:
                            The sequence DOES NOT reset when the month changes.
                            Only MMYY changes every month.

                            Example:
                            EWE/DRS/MUM/08261001
                            EWE/DRS/MUM/08261002
                            EWE/DRS/MUM/09261003
                            ----------------------------------------------------
                            */

                            $drsPrefix    = 'EWE/DRS/MUM/';
                            $drsMonthYear = date('my');

                            /*
                             * The sequence begins after:
                             * EWE/DRS/MUM/ + MMYY
                             * 12 chars prefix + 4 chars MMYY = 16 chars,
                             * therefore the sequence starts at character 17.
                             *
                             * Only formatted DRS numbers are considered here.
                             * Any old numeric DRS numbers are ignored, so the
                             * first formatted DRS starts from 1001.
                             */
                            $nextResult = mysqli_query(
                                $conn,
                                "
                                SELECT MAX(
                                    CAST(SUBSTRING(drs_no, 17) AS UNSIGNED)
                                ) AS last_sequence
                                FROM tbl_drs
                                WHERE drs_no REGEXP '^EWE/DRS/MUM/[0-9]{8,}$'
                                "
                            );

                            if (!$nextResult) {
                                throw new Exception(
                                    'Unable to generate DRS number: ' .
                                    mysqli_error($conn)
                                );
                            }

                            $nextRow = mysqli_fetch_assoc($nextResult);
                            $lastSequence = (int)($nextRow['last_sequence'] ?? 0);

                            $nextSequence = ($lastSequence >= 1001)
                                ? ($lastSequence + 1)
                                : 1001;

                            $generatedDrsNo =
                                $drsPrefix .
                                $drsMonthYear .
                                str_pad(
                                    (string)$nextSequence,
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                );

                            /*
                            ----------------------------------------------------
                            ACTUAL SAVE CODE
                            ----------------------------------------------------
                            */

                            $insertSql = "
                                INSERT INTO tbl_drs
                                (
                                    drs_no,
                                    drs_date,
                                    movement_id,
                                    awb_no,
                                    initiated_by,
                                    call_id,
                                    from_branch_code,
                                    from_branch_name,
                                    to_branch_code,
                                    to_branch_name,
                                    delivered_by,
                                    asset_type,
                                    serial_number,
                                    qty,
                                    remark,
                                    make,
                                    generated_by,
                                    generated_datetime
                                )
                                VALUES
                                (
                                    ?,?,?,?,?,?,?,?,?,?,
                                    ?,?,?,?,?,?,?,?
                                )
                            ";

                            $insertStmt = mysqli_prepare($conn, $insertSql);

                            if (!$insertStmt) {
                                throw new Exception(mysqli_error($conn));
                            }

                            foreach ($validMovements as $movement) {

                                $movementId = (int)$movement['id'];
                                $qty = (int)$movement['qty'];

                                // Save exactly what user entered in the DRS row.
                                $remark = isset($postedRemarks[$movementId])
                                    ? trim((string)$postedRemarks[$movementId])
                                    : '';

                                $make = isset($postedMakes[$movementId])
                                    ? trim((string)$postedMakes[$movementId])
                                    : '';

                                /*
                                 * Correct bind types:
                                 *  1 drs_no             = s
                                 *  2 drs_date           = s
                                 *  3 movement_id        = i
                                 *  4 awb_no             = s
                                 *  5 initiated_by       = s
                                 *  6 call_id            = s
                                 *  7 from_branch_code   = s
                                 *  8 from_branch_name   = s
                                 *  9 to_branch_code     = s
                                 * 10 to_branch_name     = s
                                 * 11 delivered_by       = s
                                 * 12 asset_type         = s
                                 * 13 serial_number      = s
                                 * 14 qty                = i
                                 * 15 remark             = s
                                 * 16 make               = s
                                 * 17 generated_by       = s
                                 * 18 generated_datetime = s
                                 */
                                $serialNumber = trim((string)$movement['serial_number']);
                                $assetType    = trim((string)$movement['asset_type']);

                                mysqli_stmt_bind_param(
                                    $insertStmt,
                                    'ssissssssssssissss',
                                    $generatedDrsNo,
                                    $selectedDate,
                                    $movementId,
                                    $movement['awb_no'],
                                    $movement['initiated_by'],
                                    $movement['call_id'],
                                    $movement['from_branch_code'],
                                    $movement['from_branch_name'],
                                    $movement['to_branch_code'],
                                    $movement['to_branch_name'],
                                    $deliveredBy,
                                    $assetType,
                                    $serialNumber,
                                    $qty,
                                    $remark,
                                    $make,
                                    $generatedBy,
                                    $generatedDatetime
                                );

                                if (!mysqli_stmt_execute($insertStmt)) {
                                    throw new Exception(
                                        mysqli_stmt_error($insertStmt)
                                    );
                                }
                            }

                            mysqli_stmt_close($insertStmt);

                            mysqli_commit($conn);

                            mysqli_query(
                                $conn,
                                "SELECT RELEASE_LOCK('EAGLE_WORLD_DRS_LOCK')"
                            );

                            /*
                            ----------------------------------------------------
                            Read saved rows for DRS print.
                            ----------------------------------------------------
                            */

                            $printStmt = mysqli_prepare(
                                $conn,
                                "
                                SELECT *
                                FROM tbl_drs
                                WHERE drs_no = ?
                                ORDER BY id ASC
                                "
                            );

                            mysqli_stmt_bind_param(
                                $printStmt,
                                's',
                                $generatedDrsNo
                            );

                            mysqli_stmt_execute($printStmt);

                            $printResult = mysqli_stmt_get_result($printStmt);

                            while ($savedRow = mysqli_fetch_assoc($printResult)) {
                                $generatedRows[] = $savedRow;
                            }

                            mysqli_stmt_close($printStmt);

                            $generatedDate = $selectedDate;
                            $generatedDeliveredBy = $deliveredBy;

                            $successMessage =
                                'DRS No. ' .
                                $generatedDrsNo .
                                ' generated and saved successfully.';

                        } catch (Throwable $exception) {

                            mysqli_rollback($conn);

                            mysqli_query(
                                $conn,
                                "SELECT RELEASE_LOCK('EAGLE_WORLD_DRS_LOCK')"
                            );

                            if (
                                stripos(
                                    $exception->getMessage(),
                                    'Duplicate entry'
                                ) !== false
                            ) {
                                $errorMessage =
                                    'One of the selected AWBs is already added to a DRS.';
                            } else {
                                $errorMessage =
                                    'DRS generation failed: ' .
                                    $exception->getMessage();
                            }
                        }
                    }
                }
            }
        }
    }

/* ---------------------------------------------------------------------------
   CUSTOMER DROPDOWN
--------------------------------------------------------------------------- */
if ($customerNameColumn !== '') {
    $customerSql = "SELECT DISTINCT t.customer_id, COALESCE(cm.`{$customerNameColumn}`, CONCAT('Customer #',t.customer_id)) AS customer_name
                    FROM tbl_movement_details t LEFT JOIN customer_master cm ON cm.id=t.customer_id LEFT JOIN tbl_drs d ON d.movement_id=t.id
                    WHERE {$eligibleStatusSql} AND d.id IS NULL ORDER BY customer_name";
} else {
    $customerSql = "SELECT DISTINCT t.customer_id, CONCAT('Customer #',t.customer_id) AS customer_name
                    FROM tbl_movement_details t LEFT JOIN tbl_drs d ON d.movement_id=t.id
                    WHERE {$eligibleStatusSql} AND d.id IS NULL ORDER BY t.customer_id";
}
$customerResult = mysqli_query($conn,$customerSql);
if (!$customerResult) die('Customer dropdown query error: '.ewel_h(mysqli_error($conn)));

/* Delivered By dropdown: collect names from common delivery/vendor/user masters and prior DRS values. */
$deliveredByOptions = array();
$deliverySources = array(
    array('vendor_master', array('vendor_name','name','company_name','vendorname')),
    array('employee_master', array('employee_name','name','full_name')),
    array('usermaster', array('employee_name','user_name','username','name','full_name')),
    array('adminlogin', array('employee_name','user_name','username','name','login_name'))
);
foreach ($deliverySources as $source) {
    $tbl = $source[0];
    if (!ewel_table_exists($conn, $tbl)) continue;
    $nameCol = ewel_first_column($conn, $tbl, $source[1]);
    if ($nameCol === '') continue;
    $safeTbl = str_replace('`','',$tbl);
    $safeCol = str_replace('`','',$nameCol);
    $vr = mysqli_query($conn, "SELECT DISTINCT TRIM(`{$safeCol}`) AS delivered_by FROM `{$safeTbl}` WHERE TRIM(COALESCE(`{$safeCol}`,''))<>'' ORDER BY delivered_by");
    if ($vr) while ($v=mysqli_fetch_assoc($vr)) $deliveredByOptions[]=$v['delivered_by'];
}
if (ewel_column_exists($conn,'tbl_drs','delivered_by')) {
    $vr=mysqli_query($conn, "SELECT DISTINCT TRIM(delivered_by) AS delivered_by FROM tbl_drs WHERE TRIM(COALESCE(delivered_by,''))<>'' ORDER BY delivered_by");
    if ($vr) while ($v=mysqli_fetch_assoc($vr)) $deliveredByOptions[]=$v['delivered_by'];
}
$deliveredByOptions=array_values(array_unique(array_filter(array_map('trim',$deliveredByOptions))));
sort($deliveredByOptions, SORT_NATURAL | SORT_FLAG_CASE);

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Generate DRS - Eagle World Express</title>

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>
body{
    background:#f3f6fa;
    font-family:Arial,Helvetica,sans-serif;
    font-size:13px;
}
.page-wrap{
    max-width:1550px;
    margin:18px auto;
    padding:0 15px;
}
.card-box{
    background:#fff;
    border:1px solid #dbe3ed;
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 5px 22px rgba(15,23,42,.06);
    margin-bottom:18px;
}
.card-head{
    background:#193d69;
    color:#fff;
    padding:14px 17px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.card-head h4{
    margin:0;
    font-size:17px;
    font-weight:700;
}
.card-body-inner{
    padding:17px;
}
.form-label{
    font-size:12px;
    font-weight:700;
}
.form-select,.form-control{
    min-height:40px;
    font-size:13px;
}
.btn{
    min-height:40px;
    font-size:13px;
    font-weight:700;
}
.small-help{
    font-size:11px;
    color:#667085;
    margin-top:5px;
}
#movementListBox{
    display:none;
    margin-top:20px;
}
.movement-table{
    min-width:1750px;
    font-size:11px;
    margin:0;
}
.movement-table th{
    background:#eaf0f7;
    text-align:center;
    vertical-align:middle;
    white-space:nowrap;
}
.movement-table td{
    vertical-align:middle;
}
.movement-table .form-control{
    height:32px;
    min-height:32px;
    padding:4px 6px;
    font-size:11px;
}
.awb-selector{
    width:18px;
    height:18px;
    cursor:pointer;
}

/* Final printed DRS */
.drs-brand{
    text-align:center;
    margin-bottom:6px;
}
.drs-brand h2{
    margin:0;
    font-size:18px;
    font-weight:800;
    letter-spacing:.3px;
}
.drs-brand div{
    font-size:10px;
    margin-top:2px;
}
.final-drs{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
    color:#000;
    font-size:9px;
}
.final-drs th,
.final-drs td{
    border:1px solid #222;
    padding:5px 4px;
    vertical-align:middle;
    overflow-wrap:anywhere;
}
.final-drs th{
    text-align:center;
    font-weight:700;
}
.top-value{
    min-height:27px;
    display:flex;
    justify-content:center;
    align-items:center;
    font-weight:700;
    font-size:9px;
}
.bottom-label{
    border-top:1px solid #222;
    margin:4px -4px -5px;
    padding:5px 4px;
}
.center{
    text-align:center;
}
.actions{
    display:flex;
    justify-content:flex-end;
    margin-bottom:10px;
}

@media print{
    @page{
        size:A4 landscape;
        margin:6mm;
    }
    body{
        background:#fff;
    }
    body *{
        visibility:hidden;
    }
    #printArea,
    #printArea *{
        visibility:visible;
    }
    #printArea{
        position:absolute;
        left:0;
        top:0;
        width:100%;
    }
    .no-print{
        display:none!important;
    }
    .card-box{
        box-shadow:none;
        border:0;
        margin:0;
    }
    .card-body-inner{
        padding:0;
    }
    .final-drs{
        font-size:8px;
    }
    .final-drs th,
    .final-drs td{
        padding:3px 2px;
    }
    .top-value{
        font-size:8px;
        min-height:21px;
    }
}
</style>
</head>

<body>

<div class="page-wrap">

    <div class="card-box no-print">

        <div class="card-head">
            <h4>
                <i class="fa-solid fa-file-lines"></i>
                Generate DRS
            </h4>

            <strong>Eagle World Express</strong>
        </div>

        <div class="card-body-inner">

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger py-2">
                    <?= ewel_h($errorMessage) ?>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success py-2">
                    <?= ewel_h($successMessage) ?>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="text-muted">Search eligible movements and add required entries to the DRS staging list.</div>
                <button type="button" id="openDrsEntries" class="btn btn-success position-relative">
                    <i class="fa-solid fa-list-check"></i> DRS Entries
                    <span id="drsEntryCount" class="badge rounded-pill bg-danger ms-1">0</span>
                </button>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6"><label class="form-label">Customer Name</label><select id="customer_id" class="form-select"><option value="">Select Customer</option><?php while ($customerRow=mysqli_fetch_assoc($customerResult)): ?><option value="<?= (int)$customerRow['customer_id'] ?>"><?= ewel_h($customerRow['customer_name']) ?></option><?php endwhile; ?></select></div>
                <div class="col-lg-3 col-md-6"><label class="form-label">To Branch Code</label><input type="text" id="to_branch_code" class="form-control" placeholder="Enter To Branch Code"></div>
                <div class="col-lg-2 col-md-6 d-grid"><button type="button" id="searchCustomerBranch" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search Branch</button></div>
                <div class="col-lg-2 col-md-6"><label class="form-label">AWB Number</label><input type="text" id="awb_search" class="form-control" placeholder="Enter AWB Number"></div>
                <div class="col-lg-2 col-md-6 d-grid"><button type="button" id="searchAwb" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i> Search AWB</button></div>
                <div class="col-12"><div class="small-help"><strong>Branch Code search:</strong> only status <strong>REACH AT MUMBAI</strong>. &nbsp; <strong>Individual AWB search:</strong> <strong>REACH AT MUMBAI</strong>, <strong>Intransit</strong>, or <strong>Pending for dispatch</strong>.</div></div>
            </div>

            <div id="movementListBox">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div><strong>Search Results</strong> <span class="badge bg-primary ms-1" id="movementCount">0</span></div>
                </div>
                <div class="table-responsive border rounded">
                    <table class="table table-bordered table-hover movement-table">
                        <thead><tr>
                            <th>Action</th><th>AWB Number</th><th>Initiated By</th><th>Call ID</th><th>From Branch Code</th><th>From Branch</th><th>To Branch Code</th><th>To Branch Name</th><th>Current Status</th><th>Asset Type</th><th>Serial Number</th><th>Qty</th><th>Remark</th><th>Make</th>
                        </tr></thead>
                        <tbody id="movementTableBody"></tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>


    <?php if (count($generatedRows) > 0): ?>

        <div class="actions no-print">

            <button
                type="button"
                class="btn btn-dark"
                onclick="window.print()"
            >
                <i class="fa-solid fa-print"></i>
                Print DRS
            </button>

        </div>

        <div class="card-box">

            <div class="card-body-inner">

                <div id="printArea">

                    <div class="drs-brand">
                        <h2>
                            EAGLE WORLD EXPRESS
                        </h2>

                        <div>
                            DELIVERY RUN SHEET
                        </div>
                    </div>

                    <!-- =====================================================
                         EXACT DRS COLUMN STRUCTURE
                         ===================================================== -->
                    <table class="final-drs">

                        <colgroup>
                            <col style="width:4%">
                            <col style="width:9%">
                            <col style="width:8%">
                            <col style="width:10%">
                            <col style="width:11%">
                            <col style="width:12%">
                            <col style="width:8%">
                            <col style="width:10%">
                            <col style="width:8%">
                            <col style="width:10%">
                            <col style="width:4%">
                            <col style="width:8%">
                            <col style="width:7%">
                        </colgroup>

                        <thead>
                        <tr>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    Sr No.
                                </div>
                            </th>

                            <th>
                                <div class="top-value">
                                    DRS No.- <?= ewel_h($generatedDrsNo) ?>
                                </div>
                                <div class="bottom-label">
                                    AWB Number
                                </div>
                            </th>

                            <th>
                                <div class="top-value">
                                    <?= ewel_h(
                                        $generatedRows[0]['initiated_by']
                                    ) ?>
                                </div>
                                <div class="bottom-label">
                                    Initiated By
                                </div>
                            </th>

                            <th>
                                <div class="top-value">
                                    Date- <?= ewel_h(
                                        ewel_display_date($generatedDate)
                                    ) ?>
                                </div>
                                <div class="bottom-label">
                                    Call ID
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    From Branch Code
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    From Branch
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    To Branch Code
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    To Branch Name
                                </div>
                            </th>

                            <th>
                                <div class="top-value">
                                    Delivered by-
                                    <?= ewel_h($generatedDeliveredBy) ?>
                                </div>
                                <div class="bottom-label">
                                    Asset Type
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    SERIAL NUMBER
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    Qty
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    Remark
                                </div>
                            </th>

                            <th>
                                <div class="top-value">&nbsp;</div>
                                <div class="bottom-label">
                                    Make
                                </div>
                            </th>

                        </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($generatedRows as $index => $row): ?>

                            <tr>

                                <td class="center">
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['awb_no']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['initiated_by']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['call_id']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['from_branch_code']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['from_branch_name']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['to_branch_code']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['to_branch_name']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['asset_type']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['serial_number']) ?>
                                </td>

                                <td class="center">
                                    <?= ewel_h($row['qty']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['remark']) ?>
                                </td>

                                <td>
                                    <?= ewel_h($row['make']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<!-- DRS Entries Window Content Template -->
<div id="drsEntriesTemplate" class="d-none">
    <div class="container-fluid p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div><h4 class="mb-0">DRS Entries</h4><small class="text-muted">Review staged AWBs before generating DRS.</small></div>
            <span class="badge bg-primary fs-6" id="popupCount">0 Entries</span>
        </div>
        <form method="post" id="popupDrsForm">
            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-6"><label class="form-label">Delivered By</label>
				<select name="delivered_by" id="popupDeliveredBy" class="form-select" required><option value="">Select Delivered By</option>
				<!--
				<?php // foreach($deliveredByOptions as $dbo): ?><option value="<?= ewel_h($dbo) ?>"><?= ewel_h($dbo) ?></option><?php // endforeach; ?>
				-->
				<option value="Laxmikant">Laxmikant</option>
				<option value="Parvat Singh">Parvat Singh</option>
				<option value="Krishan Kumar Gautam">Krishan Kumar Gautam</option>
				<option value="Omkar Sharad Gawade">Omkar Sharad Gawade</option>
				
				</select></div>
                <div class="col-md-3 d-grid"><button type="submit" name="generate_drs" value="1" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Generate DRS</button></div>
                <div class="col-md-3 d-grid"><button type="button" id="popupClear" class="btn btn-outline-danger"><i class="fa-solid fa-trash"></i> Clear Entries</button></div>
            </div>
            <div id="popupHiddenFields"></div>
            <div class="table-responsive"><table class="table table-bordered table-hover table-sm"><thead class="table-light"><tr><th>Action</th><th>AWB</th><th>From Branch</th><th>To Branch</th><th>Asset Type</th><th>Serial No.</th><th>Qty</th><th>Remark</th><th>Make</th></tr></thead><tbody id="popupBody"></tbody></table></div>
        </form>
    </div>
</div>

<!-- Search / Validation Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header" id="messageModalHeader">
        <h5 class="modal-title" id="messageModalTitle">Message</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="messageModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
const CART_KEY='ewel_drs_staging_v4';
const customer=document.getElementById('customer_id'), toCode=document.getElementById('to_branch_code'), awb=document.getElementById('awb_search');
const btnSearch=document.getElementById('searchCustomerBranch'), btnAwb=document.getElementById('searchAwb'), box=document.getElementById('movementListBox'), body=document.getElementById('movementTableBody'), count=document.getElementById('movementCount'), entryCount=document.getElementById('drsEntryCount');
function esc(v){return String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}
function cart(){try{return JSON.parse(localStorage.getItem(CART_KEY)||'[]')}catch(e){return []}}
function saveCart(rows){localStorage.setItem(CART_KEY,JSON.stringify(rows));refreshCartCount()}
function refreshCartCount(){entryCount.textContent=cart().length}
function isAdded(id){return cart().some(x=>String(x.id)===String(id))}
function refresh(){let n=body.querySelectorAll('tr').length;count.textContent=n;box.style.display=n?'block':'none'; updateButtons()}
function row(r){let id=parseInt(r.id,10);return `<tr data-movement-id="${id}"><td class="text-center"><button type="button" class="btn btn-sm btn-success add-drs-btn" data-id="${id}"><i class="fa-solid fa-plus"></i> ADD TO DRS</button></td><td><strong>${esc(r.awb_no)}</strong></td><td>${esc(r.initiated_by)}</td><td>${esc(r.call_id)}</td><td>${esc(r.from_branch_code)}</td><td>${esc(r.from_branch_name)}</td><td>${esc(r.to_branch_code)}</td><td>${esc(r.to_branch_name)}</td><td><span class="badge bg-secondary">${esc(r.current_status)}</span></td><td>${esc(r.asset_type)}</td><td>${esc(r.serial_number)}</td><td class="text-center">${esc(r.qty)}</td><td><input type="text" class="form-control row-remark" placeholder="Remark"></td><td><input type="text" class="form-control row-make" value="${esc(r.make)}" placeholder="Make"></td></tr>`}
function render(rows,append){if(!append)body.innerHTML='';let existing=new Set(Array.from(body.querySelectorAll('tr')).map(x=>x.dataset.movementId));rows.forEach(r=>{let id=String(parseInt(r.id,10));if(!existing.has(id)){body.insertAdjacentHTML('beforeend',row(r));existing.add(id)}});refresh()}
function updateButtons(){body.querySelectorAll('.add-drs-btn').forEach(b=>{const added=isAdded(b.dataset.id); b.disabled=added; b.innerHTML=added?'<i class="fa-solid fa-check"></i> ADDED':'<i class="fa-solid fa-plus"></i> ADD TO DRS'; b.classList.toggle('btn-secondary',added);b.classList.toggle('btn-success',!added);})}
const modalEl=document.getElementById('messageModal'), modalTitle=document.getElementById('messageModalTitle'), modalBody=document.getElementById('messageModalBody'), modalHeader=document.getElementById('messageModalHeader'), messageModal=bootstrap.Modal.getOrCreateInstance(modalEl);
function showMessage(title,message,type='info'){modalTitle.textContent=title;modalBody.textContent=message;modalHeader.className='modal-header'; if(type==='error')modalHeader.classList.add('bg-danger','text-white');else if(type==='success')modalHeader.classList.add('bg-success','text-white');else if(type==='warning')modalHeader.classList.add('bg-warning','text-dark');else modalHeader.classList.add('bg-primary','text-white');messageModal.show()}
async function get(p){p.set('ajax','search_movements');const url=window.location.pathname+'?'+p.toString();const res=await fetch(url,{cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}});const raw=await res.text();if(!res.ok)throw new Error('Server returned HTTP '+res.status+'.');if(raw.trim()==='')throw new Error('Server returned an empty response.');try{return JSON.parse(raw)}catch(err){console.error(raw);throw new Error('Server returned invalid JSON. PHP output: '+raw.substring(0,800))}}
btnSearch.onclick=async()=>{if(!customer.value||!toCode.value.trim()){showMessage('Search Criteria','Please select Customer Name and enter To Branch Code.','warning');return}btnSearch.disabled=true;try{const d=await get(new URLSearchParams({customer_id:customer.value,to_branch_code:toCode.value.trim()}));if(!d.success){showMessage('Search Error',d.message||'Unable to search movements.','error');return}render(d.movements,false);if(!d.movements.length)showMessage('No Movements Found','No unassigned movements found for this Customer and To Branch Code with status REACH AT MUMBAI.','warning')}catch(e){showMessage('Search Error',e.message||'Unable to search movements.','error')}finally{btnSearch.disabled=false}};
btnAwb.onclick=async()=>{const a=awb.value.trim();if(!a){showMessage('AWB Search','Please enter AWB Number.','warning');return}btnAwb.disabled=true;try{const d=await get(new URLSearchParams({awb_no:a}));if(!d.success){showMessage('AWB Search Error',d.message||'Unable to search AWB Number.','error');return}if(!d.movements.length){showMessage('AWB Not Available','AWB was not found with an eligible status, or it has already been added to a generated DRS.','warning');return}render(d.movements,true);awb.value=''}catch(e){showMessage('AWB Search Error',e.message||'Unable to search AWB Number.','error')}finally{btnAwb.disabled=false}};
body.addEventListener('click',e=>{const btn=e.target.closest('.add-drs-btn');if(!btn)return;const tr=btn.closest('tr');const id=btn.dataset.id;if(isAdded(id))return;const cells=tr.children;const item={id:Number(id),awb_no:cells[1].innerText.trim(),initiated_by:cells[2].innerText.trim(),call_id:cells[3].innerText.trim(),from_branch_code:cells[4].innerText.trim(),from_branch_name:cells[5].innerText.trim(),to_branch_code:cells[6].innerText.trim(),to_branch_name:cells[7].innerText.trim(),current_status:cells[8].innerText.trim(),asset_type:cells[9].innerText.trim(),serial_number:cells[10].innerText.trim(),qty:cells[11].innerText.trim(),remark:tr.querySelector('.row-remark').value,make:tr.querySelector('.row-make').value};const c=cart();c.push(item);saveCart(c);updateButtons();showMessage('Added to DRS',item.awb_no+' added to DRS Entries.','success')});
function openEntries(){const c=cart();if(!c.length){showMessage('DRS Entries','No entries have been added to DRS.','warning');return}const w=window.open('','ewelDrsEntries','width=1400,height=850,resizable=yes,scrollbars=yes');if(!w){showMessage('Popup Blocked','Please allow popups for this page to open DRS Entries.','warning');return}const css=[...document.querySelectorAll('link[rel="stylesheet"]')].map(l=>l.outerHTML).join('');w.document.open();w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>DRS Entries - Eagle World Express</title>${css}<style>body{font-family:Arial;background:#f5f7fb;font-size:13px}.form-control,.form-select{font-size:13px}.table{font-size:12px}</style></head><body>${document.getElementById('drsEntriesTemplate').innerHTML}<script>window.CART_KEY=${JSON.stringify(CART_KEY)};<\/script><script>(${popupInit.toString()})();<\/script></body></html>`);w.document.close()}
function popupInit(){const key=window.CART_KEY;const $=id=>document.getElementById(id);if(window.opener&&!window.opener.closed)$('popupDrsForm').action=window.opener.location.pathname;function esc(v){return String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}function get(){try{return JSON.parse(localStorage.getItem(key)||'[]')}catch(e){return []}}function save(c){localStorage.setItem(key,JSON.stringify(c));render();if(window.opener&&!window.opener.closed)window.opener.postMessage({type:'drs-cart-changed'},'*')}function render(){const c=get();$('popupCount').textContent=c.length+' Entries';$('popupBody').innerHTML='';$('popupHiddenFields').innerHTML='';c.forEach((r,i)=>{$('popupBody').insertAdjacentHTML('beforeend',`<tr data-id="${r.id}"><td><button type="button" class="btn btn-sm btn-outline-danger remove-entry" data-id="${r.id}">Remove</button></td><td><strong>${esc(r.awb_no)}</strong></td><td>${esc(r.from_branch_code)} - ${esc(r.from_branch_name)}</td><td>${esc(r.to_branch_code)} - ${esc(r.to_branch_name)}</td><td>${esc(r.asset_type)}</td><td>${esc(r.serial_number)}</td><td>${esc(r.qty)}</td><td><input class="form-control form-control-sm pop-remark" value="${esc(r.remark)}"></td><td><input class="form-control form-control-sm pop-make" value="${esc(r.make)}"></td></tr>`);$('popupHiddenFields').insertAdjacentHTML('beforeend',`<input type="hidden" name="movement_ids[]" value="${r.id}">`)})}document.addEventListener('click',e=>{const b=e.target.closest('.remove-entry');if(b)save(get().filter(x=>String(x.id)!==String(b.dataset.id)))});$('popupClear').onclick=()=>{if(confirm('Clear all DRS entries?'))save([])};$('popupDrsForm').onsubmit=e=>{const c=get();if(!c.length){e.preventDefault();alert('No DRS entries available.');return}if(!$('popupDeliveredBy').value){e.preventDefault();alert('Please select Delivered By.');return}document.querySelectorAll('#popupBody tr').forEach(tr=>{const id=tr.dataset.id;$('popupHiddenFields').insertAdjacentHTML('beforeend',`<input type="hidden" name="remark[${id}]" value="${esc(tr.querySelector('.pop-remark').value)}"><input type="hidden" name="make[${id}]" value="${esc(tr.querySelector('.pop-make').value)}">`)});if(window.opener&&!window.opener.closed)window.opener.postMessage({type:'drs-cart-changed'},'*')};render()}
const drsWasGenerated=<?= count($generatedRows) > 0 ? 'true' : 'false' ?>;if(drsWasGenerated){localStorage.removeItem(CART_KEY);}document.getElementById('openDrsEntries').onclick=openEntries;entryCount.onclick=openEntries;entryCount.style.cursor='pointer';awb.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();btnAwb.click()}};toCode.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();btnSearch.click()}};window.addEventListener('message',e=>{if(e.data&&e.data.type==='drs-cart-changed'){refreshCartCount();updateButtons()}});window.addEventListener('storage',e=>{if(e.key===CART_KEY){refreshCartCount();updateButtons()}});refreshCartCount();
})();
</script>

</body>
</html>

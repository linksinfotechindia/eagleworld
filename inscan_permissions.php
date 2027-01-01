<?php
/* Authorized LOGIN USERNAMES (not numeric employee IDs). */
$inscan_edit_user_ids = array('admin', 'Miten_Patel', 'bap');
$inscan_delete_user_ids = array('admin', 'Miten_Patel');

/* Change this list only if your login code uses a different session key.
   Never use request parameters or user-supplied form values for authorization. */
$inscan_username_session_keys = array('username', 'user_name', 'userid', 'user_id', 'login_id', 'login_user', 'uname', 'employee_id');

function inscan_permissions_current() {
    global $inscan_edit_user_ids, $inscan_delete_user_ids, $inscan_username_session_keys;
    $username = '';
    foreach ($inscan_username_session_keys as $key) {
        if (!isset($_SESSION[$key]) || !is_scalar($_SESSION[$key])) continue;
        $candidate = trim((string)$_SESSION[$key]);
        if ($candidate === '') continue;
        /* Only accept a configured username; avoid an unrelated session field taking precedence. */
        $allowed = array_merge($inscan_edit_user_ids, $inscan_delete_user_ids);
        if (in_array(strtolower($candidate), array_map('strtolower', $allowed), true)) {
            $username = strtolower($candidate);
            break;
        }
        if ($username === '') $username = strtolower($candidate);
    }
    $role = trim((string)($_SESSION['itype'] ?? ''));
    $blocked = in_array($role, array('3','5'), true);
    return array(
        'employee_id' => $username,
        'role' => $role,
        'edit' => !$blocked && $username !== '' && in_array($username, array_map('strtolower',$inscan_edit_user_ids), true),
        'delete' => !$blocked && $username !== '' && in_array($username, array_map('strtolower',$inscan_delete_user_ids), true)
    );
}

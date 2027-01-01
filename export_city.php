<?php
// 1. Include necessary database and security files
include "db/mysql.php";
include "adminprotect.php";

// 2. Determine which data to export (Active or Trashed)
$mode = isset($_POST['mode']) ? $_POST['mode'] : "active";

// 3. Set the condition based on the mode
if ($mode == 'trash') {
    $condition = " WHERE isdeleted='1' ";
    $filename_prefix = "Trashed_Cities_";
} else {
    $condition = " WHERE isdeleted='0' ";
    $filename_prefix = "Active_Cities_";
}

// 4. Set the filename with the current date
$filename = $filename_prefix . date('Y-m-d_H-i') . ".xls";

// 5. Send HTTP headers to force the browser to download the file as Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// 6. Fetch the data from the database
$sql = "SELECT * FROM city_master $condition ORDER BY cityname ASC";
$result = mysqli_query($conn, $sql);

// 7. Generate the Excel Table Structure
echo '<table border="1">';
echo '<thead>';
echo '<tr>';
echo '<th style="background-color: #4CAF50; color: white;">Sr No.</th>';
echo '<th style="background-color: #4CAF50; color: white;">State Name</th>';
echo '<th style="background-color: #4CAF50; color: white;">City Name</th>';
echo '<th style="background-color: #4CAF50; color: white;">Status</th>';
echo '<th style="background-color: #4CAF50; color: white;">Created Date</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

$i = 1;
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_array($result)) {
        // Use your existing helper function to get state names
        $stateName = getstatename($conn, $row['state_id']);
        $status = ($row['isactive'] == '1') ? 'Active' : 'Inactive';
        
        echo '<tr>';
        echo '<td>' . $i . '</td>';
        echo '<td>' . $stateName . '</td>';
        echo '<td>' . $row['cityname'] . '</td>';
        echo '<td>' . $status . '</td>';
        echo '<td>' . $row['createtime'] . '</td>'; // Adjust column name if different in your DB
        echo '</tr>';
        $i++;
    }
} else {
    echo '<tr><td colspan="5">No Data Found</td></tr>';
}

echo '</tbody>';
echo '</table>';

// 8. Exit to prevent any trailing HTML from corrupting the file
exit;
?>
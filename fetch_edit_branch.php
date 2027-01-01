<?php
include "db/mysql.php";

if (isset($_POST['get_option'])) {

    $state_id = (int) $_POST['get_option'];

    echo '<option value="">Select City</option>';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, cityname, city_grade
         FROM city_master
         WHERE state_id = ?
           AND isactive = '1'
         ORDER BY cityname ASC"
    );

    mysqli_stmt_bind_param($stmt, "i", $state_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {

        $cityId = (int) $row['id'];
        $cityName = htmlspecialchars(
            $row['cityname'],
            ENT_QUOTES,
            'UTF-8'
        );

        $cityGrade = htmlspecialchars(
            $row['city_grade'] ?? '',
            ENT_QUOTES,
            'UTF-8'
        );

        echo '<option value="' . $cityId . '" data-grade="' . $cityGrade . '">'
            . $cityName .
        '</option>';
    }

    mysqli_stmt_close($stmt);
}
?>
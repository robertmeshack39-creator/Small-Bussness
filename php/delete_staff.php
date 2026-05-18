<?php
include "auth.php";
include "../config/db.php";


$id = $_GET['id'];
mysqli_query($conn, "DELETE FROM staff WHERE id=$id");

header("Location: view_staff.php");
?>
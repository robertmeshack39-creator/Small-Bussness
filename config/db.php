<?php

$conn = mysqli_connect(
    "sql307.infinityfree.com",
    "if0_41295737",
    "QLH8cRg1ErWMqp",
    "if0_41295737_small_bussness"
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

?>
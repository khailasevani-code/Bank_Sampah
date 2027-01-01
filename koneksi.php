<?php
$host ="localhost";
$user ="root";
$pass ="";
$db ="db_bank_sampah_2559201123";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("koneksi gagal: " . mysqli_connect_error());
}
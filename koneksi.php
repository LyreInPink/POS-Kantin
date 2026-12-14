<?php
$koneksi = mysqli_connect("localhost", "root", "", "pos_kantin");

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>

<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();
require_once 'koneksi.php';

echo '<pre>';
var_dump($_SESSION);
echo '</pre>';
<?php
$connect = new mysqli('localhost', 'root', '', 'shop_store');

if ($connect->connect_error) {
die("เชือมต่อฐานข้อมูลไม่ได้: " . $connect->connect_error);
}
if (!defined('ADMIN_REG_KEY')) define('ADMIN_REG_KEY', 'A7#9X!2P$Q4@M');
?>
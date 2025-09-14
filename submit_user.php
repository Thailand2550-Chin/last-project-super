<?php
include("connect.php");

$firstname = $_POST['firstname'];
$lastname = $_POST['lastname'];
$gender = $_POST['gender'];
$birthdate = $_POST['birthdate'];
$email = $_POST['email'];
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$house_number = $_POST['house_number'];
$soi = $_POST['soi'];
$street = $_POST['street'];
$tambon_kwaeng = $_POST['tambon_kwaeng'];
$district = $_POST['district'];
$province = $_POST['province'];
$postal_code = $_POST['postal_code'];
$user_id = $_POST['user_id'];

// SQL query สำหรับการบันทึกข้อมูล
$sql = "INSERT INTO users (firstname, lastname, gender, birthdate, email, username, password, house_number, soi, street, tambon_kwaeng, district, province, postal_code, user_id) 
        VALUES ('$firstname', '$lastname', '$gender', '$birthdate', '$email', '$username', '$password', '$house_number', '$soi', '$street', '$tambon_kwaeng', '$district', '$province', '$postal_code', '$user_id')";

// ตรวจสอบการบันทึกข้อมูล
if ($connect->query($sql) === TRUE) {
    echo "New record created successfully";
} else {
    echo "Error: " . $sql . "<br>" . $connect->error;
}

$user_id = strtoupper(substr(uniqid('UID', true), 3, 13)); // สร้าง user_id 13 หลัก

// ปิดการเชื่อมต่อฐานข้อมูล
$connect->close();
?>
<?php
session_start();
include "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.html");
    exit;
}

$first_name  = mysqli_real_escape_string($connect_db, $_POST['first_name'] ?? '');
$last_name   = mysqli_real_escape_string($connect_db, $_POST['last_name'] ?? '');
$email       = mysqli_real_escape_string($connect_db, $_POST['email'] ?? '');
$phone       = mysqli_real_escape_string($connect_db, $_POST['phone'] ?? '');
$clinic_name = mysqli_real_escape_string($connect_db, $_POST['clinic_name'] ?? '');
$role        = mysqli_real_escape_string($connect_db, $_POST['role'] ?? '');
$password    = $_POST['password'] ?? '';

if ($first_name==='' || $last_name==='' || $email==='' || $phone==='' || $clinic_name==='' || $role==='' || $password==='') {
    die("الرجاء تعبئة جميع الحقول.");
}

if (!in_array($role, ['doctor','staff'])) {
    die("Role غير صالح");
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);

// منع تكرار الطلب بنفس الإيميل
$check = $connect_db->query("SELECT id FROM requests WHERE email='$email'");
if ($check && $check->num_rows > 0) {
    die("تم إرسال طلب مسبقًا بهذا البريد الإلكتروني.");
}

// ✅ حفظ الطلب (مع كلمة السر مشفّرة)
$insert = $connect_db->query("
    INSERT INTO requests (first_name, last_name, email, phone, password, clinic_name, role)
    VALUES ('$first_name','$last_name','$email','$phone','$password_hash','$clinic_name','$role')
");

if(!$insert){
    die("DB Error: " . $connect_db->error);
}

header("Location: thank_you.php");
exit;

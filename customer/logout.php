<?php
session_start();
session_unset();
session_destroy();
header("Location: ../dashboard/index.html"); // رجوع لصفحة تسجيل الدخول
exit;
?>


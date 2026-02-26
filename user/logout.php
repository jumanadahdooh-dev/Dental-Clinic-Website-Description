<?php
session_start();

/* حذف جميع بيانات الجلسة */
session_unset();
session_destroy();

/* الرجوع للصفحة الرئيسية */
header("Location: ../dashboard/index.html");
exit;

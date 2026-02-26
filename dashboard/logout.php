<?php
session_start();

/* حذف جميع بيانات الجلسة */
session_unset();
session_destroy();

exit;

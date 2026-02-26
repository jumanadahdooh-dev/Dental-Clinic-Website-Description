<?php
include "../dashboard/db.php"; // اتصال قاعدة البيانات

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = mysqli_real_escape_string($connect_db, $_POST['name']);
    $description = mysqli_real_escape_string($connect_db, $_POST['description']);

    $image_name = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {

        // التحقق من نوع الصورة
        $allowed_types = ['image/jpeg', 'image/jpg'];
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            die("فقط صور بصيغة JPEG مسموح بها.");
        }

        // اسم الصورة الجديد لتجنب التكرار
        $image_name = time() . '_' . basename($_FILES['image']['name']);

        // مسار حفظ الصورة
        $target_dir = "../images/";
        $target_file = $target_dir . $image_name;

        // إنشاء المجلد إذا لم يكن موجود
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        // رفع الصورة
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            die("حدث خطأ أثناء رفع الصورة.");
        }
    }

    // حفظ الخدمة في قاعدة البيانات
    $sql = "INSERT INTO services (name, description, image) VALUES ('$name', '$description', '$image_name')";

    if ($connect_db->query($sql)) {
        header("Location: dashboard_admin.php");
        exit;
    } else {
        die("خطأ: " . $connect_db->error);
    }
} else {
    die("طريقة الوصول غير صحيحة.");
}
?>

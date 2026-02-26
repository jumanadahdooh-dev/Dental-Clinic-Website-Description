<?php
session_start();
include "db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // التحقق من البريد وكلمة السر
    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($connect_db, $query);

  

        if(mysqli_num_rows($result) == 1){
        $user = mysqli_fetch_assoc($result);

    if(password_verify($password, $user['password'])){
        // تسجيل الجلسة
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username']; // صححت الاسم
        $_SESSION['role'] = $user['role'];

        // التوجيه حسب الدور
        if($user['role'] == 'admin'){
            header("Location: ../admin/dashboard_admin.php");
        } elseif($user['role'] == 'doctor'){
            header("Location: ../customer/dashboard_customer.php");
        } elseif($user['role'] == 'patient'){
            header("Location: ../user/dashboard_user.php");
        } else {
            $error = "دور غير معروف";
        }
        exit;
    } else {
        $error = "كلمة السر غير صحيحة";
    }
} else {
    $error = "البريد الإلكتروني غير مسجل";
}
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>لازورد | تسجيل الدخول</title>

<!-- خط + ملف الثيم الأساسي (عدّل المسار حسب مشروعك) -->
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">

<style>
/* ====== Login Page Additions (بدون كسر ثيمك) ====== */
.auth{
  min-height: 100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding: 40px 0;
  background:
    radial-gradient(900px 420px at 90% 10%, rgba(14,122,95,.14), transparent 60%),
    radial-gradient(700px 380px at 10% 20%, rgba(8,59,47,.10), transparent 60%),
    linear-gradient(180deg, #ffffff 0%, var(--bg) 100%);
}

.auth__wrap{
  width: min(980px, 100%);
  display:grid;
  gap: 18px;
  grid-template-columns: 1.1fr .9fr;
  align-items: stretch;
}
@media (max-width: 980px){
  .auth__wrap{ grid-template-columns: 1fr; }
}

.auth__left{
  padding: 26px;
  border-radius: 28px;
  position: relative;
  overflow:hidden;
}
.auth__left::before{
  content:"";
  position:absolute;
  inset:-120px -160px auto auto;
  width: 420px;
  height: 420px;
  background: radial-gradient(circle at 30% 30%, rgba(14,122,95,.20), transparent 60%);
  filter: blur(2px);
  transform: rotate(10deg);
}
.auth__brand{
  position: relative;
  display:flex;
  align-items:center;
  gap:10px;
  margin-bottom: 18px;
}
.auth__logo{
  width: 44px;
  height: 44px;
  border-radius: 14px;
  background: rgba(14,122,95,.12);
  border: 1px solid rgba(14,122,95,.22);
  display:flex;
  align-items:center;
  justify-content:center;
  font-weight: 900;
  color: var(--primary-700);
}
.auth__brand strong{
  font-size: 22px;
  color: var(--primary);
}

.auth__headline{
  position: relative;
  margin: 0 0 10px;
  font-size: 34px;
  line-height: 1.2;
}
.auth__desc{
  position: relative;
  margin: 0;
  color: var(--muted);
  line-height: 1.9;
}

.auth__points{
  position: relative;
  margin: 18px 0 0;
  padding: 0;
  list-style: none;
  color: var(--muted);
}
.auth__points li{
  margin: 10px 0;
  padding-right: 26px;
  position: relative;
}
.auth__points li::before{
  content:"✔";
  position:absolute;
  right:0;
  color: var(--primary);
  font-weight: 900;
}

.auth__right{
  padding: 22px;
  border-radius: 28px;
}

.auth__title{
  margin: 0 0 6px;
  font-size: 26px;
}
.auth__sub{
  margin: 0 0 14px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.8;
}

.auth__msg{
  padding: 12px 14px;
  border-radius: 16px;
  border: 1px solid rgba(198,40,40,.20);
  background: rgba(198,40,40,.07);
  color: #b42318;
  font-weight: 800;
  margin-bottom: 14px;
}

.auth__form{
  display:flex;
  flex-direction: column;
  gap: 12px;
}

.auth__actions{
  display:flex;
  gap: 12px;
  align-items:center;
  justify-content: space-between;
  flex-wrap: wrap;
  margin-top: 8px;
}

.auth__back{
  color: var(--muted);
  text-decoration:none;
  font-weight: 800;
}
.auth__back:hover{ color: var(--text); }

.btn-wide{
  width: 100%;
  justify-content:center;
  padding: 14px 18px;
  border-radius: 16px;
}
</style>
</head>

<body>

<section class="auth">
  <div class="container">
    <div class="auth__wrap">

      <!-- يسار: براند + وصف (نفس هوية لازورد) -->
      <div class="auth__left card">
        <div class="auth__brand">
          <div class="auth__logo">LZ</div>
          <div>
            <strong>لازورد</strong>
            <div style="color:var(--muted); font-weight:800; font-size:12px;">مختبر الأسنان الرقمي</div>
          </div>
        </div>

        <h1 class="auth__headline">تسجيل الدخول</h1>
        <p class="auth__desc">
          ادخل لحسابك لإدارة الحالات والطلبات وتتبع سير العمل الرقمي بسهولة.
        </p>

        <ul class="auth__points">
          <li>لوحة تحكم للطبيب/المريض/الإدارة</li>
          <li>تتبع الطلبات والملفات الرقمية</li>
          <li>تنبيهات وتواصل أسرع</li>
        </ul>

        <div style="margin-top:18px;">
          <a class="btn btn-ghost" href="/index.html">العودة للرئيسية</a>
        </div>
      </div>

      <!-- يمين: الفورم -->
      <div class="auth__right card">
        <h2 class="auth__title">أهلًا بعودتك</h2>
        <p class="auth__sub">سجّل دخولك للوصول إلى لوحة التحكم المناسبة لدورك.</p>

        <?php if($error): ?>
          <div class="auth__msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <form class="auth__form" method="POST">
          <div>
            <label class="label">البريد الإلكتروني</label>
            <input class="input" type="email" name="email" required placeholder="example@mail.com">
          </div>

          <div>
            <label class="label">كلمة السر</label>
            <input class="input" type="password" name="password" required placeholder="••••••••">
          </div>

          <button class="btn btn-primary btn-wide" type="submit">تسجيل الدخول</button>

          <div class="auth__actions">
            <a class="auth__back" href="/index.html">رجوع</a>
            <!-- إذا عندك صفحة تسجيل حساب لاحقًا بدّل الرابط -->
            <a class="auth__back" href="register.php">إنشاء حساب جديد</a>
          </div>
        </form>
      </div>

    </div>
  </div>
</section>

</body>
</html>

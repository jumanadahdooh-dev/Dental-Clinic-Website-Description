<?php
session_start();
include "db.php";

$register_error = "";

if (isset($_POST['register'])) {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $treatment  = trim($_POST['treatment']);
    $age        = intval($_POST['age']);
    $gender     = $_POST['gender'];
    $password   = $_POST['password'];
    $role       = $_POST['role'];

    // تحقق من الدور
    if (!in_array($role, ['patient', 'admin'])) {
        $register_error = "دور غير صالح";
    } else {

        // تحقق من أن البريد غير موجود
        $stmt = $connect_db->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $register_error = "هذا البريد الإلكتروني مستخدم مسبقاً.";
        } else {

            // تشفير كلمة السر
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // إدخال المستخدم
            $username = $first_name . " " . $last_name;
            $stmt = $connect_db->prepare(
                "INSERT INTO users (username,email,password,role) VALUES (?,?,?,?)"
            );
            $stmt->bind_param("ssss", $username, $email, $password_hash, $role);
            $stmt->execute();

            $user_id = $connect_db->insert_id;
                    header("Location: login.php");
                    exit;
            // إذا كان مريض → نحفظ في patients
            if ($role === 'patient') {
                
            $stmt = $connect_db->prepare(
            "INSERT INTO patients
            (user_id, first_name, last_name, email, phone, treatment, age, gender, created_at)
            VALUES (?,?,?,?,?,?,?,?,NOW())"
            );

            $stmt->bind_param(
            "isssssis",
            $user_id,
            $first_name,
            $last_name,
            $email,
            $phone,
            $treatment,
            $age,
            $gender
            );
            $stmt->execute();

                        header("Location: login.php");
                        exit;
                    }
                }
            }
}
?>


<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لازورد | تسجيل مستخدم جديد</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- خط + ملف الثيم الأساسي (عدّل المسار حسب مشروعك) -->
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">

<style>
/* ====== Register Page Additions (فقط شكل) ====== */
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
  width: min(1080px, 100%);
  display:grid;
  gap: 18px;
  grid-template-columns: 1.05fr .95fr;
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
  width: 440px;
  height: 440px;
  background: radial-gradient(circle at 30% 30%, rgba(14,122,95,.20), transparent 60%);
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
  font-weight: 800;
  margin-bottom: 14px;
}
.auth__msg.error{
  border: 1px solid rgba(198,40,40,.20);
  background: rgba(198,40,40,.07);
  color: #b42318;
}
.auth__msg.success{
  border: 1px solid rgba(46,125,50,.18);
  background: rgba(46,125,50,.08);
  color: #2e7d32;
}

.auth__form{
  display:grid;
  gap: 12px;
}

.form__grid{
  display:grid;
  gap: 12px;
}
@media (min-width: 900px){
  .form__grid{
    grid-template-columns: 1fr 1fr;
  }
}

.btn-wide{
  width: 100%;
  justify-content:center;
  padding: 14px 18px;
  border-radius: 16px;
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
</style>

</head>
<body>

<section class="auth">
  <div class="container">
    <div class="auth__wrap">

      <!-- يسار: معلومات + براند -->
      <div class="auth__left card">
        <div class="auth__brand">
          <div class="auth__logo">LZ</div>
          <div>
            <strong>لازورد</strong>
            <div style="color:var(--muted); font-weight:800; font-size:12px;">مختبر الأسنان الرقمي</div>
          </div>
        </div>

        <h1 class="auth__headline">إنشاء حساب جديد</h1>
        <p class="auth__desc">
          أنشئ حسابك للوصول لتجربة رقمية متكاملة: تسجيل الحالات، متابعة الطلبات، وتنظيم بيانات المرضى بسهولة.
        </p>

        <ul class="auth__points">
          <li>واجهة حديثة وسهلة الاستخدام</li>
          <li>تنظيم ملفات المرضى والطلبات</li>
          <li>متابعة أسرع ودقة أعلى</li>
        </ul>

        <div style="margin-top:18px;">
          <a class="btn btn-ghost" href="/index.html">العودة للرئيسية</a>
        </div>
      </div>

      <!-- يمين: فورم التسجيل -->
      <div class="auth__right card">
        <h2 class="auth__title">بيانات التسجيل</h2>
        <p class="auth__sub">املأ البيانات التالية لإكمال إنشاء الحساب.</p>

        <?php 
        if($register_error) {
            $cls = (strpos($register_error,'نجاح')!==false?'success':'error');
            echo "<div class='auth__msg $cls'>$register_error</div>";
        }
        ?>

        <form method="POST" class="auth__form">
          <div class="form__grid">
            <div>
              <label class="label">الاسم الأول</label>
              <input class="input" type="text" name="first_name" placeholder="الاسم الأول" required>
            </div>
            <div>
              <label class="label">اسم العائلة</label>
              <input class="input" type="text" name="last_name" placeholder="اسم العائلة" required>
            </div>

            <div>
              <label class="label">البريد الإلكتروني</label>
              <input class="input" type="email" name="email" placeholder="example@mail.com" required>
            </div>
            <div>
              <label class="label">رقم الهاتف</label>
              <input class="input" type="text" name="phone" placeholder="رقم الهاتف" required>
            </div>

            <div>
              <label class="label">نوع العلاج</label>
              <input class="input" type="text" name="treatment" placeholder="نوع العلاج" required>
            </div>
            <div>
              <label class="label">العمر</label>
              <input class="input" type="number" name="age" placeholder="العمر" required>
            </div>

            <div>
              <label class="label">الجنس</label>
              <select class="select" name="gender" required>
                <option value="">اختر الجنس</option>
                <option value="male">ذكر</option>
                <option value="female">أنثى</option>
              </select>
            </div>

            <div>
              <label class="label">نوع الحساب</label>
              <select class="select" name="role" required>
                <option value="">اختر نوع الحساب</option>
                <option value="patient">مريض</option>
                <option value="admin">أدمن</option>
              </select>
            </div>
          </div>

          <div>
            <label class="label">كلمة السر</label>
            <input class="input" type="password" name="password" placeholder="كلمة السر" required>
          </div>

          <button type="submit" name="register" class="btn btn-primary btn-wide">تسجيل</button>

          <div class="auth__actions">
            <a class="auth__back" href="login.php">عندي حساب بالفعل</a>
            <a class="auth__back" href="/index.html">رجوع</a>
          </div>
        </form>
      </div>

    </div>
  </div>
</section>

</body>
</html>

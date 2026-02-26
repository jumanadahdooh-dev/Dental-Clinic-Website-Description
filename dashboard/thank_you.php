<?php
session_start();

// عند الضغط على زر الخروج
if (isset($_POST['logout'])) {
    session_unset();   // حذف متغيرات الجلسة
    session_destroy(); // إنهاء الجلسة
    header("Location: /index.php"); // الرجوع للصفحة الرئيسية
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لازورد | تم بنجاح</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- خط + ملف الثيم الأساسي -->
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">

<style>
/* ====== Thank You / Logout Page Style ====== */
.thanks{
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

.thanks__card{
  width: min(520px, 92%);
  padding: 28px;
  border-radius: 28px;
  text-align:center;
  position: relative;
  overflow:hidden;
}

.thanks__card::before{
  content:"";
  position:absolute;
  inset:-140px -160px auto auto;
  width: 420px;
  height: 420px;
  background: radial-gradient(circle at 30% 30%, rgba(14,122,95,.20), transparent 60%);
  transform: rotate(10deg);
}

.thanks__icon{
  width: 80px;
  height: 80px;
  margin: 0 auto 16px;
  border-radius: 50%;
  background: rgba(14,122,95,.12);
  border: 2px solid rgba(14,122,95,.25);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size: 36px;
  color: var(--primary-700);
  font-weight: 900;
}

.thanks__title{
  margin: 0 0 10px;
  font-size: 30px;
  color: var(--primary-700);
}

.thanks__text{
  margin: 0 0 22px;
  color: var(--muted);
  line-height: 1.9;
  font-size: 16px;
}

.thanks__actions{
  display:flex;
  gap: 12px;
  justify-content:center;
  flex-wrap: wrap;
}

.btn-danger{
  background: #c62828;
  color:#fff;
  box-shadow: 0 10px 18px rgba(198,40,40,.25);
}
.btn-danger:hover{
  background: #b71c1c;
  transform: translateY(-1px);
}
</style>

</head>
<body>

<section class="thanks">
  <div class="thanks__card card">

    <div class="thanks__icon">✓</div>

    <h2 class="thanks__title">شكرًا لك 🌿</h2>
    <p class="thanks__text">
      تمت العملية بنجاح. نتمنى لك دوام الصحة والعافية، ونشكر ثقتك بمنصة لازورد الرقمية.
    </p>

    <div class="thanks__actions">
      <form method="POST">
        <button type="submit" name="logout" class="btn btn-danger">تسجيل الخروج</button>
      </form>

      <a href="/index.html" class="btn btn-ghost">العودة للرئيسية</a>
    </div>

  </div>
</section>

</body>
</html>

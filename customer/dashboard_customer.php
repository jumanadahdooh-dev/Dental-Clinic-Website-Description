<?php
session_start();
include "../dashboard/db.php"; // تأكدي أن db.php يحتوي على $connect_db

/* منع الدخول لغير الأطباء */
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor'){
    header("Location: ../dashboard/login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Doctor';

// جلب بيانات المواعيد الخاصة بالدكتور
$doctor_id = $_SESSION['user_id']; // تأكد أن user_id مخزن في الجلسة عند تسجيل الدخول
$appointments = $connect_db->query("
    SELECT a.id, p.first_name AS patient, p.last_name AS lastname, s.name AS service, a.date, a.time, a.status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN services s ON a.service_id = s.id
    WHERE a.doctor_id = $doctor_id
    ORDER BY a.date ASC, a.time ASC
");

// جلب المرضى المرتبطين بالمواعيد الخاصة بالدكتور
$patients = $connect_db->query("
    SELECT DISTINCT p.id, p.first_name, p.last_name, p.email, p.phone, p.treatment
    FROM patients p
    JOIN appointments a ON a.patient_id = p.id
    WHERE a.doctor_id = $doctor_id
");

// جلب جميع الخدمات للعرض فقط
$services = $connect_db->query("SELECT * FROM services");

// معالجة POST لتحديث حالة الموعد إلى مكتمل
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_appointment_id'])){
    $id = intval($_POST['complete_appointment_id']);
    $connect_db->query("UPDATE appointments SET status='completed' WHERE id=$id AND doctor_id=$doctor_id");
    header("Location: dashboard_doctor.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة الدكتور | لازورد</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/customer.css">


</head>

<body>

<!-- Topbar -->
<div class="topbar">
  <div class="container topbar__inner">
    <div class="brand">
      <div class="brand__logo">LZ</div>
      <div class="brand__txt">
        <strong>لازورد</strong>
        <span>لوحة الدكتور</span>
      </div>
    </div>

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <div class="userchip">
        <div style="width:34px;height:34px;border-radius:14px;background:rgba(14,122,95,.10);border:1px solid rgba(14,122,95,.20);display:flex;align-items:center;justify-content:center;font-weight:900;color:var(--primary-700);">
          🩺
        </div>
        <div>
          <b><?= htmlspecialchars($username) ?></b><br>
          <span>صلاحية: Doctor</span>
        </div>
      </div>
      <a href="logout.php" class="logout">تسجيل الخروج</a>
    </div>
  </div>
</div>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <div class="hero__row">
      <div>
        <h1>مرحبًا دكتور <?= htmlspecialchars($username) ?> 👋</h1>
        <p>تابع المواعيد، المرضى المرتبطين بك، والخدمات المتاحة.</p>
      </div>
    </div>
  </div>
</section>

<div class="container">
  <div class="tab">
    <button class="tablinks active" onclick="openTab(event,'appointments')">المواعيد</button>
    <button class="tablinks" onclick="openTab(event,'patients')">المرضى</button>
    <button class="tablinks" onclick="openTab(event,'services')">الخدمات</button>
  </div>
</div>

<!-- المواعيد -->
<div class="container">
  <div id="appointments" class="tabcontent" style="display:block;">
    <div class="block card">
      <h2>المواعيد الخاصة بي</h2>
      <div class="small">مرتبة من الأقرب للأبعد حسب التاريخ والوقت.</div>

      <div class="table-wrap">
        <table>
          <tr>
            <th>المريض</th>
            <th>الخدمة</th>
            <th>التاريخ</th>
            <th>الوقت</th>
            <th>الحالة</th>
            <th>إجراء</th>
          </tr>
          <?php while($a=$appointments->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($a['patient'].' '.$a['lastname']) ?></td>
            <td><?= htmlspecialchars($a['service']) ?></td>
            <td><?= $a['date'] ?></td>
            <td><?= $a['time'] ?></td>
            <td><span class="status <?= $a['status'] ?>"><?= $a['status'] ?></span></td>
            <td>
              <?php if($a['status'] !== 'completed'): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="complete_appointment_id" value="<?= $a['id'] ?>">
                <button class="complete" type="submit">تمت الزيارة</button>
              </form>
              <?php else: ?>
              مكتمل
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- المرضى -->
<div class="container">
  <div id="patients" class="tabcontent">
    <div class="block card">
      <h2>المرضى المرتبطين بي</h2>
      <div class="small">المرضى الذين لديهم مواعيد لديك.</div>

      <div class="table-wrap">
        <table>
          <tr>
            <th>الاسم الأول</th><th>اسم العائلة</th><th>البريد الإلكتروني</th><th>رقم الهاتف</th><th>نوع العلاج</th>
          </tr>
          <?php while($p=$patients->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($p['first_name']) ?></td>
            <td><?= htmlspecialchars($p['last_name']) ?></td>
            <td><?= htmlspecialchars($p['email']) ?></td>
            <td><?= htmlspecialchars($p['phone']) ?></td>
            <td><?= htmlspecialchars($p['treatment']) ?></td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- الخدمات -->
<div class="container">
  <div id="services" class="tabcontent">
    <div class="block card">
      <h2>الخدمات المتاحة</h2>
      <div class="small">عرض الخدمات المتوفرة في النظام.</div>

      <div class="table-wrap">
        <table>
          <tr><th>صورة</th><th>اسم الخدمة</th><th>الوصف</th></tr>
          <?php while($s=$services->fetch_assoc()): ?>
          <tr>
            <td>
              <?php if($s['image']): ?>
                <img src="../uploads/<?= htmlspecialchars($s['image']) ?>" class="service-img">
              <?php else: ?>
                لا توجد صورة
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['description']) ?></td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<script>
function openTab(evt, tabName){
  document.querySelectorAll('.tabcontent').forEach(tc=>tc.style.display='none');
  document.querySelectorAll('.tab button').forEach(b=>b.classList.remove('active'));
  document.getElementById(tabName).style.display='block';
  evt.currentTarget.classList.add('active');
}
</script>

</body>
</html>

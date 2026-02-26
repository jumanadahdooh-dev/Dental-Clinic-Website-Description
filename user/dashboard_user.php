<?php
session_start();
include "../dashboard/db.php";

/* منع الدخول لغير المرضى */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header("Location:../dashboard/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']); 
$username = $_SESSION['username'] ?? 'مريض';

/* جلب بيانات المريض */
$sql = "SELECT * FROM patients WHERE user_id = $user_id";
$result = $connect_db->query($sql);

if (!$result) die("SQL Error: " . $connect_db->error);
$patient = $result->fetch_assoc();
if (!$patient) die("لا يوجد مريض مرتبط بهذا الحساب");

/* جلب المواعيد */
$appointments = $connect_db->query("
    SELECT a.id, s.name AS service, u.username AS doctor, a.date, a.time, a.status, s.price
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    JOIN users u ON a.doctor_id = u.id
    WHERE a.patient_id = {$patient['id']}
    ORDER BY a.date DESC, a.time DESC
");

/* معالجة تحديث البروفايل */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = mysqli_real_escape_string($connect_db, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($connect_db, $_POST['last_name']);
    $email = mysqli_real_escape_string($connect_db, $_POST['email']);
    $phone = mysqli_real_escape_string($connect_db, $_POST['phone']);
    $age = intval($_POST['age']);
    $gender = mysqli_real_escape_string($connect_db, $_POST['gender']);

    $ok1 = $connect_db->query("
        UPDATE patients SET
        first_name='$first_name',
        last_name='$last_name',
        email='$email',
        phone='$phone',
        age=$age,
        gender='$gender'
        WHERE id={$patient['id']}
    ");

    $ok2 = $connect_db->query("
        UPDATE users SET
        username='$first_name $last_name',
        email='$email',
        phone='$phone'
        WHERE id=$user_id
    ");

    if(!$ok1 || !$ok2){
        die("Update Error: " . $connect_db->error);
    }

    header("Location: patient_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لازورد | لوحة المريض</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- ثيم لازورد -->
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/user.css">

</head>

<body>

<!-- Topbar -->
<div class="topbar">
  <div class="container topbar__inner">
    <div class="brand">
      <div class="brand__logo">LZ</div>
      <div class="brand__txt">
        <strong>لازورد</strong>
        <span>لوحة المريض</span>
      </div>
    </div>

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <div class="userchip">
        <div style="width:34px;height:34px;border-radius:14px;background:rgba(14,122,95,.10);border:1px solid rgba(14,122,95,.20);display:flex;align-items:center;justify-content:center;font-weight:900;color:var(--primary-700);">
          🦷
        </div>
        <div>
          <b><?= htmlspecialchars($username) ?></b><br>
          <span>حساب مريض</span>
        </div>
      </div>
      <a class="logout-btn" href="logout.php">تسجيل الخروج</a>
    </div>
  </div>
</div>

<!-- Hero -->
<section class="dash-hero">
  <div class="container dash-hero__wrap">
    <div class="hero-card card">
      <h1>مرحبًا <?= htmlspecialchars($username) ?> 👋</h1>
      <p>هنا تقدر تعدّل بياناتك وتشوف مواعيدك وخدماتك بكل سهولة وبستايل لازورد الموحد.</p>

      <div class="kpis">
        <div class="kpi2">
          <b><?= htmlspecialchars($patient['first_name'] . " " . $patient['last_name']) ?></b>
          <span>الاسم</span>
        </div>
        <div class="kpi2">
          <b><?= htmlspecialchars($patient['phone']) ?></b>
          <span>الهاتف</span>
        </div>
        <div class="kpi2">
          <b><?= htmlspecialchars($patient['age']) ?></b>
          <span>العمر</span>
        </div>
      </div>
    </div>

    <div class="hero-card card" style="background: linear-gradient(135deg, rgba(8,59,47,.94), rgba(14,122,95,.78)); color:#fff; border:none;">
      <h1 style="margin:0 0 8px; font-size:26px;">🦷 العيادة الرقمية</h1>
      <p style="margin:0; color: rgba(255,255,255,.80);">
        تابع مواعيدك، حدّث بياناتك، وخليك على تواصل أسرع مع فريق العيادة.
      </p>
      <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
        <span class="kpi" style="flex:1;"><b><?= (int)($appointments ? $appointments->num_rows : 0) ?></b><span>عدد المواعيد</span></span>
        <span class="kpi" style="flex:1;"><b><?= htmlspecialchars($patient['gender']) ?></b><span>الجنس</span></span>
      </div>
    </div>
  </div>
</section>

<!-- Main -->
<section class="main">
  <div class="container">

    <div class="grid2">

      <!-- Profile -->
      <div class="block card">
        <h2>تعديل البروفايل</h2>
        <div class="small">حدّث بياناتك الأساسية وسيتم تحديثها أيضًا في حساب المستخدم.</div>

        <form method="POST">
          <input type="hidden" name="update_profile" value="1">

          <div class="form-grid">
            <div>
              <label class="label">الاسم الأول</label>
              <input class="input" type="text" name="first_name" value="<?= htmlspecialchars($patient['first_name']) ?>" required>
            </div>

            <div>
              <label class="label">اسم العائلة</label>
              <input class="input" type="text" name="last_name" value="<?= htmlspecialchars($patient['last_name']) ?>" required>
            </div>

            <div>
              <label class="label">البريد الإلكتروني</label>
              <input class="input" type="email" name="email" value="<?= htmlspecialchars($patient['email']) ?>" required>
            </div>

            <div>
              <label class="label">رقم الهاتف</label>
              <input class="input" type="text" name="phone" value="<?= htmlspecialchars($patient['phone']) ?>" required>
            </div>

            <div>
              <label class="label">العمر</label>
              <input class="input" type="number" name="age" value="<?= htmlspecialchars($patient['age']) ?>" required>
            </div>

            <div>
              <label class="label">الجنس</label>
              <select class="select" name="gender" required>
                <option value="ذكر" <?= $patient['gender']=='ذكر'?'selected':'' ?>>ذكر</option>
                <option value="أنثى" <?= $patient['gender']=='أنثى'?'selected':'' ?>>أنثى</option>
              </select>
            </div>
          </div>

          <div class="form-actions">
            <button class="btn btn-primary btn-save" type="submit">حفظ التعديلات</button>
          </div>
        </form>
      </div>

      <!-- Appointments -->
      <div class="block card">
        <h2>مواعيدي</h2>
        <div class="small">قائمة بالمواعيد الخاصة بك مرتبة من الأحدث إلى الأقدم.</div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>الخدمة</th>
                <th>الطبيب</th>
                <th>التاريخ</th>
                <th>الوقت</th>
                <th>الحالة</th>
                <th>السعر</th>
              </tr>
            </thead>
            <tbody>
              <?php if($appointments && $appointments->num_rows > 0): ?>
                <?php while($a = $appointments->fetch_assoc()): ?>
                  <?php
                    $st = htmlspecialchars($a['status']);
                    $cls = 'pending';
                    if ($st === 'confirmed') $cls = 'confirmed';
                    elseif ($st === 'completed') $cls = 'completed';
                    elseif ($st === 'canceled') $cls = 'canceled';
                  ?>
                  <tr>
                    <td><?= htmlspecialchars($a['service']) ?></td>
                    <td><?= htmlspecialchars($a['doctor']) ?></td>
                    <td><?= $a['date'] ?></td>
                    <td><?= $a['time'] ?></td>
                    <td><span class="status <?= $cls ?>"><?= $st ?></span></td>
                    <td class="price"><?= number_format($a['price'],2) ?> ر.س</td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" style="color:var(--muted); font-weight:900; text-align:center; padding: 18px;">
                    لا يوجد مواعيد حتى الآن.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

      </div>

    </div>

  </div>
</section>

</body>
</html>

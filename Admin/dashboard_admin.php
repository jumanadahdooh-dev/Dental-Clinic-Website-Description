<?php
session_start();
include "../dashboard/db.php";

/* منع الدخول لغير الأدمن */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard/login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin';

/* =========================
   معالجة جميع POST
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ================= إضافة خدمة ================= */
    if (isset($_POST['add_service'])) {
        $name = mysqli_real_escape_string($connect_db, $_POST['name']);
        $description = mysqli_real_escape_string($connect_db, $_POST['description']);
        $price = floatval($_POST['price']);
        $image_name = null;

        if (!empty($_FILES['image']['name'])) {
            $allowed = ['image/jpeg','image/jpg'];
            if (!in_array($_FILES['image']['type'], $allowed)) {
                die("فقط صور JPEG مسموحة");
            }
            $image_name = time() . '_' . basename($_FILES['image']['name']);
            $target = "../uploads/";
            if (!file_exists($target)) mkdir($target, 0755, true);
            move_uploaded_file($_FILES['image']['tmp_name'], $target . $image_name);
        }

        $connect_db->query("
            INSERT INTO services (name, description, image, price)
            VALUES ('$name','$description','$image_name',$price)
        ");
    }

    /* ================= تعديل خدمة ================= */
    if (isset($_POST['edit_service_id'])) {
        $id = intval($_POST['edit_service_id']);
        $name = mysqli_real_escape_string($connect_db, $_POST['name']);
        $description = mysqli_real_escape_string($connect_db, $_POST['description']);
        $price = floatval($_POST['price']);

        $img = $connect_db->query("SELECT image FROM services WHERE id=$id")->fetch_assoc();
        $image_name = $img['image'];

        if (!empty($_FILES['image']['name'])) {
            $image_name = time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/" . $image_name);
        }

        $connect_db->query("
            UPDATE services
            SET name='$name', description='$description', image='$image_name', price=$price
            WHERE id=$id
        ");
    }

    /* ================= حذف خدمة ================= */
    if (isset($_POST['delete_service_id'])) {
        $id = intval($_POST['delete_service_id']);
        $connect_db->query("DELETE FROM services WHERE id=$id");
    }

    /* ================= إضافة موعد ================= */
    if (isset($_POST['add_appointment'])) {
        $connect_db->query("
            INSERT INTO appointments (patient_id, doctor_id, service_id, date, time, status)
            VALUES (
                ".intval($_POST['patient_id']).",
                ".intval($_POST['doctor_id']).",
                ".intval($_POST['service_id']).",
                '{$_POST['date']}',
                '{$_POST['time']}',
                'pending'
            )
        ");
    }

    /* ================= موافقة على طلب ================= */
    if (isset($_POST['approve_id'])) {
        $id = intval($_POST['approve_id']);

        $stmt = $connect_db->prepare("SELECT * FROM requests WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();

        if ($request) {
            $password_hash = $request['password']; // جاهزة مشفّرة من الطلب

            $username_new = $request['first_name'] . ' ' . $request['last_name'];

            $stmt = $connect_db->prepare("
                INSERT INTO users (username,email,password,role,phone)
                VALUES (?,?,?,?,?)
            ");
            $stmt->bind_param(
                "sssss",
                $username_new,
                $request['email'],
                $password_hash,
                $request['role'],
                $request['phone']
            );
            $stmt->execute();

            // حذف الطلب بعد الموافقة
            $stmt = $connect_db->prepare("DELETE FROM requests WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }

    /* ================= رفض الطلب ================= */
    if (isset($_POST['reject_id'])) {
        $id = intval($_POST['reject_id']);
        $connect_db->query("DELETE FROM requests WHERE id=$id");
    }

    header("Location: dashboard_admin.php");
    exit;
}

/* =========================
   إحصائيات سريعة
========================= */
$total_doctors = $connect_db
    ->query("SELECT COUNT(*) AS c FROM users WHERE role='doctor'")
    ->fetch_assoc()['c'];

$total_patients_without_appointment = $connect_db
    ->query("SELECT COUNT(*) AS c FROM patients WHERE id NOT IN (SELECT patient_id FROM appointments)")
    ->fetch_assoc()['c'];

$total_services = $connect_db
    ->query("SELECT COUNT(*) AS c FROM services")
    ->fetch_assoc()['c'];

$total_appointments = $connect_db
    ->query("SELECT COUNT(*) AS c FROM appointments")
    ->fetch_assoc()['c'];

$total_requests = $connect_db
    ->query("SELECT COUNT(*) AS c FROM requests")
    ->fetch_assoc()['c'];

/* =========================
   جلب البيانات
========================= */
$patients = $connect_db->query("SELECT * FROM patients");
$patients_no_appointment = $connect_db->query("SELECT * FROM patients WHERE id NOT IN (SELECT patient_id FROM appointments)");
$doctors = $connect_db->query("SELECT * FROM users WHERE role='doctor'");
$services = $connect_db->query("SELECT * FROM services");
$appointments = $connect_db->query("
    SELECT a.id, p.first_name AS patient, u.username AS doctor, s.name AS service, a.date, a.time, a.status
    FROM appointments a
    JOIN patients p ON a.patient_id=p.id
    JOIN users u ON a.doctor_id=u.id
    JOIN services s ON a.service_id=s.id
");
$requests = $connect_db->query("SELECT * FROM requests ORDER BY id DESC");

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة الأدمن | لازورد</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/admin.css">
</head>

<body>

<!-- Topbar -->
<div class="topbar">
  <div class="container topbar__inner">
    <div class="brand">
      <div class="brand__logo">LZ</div>
      <div class="brand__txt">
        <strong>لازورد</strong>
        <span>لوحة تحكم الأدمن</span>
      </div>
    </div>

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <div class="userchip">
        <div style="width:34px;height:34px;border-radius:14px;background:rgba(14,122,95,.10);border:1px solid rgba(14,122,95,.20);display:flex;align-items:center;justify-content:center;font-weight:900;color:var(--primary-700);">
          👤
        </div>
        <div>
          <b><?= htmlspecialchars($username) ?></b><br>
          <span>صلاحية: Admin</span>
        </div>
      </div>
      <a class="logout" href="logout.php">تسجيل الخروج</a>
    </div>
  </div>
</div>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <div class="hero__row">
      <div>
        <h1>إدارة العيادة بشكل ذكي</h1>
        <p>خدمات • مواعيد • أطباء • طلبات • مرضى</p>
      </div>
    </div>
  </div>
</section>

<!-- Summary -->
<section class="summary">
  <div class="container">
    <div class="summary-grid">
      <div class="stat card"><b><?= $total_doctors ?></b><span>الأطباء</span></div>
      <div class="stat card"><b><?= $total_patients_without_appointment ?></b><span>المرضى بدون موعد</span></div>
      <div class="stat card"><b><?= $total_services ?></b><span>الخدمات</span></div>
      <div class="stat card"><b><?= $total_appointments ?></b><span>المواعيد</span></div>
      <div class="stat card"><b><?= $total_requests ?></b><span>الطلبات</span></div>
    </div>
  </div>
</section>

<div class="container">
  <div class="tab">
    <button type="button" class="tablinks active" onclick="openTab(event,'patients')">المرضى</button>
    <button type="button" class="tablinks" onclick="openTab(event,'services')">الخدمات</button>
    <button type="button" class="tablinks" onclick="openTab(event,'appointments')">المواعيد</button>
    <button type="button" class="tablinks" onclick="openTab(event,'doctors')">الأطباء</button>
    <button type="button" class="tablinks" onclick="openTab(event,'requests')">طلبات</button>
  </div>
</div>

<!-- المرضى -->
<div class="container">
  <div id="patients" class="tabcontent" style="display:block;">
    <div class="block card">
      <h2>المرضى</h2>

      <div class="table-wrap">
        <table>
          <tr>
            <th>الاسم الأول</th><th>اسم العائلة</th><th>البريد الإلكتروني</th><th>رقم الهاتف</th><th>نوع العلاج</th>
          </tr>
          <?php while($p = $patients->fetch_assoc()): ?>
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
      <h2>الخدمات</h2>

      <div class="actions-row">
        <button id="addServiceBtn" class="btnx btnx-primary" type="button">إضافة خدمة جديدة</button>
      </div>

      <form id="addServiceForm" class="toggle-form" action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_service" value="1">
        <input type="text" name="name" placeholder="اسم الخدمة" required>
        <input type="text" name="description" placeholder="وصف الخدمة">
        <input type="number" step="0.01" name="price" placeholder="سعر الخدمة" required>
        <input type="file" name="image" accept="image/jpeg" required>
        <button type="submit" class="btnx btnx-primary">حفظ الخدمة</button>
      </form>

      <div class="table-wrap" style="margin-top:14px;">
        <table>
          <tr><th>صورة</th><th>اسم الخدمة</th><th>الوصف</th><th>السعر</th><th>إجراءات</th></tr>
          <?php $services->data_seek(0); while($s = $services->fetch_assoc()): ?>
          <tr>
            <td><?php if($s['image']): ?><img src="../uploads/<?= htmlspecialchars($s['image']) ?>" class="service-img"><?php else: ?>لا توجد صورة<?php endif; ?></td>
            <td><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['description']) ?></td>
            <td><?= number_format($s['price'],2) ?> ر.س</td>

            <td>
              <button class="edit" type="button">تعديل</button>

              <form class="toggle-form" action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_service_id" value="<?= $s['id'] ?>">
                <input type="text" name="name" value="<?= htmlspecialchars($s['name']) ?>" required>
                <input type="text" name="description" value="<?= htmlspecialchars($s['description']) ?>">
                <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($s['price']) ?>" required>
                <input type="file" name="image" accept="image/jpeg">
                <button type="submit" class="btnx btnx-primary">حفظ التعديل</button>
              </form>

              <form action="" method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذه الخدمة؟');">
                <input type="hidden" name="delete_service_id" value="<?= $s['id'] ?>">
                <button class="delete" type="submit">حذف</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- المواعيد -->
<div class="container">
  <div id="appointments" class="tabcontent">
    <div class="block card">
      <h2>المواعيد</h2>

      <div class="actions-row">
        <button id="addAppointmentBtn" class="btnx btnx-primary" type="button">إضافة موعد</button>
      </div>

      <form id="addAppointmentForm" class="toggle-form" method="POST">
        <input type="hidden" name="add_appointment" value="1">

        <select name="patient_id" required>
          <option value="">اختر المريض</option>
          <?php while($p=$patients_no_appointment->fetch_assoc()): ?>
          <option value="<?= $p['id'] ?>">
            <?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?>
          </option>
          <?php endwhile; ?>
        </select>

        <select name="doctor_id" required>
          <option value="">اختر الطبيب</option>
          <?php $doctors->data_seek(0); while($d=$doctors->fetch_assoc()): ?>
          <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['username']) ?></option>
          <?php endwhile; ?>
        </select>

        <select name="service_id" required>
          <option value="">اختر الخدمة</option>
          <?php $services->data_seek(0); while($s=$services->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
          <?php endwhile; ?>
        </select>

        <input type="date" name="date" required>
        <input type="time" name="time" required>
        <button type="submit" class="btnx btnx-primary">حفظ الموعد</button>
      </form>

      <div class="table-wrap" style="margin-top:14px;">
        <table>
          <tr>
            <th>المريض</th>
            <th>الطبيب</th>
            <th>الخدمة</th>
            <th>التاريخ</th>
            <th>الوقت</th>
            <th>الحالة</th>
            <th>إجراء</th>
          </tr>

          <?php $appointments->data_seek(0); while($a=$appointments->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($a['patient']) ?></td>
            <td><?= htmlspecialchars($a['doctor']) ?></td>
            <td><?= htmlspecialchars($a['service']) ?></td>
            <td><?= $a['date'] ?></td>
            <td><?= $a['time'] ?></td>
            <td>
              <span class="status <?= $a['status'] ?>"><?= $a['status'] ?></span>
            </td>
            <td>
              <?php if($a['status'] !== 'completed'): ?>
              <form method="POST" style="display:inline" onsubmit="return confirm('حذف الموعد؟');">
                <input type="hidden" name="delete_appointment_id" value="<?= $a['id'] ?>">
                <button class="delete" type="submit">حذف</button>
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

<!-- الأطباء -->
<div class="container">
  <div id="doctors" class="tabcontent">
    <div class="block card">
      <h2>الأطباء</h2>

      <div class="table-wrap">
        <table>
          <tr><th>الاسم</th><th>البريد الإلكتروني</th></tr>
          <?php $doctors->data_seek(0); while($d = $doctors->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($d['username']) ?></td>
            <td><?= htmlspecialchars($d['email']) ?></td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- الطلبات -->
<div class="container">
  <div id="requests" class="tabcontent">
    <div class="block card">
      <h2>طلبات الأطباء وموظفي الاستقبال</h2>

      <div class="table-wrap">
        <table>
          <tr>
            <th>الاسم</th><th>البريد</th><th>رقم الهاتف</th>
            <th>العيادة</th><th>الدور</th><th>إجراء</th>
          </tr>

          <?php while($r = $requests->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
            <td><?= htmlspecialchars($r['email']) ?></td>
            <td><?= htmlspecialchars($r['phone']) ?></td>
            <td><?= htmlspecialchars($r['clinic_name']) ?></td>
            <td><?= htmlspecialchars($r['role']) ?></td>

            <td>
              <form method="POST" style="display:inline">
                <input type="hidden" name="approve_id" value="<?= $r['id'] ?>">
                <button type="submit" class="btnx btnx-primary">موافقة</button>
              </form>

              <form method="POST" style="display:inline">
                <input type="hidden" name="reject_id" value="<?= $r['id'] ?>">
                <button type="submit" class="delete">رفض</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>

    </div>
  </div>
</div>

<script>
function openTab(evt, tabName){
  evt.preventDefault();
  document.querySelectorAll('.tabcontent').forEach(tc => tc.style.display = 'none');
  document.querySelectorAll('.tab button').forEach(b => b.classList.remove('active'));
  document.getElementById(tabName).style.display = 'block';
  evt.currentTarget.classList.add('active');
}

// ===== حماية من null =====
const addServiceBtn = document.getElementById('addServiceBtn');
if(addServiceBtn){
  addServiceBtn.addEventListener('click', () => {
    const f = document.getElementById('addServiceForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
  });
}

const addAppointmentBtn = document.getElementById('addAppointmentBtn');
if(addAppointmentBtn){
  addAppointmentBtn.addEventListener('click', () => {
    const f = document.getElementById('addAppointmentForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
  });
}

document.querySelectorAll('.edit').forEach(b => {
  b.addEventListener('click', (e) => {
    e.preventDefault();
    const f = b.nextElementSibling;
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
  });
});
</script>

</body>
</html>

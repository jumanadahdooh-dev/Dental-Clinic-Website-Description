<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "smilecare";

// إنشاء اتصال مؤقت فقط لإنشاء القاعدة إذا لم توجد
$temp_conn = mysqli_connect($host, $username, $password);
if (!$temp_conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// إنشاء القاعدة إذا لم تكن موجودة
$sql = "CREATE DATABASE IF NOT EXISTS $database";
if (!mysqli_query($temp_conn, $sql)) {
    die("Error creating database: " . mysqli_error($temp_conn));
}
mysqli_close($temp_conn);

// الآن الاتصال بالقاعدة
$connect_db = mysqli_connect($host, $username, $password, $database);
if (!$connect_db) {
    die("Database connection failed: " . mysqli_connect_error());
}

// إنشاء جدول users
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'doctor', 'patient') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;";
mysqli_query($connect_db, $sql_users);

// إنشاء جدول requests
$sql_requests = "CREATE TABLE IF NOT EXISTS requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    clinic_name VARCHAR(255) NOT NULL,
    role ENUM('doctor','staff') NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;";
mysqli_query($connect_db, $sql_requests);

// إنشاء جدول patients
$sql_patients = "CREATE TABLE IF NOT EXISTS patients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    age INT(3) NOT NULL,
    treatment VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
mysqli_query($connect_db, $sql_patients);

// إنشاء جدول services
$sql_services = "CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    temp_password VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;";
mysqli_query($connect_db, $sql_services);

// إنشاء جدول appointments
$sql_appointments = "CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','canceled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
mysqli_query($connect_db, $sql_appointments);

?>

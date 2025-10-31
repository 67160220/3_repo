<?php
require __DIR__ . '/config_mysqli.php';
session_start();

if($_SERVER['REQUEST_METHOD']!=='POST'){
    header('Location: login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$pass = $_POST['password'] ?? '';

if($email==='' || $pass===''){
    $_SESSION['flash']='Email และ Password จำเป็นต้องกรอก';
    header('Location: login.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT id, email, password_hash, display_name FROM Users WHERE email=? LIMIT 1");
$stmt->bind_param("s",$email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if(!$user || !password_verify($pass,$user['password_hash'])){
    $_SESSION['flash']='Email หรือ Password ไม่ถูกต้อง';
    header('Location: login.php');
    exit;
}

// Login success
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['display_name'] ?: $user['email'];

// Update last_login
$stmt2 = $mysqli->prepare("UPDATE Users SET last_login=NOW() WHERE id=?");
$stmt2->bind_param("i",$_SESSION['user_id']);
$stmt2->execute();
$stmt2->close();

// Redirect to dashboard
header('Location: dashboard.php');
exit;

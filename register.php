<?php
require __DIR__ . '/config_mysqli.php';
session_start();

// สร้าง CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ฟังก์ชันป้องกัน XSS
function e($str){ return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ตรวจ CSRF
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Invalid CSRF token';
    }

    $email = trim($_POST['email'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email ไม่ถูกต้อง';
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'ชื่อ–นามสกุลไม่เกิน 100 ตัวอักษร';
    if (strlen($password) < 8) $errors[] = 'รหัสผ่านต้อง 8 ตัวอักษรขึ้นไป';

    // ตรวจ email ซ้ำ
    if (!$errors) {
        $stmt = $mysqli->prepare("SELECT 1 FROM Users WHERE email=? LIMIT 1");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows>0) $errors[] = 'Email นี้ถูกใช้แล้ว';
        $stmt->close();
    }

    // บันทึก
    if (!$errors) {
        $hash = password_hash($password,PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO Users (email, display_name, password_hash) VALUES (?,?,?)");
        $stmt->bind_param("sss",$email,$name,$hash);
        if ($stmt->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: login.php?registered=1');
            exit;
        } else {
            $errors[] = 'ไม่สามารถบันทึกข้อมูลได้';
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>⚡ Register - Cyberpunk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh; display:flex; justify-content:center; align-items:center; margin:0; font-family:"Orbitron",sans-serif; background: radial-gradient(circle at top,#0a0f2c 0%,#050617 100%); color:#e2e8f0; overflow:hidden;}
canvas#bgMatrix{position:fixed; top:0; left:0; width:100%; height:100%; z-index:-1;}
.card.register-card{max-width:420px; width:100%; background: rgba(10,20,40,0.7); border:2px solid; border-image: linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1; border-radius:1rem; box-shadow:0 0 25px rgba(88,101,242,0.25); backdrop-filter: blur(8px); padding:2rem; text-align:center; animation: neonBorder 4s linear infinite;}
@keyframes neonBorder{0%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;}50%{border-image:linear-gradient(90deg,#f472b6,#facc15,#8b5cf6,#06b6d4) 1;}100%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;}}
h1.h4{color:#60a5fa; text-shadow:0 0 10px #60a5fa,0 0 20px #3b82f6; margin-bottom:16px;}
input.form-control{background: rgba(88,101,242,0.15); border:1px solid rgba(88,101,242,0.4); color:#e0e7ff; font-family:"Orbitron",sans-serif; box-shadow:0 0 8px rgba(88,101,242,0.5) inset; margin-bottom:12px; transition:.3s;}
input.form-control:focus{border-color:#f472b6; box-shadow:0 0 12px #f472b6 inset,0 0 12px #8b5cf6; outline:none;}
.btn-primary{background: linear-gradient(90deg,#8b5cf6,#06b6d4); border:none; font-weight:600; text-shadow:0 0 5px rgba(255,255,255,0.5); box-shadow:0 0 15px rgba(147,51,234,0.6); transition:.3s;}
.btn-primary:hover{background: linear-gradient(90deg,#f472b6,#facc15); box-shadow:0 0 25px rgba(240,72,182,0.7);}
.alert.success{background: rgba(0,255,0,0.2); color:#0aff85; border:none; box-shadow:0 0 8px #0aff85; padding:12px 14px; border-radius:12px; margin-bottom:12px; font-size:14px;}
.alert.error{background: rgba(255,0,0,0.2); color:#ff6b6b; border:none; box-shadow:0 0 8px #ff6b6b; padding:12px 14px; border-radius:12px; margin-bottom:12px; font-size:14px;}
.mb-3 {color: rgba(211, 211, 211, 0.79);}
</style>
</head>
<body>
<canvas id="bgMatrix"></canvas>
<div class="card register-card">
<h1 class="h4">สมัครสมาชิก</h1>

<?php if($errors): ?>
<div class="alert error"><?php foreach($errors as $m) echo e($m).'<br>'; ?></div>
<?php endif; ?>

<form method="post" action="">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="mb-3"><label>Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
<div class="mb-3"><label>ชื่อ–นามสกุล</label><input class="form-control" type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>" required></div>
<div class="mb-3"><label>Password</label><input class="form-control" type="password" name="password" required></div>
<button class="btn btn-primary" type="submit">สมัครสมาชิก</button>
</form>
</div>

<script>
const canvas = document.getElementById("bgMatrix");
const ctx = canvas.getContext("2d");
canvas.width = window.innerWidth;
canvas.height = window.innerHeight;
const cols = Math.floor(canvas.width / 20);
const ypos = Array(cols).fill(0);
function matrix() {
    ctx.fillStyle = "rgba(10,10,20,0.05)";
    ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.fillStyle = "#0ff";
    ctx.font = "15px monospace";
    for(let i=0;i<cols;i++){
        const text = String.fromCharCode(33+Math.random()*94);
        ctx.fillText(text,i*20,ypos[i]*20);
        if(ypos[i]*20>canvas.height && Math.random()>0.975) ypos[i]=0;
        ypos[i]++;
    }
}
setInterval(matrix,50);
</script>
</body>
</html>

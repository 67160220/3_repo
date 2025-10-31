<?php
require __DIR__ . '/config_mysqli.php';
session_start();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>⚡ Login - Cyberpunk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh; display:flex; justify-content:center; align-items:center; margin:0; font-family:"Orbitron",sans-serif; background: radial-gradient(circle at top,#0a0f2c 0%,#050617 100%); color:#e2e8f0; overflow:hidden;}
canvas#bgMatrix{position:fixed; top:0; left:0; width:100%; height:100%; z-index:-1;}
.login-card{max-width:420px; width:100%; background: rgba(10,20,40,0.7); border:2px solid; border-image: linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1; border-radius:1rem; box-shadow:0 0 25px rgba(88,101,242,0.25); backdrop-filter: blur(8px); padding:2rem; text-align:center; animation: neonBorder 4s linear infinite;}
@keyframes neonBorder{0%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;}50%{border-image:linear-gradient(90deg,#f472b6,#facc15,#8b5cf6,#06b6d4) 1;}100%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;}}
h1.h4{color:#60a5fa; text-shadow:0 0 10px #60a5fa,0 0 20px #3b82f6; margin-bottom:16px;}
input.form-control{background: rgba(88,101,242,0.15); border:1px solid rgba(88,101,242,0.4); color:#e0e7ff; font-family:"Orbitron",sans-serif; box-shadow:0 0 8px rgba(88,101,242,0.5) inset; margin-bottom:12px; transition:.3s;}
input.form-control:focus{border-color:#f472b6; box-shadow:0 0 12px #f472b6 inset,0 0 12px #8b5cf6; outline:none;}
.btn-primary{background: linear-gradient(90deg,#8b5cf6,#06b6d4); border:none; font-weight:600; text-shadow:0 0 5px rgba(255,255,255,0.5); box-shadow:0 0 15px rgba(147,51,234,0.6); transition:.3s;}
.btn-primary:hover{background: linear-gradient(90deg,#f472b6,#facc15); box-shadow:0 0 25px rgba(240,72,182,0.7);}
.alert.success{background: rgba(0,255,0,0.2); color:#0aff85; border:none; box-shadow:0 0 8px #0aff85; padding:12px 14px; border-radius:12px; margin-bottom:12px; font-size:14px;}
.alert.error{background: rgba(255,0,0,0.2); color:#ff6b6b; border:none; box-shadow:0 0 8px #ff6b6b; padding:12px 14px; border-radius:12px; margin-bottom:12px; font-size:14px;}
.lbl {color: rgba(211, 211, 211, 0.79);}
</style>
</head>
<body>
<canvas id="bgMatrix"></canvas>
<div class="card login-card">
<h1 class="h4">Welcome 👋</h1>

<?php
if (!empty($_SESSION['flash'])) {
    echo '<div class="alert error">'.htmlspecialchars($_SESSION['flash']).'</div>';
    unset($_SESSION['flash']);
}
if(!empty($_GET['registered'])) {
    echo '<div class="alert success">สมัครสมาชิกสำเร็จ! กรุณาล็อกอิน</div>';
}
?>

<form method="post" action="login_process.php" novalidate>
<div class="mb-3">
<label class="lbl">Email</label>
<input class="form-control" type="email" name="email" required>
</div>
<div class="mb-3">
<label class="lbl">Password</label>
<input class="form-control" type="password" name="password" required>
</div>
<button class="btn btn-primary w-100">Sign in</button>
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

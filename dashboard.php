<?php
require_once __DIR__ . '/config_mysqli.php';
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

function fetch_all($mysqli,$sql){
  $res=$mysqli->query($sql);
  if(!$res) return [];
  $rows=[];
  while($r=$res->fetch_assoc()) $rows[]=$r;
  $res->free();
  return $rows;
}

function nf($n){ return number_format((float)$n,2); }

$monthly      = fetch_all($mysqli,"SELECT ym, net_sales FROM v_monthly_sales");
$category     = fetch_all($mysqli,"SELECT category, net_sales FROM v_sales_by_category");
$region       = fetch_all($mysqli,"SELECT region, net_sales FROM v_sales_by_region");
$topProducts  = fetch_all($mysqli,"SELECT product_name, qty_sold, net_sales FROM v_top_products LIMIT 10");
$payment      = fetch_all($mysqli,"SELECT payment_method, net_sales FROM v_payment_share");
$hourly       = fetch_all($mysqli,"SELECT hour_of_day, net_sales FROM v_hourly_sales");
$newReturning = fetch_all($mysqli,"SELECT date_key, new_customer_sales, returning_sales FROM v_new_vs_returning ORDER BY date_key");

$kpis = fetch_all($mysqli,"
  SELECT
  (SELECT SUM(net_amount) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS sales_30d,
  (SELECT SUM(quantity) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS qty_30d,
  (SELECT COUNT(DISTINCT customer_id) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS buyers_30d
");
$kpi = $kpis ? $kpis[0] : ['sales_30d'=>0,'qty_30d'=>0,'buyers_30d'=>0];
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>⚡ Retail DW Cyber Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&display=swap" rel="stylesheet">
<style>
body {
  background: radial-gradient(circle at top, #0a0f2c 0%, #050617 100%);
  color: #e2e8f0;
  font-family: "Orbitron", sans-serif;
  overflow-x:hidden;
  position: relative;
}
canvas#bgMatrix { position: fixed; top:0; left:0; width:100%; height:100%; z-index:-1; }
.card { background: rgba(10,20,40,0.6); border: 1px solid rgba(88,101,242,0.5); border-radius: 1rem; box-shadow: 0 0 25px rgba(88,101,242,0.25); backdrop-filter: blur(6px); transition: transform 0.3s ease, box-shadow 0.3s ease; }
.card:hover { transform: translateY(-5px); box-shadow: 0 0 35px rgba(147,51,234,0.6); }
h2,h4,h5 { color: #a5b4fc; text-shadow: 0 0 10px rgba(165,180,252,0.5); }
.kpi { font-size: 2.2rem; color: #38bdf8; text-shadow: 0 0 15px #38bdf8, 0 0 25px #8b5cf6; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100% { text-shadow:0 0 15px #38bdf8,0 0 25px #8b5cf6;} 50% { text-shadow:0 0 30px #06b6d4,0 0 40px #a78bfa;} }
.subtext { color: #94a3b8; }
.grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); }
canvas { max-height:380px; }
.neon-border { border-image: linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1; border-width: 2px; border-style: solid; animation: neonBorder 4s linear infinite; }
@keyframes neonBorder { 0%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;} 50%{border-image:linear-gradient(90deg,#f472b6,#facc15,#8b5cf6,#06b6d4) 1;} 100%{border-image:linear-gradient(90deg,#8b5cf6,#06b6d4,#f472b6,#facc15) 1;} }
select.form-select-sm { background-color: rgba(88,101,242,0.15); color: #e0e7ff; border: 1px solid rgba(88,101,242,0.4); font-family: "Orbitron", sans-serif; }
.glow-text { color:#60a5fa; text-shadow:0 0 10px #60a5fa, 0 0 20px #3b82f6; }
footer { text-align:center; margin-top:2rem; color:#64748b; font-size:.8rem; }

.btn-logout {
  background: linear-gradient(90deg,#f472b6,#facc15);
  border:none;
  font-weight:600;
  color:#fff;
  text-shadow:0 0 5px rgba(255,255,255,0.5);
  box-shadow:0 0 10px rgba(240,72,182,0.5);
  border-radius:0.5rem;
  padding:0.4rem 1rem;
  transition:.3s;
}
.btn-logout:hover {
  background: linear-gradient(90deg,#8b5cf6,#06b6d4);
  box-shadow:0 0 15px rgba(147,51,234,0.7);
}
</style>
</head>
<body class="p-3 p-md-4">
<canvas id="bgMatrix"></canvas>

<div class="container-fluid">

  <!-- Logout button -->
  <div class="d-flex justify-content-end mb-3">
    <form method="post" action="logout.php">
      <button type="submit" class="btn-logout">Logout</button>
    </form>
  </div>

  <div class="text-center mb-4">
    <h2 class="fw-bold glow-text">⚡ RETAIL DW CYBER DASHBOARD</h2>
    <div class="subtext">อัปเดตล่าสุด: <?= date('d/m/Y H:i') ?></div>
  </div>

  <!-- KPI -->
  <div class="grid mb-4">
    <div class="card p-4 text-center neon-border">
      <h5>ยอดขาย 30 วัน</h5>
      <div class="kpi">฿<?= nf($kpi['sales_30d']) ?></div>
    </div>
    <div class="card p-4 text-center neon-border">
      <h5>จำนวนขาย</h5>
      <div class="kpi"><?= number_format($kpi['qty_30d']) ?> ชิ้น</div>
    </div>
    <div class="card p-4 text-center neon-border">
      <h5>ลูกค้าที่ซื้อ</h5>
      <div class="kpi"><?= number_format($kpi['buyers_30d']) ?> คน</div>
    </div>
  </div>

  <!-- Trend Chart -->
  <h4 class="mb-3 glow-text">📈 แนวโน้มยอดขาย (2 ปี)</h4>
  <div class="card p-3 neon-border position-relative">
    <canvas id="chartMonthly"></canvas>
  </div>

  <!-- Distribution -->
  <h4 class="mt-4 glow-text">📊 การกระจายยอดขาย</h4>
  <div class="grid mb-4">
    <div class="card p-3 neon-border"><h5>ตามหมวดสินค้า</h5><canvas id="chartCategory"></canvas></div>
    <div class="card p-3 neon-border"><h5>ตามภูมิภาค</h5><canvas id="chartRegion"></canvas></div>
    <div class="card p-3 neon-border"><h5>ตามวิธีชำระเงิน</h5><canvas id="chartPayment"></canvas></div>
  </div>

  <h4 class="mt-4 glow-text">💎 Top 10 สินค้าขายดี</h4>
  <div class="card p-3 neon-border mb-4"><canvas id="chartTopProducts"></canvas></div>

  <footer>🪩 Cyberpunk Retail Dashboard • <?= date('Y') ?></footer>
</div>

<script>
const monthly = <?= json_encode($monthly) ?>;
const category = <?= json_encode($category) ?>;
const region = <?= json_encode($region) ?>;
const topProducts = <?= json_encode($topProducts) ?>;
const payment = <?= json_encode($payment) ?>;

Chart.defaults.color = '#cbd5e1';
Chart.defaults.borderColor = 'rgba(255,255,255,.08)';

const toXY = (a,x,y)=>({labels:a.map(o=>o[x]),values:a.map(o=>parseFloat(o[y]))});

// === Monthly Trend Chart ===
(() => {
  const ctx = document.getElementById('chartMonthly').getContext('2d');
  const {labels, values} = toXY(monthly,'ym','net_sales');
  const gradient = ctx.createLinearGradient(0,0,0,400);
  gradient.addColorStop(0,'rgba(147,51,234,0.8)');
  gradient.addColorStop(0.3,'rgba(6,182,212,0.6)');
  gradient.addColorStop(1,'rgba(6,182,212,0.05)');
  new Chart(ctx,{
    type:'line',
    data:{labels,datasets:[{
      label:'ยอดขาย (฿)',
      data:values,
      borderColor:'#a78bfa',
      backgroundColor:gradient,
      fill:true,
      tension:0.5,
      borderWidth:4,
      pointRadius:6,
      pointHoverRadius:8,
      pointBackgroundColor:'#f472b6',
      pointBorderColor:'#fff',
      pointBorderWidth:2
    }]},
    options:{
      responsive:true,
      animation:{duration:2000,easing:'easeInOutQuart'},
      plugins:{
        legend:{labels:{color:'#cbd5e1',font:{size:14,weight:'700'}}},
        tooltip:{
          backgroundColor:'rgba(10,10,25,0.9)',
          borderColor:'#8b5cf6',
          borderWidth:2,
          bodyColor:'#e0e7ff',
          titleColor:'#a78bfa',
          callbacks:{label:ctx=>' ฿'+parseFloat(ctx.formattedValue).toLocaleString()}
        }
      },
      scales:{
        x:{ticks:{color:'#60a5fa'},grid:{color:'rgba(147,51,234,0.15)'}},
        y:{ticks:{color:'#60a5fa',callback:v=>'฿'+v.toLocaleString()},grid:{color:'rgba(147,51,234,0.05)'}}
      }
    }
  });
})();

// Pie & Bar Charts
(() => {
  const {labels,values}=toXY(category,'category','net_sales');
  new Chart(chartCategory,{type:'doughnut',data:{labels,datasets:[{data:values,backgroundColor:['#8b5cf6','#06b6d4','#38bdf8','#f472b6','#facc15']}]},options:{plugins:{legend:{position:'bottom',labels:{color:'#e0e7ff'}}}}});
})();
(() => {
  const {labels,values}=toXY(region,'region','net_sales');
  new Chart(chartRegion,{type:'bar',data:{labels,datasets:[{data:values,backgroundColor:'#06b6d4'}]},options:{scales:{x:{ticks:{color:'#cbd5e1'}},y:{beginAtZero:true,ticks:{color:'#60a5fa'}}}}});
})();
(() => {
  const {labels,values}=toXY(payment,'payment_method','net_sales');
  new Chart(chartPayment,{type:'pie',data:{labels,datasets:[{data:values,backgroundColor:['#a78bfa','#34d399','#fbbf24','#f87171']}]},options:{plugins:{legend:{position:'bottom',labels:{color:'#e0e7ff'}}}}});
})();
(() => {
  const labels=topProducts.map(o=>o.product_name);
  const qty=topProducts.map(o=>parseInt(o.qty_sold));
  new Chart(chartTopProducts,{type:'bar',data:{labels,datasets:[{data:qty,backgroundColor:'#8b5cf6'}]},options:{indexAxis:'y',scales:{x:{ticks:{color:'#cbd5e1'}},y:{ticks:{color:'#cbd5e1'}}}}});
})();

// Matrix Background Effect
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
  for (let i=0; i<cols; i++) {
    const text = String.fromCharCode(33+Math.random()*94);
    ctx.fillText(text,i*20,ypos[i]*20);
    if(ypos[i]*20 > canvas.height && Math.random() > 0.975) ypos[i]=0;
    ypos[i]++;
  }
}
setInterval(matrix,50);
</script>
</body>
</html>

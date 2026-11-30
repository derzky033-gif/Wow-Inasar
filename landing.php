<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WOW Inasal</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{--green:#1e5631;--green-dark:#163f23;--gold:#f2b705;--cream:#fff7ec;--ink:#22302a;--muted:#5f6b63}
body{font-family:'Segoe UI',system-ui,-apple-system,sans-serif;background:var(--cream);color:var(--ink);line-height:1.6}
a{text-decoration:none;color:inherit}

.topbar{display:flex;align-items:center;justify-content:space-between;padding:18px 48px;background:#fff;border-bottom:4px solid var(--gold)}
.logo{display:flex;align-items:center;gap:12px}
.logo-mark{width:46px;height:46px;border-radius:50%;background:var(--green);color:var(--gold);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:22px}
.logo strong{display:block;font-size:19px;color:var(--green)}
.logo small{color:var(--muted);font-size:13px}
.topbar nav{display:flex;gap:28px}
.topbar nav a{font-weight:600;color:var(--green);font-size:15px}
.topbar nav a:hover{color:var(--gold)}

.hero{display:grid;grid-template-columns:1.2fr 1fr;gap:56px;align-items:center;max-width:1180px;margin:0 auto;padding:90px 40px}
.tag{display:inline-block;padding:6px 14px;border-radius:999px;background:#fde9a8;color:var(--green);font-size:13px;font-weight:700;margin-bottom:20px}
.hero h1{font-size:52px;line-height:1.15;color:var(--green);margin-bottom:20px}
.hero h1 em{font-style:normal;color:var(--gold);-webkit-text-stroke:0.5px var(--green)}
.hero p{font-size:18px;color:var(--muted);margin-bottom:34px;max-width:520px}
.cta{display:inline-flex;align-items:center;gap:12px;padding:18px 40px;border-radius:14px;background:var(--green);color:#fff;font-size:18px;font-weight:700;box-shadow:0 10px 24px rgba(30,86,49,.25);transition:background .2s,transform .2s}
.cta:hover{background:var(--green-dark);transform:translateY(-2px)}

.hero-card{background:#fff;border-radius:22px;padding:34px;box-shadow:0 18px 40px rgba(34,48,42,.10);border-top:6px solid var(--gold)}
.hero-card h3{font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:18px}
.hc-row{display:flex;justify-content:space-between;gap:16px;padding:16px 0;border-bottom:1px dashed #e4e0d4;font-size:16px}
.hc-row:last-child{border-bottom:none}
.hc-row b{color:var(--green);white-space:nowrap}

.how{background:var(--green);color:#fff;padding:90px 40px;text-align:center}
.how h2{font-size:36px;margin-bottom:50px}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:30px;max-width:1080px;margin:0 auto}
.step span{display:inline-flex;align-items:center;justify-content:center;width:58px;height:58px;border-radius:50%;background:var(--gold);color:var(--green);font-size:22px;font-weight:800;margin-bottom:18px}
.step h3{font-size:22px;margin-bottom:8px}
.step p{color:#d5e6da;font-size:16px}

.footer{background:#fff;text-align:center;padding:30px;color:var(--muted);font-size:15px;border-top:4px solid var(--gold)}

@media (max-width:900px){
.hero{grid-template-columns:1fr;padding:60px 24px;gap:40px;text-align:center}
.hero p{margin-left:auto;margin-right:auto}
.hero h1{font-size:38px}
.hero-card{max-width:460px;margin:0 auto;width:100%}
.steps{grid-template-columns:1fr}
.topbar{padding:16px 20px}
}
@media (max-width:560px){
.topbar nav{display:none}
.hero h1{font-size:32px}
.cta{width:100%;justify-content:center}
}
</style>
</head>
<body>

<header class="topbar">
<div class="logo">
<div class="logo-mark">W</div>
<div><strong>WOW Inasal</strong><small>Eve's Food House · San Pedro, Laguna</small></div>
</div>
<nav>
<a href="#how">Paano mag-order</a>
<a href="#menu">Menu</a>
</nav>
</header>

<section class="hero" id="menu">
<div>
<span class="tag">Self-service ordering</span>
<h1>Gutom ka na? Order mo na, <em>konting hintay lang.</em></h1>
<p>Flame-grilled chicken inasal, rice meals, at malamig na inumin. Pumili sa kiosk, magbayad, at kunin ang queue number mo.</p>
<a href="index.php" class="cta"><i class="fa-solid fa-utensils"></i> Order Now</a>
</div>
<div class="hero-card">
<h3>Mga Popular na Meal</h3>
<div class="hc-row"><span>Wow Chicken Inasal</span><b>₱160</b></div>
<div class="hc-row"><span>Wow Liempo Inasal</span><b>₱180</b></div>
<div class="hc-row"><span>Buy 1 Take 1 Chicken Inasal</span><b>₱260</b></div>
<div class="hc-row"><span>Wow Chicken Inasal (Unli)</span><b>₱280</b></div>
</div>
</section>

<section class="how" id="how">
<h2>Paano mag-order</h2>
<div class="steps">
<div class="step"><span>1</span><h3>Pumili</h3><p>Piliin ang meal at kung dine in o take out.</p></div>
<div class="step"><span>2</span><h3>Magbayad</h3><p>Cash o e-wallet, bayad agad sa counter.</p></div>
<div class="step"><span>3</span><h3>Hintayin</h3><p>Bantayan ang queue number mo sa monitor.</p></div>
</div>
</section>

<footer class="footer">
&copy; 2026 WOW Inasal. All rights reserved. | Developed by Pepito
</footer>

</body>
</html>
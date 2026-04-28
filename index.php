<?php
session_start();
include 'api/db_connect.php';
$featured_lands = $conn->query("SELECT * FROM properties WHERE status='approved' ORDER BY id DESC LIMIT 6");
$stats_lands    = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE status='approved'")->fetch_assoc()['c'];
$stats_sold     = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE status='sold'")->fetch_assoc()['c'];
$stats_users    = (int)$conn->query("SELECT COUNT(*) c FROM users WHERE role!='admin'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ashashach - Buy &amp; Sell Land in Ethiopia</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .lang-toggle{background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.3);color:#fff;border-radius:20px;padding:5px 14px;cursor:pointer;font-size:.82rem;font-weight:700;transition:all .2s}
    .lang-toggle:hover{background:rgba(255,255,255,.25)}
    .hero-features{display:flex;gap:24px;justify-content:center;flex-wrap:wrap;margin-top:32px}
    .hero-feat{display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border-radius:30px;padding:8px 18px;font-size:.88rem;color:#fff;backdrop-filter:blur(4px)}
    .section-title{text-align:center;margin-bottom:40px}
    .section-title h2{font-size:clamp(1.6rem,3vw,2.2rem);font-weight:800;color:var(--text)}
    .section-title p{color:var(--muted);margin-top:8px;font-size:1rem}
    .how-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:28px;max-width:1100px;margin:0 auto;padding:0 24px}
    .how-card{text-align:center;padding:32px 24px;border-radius:18px;background:#fff;box-shadow:0 4px 20px rgba(0,0,0,.06);border:1px solid var(--border)}
    .how-icon{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 16px}
    .types-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;max-width:1100px;margin:0 auto;padding:0 24px}
    .type-card{border-radius:16px;overflow:hidden;position:relative;height:160px;cursor:pointer;transition:transform .2s;display:block;text-decoration:none}
    .type-card:hover{transform:translateY(-4px)}
    .type-card img{width:100%;height:100%;object-fit:cover}
    .type-card-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.65),transparent);display:flex;align-items:flex-end;padding:16px}
    .type-card-overlay span{color:#fff;font-weight:700;font-size:1rem}
    .cta-section{background:linear-gradient(135deg,var(--green-dark),var(--green-light));padding:80px 24px;text-align:center;color:#fff}
    .cta-section h2{font-size:clamp(1.8rem,4vw,2.6rem);font-weight:800;margin-bottom:12px}
    .cta-section p{font-size:1.05rem;opacity:.9;margin-bottom:28px}
    .cta-btns{display:flex;gap:14px;justify-content:center;flex-wrap:wrap}
    .footer-full{background:#0f1f0f;color:#a7c4a7;padding:48px 24px 24px;text-align:center}
    .footer-links{display:flex;gap:24px;justify-content:center;flex-wrap:wrap;margin-bottom:20px}
    .footer-links a{color:#a7c4a7;text-decoration:none;font-size:.9rem;transition:color .2s}
    .footer-links a:hover{color:#fff}
    .price-badge-overlay{position:absolute;bottom:10px;right:10px;background:linear-gradient(135deg,var(--green-dark),var(--green));color:#fff;padding:5px 13px;border-radius:20px;font-size:.82rem;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.25);z-index:5}
    .img-wrap{position:relative;overflow:hidden;height:200px}
    .type-badge{display:inline-block;background:#f0fdf4;color:var(--green);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:20px;margin-bottom:6px}
    /* Hero marquee heading */
    .hero-marquee-wrap{overflow:hidden;width:100%;margin:0 auto 14px;mask-image:linear-gradient(to right,transparent 0%,#000 8%,#000 92%,transparent 100%)}
    .hero-marquee{display:flex;width:max-content;animation:marqueeScroll 14s linear infinite}
    .hero-marquee:hover{animation-play-state:paused}
    .hero-marquee span{font-size:clamp(2rem,5vw,3.4rem);font-weight:800;letter-spacing:-1.5px;text-shadow:0 4px 24px rgba(0,0,0,.4);color:#fff;white-space:nowrap}
    @keyframes marqueeScroll{0%{transform:translateX(0)}100%{transform:translateX(-50%)}}
  </style>
</head>
<body>
<nav class="navbar">
  <a class="navbar-brand" href="index.php">&#127807; Ashashach</a>
  <button class="hamburger" id="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
  <div class="navbar-links" id="navLinks">
    <a href="search.php" data-t="Search Land">Search Land</a>
    <a href="#featured" data-t="Featured">Featured</a>
    <a href="about.php" data-t="About Us">About Us</a>
    <a href="contact.php" data-t="Contact">Contact</a>
  </div>
  <div class="navbar-actions" id="navActions">
    <button class="lang-toggle" id="langBtn" onclick="toggleLang()">&#4768;&#4635;</button>
    <?php if (isset($_SESSION['user_id'])): ?>
      <?php $dash = match($_SESSION['role']??'') {'admin'=>'admin/admin_dashboard.php','seller'=>'seller/seller_dashboard.php',default=>'buyer/buyer_dashboard.php'}; ?>
      <a href="<?=$dash?>" class="btn btn-outline btn-sm" data-t="Dashboard">Dashboard</a>
      <a href="api/logout.php" class="btn btn-danger btn-sm" data-t="Logout">Logout</a>
    <?php else: ?>
      <a href="login.html" class="btn btn-outline btn-sm" data-t="Login">Login</a>
      <a href="register.html" class="btn btn-green btn-sm" data-t="Register">Register</a>
    <?php endif; ?>
  </div>
</nav>
<header class="hero">
  <div class="hero-shape hero-shape-1"></div>
  <div class="hero-shape hero-shape-2"></div>
  <div class="hero-shape hero-shape-3"></div>
  <div class="hero-inner">
    <div class="hero-badge" data-t="Ethiopia's #1 Land Marketplace">&#127758; Ethiopia&#39;s #1 Land Marketplace</div>
    <div class="hero-marquee-wrap">
      <div class="hero-marquee">
        <span data-t="Find Your Perfect Plot of Land">Find Your Perfect&nbsp;&nbsp;Plot of Land&nbsp;&nbsp;&nbsp;&#127807;&nbsp;&nbsp;&nbsp;Find Your Perfect&nbsp;&nbsp;Plot of Land&nbsp;&nbsp;&nbsp;&#127807;&nbsp;&nbsp;&nbsp;</span>
        <span aria-hidden="true" data-t="Find Your Perfect Plot of Land">Find Your Perfect&nbsp;&nbsp;Plot of Land&nbsp;&nbsp;&nbsp;&#127807;&nbsp;&nbsp;&nbsp;Find Your Perfect&nbsp;&nbsp;Plot of Land&nbsp;&nbsp;&nbsp;&#127807;&nbsp;&nbsp;&nbsp;</span>
      </div>
    </div>
    <p data-t="The most trusted platform for buying and selling land in Ethiopia.">The most trusted platform for buying and selling land in Ethiopia.</p>
    <form action="search.php" method="GET" class="hero-search">
      <input name="query" type="search" data-t-placeholder="Enter location, city, or region..." placeholder="Enter location, city, or region..." required>
      <button type="submit" class="btn btn-green" data-t="Search">&#128269; Search</button>
    </form>
    <div class="hero-features">
      <div class="hero-feat">&#9989; <span data-t="Verified Listings">Verified Listings</span></div>
      <div class="hero-feat">&#128274; <span data-t="Safe Fund Hold">Safe Fund Hold</span></div>
      <div class="hero-feat">&#128203; <span data-t="Legal Documents">Legal Documents</span></div>
      <div class="hero-feat">&#128172; <span data-t="Admin Support">Admin Support</span></div>
    </div>
  </div>
</header>
<div class="stats-bar">
  <div class="stats-bar-inner">
    <div class="stat-item"><div class="num"><?=$stats_lands?>+</div><div class="lbl" data-t="Active Listings">Active Listings</div></div>
    <div class="stat-item"><div class="num"><?=$stats_sold?>+</div><div class="lbl" data-t="Sold Properties">Sold Properties</div></div>
    <div class="stat-item"><div class="num"><?=$stats_users?>+</div><div class="lbl" data-t="Registered Users">Registered Users</div></div>
    <div class="stat-item"><div class="num">100%</div><div class="lbl" data-t="Secure Transactions">Secure Transactions</div></div>
  </div>
</div>
<section style="padding:72px 0;background:#f8fafc">
  <div class="section-title">
    <h2 data-t="How It Works">How It Works</h2>
    <p data-t="Simple steps to buy or sell land safely">Simple steps to buy or sell land safely</p>
  </div>
  <div class="how-grid">
    <div class="how-card"><div class="how-icon" style="background:#d1fae5">&#128221;</div><h4 data-t="Register">Register</h4><p style="color:var(--muted);font-size:.9rem" data-t="Create a free account as a buyer or seller.">Create a free account as a buyer or seller.</p></div>
    <div class="how-card"><div class="how-icon" style="background:#e0f2fe">&#128269;</div><h4 data-t="Browse Listings">Browse Listings</h4><p style="color:var(--muted);font-size:.9rem" data-t="Search and filter verified land listings.">Search and filter verified land listings.</p></div>
    <div class="how-card"><div class="how-icon" style="background:#fef3c7">&#128232;</div><h4 data-t="Send Request">Send Request</h4><p style="color:var(--muted);font-size:.9rem" data-t="Submit a purchase request through admin.">Submit a purchase request through admin.</p></div>
    <div class="how-card"><div class="how-icon" style="background:#ede9fe">&#128274;</div><h4 data-t="Safe Fund Hold">Safe Fund Hold</h4><p style="color:var(--muted);font-size:.9rem" data-t="Funds held safely until ownership is verified.">Funds held safely until ownership is verified.</p></div>
    <div class="how-card"><div class="how-icon" style="background:#d1fae5">&#127881;</div><h4 data-t="Complete Sale">Complete Sale</h4><p style="color:var(--muted);font-size:.9rem" data-t="Ownership transferred, funds released to seller.">Ownership transferred, funds released to seller.</p></div>
  </div>
</section>
<section style="padding:72px 0;background:#fff">
  <div class="section-title">
    <h2 data-t="Browse by Type">Browse by Type</h2>
    <p data-t="Find the right land for your needs">Find the right land for your needs</p>
  </div>
  <div class="types-grid">
    <a href="search.php?type=agricultural" class="type-card"><img src="uploads/images/lan.webp" alt="Agricultural"><div class="type-card-overlay"><span data-t="Agricultural">&#127806; Agricultural</span></div></a>
    <a href="search.php?type=residential" class="type-card"><img src="uploads/images/hobg.webp" alt="Residential"><div class="type-card-overlay"><span data-t="Residential">&#127968; Residential</span></div></a>
    <a href="search.php?type=commercial" class="type-card"><img src="uploads/images/land-2.webp" alt="Commercial"><div class="type-card-overlay"><span data-t="Commercial">&#127970; Commercial</span></div></a>
    <a href="search.php?type=industrial" class="type-card"><img src="uploads/images/Mortgage-For-Land-1024x576.jpg" alt="Industrial"><div class="type-card-overlay"><span data-t="Industrial">&#127981; Industrial</span></div></a>
  </div>
</section>
<section id="featured" style="padding:72px 0;background:#f8fafc">
  <div class="section-title">
    <h2 data-t="Featured Listings">Featured Listings</h2>
    <p data-t="Latest verified properties available for sale">Latest verified properties available for sale</p>
  </div>
  <div class="cards-grid" style="max-width:1200px;margin:0 auto;padding:0 24px">
    <?php if ($featured_lands && $featured_lands->num_rows > 0): ?>
      <?php while($land = $featured_lands->fetch_assoc()):
        $fallbacks = ['agricultural'=>'uploads/images/lan.webp','residential'=>'uploads/images/hobg.webp','commercial'=>'uploads/images/land-2.webp','industrial'=>'uploads/images/Mortgage-For-Land-1024x576.jpg'];
        $fallback = $fallbacks[$land['type'] ?? ''] ?? 'uploads/images/lan.webp';
        $img = !empty($land['image']) ? 'uploads/images/'.htmlspecialchars($land['image']) : $fallback;
      ?>
      <div class="property-card">
        <div class="cube-scene" id="cube_<?=$land['id']?>">
          <div class="cube-face cf-active" style="background-image:url('<?=$img?>')"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:brightness(.85) saturate(1.4)"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:brightness(.7) hue-rotate(20deg) saturate(1.2)"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:contrast(1.2) brightness(.9) sepia(.3)"></div>
          <button class="cube-arrow cube-prev" onclick="rotateCube('cube_<?=$land['id']?>',1)">&#8249;</button>
          <button class="cube-arrow cube-next" onclick="rotateCube('cube_<?=$land['id']?>',-1)">&#8250;</button>
          <div class="cube-dots">
            <?php for($d=0;$d<4;$d++): ?><span class="cube-dot <?=$d===0?'active':''?>"></span><?php endfor; ?>
          </div>
          <div class="price-badge-overlay"><?=number_format($land['price'])?> ETB</div>
        </div>
        <div class="property-card-body">
          <?php if(!empty($land['type'])): ?><span class="type-badge"><?=ucfirst($land['type'])?></span><?php endif; ?>
          <h5><?=htmlspecialchars($land['title'])?></h5>
          <div class="loc">&#128205; <?=htmlspecialchars($land['location'])?></div>
          <?php if(!empty($land['size'])): ?><div style="font-size:.8rem;color:var(--muted);margin-bottom:8px">&#128207; <?=htmlspecialchars($land['size'])?></div><?php endif; ?>
          <a href="view_land.php?id=<?=$land['id']?>" class="btn btn-green btn-sm" style="width:100%;justify-content:center;margin-top:8px" data-t="View Details">View Details</a>
        </div>
      </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-muted text-center" style="grid-column:1/-1;padding:40px 0" data-t="No listings yet.">No listings yet.</p>
    <?php endif; ?>
  </div>
  <div style="text-align:center;margin-top:32px"><a href="search.php" class="btn btn-outline" data-t="View All Listings">View All Listings &#8594;</a></div>
</section>
<section class="cta-section">
  <h2 data-t="Ready to Buy or Sell Land?">Ready to Buy or Sell Land?</h2>
  <p data-t="Join thousands of Ethiopians using Ashashach for safe land transactions.">Join thousands of Ethiopians using Ashashach for safe land transactions.</p>
  <div class="cta-btns">
    <a href="register.html" class="btn btn-green" style="background:#fff;color:var(--green);font-weight:700" data-t="Get Started Free">Get Started Free</a>
    <a href="contact.php" class="btn btn-outline" style="border-color:#fff;color:#fff" data-t="Contact Us">Contact Us</a>
  </div>
</section>
<footer class="footer-full">
  <div class="footer-links">
    <a href="index.php" data-t="Home">Home</a>
    <a href="search.php" data-t="Search Land">Search Land</a>
    <a href="about.php" data-t="About Us">About Us</a>
    <a href="contact.php" data-t="Contact">Contact</a>
    <a href="login.html" data-t="Login">Login</a>
    <a href="register.html" data-t="Register">Register</a>
  </div>
  <p style="font-size:.85rem;opacity:.7">&copy; 2026 Ashashach Land Brokerage System. All Rights Reserved.</p>
</footer>
<script src="js/main.js"></script>
<script>
function rotateCube(sceneId, dir) {
  const scene = document.getElementById(sceneId);
  if (!scene) return;
  const faces = Array.from(scene.querySelectorAll('.cube-face'));
  const dots  = Array.from(scene.querySelectorAll('.cube-dot'));
  const total = faces.length;
  let cur  = faces.findIndex(f => f.classList.contains('cf-active'));
  let next = (cur + dir + total) % total;

  faces[cur].classList.remove('cf-active');
  faces[cur].classList.add(dir > 0 ? 'cf-prev' : 'cf-next');

  faces[next].className = 'cube-face ' + (dir > 0 ? 'cf-next' : 'cf-prev');
  faces[next].getBoundingClientRect(); // force reflow
  faces[next].className = 'cube-face cf-active';

  faces.forEach((f,i) => { if (i !== cur && i !== next) f.className = 'cube-face cf-hidden'; });
  dots.forEach((d,i) => d.classList.toggle('active', i === next));
}
document.querySelectorAll('.cube-dots').forEach(dots => {
  dots.querySelectorAll('.cube-dot').forEach((dot, i) => {
    dot.addEventListener('click', () => {
      const scene = dots.closest('.cube-scene');
      const faces = Array.from(scene.querySelectorAll('.cube-face'));
      faces.forEach((f,j) => f.className = 'cube-face ' + (j === i ? 'cf-active' : 'cf-hidden'));
      dots.querySelectorAll('.cube-dot').forEach((d,j) => d.classList.toggle('active', j === i));
    });
  });
});
document.querySelectorAll('.property-card').forEach(card => {
  card.addEventListener('mousemove', e => {
    const r = card.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width  - .5;
    const y = (e.clientY - r.top)  / r.height - .5;
    card.style.transform = `perspective(900px) rotateX(${-y*6}deg) rotateY(${x*6}deg) translateY(-8px) scale(1.02)`;
  });
  card.addEventListener('mouseleave', () => { card.style.transform = ''; });
});
const hamburger = document.getElementById('hamburger');
const navLinks  = document.getElementById('navLinks');
const navActions= document.getElementById('navActions');
hamburger?.addEventListener('click', () => { navLinks.classList.toggle('open'); navActions.classList.toggle('open'); });
</script>
</body>
</html>
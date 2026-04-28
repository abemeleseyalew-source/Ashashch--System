<?php
session_start();
include '../api/db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') { header('Location: ../login.html'); exit; }
check_session_timeout();
$sid = (int)$_SESSION['user_id'];

$admin    = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetch_assoc();
$admin_id = $admin['id'] ?? 0;

// Handle transfer document upload from dashboard
$upload_msg = ''; $upload_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_transfer_dash'])) {
    $rid = (int)($_POST['request_id'] ?? 0);
    $check = $conn->prepare("SELECT r.id, r.buyer_id, r.property_id, p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE r.id=? AND p.seller_id=? AND r.status='payment_held'");
    $check->bind_param('ii', $rid, $sid); $check->execute();
    $req_row = $check->get_result()->fetch_assoc();
    if ($req_row) {
        if (!empty($_FILES['transfer_doc']['name']) && $_FILES['transfer_doc']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['transfer_doc']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','pdf','doc','docx'])) {
                $fname = 'transfer_' . time() . '_' . uniqid() . '.' . $ext;
                $dir   = '../uploads/documents/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                if (move_uploaded_file($_FILES['transfer_doc']['tmp_name'], $dir . $fname)) {
                    $prop_id  = (int)$req_row['property_id'];
                    $buyer_id = (int)$req_row['buyer_id'];
                    // Update transaction if exists
                    $tx = $conn->prepare("SELECT id FROM transactions WHERE property_id=? AND buyer_id=?");
                    $tx->bind_param('ii', $prop_id, $buyer_id); $tx->execute();
                    if ($tx->get_result()->fetch_assoc()) {
                        $ut = $conn->prepare("UPDATE transactions SET transfer_doc=?, escrow_status='processing' WHERE property_id=? AND buyer_id=?");
                        $ut->bind_param('sii', $fname, $prop_id, $buyer_id); $ut->execute();
                    }
                    // Advance request status
                    $ur = $conn->prepare("UPDATE requests SET status='processing' WHERE id=?");
                    $ur->bind_param('i', $rid); $ur->execute();
                    // Notify admin
                    $amsg = "[Transfer Doc] \"{$req_row['title']}\" — Seller uploaded transfer document. Please verify.";
                    $sm = $conn->prepare("INSERT INTO messages (sender_id,receiver_id,message,created_at) VALUES (?,?,?,NOW())");
                    $sm->bind_param('iis', $sid, $admin_id, $amsg); $sm->execute();
                    header('Location: seller_dashboard.php?msg=Transfer+document+uploaded+successfully'); exit;
                } else { $upload_err = 'File upload failed. Check folder permissions.'; }
            } else { $upload_err = 'Invalid file type. Use JPG, PNG, PDF, DOC, DOCX.'; }
        } else {
            $err_map = [1=>'File too large',4=>'No file selected'];
            $upload_err = $err_map[$_FILES['transfer_doc']['error'] ?? 4] ?? 'Upload error';
        }
    } else { $upload_err = 'Request not found or already processed.'; }
}

// Handle payout confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payout_dash'])) {
    $rid = (int)($_POST['request_id'] ?? 0);
    $check = $conn->prepare("SELECT r.id, r.property_id, r.buyer_id, p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE r.id=? AND p.seller_id=? AND r.status='completed'");
    $check->bind_param('ii', $rid, $sid); $check->execute();
    $row2 = $check->get_result()->fetch_assoc();
    if ($row2) {
        $conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS payout_confirmed TINYINT(1) DEFAULT 0");
        $ut = $conn->prepare("UPDATE transactions SET payout_confirmed=1 WHERE property_id=? AND buyer_id=?");
        $ut->bind_param('ii', $row2['property_id'], $row2['buyer_id']); $ut->execute();
        $amsg = "🎉 Seller confirmed receipt of payout for \"{$row2['title']}\". The sale is fully complete. Thank you!";
        $sm = $conn->prepare("INSERT INTO messages (sender_id,receiver_id,message,created_at) VALUES (?,?,?,NOW())");
        $sm->bind_param('iis', $sid, $admin_id, $amsg); $sm->execute();
    }
    header('Location: seller_dashboard.php?msg=Thank+you!+Payout+confirmed'); exit;
}

$total_lands   = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid")->fetch_assoc()['c'];
$active_lands  = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid AND status='approved'")->fetch_assoc()['c'];
$pending_lands = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid AND status='pending'")->fetch_assoc()['c'];
$sold_lands    = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid AND status='sold'")->fetch_assoc()['c'];
$pending_reqs  = (int)$conn->query("SELECT COUNT(*) c FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status='pending'")->fetch_assoc()['c'];
$seller_review = (int)$conn->query("SELECT COUNT(*) c FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status='seller_review'")->fetch_assoc()['c'];
$fund_hold_active = (int)$conn->query("SELECT COUNT(*) c FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status IN ('payment_held','processing','ownership_verified')")->fetch_assoc()['c'];
// Count completed but payout not yet confirmed by seller
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS payout_confirmed TINYINT(1) DEFAULT 0");
$payout_pending_confirm = (int)$conn->query("SELECT COUNT(*) c FROM requests r JOIN properties p ON r.property_id=p.id JOIN transactions t ON t.property_id=p.id AND t.buyer_id=r.buyer_id WHERE p.seller_id=$sid AND r.status='completed' AND t.payout_confirmed=0 AND t.payment_status='paid'")->fetch_assoc()['c'];
$unread_msgs   = (int)($conn->query("SELECT COUNT(*) c FROM messages WHERE receiver_id=$sid AND is_read=0")->fetch_assoc()['c'] ?? 0);

// Notifications
$notifications = [];
$notif_reqs = $conn->query("SELECT r.id,r.created_at,p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status='seller_review' ORDER BY r.created_at DESC LIMIT 5");
while($n=$notif_reqs->fetch_assoc())
    $notifications[] = ['icon'=>'&#9889;','color'=>'#f59e0b','msg'=>'New buy request for: '.htmlspecialchars($n['title']),'time'=>$n['created_at'],'link'=>'view_requests.php'];

$notif_fund_hold = $conn->query("SELECT r.updated_at,p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status='payment_held' ORDER BY r.updated_at DESC LIMIT 3");
while($n=$notif_fund_hold->fetch_assoc())
    $notifications[] = ['icon'=>'&#128274;','color'=>'#7c3aed','msg'=>'Payment held for: '.htmlspecialchars($n['title']).' — Upload transfer document','time'=>$n['updated_at'],'link'=>'view_requests.php'];

$notif_verified = $conn->query("SELECT r.updated_at,p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=$sid AND r.status='ownership_verified' ORDER BY r.updated_at DESC LIMIT 3");
while($n=$notif_verified->fetch_assoc())
    $notifications[] = ['icon'=>'&#9989;','color'=>'#16a34a','msg'=>'Ownership verified for: '.htmlspecialchars($n['title']),'time'=>$n['updated_at'],'link'=>'view_requests.php'];

$notif_done = $conn->query("SELECT r.updated_at,p.title,t.seller_payout FROM requests r JOIN properties p ON r.property_id=p.id LEFT JOIN transactions t ON t.property_id=p.id AND t.seller_id=$sid WHERE p.seller_id=$sid AND r.status='completed' ORDER BY r.updated_at DESC LIMIT 3");
while($n=$notif_done->fetch_assoc()) {
    $payout = $n['seller_payout'] ? number_format($n['seller_payout'],0).' ETB' : '';
    $notifications[] = ['icon'=>'&#127881;','color'=>'#16a34a','msg'=>'Sale completed: '.htmlspecialchars($n['title']).' '.$payout,'time'=>$n['updated_at'],'link'=>'earnings.php'];
}
if($unread_msgs > 0)
    $notifications[] = ['icon'=>'&#128172;','color'=>'#0ea5e9','msg'=>$unread_msgs.' unread message(s)','time'=>date('Y-m-d H:i:s'),'link'=>'messages.php'];

usort($notifications, fn($a,$b) => strtotime($b['time']) - strtotime($a['time']));
$notif_count = count($notifications);
if (!empty($_SESSION['seller_notifs_seen'])) {
    $seen_time = $_SESSION['seller_notifs_seen'];
    $new_count = 0;
    foreach ($notifications as $n) { if (strtotime($n['time']) > strtotime($seen_time)) $new_count++; }
    $notif_count = max($new_count, $seller_review + $fund_hold_active);
}

// Profile photo
$photo_col = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_photo'");
$seller_photo = null;
if($photo_col && $photo_col->num_rows > 0){
    $pu = $conn->query("SELECT profile_photo FROM users WHERE id=$sid")->fetch_assoc();
    $seller_photo = !empty($pu['profile_photo']) ? '../uploads/images/'.htmlspecialchars($pu['profile_photo']) : null;
}
$rate_row        = $conn->query("SELECT setting_value FROM settings WHERE setting_key='commission_rate'")->fetch_assoc();
$commission_rate = (float)($rate_row['setting_value'] ?? 2.00);
$earn = $conn->query("SELECT COALESCE(SUM(seller_payout),0) t FROM transactions WHERE seller_id=$sid AND payment_status='paid'")->fetch_assoc();
$total_earned = (float)$earn['t'];
$recent_lands = $conn->query("SELECT id,title,price,status,image FROM properties WHERE seller_id=$sid ORDER BY id DESC LIMIT 4");
$recent_reqs  = $conn->prepare("SELECT r.id,r.status,r.created_at,p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE p.seller_id=? ORDER BY r.id DESC LIMIT 5");
$recent_reqs->bind_param('i',$sid); $recent_reqs->execute();
$recent_reqs = $recent_reqs->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seller Dashboard &#8212; Ashashach</title>
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .notif-bell{position:relative;display:inline-flex}
    .notif-btn{background:rgba(255,255,255,.08);border:1.5px solid var(--border);border-radius:10px;padding:8px 14px;cursor:pointer;font-size:.88rem;font-weight:600;display:flex;align-items:center;gap:6px;transition:all .2s;color:var(--text)}
    .notif-btn:hover{border-color:var(--green);background:#f0fdf4}
    .notif-count{position:absolute;top:-6px;right:-6px;background:var(--danger);color:#fff;border-radius:50%;min-width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:800;padding:0 3px;border:2px solid #fff;animation:pulse 2s infinite}
    @keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
    .notif-panel{position:absolute;right:0;top:calc(100% + 10px);width:340px;background:#fff;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,.15);z-index:500;display:none;border:1px solid var(--border);overflow:hidden}
    .notif-panel.open{display:block}
    .notif-panel-header{padding:12px 16px;font-weight:700;font-size:.82rem;color:var(--muted);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;text-transform:uppercase;letter-spacing:.5px;background:#f8fafc}
    .notif-item{display:flex;align-items:flex-start;gap:10px;padding:12px 16px;border-bottom:1px solid var(--border);text-decoration:none;color:var(--text);transition:background .15s}
    .notif-item:hover{background:#f0fdf4}
    .notif-item:last-child{border-bottom:none}
    .notif-icon{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
    .notif-text{font-size:.82rem;line-height:1.45;flex:1}
    .notif-time{font-size:.7rem;color:var(--muted);margin-top:3px}
    .notif-empty{padding:28px;text-align:center;color:var(--muted);font-size:.85rem}
  </style>
</head>
<body>
<?php
$topnav_base     = '../';
$total_req_badge = $pending_reqs + $seller_review;
$topnav_links = [
  ['href'=>'seller_dashboard.php','label'=>'Dashboard','active'=>true,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>'],
  ['href'=>'add_land.php','label'=>'Add Land','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>'],
  ['href'=>'manage_lands.php','label'=>'My Lands','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>'],
  ['href'=>'view_requests.php','label'=>'Requests','active'=>false,'badge'=>$total_req_badge,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'],
  ['href'=>'messages.php?with='.$admin_id,'label'=>'Messages','active'=>false,'badge'=>$unread_msgs,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'],
  ['href'=>'earnings.php','label'=>'Earnings','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>'],
  ['href'=>'edit_profile.php','label'=>'Profile','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'],
];
include '../api/topnav.php';
?>
<main class="main-content">
  <div class="page-header">
    <div style="display:flex;align-items:center;gap:14px">
      <div style="width:52px;height:52px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,var(--green-dark),var(--green-light));display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#fff;font-weight:700;flex-shrink:0">
        <?php if($seller_photo): ?><img src="<?=$seller_photo?>" style="width:100%;height:100%;object-fit:cover" alt=""><?php else: ?><?=strtoupper(substr($_SESSION['fullName'],0,1))?><?php endif; ?>
      </div>
      <div>
        <h2 style="margin:0" data-t="Seller Dashboard">Seller Dashboard</h2>
        <p class="text-muted" style="font-size:.85rem;ma
rgin:0"><span data-t="Welcome back">Welcome back</span>, <?=htmlspecialchars($_SESSION['fullName'])?></p>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <?php if($fund_hold_active > 0): ?>
        <a href="view_requests.php" class="btn btn-outline btn-sm" style="border-color:#f59e0b;color:#f59e0b">&#128274; <?=$fund_hold_active?> Fund Hold Active</a>
      <?php endif; ?>
      <a href="add_land.php" class="btn btn-green">+ <span data-t="Post New Land">Post New Land</span></a>
      <!-- Notification Bell -->
      <div class="notif-bell" id="notifBell">
        <button class="notif-btn" onclick="toggleNotif(event)" title="Notifications">
          &#128276;
          <?php if($notif_count > 0): ?>
            <span id="notifBadge" class="notif-count"><?=$notif_count?></span>
          <?php endif; ?>
        </button>
        <div class="notif-panel" id="notifPanel">
          <div class="notif-panel-header">
            <span>&#128276; Notifications</span>
            <span style="font-size:.75rem;color:var(--muted)"><?=$notif_count?> new</span>
          </div>
          <?php if(empty($notifications)): ?>
            <div class="notif-empty">No new notifications</div>
          <?php else: foreach($notifications as $n):
            $diff = time()-strtotime($n['time']);
            $ago  = $diff<60?'Just now':($diff<3600?(int)($diff/60).' min ago':($diff<86400?(int)($diff/3600).' hr ago':date('M j',strtotime($n['time']))));
          ?>
          <a href="<?=htmlspecialchars($n['link'])?>" class="notif-item">
            <div class="notif-icon" style="background:<?=$n['color']?>18"><span><?=$n['icon']?></span></div>
            <div class="notif-text"><?=$n['msg']?><div class="notif-time"><?=$ago?></div></div>
          </a>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success" data-auto-dismiss>&#9989; <?=htmlspecialchars($_GET['msg'])?><button class="close-btn">&#x2715;</button></div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card stat-blue"><div class="label" data-t="Total Listings">Total Listings</div><div class="value"><?=$total_lands?></div><div style="font-size:.75rem;opacity:.8;margin-top:4px"><?=$active_lands?> active</div></div>
    <div class="stat-card stat-yellow"><div class="label" data-t="Pending Approval">Pending Approval</div><div class="value"><?=$pending_lands?></div><div style="font-size:.75rem;opacity:.8;margin-top:4px">Awaiting admin</div></div>
    <div class="stat-card stat-red"><div class="label" data-t="Buyer Requests">Buyer Requests</div><div class="value"><?=$pending_reqs+$seller_review?></div><div style="font-size:.75rem;opacity:.8;margin-top:4px"><?=$seller_review?> need your review</div></div>
    <div class="stat-card" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff"><div class="label">Fund Hold Active</div><div class="value"><?=$fund_hold_active?></div><div style="font-size:.75rem;opacity:.8;margin-top:4px">Funds held by admin</div></div>
    <div class="stat-card stat-green"><div class="label" data-t="Total Earned">Total Earned</div><div class="value" style="font-size:1.3rem"><?=number_format($total_earned,0)?></div><div style="font-size:.75rem;opacity:.8;margin-top:4px">ETB &#183; <?=$sold_lands?> sold</div></div>
  </div>

  <!-- Property Status Overview -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <h3 style="font-size:1rem;margin-bottom:16px">&#128202; Property Status Overview</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px">
        <?php
        $statuses = [
          ['label'=>'Pending','val'=>$pending_lands,'color'=>'#f59e0b'],
          ['label'=>'Active','val'=>$active_lands,'color'=>'#27ae60'],
          ['label'=>'Pending Sale','val'=>(int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid AND status='pending_sale'")->fetch_assoc()['c'],'color'=>'#0ea5e9'],
          ['label'=>'Sold','val'=>$sold_lands,'color'=>'#7c3aed'],
          ['label'=>'Rejected','val'=>(int)$conn->query("SELECT COUNT(*) c FROM properties WHERE seller_id=$sid AND status='rejected'")->fetch_assoc()['c'],'color'=>'#e53935'],
        ];
        foreach($statuses as $s): ?>
        <div style="text-align:center;padding:16px;border-radius:12px;border:2px solid <?=$s['color']?>20;background:<?=$s['color']?>10">
          <div style="font-size:1.6rem;font-weight:800;color:<?=$s['color']?>"><?=$s['val']?></div>
          <div style="font-size:.78rem;color:var(--muted);font-weight:600"><?=$s['label']?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Recent Lands + Recent Requests -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px">
    <div class="card">
      <div class="card-body">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-size:1rem">&#127968; Recent Listings</h3>
          <a href="manage_lands.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if($recent_lands && $recent_lands->num_rows > 0): ?>
          <?php while($l=$recent_lands->fetch_assoc()):
            $badge = match($l['status']) { 'pending'=>'badge-pending','approved'=>'badge-approved','pending_sale'=>'badge-info','sold'=>'badge-sold','rejected'=>'badge-rejected',default=>'' };
            $img   = !empty($l['image']) ? '../uploads/images/'.htmlspecialchars($l['image']) : '../uploads/images/hero.jpg';
          ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
            <img src="<?=$img?>" style="width:52px;height:40px;object-fit:cover;border-radius:8px" alt="">
            <div style="flex:1;min-width:0">
              <div style="font-weight:600;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($l['title'])?></div>
              <div style="font-size:.78rem;color:var(--green);font-weight:700"><?=number_format($l['price'])?> ETB</div>
            </div>
            <span class="badge <?=$badge?>"><?=ucfirst(str_replace('_',' ',$l['status']))?></span>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-muted" style="padding:16px 0;font-size:.88rem">No listings yet. <a href="add_land.php">Add one</a></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-size:1rem">&#128203; Recent Requests</h3>
          <a href="view_requests.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if($recent_reqs && $recent_reqs->num_rows > 0): ?>
          <?php while($r=$recent_reqs->fetch_assoc()):
            $badge = match($r['status']) { 'pending'=>'badge-pending','seller_review'=>'badge-info','approved'=>'badge-approved','rejected'=>'badge-rejected','completed'=>'badge-completed',default=>'' };
          ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
            <div style="flex:1;min-width:0">
              <div style="font-weight:600;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($r['title'])?></div>
              <div style="font-size:.75rem;color:var(--muted)"><?=date('M d',strtotime($r['created_at']))?></div>
            </div>
            <span class="badge <?=$badge?>"><?=ucfirst(str_replace('_',' ',$r['status']))?></span>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-muted" style="padding:16px 0;font-size:.88rem">No requests yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Fund Hold Active Alert -->
  <?php
  $fund_hold_total_show = $fund_hold_active + $payout_pending_confirm;
  if($fund_hold_total_show > 0):
    $fund_hold_reqs = $conn->prepare("
        SELECT r.id, r.status, p.title,
               t.seller_payout, t.payout_method, t.payout_confirmed, t.payment_status
        FROM requests r
        JOIN properties p ON r.property_id=p.id
        LEFT JOIN transactions t ON t.property_id=p.id AND t.buyer_id=r.buyer_id
        WHERE p.seller_id=?
          AND (
            r.status IN ('payment_held','processing','ownership_verified')
            OR (r.status='completed' AND t.payment_status='paid' AND (t.payout_confirmed IS NULL OR t.payout_confirmed=0))
          )
        ORDER BY r.id DESC LIMIT 10
    ");
    $fund_hold_reqs->bind_param('i',$sid); $fund_hold_reqs->execute();
    $fund_hold_reqs = $fund_hold_reqs->get_result();
  ?>
  <div class="card" style="margin-bottom:24px;border:2px solid #f59e0b40">
    <div class="card-body">
      <h3 style="font-size:1rem;margin-bottom:14px;color:#d97706">&#128274; Active Fund Hold Transactions</h3>

      <?php if($upload_err): ?>
        <div class="alert alert-danger" style="margin-bottom:12px">&#9888; <?=htmlspecialchars($upload_err)?></div>
      <?php endif; ?>

      <?php while($er=$fund_hold_reqs->fetch_assoc()):
        $step_labels = [
          'payment_held'       => ['Payment Held — Upload Transfer Doc','1/4','#7c3aed'],
          'processing'         => ['Transfer Doc Uploaded — Admin Verifying','2/4','#f59e0b'],
          'ownership_verified' => ['Ownership Verified — Awaiting Fund Release','3/4','#16a34a'],
          'completed'          => ['Payout Sent — Please Confirm Receipt','4/4','#16a34a'],
        ];
        $step = $step_labels[$er['status']] ?? ['Unknown','','#6b7280'];
      ?>
      <div style="border:1px solid var(--border);border-radius:12px;padding:14px;margin-bottom:12px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
          <div style="font-weight:700;font-size:.92rem"><?=htmlspecialchars($er['title'])?></div>
          <div style="text-align:right">
            <span style="font-size:.75rem;font-weight:700;color:<?=$step[2]?>;background:<?=$step[2]?>15;padding:3px 10px;border-radius:20px"><?=$step[0]?></span>
            <div style="font-size:.7rem;color:var(--muted);margin-top:3px">Step <?=$step[1]?></div>
          </div>
        </div>
        <!-- Progress bar -->
        <?php $prog = ['payment_held'=>1,'processing'=>2,'ownership_verified'=>3,'completed'=>4][$er['status']] ?? 0; ?>
        <div style="display:flex;gap:3px;margin-bottom:12px">
          <?php for($i=1;$i<=4;$i++): ?>
          <div style="flex:1;height:5px;border-radius:3px;background:<?=$i<=$prog?'var(--green)':'#e2e8f0'?>"></div>
          <?php endfor; ?>
        </div>

        <?php if($er['status'] === 'payment_held'): ?>
        <!-- Admin instruction box -->
        <div style="background:#ede9fe;border-left:4px solid #7c3aed;border-radius:8px;padding:12px 14px;margin-bottom:12px;font-size:.83rem;color:#4c1d95">
          <div style="font-weight:800;margin-bottom:4px">📌 Admin Notice: Funds Are Held Securely</div>
          The buyer's payment has been received and is held securely by the admin. To proceed, you must upload the <strong>official court-accepted ownership transfer document</strong> (title deed / የቤት ሰነድ) that transfers ownership to the buyer's name. The admin will review and verify the document before releasing funds to you.
        </div>
        <!-- Inline upload form -->
        <form method="POST" enctype="multipart/form-data"
              style="background:#fef3c7;border:2px dashed #f59e0b;border-radius:10px;padding:14px">
          <input type="hidden" name="upload_transfer_dash" value="1">
          <input type="hidden" name="request_id" value="<?=$er['id']?>">
          <div style="font-size:.82rem;font-weight:700;color:#92400e;margin-bottom:10px">
            &#128228; Upload Transfer Document (title deed / ownership proof)
          </div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <label style="flex:1;cursor:pointer;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #f59e0b;border-radius:8px;padding:8px 12px;font-size:.82rem;color:var(--muted);min-width:0;overflow:hidden">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;flex-shrink:0"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              <span id="dashTf_<?=$er['id']?>" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Choose file...</span>
              <input type="file" name="transfer_doc" accept="image/*,.pdf,.doc,.docx" required style="display:none"
                     onchange="document.getElementById('dashTf_<?=$er['id']?>').textContent=this.files[0]?.name||'Choose file...'">
            </label>
            <button type="submit" class="btn btn-sm" style="background:#f59e0b;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-weight:700;cursor:pointer"
                    onclick="return confirm('Upload this transfer document?')">
              &#128228; Upload
            </button>
          </div>
          <p style="font-size:.72rem;color:#92400e;margin-top:8px">
            &#9432; Accepted: JPG, PNG, PDF, DOC, DOCX &mdash; Upload the document showing ownership transfer to the buyer.
          </p>
        </form>

        <?php elseif($er['status'] === 'processing'): ?>
        <div style="background:#fef3c7;border-radius:8px;padding:10px 14px;font-size:.82rem;color:#92400e">
          &#9881; Your court transfer document has been uploaded. Admin is reviewing it — please wait. You will be notified if it is accepted or if a correction is needed.
        </div>
        <a href="view_requests.php?filter=processing" class="btn btn-outline btn-sm" style="margin-top:8px">View Details</a>

        <?php elseif($er['status'] === 'ownership_verified'): ?>
        <div style="background:#d1fae5;border-radius:8px;padding:10px 14px;font-size:.82rem;color:#065f46">
          &#9989; Ownership verified. Waiting for buyer to release funds to complete the sale.
        </div>
        <a href="messages.php?with=<?=$admin_id?>" class="btn btn-outline btn-sm" style="margin-top:8px">&#128172; Message Admin</a>

        <?php elseif($er['status'] === 'completed'): ?>
        <?php
          $method_labels = ['bank_transfer'=>'Bank Transfer','cbe_birr'=>'CBE Birr','telebirr'=>'Telebirr','cash'=>'Cash','other'=>'Other'];
          $method_lbl = $method_labels[$er['payout_method'] ?? ''] ?? ($er['payout_method'] ?? '');
        ?>
        <div style="background:#d1fae5;border-left:4px solid var(--green);border-radius:8px;padding:14px;font-size:.83rem;color:#065f46">
          <div style="font-weight:800;font-size:.92rem;margin-bottom:6px">
            🎉 Your payout of <?=number_format($er['seller_payout'] ?? 0)?> ETB has been sent<?=$method_lbl ? ' via '.$method_lbl : ''?>!
          </div>
          <div style="margin-bottom:12px;font-size:.8rem">Please confirm you received your payout to complete the process.</div>
          <form method="POST" style="display:inline;margin:0">
            <input type="hidden" name="confirm_payout_dash" value="1">
            <input type="hidden" name="request_id" value="<?=$er['id']?>">
            <button type="submit" class="btn btn-success btn-sm"
                    onclick="return confirm('Confirm you received your payout?')"
                    style="font-size:.88rem;padding:10px 20px">
              ✅ I Received My Payout — Thank You!
            </button>
          </form>
        </div>
        <?php endif; ?>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Commission Calculator -->
  <div class="card">
    <div class="card-body">
      <h3 style="font-size:1rem;margin-bottom:16px">&#129518; Commission Calculator</h3>
      <div style="display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap">
        <div class="form-group" style="margin:0;flex:1;min-width:180px">
          <label style="font-size:.85rem">Land Price (ETB)</label>
          <input type="number" id="calcPrice" class="form-control" placeholder="e.g. 500000" oninput="calcCommission()">
        </div>
        <div style="padding:11px 18px;background:#f8fafc;border:1.5px solid var(--border);border-radius:var(--radius-sm);min-width:200px">
          <div style="font-size:.75rem;color:var(--muted)">Commission (<?=$commission_rate?>%)</div>
          <div id="commResult" style="font-size:1.1rem;font-weight:800;color:var(--danger)">&#8212; ETB</div>
        </div>
        <div style="padding:11px 18px;background:#f8fafc;border:1.5px solid var(--border);border-radius:var(--radius-sm);min-width:200px">
          <div style="font-size:.75rem;color:var(--muted)">You Receive</div>
          <div id="payoutResult" style="font-size:1.1rem;font-weight:800;color:var(--green)">&#8212; ETB</div>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="../js/main.js"></script>
<script>
function toggleNotif(e) {
  e.stopPropagation();
  const panel = document.getElementById('notifPanel');
  panel.classList.toggle('open');
  if (panel.classList.contains('open')) {
    fetch('mark_notifs_read.php', {method:'POST'}).then(() => {
      const badge = document.getElementById('notifBadge');
      if (badge) badge.remove();
    });
  }
}
document.addEventListener('click', function(e) {
  const bell = document.getElementById('notifBell');
  if (bell && !bell.contains(e.target)) document.getElementById('notifPanel').classList.remove('open');
});
const rate = <?=$commission_rate?>;
function calcCommission() {
  const price = parseFloat(document.getElementById('calcPrice').value) || 0;
  const comm  = price * (rate / 100);
  const payout= price - comm;
  document.getElementById('commResult').textContent  = price ? comm.toLocaleString('en-ET',{minimumFractionDigits:2})+' ETB' : '— ETB';
  document.getElementById('payoutResult').textContent = price ? payout.toLocaleString('en-ET',{minimumFractionDigits:2})+' ETB' : '— ETB';
}
</script>
</body>
</html>

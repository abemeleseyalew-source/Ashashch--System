<?php
session_start();
include '../api/db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../login.html'); exit; }
check_session_timeout();
$admin_name = htmlspecialchars($_SESSION['fullName']);

// Stats
$total_users      = (int)$conn->query("SELECT COUNT(*) c FROM users WHERE role != 'admin'")->fetch_assoc()['c'];
$total_sellers    = (int)$conn->query("SELECT COUNT(*) c FROM users WHERE role='seller'")->fetch_assoc()['c'];
$total_buyers     = (int)$conn->query("SELECT COUNT(*) c FROM users WHERE role='buyer'")->fetch_assoc()['c'];
$total_properties = (int)$conn->query("SELECT COUNT(*) c FROM properties")->fetch_assoc()['c'];
$pending_approval = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE status='pending'")->fetch_assoc()['c'];
$total_sold       = (int)$conn->query("SELECT COUNT(*) c FROM properties WHERE status='sold'")->fetch_assoc()['c'];

// Handle payment settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment_settings'])) {
    $fields = ['bank_name','account_number','account_name','telebirr','cbe_birr','commission_rate','service_fee_amount'];
    foreach ($fields as $f) {
        $val = trim($_POST[$f] ?? '');
        if ($f === 'commission_rate') {
            $val = (string)max(0, min(100, (float)$val));
        } elseif ($f === 'service_fee_amount') {
            $val = (string)max(0, min(50000, (float)$val));
        }
        $ex = $conn->query("SELECT setting_key FROM settings WHERE setting_key='$f'");
        if ($ex && $ex->num_rows > 0) {
            $s = $conn->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?");
            $s->bind_param('ss', $val, $f); $s->execute();
        } else {
            $s = $conn->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?)");
            $s->bind_param('ss', $f, $val); $s->execute();
        }
    }
    header('Location: admin_dashboard.php?msg=Payment+settings+updated'); exit;
}

$rate_row        = $conn->query("SELECT setting_value FROM settings WHERE setting_key='commission_rate'");
$commission_rate = ($rate_row && $rate_row->num_rows > 0) ? (float)$rate_row->fetch_assoc()['setting_value'] : 2.00;
$sfrate_row       = $conn->query("SELECT setting_value FROM settings WHERE setting_key='service_fee_amount'");
$service_fee_amount = ($sfrate_row && $sfrate_row->num_rows > 0) ? (float)$sfrate_row->fetch_assoc()['setting_value'] : 1000.00;

// Load payment settings
$pay_settings = [];
$ps = $conn->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('bank_name','account_number','account_name','telebirr','cbe_birr','commission_rate','service_fee_amount')");
if ($ps) while($r=$ps->fetch_assoc()) $pay_settings[$r['setting_key']] = $r['setting_value'];

// Safe query helper
function safe_count($conn, $sql) {
    $r = $conn->query($sql);
    return ($r && $r !== false) ? (int)$r->fetch_assoc()['c'] : 0;
}
function safe_val($conn, $sql, $col) {
    $r = $conn->query($sql);
    return ($r && $r !== false) ? (float)$r->fetch_assoc()[$col] : 0;
}

// Check if escrow columns exist
$has_escrow        = $conn->query("SHOW COLUMNS FROM transactions LIKE 'escrow_status'");
$escrow_col_exists = ($has_escrow && $has_escrow->num_rows > 0);

// Commission earned + service fee
$tc_q  = $escrow_col_exists
    ? $conn->query("SELECT COALESCE(SUM(commission_amount),0) comm, COALESCE(SUM(service_fee),0) sf FROM transactions WHERE escrow_status='completed'")
    : $conn->query("SELECT COALESCE(SUM(commission_amount),0) comm, COALESCE(SUM(service_fee),0) sf FROM transactions WHERE payment_status='paid'");
$tc_row = ($tc_q && $tc_q !== false) ? $tc_q->fetch_assoc() : ['comm'=>0,'sf'=>0];
$earned = (float)$tc_row['comm'];
$earned_sf = (float)$tc_row['sf'];

$fund_hold_count = $escrow_col_exists
    ? safe_count($conn, "SELECT COUNT(*) c FROM transactions WHERE escrow_status IN ('payment_held','processing','ownership_verified')")
    : 0;
$fund_hold_total = $escrow_col_exists
    ? safe_val($conn, "SELECT COALESCE(SUM(sale_price),0) t FROM transactions WHERE escrow_status IN ('payment_held','processing','ownership_verified')", 't')
    : 0;

// Pending new requests
$pending_reqs = safe_count($conn, "SELECT COUNT(*) c FROM requests WHERE status='pending'");

// Needs admin action: seller approved, waiting admin to approve
$has_sf   = $conn->query("SHOW COLUMNS FROM requests LIKE 'seller_feedback'");
$sf_exists = ($has_sf && $has_sf->num_rows > 0);
$needs_action = $sf_exists
    ? safe_count($conn, "SELECT COUNT(*) c FROM requests WHERE status='seller_review' AND seller_feedback='approved'")
    : 0;

// Needs verify: transfer doc uploaded
$needs_verify = $escrow_col_exists
    ? safe_count($conn, "SELECT COUNT(*) c FROM transactions WHERE escrow_status='processing' AND transfer_doc IS NOT NULL AND transfer_doc != ''")
    : 0;

// Unread messages for admin
$admin_id_self = (int)$_SESSION['user_id'];
$admin_unread  = (int)($conn->query("SELECT COUNT(*) c FROM messages WHERE receiver_id=$admin_id_self AND is_read=0")->fetch_assoc()['c'] ?? 0);

// Admin notifications array (built AFTER all vars are ready)
$admin_notifs = [];
if($pending_approval > 0)
    $admin_notifs[] = ['icon'=>'&#127968;','color'=>'#f59e0b','msg'=>"$pending_approval properties pending approval",'link'=>'manage_properties.php?filter=pending'];
if($pending_reqs > 0)
    $admin_notifs[] = ['icon'=>'&#128722;','color'=>'#0ea5e9','msg'=>"$pending_reqs new buyer requests",'link'=>'buy_requests.php?filter=pending'];
if($needs_action > 0)
    $admin_notifs[] = ['icon'=>'&#9889;','color'=>'#e53935','msg'=>"$needs_action requests — seller approved, Admin action needed",'link'=>'buy_requests.php?filter=seller_review'];
if($needs_verify > 0)
    $admin_notifs[] = ['icon'=>'&#128203;','color'=>'#7c3aed','msg'=>"$needs_verify transfer documents waiting verification",'link'=>'buy_requests.php?filter=processing'];
if($admin_unread > 0)
    $admin_notifs[] = ['icon'=>'&#128172;','color'=>'#0ea5e9','msg'=>"$admin_unread new messages received",'link'=>'messages.php'];
$admin_notif_count = count($admin_notifs);
// Reset count if admin already saw notifications
if (!empty($_SESSION['admin_notifs_seen'])) {
    $seen = $_SESSION['admin_notifs_seen'];
    // Count only items that changed after last seen
    $new_props  = safe_count($conn, "SELECT COUNT(*) c FROM properties WHERE status='pending' AND created_at > '$seen'");
    $new_reqs   = safe_count($conn, "SELECT COUNT(*) c FROM requests WHERE status='pending' AND created_at > '$seen'");
    $new_msgs   = (int)$conn->query("SELECT COUNT(*) c FROM messages WHERE receiver_id=$admin_id_self AND is_read=0 AND created_at > '$seen'")->fetch_assoc()['c'];
    $admin_notif_count = $new_props + $new_reqs + $needs_action + $needs_verify + $new_msgs;
}

// Approved requests waiting fund hold payment
$approved_reqs = $conn->prepare("
    SELECT r.id AS request_id, p.title, p.price,
           s.fullName AS seller, b.fullName AS buyer,
           ROUND(p.price * (? / 100), 2) AS commission
    FROM requests r
    JOIN properties p ON r.property_id=p.id
    JOIN users s ON p.seller_id=s.id
    JOIN users b ON r.buyer_id=b.id
    WHERE r.status='approved'
    ORDER BY r.id DESC LIMIT 10
");
$approved_reqs->bind_param('d', $commission_rate);
$approved_reqs->execute();
$approved_reqs = $approved_reqs->get_result();

// Active fund hold transactions
$fund_hold_active = $escrow_col_exists ? $conn->query("
    SELECT t.*, p.title, r.id AS request_id, r.status AS req_status,
           s.fullName AS seller, b.fullName AS buyer
    FROM transactions t
    JOIN properties p ON t.property_id=p.id
    JOIN users s ON t.seller_id=s.id
    JOIN users b ON t.buyer_id=b.id
    JOIN requests r ON r.property_id=t.property_id AND r.buyer_id=t.buyer_id
    WHERE t.escrow_status IN ('payment_held','processing','ownership_verified')
    ORDER BY t.confirmed_at DESC LIMIT 10
") : false;

// Pending land approvals
$pending_lands = $conn->query("
    SELECT p.id, p.title, p.price, p.location, p.image, p.created_at, u.fullName AS seller_name
    FROM properties p JOIN users u ON p.seller_id=u.id
    WHERE p.status='pending' ORDER BY p.id DESC LIMIT 5
");

// Pending buyer requests
$buyer_requests = $conn->query("
    SELECT r.id, r.status, r.created_at, p.title, p.price,
           u.fullName AS buyer_name, s.fullName AS seller_name
    FROM requests r
    JOIN properties p ON r.property_id=p.id
    JOIN users u ON r.buyer_id=u.id
    JOIN users s ON p.seller_id=s.id
    WHERE r.status='pending'
    ORDER BY r.created_at DESC LIMIT 5
");

// Recent users
$recent_users = $conn->query("SELECT fullName, email, role, created_at FROM users WHERE role != 'admin' ORDER BY id DESC LIMIT 5");

// Recent completed transactions
$recent_tx = $escrow_col_exists ? $conn->query("
    SELECT t.funds_released_at, p.title, t.sale_price, t.commission_amount
    FROM transactions t JOIN properties p ON t.property_id=p.id
    WHERE t.escrow_status='completed'
    ORDER BY t.funds_released_at DESC LIMIT 5
") : $conn->query("
    SELECT t.confirmed_at AS funds_released_at, p.title, t.sale_price, t.commission_amount
    FROM transactions t JOIN properties p ON t.property_id=p.id
    ORDER BY t.confirmed_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — Ashashach</title>
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .action-alert{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-radius:10px;margin-bottom:10px;font-size:.88rem;font-weight:600}
    .aa-red{background:#fee2e2;color:#991b1b;border-left:4px solid var(--danger)}
    .aa-yellow{background:#fef3c7;color:#92400e;border-left:4px solid var(--warning)}
    .aa-purple{background:#ede9fe;color:#5b21b6;border-left:4px solid #7c3aed}
    .aa-blue{background:#e0f2fe;color:#0369a1;border-left:4px solid #0ea5e9}
    .escrow-pill{display:inline-flex;align-items:center;gap:4px;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:700}
    .ep-held{background:#ede9fe;color:#5b21b6}
    .ep-processing{background:#fef3c7;color:#92400e}
    .ep-verified{background:#d1fae5;color:#065f46}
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
    .notif-empty{padding:28px;text-align:center;color:var(--muted);font-size:.85rem}
  </style>
</head>
<body>
<?php
$topnav_base  = '../';
$topnav_links = [
  ['href'=>'admin_dashboard.php','label'=>'Dashboard','active'=>true,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>'],
  ['href'=>'manage_users.php','label'=>'Users','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>'],
  ['href'=>'manage_properties.php','label'=>'Properties','active'=>false,'badge'=>$pending_approval,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>'],
  ['href'=>'transactions.php','label'=>'Transactions','active'=>false,'badge'=>$fund_hold_count,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>'],
  ['href'=>'messages.php','label'=>'Messages','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'],
  ['href'=>'buy_requests.php','label'=>'Buy Requests','active'=>false,'badge'=>$pending_reqs,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'],
  ['href'=>'edit_profile.php','label'=>'My Profile','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'],
];
include '../api/topnav.php';
?>

<main class="main-content">
  <div class="page-header">
    <div>
      <h1 style="font-size:1.8rem;font-weight:800;color:var(--green);margin-bottom:2px" data-t="Admin Dashboard">Admin Dashboard</h1>
      <p class="text-muted" style="font-size:.9rem"><span data-t="Control Center">Control Center</span> — <?=$admin_name?></p>
    </div>
    <!-- Notification Bell -->
    <div class="notif-bell" id="notifBell">
      <button class="notif-btn" onclick="toggleNotif(event)">
        🔔
        <?php if($admin_notif_count > 0): ?>
          <span id="notifBadge" class="notif-count"><?=$admin_notif_count?></span>
        <?php endif; ?>
      </button>
      <div class="notif-panel" id="notifPanel">
        <div class="notif-panel-header">
          <span>🔔 Notifications</span>
          <span style="font-size:.75rem"><?=$admin_notif_count?> new</span>
        </div>
        <?php if(empty($admin_notifs)): ?>
          <div class="notif-empty">No new notifications</div>
        <?php else: foreach($admin_notifs as $n): ?>
          <a href="<?=htmlspecialchars($n['link'])?>" class="notif-item">
            <div class="notif-icon" style="background:<?=$n['color']?>18">
              <span style="font-size:1.1rem"><?=$n['icon']?></span>
            </div>
            <div class="notif-text"><?=htmlspecialchars($n['msg'])?></div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <?php if(isset($_GET['msg'])): ?><div class="alert alert-success" data-auto-dismiss>✅ <?=htmlspecialchars($_GET['msg'])?><button class="close-btn">&#x2715;</button></div><?php endif; ?>
  <?php if(isset($_GET['error'])): ?><div class="alert alert-danger" data-auto-dismiss>⚠ <?=htmlspecialchars($_GET['error'])?><button class="close-btn">&#x2715;</button></div><?php endif; ?>

  <!-- Action Alerts -->
  <?php if($pending_approval > 0): ?>
  <div class="action-alert aa-yellow">
    <span>&#127968; <?=$pending_approval?> properties pending approval</span>
    <a href="manage_properties.php?filter=pending" class="btn btn-warning btn-sm">Review Now</a>
  </div>
  <?php endif; ?>
  <?php if($pending_reqs > 0): ?>
  <div class="action-alert aa-blue">
    <span>&#128722; <?=$pending_reqs?> new buyer requests — notify seller</span>
    <a href="buy_requests.php?filter=pending" class="btn btn-outline btn-sm">View</a>
  </div>
  <?php endif; ?>
  <?php if($needs_action > 0): ?>
  <div class="action-alert aa-red">
    <span>&#9889; <?=$needs_action?> requests — seller approved, Admin action needed</span>
    <a href="buy_requests.php?filter=seller_review" class="btn btn-danger btn-sm">Approve Now</a>
  </div>
  <?php endif; ?>
  <?php if($needs_verify > 0): ?>
  <div class="action-alert aa-purple">
    <span>&#128203; <?=$needs_verify?> transfer documents waiting verification</span>
    <a href="buy_requests.php?filter=processing" class="btn btn-outline btn-sm">Verify</a>
  </div>
  <?php endif; ?>

  <!-- Stat Cards -->
  <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    <div class="stat-card stat-blue">
      <div class="label" data-t="Total Users">Total Users</div>
      <div class="value"><?=$total_users?></div>
      <div style="font-size:.75rem;opacity:.8;margin-top:4px"><?=$total_sellers?> sellers · <?=$total_buyers?> buyers</div>
    </div>
    <div class="stat-card stat-green">
      <div class="label" data-t="Properties">Properties</div>
      <div class="value"><?=$total_properties?></div>
      <div style="font-size:.75rem;opacity:.8;margin-top:4px"><?=$total_sold?> <span data-t="sold">sold</span></div>
    </div>
    <div class="stat-card stat-purple">
      <div class="label" data-t="Fund Hold Active">Fund Hold Active</div>
      <div class="value"><?=$fund_hold_count?></div>
      <div style="font-size:.75rem;opacity:.8;margin-top:4px"><?=number_format($fund_hold_total)?> ETB held</div>
    </div>
    <div class="stat-card stat-yellow">
      <div class="label" data-t="Commission Earned">Total Income</div>
      <div class="value" style="font-size:1.3rem"><?=number_format($earned + $earned_sf,2)?></div>
      <div style="font-size:.75rem;opacity:.8;margin-top:4px">ETB · Comm: <?=number_format($earned,2)?> + Fee: <?=number_format($earned_sf,2)?></div>
    </div>
  </div>

  <!-- Fund Hold Active Transactions -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h3 style="font-size:1.05rem">🔒 <span data-t="Active Fund Hold Transactions">Active Fund Hold Transactions</span> <?php if($fund_hold_count>0):?><span class="badge badge-pending" style="margin-left:8px"><?=$fund_hold_count?></span><?php endif;?></h3>
        <a href="transactions.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if($fund_hold_active && $fund_hold_active !== false && $fund_hold_active->num_rows > 0): ?>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>Property</th><th>Buyer</th><th>Seller</th><th>Amount</th><th>Fund Hold Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php while($e=$fund_hold_active->fetch_assoc()):
            $es = $e['escrow_status'];
            $pill_cls = ['payment_held'=>'ep-held','processing'=>'ep-processing','ownership_verified'=>'ep-verified'][$es] ?? '';
            $pill_lbl = ['payment_held'=>'💰 Payment Held','processing'=>'⚙ Processing','ownership_verified'=>'✅ Ownership Verified'][$es] ?? $es;
          ?>
          <tr>
            <td><strong><?=htmlspecialchars($e['title'])?></strong></td>
            <td><?=htmlspecialchars($e['buyer'])?></td>
            <td><?=htmlspecialchars($e['seller'])?></td>
            <td style="font-weight:700;color:var(--green)"><?=number_format($e['sale_price'])?> ETB</td>
            <td><span class="escrow-pill <?=$pill_cls?>"><?=$pill_lbl?></span></td>
            <td>
              <?php if($es === 'processing' && $e['transfer_doc']): ?>
                <a href="buy_requests.php?filter=processing" class="btn btn-success btn-sm">✅ Verify Doc</a>
              <?php elseif($es === 'ownership_verified'): ?>
                <a href="buy_requests.php?filter=ownership_verified" class="btn btn-sm" style="background:#7c3aed;color:#fff;border:none;font-weight:700;padding:6px 12px;border-radius:8px;text-decoration:none;font-size:.8rem">
                  📜 Upload Legal Doc / Pay Seller
                </a>
              <?php elseif($es === 'payment_held'): ?>
                <a href="buy_requests.php?filter=payment_held" class="btn btn-outline btn-sm">⏳ View</a>
              <?php else: ?>
                <span style="font-size:.78rem;color:var(--muted)">⏳ Seller uploading...</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p class="text-muted" style="padding:16px 0;text-align:center">No active fund hold transactions.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Approved Requests — Waiting Fund Hold Payment -->
  <?php if($approved_reqs && $approved_reqs->num_rows > 0): ?>
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h3 style="font-size:1.05rem">💳 Approved — Waiting Fund Hold Payment Confirmation</h3>
        <a href="buy_requests.php?filter=approved" class="btn btn-outline btn-sm">View All</a>
      </div>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>Property</th><th>Seller</th><th>Buyer</th><th>Price</th><th>Commission</th><th>Action</th></tr></thead>
          <tbody>
          <?php while($row=$approved_reqs->fetch_assoc()): ?>
          <tr>
            <td><strong><?=htmlspecialchars($row['title'])?></strong></td>
            <td><?=htmlspecialchars($row['seller'])?></td>
            <td><?=htmlspecialchars($row['buyer'])?></td>
            <td><?=number_format($row['price'])?> ETB</td>
            <td style="color:var(--green);font-weight:700"><?=number_format($row['commission'],2)?> ETB</td>
            <td><a href="finalize_sale.php?request_id=<?=(int)$row['request_id']?>" class="btn btn-success btn-sm">🔒 Confirm &amp; Hold Funds</a></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Pending Land Approvals -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h3 style="font-size:1.05rem">🏠 <span data-t="Pending Land Approvals">Pending Land Approvals</span> <?php if($pending_approval>0):?><span class="badge badge-pending" style="margin-left:8px"><?=$pending_approval?></span><?php endif;?></h3>
        <a href="manage_properties.php?filter=pending" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if($pending_lands && $pending_lands->num_rows > 0): ?>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>Image</th><th>Title</th><th>Seller</th><th>Price</th><th>Location</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while($land=$pending_lands->fetch_assoc()):
            $limg = !empty($land['image']) ? '../uploads/images/'.htmlspecialchars($land['image']) : '../uploads/images/hero.jpg';
          ?>
          <tr>
            <td><img src="<?=$limg?>" style="width:52px;height:40px;object-fit:cover;border-radius:6px" alt=""></td>
            <td><strong><?=htmlspecialchars($land['title'])?></strong></td>
            <td><?=htmlspecialchars($land['seller_name'])?></td>
            <td style="color:var(--green);font-weight:700"><?=number_format($land['price'])?> ETB</td>
            <td><?=htmlspecialchars($land['location'])?></td>
            <td style="font-size:.8rem;color:var(--muted)"><?=date('M d, Y',strtotime($land['created_at']))?></td>
            <td style="display:flex;gap:6px;flex-wrap:wrap">
              <a href="review_property.php?id=<?=$land['id']?>" class="btn btn-outline btn-sm">🔍 Review</a>
              <form method="POST" action="manage_properties.php" style="display:inline">
                <input type="hidden" name="id" value="<?=$land['id']?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-success btn-sm" onclick="return confirm('Approve?')">✔</button>
              </form>
              <form method="POST" action="manage_properties.php" style="display:inline" onsubmit="return confirm('Reject?')">
                <input type="hidden" name="id" value="<?=$land['id']?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-danger btn-sm">✖</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p class="text-muted" style="padding:16px 0;text-align:center">No pending land approvals.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Pending Buyer Requests -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h3 style="font-size:1.05rem">🛒 <span data-t="New Buyer Requests">New Buyer Requests</span> <?php if($pending_reqs>0):?><span class="badge badge-pending" style="margin-left:8px"><?=$pending_reqs?></span><?php endif;?></h3>
        <a href="buy_requests.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if($buyer_requests && $buyer_requests->num_rows > 0): ?>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>Property</th><th>Buyer</th><th>Seller</th><th>Price</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
          <?php while($req=$buyer_requests->fetch_assoc()): ?>
          <tr>
            <td><strong><?=htmlspecialchars($req['title'])?></strong></td>
            <td><?=htmlspecialchars($req['buyer_name'])?></td>
            <td><?=htmlspecialchars($req['seller_name'])?></td>
            <td style="color:var(--green);font-weight:700"><?=number_format($req['price'])?> ETB</td>
            <td style="font-size:.8rem;color:var(--muted)"><?=date('M d, Y',strtotime($req['created_at']))?></td>
            <td><a href="buy_requests.php?filter=pending" class="btn btn-outline btn-sm">📨 Notify Seller</a></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p class="text-muted" style="padding:16px 0;text-align:center">No new buyer requests.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Bottom: Recent Users + Recent Transactions -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px">    <div class="card">
      <div class="card-body">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-size:1rem">👥 <span data-t="Recent Registrations">Recent Registrations</span></h3>
          <a href="manage_users.php" class="btn btn-outline btn-sm">Manage</a>
        </div>
        <?php if($recent_users && $recent_users->num_rows > 0): ?>
          <?php while($u=$recent_users->fetch_assoc()): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
            <div>
              <div style="font-weight:600;font-size:.9rem"><?=htmlspecialchars($u['fullName'])?></div>
              <div style="font-size:.78rem;color:var(--muted)"><?=htmlspecialchars($u['email'])?></div>
            </div>
            <span class="badge badge-<?=strtolower($u['role'])?>"><?=ucfirst($u['role'])?></span>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-muted" style="padding:16px 0">No users yet.</p>
        <?php endif; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-size:1rem">💰 <span data-t="Recent Completed Sales">Recent Completed Sales</span></h3>
          <a href="transactions.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if($recent_tx && $recent_tx->num_rows > 0): ?>
          <?php while($t=$recent_tx->fetch_assoc()): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
            <div>
              <div style="font-weight:600;font-size:.9rem"><?=htmlspecialchars($t['title'])?></div>
              <div style="font-size:.78rem;color:var(--muted)"><?=$t['funds_released_at'] ? date('M d, Y',strtotime($t['funds_released_at'])) : '—'?></div>
            </div>
            <div style="text-align:right">
              <div style="font-weight:700;font-size:.88rem;color:var(--green)"><?=number_format($t['commission_amount'],2)?> ETB</div>
              <div style="font-size:.75rem;color:var(--muted)">commission</div>
            </div>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-muted" style="padding:16px 0">No completed sales yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Payment Settings -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <h3 style="font-size:1rem;font-weight:700;margin-bottom:16px">&#128176; Payment Settings</h3>
      <p style="font-size:.82rem;color:var(--muted);margin-bottom:16px">This info is shown to buyers on their dashboard.</p>
      <form method="POST">
        <input type="hidden" name="update_payment_settings" value="1">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:700;color:var(--danger)">&#128200; Commission Rate (%) — Seller pays</label>
            <div style="display:flex;align-items:center;gap:10px">
              <input type="number" name="commission_rate" class="form-control" step="0.01" min="0" max="100"
                     value="<?=htmlspecialchars($pay_settings['commission_rate'] ?? $commission_rate)?>"
                     style="max-width:140px">
            </div>
            <p style="font-size:.75rem;color:var(--muted);margin-top:4px">Deducted from seller payout. e.g. 2% on 500,000 ETB = 10,000 ETB commission.</p>
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:700;color:#d97706">&#128176; Service Fee (ETB) — Buyer pays flat amount</label>
            <div style="display:flex;align-items:center;gap:10px">
              <input type="number" name="service_fee_amount" class="form-control" step="1" min="0" max="50000"
                     value="<?=htmlspecialchars($pay_settings['service_fee_amount'] ?? $service_fee_amount)?>"
                     style="max-width:140px">
            </div>
            <p style="font-size:.75rem;color:var(--muted);margin-top:4px">Fixed ETB amount added on top of land price. e.g. 1000 ETB per transaction.</p>
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:600">Bank Name</label>
            <input type="text" name="bank_name" class="form-control" value="<?=htmlspecialchars($pay_settings['bank_name'] ?? 'Commercial Bank of Ethiopia (CBE)')?>">
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:600">Account Number</label>
            <input type="text" name="account_number" class="form-control" value="<?=htmlspecialchars($pay_settings['account_number'] ?? '')?>">
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:600">Account Name</label>
            <input type="text" name="account_name" class="form-control" value="<?=htmlspecialchars($pay_settings['account_name'] ?? '')?>">
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:600">Telebirr Number</label>
            <input type="text" name="telebirr" class="form-control" value="<?=htmlspecialchars($pay_settings['telebirr'] ?? '')?>">
          </div>
          <div class="form-group">
            <label style="font-size:.82rem;font-weight:600">CBE Birr Number</label>
            <input type="text" name="cbe_birr" class="form-control" value="<?=htmlspecialchars($pay_settings['cbe_birr'] ?? '')?>">
          </div>
        </div>
        <button type="submit" class="btn btn-green btn-sm" style="margin-top:8px">&#128190; Save Settings</button>
      </form>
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
  if (bell && !bell.contains(e.target))
    document.getElementById('notifPanel').classList.remove('open');
});
function updateFeePreview(rate) {
  const fee = 500000 * (parseFloat(rate) / 100);
  const el = document.getElementById('feeAmt');
  if (el) el.textContent = isNaN(fee) ? '—' : fee.toLocaleString('en-ET', {minimumFractionDigits:2}) + ' ETB';
}
</script>
</body>
</html>

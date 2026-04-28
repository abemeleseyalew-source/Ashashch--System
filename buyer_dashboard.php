<?php
session_start();
include '../api/db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') { header('Location: ../login.html'); exit; }
check_session_timeout();
$bid = (int)$_SESSION['user_id'];

// Get admin ID
$admin_res = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
$admin_id  = ($admin_res && ($admin_row = $admin_res->fetch_assoc())) ? (int)$admin_row['id'] : 0;

// Handle receipt upload
$upload_msg = ''; $upload_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_receipt'])) {
    $rid = (int)($_POST['request_id'] ?? 0);
    $chk = $conn->prepare("SELECT r.id, p.title FROM requests r JOIN properties p ON r.property_id=p.id WHERE r.id=? AND r.buyer_id=? AND r.status='approved'");
    $chk->bind_param('ii', $rid, $bid); $chk->execute();
    $req_row = $chk->get_result()->fetch_assoc();

    if ($req_row) {
        if (!empty($_FILES['receipt_file']['name']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','pdf'])) {
                $fname = 'receipt_buyer_' . $bid . '_' . time() . '.' . $ext;
                $dir   = '../uploads/documents/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                if (move_uploaded_file($_FILES['receipt_file']['tmp_name'], $dir . $fname)) {
                    // Save receipt filename to requests table
                    $conn->query("ALTER TABLE requests ADD COLUMN IF NOT EXISTS buyer_receipt VARCHAR(255) DEFAULT NULL");
                    $ur = $conn->prepare("UPDATE requests SET buyer_receipt=? WHERE id=?");
                    $ur->bind_param('si', $fname, $rid); $ur->execute();
                    // Notify admin
                    $msg_text = "Buyer uploaded payment receipt for \"{$req_row['title']}\". Please verify and confirm fund hold.";
                    $sm = $conn->prepare("INSERT INTO messages (sender_id,receiver_id,message,created_at) VALUES (?,?,?,NOW())");
                    $sm->bind_param('iis', $bid, $admin_id, $msg_text); $sm->execute();
                    $upload_msg = 'Receipt uploaded! Admin will verify it.';
                } else { $upload_err = 'File could not be uploaded.'; }
            } else { $upload_err = 'Only JPG, PNG, or PDF files are allowed.'; }
        } else {
            $err_map = [1=>'File is too large', 4=>'No file selected'];
            $upload_err = $err_map[$_FILES['receipt_file']['error'] ?? 4] ?? 'Upload error';
        }
    } else { $upload_err = 'Request not found or status is invalid.'; }
}

// Filters
$search    = trim($_GET['search']    ?? '');
$min_price = (int)($_GET['min_price'] ?? 0);
$max_price = (int)($_GET['max_price'] ?? 0);
$size_f    = trim($_GET['size']       ?? '');
$type_f    = trim($_GET['type']       ?? '');

$sql    = "SELECT p.*, u.fullName AS seller_name, u.id AS seller_id,
            (SELECT COUNT(*) FROM favorites WHERE user_id=? AND property_id=p.id) AS is_fav
           FROM properties p JOIN users u ON p.seller_id=u.id
           WHERE p.status='approved'";
$params = [$bid]; $types = 'i';

if ($search)    { $sql .= " AND (p.title LIKE ? OR p.location LIKE ?)"; $like="%$search%"; $params[]=$like; $params[]=$like; $types.='ss'; }
if ($min_price) { $sql .= " AND p.price >= ?"; $params[]=$min_price; $types.='i'; }
if ($max_price) { $sql .= " AND p.price <= ?"; $params[]=$max_price; $types.='i'; }
if ($size_f)    { $sql .= " AND p.size LIKE ?"; $params[]="%$size_f%"; $types.='s'; }
if ($type_f)    { $sql .= " AND p.type = ?"; $params[]=$type_f; $types.='s'; }
$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Stats
$stats = $conn->query("SELECT
    (SELECT COUNT(*) FROM requests WHERE buyer_id=$bid) AS total_req,
    (SELECT COUNT(*) FROM requests WHERE buyer_id=$bid AND status IN ('approved','payment_held','processing','ownership_verified')) AS approved,
    (SELECT COUNT(*) FROM favorites WHERE user_id=$bid) AS favs,
    (SELECT COUNT(*) FROM messages  WHERE receiver_id=$bid AND is_read=0) AS unread
")->fetch_assoc();

// Active fund hold / approved requests for payment info banner
$active_requests = $conn->query("
    SELECT r.id AS request_id, r.status, p.title, p.price, p.location, p.document
    FROM requests r
    JOIN properties p ON r.property_id = p.id
    WHERE r.buyer_id = $bid AND r.status IN ('approved','payment_held','processing','ownership_verified')
    ORDER BY r.id DESC
");

// Admin payment info
$pay_info = [];
$si = $conn->query("SHOW TABLES LIKE 'settings'");
if ($si && $si->num_rows > 0) {
    $rows = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('bank_name','account_number','account_name','telebirr','cbe_birr','service_fee_amount')");
    if ($rows) while($r=$rows->fetch_assoc()) $pay_info[$r['setting_key']] = $r['setting_value'];
}
$service_fee_amount = (float)($pay_info['service_fee_amount'] ?? 1000.00);

// Recent completed requests (shown when no active requests)
$recent_completed = $conn->query("
    SELECT r.id AS request_id, r.status, r.created_at, p.title, p.price, p.location, p.image,
           t.sale_price, t.service_fee, t.funds_released_at
    FROM requests r
    JOIN properties p ON r.property_id = p.id
    LEFT JOIN transactions t ON t.property_id = r.property_id AND t.buyer_id = r.buyer_id
    WHERE r.buyer_id = $bid AND r.status IN ('completed','rejected')
    ORDER BY r.created_at DESC LIMIT 5
");

// Notifications
$notifs = $conn->query("
    SELECT r.status, r.updated_at, p.title
    FROM requests r JOIN properties p ON r.property_id=p.id
    WHERE r.buyer_id=$bid AND r.status != 'pending'
    ORDER BY r.updated_at DESC LIMIT 8
");
$notif_icons = [
    'seller_review'      => ['&#128260;','#0ea5e9','Your request reached the seller'],
    'approved'           => ['&#9989;','#16a34a','Request approved � proceed with payment'],
    'payment_held'       => ['&#128274;','#7c3aed','Payment held securely � transfer in progress'],
    'processing'         => ['&#9881;','#f59e0b','Ownership transfer is in progress'],
    'ownership_verified' => ['&#128203;','#0ea5e9','Transfer verified � funds will be released'],
    'completed'          => ['&#127881;','#16a34a','Sale completed! The property is yours'],
    'rejected'           => ['&#10060;','#e53935','Your request was rejected'],
];
$notif_count_buyer = ($notifs ? $notifs->num_rows : 0);
$seen_key = 'buyer_seen_notifs_' . $bid;
if (!isset($_SESSION[$seen_key])) $_SESSION[$seen_key] = [];

$current_fps = [];
if ($notifs && $notifs->num_rows > 0) {
    $notifs->data_seek(0);
    while ($n = $notifs->fetch_assoc()) {
        $current_fps[] = $n['title'] . '|' . $n['status'];
    }
    $notifs->data_seek(0);
}
$new_fps = array_diff($current_fps, $_SESSION[$seen_key]);
$notif_count_buyer = count($new_fps);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buyer Dashboard � Ashashach</title>
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .fav-btn{background:none;border:none;cursor:pointer;font-size:1.3rem;line-height:1;padding:4px;transition:transform .2s}
    .fav-btn:hover{transform:scale(1.3)}
    .verified-badge{display:inline-flex;align-items:center;gap:3px;background:#d1fae5;color:#065f46;font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:20px}
    .notif-dot{width:8px;height:8px;border-radius:50%;background:var(--danger);display:inline-block;margin-left:4px;vertical-align:middle}
    .notif-panel{position:absolute;right:0;top:calc(100% + 8px);width:330px;background:#fff;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,.15);z-index:500;display:none;border:1px solid var(--border);overflow:hidden}
    .notif-panel.open{display:block}
    .notif-item{display:flex;align-items:flex-start;gap:10px;padding:12px 16px;border-bottom:1px solid var(--border);text-decoration:none;color:var(--text);transition:background .15s}
    .notif-item:hover{background:#f0fdf4}
    .notif-item:last-child{border-bottom:none}
    .notif-icon{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
    .notif-text{font-size:.82rem;line-height:1.45;flex:1}
    .notif-time{font-size:.7rem;color:var(--muted);margin-top:3px}
    .card-actions{display:flex;gap:8px;margin-top:12px}
  </style>
</head>
<body>
<?php
$topnav_base  = '../';
$topnav_links = [
  ['href'=>'buyer_dashboard.php','label'=>'Dashboard','active'=>true,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>'],
  ['href'=>'favorites.php','label'=>'Favorites','active'=>false,'badge'=>(int)$stats['favs'],'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>'],
  ['href'=>'my_requests.php','label'=>'My Requests','active'=>false,'badge'=>(int)$stats['approved'],'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'],
  ['href'=>'messages.php','label'=>'Messages','active'=>false,'badge'=>(int)$stats['unread'],'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'],
  ['href'=>'profile.php','label'=>'Profile','active'=>false,'badge'=>0,'icon'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'],
];
include '../api/topnav.php';
?>

<main class="main-content">
  <div class="page-header">
    <div>
      <h1 style="font-size:1.8rem;font-weight:800;color:var(--green);margin-bottom:2px" data-t="Buyer Dashboard">Buyer Dashboard</h1>
      <h2 style="font-size:1.1rem;font-weight:500;margin-top:4px"><span data-t="Welcome">Welcome</span>, <?=htmlspecialchars($_SESSION['fullName'] ?? 'Buyer')?></h2>
    </div>
    <!-- Notification bell -->
    <div style="position:relative" id="notifBell">
      <button id="notifBtn" class="btn btn-outline btn-sm" style="position:relative;display:flex;align-items:center;gap:6px">
        &#128276; <span data-t="Notifications">Notifications</span>
        <?php if($notif_count_buyer > 0): ?>
          <span id="notifBadge" style="position:absolute;top:-6px;right:-6px;background:var(--danger);color:#fff;border-radius:50%;min-width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:800;padding:0 3px;border:2px solid #fff"><?=$notif_count_buyer?></span>
        <?php endif; ?>
      </button>
      <div class="notif-panel" id="notifPanel">
        <div style="padding:12px 16px;font-weight:700;font-size:.82rem;color:var(--muted);border-bottom:1px solid var(--border);background:#f8fafc;display:flex;justify-content:space-between">
          <span>&#128276; UPDATES</span><span><?=$notif_count_buyer?> new</span>
        </div>
        <?php if($notifs && $notifs->num_rows > 0): $notifs->data_seek(0); while($n=$notifs->fetch_assoc()):
          $ni = $notif_icons[$n['status']] ?? ['&#128204;','#6b7280',$n['status']];
          $diff = time()-strtotime($n['updated_at']);
          $ago = $diff<60?'Now':($diff<3600?(int)($diff/60).' min ago':($diff<86400?(int)($diff/3600).' hr ago':date('M j',strtotime($n['updated_at']))));
        ?>
        <a href="my_requests.php" class="notif-item">
          <div class="notif-icon" style="background:<?=$ni[1]?>18"><span style="font-size:1.1rem"><?=$ni[0]?></span></div>
          <div class="notif-text">
            <strong><?=htmlspecialchars($n['title'])?></strong><br>
            <?=$ni[2]?>
            <div class="notif-time"><?=$ago?></div>
          </div>
        </a>
        <?php endwhile; else: ?>
        <div style="padding:24px;text-align:center;color:var(--muted);font-size:.85rem">No new updates</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:24px">
    <div class="stat-card stat-blue"><div class="label" data-t="Total Requests">Total Requests</div><div class="value"><?=$stats['total_req']?></div></div>
    <div class="stat-card stat-green"><div class="label" data-t="Active Requests">Active Requests</div><div class="value"><?=$stats['approved']?></div></div>
    <div class="stat-card stat-yellow"><div class="label" data-t="Favorites">Favorites</div><div class="value"><?=$stats['favs']?></div></div>
    <div class="stat-card stat-purple"><div class="label" data-t="Unread Messages">Unread Messages</div><div class="value"><?=$stats['unread']?></div></div>
  </div>

  <?php if(isset($_GET['msg'])): ?>
  <div class="alert alert-success" data-auto-dismiss style="margin-bottom:16px">&#9989; <?=htmlspecialchars($_GET['msg'])?><button class="close-btn">&#x2715;</button></div>
  <?php endif; ?>
  <?php if(isset($_GET['error'])): ?>
  <div class="alert alert-danger" data-auto-dismiss style="margin-bottom:16px">&#9888; <?=htmlspecialchars($_GET['error'])?><button class="close-btn">&#x2715;</button></div>
  <?php endif; ?>

  <?php if($active_requests && $active_requests->num_rows > 0): ?>
  <!-- Active Requests + Payment Info -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">

    <!-- Left: Active requests status -->
    <div class="card">
      <div class="card-body">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:14px">&#128203; My Active Requests</h3>

        <?php if($upload_msg): ?>
        <div class="alert alert-success" style="margin-bottom:12px">&#9989; <?=htmlspecialchars($upload_msg)?></div>
        <?php endif; ?>
        <?php if($upload_err): ?>
        <div class="alert alert-danger" style="margin-bottom:12px">&#9888; <?=htmlspecialchars($upload_err)?></div>
        <?php endif; ?>

        <?php $active_requests->data_seek(0); while($ar = $active_requests->fetch_assoc()):
          $st = $ar['status'];
          $step_map = ['approved'=>1,'payment_held'=>2,'processing'=>3,'ownership_verified'=>4];
          $step = $step_map[$st] ?? 0;
          $st_labels = [
            'approved'           => ['&#9989;','#16a34a','Approved &mdash; please make payment and upload receipt'],
            'payment_held'       => ['&#128274;','#7c3aed','Payment held &mdash; transfer in progress'],
            'processing'         => ['&#9881;','#f59e0b','Ownership transfer in progress'],
            'ownership_verified' => ['&#128203;','#0ea5e9','Transfer verified'],
          ];
          $si = $st_labels[$st] ?? ['&#128204;','#6b7280',$st];
        ?>
        <div style="border:1px solid var(--border);border-radius:12px;padding:14px;margin-bottom:10px">
          <div style="font-weight:700;font-size:.9rem;margin-bottom:4px"><?=htmlspecialchars($ar['title'])?></div>
          <div style="font-size:.8rem;color:var(--muted);margin-bottom:8px">&#128205; <?=htmlspecialchars($ar['location'])?> &nbsp;|&nbsp; <?=number_format($ar['price'])?> ETB</div>
          <!-- Progress bar -->
          <div style="display:flex;gap:3px;margin-bottom:8px">
            <?php for($i=1;$i<=4;$i++): ?>
            <div style="flex:1;height:5px;border-radius:3px;background:<?=$i<=$step?'var(--green)':'#e2e8f0'?>"></div>
            <?php endfor; ?>
          </div>
          <div style="display:flex;align-items:center;gap:6px;font-size:.82rem;font-weight:600;color:<?=$si[1]?>;margin-bottom:10px">
            <span><?=$si[0]?></span> <?=$si[2]?>
          </div>
          <?php if($st === 'approved'):
            $fee2 = $service_fee_amount;
            $total2 = $ar['price'] + $fee2;
          ?>
          <!-- Two-payment breakdown box -->
          <div style="background:#fef3c7;border:1.5px solid #f59e0b;border-radius:10px;padding:12px 14px;margin-bottom:10px">
            <div style="font-weight:700;font-size:.82rem;color:#92400e;margin-bottom:8px">&#128179; You must send 2 separate payments to Admin:</div>
            <div style="display:flex;flex-direction:column;gap:6px">
              <div style="display:flex;justify-content:space-between;align-items:center;background:#fff;border-radius:6px;padding:7px 10px;font-size:.82rem">
                <span>1&#65039;&#8419; Land Payment</span>
                <strong style="color:var(--green)"><?=number_format($ar['price'])?> ETB</strong>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;background:#fff;border-radius:6px;padding:7px 10px;font-size:.82rem">
                <span>2&#65039;&#8419; Service Fee (flat)</span>
                <strong style="color:var(--danger)"><?=number_format($fee2,2)?> ETB</strong>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;background:#92400e;border-radius:6px;padding:7px 10px;font-size:.85rem;color:#fff">
                <span style="font-weight:700">Total to Pay</span>
                <strong><?=number_format($total2,2)?> ETB</strong>
              </div>
            </div>
          </div>
          <?php endif; ?>
          <?php if(!empty($ar['document'])): ?>
          <a href="../uploads/documents/<?=htmlspecialchars($ar['document'])?>" target="_blank"
             style="display:inline-flex;align-items:center;gap:6px;font-size:.8rem;font-weight:700;color:var(--green);text-decoration:none;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:6px 12px;margin-bottom:10px">
            &#128196; View Land Document
          </a>
          <?php endif; ?>
          <?php if($st === 'approved'): ?>
          <!-- Receipt upload form -->
          <form method="POST" enctype="multipart/form-data"
                style="background:#f0fdf4;border:1.5px dashed var(--green);border-radius:10px;padding:12px">
            <input type="hidden" name="upload_receipt" value="1">
            <input type="hidden" name="request_id" value="<?=$ar['request_id']?>">
            <div style="font-size:.8rem;font-weight:700;color:var(--green);margin-bottom:8px">&#128228; Upload Payment Receipt</div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <label for="rcpt_dash_<?=$ar['request_id']?>" style="flex:1;cursor:pointer;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--border);border-radius:8px;padding:7px 12px;font-size:.8rem;color:var(--muted);min-width:0;overflow:hidden">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;flex-shrink:0"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span id="fileName_<?=$ar['request_id']?>" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Choose file...</span>
              </label>
              <input type="file" id="rcpt_dash_<?=$ar['request_id']?>" name="receipt_file" accept="image/*,.pdf" required
                     style="position:absolute;opacity:0;width:0;height:0"
                     onchange="document.getElementById('fileName_<?=$ar['request_id']?>').textContent=this.files[0]?.name||'Choose file...'">
              <button type="submit" class="btn btn-green btn-sm"
                      onclick="return confirm('Send receipt to Admin?')">&#128228; Send</button>
            </div>
            <p style="font-size:.72rem;color:var(--muted);margin-top:6px">JPG, PNG, PDF &mdash; upload after making payment</p>
          </form>
          <?php elseif($st === 'ownership_verified'): ?>
          <!-- Fund receipt upload + legal doc download + release funds -->
          <?php
            $ov_q = $conn->prepare("SELECT r.fund_receipt, t.legal_doc FROM requests r LEFT JOIN transactions t ON t.property_id=r.property_id AND t.buyer_id=r.buyer_id WHERE r.id=? AND r.buyer_id=?");
            $ov_q->bind_param('ii', $ar['request_id'], $bid); $ov_q->execute();
            $ov = $ov_q->get_result()->fetch_assoc();
          ?>
          <?php if(!empty($ov['legal_doc'])): ?>
          <!-- Legal doc available — show download + thank you button prominently -->
          <div style="background:#d1fae5;border:1.5px solid #86efac;border-radius:10px;padding:12px;margin-top:8px">
            <div style="font-weight:700;font-size:.85rem;color:#065f46;margin-bottom:8px">&#128203; Court document is ready!</div>
            <a href="../uploads/documents/<?=htmlspecialchars($ov['legal_doc'])?>" target="_blank"
               style="display:flex;align-items:center;justify-content:center;gap:6px;background:var(--green);color:#fff;font-weight:700;font-size:.85rem;text-decoration:none;padding:9px 16px;border-radius:8px;margin-bottom:8px">
              &#11015; Download Court / Legal Document
            </a>
            <form method="POST" action="my_requests.php">
              <input type="hidden" name="request_id" value="<?=$ar['request_id']?>">
              <input type="hidden" name="action" value="release_funds">
              <button type="submit"
                      style="width:100%;background:linear-gradient(135deg,#16a34a,#22c55e);color:#fff;border:none;border-radius:10px;padding:12px 16px;font-size:.9rem;font-weight:700;cursor:pointer"
                      onclick="return confirm('Confirm you received the legal document and the land?')">
                &#9989; I received the document and land &mdash; Thank you!
              </button>
            </form>
          </div>
          <?php else: ?>
          <!-- No legal doc yet — show fund receipt upload if not done -->
          <?php if(empty($ov['fund_receipt'])): ?>
          <form method="POST" action="my_requests.php" enctype="multipart/form-data"
                style="background:#fef3c7;border:1.5px dashed #f59e0b;border-radius:10px;padding:12px;margin-top:6px">
            <input type="hidden" name="action" value="upload_fund_receipt">
            <input type="hidden" name="request_id" value="<?=$ar['request_id']?>">
            <div style="font-size:.8rem;font-weight:700;color:#92400e;margin-bottom:8px">&#128228; Upload Fund Transfer Receipt</div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <label for="fr_dash_<?=$ar['request_id']?>" style="flex:1;cursor:pointer;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #f59e0b;border-radius:8px;padding:7px 12px;font-size:.8rem;color:var(--muted);min-width:0;overflow:hidden">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;flex-shrink:0"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span id="fr_dash_lbl_<?=$ar['request_id']?>" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Choose file...</span>
              </label>
              <input type="file" id="fr_dash_<?=$ar['request_id']?>" name="fund_receipt" accept="image/*,.pdf" required
                     style="position:absolute;opacity:0;width:0;height:0"
                     onchange="document.getElementById('fr_dash_lbl_<?=$ar['request_id']?>').textContent=this.files[0]?.name||'Choose file...'">
              <button type="submit" class="btn btn-sm" style="background:#f59e0b;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-weight:700;cursor:pointer"
                      onclick="return confirm('Upload fund receipt and notify admin?')">&#128228; Send</button>
            </div>
          </form>
          <?php else: ?>
          <div style="background:#d1fae5;border-radius:8px;padding:8px 12px;margin-top:6px;font-size:.8rem;color:#065f46">
            &#9989; Fund receipt uploaded
          </div>
          <div style="background:#f0f9ff;border:1px solid #7dd3fc;border-radius:8px;padding:8px 12px;margin-top:6px;font-size:.8rem;color:#0369a1">
            &#9203; Waiting for admin to upload legal document...
          </div>
          <?php endif; ?>
          <?php endif; ?>
          <?php endif; ?>
        </div>
        <?php endwhile; ?>
        <a href="my_requests.php" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;margin-top:4px">View All Requests &#8594;</a>
      </div>
    </div>

    <!-- Right: Payment info -->
    <div class="card" style="border:2px solid var(--green)">
      <div class="card-body">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:4px;color:var(--green)">&#128176; Payment Info</h3>
        <p style="font-size:.8rem;color:var(--muted);margin-bottom:16px">Once your request is approved, send payment to the account below and upload your receipt.</p>

        <div style="background:#f0fdf4;border-radius:10px;padding:16px;margin-bottom:12px">
          <div style="font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:10px">&#127981; Bank Transfer</div>
          <div style="display:grid;gap:8px">
            <div style="display:flex;justify-content:space-between;font-size:.88rem">
              <span style="color:var(--muted)">Bank:</span>
              <strong><?= htmlspecialchars($pay_info['bank_name'] ?? 'Commercial Bank of Ethiopia (CBE)') ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.88rem">
              <span style="color:var(--muted)">Account No:</span>
              <strong style="color:var(--green);font-size:1rem;letter-spacing:1px"><?= htmlspecialchars($pay_info['account_number'] ?? '1000123456789') ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.88rem">
              <span style="color:var(--muted)">Account Name:</span>
              <strong><?= htmlspecialchars($pay_info['account_name'] ?? 'Ashashach Land Brokerage') ?></strong>
            </div>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
          <div style="background:#fef3c7;border-radius:10px;padding:12px;text-align:center">
            <div style="font-size:.72rem;font-weight:700;color:#92400e;margin-bottom:4px">&#128241; Telebirr</div>
            <div style="font-weight:800;font-size:.95rem;color:#92400e"><?= htmlspecialchars($pay_info['telebirr'] ?? '+251 983 002 824') ?></div>
          </div>
          <div style="background:#e0f2fe;border-radius:10px;padding:12px;text-align:center">
            <div style="font-size:.72rem;font-weight:700;color:#0369a1;margin-bottom:4px">&#128241; CBE Birr</div>
            <div style="font-weight:800;font-size:.95rem;color:#0369a1"><?= htmlspecialchars($pay_info['cbe_birr'] ?? '+251 983 002 824') ?></div>
          </div>
        </div>

        <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:10px;font-size:.78rem;color:#991b1b">
          &#9888; After making payment, upload your receipt. Funds are held securely by Admin until the process is complete.
        </div>

        <?php
          // Find approved request to attach upload to
          $approved_req = null;
          $approved_price = 0; $approved_fee = 0; $approved_total = 0;
          if ($active_requests && $active_requests->num_rows > 0) {
              $active_requests->data_seek(0);
              while ($ar2 = $active_requests->fetch_assoc()) {
                  if ($ar2['status'] === 'approved') {
                      $approved_req = $ar2;
                      $approved_fee   = $service_fee_amount;
                      $approved_total = $ar2['price'] + $approved_fee;
                      $approved_price = $ar2['price'];
                      break;
                  }
              }
          }
        ?>
        <?php if($approved_req): ?>
        <!-- Two-payment summary -->
        <div style="background:#fef3c7;border:1.5px solid #f59e0b;border-radius:10px;padding:12px;margin-top:14px;margin-bottom:10px">
          <div style="font-weight:700;font-size:.82rem;color:#92400e;margin-bottom:8px">&#128179; Send these 2 payments to admin:</div>
          <div style="display:flex;flex-direction:column;gap:5px">
            <div style="display:flex;justify-content:space-between;background:#fff;border-radius:6px;padding:6px 10px;font-size:.82rem">
              <span>1&#65039;&#8419; Land Payment</span><strong style="color:var(--green)"><?=number_format($approved_price)?> ETB</strong>
            </div>
            <div style="display:flex;justify-content:space-between;background:#fff;border-radius:6px;padding:6px 10px;font-size:.82rem">
              <span>2&#65039;&#8419; Service Fee</span><strong style="color:var(--danger)"><?=number_format($approved_fee,2)?> ETB</strong>
            </div>
            <div style="display:flex;justify-content:space-between;background:#92400e;border-radius:6px;padding:6px 10px;font-size:.85rem;color:#fff">
              <span style="font-weight:700">Total</span><strong><?=number_format($approved_total,2)?> ETB</strong>
            </div>
          </div>
        </div>
        <form method="POST" enctype="multipart/form-data" style="margin-top:4px">
          <input type="hidden" name="upload_receipt" value="1">
          <input type="hidden" name="request_id" value="<?=$approved_req['request_id']?>">
          <label for="dashRcptFile" style="display:flex;align-items:center;gap:8px;background:#f0fdf4;border:1.5px dashed var(--green);border-radius:10px;padding:10px 14px;cursor:pointer;margin-bottom:10px;font-size:.82rem;color:var(--green);font-weight:600">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px;flex-shrink:0"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <span id="dashRcpt" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Upload Payment Receipt (JPG, PNG, PDF)...</span>
          </label>
          <input type="file" id="dashRcptFile" name="receipt_file" accept="image/*,.pdf" required
                 style="position:absolute;opacity:0;width:0;height:0"
                 onchange="document.getElementById('dashRcpt').textContent=this.files[0]?.name||'Choose receipt file...'">
          <button type="submit" class="btn btn-green" style="width:100%;justify-content:center"
                  onclick="return confirm('Upload receipt and notify Admin?')">
            &#128172; Send Receipt to Admin
          </button>
        </form>
        <?php else: ?>
        <a href="my_requests.php" class="btn btn-green" style="width:100%;justify-content:center;margin-top:14px">
          &#128172; View My Requests
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if((!$active_requests || $active_requests->num_rows === 0) && $recent_completed && $recent_completed->num_rows > 0): ?>
  <!-- Recent completed/rejected requests shown when no active requests -->
  <div class="card" style="margin-bottom:24px">
    <div class="card-body">
      <h3 style="font-size:1rem;font-weight:700;margin-bottom:14px">&#128203; Recent Requests</h3>
      <?php while($rc2 = $recent_completed->fetch_assoc()):
        $rc_img = !empty($rc2['image']) ? '../uploads/images/'.htmlspecialchars($rc2['image']) : '../uploads/images/hero.jpg';
        $is_done = $rc2['status'] === 'completed';
      ?>
      <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border)">
        <img src="<?=$rc_img?>" style="width:60px;height:50px;object-fit:cover;border-radius:8px;flex-shrink:0" alt="">
        <div style="flex:1;min-width:0">
          <div style="font-weight:700;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($rc2['title'])?></div>
          <div style="font-size:.78rem;color:var(--muted)">&#128205; <?=htmlspecialchars($rc2['location'])?> &nbsp;|&nbsp; <?=number_format($rc2['price'])?> ETB</div>
          <?php if($is_done && $rc2['service_fee']): ?>
          <div style="font-size:.75rem;color:#065f46;margin-top:2px">
            Land: <?=number_format($rc2['sale_price'] ?? $rc2['price'])?> ETB + Service Fee: <?=number_format($rc2['service_fee'],2)?> ETB
          </div>
          <?php endif; ?>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;background:<?=$is_done?'#d1fae5':'#fee2e2'?>;color:<?=$is_done?'#065f46':'#991b1b'?>">
            <?=$is_done?'&#127881; Completed':'&#10060; Rejected'?>
          </span>
          <?php if($rc2['funds_released_at']): ?>
          <div style="font-size:.7rem;color:var(--muted);margin-top:3px"><?=date('M d, Y',strtotime($rc2['funds_released_at']))?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endwhile; ?>
      <a href="my_requests.php" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;margin-top:12px">View All Requests &#8594;</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- Search & Filter -->
  <div class="filter-card">
    <form method="GET">
      <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:12px;align-items:flex-end;flex-wrap:wrap">
        <div class="form-group" style="margin:0">
          <label data-t="Location or Title">Location or Title</label>
          <input type="text" name="search" class="form-control" data-t-placeholder="Location or Title" placeholder="e.g. Addis, Lalibela..." value="<?=htmlspecialchars($search)?>">
        </div>
        <div class="form-group" style="margin:0">
          <label data-t="Min Price (ETB)">Min Price (ETB)</label>
          <input type="number" name="min_price" class="form-control" placeholder="0" value="<?=$min_price?:''?>">
        </div>
        <div class="form-group" style="margin:0">
          <label data-t="Max Price (ETB)">Max Price (ETB)</label>
          <input type="number" name="max_price" class="form-control" placeholder="Any" value="<?=$max_price?:''?>">
        </div>
        <div class="form-group" style="margin:0">
          <label data-t="Size">Size</label>
          <input type="text" name="size" class="form-control" placeholder="e.g. 500 sqm" value="<?=htmlspecialchars($size_f)?>">
        </div>
        <div class="form-group" style="margin:0">
          <label data-t="Type">Type</label>
          <select name="type" class="form-control form-select">
            <option value="" data-t="All Types">All Types</option>
            <option value="residential" <?=$type_f==='residential'?'selected':''?> data-t="Residential">Residential</option>
            <option value="commercial"  <?=$type_f==='commercial'?'selected':''?> data-t="Commercial">Commercial</option>
            <option value="agricultural"<?=$type_f==='agricultural'?'selected':''?> data-t="Agricultural">Agricultural</option>
            <option value="industrial"  <?=$type_f==='industrial'?'selected':''?> data-t="Industrial">Industrial</option>
          </select>
        </div>
        <div style="display:flex;gap:8px">
          <button type="submit" class="btn btn-green btn-sm" data-t="Search">Search</button>
          <a href="buyer_dashboard.php" class="btn btn-outline btn-sm" data-t="Clear">Clear</a>
        </div>
      </div>
    </form>
  </div>

  <!-- Listings -->
  <div class="cards-grid" style="max-width:100%">
    <?php if($result && $result->num_rows > 0): ?>
      <?php while($row=$result->fetch_assoc()):
        $fallbacks = [
          'agricultural' => '../uploads/images/lan.webp',
          'residential'  => '../uploads/images/hobg.webp',
          'commercial'   => '../uploads/images/land-2.webp',
          'industrial'   => '../uploads/images/Mortgage-For-Land-1024x576.jpg',
        ];
        $fallback = $fallbacks[$row['type'] ?? ''] ?? '../uploads/images/lan.webp';
        $img = !empty($row['image']) ? '../uploads/images/'.htmlspecialchars($row['image']) : $fallback;
      ?>
      <div class="property-card">
        <div class="cube-scene" id="cube_<?=$row['id']?>">
          <div class="cube-face cf-active" style="background-image:url('<?=$img?>')"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:brightness(.85) saturate(1.4)"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:brightness(.7) hue-rotate(20deg) saturate(1.2)"></div>
          <div class="cube-face cf-hidden" style="background-image:url('<?=$img?>');filter:contrast(1.2) brightness(.9) sepia(.3)"></div>
          <button class="cube-arrow cube-prev" onclick="rotateCube('cube_<?=$row['id']?>',1)">&#8249;</button>
          <button class="cube-arrow cube-next" onclick="rotateCube('cube_<?=$row['id']?>',-1)">&#8250;</button>
          <div class="cube-dots">
            <?php for($d=0;$d<4;$d++): ?>
            <span class="cube-dot <?=$d===0?'active':''?>"></span>
            <?php endfor; ?>
          </div>
          <div class="price-badge-overlay"><?=number_format($row['price'])?> ETB</div>
          <form method="POST" action="toggle_favorite.php" style="position:absolute;top:10px;left:12px;z-index:10">
            <input type="hidden" name="property_id" value="<?=$row['id']?>">
            <button type="submit" class="fav-btn" title="<?=$row['is_fav']?'Remove from favorites':'Add to favorites'?>">
              <?=$row['is_fav']?'&#10084;&#65039;':'&#129293;'?>
            </button>
          </form>
        </div>
        <div class="property-card-body">
          <h5><?=htmlspecialchars($row['title'])?></h5>
          <div class="loc">&#128205; <?=htmlspecialchars($row['location'])?></div>
          <?php if(!empty($row['size'])): ?>
          <div style="font-size:.8rem;color:var(--muted);margin-bottom:6px">&#128208; <?=htmlspecialchars($row['size'])?></div>
          <?php endif; ?>
          <div style="font-size:.8rem;margin-bottom:10px">
            <span class="verified-badge">&#10003; Verified Seller</span>
            <span style="margin-left:6px;color:var(--muted);font-size:.75rem"><?=htmlspecialchars($row['seller_name'])?></span>
          </div>
          <div class="card-actions">
            <a href="property_details.php?id=<?=$row['id']?>" class="btn btn-outline btn-sm" style="flex:1;justify-content:center" data-t="Details">Details</a>
            <a href="messages.php?with=<?=$admin_id?>" class="btn btn-outline btn-sm" style="flex:1;justify-content:center">&#128172; Admin</a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="empty-state" style="grid-column:1/-1">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        <h4 data-t="No lands found">No lands found</h4><p data-t="Try adjusting your filters.">Try adjusting your filters.</p>
        <a href="buyer_dashboard.php" class="btn btn-green btn-sm" style="margin-top:14px" data-t="Clear">Clear Filters</a>
      </div>
    <?php endif; ?>
  </div>
</main>

<script src="../js/main.js"></script>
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
  faces[next].getBoundingClientRect();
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

// 3D tilt on property cards
document.querySelectorAll('.property-card').forEach(card => {
  card.addEventListener('mousemove', e => {
    const r = card.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width  - .5;
    const y = (e.clientY - r.top)  / r.height - .5;
    card.style.transform = `perspective(900px) rotateX(${-y*6}deg) rotateY(${x*6}deg) translateY(-8px) scale(1.02)`;
  });
  card.addEventListener('mouseleave', () => { card.style.transform = ''; });
});
const notifBtn   = document.getElementById('notifBtn');
const notifPanel = document.getElementById('notifPanel');
notifBtn?.addEventListener('click', e => {
  e.stopPropagation();
  notifPanel.classList.toggle('open');
  if (notifPanel.classList.contains('open')) {
    fetch('mark_notifs_read.php', {method:'POST'}).then(() => {
      const badge = document.getElementById('notifBadge');
      if (badge) badge.remove();
    });
  }
});
document.addEventListener('click', e => {
  const bell = document.getElementById('notifBell');
  if (bell && !bell.contains(e.target)) notifPanel?.classList.remove('open');
});
</script>
</body>
</html>

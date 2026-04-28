<?php
$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "ashashach_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    header('Content-Type: application/json');
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Ensure settings table exists with default commission_rate
$conn->query("CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL
)");
$conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('commission_rate', '2.00')");
$conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('service_fee_amount', '1000.00')");
// One-time migration: rename service_fee_rate to service_fee_amount (flat ETB)
$_mig3 = $conn->query("SELECT 1 FROM settings WHERE setting_key='rates_migrated_v3'");
if (!$_mig3 || $_mig3->num_rows === 0) {
    $conn->query("DELETE FROM settings WHERE setting_key='service_fee_rate'");
    $conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('service_fee_amount', '1000.00')");
    $conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('rates_migrated_v3', '1')");
}
// One-time fix: force service_fee_amount to 1000.00 if it was accidentally set to a large land price value
$_sfcheck = $conn->query("SELECT setting_value FROM settings WHERE setting_key='service_fee_amount'");
if ($_sfcheck && $_sfcheck->num_rows > 0) {
    $_sfval = (float)$_sfcheck->fetch_assoc()['setting_value'];
    if ($_sfval > 50000) { // clearly wrong — land price was saved instead of flat fee
        $conn->query("UPDATE settings SET setting_value='1000.00' WHERE setting_key='service_fee_amount'");
    }
}
// One-time fix: correct old transactions that stored wrong service_fee (percentage-based instead of flat 1000 ETB)
$_mig_sf = $conn->query("SELECT 1 FROM settings WHERE setting_key='tx_sf_fixed_v1'");
if (!$_mig_sf || $_mig_sf->num_rows === 0) {
    $conn->query("UPDATE transactions SET service_fee = 1000.00 WHERE service_fee != 1000.00 OR service_fee IS NULL");
    $conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('tx_sf_fixed_v1', '1')");
}
// Ensure service_fee columns exist in transactions
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS service_fee DECIMAL(15,2) DEFAULT 0.00");
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS service_fee_receipt VARCHAR(255) DEFAULT NULL");

// Site visits table
$conn->query("CREATE TABLE IF NOT EXISTS site_visits (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    request_id    INT NOT NULL,
    property_id   INT NOT NULL,
    buyer_id      INT NOT NULL,
    seller_id     INT NOT NULL,
    preferred_date DATE DEFAULT NULL,
    preferred_note TEXT DEFAULT NULL,
    status        ENUM('pending','approved','rejected','visited','cancelled') DEFAULT 'pending',
    seller_date   DATE DEFAULT NULL,
    seller_note   TEXT DEFAULT NULL,
    buyer_confirmed TINYINT(1) DEFAULT 0,
    buyer_note    TEXT DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id)  REFERENCES requests(id)  ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id)    REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (seller_id)   REFERENCES users(id)      ON DELETE CASCADE
)");

// Session timeout: 2 hours of inactivity
define('SESSION_TIMEOUT', 7200);

function check_session_timeout(): void {
    if (!isset($_SESSION['user_id'])) return;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . (str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/') || str_contains($_SERVER['PHP_SELF'] ?? '', '/seller/') || str_contains($_SERVER['PHP_SELF'] ?? '', '/buyer/') ? '../login.html' : 'login.html'));
        exit;
    }
    $_SESSION['last_activity'] = time();
}
?>
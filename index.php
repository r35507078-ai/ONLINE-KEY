<?php
session_start();
include 'db.php';

/* ===============================
   0. MAINTENANCE MODE
================================ */
$maintenance_mode = file_exists("maintenance.flag"); // Toggle maintenance

$user_ip = $_SERVER['REMOTE_ADDR'];

/* ===============================
   1. REAL IP DETECTION
================================ */
function getUserIP() {
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) return $_SERVER["HTTP_CF_CONNECTING_IP"];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $addr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($addr[0]);
    }
    return $_SERVER['REMOTE_ADDR'];
}
$user_ip = getUserIP();

/* ===============================
   2. KEY GENERATION LOGIC
================================ */
$show_key = false;
$final_key = "";
$status_text = "Waiting for Verification...";

if(!$maintenance_mode){

    // Auto Cleanup
    $conn->query("DELETE FROM ip_logs WHERE created_at < NOW() - INTERVAL 1 DAY");

    // Existing Key Check
    $checkSql = "SELECT * FROM ip_logs WHERE user_ip = '$user_ip' LIMIT 1";
    $result = $conn->query($checkSql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $show_key = true;
        $final_key = $row['generated_key'];
        $status_text = "Active Key Found";
    }

    // After verify.php sets session
    if (isset($_POST['generate_final'])) {
        if (isset($_SESSION['verification_complete']) && $_SESSION['verification_complete'] === true) {
            $conn->query("DELETE FROM ip_logs WHERE user_ip = '$user_ip'");
            $final_key = "RAKIB-" . strtoupper(bin2hex(random_bytes(3))) . "-X-CHEAT";
            $stmt = $conn->prepare("INSERT INTO ip_logs (user_ip, generated_key, device_id) VALUES (?, ?, NULL)");
            $stmt->bind_param("ss", $user_ip, $final_key);
            $stmt->execute();
            $show_key = true;
            unset($_SESSION['verification_complete']);
            header("Refresh:0");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>XIRUS MODZ KEY SYSTEM</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;800&display=swap" rel="stylesheet">

<style>
body{margin:0;font-family:'Orbitron',sans-serif;background:radial-gradient(circle at top,#050a2a,#02010a 70%);color:#fff;display:flex;justify-content:center;align-items:center;min-height:100vh;}
.container{width:100%;max-width:480px;padding:16px;display:flex;flex-direction:column;gap:20px;}
.card{background:rgba(8,12,40,0.95);border-radius:18px;padding:22px;position:relative;border:1px solid rgba(0,255,255,0.28);box-shadow:0 0 45px rgba(0,255,255,0.22);}
.card::before{content:"";position:absolute;inset:-2px;border-radius:20px;background:linear-gradient(135deg,#00f2ff,#7a00ff,#ff00c8);filter:blur(6px);z-index:-1;}
.logo-container{display:flex;justify-content:center;margin-bottom:14px;}
.logo-glow{width:95px;height:95px;border-radius:50%;border:3px solid #00f2ff;box-shadow:0 0 30px #00f2ff;animation:logoPulse 2.5s infinite;}
@keyframes logoPulse{0%{box-shadow:0 0 15px #00f2ff}50%{box-shadow:0 0 40px #ff00ff}100%{box-shadow:0 0 15px #00f2ff}}
h1{text-align:center;font-size:22px;margin-bottom:16px;background:linear-gradient(90deg,#00f2ff,#ffffff,#ff00ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.custom-input{width:100%;padding:12px;margin-bottom:14px;border-radius:8px;border:1px solid #2a2f55;background:#05081d;color:#fff;font-family:'Orbitron';}
.btn-gradient{display:block;width:100%;padding:12px;border:none;border-radius:8px;font-weight:bold;background:linear-gradient(90deg,#00dbde,#fc00ff);color:#fff;cursor:pointer;transition:0.3s;box-shadow:0 0 15px #ff00ff;}
.btn-gradient:hover{transform:scale(1.05);box-shadow:0 0 25px #00ffdd;}
.keybox{width:100%;padding:12px;background:#05081d;border:1px solid #2a2f55;border-radius:8px;color:#00ff88;font-family:monospace;text-align:center;font-size:14px;}
.log-box{background:#020318;border:1px solid #1b1f4a;border-radius:10px;padding:10px;font-family:monospace;font-size:12px;line-height:1.6;overflow:hidden;}
.maint-message{font-size:28px;text-align:center;color:#ff0055;text-shadow:0 0 10px #ff00ff,0 0 20px #00f2ff,0 0 30px #ff00ff;animation:blink 1.2s infinite;}
@keyframes blink{0%,50%,100%{opacity:1}25%,75%{opacity:0.3}}
</style>
</head>

<body>
<div class="container">

<?php if($maintenance_mode): ?>
<div class="card">
<div class="maint-message">⚠ SYSTEM UNDER MAINTENANCE ⚠</div>
<p style="text-align:center;color:#aaa;">Check back later.</p>
</div>

<?php else: ?>

<div class="card">
<div class="logo-container"><img src="logo.png" class="logo-glow"></div>
<h1>XIRUS MODZ KEY SYSTEM</h1>
</div>

<div class="card">
<?php if ($show_key): ?>
<h2 style="text-align:center;">Access Key Generated</h2>
<p style="text-align:center;font-size:11px;color:#00ff41;">Status: Verified & Secure</p>
<input type="text" value="<?php echo $final_key; ?>" id="keyInput" class="keybox" readonly>
<button onclick="copyKey()" class="btn-gradient">Copy Key</button>

<?php else: ?>
<h2 style="text-align:center;">Start Verification</h2>
<p style="text-align:center;font-size:11px;color:#aaa;">Complete shortlink verification to generate key.</p>

<label style="font-size:12px;color:#aaa;">Select Server</label>
<select id="serverSelect" class="custom-input" onchange="changeLink()">
<option value="1">Global Server 1</option>
<option value="2">Asia Server 2</option>
<option value="3">Europe Server 3</option>
</select>

<a id="genBtn" href="go.php?id=1" class="btn-gradient" style="display:block;text-align:center;text-decoration:none;line-height:40px;margin-top:10px;">START VERIFICATION</a>

<?php endif; ?>
</div>

<div class="card">
<h2 style="font-size:14px;color:#fff;border-bottom:1px solid #333;padding-bottom:5px;">Security Log</h2>
<div class="log-box">
<div><span style="color:#aaa;">[<?php echo date("H:i:s"); ?>]</span> IP: <span style="color:#fff;"><?php echo $user_ip; ?></span></div>
<div><span style="color:#aaa;">[<?php echo date("H:i:s"); ?>]</span> Status: <?php echo $status_text; ?></div>
</div>
</div>

<?php endif; ?>
</div>

<script>
function changeLink(){ 
    var id=document.getElementById("serverSelect").value; 
    document.getElementById("genBtn").href="go.php?id="+id; 
}
function copyKey(){ 
    var k=document.getElementById("keyInput"); 
    k.select(); 
    document.execCommand("copy"); 
    alert("Copied!"); 
}
</script>
</body>
</html>

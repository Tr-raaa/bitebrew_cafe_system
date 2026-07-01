<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit();
}

require_once 'config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, name, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: pages/dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bite & Brew — Sign In</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --cream:     #F8F5F1;
      --latte:     #EFE7DD;
      --espresso:  #6B4F3A;
      --mocha:     #8B6B55;
      --caramel:   #C68B59;
      --pastry:    #D8B08C;
      --sage:      #A8B5A2;
      --text:      #2B2B2B;
      --muted:     #6F6F6F;
      --border:    #E5DED6;
    }

    body {
      min-height: 100vh;
      background: var(--latte);
      display: flex;
      font-family: 'Poppins', sans-serif;
      overflow: hidden;
    }

    /* Left panel — illustration */
    .panel-left {
      flex: 1;
      background: linear-gradient(160deg, #6B4F3A 0%, #4A3427 50%, #2B1F18 100%);
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 60px 50px;
      position: relative;
      overflow: hidden;
    }

    .panel-left::before {
      content: '';
      position: absolute;
      width: 500px;
      height: 500px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(198,139,89,0.18) 0%, transparent 70%);
      top: -100px;
      right: -100px;
    }

    .panel-left::after {
      content: '';
      position: absolute;
      width: 300px;
      height: 300px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(168,181,162,0.12) 0%, transparent 70%);
      bottom: -50px;
      left: -50px;
    }

    .brand-logo {
      font-family: 'Playfair Display', serif;
      font-size: 42px;
      color: #fff;
      font-weight: 700;
      letter-spacing: -0.5px;
      position: relative;
      z-index: 1;
    }

    .brand-logo span { color: var(--caramel); }

    .brand-tagline {
      color: rgba(255,255,255,0.55);
      font-size: 14px;
      margin-top: 10px;
      letter-spacing: 2px;
      text-transform: uppercase;
      font-weight: 300;
      position: relative;
      z-index: 1;
    }

    .coffee-illustration {
      font-size: 120px;
      margin: 50px 0 30px;
      position: relative;
      z-index: 1;
      animation: float 4s ease-in-out infinite;
    }

    @keyframes float {
      0%,100% { transform: translateY(0); }
      50%      { transform: translateY(-12px); }
    }

    .feature-list {
      list-style: none;
      position: relative;
      z-index: 1;
    }

    .feature-list li {
      display: flex;
      align-items: center;
      gap: 12px;
      color: rgba(255,255,255,0.7);
      font-size: 13.5px;
      margin-bottom: 12px;
    }

    .feature-list li .dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: var(--caramel);
      flex-shrink: 0;
    }

    /* Right panel — form */
    .panel-right {
      width: 460px;
      background: var(--cream);
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 60px 50px;
    }

    .form-header h2 {
      font-family: 'Playfair Display', serif;
      font-size: 32px;
      color: var(--text);
      font-weight: 700;
    }

    .form-header p {
      color: var(--muted);
      font-size: 14px;
      margin-top: 8px;
    }

    .divider {
      width: 50px;
      height: 3px;
      background: var(--caramel);
      border-radius: 2px;
      margin: 20px 0 36px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--espresso);
      letter-spacing: 1px;
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .form-group input {
      width: 100%;
      padding: 14px 18px;
      border: 1.5px solid var(--border);
      border-radius: 12px;
      background: #fff;
      font-family: 'Poppins', sans-serif;
      font-size: 14px;
      color: var(--text);
      transition: border-color .2s, box-shadow .2s;
      outline: none;
    }

    .form-group input:focus {
      border-color: var(--caramel);
      box-shadow: 0 0 0 4px rgba(198,139,89,.12);
    }

    .form-group input::placeholder { color: #bbb; }

    .btn-login {
      width: 100%;
      padding: 15px;
      background: linear-gradient(135deg, var(--caramel) 0%, var(--espresso) 100%);
      color: #fff;
      border: none;
      border-radius: 12px;
      font-family: 'Poppins', sans-serif;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 10px;
      transition: opacity .2s, transform .2s, box-shadow .2s;
      box-shadow: 0 6px 20px rgba(107,79,58,.3);
    }

    .btn-login:hover {
      opacity: .92;
      transform: translateY(-2px);
      box-shadow: 0 10px 28px rgba(107,79,58,.35);
    }

    .alert-error {
      background: #FEF2F2;
      color: #B91C1C;
      border: 1px solid #FECACA;
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 13px;
      margin-bottom: 20px;
    }

    .hint {
      margin-top: 32px;
      padding: 18px;
      background: var(--latte);
      border-radius: 12px;
      border: 1px solid var(--border);
    }

    .hint p {
      font-size: 12px;
      color: var(--muted);
      margin-bottom: 6px;
      font-weight: 600;
      letter-spacing: .5px;
    }

    .hint ul {
      list-style: none;
    }

    .hint ul li {
      font-size: 12px;
      color: var(--muted);
      display: flex;
      gap: 8px;
      align-items: center;
      padding: 3px 0;
    }

    .hint ul li strong { color: var(--espresso); }

    @media (max-width: 768px) {
      .panel-left { display: none; }
      .panel-right { width: 100%; padding: 40px 28px; }
    }
  </style>
</head>
<body>

<div class="panel-left">
  <div class="brand-logo">Bite <span>&</span> Brew</div>
  <div class="brand-tagline">Coffee &amp; Pastries</div>
  <div class="coffee-illustration">☕</div>
  <ul class="feature-list">
    <li><span class="dot"></span>AI-Powered Business Intelligence</li>
    <li><span class="dot"></span>Real-time Sales Analytics</li>
    <li><span class="dot"></span>Inventory Management & Alerts</li>
    <li><span class="dot"></span>Premium POS Experience</li>
    <li><span class="dot"></span>Transaction History & Reports</li>
  </ul>
</div>

<div class="panel-right">
  <div class="form-header">
    <h2>Welcome back</h2>
    <p>Sign in to your Bite & Brew workspace</p>
  </div>
  <div class="divider"></div>

  <?php if ($error): ?>
    <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" placeholder="e.g. yangjungwon" required autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••••" required autocomplete="current-password">
    </div>
    <button type="submit" class="btn-login">Sign In →</button>
  </form>

</div>

</body>
</html>
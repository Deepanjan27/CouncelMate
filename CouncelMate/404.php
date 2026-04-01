<?php http_response_code(404); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 – Page Not Found | CounselMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="ui.css">
    <link rel="stylesheet" href="mobile.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0a1628; color: #f8f9ff; font-family: 'DM Sans', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 50% 30%, rgba(26,58,107,0.7) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: #f8f9ff; }
        .logo span { color: #f0a500; }

        /* ── 404 content ── */
        .page-404 {
            position: relative; z-index: 5;
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            text-align: center; padding: 60px 24px;
            animation: fadeUp 0.8s ease both;
        }
        .err-glitch {
            position: relative; margin-bottom: 16px;
        }
        .err-code {
            font-family: 'Playfair Display', serif;
            font-size: clamp(100px, 20vw, 180px);
            font-weight: 900;
            line-height: 1;
            background: linear-gradient(135deg, #f0a500, #ffd166, #f0a500);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: none;
            filter: drop-shadow(0 0 40px rgba(240,165,0,0.3));
        }
        .err-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(22px, 4vw, 32px);
            font-weight: 700;
            margin-bottom: 16px;
            color: #f8f9ff;
        }
        .err-sub {
            font-size: 16px;
            color: #8892a4;
            max-width: 420px;
            line-height: 1.7;
            margin-bottom: 40px;
        }
        .err-actions {
            display: flex; gap: 14px; flex-wrap: wrap; justify-content: center;
        }
        .btn-home {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 32px;
            background: #f0a500; color: #0a1628;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px; font-weight: 700;
            border-radius: 10px; text-decoration: none;
            transition: all 0.2s;
        }
        .btn-home:hover { background: #ffd166; transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.3); }
        .btn-back {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 28px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            color: #f8f9ff;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px; font-weight: 500;
            border-radius: 10px; text-decoration: none;
            transition: all 0.2s;
        }
        .btn-back:hover { background: rgba(255,255,255,0.1); transform: translateY(-2px); }
        .err-links {
            margin-top: 48px; display: flex; gap: 24px; flex-wrap: wrap; justify-content: center;
        }
        .err-links a {
            font-size: 13px; color: #8892a4; text-decoration: none;
            display: flex; align-items: center; gap: 6px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 8px;
            transition: all 0.2s;
        }
        .err-links a:hover { color: #f0a500; border-color: rgba(240,165,0,0.3); background: rgba(240,165,0,0.05); }
        .err-divider {
            width: 60px; height: 3px;
            background: linear-gradient(90deg, transparent, #f0a500, transparent);
            border-radius: 2px; margin: 24px auto;
        }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 480px) { nav { padding: 16px 20px; } .err-actions { flex-direction: column; align-items: center; } }
    </style>
</head>
<body>
<div id="loading-screen"><div class="loader-logo">Counsel<span>Mate</span></div><div class="loader-bar-wrap"><div class="loader-bar"></div></div></div>
<a href="#" id="back-to-top">↑</a>
<div class="bg-pattern"></div>
<div class="grid-overlay"></div>
<nav>
    <a href="index.php" class="logo">Counsel<span>Mate</span></a>
</nav>
<div class="page-404">
    <div class="err-glitch">
        <div class="err-code">404</div>
    </div>
    <div class="err-divider"></div>
    <div class="err-title">Page Not Found</div>
    <p class="err-sub">The page you're looking for doesn't exist or has been moved. Please check the URL or return to the homepage.</p>
    <div class="err-actions">
        <a href="index.php" class="btn-home">🏠 Go to Homepage</a>
        <a href="javascript:history.back()" class="btn-back">← Go Back</a>
    </div>
    <div class="err-links">
        <a href="student/login.php">🎓 Student Login</a>
        <a href="college/login.php">🏫 College Login</a>
        <a href="admin/login.php">⚙️ Admin Login</a>
    </div>
</div>
<script src="ui.js"></script>
</body>
</html>
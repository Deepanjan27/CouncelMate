<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Smart College Counselling</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --navy: #0a1628;
            --blue: #1a3a6b;
            --gold: #f0a500;
            --gold-light: #ffd166;
            --white: #f8f9ff;
            --gray: #8892a4;
        }
        body {
            background: var(--navy);
            color: var(--white);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .bg-pattern {
            position: fixed; inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%),
                radial-gradient(ellipse 50% 40% at 10% 80%, rgba(240,165,0,0.08) 0%, transparent 50%);
            pointer-events: none; z-index: 0;
        }
        .grid-overlay {
            position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none; z-index: 0;
        }

        /* NAV */
        nav {
            position: relative; z-index: 10;
            display: flex; justify-content: space-between; align-items: center;
            padding: 24px 60px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            animation: fadeDown 0.8s ease both;
        }
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 26px; font-weight: 900; letter-spacing: -0.5px;
            text-decoration: none; color: var(--white);
        }
        .logo span { color: var(--gold); }
        .nav-links { display: flex; gap: 12px; }
        .nav-btn {
            padding: 10px 24px; border-radius: 8px;
            font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500;
            cursor: pointer; text-decoration: none; transition: all 0.2s;
        }
        .nav-btn.outline {
            border: 1px solid rgba(255,255,255,0.2);
            background: transparent; color: var(--white);
        }
        .nav-btn.outline:hover { border-color: var(--gold); color: var(--gold); }
        .nav-btn.filled {
            background: var(--gold); border: 1px solid var(--gold);
            color: var(--navy); font-weight: 700;
        }
        .nav-btn.filled:hover { background: var(--gold-light); }

        /* HERO SECTION — fits exactly in one screen */
        .hero-section {
            position: relative; z-index: 5;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            padding: 40px 60px;
            gap: 40px;
            height: calc(100vh - 73px);
            animation: fadeUp 1s ease 0.2s both;
        }
        .hero-left { max-width: 580px; }
        .badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(240,165,0,0.12); border: 1px solid rgba(240,165,0,0.3);
            padding: 6px 16px; border-radius: 100px;
            font-size: 12px; font-weight: 500; color: var(--gold);
            letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 28px;
        }
        .badge::before {
            content: ''; width: 6px; height: 6px; border-radius: 50%;
            background: var(--gold); animation: pulse 2s infinite;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(34px, 4.5vw, 60px);
            font-weight: 900; line-height: 1.08;
            letter-spacing: -1.5px; margin-bottom: 18px;
        }
        h1 em { font-style: italic; color: var(--gold); }
        .subtitle {
            font-size: 15px; line-height: 1.7;
            color: rgba(248,249,255,0.6);
            max-width: 480px; margin-bottom: 32px;
        }
        .hero-buttons { display: flex; gap: 16px; flex-wrap: wrap; }
        .btn-primary {
            padding: 15px 32px; background: var(--gold); color: var(--navy);
            font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700;
            border: none; border-radius: 10px; cursor: pointer;
            text-decoration: none; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-primary:hover {
            background: var(--gold-light); transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(240,165,0,0.25);
        }
        .btn-secondary {
            padding: 15px 32px; background: rgba(255,255,255,0.06);
            color: var(--white); font-family: 'DM Sans', sans-serif;
            font-size: 15px; font-weight: 500;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px; cursor: pointer;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); transform: translateY(-2px); }

        /* HERO IMAGE */
        .hero-right {
            display: flex; justify-content: center; align-items: center;
        }
        .hero-img-wrap {
            position: relative;
            width: 100%;
            max-width: 460px;
            max-height: calc(100vh - 140px);
        }
        .hero-img {
            width: 100%;
            height: 100%;
            max-height: calc(100vh - 140px);
            object-fit: contain;
            object-position: top center;
            display: block;
            mix-blend-mode: screen;
            filter: contrast(1.05) brightness(1.05);
        }

        /* CARDS SECTION */
        .cards-section {
            position: relative; z-index: 5;
            padding: 20px 60px 80px;
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            animation: fadeUp 1s ease 0.5s both;
        }
        .card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; padding: 36px 32px;
            transition: all 0.3s; text-decoration: none;
            color: inherit; display: block;
        }
        .card:hover {
            background: rgba(255,255,255,0.07);
            border-color: rgba(240,165,0,0.3);
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .card-icon {
            width: 52px; height: 52px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 20px;
        }
        .card-icon.gold { background: rgba(240,165,0,0.15); }
        .card-icon.blue { background: rgba(26,58,107,0.5); border: 1px solid rgba(26,58,107,0.8); }
        .card-icon.green { background: rgba(0,200,100,0.1); }
        .card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 20px; font-weight: 700; margin-bottom: 10px;
        }
        .card p {
            font-size: 14px; color: rgba(248,249,255,0.5);
            line-height: 1.6; margin-bottom: 20px;
        }
        .card-link {
            font-size: 13px; font-weight: 600; color: var(--gold);
            display: flex; align-items: center; gap: 6px;
        }
        .card-link::after { content: '→'; transition: transform 0.2s; }
        .card:hover .card-link::after { transform: translateX(4px); }

        /* FOOTER */
        footer {
            position: relative; z-index: 5;
            text-align: center; padding: 30px;
            font-size: 13px; color: var(--gray);
            border-top: 1px solid rgba(255,255,255,0.07);
        }

        /* ANIMATIONS */
        @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(0.8); } }

        @media (max-width: 900px) {
            nav { padding: 20px 24px; }
            .hero-section { grid-template-columns: 1fr; padding: 50px 24px 30px; }
            .hero-right { display: none; }
            .cards-section { padding: 20px 24px 60px; grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="mobile.css">
    <link rel="stylesheet" href="ui.css">
</head>
<body>

<!-- LOADING SCREEN -->
<div id="loading-screen">
    <div class="loader-logo">Counsel<span>Mate</span></div>
    <div class="loader-bar-wrap"><div class="loader-bar"></div></div>
</div>

<!-- BACK TO TOP -->
<a href="#" id="back-to-top">↑</a>

<div class="bg-pattern"></div>
<div class="grid-overlay"></div>

<!-- NAV -->
<nav>
    <a href="index.php" class="logo">Counsel<span>Mate</span></a>
    <button class="theme-toggle" title="Toggle light/dark mode"></button>
</nav>

<!-- HERO — two column with image -->
<section class="hero-section">
    <div class="hero-left">
        <div class="badge">Smart Admission Platform</div>
        <h1>Your Future,<br><em>Counselled</em><br>Right.</h1>
        <p class="subtitle">CounselMate automates college seat allotment with merit-based ranking, category quotas, and spot rounds — transparent, fast, and fair.</p>
    </div>

    <div class="hero-right">
        <div class="hero-img-wrap">
            <img src="heroimage.png" alt="College Students" class="hero-img">
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<div style="position:relative;z-index:5;padding:40px 60px;animation:fadeUp 1s ease 0.6s both;">
    <h2 style="font-family:'Playfair Display',serif;font-size:28px;font-weight:900;margin-bottom:8px;">How It <span style="color:#f0a500;">Works</span></h2>
    <p style="color:#8892a4;font-size:14px;margin-bottom:32px;">Three simple steps to your college seat</p>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;">
        <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:28px;position:relative;overflow:hidden;">
            <div style="font-family:'Playfair Display',serif;font-size:64px;font-weight:900;color:rgba(240,165,0,0.08);position:absolute;top:-10px;right:16px;line-height:1;">1</div>
            <div style="font-size:32px;margin-bottom:14px;">📝</div>
            <h3 style="font-family:'Playfair Display',serif;font-size:17px;margin-bottom:8px;">Register & Apply</h3>
            <p style="font-size:13px;color:#8892a4;line-height:1.6;">Create your account, fill in your academic details and submit your application to enter the counselling process.</p>
        </div>
        <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:28px;position:relative;overflow:hidden;">
            <div style="font-family:'Playfair Display',serif;font-size:64px;font-weight:900;color:rgba(240,165,0,0.08);position:absolute;top:-10px;right:16px;line-height:1;">2</div>
            <div style="font-size:32px;margin-bottom:14px;">🎯</div>
            <h3 style="font-family:'Playfair Display',serif;font-size:17px;margin-bottom:8px;">Choose Preferences</h3>
            <p style="font-size:13px;color:#8892a4;line-height:1.6;">Select your preferred colleges and courses in order of priority. The system matches you based on merit and availability.</p>
        </div>
        <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:28px;position:relative;overflow:hidden;">
            <div style="font-family:'Playfair Display',serif;font-size:64px;font-weight:900;color:rgba(240,165,0,0.08);position:absolute;top:-10px;right:16px;line-height:1;">3</div>
            <div style="font-size:32px;margin-bottom:14px;">🏆</div>
            <h3 style="font-family:'Playfair Display',serif;font-size:17px;margin-bottom:8px;">Get Allotted</h3>
            <p style="font-size:13px;color:#8892a4;line-height:1.6;">Receive your seat allotment result, accept your seat, and download your official allotment letter instantly.</p>
        </div>
    </div>
</div>

<!-- CARDS -->
<div class="cards-section">
    <a href="student/login.php" class="card">
        <div class="card-icon gold">🎓</div>
        <h3>Student Portal</h3>
        <p>Register, submit your application, choose your preferred courses, and view your allotment result instantly.</p>
        <div class="card-link">Student Login</div>
    </a>
    <a href="college/login.php" class="card">
        <div class="card-icon blue">🏫</div>
        <h3>College Portal</h3>
        <p>Add courses, define seat distribution across categories, and set eligibility criteria for admissions.</p>
        <div class="card-link">College Login</div>
    </a>
    <a href="admin/login.php" class="card">
        <div class="card-icon green">⚙️</div>
        <h3>Admin Panel</h3>
        <p>Monitor all applications, run the merit-based allotment process, and manage spot round seats.</p>
        <div class="card-link">Admin Login</div>
    </a>
</div>

<footer>
    © 2026 CounselMate — College Counselling Software &nbsp;|&nbsp; Built with PHP & MySQL by Deepanjan Paul
</footer>

<script src="ui.js"></script>
</body>
</html>
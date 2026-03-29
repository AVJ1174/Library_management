<?php
/**
 * index.php
 * Login page — entry point for both Librarian and Student.
 */
session_start();

// If already logged in, redirect appropriately
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'LIBRARIAN') {
        header("Location: librarian_dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit();
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --ink:    #1a1a2e;
            --paper:  #f5f0e8;
            --gold:   #c8a96e;
            --rust:   #9b4444;
            --sage:   #4a7c6f;
            --mist:   #e8e2d6;
            --shadow: rgba(26,26,46,0.15);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--paper);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-image:
                radial-gradient(ellipse at 20% 50%, rgba(200,169,110,0.12) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(74,124,111,0.10) 0%, transparent 50%);
        }

        .wrapper {
            display: flex;
            width: 900px;
            max-width: 96vw;
            min-height: 560px;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 24px 80px var(--shadow);
        }

        /* Left decorative panel */
        .panel {
            flex: 1;
            background: var(--ink);
            padding: 56px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 40px,
                    rgba(200,169,110,0.04) 40px,
                    rgba(200,169,110,0.04) 41px
                );
        }
        .panel-title {
            font-family: 'Playfair Display', serif;
            color: var(--gold);
            font-size: 2rem;
            line-height: 1.25;
            position: relative;
        }
        .panel-subtitle {
            color: rgba(245,240,232,0.45);
            font-size: 0.82rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-top: 12px;
            position: relative;
        }
        .panel-quote {
            color: rgba(245,240,232,0.25);
            font-style: italic;
            font-size: 0.85rem;
            line-height: 1.7;
            position: relative;
        }
        .ornament {
            width: 48px;
            height: 2px;
            background: var(--gold);
            margin: 20px 0;
        }

        /* Right form panel */
        .forms {
            flex: 1.1;
            background: #fff;
            padding: 48px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .tab-row {
            display: flex;
            border-bottom: 2px solid var(--mist);
            margin-bottom: 32px;
            gap: 0;
        }
        .tab-btn {
            flex: 1;
            padding: 12px 0;
            background: none;
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #aaa;
            cursor: pointer;
            transition: color .2s;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
        }
        .tab-btn.active {
            color: var(--ink);
            border-bottom-color: var(--gold);
        }

        .tab-pane { display: none; }
        .tab-pane.active { display: block; }

        h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            color: var(--ink);
            margin-bottom: 6px;
        }
        .form-desc {
            color: #888;
            font-size: 0.83rem;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-size: 0.78rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 6px;
        }
        input[type=text], input[type=password] {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid var(--mist);
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            color: var(--ink);
            background: #fafaf8;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            margin-bottom: 18px;
        }
        input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(200,169,110,0.12);
            background: #fff;
        }

        .btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            cursor: pointer;
            transition: opacity .2s, transform .1s;
        }
        .btn:active { transform: scale(0.98); }
        .btn-librarian {
            background: var(--ink);
            color: var(--gold);
        }
        .btn-student {
            background: var(--sage);
            color: #fff;
        }
        .btn:hover { opacity: 0.88; }

        .error-msg {
            background: #fff0f0;
            border-left: 3px solid var(--rust);
            color: var(--rust);
            padding: 10px 14px;
            font-size: 0.84rem;
            border-radius: 2px;
            margin-bottom: 18px;
        }

        @media (max-width: 640px) {
            .panel { display: none; }
            .forms { padding: 36px 24px; }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <!-- Decorative left panel -->
    <div class="panel">
        <div>
            <div class="panel-title">Library<br>Management<br>System</div>
            <div class="panel-subtitle">Academic Resource Portal</div>
            <div class="ornament"></div>
        </div>
        <div class="panel-quote">
            "A library is not a luxury<br>but one of the necessities of life."<br><br>
            — Henry Ward Beecher
        </div>
    </div>

    <!-- Login forms -->
    <div class="forms">
        <div class="tab-row">
            <button class="tab-btn active" onclick="switchTab('librarian', this)">Librarian</button>
            <button class="tab-btn" onclick="switchTab('student', this)">Student</button>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Librarian Login -->
        <div class="tab-pane active" id="tab-librarian">
            <h2>Librarian Login</h2>
            <p class="form-desc">Sign in with your staff credentials.</p>
            <form action="login.php" method="POST">
                <input type="hidden" name="login_type" value="librarian">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter username" required>
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
                <button type="submit" class="btn btn-librarian">Sign In as Librarian</button>
            </form>
        </div>

        <!-- Student Login -->
        <div class="tab-pane" id="tab-student">
            <h2>Student Login</h2>
            <p class="form-desc">Enter your 9-digit Student ID to continue.</p>
            <form action="login.php" method="POST">
                <input type="hidden" name="login_type" value="student">
                <label>Student ID</label>
                <input type="text" name="student_id" placeholder="e.g. 230101001" maxlength="9" pattern="\d{9}" required>
                <button type="submit" class="btn btn-student">Continue as Student</button>
            </form>
        </div>
    </div>
</div>

<script>
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}

// Keep tab active if there was an error
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('tab') === 'student') {
    switchTab('student', document.querySelectorAll('.tab-btn')[1]);
}
</script>
</body>
</html>

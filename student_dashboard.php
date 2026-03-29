<?php
/**
 * student_dashboard.php
 * Student sees all books issued/returned for their ID (via get_student_books SP).
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'STUDENT') {
    header("Location: index.php?error=Please+login+as+student");
    exit();
}
require_once 'db.php';

$student_id = $_SESSION['student_id'];

// Fetch student profile
$s = $conn->prepare("SELECT * FROM students WHERE student_id=?");
$s->bind_param("s", $student_id);
$s->execute();
$student = $s->get_result()->fetch_assoc();
$s->close();

// Call stored procedure to get books for this student
$rows = [];
$stmt = $conn->prepare("CALL get_student_books(?)");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();
while ($conn->more_results()) { $conn->next_result(); }

// Counts
$total_txn   = count($rows);
$currently   = count(array_filter($rows, fn($r) => $r['status'] === 'ISSUED'));
$returned    = $total_txn - $currently;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
    <style>
        /* Student uses a different sidebar color */
        .sidebar { background: #1e3a2f; }
        .sidebar-brand h1 { color: #8ecfb8; }
        .nav-link:hover, .nav-link.active {
            background: rgba(142,207,184,0.10);
            color: #8ecfb8;
            border-left-color: #8ecfb8;
        }
        .stat-card { border-top-color: var(--sage); }
        .stat-card.gold { border-top-color: var(--gold); }
    </style>
</head>
<body>

<!-- Student sidebar -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <h1>Library<br>Management</h1>
        <p>Student Portal</p>
    </div>
    <div class="sidebar-user">
        <strong><?= htmlspecialchars($student['name']) ?></strong>
        <?= htmlspecialchars($student['department']) ?>
    </div>
    <nav>
        <div class="nav-section">My Account</div>
        <a href="student_dashboard.php" class="nav-link active">
            <span class="icon">⊞</span> My Books
        </a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php">Sign Out</a>
    </div>
</aside>

<main class="main">
    <div class="page-header">
        <h2>My Library</h2>
        <p>All books issued to you — past and present.</p>
    </div>

    <!-- Profile card -->
    <div class="card">
        <h3>Student Profile</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;font-size:.9rem">
            <div><span style="color:#aaa;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em">Student ID</span><br><?= $student['student_id'] ?></div>
            <div><span style="color:#aaa;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em">Name</span><br><?= htmlspecialchars($student['name']) ?></div>
            <div><span style="color:#aaa;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em">Department</span><br><?= htmlspecialchars($student['department']) ?></div>
            <div><span style="color:#aaa;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em">Email</span><br><?= htmlspecialchars($student['email']) ?></div>
            <div><span style="color:#aaa;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em">Phone</span><br><?= htmlspecialchars($student['phone']) ?></div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card gold">
            <div class="stat-val"><?= $total_txn ?></div>
            <div class="stat-label">Total Transactions</div>
        </div>
        <div class="stat-card">
            <div class="stat-val"><?= $currently ?></div>
            <div class="stat-label">Currently Issued</div>
        </div>
        <div class="stat-card">
            <div class="stat-val"><?= $returned ?></div>
            <div class="stat-label">Returned</div>
        </div>
    </div>

    <!-- Book list -->
    <div class="card" style="padding:0;">
        <div style="padding:20px 28px 0;"><h3 style="border:none;margin:0;padding:0">My Books</h3></div>
        <div class="tbl-wrap" style="padding:12px 0 0">
        <?php if (!empty($rows)): ?>
        <table>
            <thead>
                <tr>
                    <th>Txn ID</th><th>Book ID</th><th>Title</th>
                    <th>Author</th><th>Issue Date</th><th>Return Date</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $r['transaction_id'] ?></td>
                <td><?= $r['book_id'] ?></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= htmlspecialchars($r['author']) ?></td>
                <td><?= $r['issue_date'] ?></td>
                <td><?= $r['return_date'] ?? '—' ?></td>
                <td>
                    <?php if ($r['status'] === 'ISSUED'): ?>
                        <span class="badge badge-issued">Issued</span>
                    <?php else: ?>
                        <span class="badge badge-returned">Returned</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="padding:24px;color:#aaa;font-size:.88rem">You have no books issued yet. Visit the library to borrow one!</p>
        <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>

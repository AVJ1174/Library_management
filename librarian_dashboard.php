<?php
/**
 * librarian_dashboard.php
 * Main dashboard for librarians — shows stats and quick links.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

// ── Fetch summary stats ──
$stats = [];

$r = $conn->query("SELECT COUNT(*) AS cnt FROM books");
$stats['total_books'] = $r->fetch_assoc()['cnt'];

$r = $conn->query("SELECT COALESCE(SUM(available_copies),0) AS cnt FROM books");
$stats['available_copies'] = $r->fetch_assoc()['cnt'];

$r = $conn->query("SELECT COUNT(*) AS cnt FROM transactions WHERE status='ISSUED'");
$stats['issued'] = $r->fetch_assoc()['cnt'];

$r = $conn->query("SELECT COUNT(*) AS cnt FROM students");
$stats['students'] = $r->fetch_assoc()['cnt'];

// ── Recent transactions ──
$recent = $conn->query("
    SELECT t.transaction_id, s.name AS student_name, b.title,
           t.issue_date, t.return_date, t.status
    FROM transactions t
    JOIN students s ON t.student_id = s.student_id
    JOIN books    b ON t.book_id    = b.book_id
    ORDER BY t.transaction_id DESC
    LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Librarian Dashboard — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Dashboard</h2>
        <p>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>. Here's the library at a glance.</p>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-val"><?= $stats['total_books'] ?></div>
            <div class="stat-label">Total Titles</div>
        </div>
        <div class="stat-card green">
            <div class="stat-val"><?= $stats['available_copies'] ?></div>
            <div class="stat-label">Copies Available</div>
        </div>
        <div class="stat-card red">
            <div class="stat-val"><?= $stats['issued'] ?></div>
            <div class="stat-label">Books Issued</div>
        </div>
        <div class="stat-card">
            <div class="stat-val"><?= $stats['students'] ?></div>
            <div class="stat-label">Registered Students</div>
        </div>
    </div>

    <!-- Recent transactions -->
    <div class="card">
        <h3>Recent Transactions</h3>
        <div class="tbl-wrap">
        <?php if ($recent->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#ID</th><th>Student</th><th>Book Title</th>
                    <th>Issue Date</th><th>Return Date</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $recent->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['transaction_id'] ?></td>
                    <td><?= htmlspecialchars($row['student_name']) ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= $row['issue_date'] ?></td>
                    <td><?= $row['return_date'] ?? '—' ?></td>
                    <td>
                        <?php if ($row['status'] === 'ISSUED'): ?>
                            <span class="badge badge-issued">Issued</span>
                        <?php else: ?>
                            <span class="badge badge-returned">Returned</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="color:#aaa;font-size:.88rem">No transactions yet.</p>
        <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h3>Quick Actions</h3>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="add_book.php"   class="btn btn-primary">＋ Add Book</a>
            <a href="issue_book.php" class="btn btn-success">⇒ Issue Book</a>
            <a href="return_book.php" class="btn btn-secondary">↩ Return Book</a>
            <a href="view_books.php" class="btn btn-secondary">☰ View Books</a>
        </div>
    </div>
</main>

</body>
</html>

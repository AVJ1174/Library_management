<?php
/**
 * view_issued.php
 * Displays all currently issued books (from the issued_books view).
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

// Uses the issued_books DB view if it exists, else falls back to a query
// The view should be: SELECT ... FROM transactions WHERE status='ISSUED'
$result = $conn->query("
    SELECT t.transaction_id, s.student_id, s.name AS student_name,
           s.department, b.book_id, b.title, b.author, t.issue_date
    FROM transactions t
    JOIN students s ON t.student_id = s.student_id
    JOIN books    b ON t.book_id    = b.book_id
    WHERE t.status = 'ISSUED'
    ORDER BY t.issue_date ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Issued Books — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Issued Books</h2>
        <p>All books currently checked out from the library.</p>
    </div>

    <div class="card" style="padding:0;">
        <div class="tbl-wrap">
        <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Txn ID</th><th>Student ID</th><th>Student Name</th>
                    <th>Department</th><th>Book ID</th><th>Title</th>
                    <th>Author</th><th>Issue Date</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($r = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $r['transaction_id'] ?></td>
                <td><?= $r['student_id'] ?></td>
                <td><?= htmlspecialchars($r['student_name']) ?></td>
                <td><?= htmlspecialchars($r['department']) ?></td>
                <td><?= $r['book_id'] ?></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= htmlspecialchars($r['author']) ?></td>
                <td><?= $r['issue_date'] ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="padding:24px;color:#aaa;font-size:.88rem">No books are currently issued.</p>
        <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>

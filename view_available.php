<?php
/**
 * view_available.php
 * Shows all books that have at least 1 available copy.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$result = $conn->query("
    SELECT book_id, title, author, publisher, year_published, isbn,
           total_copies, available_copies
    FROM books
    WHERE available_copies > 0
    ORDER BY title
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Books — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Available Books</h2>
        <p>Books with at least one copy available for issue.</p>
    </div>

    <div class="card" style="padding:0;">
        <div class="tbl-wrap">
        <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Title</th><th>Author</th><th>Publisher</th>
                    <th>Year</th><th>ISBN</th><th>Total</th><th>Available</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($r = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $r['book_id'] ?></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= htmlspecialchars($r['author']) ?></td>
                <td><?= htmlspecialchars($r['publisher']) ?></td>
                <td><?= $r['year_published'] ?></td>
                <td><?= htmlspecialchars($r['isbn']) ?></td>
                <td><?= $r['total_copies'] ?></td>
                <td><span class="badge badge-avail"><?= $r['available_copies'] ?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="padding:24px;color:#aaa;font-size:.88rem">No books are currently available.</p>
        <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>

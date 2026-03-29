<?php
/**
 * add_book.php
 * Librarian can add a new book record to the database.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title']        ?? '');
    $author       = trim($_POST['author']       ?? '');
    $publisher    = trim($_POST['publisher']    ?? '');
    $year         = intval($_POST['year']       ?? 0);
    $isbn         = trim($_POST['isbn']         ?? '');
    $total        = intval($_POST['total']      ?? 0);

    if (!$title || !$author || !$total) {
        $err = "Title, Author, and Total Copies are required.";
    } elseif ($total < 1) {
        $err = "Total copies must be at least 1.";
    } else {
        // available_copies starts equal to total_copies on add
        $stmt = $conn->prepare(
            "INSERT INTO books (title, author, publisher, year_published, isbn, total_copies, available_copies)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssissi", $title, $author, $publisher, $year, $isbn, $total, $total);
        if ($stmt->execute()) {
            $msg = "Book \"" . htmlspecialchars($title) . "\" added successfully! (ID: {$stmt->insert_id})";
        } else {
            $err = "Database error: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Book — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Add New Book</h2>
        <p>Fill in the details below to add a book to the library catalogue.</p>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
        <h3>Book Information</h3>
        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Title *</label>
                    <input type="text" name="title" placeholder="Book title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Author *</label>
                    <input type="text" name="author" placeholder="Author name" value="<?= htmlspecialchars($_POST['author'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" name="publisher" placeholder="Publisher name" value="<?= htmlspecialchars($_POST['publisher'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Year Published</label>
                    <input type="number" name="year" placeholder="e.g. 2020" min="1800" max="2099" value="<?= htmlspecialchars($_POST['year'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" placeholder="ISBN number" value="<?= htmlspecialchars($_POST['isbn'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Total Copies *</label>
                    <input type="number" name="total" placeholder="e.g. 5" min="1" value="<?= htmlspecialchars($_POST['total'] ?? '') ?>" required>
                </div>
            </div>

            <div class="divider"></div>
            <button type="submit" class="btn btn-primary">Add Book to Catalogue</button>
            <a href="view_books.php" class="btn btn-secondary" style="margin-left:10px;">View All Books</a>
        </form>
    </div>
</main>

</body>
</html>

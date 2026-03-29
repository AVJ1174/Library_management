<?php
/**
 * view_books.php
 * List all books. Supports inline edit and delete.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$msg = $err = '';

/* ── DELETE ── */
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    // Only allow delete if no active (ISSUED) transactions for this book
    $chk = $conn->prepare("SELECT COUNT(*) AS cnt FROM transactions WHERE book_id=? AND status='ISSUED'");
    $chk->bind_param("i", $del_id);
    $chk->execute();
    $active = $chk->get_result()->fetch_assoc()['cnt'];
    $chk->close();

    if ($active > 0) {
        $err = "Cannot delete: this book has $active active issued transaction(s). Return them first.";
    } else {
        $stmt = $conn->prepare("DELETE FROM books WHERE book_id=?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $msg = "Book deleted successfully.";
        $stmt->close();
    }
}

/* ── UPDATE ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
    $bid       = intval($_POST['book_id']);
    $title     = trim($_POST['title']);
    $author    = trim($_POST['author']);
    $publisher = trim($_POST['publisher']);
    $year      = intval($_POST['year']);
    $isbn      = trim($_POST['isbn']);
    $total     = intval($_POST['total_copies']);

    // Get current issued count to ensure available_copies stays consistent
    $cur = $conn->prepare("SELECT total_copies, available_copies FROM books WHERE book_id=?");
    $cur->bind_param("i", $bid);
    $cur->execute();
    $cur_data = $cur->get_result()->fetch_assoc();
    $cur->close();

    $issued = $cur_data['total_copies'] - $cur_data['available_copies'];
    $new_avail = max(0, $total - $issued);

    $upd = $conn->prepare(
        "UPDATE books SET title=?, author=?, publisher=?, year_published=?, isbn=?,
         total_copies=?, available_copies=? WHERE book_id=?"
    );
    $upd->bind_param("sssissii", $title, $author, $publisher, $year, $isbn, $total, $new_avail, $bid);
    if ($upd->execute()) {
        $msg = "Book updated successfully.";
    } else {
        $err = "Update failed: " . $upd->error;
    }
    $upd->close();
}

// Fetch all books
$books = $conn->query("SELECT * FROM books ORDER BY book_id DESC");

// Which book is being edited (if any)
$edit_id = intval($_GET['edit'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Books — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
    <style>
        .edit-row { background: #fffdf5 !important; }
        .edit-row td { padding: 6px 8px; }
        .edit-row input { width: 100%; padding: 6px 8px; border: 1.5px solid var(--gold); border-radius: 3px; font-family: 'DM Sans', sans-serif; font-size: 0.83rem; }
    </style>
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>All Books</h2>
        <p>View, edit, or remove books from the library catalogue.</p>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="margin-bottom:16px;">
        <a href="add_book.php" class="btn btn-primary">＋ Add New Book</a>
    </div>

    <div class="card" style="padding:0;">
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Title</th><th>Author</th><th>Publisher</th>
                        <th>Year</th><th>ISBN</th><th>Total</th><th>Avail.</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Re-query to use fresh data after possible update/delete
                $books = $conn->query("SELECT * FROM books ORDER BY book_id DESC");
                while ($b = $books->fetch_assoc()):
                    $is_editing = ($edit_id == $b['book_id']);
                ?>
                <?php if ($is_editing): ?>
                <!-- EDIT ROW -->
                <tr class="edit-row">
                    <form method="POST" action="">
                    <input type="hidden" name="update_book" value="1">
                    <input type="hidden" name="book_id"     value="<?= $b['book_id'] ?>">
                    <td><?= $b['book_id'] ?></td>
                    <td><input type="text" name="title"     value="<?= htmlspecialchars($b['title']) ?>"     required></td>
                    <td><input type="text" name="author"    value="<?= htmlspecialchars($b['author']) ?>"    required></td>
                    <td><input type="text" name="publisher" value="<?= htmlspecialchars($b['publisher']) ?>"></td>
                    <td><input type="number" name="year"    value="<?= $b['year_published'] ?>" style="width:70px"></td>
                    <td><input type="text" name="isbn"      value="<?= htmlspecialchars($b['isbn']) ?>"></td>
                    <td><input type="number" name="total_copies" value="<?= $b['total_copies'] ?>" min="1" style="width:60px"></td>
                    <td><?= $b['available_copies'] ?></td>
                    <td>
                        <button type="submit" class="btn btn-success btn-sm">Save</button>
                        <a href="view_books.php" class="btn btn-secondary btn-sm">Cancel</a>
                    </td>
                    </form>
                </tr>
                <?php else: ?>
                <!-- DISPLAY ROW -->
                <tr>
                    <td><?= $b['book_id'] ?></td>
                    <td><?= htmlspecialchars($b['title']) ?></td>
                    <td><?= htmlspecialchars($b['author']) ?></td>
                    <td><?= htmlspecialchars($b['publisher']) ?></td>
                    <td><?= $b['year_published'] ?></td>
                    <td><?= htmlspecialchars($b['isbn']) ?></td>
                    <td><?= $b['total_copies'] ?></td>
                    <td>
                        <?php if ($b['available_copies'] > 0): ?>
                            <span class="badge badge-avail"><?= $b['available_copies'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-none">0</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?edit=<?= $b['book_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <a href="?delete=<?= $b['book_id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete \'<?= addslashes($b['title']) ?>\'?')">
                            Delete
                        </a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

</body>
</html>

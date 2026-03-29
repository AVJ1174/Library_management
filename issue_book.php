<?php
/**
 * issue_book.php
 * Librarian issues a book to a student using the stored procedure.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $book_id    = intval($_POST['book_id']    ?? 0);

    if (!preg_match('/^\d{9}$/', $student_id)) {
        $err = "Student ID must be exactly 9 digits.";
    } elseif ($book_id < 1) {
        $err = "Please select a valid book.";
    } else {
        // Verify student exists
        $s = $conn->prepare("SELECT student_id, name FROM students WHERE student_id = ?");
        $s->bind_param("s", $student_id);
        $s->execute();
        $stu_res = $s->get_result();
        $s->close();

        if ($stu_res->num_rows === 0) {
            $err = "Student ID $student_id not found in the system.";
        } else {
            $student = $stu_res->fetch_assoc();

            // Verify book available
            $b = $conn->prepare("SELECT title, available_copies FROM books WHERE book_id=?");
            $b->bind_param("i", $book_id);
            $b->execute();
            $bk_res = $b->get_result()->fetch_assoc();
            $b->close();

            if (!$bk_res) {
                $err = "Book ID $book_id not found.";
            } elseif ($bk_res['available_copies'] < 1) {
                $err = "No available copies of \"" . htmlspecialchars($bk_res['title']) . "\".";
            } else {
                // Call stored procedure: CALL issue_book(student_id, book_id)
                $stmt = $conn->prepare("CALL issue_book(?, ?)");
                $stmt->bind_param("si", $student_id, $book_id);
                if ($stmt->execute()) {
                    $msg = "Book \"" . htmlspecialchars($bk_res['title']) . "\" issued to "
                         . htmlspecialchars($student['name']) . " successfully.";
                } else {
                    $err = "Stored procedure error: " . $stmt->error;
                }
                $stmt->close();
                // Free any extra result sets from stored procedure
                while ($conn->more_results()) { $conn->next_result(); }
            }
        }
    }
}

// Fetch available books for dropdown
$books = $conn->query("SELECT book_id, title, author, available_copies FROM books WHERE available_copies > 0 ORDER BY title");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Issue Book — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Issue Book</h2>
        <p>Enter the student's ID and select a book to issue.</p>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
        <h3>Issue Form</h3>
        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Student ID *</label>
                    <input type="text" name="student_id" placeholder="9-digit Student ID"
                           maxlength="9" pattern="\d{9}"
                           value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Book *</label>
                    <select name="book_id" required>
                        <option value="">— Select a Book —</option>
                        <?php while ($bk = $books->fetch_assoc()): ?>
                        <option value="<?= $bk['book_id'] ?>"
                            <?= (isset($_POST['book_id']) && $_POST['book_id'] == $bk['book_id']) ? 'selected' : '' ?>>
                            [#<?= $bk['book_id'] ?>] <?= htmlspecialchars($bk['title']) ?>
                            — <?= htmlspecialchars($bk['author']) ?>
                            (<?= $bk['available_copies'] ?> avail.)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="divider"></div>
            <button type="submit" class="btn btn-success">Issue Book</button>
        </form>
    </div>

    <!-- Recent issued transactions for quick ref -->
    <div class="card">
        <h3>Recently Issued</h3>
        <div class="tbl-wrap">
        <?php
        $recent = $conn->query("
            SELECT t.transaction_id, s.name AS student_name, s.student_id,
                   b.title, t.issue_date
            FROM transactions t
            JOIN students s ON t.student_id = s.student_id
            JOIN books    b ON t.book_id    = b.book_id
            WHERE t.status = 'ISSUED'
            ORDER BY t.transaction_id DESC
            LIMIT 10
        ");
        ?>
        <?php if ($recent->num_rows > 0): ?>
        <table>
            <thead>
                <tr><th>Txn ID</th><th>Student</th><th>Book</th><th>Issue Date</th></tr>
            </thead>
            <tbody>
            <?php while ($r = $recent->fetch_assoc()): ?>
            <tr>
                <td><?= $r['transaction_id'] ?></td>
                <td><?= htmlspecialchars($r['student_name']) ?> <span style="color:#bbb">(<?= $r['student_id'] ?>)</span></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= $r['issue_date'] ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="color:#aaa;font-size:.88rem">No books currently issued.</p>
        <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>

<?php
/**
 * return_book.php
 * Librarian returns a book using the stored procedure.
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_id = intval($_POST['transaction_id'] ?? 0);

    if ($transaction_id < 1) {
        $err = "Please enter a valid Transaction ID.";
    } else {
        // Verify transaction exists and is ISSUED
        $chk = $conn->prepare("SELECT t.*, b.title, s.name AS student_name
                                FROM transactions t
                                JOIN books    b ON t.book_id    = b.book_id
                                JOIN students s ON t.student_id = s.student_id
                                WHERE t.transaction_id = ?");
        $chk->bind_param("i", $transaction_id);
        $chk->execute();
        $txn = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$txn) {
            $err = "Transaction ID $transaction_id not found.";
        } elseif ($txn['status'] === 'RETURNED') {
            $err = "This book has already been returned (Transaction #$transaction_id).";
        } else {
            // Call stored procedure: CALL return_book(transaction_id)
            $stmt = $conn->prepare("CALL return_book(?)");
            $stmt->bind_param("i", $transaction_id);
            if ($stmt->execute()) {
                $msg = "Book \"" . htmlspecialchars($txn['title']) . "\" returned by "
                     . htmlspecialchars($txn['student_name']) . " successfully. (Txn #$transaction_id)";
            } else {
                $err = "Stored procedure error: " . $stmt->error;
            }
            $stmt->close();
            while ($conn->more_results()) { $conn->next_result(); }
        }
    }
}

// All currently ISSUED transactions
$issued = $conn->query("
    SELECT t.transaction_id, s.name AS student_name, s.student_id,
           b.title, t.issue_date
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
    <title>Return Book — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Return Book</h2>
        <p>Enter the Transaction ID to process a book return.</p>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
        <h3>Return Form</h3>
        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Transaction ID *</label>
                    <input type="number" name="transaction_id" placeholder="e.g. 7"
                           min="1" value="<?= htmlspecialchars($_POST['transaction_id'] ?? '') ?>" required>
                </div>
            </div>
            <div class="divider"></div>
            <button type="submit" class="btn btn-primary">Process Return</button>
        </form>
    </div>

    <!-- Currently issued — click to fill form -->
    <div class="card">
        <h3>Currently Issued Books</h3>
        <p style="font-size:.83rem;color:#999;margin-bottom:14px;">Click a row to auto-fill the Transaction ID above.</p>
        <div class="tbl-wrap">
        <?php if ($issued->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Txn ID</th><th>Student</th><th>Book Title</th><th>Issue Date</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($r = $issued->fetch_assoc()): ?>
            <tr style="cursor:pointer" onclick="fillTxn(<?= $r['transaction_id'] ?>)">
                <td><strong><?= $r['transaction_id'] ?></strong></td>
                <td><?= htmlspecialchars($r['student_name']) ?><br><span style="color:#bbb;font-size:.78rem"><?= $r['student_id'] ?></span></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= $r['issue_date'] ?></td>
                <td>
                    <form method="POST" action="" style="display:inline">
                        <input type="hidden" name="transaction_id" value="<?= $r['transaction_id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm" onclick="event.stopPropagation()">Return</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="color:#aaa;font-size:.88rem">No books are currently issued.</p>
        <?php endif; ?>
        </div>
    </div>
</main>

<script>
function fillTxn(id) {
    document.querySelector('input[name="transaction_id"]').value = id;
    window.scrollTo({top: 0, behavior: 'smooth'});
}
</script>
</body>
</html>

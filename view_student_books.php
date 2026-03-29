<?php
/**
 * view_student_books.php
 * Librarian looks up books issued to a specific student (uses get_student_books SP).
 */
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'LIBRARIAN') {
    header("Location: index.php?error=Please+login+as+librarian");
    exit();
}
require_once 'db.php';

$err = '';
$rows = [];
$searched_id = '';
$student_info = null;

if (isset($_GET['student_id']) && $_GET['student_id'] !== '') {
    $searched_id = trim($_GET['student_id']);

    if (!preg_match('/^\d{9}$/', $searched_id)) {
        $err = "Student ID must be exactly 9 digits.";
    } else {
        // Verify student exists
        $s = $conn->prepare("SELECT * FROM students WHERE student_id=?");
        $s->bind_param("s", $searched_id);
        $s->execute();
        $stu = $s->get_result()->fetch_assoc();
        $s->close();

        if (!$stu) {
            $err = "No student found with ID $searched_id.";
        } else {
            $student_info = $stu;

            // Call stored procedure: CALL get_student_books(student_id)
            $stmt = $conn->prepare("CALL get_student_books(?)");
            $stmt->bind_param("s", $searched_id);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $stmt->close();
            while ($conn->more_results()) { $conn->next_result(); }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Books — LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared.css">
</head>
<body>

<?php include 'sidebar_librarian.php'; ?>

<main class="main">
    <div class="page-header">
        <h2>Student Books</h2>
        <p>Look up all books issued to a particular student.</p>
    </div>

    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
        <h3>Search by Student ID</h3>
        <form method="GET" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Student ID</label>
                    <input type="text" name="student_id" placeholder="9-digit ID"
                           maxlength="9" pattern="\d{9}"
                           value="<?= htmlspecialchars($searched_id) ?>" required>
                </div>
            </div>
            <div class="divider"></div>
            <button type="submit" class="btn btn-primary">Look Up</button>
        </form>
    </div>

    <?php if ($student_info): ?>
    <div class="card">
        <h3>Student Profile</h3>
        <table style="max-width:500px">
            <tr><th style="width:140px">Student ID</th><td><?= $student_info['student_id'] ?></td></tr>
            <tr><th>Name</th><td><?= htmlspecialchars($student_info['name']) ?></td></tr>
            <tr><th>Department</th><td><?= htmlspecialchars($student_info['department']) ?></td></tr>
            <tr><th>Email</th><td><?= htmlspecialchars($student_info['email']) ?></td></tr>
            <tr><th>Phone</th><td><?= htmlspecialchars($student_info['phone']) ?></td></tr>
        </table>
    </div>

    <div class="card" style="padding:0;">
        <div style="padding:20px 28px 0;"><h3 style="border:none;margin:0;padding:0">Books Issued to This Student</h3></div>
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
            <p style="padding:16px 28px;color:#aaa;font-size:.88rem">No transactions found for this student.</p>
        <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</main>

</body>
</html>

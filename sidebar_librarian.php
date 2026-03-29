<?php
/**
 * sidebar_librarian.php
 * Included by all librarian pages to render the sidebar navigation.
 * Requires $conn and session to already be set.
 */
$current = basename($_SERVER['PHP_SELF']);
function nav_active($page) {
    global $current;
    return ($current === $page) ? ' active' : '';
}
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <h1>Library<br>Management</h1>
        <p>System</p>
    </div>
    <div class="sidebar-user">
        <strong><?= htmlspecialchars($_SESSION['username'] ?? '') ?></strong>
        Librarian
    </div>

    <nav>
        <div class="nav-section">Overview</div>
        <a href="librarian_dashboard.php" class="nav-link<?= nav_active('librarian_dashboard.php') ?>">
            <span class="icon">⊞</span> Dashboard
        </a>

        <div class="nav-section">Books</div>
        <a href="add_book.php"  class="nav-link<?= nav_active('add_book.php') ?>">
            <span class="icon">＋</span> Add Book
        </a>
        <a href="view_books.php" class="nav-link<?= nav_active('view_books.php') ?>">
            <span class="icon">☰</span> View All Books
        </a>

        <div class="nav-section">Transactions</div>
        <a href="issue_book.php"  class="nav-link<?= nav_active('issue_book.php') ?>">
            <span class="icon">⇒</span> Issue Book
        </a>
        <a href="return_book.php" class="nav-link<?= nav_active('return_book.php') ?>">
            <span class="icon">↩</span> Return Book
        </a>

        <div class="nav-section">Views</div>
        <a href="view_issued.php"    class="nav-link<?= nav_active('view_issued.php') ?>">
            <span class="icon">◈</span> Issued Books
        </a>
        <a href="view_available.php" class="nav-link<?= nav_active('view_available.php') ?>">
            <span class="icon">◉</span> Available Books
        </a>
        <a href="view_student_books.php" class="nav-link<?= nav_active('view_student_books.php') ?>">
            <span class="icon">◎</span> Student Books
        </a>
    </nav>

    <div class="sidebar-logout">
        <a href="logout.php">Sign Out</a>
    </div>
</aside>

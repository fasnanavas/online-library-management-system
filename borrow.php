<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}

require '/var/www/library-config/db.php';

$studentId = (int) $_SESSION['student_id'];
$message = '';
$messageType = 'success';

if (empty($_SESSION['borrow_csrf_token'])) {
    $_SESSION['borrow_csrf_token'] = bin2hex(random_bytes(32));
}

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['borrow_csrf_token'], $token)) {
        http_response_code(400);
        die('Invalid security token. Please refresh the page and try again.');
    }

    $bookId = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);

    if ($bookId === false || $bookId <= 0) {
        $message = 'Invalid book selection.';
        $messageType = 'error';
    } else {
        try {
            $conn->begin_transaction();

            // Lock the selected book while checking availability to avoid race conditions.
            $bookStmt = $conn->prepare(
                'SELECT book_id, available_copies FROM books WHERE book_id = ? FOR UPDATE'
            );
            $bookStmt->bind_param('i', $bookId);
            $bookStmt->execute();
            $book = $bookStmt->get_result()->fetch_assoc();

            if (!$book) {
                throw new Exception('Book not found.');
            }
            if ((int) $book['available_copies'] < 1) {
                throw new Exception('This book is currently unavailable.');
            }

            // A student can have only one active request/loan for the same book.
            $duplicateStmt = $conn->prepare(
                "SELECT request_id FROM book_requests
                 WHERE student_id = ? AND book_id = ?
                   AND status IN ('Pending', 'Approved', 'Return Requested')
                 LIMIT 1 FOR UPDATE"
            );
            $duplicateStmt->bind_param('ii', $studentId, $bookId);
            $duplicateStmt->execute();
            if ($duplicateStmt->get_result()->fetch_assoc()) {
                throw new Exception('You already have an active request or loan for this book.');
            }

            // Create a pending request. The copy count is reduced only after admin approval.
            $insertStmt = $conn->prepare(
                "INSERT INTO book_requests (student_id, book_id, status)
                 VALUES (?, ?, 'Pending')"
            );
            $insertStmt->bind_param('ii', $studentId, $bookId);
            $insertStmt->execute();

            $conn->commit();
            $message = 'Your book request has been sent to the library admin. Please wait for approval.';
        } catch (Throwable $ex) {
            $conn->rollback();
            $message = $ex->getMessage();
            $messageType = 'error';
        }
    }
}

// Show active request status beside each book for this student.
$sql = "SELECT b.book_id, b.title, b.author, b.available_copies,
        (SELECT br.status FROM book_requests br
         WHERE br.book_id = b.book_id AND br.student_id = ?
           AND br.status IN ('Pending', 'Approved', 'Return Requested')
         ORDER BY br.request_date DESC LIMIT 1) AS my_request_status
        FROM books b
        ORDER BY b.title ASC";
$listStmt = $conn->prepare($sql);
$listStmt->bind_param('i', $studentId);
$listStmt->execute();
$result = $listStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Books | The Literary Haven</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:24px;font-family:'Segoe UI',Arial,sans-serif;background:#f8f2e8;color:#39252a}
        .container{max-width:1100px;margin:20px auto;background:#fffaf2;border:1px solid #eadcc8;border-radius:14px;padding:25px;box-shadow:0 5px 18px rgba(80,40,40,.06)}
        h1{color:#681f30;margin:0 0 8px}.intro{color:#81736b;margin:0 0 22px}
        .alert{padding:13px 16px;border-radius:8px;margin:0 0 18px}.success{background:#e4f3e4;color:#276334}.error{background:#fbe4e4;color:#922d2d}
        .table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:650px}th{background:#681f30;color:#fffaf0;text-align:left;padding:13px;font-size:14px}td{padding:13px;border-bottom:1px solid #eee2d4;font-size:14px}tr:hover td{background:#fbf3e9}
        .btn{background:#681f30;color:white;border:0;border-radius:7px;padding:10px 15px;font-weight:600;cursor:pointer}.btn:hover{background:#842c43}.btn:disabled{background:#b9a7a7;cursor:not-allowed}
        .status{display:inline-block;padding:5px 9px;border-radius:20px;background:#fff0c9;color:#805800;font-size:12px;font-weight:700}.approved{background:#dcefe0;color:#246334}.return{background:#dce8f8;color:#28558a}.muted{color:#81736b}
        .nav{display:flex;gap:18px;flex-wrap:wrap;margin-top:22px}.nav a{color:#681f30;font-weight:600;text-decoration:none}.nav a:hover{text-decoration:underline}
        @media(max-width:600px){body{padding:10px}.container{padding:16px}h1{font-size:24px}}
    </style>
</head>
<body>
<main class="container">
    <h1>📚 Request to Borrow Books</h1>
    <p class="intro">Choose an available book. Your request will be sent to the library admin for approval.</p>

    <?php if ($message !== ''): ?>
        <div class="alert <?= e($messageType) ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Title</th><th>Author</th><th>Available Copies</th><th>My Request</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['author']) ?></td>
                        <td><?= (int) $row['available_copies'] ?></td>
                        <td>
                            <?php if ($row['my_request_status'] === 'Pending'): ?>
                                <span class="status">Pending approval</span>
                            <?php elseif ($row['my_request_status'] === 'Approved'): ?>
                                <span class="status approved">Approved / Issued</span>
                            <?php elseif ($row['my_request_status'] === 'Return Requested'): ?>
                                <span class="status return">Return requested</span>
                            <?php else: ?>
                                <span class="muted">No active request</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row['my_request_status'])): ?>
                                <span class="muted">Request already active</span>
                            <?php elseif ((int) $row['available_copies'] > 0): ?>
                                <form method="POST" action="borrow.php">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['borrow_csrf_token']) ?>">
                                    <input type="hidden" name="book_id" value="<?= (int) $row['book_id'] ?>">
                                    <button class="btn" type="submit">Request to Borrow</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Currently unavailable</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="muted">No books found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="nav">
        <a href="books.php">Browse Library</a>
        <a href="my-books.php">My Books</a>
        <a href="dashboard.php">Back to Dashboard</a>
    </div>
</main>
</body>
</html>


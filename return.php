<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require '/var/www/library-config/db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $borrow_id = (int)$_POST['borrow_id'];
    $student_id = $_SESSION['student_id'];

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("
            SELECT book_id FROM borrow_records
            WHERE borrow_id = ? AND student_id = ?
            AND status = 'Borrowed'
            FOR UPDATE
        ");

        $stmt->bind_param("ii", $borrow_id, $student_id);
        $stmt->execute();

        $record = $stmt->get_result()->fetch_assoc();

        if (!$record) {
            throw new Exception("Borrowing record not found.");
        }

        $book_id = $record['book_id'];

        $stmt = $conn->prepare("
            UPDATE borrow_records
            SET status = 'Returned', return_date = CURDATE()
            WHERE borrow_id = ? AND student_id = ?
        ");

        $stmt->bind_param("ii", $borrow_id, $student_id);
        $stmt->execute();

        $stmt = $conn->prepare("
            UPDATE books
            SET available_copies = available_copies + 1
            WHERE book_id = ?
        ");

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $conn->commit();

        $message = "Book returned successfully!";

    } catch (Exception $e) {
        $conn->rollback();
        $message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Return Book</title>
</head>
<body>

<h1>Return Book</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<a href="my-books.php">View My Borrowed Books</a><br><br>
<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>

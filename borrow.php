<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require '/var/www/library-config/db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $book_id = (int)$_POST['book_id'];
    $student_id = $_SESSION['student_id'];

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "SELECT available_copies FROM books WHERE book_id = ? FOR UPDATE"
        );
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $book = $stmt->get_result()->fetch_assoc();

        if (!$book || $book['available_copies'] < 1) {
            throw new Exception("Book is not available.");
        }

        $stmt = $conn->prepare(
            "INSERT INTO borrow_records (student_id, book_id, borrow_date, status)
             VALUES (?, ?, CURDATE(), 'Borrowed')"
        );
        $stmt->bind_param("ii", $student_id, $book_id);
        $stmt->execute();

        $stmt = $conn->prepare(
            "UPDATE books SET available_copies = available_copies - 1
             WHERE book_id = ?"
        );
        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $conn->commit();
        $message = "Book borrowed successfully!";

    } catch (Exception $e) {
        $conn->rollback();
        $message = $e->getMessage();
    }
}

$result = $conn->query("SELECT * FROM books WHERE available_copies > 0");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Borrow Books</title>
</head>
<body>

<h1>Borrow Books</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<table border="1" cellpadding="10">
<tr>
    <th>Title</th>
    <th>Author</th>
    <th>Available Copies</th>
    <th>Action</th>
</tr>

<?php while ($row = $result->fetch_assoc()) { ?>
<tr>
    <td><?php echo htmlspecialchars($row['title']); ?></td>
    <td><?php echo htmlspecialchars($row['author']); ?></td>
    <td><?php echo htmlspecialchars($row['available_copies']); ?></td>
    <td>
        <form method="POST">
            <input type="hidden" name="book_id"
                   value="<?php echo (int)$row['book_id']; ?>">
            <button type="submit">Borrow</button>
        </form>
    </td>
</tr>
<?php } ?>

</table>

<br>
<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>

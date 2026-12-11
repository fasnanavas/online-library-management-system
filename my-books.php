<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require '/var/www/library-config/db.php';

$student_id = $_SESSION['student_id'];

$stmt = $conn->prepare("
    SELECT br.borrow_id, b.title, b.author,
           br.borrow_date, br.return_date, br.status
    FROM borrow_records br
    JOIN books b ON br.book_id = b.book_id
    WHERE br.student_id = ?
    ORDER BY br.borrow_date DESC
");

$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Borrowed Books</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        h1 {
            color: #17365d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #17365d;
            color: white;
        }

        button {
            background: #198754;
            color: white;
            border: none;
            padding: 8px 14px;
            cursor: pointer;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<h1>My Borrowed Books</h1>

<table>
    <tr>
        <th>Book Title</th>
        <th>Author</th>
        <th>Borrow Date</th>
        <th>Return Date</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()) { ?>
    <tr>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['author']); ?></td>
        <td><?php echo htmlspecialchars($row['borrow_date']); ?></td>
        <td>
            <?php echo $row['return_date'] ? htmlspecialchars($row['return_date']) : 'Not returned'; ?>
        </td>
        <td><?php echo htmlspecialchars($row['status']); ?></td>
        <td>
            <?php if ($row['status'] == 'Borrowed') { ?>
                <form method="POST" action="return.php">
                    <input type="hidden" name="borrow_id"
                           value="<?php echo (int)$row['borrow_id']; ?>">
                    <button type="submit">Return Book</button>
                </form>
            <?php } else { ?>
                Returned
            <?php } ?>
        </td>
    </tr>
    <?php } ?>

</table>

<br>
<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>

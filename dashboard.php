
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
</head>
<body>

    <h1>Online Library Management System</h1>

    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['student_name']); ?>!</h2>

    <h3>Student Dashboard</h3>

    <ul>
        <li><a href="books.php">View Available Books</a></li>
        <li><a href="borrow.php">Borrow Books</a></li>
        <li><a href="my-books.php">My Borrowed Books</a></li>
        <li><a href="view-pdf.php">View Computer Science PDF (Secure)</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>

</body>
</html>


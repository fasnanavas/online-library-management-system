<?php
require '/var/www/library-config/db.php';

$result = $conn->query("SELECT * FROM books");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Online Library Management System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f5fa;
            margin: 0;
            padding: 30px;
        }

        header {
            background: #183153;
            color: white;
            padding: 25px;
            text-align: center;
            border-radius: 10px;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #183153;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #183153;
            color: white;
        }

        tr:hover {
            background: #eef3f9;
        }
    </style>
</head>

<body>

<header>
    <h1>Online Library Management System</h1>
    <p>Explore and discover your favourite books</p>
</header>

<div class="container">

    <h2>Available Books</h2>

    <table>
        <tr>
            <th>Book ID</th>
            <th>Title</th>
            <th>Author</th>
            <th>Category</th>
            <th>Available Copies</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?php echo htmlspecialchars($row['book_id']); ?></td>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['author']); ?></td>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td><?php echo htmlspecialchars($row['available_copies']); ?></td>
        </tr>
        <?php } ?>

    </table>

</div>

</body>
</html>


<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require '/var/www/library-config/db.php';

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $borrow_id = (int)($_POST['borrow_id'] ?? 0);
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
        $success = true;

    } catch (Exception $e) {

        $conn->rollback();
        $message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Return Book | The Literary Haven</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;

    background:
        linear-gradient(
            rgba(35, 15, 23, 0.78),
            rgba(35, 15, 23, 0.82)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2200&q=85');

    background-size: cover;
    background-position: center;
    background-attachment: fixed;

    min-height: 100vh;

    display: flex;
    flex-direction: column;

    color: #3c2930;
}

/* NAVBAR */

.navbar {
    background: #681f35;
    padding: 20px 7%;

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    color: #fff3df;
    font-family: Georgia, serif;
    font-size: 25px;
    font-weight: bold;
}

.nav-links {
    display: flex;
    gap: 25px;
}

.nav-links a {
    color: #fff3df;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

.nav-links a:hover {
    color: #e8c77c;
}

/* MAIN SECTION */

.main {
    flex: 1;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 60px 20px;
}

.success-card {
    width: 100%;
    max-width: 580px;

    background: #fffaf2;

    border-radius: 20px;
    padding: 50px 35px;

    text-align: center;

    box-shadow: 0 15px 45px rgba(0,0,0,0.3);
}

/* ICON */

.icon {
    width: 85px;
    height: 85px;

    margin: 0 auto 25px;

    border-radius: 50%;

    display: flex;
    justify-content: center;
    align-items: center;

    font-size: 42px;
}

.success-icon {
    background: #dceedd;
    color: #28623c;
}

.error-icon {
    background: #f7dddd;
    color: #a32c3c;
}

/* TEXT */

h1 {
    font-family: Georgia, serif;
    color: #681f35;
    font-size: 34px;
    margin-bottom: 15px;
}

.message {
    font-size: 16px;
    line-height: 1.7;
    color: #77666a;
    margin-bottom: 30px;
}

/* BUTTONS */

.buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;

    padding: 14px 23px;

    border-radius: 8px;

    text-decoration: none;
    font-size: 14px;
    font-weight: bold;

    transition: 0.3s;
}

.primary {
    background: #681f35;
    color: white;
}

.primary:hover {
    background: #8b304a;
    transform: translateY(-2px);
}

.secondary {
    background: #eadcc9;
    color: #681f35;
}

.secondary:hover {
    background: #dfc9ad;
    transform: translateY(-2px);
}

/* FOOTER */

footer {
    text-align: center;
    color: #f5e6d0;
    padding: 22px;
    font-size: 13px;
}

@media(max-width: 600px) {

    .navbar {
        justify-content: center;
    }

    .nav-links {
        justify-content: center;
        gap: 15px;
    }

    .success-card {
        padding: 35px 20px;
    }

    h1 {
        font-size: 28px;
    }

    .buttons {
        flex-direction: column;
    }

    .btn {
        width: 100%;
    }
}

</style>
</head>

<body>

<nav class="navbar">

    <div class="logo">The Literary Haven</div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="books.php">Browse Books</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>

<main class="main">

    <div class="success-card">

        <?php if ($success): ?>

            <div class="icon success-icon">✓</div>

            <h1>Book Returned!</h1>

            <p class="message">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                <br>
                Thank you for returning your book.
                We hope you enjoyed reading it!
            </p>

        <?php elseif ($message !== ""): ?>

            <div class="icon error-icon">!</div>

            <h1>Return Unsuccessful</h1>

            <p class="message">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </p>

        <?php else: ?>

            <div class="icon">📚</div>

            <h1>Return a Book</h1>

            <p class="message">
                Visit My Books to select a book you want to return.
            </p>

        <?php endif; ?>

        <div class="buttons">

            <a href="my-books.php" class="btn primary">
                View My Books →
            </a>

            <a href="dashboard.php" class="btn secondary">
                Back to Dashboard
            </a>

        </div>

    </div>

</main>

<footer>
    © <?php echo date("Y"); ?> The Literary Haven.
    All Rights Reserved.
</footer>

</body>
</html>

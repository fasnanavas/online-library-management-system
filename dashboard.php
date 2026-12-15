
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$studentName = $_SESSION['student_name'] ?? 'Student';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard | Literary Haven</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    min-height: 100vh;
    background:
        linear-gradient(rgba(30, 18, 14, 0.78), rgba(30, 18, 14, 0.78)),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66')
        center/cover fixed;
    color: #3b2024;
}

.navbar {
    background: #541d2b;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff8e9;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    letter-spacing: 1px;
}

.navbar a {
    color: #fff8e9;
    text-decoration: none;
    margin-left: 22px;
    font-size: 14px;
}

.navbar a:hover {
    color: #e5c58b;
}

.container {
    max-width: 1100px;
    margin: 55px auto;
    padding: 35px;
    background: rgba(255, 248, 233, 0.97);
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(0,0,0,0.3);
}

.welcome {
    text-align: center;
    margin-bottom: 35px;
}

.welcome h1 {
    color: #541d2b;
    font-size: 32px;
    margin-bottom: 10px;
}

.welcome p {
    color: #755b50;
    font-size: 15px;
}

.section-title {
    color: #541d2b;
    margin-bottom: 20px;
    font-size: 21px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
}

.card {
    background: #fffdf7;
    border: 1px solid #e8d8c2;
    border-radius: 14px;
    padding: 25px 20px;
    text-align: center;
    transition: 0.3s;
    box-shadow: 0 5px 15px rgba(60, 30, 25, 0.08);
}

.card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 22px rgba(60, 30, 25, 0.16);
}

.card .icon {
    font-size: 38px;
    margin-bottom: 15px;
}

.card h3 {
    color: #541d2b;
    margin-bottom: 10px;
}

.card p {
    color: #78665c;
    font-size: 14px;
    line-height: 1.6;
    min-height: 45px;
    margin-bottom: 18px;
}

.card a {
    display: inline-block;
    background: #6b2638;
    color: white;
    padding: 10px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

.card a:hover {
    background: #3f1421;
}

.pdf-card {
    border: 2px solid #c6a66b;
}

.pdf-card a {
    background: #98713b;
}

.pdf-card a:hover {
    background: #745027;
}

.footer {
    text-align: center;
    color: #f7e8d0;
    padding: 20px;
    font-size: 13px;
}

@media(max-width: 600px) {
    .navbar {
        flex-direction: column;
        gap: 12px;
    }

    .navbar a {
        margin: 0 7px;
    }

    .container {
        margin: 25px 12px;
        padding: 22px;
    }

    .welcome h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">📚 Literary Haven</div>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="books.php">Books</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main class="container">

    <section class="welcome">
        <h1>Welcome, <?php echo htmlspecialchars($studentName); ?>!</h1>
        <p>Your personal library space. Discover, borrow and enjoy reading.</p>
    </section>

    <h2 class="section-title">Explore Your Library</h2>

    <section class="cards">

        <div class="card">
            <div class="icon">📖</div>
            <h3>Browse Books</h3>
            <p>Explore the available books in our digital library.</p>
            <a href="books.php">Explore Books</a>
        </div>

        <div class="card">
            <div class="icon">📚</div>
            <h3>My Borrowed Books</h3>
            <p>View your borrowed books and borrowing history.</p>
            <a href="my-books.php">View My Books</a>
        </div>

        <div class="card">
            <div class="icon">🔄</div>
            <h3>Borrow Books</h3>
            <p>Choose books and borrow them from the library.</p>
            <a href="borrow.php">Borrow Now</a>
        </div>

        <div class="card pdf-card">
            <div class="icon">🔐</div>
            <h3>Secure PDF Library</h3>
            <p>Read protected digital books through secure CloudFront access.</p>
            <a href="pdf-library.php">Access PDF Library</a>
        </div>

    </section>

</main>

<footer class="footer">
    © 2026 Literary Haven | Online Library Management System
</footer>

</body>
</html>




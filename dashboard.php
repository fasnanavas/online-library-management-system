
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$studentName = htmlspecialchars($_SESSION['student_name'], ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | The Literary Haven</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #F5EBDD;
            color: #3D292D;
            min-height: 100vh;
        }

        .navbar {
            background: #702C42;
            color: #F5EBDD;
            padding: 22px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .brand {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            font-weight: 700;
        }

        .logout {
            color: #702C42;
            background: #F5EBDD;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 25px;
            font-weight: 700;
            transition: 0.3s;
        }

        .logout:hover {
            background: #D7B98E;
        }

        .container {
            max-width: 1100px;
            margin: 55px auto;
            padding: 0 25px;
        }

        .welcome {
            margin-bottom: 40px;
        }

        .welcome .small-title {
            color: #986477;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .welcome h1 {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            color: #702C42;
            margin: 12px 0;
        }

        .welcome p {
            color: #79666A;
            font-size: 16px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            margin-bottom: 22px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 22px;
        }

        .dashboard-card {
            background: #FFFCF7;
            padding: 30px 25px;
            border-radius: 15px;
            border: 1px solid #E7D6C5;
            text-decoration: none;
            color: #3D292D;
            transition: 0.3s;
            display: block;
        }

        .dashboard-card:hover {
            transform: translateY(-6px);
            border-color: #702C42;
            box-shadow: 0 12px 25px rgba(61, 41, 45, 0.10);
        }

        .card-icon {
            font-size: 35px;
            margin-bottom: 18px;
        }

        .dashboard-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            color: #702C42;
            margin-bottom: 10px;
        }

        .dashboard-card p {
            color: #79666A;
            font-size: 14px;
            line-height: 1.7;
        }

        .card-link {
            display: inline-block;
            margin-top: 20px;
            color: #702C42;
            font-size: 13px;
            font-weight: 700;
        }

        .footer {
            text-align: center;
            padding: 30px 15px;
            color: #8C7479;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 18px 6%;
            }

            .brand {
                font-size: 21px;
            }

            .container {
                margin: 35px auto;
            }

            .welcome h1 {
                font-size: 29px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="brand">The Literary Haven</div>
        <a href="logout.php" class="logout">Logout ↗</a>
    </nav>

    <main class="container">

        <section class="welcome">
            <span class="small-title">Your Reading Space</span>

            <h1>Welcome, <?php echo $studentName; ?>!</h1>

            <p>Explore books, manage your borrowed books and enjoy reading.</p>
        </section>

        <h2 class="section-title">Student Dashboard</h2>

        <div class="dashboard-grid">

            <a href="books.php" class="dashboard-card">
                <div class="card-icon">📚</div>
                <h3>Explore Books</h3>
                <p>Discover and browse the books available in our library.</p>
                <span class="card-link">Explore Collection →</span>
            </a>

            <a href="borrow.php" class="dashboard-card">
                <div class="card-icon">📖</div>
                <h3>Borrow Books</h3>
                <p>Choose your favourite books and borrow them from the library.</p>
                <span class="card-link">Borrow a Book →</span>
            </a>

            <a href="my-books.php" class="dashboard-card">
                <div class="card-icon">📋</div>
                <h3>My Books</h3>
                <p>View and manage the books you have currently borrowed.</p>
                <span class="card-link">View My Books →</span>
            </a>

            <a href="view-pdf.php" class="dashboard-card">
                <div class="card-icon">🔐</div>
                <h3>Secure PDF Library</h3>
                <p>Access the protected Computer Science PDF securely.</p>
                <span class="card-link">Read PDF →</span>
            </a>

        </div>

    </main>

    <footer class="footer">
        © 2026 The Literary Haven. All rights reserved.
    </footer>

</body>
</html>

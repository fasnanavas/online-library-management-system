<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Secure PDF Library | The Literary Haven</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background:
        linear-gradient(rgba(35,15,23,.78), rgba(35,15,23,.82)),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2200&q=85');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    min-height: 100vh;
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
}

.nav-links a:hover {
    color: #e8c77c;
}

/* HERO */

.hero {
    text-align: center;
    padding: 55px 20px 35px;
    color: white;
}

.hero h1 {
    font-family: Georgia, serif;
    font-size: 38px;
    margin-bottom: 12px;
}

.hero p {
    color: #f3dfc5;
    font-size: 16px;
}

/* MAIN */

.container {
    width: 90%;
    max-width: 1050px;
    margin: 0 auto 50px;
    padding: 35px;
    background: rgba(255,247,235,.97);
    border-radius: 18px;
    box-shadow: 0 15px 45px rgba(0,0,0,.3);
}

.section-title {
    color: #681f35;
    font-family: Georgia, serif;
    font-size: 26px;
    margin-bottom: 25px;
}

/* PDF CARD */

.pdf-card {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 35px;
    align-items: center;
    background: #fffdf8;
    border: 1px solid #eadbc8;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 6px 20px rgba(70,30,40,.08);
}

.pdf-cover {
    min-height: 280px;
    border-radius: 10px;
    background: linear-gradient(145deg, #681f35, #9b5365);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: #fff3df;
    text-align: center;
    padding: 20px;
}

.pdf-icon {
    font-size: 75px;
    margin-bottom: 15px;
}

.pdf-cover h3 {
    font-family: Georgia, serif;
    font-size: 20px;
}

.pdf-details h2 {
    color: #681f35;
    font-family: Georgia, serif;
    font-size: 27px;
    margin-bottom: 15px;
}

.pdf-description {
    color: #77666a;
    line-height: 1.8;
    margin-bottom: 20px;
}

.pdf-info {
    margin: 12px 0;
    color: #59474a;
    font-size: 14px;
}

.security {
    display: inline-block;
    background: #dceedd;
    color: #28623c;
    padding: 8px 13px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    margin: 15px 0 22px;
}

.read-btn {
    display: inline-block;
    background: #681f35;
    color: white;
    padding: 14px 25px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    transition: .3s;
}

.read-btn:hover {
    background: #8b304a;
    transform: translateY(-2px);
}

/* SECURITY NOTE */

.security-note {
    margin-top: 30px;
    padding: 20px;
    background: #f2e8d9;
    border-left: 4px solid #b58b48;
    border-radius: 8px;
    color: #59474a;
    line-height: 1.7;
}

footer {
    text-align: center;
    color: #f5e6d0;
    padding: 25px;
    font-size: 13px;
}

@media(max-width: 700px) {
    .navbar {
        justify-content: center;
    }

    .nav-links {
        justify-content: center;
        gap: 15px;
    }

    .pdf-card {
        grid-template-columns: 1fr;
    }

    .pdf-cover {
        min-height: 220px;
    }

    .hero h1 {
        font-size: 29px;
    }

    .container {
        width: 94%;
        padding: 20px;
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

<section class="hero">
    <h1>Secure PDF Library</h1>
    <p>Explore knowledge through our protected digital collection.</p>
</section>

<div class="container">

    <h2 class="section-title">Your Digital Reading Collection</h2>

    <div class="pdf-card">

        <div class="pdf-cover">
            <div class="pdf-icon">📘</div>
            <h3>Computer Science</h3>
            <p style="margin-top:10px;color:#f3dfc5;">
                Digital Edition
            </p>
        </div>

        <div class="pdf-details">

            <h2>Introduction to Computer Science</h2>

            <p class="pdf-description">
                Explore the fundamentals of computer science
                through this digital reading resource.
                Access the protected PDF securely through
                our online library.
            </p>

            <p class="pdf-info">
                <strong>Category:</strong> Computer Science
            </p>

            <p class="pdf-info">
                <strong>Format:</strong> PDF Document
            </p>

            <p class="pdf-info">
                <strong>Access:</strong> Student Login Required
            </p>

            <div>
                <span class="security">
                    ✓ Protected CloudFront Access
                </span>
            </div>

            <a href="view-pdf.php" class="read-btn">
                🔒 Read PDF Securely →
            </a>

        </div>

    </div>

    <div class="security-note">
        <strong>🔐 Secure Reading Notice</strong><br>
        This document is stored in a private Amazon S3 bucket.
        Access is provided through a CloudFront signed URL
        that expires after 10 minutes. Only authenticated
        students can request access through this page.
    </div>

</div>

<footer>
    © <?php echo date("Y"); ?> The Literary Haven.
    All Rights Reserved.
</footer>

</body>
</html>

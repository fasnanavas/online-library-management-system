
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

$borrowedBooks = [];

while ($row = $result->fetch_assoc()) {
    $borrowedBooks[] = $row;
}

$totalBooks = count($borrowedBooks);
$activeBooks = 0;
$returnedBooks = 0;

foreach ($borrowedBooks as $book) {
    if (strtolower($book['status']) === 'borrowed') {
        $activeBooks++;
    } else {
        $returnedBooks++;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Books | Online Library</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background:
        linear-gradient(rgba(25, 13, 17, 0.76), rgba(25, 13, 17, 0.82)),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2200&q=85');

    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    min-height: 100vh;
    color: #35232a;
}

/* NAVBAR */

.navbar {
    background: #581b2c;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    color: #f7e8c8;
    font-size: 23px;
    font-weight: bold;
    letter-spacing: 1px;
}

.nav-links {
    display: flex;
    gap: 25px;
    flex-wrap: wrap;
}

.nav-links a {
    color: #fff4e5;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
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
    font-size: 38px;
    margin-bottom: 12px;
}

.hero p {
    color: #f3dfc5;
    font-size: 16px;
}

/* MAIN CONTAINER */

.container {
    width: 90%;
    max-width: 1200px;
    margin: 0 auto 50px;
    padding: 30px;
    background: rgba(255, 247, 235, 0.96);
    border-radius: 18px;
    box-shadow: 0 15px 45px rgba(0,0,0,0.3);
}

/* SUMMARY */

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.summary-card {
    padding: 23px;
    border-radius: 13px;
    text-align: center;
    background: #fffaf2;
    border: 1px solid #ead8c1;
    box-shadow: 0 5px 15px rgba(70,30,40,0.07);
}

.summary-card h3 {
    color: #785d61;
    font-size: 14px;
    margin-bottom: 10px;
}

.summary-card p {
    color: #681f35;
    font-size: 30px;
    font-weight: bold;
}

/* SEARCH */

.section-title {
    color: #581b2c;
    font-size: 25px;
    margin-bottom: 20px;
}

.search-box {
    width: 100%;
    padding: 14px 17px;
    border: 1px solid #ddc8b3;
    border-radius: 9px;
    margin-bottom: 25px;
    font-size: 15px;
    outline: none;
    background: #fffdf8;
}

.search-box:focus {
    border-color: #792b42;
    box-shadow: 0 0 0 3px rgba(121,43,66,0.1);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
}

.book-card {
    background: #fffdf8;
    border-radius: 13px;
    overflow: hidden;
    border: 1px solid #eadbc8;
    box-shadow: 0 5px 15px rgba(70,30,40,0.08);
    transition: 0.3s;
}

.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px rgba(70,30,40,0.15);
}

.book-cover {
    height: 190px;
    background: #eadfce;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.book-placeholder {
    font-size: 65px;
}

.book-info {
    padding: 18px;
}

.book-info h3 {
    color: #581b2c;
    font-size: 18px;
    margin-bottom: 7px;
}

.author {
    color: #806d68;
    font-size: 14px;
    margin-bottom: 15px;
}

.book-date {
    font-size: 13px;
    color: #59474a;
    margin: 9px 0;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    margin: 8px 0 12px;
}

.borrowed {
    color: #8a5414;
    background: #f9e8c6;
}

.returned {
    color: #28623c;
    background: #dceedd;
}

/* BUTTON */

.return-btn {
    width: 100%;
    background: #681f35;
    color: white;
    border: none;
    padding: 11px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    margin-top: 8px;
    transition: 0.3s;
}

.return-btn:hover {
    background: #8a3049;
}

.returned-message {
    color: #28623c;
    font-size: 13px;
    font-weight: bold;
    margin-top: 10px;
}

/* EMPTY STATE */

.empty-state {
    text-align: center;
    padding: 55px 20px;
}

.empty-state .icon {
    font-size: 65px;
    margin-bottom: 15px;
}

.empty-state h2 {
    color: #581b2c;
    margin-bottom: 10px;
}

.empty-state p {
    color: #806d68;
    margin-bottom: 20px;
}

.browse-btn {
    display: inline-block;
    padding: 12px 23px;
    background: #681f35;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    margin-top: 12px;
}

.browse-btn:hover {
    background: #8a3049;
}

/* FOOTER */

footer {
    text-align: center;
    color: #f5e6d0;
    padding: 25px;
    font-size: 13px;
}

@media(max-width: 700px) {
    .summary {
        grid-template-columns: 1fr;
    }

    .hero h1 {
        font-size: 29px;
    }

    .container {
        width: 94%;
        padding: 18px;
    }

    .navbar {
        justify-content: center;
    }

    .nav-links {
        justify-content: center;
        gap: 15px;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">📚 MY LIBRARY</div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="books.php">Browse Books</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<section class="hero">
    <h1>My Book Collection</h1>
    <p>Keep track of your borrowed books and reading journey.</p>
</section>

<div class="container">

    <div class="summary">

        <div class="summary-card">
            <h3>Total Borrow Records</h3>
            <p><?php echo $totalBooks; ?></p>
        </div>

        <div class="summary-card">
            <h3>Currently Borrowed</h3>
            <p><?php echo $activeBooks; ?></p>
        </div>

        <div class="summary-card">
            <h3>Returned Books</h3>
            <p><?php echo $returnedBooks; ?></p>
        </div>

    </div>

    <h2 class="section-title">Your Books</h2>

    <input
        type="text"
        class="search-box"
        id="bookSearch"
        placeholder="🔍 Search by book title or author..."
        onkeyup="searchBooks()"
    >

    <?php if ($totalBooks > 0): ?>

    <div class="book-grid" id="bookGrid">

        <?php foreach ($borrowedBooks as $book): ?>

        <?php
            $title = $book['title'];
            $author = $book['author'];

            $coverUrl = "https://covers.openlibrary.org/b/title/"
                . rawurlencode($title) . "-L.jpg?default=false";
        ?>

        <div class="book-card">

            <div class="book-cover">

                <img
                    src="<?php echo htmlspecialchars($coverUrl); ?>"
                    alt="Book cover"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >

                <div class="book-placeholder" style="display:none;">
                    📖
                </div>

            </div>

            <div class="book-info">

                <h3>
                    <?php echo htmlspecialchars($title); ?>
                </h3>

                <p class="author">
                    By <?php echo htmlspecialchars($author); ?>
                </p>

                <p class="book-date">
                    <strong>Borrow Date:</strong>
                    <?php echo htmlspecialchars($book['borrow_date'] ?? '-'); ?>
                </p>

                <p class="book-date">
                    <strong>Return Date:</strong>
                    <?php echo htmlspecialchars($book['return_date'] ?? '-'); ?>
                </p>

                <?php if (strtolower($book['status']) === 'borrowed'): ?>

                    <span class="status borrowed">● Borrowed</span>

                    <form method="POST"
                          action="return.php"
                          onsubmit="return confirm('Are you sure you want to return this book?');">

                        <input
                            type="hidden"
                            name="borrow_id"
                            value="<?php echo (int)$book['borrow_id']; ?>"
                        >

                        <button type="submit" class="return-btn">
                            Return Book
                        </button>

                    </form>

                <?php else: ?>

                    <span class="status returned">● Returned</span>

                    <p class="returned-message">
                        ✓ Successfully returned
                    </p>

                <?php endif; ?>

            </div>
        </div>

        <?php endforeach; ?>

    </div>

    <?php else: ?>

    <div class="empty-state">
        <div class="icon">📚</div>

        <h2>No Borrowed Books Yet</h2>

        <p>Your reading journey starts here. Explore our book collection!</p>

        <a href="books.php" class="browse-btn">
            Browse Books
        </a>
    </div>

    <?php endif; ?>

</div>

<footer>
    © <?php echo date("Y"); ?> Online Library Management System.
    All Rights Reserved.
</footer>

<script>
function searchBooks() {
    let input = document.getElementById("bookSearch");
    let filter = input.value.toLowerCase();

    let cards = document.querySelectorAll(".book-card");

    cards.forEach(function(card) {
        let text = card.innerText.toLowerCase();

        card.style.display = text.includes(filter) ? "" : "none";
    });
}
</script>

</body>
</html>


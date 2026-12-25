<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}

require '/var/www/library-config/db.php';

$studentId = (int) $_SESSION['student_id'];

if (empty($_SESSION['books_csrf_token'])) {
    $_SESSION['books_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['books_csrf_token'];

$requestMessage = '';
$requestMessageType = 'success';

// Handle a student's request to borrow a physical library book.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_book_id'])) {
    $postedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $postedToken)) {
        $requestMessage = 'Security check failed. Please refresh the page and try again.';
        $requestMessageType = 'error';
    } else {
        $requestedBookId = filter_input(INPUT_POST, 'request_book_id', FILTER_VALIDATE_INT);

        if (!$requestedBookId || $requestedBookId < 1) {
            $requestMessage = 'Invalid book selection.';
            $requestMessageType = 'error';
        } else {
            $bookStmt = $conn->prepare('SELECT available_copies FROM books WHERE book_id = ?');
            $bookStmt->bind_param('i', $requestedBookId);
            $bookStmt->execute();
            $bookResult = $bookStmt->get_result();
            $bookData = $bookResult->fetch_assoc();
            $bookStmt->close();

            if (!$bookData) {
                $requestMessage = 'Book not found.';
                $requestMessageType = 'error';
            } elseif ((int)$bookData['available_copies'] < 1) {
                $requestMessage = 'This book is currently unavailable.';
                $requestMessageType = 'error';
            } else {
                $activeStmt = $conn->prepare(
                    "SELECT request_id FROM book_requests
                     WHERE student_id = ? AND book_id = ?
                     AND status IN ('Pending', 'Approved', 'Return Requested')
                     LIMIT 1"
                );
                $activeStmt->bind_param('ii', $studentId, $requestedBookId);
                $activeStmt->execute();
                $activeResult = $activeStmt->get_result();
                $alreadyActive = $activeResult->num_rows > 0;
                $activeStmt->close();

                if ($alreadyActive) {
                    $requestMessage = 'You already have an active request for this book.';
                    $requestMessageType = 'error';
                } else {
                    $insertStmt = $conn->prepare(
                        "INSERT INTO book_requests (student_id, book_id, status)
                         VALUES (?, ?, 'Pending')"
                    );
                    $insertStmt->bind_param('ii', $studentId, $requestedBookId);

                    if ($insertStmt->execute()) {
                        $requestMessage = 'Your book request was sent to the librarian. Status: Pending.';
                    } else {
                        $requestMessage = 'Could not submit the request. Please try again.';
                        $requestMessageType = 'error';
                    }
                    $insertStmt->close();
                }
            }
        }
    }
}

// Load this student's active requests so duplicate requests are not offered.
$activeRequests = [];
$activeRequestStmt = $conn->prepare(
    "SELECT book_id, status FROM book_requests
     WHERE student_id = ?
     AND status IN ('Pending', 'Approved', 'Return Requested')
     ORDER BY request_date DESC"
);
$activeRequestStmt->bind_param('i', $studentId);
$activeRequestStmt->execute();
$activeRequestResult = $activeRequestStmt->get_result();
while ($activeRequest = $activeRequestResult->fetch_assoc()) {
    if (!isset($activeRequests[(int)$activeRequest['book_id']])) {
        $activeRequests[(int)$activeRequest['book_id']] = $activeRequest['status'];
    }
}
$activeRequestStmt->close();

$result = $conn->query("SELECT * FROM books");

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$categories = array_unique(array_filter(array_column($books, 'category')));
sort($categories);

// Special ISBN book covers
$specialCovers = [
    "Harry Potter and the Philosophers Stone" => "9780747532699",
    "Harry Potter and the Philosopher's Stone" => "9780747532699"
];

function getBookCover($title, $specialCovers) {
    if (isset($specialCovers[$title])) {
        return "https://covers.openlibrary.org/b/isbn/"
             . $specialCovers[$title] . "-L.jpg?default=false";
    }

    return "https://covers.openlibrary.org/b/title/"
         . rawurlencode($title) . "-L.jpg?default=false";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Our Collection | The Literary Haven</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --burgundy: #702C42;
    --dark-burgundy: #4E1E31;
    --gold: #D4AE78;
    --cream: #FFF9F1;
    --text: #3D292D;
    --muted: #927C76;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
    min-height: 100vh;

    background-image:
        linear-gradient(
            rgba(35, 18, 17, 0.28),
            rgba(35, 18, 17, 0.30)
        ),
        url("https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2200&q=85");

    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    background-repeat: no-repeat;
}

/* NAVBAR */

.navbar {
    background: rgba(78, 30, 49, 0.97);
    padding: 19px 8%;

    display: flex;
    justify-content: space-between;
    align-items: center;

    flex-wrap: wrap;
    gap: 15px;

    position: relative;
    z-index: 5;

    box-shadow: 0 4px 18px rgba(0,0,0,0.15);
}

.brand {
    color: white;
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
}

.brand span {
    color: var(--gold);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 28px;
    flex-wrap: wrap;
}

.nav-links a {
    color: #FFF9F1;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.nav-links a:hover {
    color: var(--gold);
}

/* HERO */

.hero {
    text-align: center;
    padding: 65px 20px 75px;
    color: white;

    background: linear-gradient(
        rgba(49, 20, 30, 0.48),
        rgba(49, 20, 30, 0.35)
    );
}

.hero-label {
    color: #F0C982;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 5px;
    text-transform: uppercase;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(36px, 5vw, 58px);
    margin: 20px 0 15px;
    line-height: 1.2;
    text-shadow: 0 3px 15px rgba(0,0,0,.35);
}

.hero h1 em {
    color: #F0C982;
}

.hero p {
    color: #FFF8F0;
    font-size: 15px;
    line-height: 1.9;
    max-width: 650px;
    margin: auto;
}

.hero-decoration {
    color: var(--gold);
    font-size: 28px;
    margin-top: 20px;
}

/* COLLECTION PANEL */

.container {
    max-width: 1250px;
    margin: 0 auto 55px;
    padding: 35px;

    background: rgba(255, 249, 241, 0.93);

    border: 1px solid rgba(255,255,255,.65);
    border-radius: 23px;

    box-shadow: 0 18px 55px rgba(0,0,0,.23);

    backdrop-filter: blur(12px);
}

/* SECTION HEADING */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 28px;
}

.section-heading h2 {
    color: var(--burgundy);
    font-family: 'Playfair Display', serif;
    font-size: 35px;
}

.section-heading p {
    color: #806B62;
    font-size: 14px;
    margin-top: 8px;
}

.book-count {
    background: #F3E0CB;
    color: var(--burgundy);
    border: 1px solid #E8C9A8;

    padding: 13px 19px;
    border-radius: 30px;

    font-size: 12px;
    font-weight: 700;
}

/* SEARCH AND FILTER */

.filters {
    display: flex;
    gap: 14px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.search-box,
.category-select {
    padding: 15px 18px;

    border: 1px solid #DDC5B2;
    border-radius: 12px;

    background: rgba(255,255,255,.90);
    color: var(--text);

    font-family: inherit;
    font-size: 13px;

    outline: none;
    transition: .3s;
}

.search-box {
    flex: 1;
    min-width: 220px;
}

.category-select {
    min-width: 200px;
}

.search-box:focus,
.category-select:focus {
    border-color: var(--burgundy);
    box-shadow: 0 0 0 3px rgba(112,44,66,.10);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

/* BOOK CARD */

.book-card {
    background: rgba(255,252,247,.96);

    border: 1px solid #E8D5C4;
    border-radius: 18px;

    padding: 16px;
    min-width: 0;

    transition: .35s;
    box-shadow: 0 5px 15px rgba(75, 35, 35, .05);
}

.book-card:hover {
    transform: translateY(-8px);
    border-color: var(--gold);
    box-shadow: 0 16px 30px rgba(75, 35, 35, .15);
}

/* BOOK IMAGE */

.book-cover {
    height: 260px;
    width: 100%;

    background: linear-gradient(145deg, #EBD9C5, #F8EEE2);

    border-radius: 12px;
    overflow: hidden;

    display: flex;
    justify-content: center;
    align-items: center;

    margin-bottom: 16px;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 6px;
    transition: transform .4s;
}

.book-card:hover .book-cover img {
    transform: scale(1.04);
}

.cover-fallback {
    text-align: center;
    color: var(--burgundy);
    font-size: 48px;
    padding: 12px;
}

.cover-fallback small {
    display: block;
    font-family: 'Playfair Display', serif;
    font-size: 13px;
    margin-top: 10px;
}

/* BOOK DETAILS */

.category {
    display: inline-block;

    color: var(--burgundy);
    background: #F5E1DD;

    padding: 6px 12px;
    border-radius: 25px;

    font-size: 10px;
    font-weight: 700;
    margin-bottom: 11px;
}

.book-card h3 {
    color: var(--burgundy);
    font-family: 'Playfair Display', serif;
    font-size: 19px;
    line-height: 1.4;
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}

.author {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 17px;
    min-height: 18px;
}

.book-info {
    border-top: 1px solid #EDE0D5;
    padding-top: 13px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.book-id {
    color: #927C76;
    font-size: 11px;
}

.stock {
    color: #28653C;
    background: #E2F0E3;

    padding: 7px 10px;
    border-radius: 25px;

    font-size: 10px;
    font-weight: 700;
}

.stock.unavailable {
    color: #983D47;
    background: #F8E1E2;
}

/* READ NOW BUTTON */

.read-book-btn {
    display: block;
    width: 100%;
    margin-top: 18px;
    padding: 12px 16px;
    background: var(--burgundy);
    color: #fff;
    text-align: center;
    text-decoration: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.read-book-btn:hover {
    background: var(--dark-burgundy);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 7px 15px rgba(78, 30, 49, .18);
}

/* REQUEST MESSAGE AND LIBRARY LOCATION */

.request-alert {
    margin: 0 0 22px;
    padding: 13px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}
.request-alert.success {
    color: #245B37;
    background: #E5F3E7;
    border: 1px solid #B9DDBF;
}
.request-alert.error {
    color: #8A2634;
    background: #FBE8E9;
    border: 1px solid #EBC2C6;
}
.book-location {
    margin-top: 12px;
    padding: 10px;
    background: #F8F0E7;
    border: 1px solid #EAD8C6;
    border-radius: 9px;
    color: #65434A;
    font-size: 11px;
    line-height: 1.6;
}
.book-location strong {
    color: var(--burgundy);
}
.request-book-form {
    margin-top: 9px;
}
.request-book-btn {
    width: 100%;
    border: 0;
    padding: 12px 14px;
    border-radius: 9px;
    background: #D4AE78;
    color: #4E1E31;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .3s;
}
.request-book-btn:hover {
    background: #C79A5D;
    transform: translateY(-2px);
}
.request-book-btn:disabled {
    background: #E8DED4;
    color: #806B62;
    cursor: not-allowed;
    transform: none;
}
.request-status {
    margin-top: 9px;
    padding: 10px;
    border-radius: 9px;
    background: #F3E8D9;
    color: #702C42;
    text-align: center;
    font-size: 12px;
    font-weight: 700;
}

/* EMPTY MESSAGE */

.empty-message {
    text-align: center;
    padding: 55px 15px;

    color: var(--muted);
    background: white;

    border-radius: 15px;
    grid-column: 1 / -1;
}

.empty-message h3 {
    font-family: 'Playfair Display', serif;
    color: var(--burgundy);
    font-size: 25px;
    margin-bottom: 10px;
}

/* BACK BUTTON */

.back-btn {
    display: inline-block;

    margin-top: 30px;
    padding: 14px 24px;

    background: var(--burgundy);
    color: white;

    text-decoration: none;
    border-radius: 9px;

    font-size: 13px;
    font-weight: 700;

    transition: .3s;
}

.back-btn:hover {
    background: var(--dark-burgundy);
    transform: translateY(-2px);
}

/* FOOTER */

.footer {
    background: rgba(65, 24, 39, .97);
    color: #EADADA;

    text-align: center;
    padding: 27px 15px;

    font-size: 12px;
}

.footer strong {
    color: var(--gold);
    font-family: 'Playfair Display', serif;
    font-size: 17px;
}

/* TABLET */

@media(max-width: 1000px) {
    .book-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .container {
        margin-left: 20px;
        margin-right: 20px;
        padding: 25px;
    }
}

/* MOBILE */

@media(max-width: 650px) {

    body {
        background-attachment: scroll;
    }

    .navbar {
        padding: 17px 6%;
    }

    .brand {
        font-size: 22px;
    }

    .nav-links {
        gap: 16px;
    }

    .hero {
        padding: 55px 18px;
    }

    .hero-label {
        letter-spacing: 3px;
        font-size: 10px;
    }

    .hero p {
        font-size: 13px;
    }

    .container {
        margin: 0 10px 35px;
        padding: 19px 13px;
        border-radius: 15px;
    }

    .section-heading h2 {
        font-size: 27px;
    }

    .section-heading p {
        font-size: 12px;
    }

    .book-count {
        font-size: 10px;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .book-card {
        padding: 10px;
    }

    .book-cover {
        height: 190px;
    }

    .book-card h3 {
        font-size: 16px;
    }

    .author {
        font-size: 11px;
    }

    .stock {
        font-size: 9px;
        padding: 6px 8px;
    }

    .book-id {
        font-size: 10px;
    }
}

@media(max-width: 360px) {
    .book-grid {
        grid-template-columns: 1fr;
    }

    .book-cover {
        height: 250px;
    }
}

</style>
</head>

<body>

<!-- NAVIGATION -->

<nav class="navbar">

    <div class="brand">
        The Literary <span>Haven.</span>
    </div>

    <div class="nav-links">
        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="my-books.php">▣ My Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>

</nav>

<!-- HERO SECTION -->

<section class="hero">

    <div class="hero-label">
        A World Between Pages
    </div>

    <h1>
        Discover Your Next<br>
        <em>Favourite Story</em>
    </h1>

    <p>
        Explore a carefully curated collection of stories,
        knowledge and inspiration.<br>
        Your next adventure begins here.
    </p>

    <div class="hero-decoration">
        ───── ♡ ─────
    </div>

</section>

<!-- BOOK COLLECTION -->

<main class="container">

    <?php if ($requestMessage !== '') { ?>
        <div class="request-alert <?php echo htmlspecialchars($requestMessageType); ?>">
            <?php echo htmlspecialchars($requestMessage); ?>
        </div>
    <?php } ?>

    <div class="section-heading">

        <div>
            <h2>Our Book Collection</h2>

            <p>
                Find a book, follow your curiosity
                and let every page inspire you.
            </p>
        </div>

        <div class="book-count">
            📚 <?php echo count($books); ?> BOOKS IN COLLECTION
        </div>

    </div>

    <!-- SEARCH AND CATEGORY FILTER -->

    <div class="filters">

        <input
            type="text"
            id="searchInput"
            class="search-box"
            placeholder="⌕  Search by book title or author..."
        >

        <select id="categoryFilter" class="category-select">

            <option value="">All Categories</option>

            <?php foreach ($categories as $category) { ?>

                <option value="<?php echo htmlspecialchars($category, ENT_QUOTES); ?>">
                    <?php echo htmlspecialchars($category); ?>
                </option>

            <?php } ?>

        </select>

    </div>

    <!-- BOOK CARDS -->

    <div class="book-grid" id="bookGrid">

        <?php foreach ($books as $row) {

            $available = (int)$row['available_copies'];
            $title = $row['title'];

            $coverUrl = getBookCover($title, $specialCovers);
        ?>

        <article
            class="book-card"

            data-title="<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>"

            data-author="<?php echo htmlspecialchars($row['author'], ENT_QUOTES); ?>"

            data-category="<?php echo htmlspecialchars($row['category'], ENT_QUOTES); ?>"
        >

            <!-- BOOK COVER -->

            <div class="book-cover">

                <img
                    src="<?php echo htmlspecialchars($coverUrl, ENT_QUOTES); ?>"

                    alt="<?php echo htmlspecialchars($title, ENT_QUOTES); ?> book cover"

                    loading="lazy"

                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >

                <div class="cover-fallback" style="display:none;">
                    📖

                    <small>
                        <?php echo htmlspecialchars($title); ?>
                    </small>
                </div>

            </div>

            <!-- CATEGORY -->

            <span class="category">
                <?php echo htmlspecialchars($row['category']); ?>
            </span>

            <!-- TITLE -->

            <h3>
                <?php echo htmlspecialchars($row['title']); ?>
            </h3>

            <!-- AUTHOR -->

            <p class="author">
                By <?php echo htmlspecialchars($row['author']); ?>
            </p>

            <!-- AVAILABILITY -->

            <div class="book-info">

                <span class="book-id">
                    Book #<?php echo htmlspecialchars($row['book_id']); ?>
                </span>

                <?php if ($available > 0) { ?>

                    <span class="stock">
                        <?php echo $available; ?> Available
                    </span>

                <?php } else { ?>

                    <span class="stock unavailable">
                        Unavailable
                    </span>

                <?php } ?>

            </div>

            <!-- PHYSICAL LIBRARY LOCATION -->
            <?php
                $locationParts = [];
                if (!empty($row['block_name'])) $locationParts[] = 'Block ' . $row['block_name'];
                if (!empty($row['floor_number'])) $locationParts[] = 'Floor ' . $row['floor_number'];
                if (!empty($row['section_name'])) $locationParts[] = 'Section ' . $row['section_name'];
                if (!empty($row['shelf_number'])) $locationParts[] = 'Shelf ' . $row['shelf_number'];
                if (!empty($row['rack_number'])) $locationParts[] = 'Rack ' . $row['rack_number'];
            ?>
            <div class="book-location">
                <strong>📍 Library Location</strong><br>
                <?php
                    echo $locationParts
                        ? htmlspecialchars(implode(' · ', $locationParts))
                        : 'Location not assigned yet';
                ?>
            </div>

            <!-- REQUEST TO BORROW -->
            <?php if (isset($activeRequests[(int)$row['book_id']])) { ?>
                <div class="request-status">
                    Request Status: <?php echo htmlspecialchars($activeRequests[(int)$row['book_id']]); ?>
                </div>
            <?php } elseif ($available > 0) { ?>
                <form method="POST" class="request-book-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">
                    <input type="hidden" name="request_book_id" value="<?php echo (int)$row['book_id']; ?>">
                    <button type="submit" class="request-book-btn">📚 Request to Borrow</button>
                </form>
            <?php } else { ?>
                <div class="request-status">Currently Unavailable</div>
            <?php } ?>

            <!-- READ NOW BUTTON -->

            <a href="read-book.php?book_id=<?php echo (int)$row['book_id']; ?>" class="read-book-btn">
                📖 Read Now
            </a>

        </article>

        <?php } ?>

        <!-- NO RESULTS -->

        <div class="empty-message" id="emptyMessage" style="display:none;">

            <h3>No Books Found</h3>

            <p>
                Try another book title, author or category.
            </p>

        </div>

    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</main>

<!-- FOOTER -->

<footer class="footer">

    <strong>The Literary Haven.</strong>

    <p style="margin-top:9px;">
        © 2026 The Literary Haven.
        Every book opens a new world.
    </p>

</footer>

<!-- SEARCH SCRIPT -->

<script>

const searchInput = document.getElementById('searchInput');

const categoryFilter = document.getElementById('categoryFilter');

const cards = document.querySelectorAll('.book-card');

const emptyMessage = document.getElementById('emptyMessage');

function filterBooks() {

    const search = searchInput.value.toLowerCase().trim();

    const category = categoryFilter.value.toLowerCase();

    let visibleCount = 0;

    cards.forEach(card => {

        const title = card.dataset.title.toLowerCase();

        const author = card.dataset.author.toLowerCase();

        const cardCategory = card.dataset.category.toLowerCase();

        const matchesSearch =
            title.includes(search) || author.includes(search);

        const matchesCategory =
            !category || cardCategory === category;

        const show = matchesSearch && matchesCategory;

        card.style.display = show ? 'block' : 'none';

        if (show) {
            visibleCount++;
        }

    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';

}

searchInput.addEventListener('input', filterBooks);

categoryFilter.addEventListener('change', filterBooks);

</script>

</body>
</html>

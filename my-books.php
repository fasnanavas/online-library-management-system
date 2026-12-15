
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

foreach ($borrowedBooks as $book) {
    if ($book['status'] == 'Borrowed') {
        $activeBooks++;
    }
}

$specialCovers = [
    "Harry Potter and the Philosophers Stone" => "9780747532699",
    "Harry Potter and the Philosopher's Stone" => "9780747532699"
];

function getBorrowedBookCover($title, $specialCovers) {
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

<title>My Books | The Literary Haven</title>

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

    box-shadow: 0 4px 18px rgba(0,0,0,.15);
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
    gap: 25px;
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
    padding: 65px 20px 70px;

    background: linear-gradient(
        rgba(49, 20, 30, .48),
        rgba(49, 20, 30, .35)
    );

    color: white;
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
    font-size: clamp(36px, 5vw, 55px);
    margin: 20px 0 14px;
}

.hero h1 em {
    color: #F0C982;
}

.hero p {
    color: #FFF8F0;
    font-size: 14px;
    line-height: 1.9;
}

.hero-decoration {
    color: var(--gold);
    font-size: 25px;
    margin-top: 18px;
}

/* MAIN PANEL */

.container {
    max-width: 1200px;
    margin: 0 auto 55px;
    padding: 35px;

    background: rgba(255, 249, 241, .94);

    border: 1px solid rgba(255,255,255,.65);
    border-radius: 22px;

    box-shadow: 0 18px 55px rgba(0,0,0,.23);
    backdrop-filter: blur(12px);
}

/* HEADING */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 28px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    color: var(--burgundy);
    font-size: 33px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

/* SUMMARY */

.summary {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.summary-card {
    flex: 1;
    min-width: 160px;

    background: #F5E7D8;
    border: 1px solid #E8D2BA;
    border-radius: 13px;

    padding: 19px;
}

.summary-card span {
    display: block;
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 8px;
}

.summary-card h3 {
    font-family: 'Playfair Display', serif;
    color: var(--burgundy);
    font-size: 29px;
}

/* SEARCH */

.search-box {
    width: 100%;
    padding: 15px 18px;

    border: 1px solid #DDC5B2;
    border-radius: 11px;

    background: white;
    color: var(--text);

    font-family: inherit;
    font-size: 13px;
    outline: none;

    margin-bottom: 28px;
}

.search-box:focus {
    border-color: var(--burgundy);
    box-shadow: 0 0 0 3px rgba(112,44,66,.10);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
}

/* BOOK CARD */

.book-card {
    background: rgba(255,252,247,.97);
    border: 1px solid #E8D5C4;
    border-radius: 17px;

    padding: 16px;
    min-width: 0;

    transition: .3s;
}

.book-card:hover {
    transform: translateY(-7px);
    border-color: var(--gold);
    box-shadow: 0 15px 30px rgba(75,35,35,.13);
}

/* BOOK COVER */

.book-cover {
    height: 250px;
    width: 100%;

    background: linear-gradient(145deg, #EBD9C5, #F8EEE2);

    border-radius: 11px;
    overflow: hidden;

    display: flex;
    justify-content: center;
    align-items: center;

    margin-bottom: 17px;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 6px;
    transition: .4s;
}

.book-card:hover .book-cover img {
    transform: scale(1.04);
}

.cover-fallback {
    text-align: center;
    font-size: 45px;
    color: var(--burgundy);
    padding: 12px;
}

.cover-fallback small {
    display: block;
    font-family: 'Playfair Display', serif;
    font-size: 13px;
    margin-top: 10px;
}

/* BOOK DETAILS */

.book-card h3 {
    font-family: 'Playfair Display', serif;
    color: var(--burgundy);
    font-size: 20px;
    line-height: 1.4;
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}

.author {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 15px;
}

.date-info {
    background: #F8EFE6;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 14px;
}

.date-info p {
    color: #806B62;
    font-size: 11px;
    margin: 5px 0;
}

.date-info strong {
    color: var(--burgundy);
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 25px;
    font-size: 10px;
    font-weight: 700;
}

.status.borrowed {
    color: #28653C;
    background: #E2F0E3;
}

.status.returned {
    color: #983D47;
    background: #F8E1E2;
}

/* RETURN BUTTON */

.return-form {
    margin-top: 15px;
}

.return-btn {
    width: 100%;
    padding: 13px;

    border: none;
    border-radius: 9px;

    background: var(--burgundy);
    color: white;

    font-family: inherit;
    font-size: 12px;
    font-weight: 700;

    cursor: pointer;
    transition: .3s;
}

.return-btn:hover {
    background: var(--dark-burgundy);
    transform: translateY(-2px);
}

.returned-label {
    display: block;
    text-align: center;
    margin-top: 15px;
    padding: 12px;

    background: #F4E7E4;
    color: #983D47;

    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
}

/* EMPTY STATE */

.empty-message {
    text-align: center;
    padding: 60px 15px;

    background: white;
    border-radius: 15px;

    grid-column: 1 / -1;
}

.empty-message h3 {
    color: var(--burgundy);
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    margin: 15px 0;
}

.empty-message p {
    color: var(--muted);
    font-size: 13px;
}

.empty-icon {
    font-size: 48px;
}

/* BUTTONS */

.actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 35px;
}

.action-btn {
    display: inline-block;
    padding: 13px 22px;

    background: var(--burgundy);
    color: white;

    text-decoration: none;
    border-radius: 9px;

    font-size: 12px;
    font-weight: 700;
    transition: .3s;
}

.action-btn:hover {
    background: var(--dark-burgundy);
    transform: translateY(-2px);
}

.action-btn.secondary {
    background: #EBDCCB;
    color: var(--burgundy);
}

/* FOOTER */

.footer {
    background: rgba(65,24,39,.97);
    color: #EADADA;
    text-align: center;
    padding: 28px 15px;
    font-size: 12px;
}

.footer strong {
    color: var(--gold);
    font-family: 'Playfair Display', serif;
    font-size: 17px;
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {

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
        gap: 15px;
    }

    .hero {
        padding: 50px 15px;
    }

    .hero-label {
        font-size: 10px;
        letter-spacing: 3px;
    }

    .container {
        margin: 0 10px 35px;
        padding: 18px 13px;
        border-radius: 15px;
    }

    .section-heading h2 {
        font-size: 27px;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .book-card {
        padding: 10px;
    }

    .book-cover {
        height: 185px;
    }

    .book-card h3 {
        font-size: 16px;
    }

    .summary-card {
        min-width: 130px;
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

<!-- NAVBAR -->

<nav class="navbar">

    <div class="brand">
        The Literary <span>Haven.</span>
    </div>

    <div class="nav-links">
        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="books.php">📚 Explore Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>

</nav>

<!-- HERO -->

<section class="hero">

    <div class="hero-label">
        Your Personal Reading Corner
    </div>

    <h1>
        My <em>Book Collection</em>
    </h1>

    <p>
        Every book you borrow is a new journey.
        Keep track of your reading adventures here.
    </p>

    <div class="hero-decoration">
        ───── ♡ ─────
    </div>

</section>

<!-- MAIN CONTENT -->

<main class="container">

    <div class="section-heading">

        <div>
            <h2>My Borrowed Books</h2>

            <p>
                Your reading history and currently borrowed books.
            </p>
        </div>

    </div>

    <!-- SUMMARY -->

    <div class="summary">

        <div class="summary-card">
            <span>📚 Total Borrow Records</span>
            <h3><?php echo $totalBooks; ?></h3>
        </div>

        <div class="summary-card">
            <span>📖 Currently Borrowed</span>
            <h3><?php echo $activeBooks; ?></h3>
        </div>

        <div class="summary-card">
            <span>✓ Returned Books</span>
            <h3><?php echo $totalBooks - $activeBooks; ?></h3>
        </div>

    </div>

    <!-- SEARCH -->

    <input
        type="text"
        id="searchInput"
        class="search-box"
        placeholder="⌕ Search your borrowed books by title or author..."
    >

    <!-- BOOK CARDS -->

    <div class="book-grid" id="bookGrid">

        <?php foreach ($borrowedBooks as $row) {

            $title = $row['title'];
            $coverUrl = getBorrowedBookCover($title, $specialCovers);

            $isBorrowed = ($row['status'] == 'Borrowed');

        ?>

        <article
            class="book-card"
            data-title="<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>"
            data-author="<?php echo htmlspecialchars($row['author'], ENT_QUOTES); ?>"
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
                    <small><?php echo htmlspecialchars($title); ?></small>
                </div>

            </div>

            <!-- BOOK TITLE -->

            <h3>
                <?php echo htmlspecialchars($row['title']); ?>
            </h3>

            <p class="author">
                By <?php echo htmlspecialchars($row['author']); ?>
            </p>

            <!-- BORROW DATES -->

            <div class="date-info">

                <p>
                    Borrow Date:
                    <strong>
                        <?php echo htmlspecialchars($row['borrow_date']); ?>
                    </strong>
                </p>

                <p>
                    Return Date:
                    <strong>
                        <?php
                        echo $row['return_date']
                            ? htmlspecialchars($row['return_date'])
                            : 'Not returned yet';
                        ?>
                    </strong>
                </p>

            </div>

            <!-- STATUS -->

            <?php if ($isBorrowed) { ?>

                <span class="status borrowed">
                    ● Currently Borrowed
                </span>

                <form
                    method="POST"
                    action="return.php"
                    class="return-form"
                    onsubmit="return confirm('Are you sure you want to return this book?');"
                >

                    <input
                        type="hidden"
                        name="borrow_id"
                        value="<?php echo (int)$row['borrow_id']; ?>"
                    >

                    <button type="submit" class="return-btn">
                        ↩ Return Book
                    </button>

                </form>

            <?php } else { ?>

                <span class="status returned">
                    ✓ Successfully Returned
                </span>

                <span class="returned-label">
                    This book has been returned.
                </span>

            <?php } ?>

        </article>

        <?php } ?>

        <!-- EMPTY MESSAGE -->

        <div
            class="empty-message"
            id="emptyMessage"
            style="<?php echo $totalBooks === 0 ? 'display:block;' : 'display:none;'; ?>"
        >

            <div class="empty-icon">📚</div>

            <h3>
                <?php echo $totalBooks === 0 ? 'Your Reading Journey Starts Here!' : 'No Books Found'; ?>
            </h3>

            <p>
                <?php echo $totalBooks === 0
                    ? 'You have not borrowed any books yet. Explore our collection and find your next favourite story.'
                    : 'Try another book title or author.'; ?>
            </p>

            <?php if ($totalBooks === 0) { ?>
                <a href="books.php" class="action-btn" style="margin-top:20px;">
                    Explore Books
                </a>
            <?php } ?>

        </div>

    </div>

    <!-- NAVIGATION BUTTONS -->

    <div class="actions">

        <a href="dashboard.php" class="action-btn">
            ← Back to Dashboard
        </a>

        <a href="books.php" class="action-btn secondary">
            📚 Explore More Books
        </a>

    </div>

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

const cards = document.querySelectorAll('.book-card');

const emptyMessage = document.getElementById('emptyMessage');

searchInput.addEventListener('input', function() {

    const search = this.value.toLowerCase().trim();

    let visibleCount = 0;

    cards.forEach(card => {

        const title = card.dataset.title.toLowerCase();

        const author = card.dataset.author.toLowerCase();

        const show =
            title.includes(search) || author.includes(search);

        card.style.display = show ? 'block' : 'none';

        if (show) {
            visibleCount++;
        }

    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';

});

</script>

</body>
</html>


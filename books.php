
<?php
require '/var/www/library-config/db.php';

$result = $conn->query("SELECT * FROM books");

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$categories = array_unique(array_filter(array_column($books, 'category')));
sort($categories);

$specialCovers = [
    "Harry Potter and the Philosophers Stone" => "9780747532699",
    "Harry Potter and the Philosopher's Stone" => "9780747532699"
];

function getBookCover($title, $specialCovers) {
    if (isset($specialCovers[$title])) {
        return "https://covers.openlibrary.org/b/isbn/"
             . $specialCovers[$title] . "-L.jpg";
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
    --cream: #F7F0E5;
    --white: #FFFCF7;
    --brown: #49382E;
    --dark-brown: #30241F;
    --gold: #B8915E;
    --burgundy: #702C42;
    --muted: #89796F;
}

/* MAIN BACKGROUND */

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--brown);
    background:
        linear-gradient(
            rgba(248, 241, 230, 0.91),
            rgba(248, 241, 230, 0.95)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85')
        center center / cover fixed;
    min-height: 100vh;
}

/* NAVIGATION */

.navbar {
    background: rgba(255, 252, 247, 0.96);
    backdrop-filter: blur(12px);
    padding: 20px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid #E8DCCB;
    box-shadow: 0 3px 15px rgba(60, 40, 25, 0.05);
}

.brand {
    color: var(--brown);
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
    color: var(--brown);
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.nav-links a:hover {
    color: var(--burgundy);
}

/* HERO SECTION WITH LIBRARY PHOTO */

.hero {
    position: relative;
    overflow: hidden;
    text-align: center;
    padding: 115px 20px;
    background:
        linear-gradient(
            rgba(37, 29, 23, 0.52),
            rgba(37, 29, 23, 0.67)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85')
        center center / cover no-repeat;
    color: white;
}

.hero-content {
    max-width: 780px;
    margin: auto;
}

.hero-label {
    color: #F2D5A5;
    text-transform: uppercase;
    letter-spacing: 5px;
    font-size: 11px;
    font-weight: 700;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(38px, 6vw, 64px);
    line-height: 1.2;
    margin: 23px 0 18px;
}

.hero h1 em {
    color: #F2D5A5;
}

.hero p {
    color: #F5EEE6;
    line-height: 1.9;
    font-size: 15px;
}

.hero-line {
    height: 2px;
    width: 65px;
    background: #D9B77E;
    margin: 28px auto 0;
}

/* MAIN CONTAINER */

.container {
    max-width: 1250px;
    margin: 65px auto;
    padding: 0 35px;
}

/* SECTION HEADING */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.section-heading h2 {
    color: var(--brown);
    font-family: 'Playfair Display', serif;
    font-size: 35px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.book-count {
    background: #EFE2D0;
    border: 1px solid #E1CEB5;
    padding: 12px 19px;
    border-radius: 30px;
    color: var(--brown);
    font-weight: 700;
    font-size: 12px;
}

/* SEARCH AND FILTER */

.filters {
    display: flex;
    gap: 14px;
    margin-bottom: 35px;
    flex-wrap: wrap;
}

.search-box,
.category-select {
    padding: 16px 19px;
    border: 1px solid #E4D8C9;
    border-radius: 12px;
    background: #FFFCF7;
    color: var(--brown);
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
    min-width: 190px;
}

.search-box:focus,
.category-select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(184, 145, 94, .13);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 25px;
}

/* BOOK CARD */

.book-card {
    background: rgba(255, 252, 247, 0.97);
    border: 1px solid #E9DDCE;
    border-radius: 17px;
    padding: 17px;
    transition: .35s;
    min-width: 0;
    box-shadow: 0 5px 18px rgba(60, 40, 25, 0.05);
}

.book-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 18px 35px rgba(60, 40, 25, 0.13);
    border-color: var(--gold);
}

/* BOOK COVER */

.book-cover {
    height: 285px;
    border-radius: 12px;
    background: linear-gradient(145deg, #EAD9C4, #F8EEE1);
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    margin-bottom: 19px;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 7px;
    transition: transform .4s;
}

.book-card:hover .book-cover img {
    transform: scale(1.04);
}

.cover-fallback {
    text-align: center;
    color: var(--brown);
    font-size: 50px;
}

.cover-fallback small {
    display: block;
    font-family: 'Playfair Display', serif;
    font-size: 14px;
    padding: 10px;
}

/* CATEGORY */

.category {
    display: inline-block;
    color: var(--burgundy);
    background: #F2E7E5;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 13px;
}

/* BOOK DETAILS */

.book-card h3 {
    color: var(--brown);
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    line-height: 1.4;
    margin-bottom: 9px;
    overflow-wrap: anywhere;
}

.author {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 19px;
    min-height: 20px;
}

.book-info {
    border-top: 1px solid #EEE3D9;
    padding-top: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.book-id {
    color: var(--muted);
    font-size: 11px;
}

/* AVAILABILITY */

.stock {
    color: #39734D;
    background: #E5F1E7;
    padding: 7px 10px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
}

.stock.unavailable {
    color: #9A3545;
    background: #F8E4E5;
}

/* EMPTY MESSAGE */

.empty-message {
    text-align: center;
    padding: 60px 15px;
    color: var(--muted);
    background: #FFFCF7;
    border-radius: 15px;
    grid-column: 1 / -1;
}

/* BACK BUTTON */

.back-btn {
    display: inline-block;
    margin-top: 45px;
    padding: 14px 25px;
    background: var(--burgundy);
    color: white;
    text-decoration: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.back-btn:hover {
    background: #512031;
    transform: translateY(-2px);
}

/* FOOTER */

.footer {
    background: #EDE1D1;
    border-top: 1px solid #DFCFBB;
    color: var(--muted);
    text-align: center;
    padding: 32px 15px;
    margin-top: 70px;
    font-size: 12px;
}

.footer strong {
    color: var(--brown);
    font-family: 'Playfair Display', serif;
    font-size: 18px;
}

/* MOBILE RESPONSIVE */

@media(max-width: 650px) {

    .navbar {
        padding: 18px 6%;
    }

    .brand {
        font-size: 22px;
    }

    .nav-links {
        gap: 16px;
    }

    .hero {
        padding: 75px 20px;
    }

    .container {
        margin: 40px auto;
        padding: 0 16px;
    }

    .section-heading h2 {
        font-size: 27px;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 13px;
    }

    .book-card {
        padding: 11px;
    }

    .book-cover {
        height: 190px;
    }

    .book-card h3 {
        font-size: 17px;
    }

    .author {
        font-size: 11px;
    }
}

@media(max-width: 360px) {
    .book-grid {
        grid-template-columns: 1fr;
    }

    .book-cover {
        height: 260px;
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
        <a href="dashboard.php">Dashboard</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>

</nav>

<!-- HERO -->

<section class="hero">

    <div class="hero-content">

        <span class="hero-label">
            A World Between Pages
        </span>

        <h1>
            Discover Your Next <em>Favourite Story</em>
        </h1>

        <p>
            Explore a beautiful collection of stories,
            knowledge and inspiration. Your next adventure begins here.
        </p>

        <div class="hero-line"></div>

    </div>

</section>

<!-- BOOK COLLECTION -->

<main class="container">

    <div class="section-heading">

        <div>
            <h2>Our Book Collection</h2>

            <p>
                Find a book, follow your curiosity and let every page inspire you.
            </p>
        </div>

        <div class="book-count">
            <?php echo count($books); ?> BOOKS IN COLLECTION
        </div>

    </div>

    <!-- SEARCH AND CATEGORY FILTER -->

    <div class="filters">

        <input
            type="text"
            id="searchInput"
            class="search-box"
            placeholder="Search by book title or author..."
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

            <span class="category">
                <?php echo htmlspecialchars($row['category']); ?>
            </span>

            <h3>
                <?php echo htmlspecialchars($row['title']); ?>
            </h3>

            <p class="author">
                By <?php echo htmlspecialchars($row['author']); ?>
            </p>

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

        </article>

        <?php } ?>

        <div class="empty-message" id="emptyMessage" style="display:none;">

            <h3>No books found</h3>

            <p>Try another title, author or category.</p>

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
        © 2026 The Literary Haven. Every book opens a new world.
    </p>

</footer>

<!-- SEARCH FUNCTION -->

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


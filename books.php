
<?php
require '/var/www/library-config/db.php';

$result = $conn->query("SELECT * FROM books");

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$categories = array_unique(array_filter(array_column($books, 'category')));
sort($categories);

// Special ISBN covers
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
    --cream: #F8F0E5;
    --white: #FFFCF7;
    --gold: #D4AE78;
    --muted: #927C76;
    --text: #3D292D;
}

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--text);

    background:
        radial-gradient(ellipse at 10% 15%, rgba(212,174,120,.18), transparent 35%),
        radial-gradient(ellipse at 90% 55%, rgba(112,44,66,.08), transparent 35%),
        var(--cream);

    min-height: 100vh;
}

/* NAVIGATION */

.navbar {
    background: var(--dark-burgundy);
    padding: 20px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.brand {
    color: #FFF9F1;
    font-family: 'Playfair Display', serif;
    font-size: 26px;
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
    color: #F8EDE6;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.nav-links a:hover {
    color: var(--gold);
}

/* HERO WITH BOOKSHELF BACKGROUND */

.hero {
    position: relative;
    overflow: hidden;
    text-align: center;
    padding: 100px 20px 95px;

    background-image:
        linear-gradient(
            rgba(65, 20, 39, 0.78),
            rgba(65, 20, 39, 0.88)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85');

    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;

    color: white;
}

.hero-content {
    position: relative;
    max-width: 780px;
    margin: auto;
    z-index: 1;
}

.hero-label {
    color: var(--gold);
    text-transform: uppercase;
    letter-spacing: 5px;
    font-size: 11px;
    font-weight: 700;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(38px, 6vw, 62px);
    line-height: 1.2;
    margin: 22px 0 16px;
}

.hero h1 em {
    color: var(--gold);
}

.hero p {
    color: #F2E3E3;
    line-height: 1.9;
    font-size: 15px;
}

.hero-line {
    height: 2px;
    width: 65px;
    background: var(--gold);
    margin: 27px auto 0;
}

/* MAIN CONTAINER */

.container {
    max-width: 1250px;
    margin: 65px auto;
    padding: 0 35px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.section-heading h2 {
    color: var(--burgundy);
    font-family: 'Playfair Display', serif;
    font-size: 34px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.book-count {
    background: #F0E1D1;
    border: 1px solid #E5CEB4;
    padding: 11px 18px;
    border-radius: 30px;
    color: var(--burgundy);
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
    border: 1px solid #E6D4C2;
    border-radius: 12px;
    background: var(--white);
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
    min-width: 190px;
}

.search-box:focus,
.category-select:focus {
    border-color: var(--burgundy);
    box-shadow: 0 0 0 3px rgba(112,44,66,.09);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 26px;
}

.book-card {
    background: var(--white);
    border: 1px solid #EADBCD;
    border-radius: 17px;
    padding: 17px;
    transition: .35s;
    min-width: 0;
}

.book-card:hover {
    transform: translateY(-9px);
    box-shadow: 0 18px 38px rgba(78,30,49,.13);
    border-color: var(--gold);
}

/* BOOK COVERS */

.book-cover {
    height: 285px;
    border-radius: 12px;
    background: linear-gradient(145deg, #EBD9C5, #F8EEE2);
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
    color: var(--burgundy);
    font-size: 55px;
}

.cover-fallback small {
    display: block;
    font-family: 'Playfair Display', serif;
    font-size: 14px;
    padding: 10px;
}

/* BOOK DETAILS */

.category {
    display: inline-block;
    color: var(--burgundy);
    background: #F3E6E3;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 13px;
}

.book-card h3 {
    color: var(--burgundy);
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
    background: var(--white);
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
    background: var(--dark-burgundy);
    transform: translateY(-2px);
}

/* FOOTER */

.footer {
    background: var(--dark-burgundy);
    color: #E9D9D9;
    text-align: center;
    padding: 30px 15px;
    margin-top: 70px;
    font-size: 12px;
}

.footer strong {
    color: var(--gold);
    font-family: 'Playfair Display', serif;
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
        padding: 70px 20px;
        background-position: center;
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

<!-- HERO SECTION -->

<section class="hero">

    <div class="hero-content">

        <span class="hero-label">
            A World Between Pages
        </span>

        <h1>
            Discover Your Next
            <em>Favourite Story</em>
        </h1>

        <p>
            Explore a carefully curated collection of stories,
            knowledge and inspiration.
            Your next adventure begins here.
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
                Find a book, follow your curiosity
                and let every page inspire you.
            </p>
        </div>

        <div class="book-count">
            <?php echo count($books); ?> BOOKS IN COLLECTION
        </div>

    </div>

    <!-- FILTERS -->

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

<!-- SEARCH AND FILTER SCRIPT -->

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



<?php
require '/var/www/library-config/db.php';

$result = $conn->query("SELECT * FROM books");

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$categories = array_unique(
    array_filter(array_column($books, 'category'))
);
sort($categories);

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
:root {
    --burgundy: #702C42;
    --dark: #4E1E31;
    --cream: #F8EBDD;
    --white: #FFFCF7;
    --gold: #D4AE78;
    --text: #482832;
    --muted: #927C76;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
    background:
        radial-gradient(ellipse at top left, #FFF8ED, transparent 45%),
        linear-gradient(135deg, #F8EBDD, #F5E3D0, #FFF5E8);
    min-height: 100vh;
}

/* NAVIGATION */

.navbar {
    background: linear-gradient(100deg, #49172C, #791D3A, #50182E);
    color: white;
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid rgba(212,174,120,.6);
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    font-weight: 700;
    color: #FFF5E8;
}

.brand span {
    color: var(--gold);
}

.nav-links {
    display: flex;
    gap: 28px;
    flex-wrap: wrap;
}

.nav-links a {
    text-decoration: none;
    color: white;
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.nav-links a:hover {
    color: var(--gold);
}

/* HERO BACKGROUND IMAGE */

.hero {
    min-height: 310px;
    padding: 65px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    position: relative;
    overflow: hidden;
    color: white;

    background:
        linear-gradient(
            rgba(65, 17, 36, .35),
            rgba(65, 17, 36, .48)
        ),
        url('images/library-hero.png');

    background-size: cover;
    background-position: center 53%;
    background-repeat: no-repeat;
}

.hero-content {
    max-width: 760px;
    position: relative;
    z-index: 1;
}

.hero-label {
    color: #E9C17F;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 5px;
    text-transform: uppercase;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(36px, 5vw, 59px);
    line-height: 1.15;
    margin: 17px 0;
    text-shadow: 0 3px 15px rgba(0,0,0,.35);
}

.hero h1 em {
    color: #E7B76D;
}

.hero p {
    font-family: 'Playfair Display', serif;
    color: #FFF3E8;
    font-size: 16px;
    line-height: 1.8;
}

.hero-decoration {
    width: 160px;
    height: 2px;
    background: var(--gold);
    margin: 25px auto 0;
}

/* COLLECTION */

.container {
    max-width: 1350px;
    margin: 48px auto;
    padding: 0 35px;
    position: relative;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 25px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    color: var(--burgundy);
    font-size: 35px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.book-count {
    color: var(--burgundy);
    background: #F4D9B8;
    border: 1px solid #E8C99F;
    border-radius: 30px;
    padding: 12px 18px;
    font-size: 12px;
    font-weight: 700;
}

/* SEARCH AND CATEGORY */

.filters {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 27px;
}

.search-box,
.category-select {
    border: 1px solid #E8CDB6;
    border-radius: 12px;
    background: #FFFCF7;
    padding: 15px 18px;
    font-family: inherit;
    font-size: 13px;
    color: var(--text);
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
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 17px;
}

.book-card {
    background: rgba(255,252,247,.95);
    border: 1px solid #EAD2BD;
    border-radius: 17px;
    padding: 13px;
    min-width: 0;
    box-shadow: 0 5px 15px rgba(94,49,42,.06);
    transition: .3s;
}

.book-card:hover {
    transform: translateY(-7px);
    box-shadow: 0 15px 30px rgba(78,30,49,.14);
    border-color: var(--gold);
}

.book-cover {
    height: 215px;
    background: linear-gradient(145deg, #EEDCC7, #FFF4E6);
    border-radius: 10px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 5px;
    transition: transform .4s;
}

.book-card:hover .book-cover img {
    transform: scale(1.05);
}

.cover-fallback {
    text-align: center;
    font-size: 48px;
    color: var(--burgundy);
}

.cover-fallback small {
    display: block;
    font-size: 12px;
    font-family: 'Playfair Display', serif;
    padding: 8px;
}

.category {
    display: inline-block;
    padding: 5px 10px;
    background: #F2DFE0;
    color: var(--burgundy);
    border-radius: 25px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 10px;
}

.book-card h3 {
    color: var(--burgundy);
    font-family: 'Playfair Display', serif;
    font-size: 17px;
    line-height: 1.35;
    min-height: 44px;
    overflow-wrap: anywhere;
}

.author {
    font-size: 12px;
    color: var(--muted);
    margin: 7px 0 14px;
    min-height: 18px;
}

.book-info {
    border-top: 1px solid #EEE0D2;
    padding-top: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
}

.book-id {
    color: var(--muted);
    font-size: 10px;
}

.stock {
    color: #39734D;
    background: #E5F1E7;
    border-radius: 20px;
    padding: 6px 9px;
    font-size: 10px;
    font-weight: 700;
}

.stock.unavailable {
    color: #9A3545;
    background: #F8E4E5;
}

/* EMPTY SEARCH */

.empty-message {
    grid-column: 1 / -1;
    text-align: center;
    background: var(--white);
    border-radius: 15px;
    padding: 50px;
    color: var(--muted);
}

/* BUTTON */

.back-btn {
    display: block;
    width: fit-content;
    margin: 35px auto 0;
    padding: 13px 25px;
    background: linear-gradient(110deg, #8D304C, #601C35);
    border: 1px solid #C38C62;
    color: white;
    text-decoration: none;
    border-radius: 30px;
    font-weight: 700;
    font-size: 13px;
    box-shadow: 0 5px 12px rgba(78,30,49,.2);
    transition: .3s;
}

.back-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 18px rgba(78,30,49,.25);
}

/* FOOTER */

.footer {
    background: linear-gradient(100deg, #4C172C, #791D3A, #4C172C);
    color: #F6E5D0;
    text-align: center;
    padding: 25px 15px;
    margin-top: 55px;
    border-top: 2px solid #C99A5F;
    font-family: 'Playfair Display', serif;
}

.footer strong {
    color: var(--gold);
    font-size: 18px;
}

.footer p {
    margin-top: 8px;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .book-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

@media(max-width: 850px) {
    .book-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .container {
        padding: 0 20px;
    }
}

@media(max-width: 600px) {
    .navbar {
        padding: 18px 6%;
    }

    .brand {
        font-size: 21px;
    }

    .nav-links {
        gap: 16px;
    }

    .hero {
        min-height: 280px;
        padding: 55px 18px;
        background-position: center;
    }

    .hero-label {
        letter-spacing: 3px;
        font-size: 10px;
    }

    .hero p {
        font-size: 13px;
    }

    .container {
        margin: 35px auto;
        padding: 0 13px;
    }

    .section-heading h2 {
        font-size: 28px;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .book-card {
        padding: 10px;
    }

    .book-cover {
        height: 180px;
    }

    .book-card h3 {
        font-size: 15px;
    }

    .author {
        font-size: 11px;
    }
}

@media(max-width: 350px) {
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

<nav class="navbar">
    <div class="brand">📖 The Literary <span>Haven.</span></div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>
</nav>

<section class="hero">
    <div class="hero-content">
        <div class="hero-label">✦ A World Between Pages ✦</div>

        <h1>
            Discover Your Next<br>
            <em>Favourite Story</em>
        </h1>

        <p>
            Explore a carefully curated collection of stories,<br>
            knowledge and inspiration. Your next adventure begins here.
        </p>

        <div class="hero-decoration"></div>
    </div>
</section>

<main class="container">

    <div class="section-heading">
        <div>
            <h2>Our Book Collection</h2>
            <p>Find a book, follow your curiosity and let every page inspire you.</p>
        </div>

        <div class="book-count">
            📖 <?php echo count($books); ?> BOOKS IN COLLECTION
        </div>
    </div>

    <div class="filters">

        <input
            type="text"
            id="searchInput"
            class="search-box"
            placeholder="⌕  Search by book title or author..."
        >

        <select id="categoryFilter" class="category-select">
            <option value="">▦ &nbsp; All Categories</option>

            <?php foreach ($categories as $category) { ?>
                <option value="<?php echo htmlspecialchars($category, ENT_QUOTES); ?>">
                    <?php echo htmlspecialchars($category); ?>
                </option>
            <?php } ?>
        </select>

    </div>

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
                    <small><?php echo htmlspecialchars($title); ?></small>
                </div>

            </div>

            <span class="category">
                <?php echo htmlspecialchars($row['category']); ?>
            </span>

            <h3><?php echo htmlspecialchars($row['title']); ?></h3>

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
        ← &nbsp; Back to Dashboard
    </a>

</main>

<footer class="footer">
    <strong>📖 The Literary Haven.</strong>
    <p>© 2026 The Literary Haven. Every book opens a new world.</p>
</footer>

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

        if (show) visibleCount++;
    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';
}

searchInput.addEventListener('input', filterBooks);
categoryFilter.addEventListener('change', filterBooks);
</script>

</body>
</html>



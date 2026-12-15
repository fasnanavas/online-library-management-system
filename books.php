
<?php
require '/var/www/library-config/db.php';

/* FETCH ALL BOOKS */
$result = $conn->query("SELECT * FROM books ORDER BY book_id ASC");

if (!$result) {
    die("Unable to load books. Please try again later.");
}

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

/* FETCH CATEGORIES */
$categories = array_unique(
    array_filter(array_column($books, 'category'))
);

sort($categories);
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

    background: rgba(255, 249, 241, 0.95);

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
    background: rgba(255,252,247,.98);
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

/* BOOK COVER */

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
    overflow-wrap: anywhere;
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
            placeholder="⌕ Search by book title or author..."
        >

        <select id="categoryFilter" class="category-select">

            <option value="">All Categories</option>

            <?php foreach ($categories as $category) { ?>

                <option value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                </option>

            <?php } ?>

        </select>

    </div>

    <!-- BOOK CARDS -->

    <div class="book-grid" id="bookGrid">

        <?php foreach ($books as $row) {

            $available = (int)$row['available_copies'];
            $title = $row['title'];
            $author = $row['author'];

        ?>

        <article
            class="book-card"

            data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"

            data-author="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"

            data-category="<?php echo htmlspecialchars($row['category'], ENT_QUOTES, 'UTF-8'); ?>"
        >

            <!-- BOOK COVER -->

            <div class="book-cover">

                <img
                    class="book-cover-image"

                    data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"

                    data-author="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"

                    src=""

                    alt="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> book cover"

                    loading="lazy"

                    style="display:none;"

                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >

                <div class="cover-fallback">
                    📖
                    <small>
                        <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
                    </small>
                </div>

            </div>

            <!-- CATEGORY -->

            <span class="category">
                <?php echo htmlspecialchars($row['category'], ENT_QUOTES, 'UTF-8'); ?>
            </span>

            <!-- TITLE -->

            <h3>
                <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
            </h3>

            <!-- AUTHOR -->

            <p class="author">
                By <?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <!-- AVAILABILITY -->

            <div class="book-info">

                <span class="book-id">
                    Book #<?php echo (int)$row['book_id']; ?>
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

<!-- SEARCH, FILTER AND COVER SCRIPT -->

<script>

const searchInput = document.getElementById('searchInput');
const categoryFilter = document.getElementById('categoryFilter');
const cards = document.querySelectorAll('.book-card');
const emptyMessage = document.getElementById('emptyMessage');

/* SEARCH AND CATEGORY FILTER */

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


/* NORMALIZE TEXT FOR COVER MATCHING */

function normalizeText(text) {

    return text
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase()
        .replace(/[^a-z0-9]/g, "");

}


/* LOAD MATCHING BOOK COVERS */

async function loadMatchingCovers() {

    const images = document.querySelectorAll('.book-cover-image');

    const aliases = {
        "harry potter and the philosophers stone":
        "Harry Potter and the Philosopher's Stone"
    };

    for (const img of images) {

        const title = img.dataset.title;
        const author = img.dataset.author;

        const searchTitle =
            aliases[title.toLowerCase()] || title;

        try {

            const url =
                "https://openlibrary.org/search.json?title=" +
                encodeURIComponent(searchTitle) +
                "&author=" +
                encodeURIComponent(author) +
                "&limit=10&fields=title,author_name,cover_i";

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error("Book search failed");
            }

            const data = await response.json();

            const wantedTitle = normalizeText(searchTitle);
            const wantedAuthor = normalizeText(author);

            const match = data.docs.find(book => {

                if (!book.cover_i || !book.author_name) {
                    return false;
                }

                const foundTitle = normalizeText(book.title);

                const titleMatches =
                    foundTitle === wantedTitle ||
                    foundTitle.includes(wantedTitle) ||
                    wantedTitle.includes(foundTitle);

                const authorMatches = book.author_name.some(name => {

                    const foundAuthor = normalizeText(name);

                    return foundAuthor === wantedAuthor ||
                        foundAuthor.includes(wantedAuthor) ||
                        wantedAuthor.includes(foundAuthor);

                });

                return titleMatches && authorMatches;

            });

            if (match) {

                img.onload = function() {

                    img.style.display = 'block';

                    img.nextElementSibling.style.display = 'none';

                };

                img.src =
                    "https://covers.openlibrary.org/b/id/" +
                    match.cover_i + "-L.jpg";

            } else {

                img.nextElementSibling.style.display = 'block';

            }

        } catch (error) {

            console.log("Cover unavailable:", title);

            img.nextElementSibling.style.display = 'block';

        }

        // Small delay between requests
        await new Promise(resolve => setTimeout(resolve, 500));

    }

}

loadMatchingCovers();

</script>

</body>
</html>




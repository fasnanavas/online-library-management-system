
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

// Special ISBN-based covers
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

<title>Explore Books | The Literary Haven</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --green: #526B50;
    --dark-green: #344B39;
    --sage: #DCE5D6;
    --cream: #F7F2E8;
    --white: #FFFDF8;
    --gold: #B99A62;
    --text: #354437;
    --muted: #7D8979;
}

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
    min-height: 100vh;

    background:
        linear-gradient(
            rgba(247,242,232,.91),
            rgba(247,242,232,.94)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85');

    background-size: cover;
    background-position: center;
    background-attachment: fixed;
}

/* NAVIGATION */

.navbar {
    background: rgba(52,75,57,.97);
    padding: 20px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    position: relative;
    z-index: 2;
}

.brand {
    color: #FFFDF8;
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
}

.brand span {
    color: #D8C397;
}

.nav-links {
    display: flex;
    gap: 28px;
    align-items: center;
    flex-wrap: wrap;
}

.nav-links a {
    color: #F7F2E8;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.nav-links a:hover {
    color: #D8C397;
}

/* HERO SECTION */

.hero {
    position: relative;
    overflow: hidden;
    text-align: center;
    padding: 100px 20px;
    color: white;

    background:
        linear-gradient(
            rgba(35,56,40,.72),
            rgba(35,56,40,.82)
        ),
        url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=90');

    background-size: cover;
    background-position: center;
}

.hero-content {
    position: relative;
    z-index: 1;
    max-width: 780px;
    margin: auto;
}

.hero-label {
    color: #E4D1A5;
    text-transform: uppercase;
    letter-spacing: 5px;
    font-size: 11px;
    font-weight: 700;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(38px, 6vw, 62px);
    line-height: 1.2;
    margin: 23px 0 18px;
}

.hero h1 em {
    color: #E4D1A5;
}

.hero p {
    color: #F0EEE3;
    font-size: 15px;
    line-height: 1.9;
}

.hero-line {
    width: 70px;
    height: 2px;
    background: #D8C397;
    margin: 30px auto 0;
}

/* MAIN CONTENT */

.container {
    max-width: 1250px;
    margin: 65px auto;
    padding: 0 30px;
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
    font-family: 'Playfair Display', serif;
    font-size: 35px;
    color: var(--dark-green);
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.book-count {
    background: #E5EBDD;
    border: 1px solid #CAD7C4;
    padding: 12px 18px;
    border-radius: 30px;
    color: var(--dark-green);
    font-size: 12px;
    font-weight: 700;
}

/* SEARCH AND FILTER */

.filters {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 35px;
}

.search-box,
.category-select {
    padding: 16px 19px;
    border: 1px solid #D9DFD1;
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
    border-color: var(--green);
    box-shadow: 0 0 0 3px rgba(82,107,80,.12);
}

/* BOOK GRID */

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 26px;
}

.book-card {
    background: rgba(255,253,248,.97);
    border: 1px solid #E0E4D9;
    border-radius: 17px;
    padding: 17px;
    min-width: 0;
    transition: .35s;
}

.book-card:hover {
    transform: translateY(-9px);
    box-shadow: 0 18px 38px rgba(52,75,57,.16);
    border-color: var(--gold);
}

/* BOOK COVERS */

.book-cover {
    height: 285px;
    width: 100%;
    border-radius: 12px;
    background: linear-gradient(145deg, #E5EBDD, #F7F2E8);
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
    transform: scale(1.05);
}

.cover-fallback {
    text-align: center;
    color: var(--green);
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
    color: var(--dark-green);
    background: #E6EDDF;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 13px;
}

.book-card h3 {
    color: var(--dark-green);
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
    border-top: 1px solid #E9EDE4;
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

/* NO RESULTS */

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
    background: var(--green);
    color: white;
    text-decoration: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.back-btn:hover {
    background: var(--dark-green);
    transform: translateY(-2px);
}

/* FOOTER */

.footer {
    background: var(--dark-green);
    color: #E8EBDD;
    text-align: center;
    padding: 32px 15px;
    margin-top: 70px;
    font-size: 12px;
}

.footer strong {
    color: #D8C397;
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
        padding: 70px 20px;
        background-attachment: scroll;
    }

    .container {
        margin: 40px auto;
        padding: 0 16px;
    }

    .section-heading h2 {
        font-size: 28px;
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

<nav class="navbar">
    <div class="brand">The Literary <span>Haven.</span></div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>
</nav>

<section class="hero">
    <div class="hero-content">
        <span class="hero-label">A World Between Pages</span>

        <h1>Discover Your Next <em>Favourite Story</em></h1>

        <p>
            Explore stories, knowledge and inspiration.
            Your next adventure begins here.
        </p>

        <div class="hero-line"></div>
    </div>
</section>

<main class="container">

    <div class="section-heading">
        <div>
            <h2>Our Book Collection</h2>
            <p>Find a book, follow your curiosity and let every page inspire you.</p>
        </div>

        <div class="book-count">
            <?php echo count($books); ?> BOOKS IN COLLECTION
        </div>
    </div>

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
                    📚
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

    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

</main>

<footer class="footer">
    <strong>The Literary Haven.</strong>
    <p style="margin-top:10px;">
        © 2026 The Literary Haven. Every book opens a new world.
    </p>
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


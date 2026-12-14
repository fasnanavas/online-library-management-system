
<?php
require '/var/www/library-config/db.php';

$result = $conn->query("SELECT * FROM books");

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$categories = array_unique(array_filter(array_column($books, 'category')));
sort($categories);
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

body {
    background: #F5EBDD;
    color: #3D292D;
    font-family: 'DM Sans', sans-serif;
}

.navbar {
    background: #702C42;
    color: #FFF9F1;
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

.nav-links {
    display: flex;
    gap: 22px;
    align-items: center;
    flex-wrap: wrap;
}

.nav-links a {
    color: #FFF9F1;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.nav-links a:hover {
    color: #E4C69D;
}

.hero {
    padding: 65px 20px;
    text-align: center;
    background: #702C42;
    color: #FFF9F1;
}

.hero span {
    color: #E2C49D;
    letter-spacing: 4px;
    text-transform: uppercase;
    font-size: 11px;
    font-weight: 700;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: 43px;
    margin: 18px 0 12px;
}

.hero p {
    color: #EAD8D8;
    font-size: 15px;
    line-height: 1.8;
}

.container {
    max-width: 1150px;
    margin: 45px auto;
    padding: 0 25px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    color: #702C42;
}

.section-heading p {
    color: #927C76;
    font-size: 13px;
    margin-top: 7px;
}

.filters {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 28px;
}

.search-box,
.category-select {
    padding: 13px 15px;
    border: 1px solid #E4D4C6;
    border-radius: 9px;
    background: #FFFCF7;
    color: #3D292D;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.search-box {
    flex: 1;
    min-width: 220px;
}

.category-select {
    min-width: 175px;
}

.search-box:focus,
.category-select:focus {
    border-color: #702C42;
}

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(235px, 1fr));
    gap: 22px;
}

.book-card {
    background: #FFFCF7;
    border: 1px solid #E8D9CA;
    border-radius: 14px;
    padding: 18px;
    transition: 0.3s;
    min-width: 0;
}

.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px rgba(61,41,45,0.10);
    border-color: #B58A62;
}

.book-cover {
    height: 270px;
    width: 100%;
    border-radius: 10px;
    background: #F0E2D3;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    margin-bottom: 20px;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 8px;
}

.cover-fallback {
    font-size: 55px;
}

.category {
    display: inline-block;
    color: #702C42;
    background: #F2E5E4;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 12px;
}

.book-card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    color: #702C42;
    line-height: 1.4;
    margin-bottom: 9px;
    overflow-wrap: anywhere;
}

.author {
    color: #927C76;
    font-size: 13px;
    margin-bottom: 18px;
}

.book-info {
    border-top: 1px solid #EEE3D9;
    padding-top: 15px;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    align-items: center;
}

.book-id {
    color: #927C76;
    font-size: 11px;
}

.stock {
    color: #39734D;
    background: #E5F1E7;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.stock.unavailable {
    color: #9A3545;
    background: #F8E4E5;
}

.empty-message {
    text-align: center;
    padding: 45px 15px;
    color: #927C76;
    background: #FFFCF7;
    border-radius: 12px;
    grid-column: 1 / -1;
}

.back-btn {
    display: inline-block;
    margin-top: 35px;
    padding: 12px 22px;
    background: #702C42;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
}

.back-btn:hover {
    background: #512031;
}

.footer {
    text-align: center;
    padding: 30px;
    color: #927C76;
    font-size: 12px;
}

@media(max-width: 600px) {
    .navbar {
        padding: 18px 6%;
    }

    .brand {
        font-size: 21px;
    }

    .hero h1 {
        font-size: 32px;
    }

    .container {
        margin: 30px auto;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .book-card {
        padding: 12px;
    }

    .book-cover {
        height: 190px;
    }

    .book-card h3 {
        font-size: 17px;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="brand">The Literary Haven.</div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="my-books.php">My Books</a>
        <a href="logout.php">Logout ↗</a>
    </div>
</nav>

<section class="hero">
    <span>Discover Your Next Story</span>
    <h1>Explore Our Collection</h1>
    <p>Find inspiration, knowledge and new adventures in every book.</p>
</section>

<main class="container">

    <div class="section-heading">
        <div>
            <h2>Our Book Collection</h2>
            <p>Browse the books available in your digital library.</p>
        </div>

        <p><?php echo count($books); ?> Books in Collection</p>
    </div>

    <div class="filters">

        <input
            type="text"
            id="searchInput"
            class="search-box"
            placeholder="Search by title or author..."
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
            $coverUrl = "https://covers.openlibrary.org/b/title/"
                      . rawurlencode($title)
                      . "-L.jpg?default=false";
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

                <span class="cover-fallback" style="display:none;">📖</span>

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
            No books found. Try another search.
        </div>

    </div>

    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

</main>

<footer class="footer">
    © 2026 The Literary Haven. All rights reserved.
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

<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require "/var/www/library-config/db.php";

$studentId = (int) $_SESSION['student_id'];

echo "Logged-in Student ID: " . $studentId;
exit;

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$bookId = filter_input(INPUT_GET, 'book_id', FILTER_VALIDATE_INT);

if (!$bookId || $bookId < 1) {
    http_response_code(400);
    exit("Invalid book selection.");
}

$stmt = $conn->prepare(
    "SELECT book_id, title, author, category
     FROM books WHERE book_id = ? LIMIT 1"
);
$stmt->bind_param("i", $bookId);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    http_response_code(404);
    exit("Book not found.");
}

// Check whether this student has an approved borrowing request.
$accessStmt = $conn->prepare(
    "SELECT request_id
     FROM book_requests
     WHERE student_id = ?
       AND book_id = ?
       AND status = 'Approved'
     LIMIT 1"
);

$accessStmt->bind_param("ii", $studentId, $bookId);
$accessStmt->execute();

$accessResult = $accessStmt->get_result();
$hasReadingAccess = $accessResult->num_rows > 0;

$accessStmt->close();

if (!$hasReadingAccess) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reading Access Restricted</title>
        <style>
            body {
                margin: 0;
                padding: 30px;
                background: #f7efe3;
                font-family: Arial, sans-serif;
                text-align: center;
                color: #49343a;
            }
            .card {
                max-width: 500px;
                margin: 80px auto;
                padding: 35px;
                background: #fffdf8;
                border-radius: 15px;
            }
            h1 { color: #681f35; }
            a {
                display: inline-block;
                margin-top: 20px;
                padding: 13px 22px;
                background: #681f35;
                color: white;
                text-decoration: none;
                border-radius: 7px;
            }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>🔒 Reading Access Restricted</h1>
            <p>You must request this book and get approval from the librarian before reading.</p>
            <a href="books.php">Back to Book Collection</a>
            <a href="my-books.php">View My Requests</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Authorized eBook access for books without locally stored chapters.
$authorizedBooks = [
    1 => [
        'url' => 'https://dev.orientblackswan.com/Wings-of-Fire-An-Autobiography-New-Edition/details?format=paperback&obsin=4146',
        'provider' => 'Orient BlackSwan / Universities Press',
        'note' => 'Check the publisher page for the available eBook edition and access options.'
    ],
    2 => [
        'url' => 'https://www.kobo.com/in/en/ebook/the-alchemist-38',
        'provider' => 'Kobo India / HarperCollins',
        'note' => 'Open the authorized eBook page to preview or purchase the book.'
    ],
    3 => [
        'url' => 'https://play.google.com/store/books/details/Atomic_Habits_An_Easy_Proven_Way_to_Build_Good_Hab?hl=en_IN&id=lFhbDwAAQBAJ',
        'provider' => 'Google Play Books / Penguin',
        'note' => 'Open the authorized eBook page to read the free sample or purchase the book.'
    ]
];

if (isset($authorizedBooks[$bookId])) {
    $access = $authorizedBooks[$bookId];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo h($book['title']); ?> | The Literary Haven</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                padding: 25px;
                background: #f7efe3;
                color: #49343a;
                font-family: Georgia, serif;
            }
            header {
                background: #681f35;
                color: #fff3df;
                padding: 20px 6%;
                margin: -25px -25px 35px;
            }
            header strong { font-size: 22px; }
            .card {
                max-width: 700px;
                margin: 50px auto;
                padding: 35px;
                background: #fffdf8;
                border-radius: 14px;
                box-shadow: 0 8px 25px #4b263015;
                text-align: center;
            }
            h1 { color: #681f35; }
            .provider { color: #806d70; }
            .note { line-height: 1.8; }
            .access-btn {
                display: inline-block;
                margin: 18px 0;
                padding: 14px 24px;
                background: #681f35;
                color: white;
                text-decoration: none;
                border-radius: 7px;
            }
            .access-btn:hover { background: #8b304b; }
            .back-link {
                display: block;
                margin-top: 20px;
                color: #681f35;
            }
        </style>
    </head>
    <body>
        <header><strong>The Literary Haven</strong></header>
        <main class="card">
            <h1><?php echo h($book['title']); ?></h1>
            <p>By <?php echo h($book['author']); ?></p>
            <p class="provider">
                Authorized eBook access · <?php echo h($access['provider']); ?>
            </p>
            <p class="note"><?php echo h($access['note']); ?></p>
            <a class="access-btn"
               href="<?php echo h($access['url']); ?>"
               target="_blank"
               rel="noopener noreferrer">
                Open Official eBook Page ↗
            </a>
            <a class="back-link" href="books.php">
                ← Back to Book Collection
            </a>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$stmt = $conn->prepare(
    "SELECT chapter_id, chapter_number, chapter_title, chapter_content
     FROM book_chapters
     WHERE book_id = ?
     ORDER BY chapter_number ASC"
);
$stmt->bind_param("i", $bookId);
$stmt->execute();

$result = $stmt->get_result();
$chapters = [];

while ($row = $result->fetch_assoc()) {
    $chapters[] = $row;
}
$stmt->close();

$selectedChapterId = filter_input(INPUT_GET, 'chapter', FILTER_VALIDATE_INT);
$selectedIndex = 0;

if ($selectedChapterId) {
    foreach ($chapters as $index => $chapter) {
        if ((int)$chapter['chapter_id'] === $selectedChapterId) {
            $selectedIndex = $index;
            break;
        }
    }
}

$currentChapter = $chapters[$selectedIndex] ?? null;
$previousChapter = $chapters[$selectedIndex - 1] ?? null;
$nextChapter = $chapters[$selectedIndex + 1] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo h($book['title']); ?> | The Literary Haven</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f7efe3;
    color: #49343a;
    font-family: Georgia, serif;
}

header {
    background: #681f35;
    color: #fff3df;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

header strong {
    font-size: 22px;
}

header a {
    color: #fff3df;
    text-decoration: none;
    margin-left: 12px;
}

header a:hover {
    text-decoration: underline;
}

.book-info {
    max-width: 1250px;
    margin: 30px auto 15px;
    padding: 0 20px;
}

.book-info h1 {
    color: #681f35;
    margin-bottom: 8px;
}

.author {
    color: #806d70;
}

.reader-layout {
    max-width: 1250px;
    margin: 25px auto 50px;
    padding: 0 20px;
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    gap: 25px;
    align-items: start;
}

.chapter-sidebar,
.reading-panel {
    background: #fffdf8;
    border-radius: 14px;
    box-shadow: 0 8px 25px #4b263015;
}

.chapter-sidebar {
    padding: 22px;
    position: sticky;
    top: 20px;
    max-height: 75vh;
    overflow-y: auto;
}

.chapter-sidebar h2 {
    color: #681f35;
    font-size: 20px;
    margin-top: 0;
}

.chapter-count {
    color: #806d70;
    font-size: 13px;
    margin-bottom: 15px;
}

.chapter-list {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.chapter-link {
    display: block;
    text-decoration: none;
    color: #49343a;
    padding: 11px 12px;
    border-radius: 7px;
    font-size: 14px;
    transition: 0.2s;
}

.chapter-link:hover {
    background: #f2e8d9;
}

.chapter-link.active {
    background: #681f35;
    color: #fff3df;
}

.reading-panel {
    padding: 35px;
    min-height: 450px;
}

.reading-panel h2 {
    color: #681f35;
    font-size: 27px;
    margin-top: 0;
    border-bottom: 1px solid #eadbc8;
    padding-bottom: 20px;
}

.content {
    font-size: 19px;
    line-height: 2;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    color: #49343a;
}

.chapter-nav {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-top: 35px;
    padding-top: 22px;
    border-top: 1px solid #eadbc8;
}

.nav-btn {
    display: inline-block;
    background: #681f35;
    color: white;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 7px;
}

.nav-btn:hover {
    background: #8b304b;
}

.nav-btn.disabled {
    background: #d8c9c2;
    color: #806d70;
    pointer-events: none;
}

.notice {
    max-width: 850px;
    margin: 35px auto;
    padding: 25px;
    background: #fffdf8;
    border-left: 5px solid #b58b48;
    border-radius: 8px;
    line-height: 1.8;
}

.back-link {
    display: inline-block;
    color: #681f35;
    margin-top: 20px;
}

@media(max-width: 800px) {
    .reader-layout {
        grid-template-columns: 1fr;
    }

    .chapter-sidebar {
        position: static;
        max-height: 260px;
    }

    .reading-panel {
        padding: 24px;
    }

    .content {
        font-size: 17px;
    }
}

@media(max-width: 500px) {
    header {
        padding: 18px;
    }

    header nav {
        line-height: 2;
    }

    .reading-panel h2 {
        font-size: 22px;
    }

    .content {
        line-height: 1.8;
    }

    .nav-btn {
        padding: 10px 13px;
        font-size: 14px;
    }
}
</style>
</head>

<body>

<header>
    <strong>The Literary Haven</strong>

    <nav>
        <a href="books.php">Browse Books</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="book-info">
    <h1><?php echo h($book['title']); ?></h1>

    <p class="author">
        By <?php echo h($book['author']); ?>
        · <?php echo h($book['category']); ?>
    </p>
</div>

<?php if (count($chapters) === 0) { ?>

    <div class="notice">
        <h2>Reading content not available yet</h2>

        <p>
            This book is registered in our library, but its
            legally available full-text chapters have not
            been added yet.
        </p>

        <a class="back-link" href="books.php">
            ← Back to Book Collection
        </a>
    </div>

<?php } else { ?>

<div class="reader-layout">

    <aside class="chapter-sidebar">

        <h2>Contents</h2>

        <p class="chapter-count">
            <?php echo count($chapters); ?> chapters available
        </p>

        <div class="chapter-list">

            <?php foreach ($chapters as $index => $chapter) { ?>

                <a
                    class="chapter-link <?php echo $index === $selectedIndex ? 'active' : ''; ?>"
                    href="read-book.php?book_id=<?php echo (int)$bookId; ?>&chapter=<?php echo (int)$chapter['chapter_id']; ?>"
                >
                    <?php echo h($chapter['chapter_title']); ?>
                </a>

            <?php } ?>

        </div>

    </aside>

    <main class="reading-panel">

        <?php if ($currentChapter) { ?>

            <h2>
                <?php echo h($currentChapter['chapter_title']); ?>
            </h2>

            <div class="content"><?php
                echo h($currentChapter['chapter_content']);
            ?></div>

            <div class="chapter-nav">

                <?php if ($previousChapter) { ?>
                    <a class="nav-btn"
                       href="read-book.php?book_id=<?php echo (int)$bookId; ?>&chapter=<?php echo (int)$previousChapter['chapter_id']; ?>">
                        ← Previous
                    </a>
                <?php } else { ?>
                    <span class="nav-btn disabled">← Previous</span>
                <?php } ?>

                <?php if ($nextChapter) { ?>
                    <a class="nav-btn"
                       href="read-book.php?book_id=<?php echo (int)$bookId; ?>&chapter=<?php echo (int)$nextChapter['chapter_id']; ?>">
                        Next →
                    </a>
                <?php } else { ?>
                    <span class="nav-btn disabled">Next →</span>
                <?php } ?>

            </div>

        <?php } ?>

    </main>

</div>

<?php } ?>

</body>
</html>

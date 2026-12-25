<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require "/var/www/library-config/db.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";
$editBook = null;

// Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid security token. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "save") {

        $bookId = (int)($_POST["book_id"] ?? 0);
        $title = trim($_POST["title"] ?? "");
        $author = trim($_POST["author"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $blockName = trim($_POST["block_name"] ?? "");
        $floorNumber = trim($_POST["floor_number"] ?? "");
        $sectionName = trim($_POST["section_name"] ?? "");
        $shelfNumber = trim($_POST["shelf_number"] ?? "");
        $rackNumber = trim($_POST["rack_number"] ?? "");
        $copies = filter_var(
            $_POST["available_copies"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $title === "" ||
            $author === "" ||
            $category === "" ||
            $copies === false ||
            $copies < 0 ||
            mb_strlen($title) > 150 ||
            mb_strlen($author) > 100 ||
            mb_strlen($category) > 80 ||
            mb_strlen($blockName) > 50 ||
            mb_strlen($floorNumber) > 20 ||
            mb_strlen($sectionName) > 50 ||
            mb_strlen($shelfNumber) > 50 ||
            mb_strlen($rackNumber) > 50
        ) {
            $message = "Please enter valid book details.";
            $messageType = "error";

        } elseif ($bookId > 0) {

            $stmt = $conn->prepare(
                "UPDATE books SET title=?, author=?, category=?, available_copies=?, block_name=?, floor_number=?, section_name=?, shelf_number=?, rack_number=? WHERE book_id=?"
            );

            $stmt->bind_param(
                "sssisssssi",
                $title,
                $author,
                $category,
                $copies,
                $blockName,
                $floorNumber,
                $sectionName,
                $shelfNumber,
                $rackNumber,
                $bookId
            );

            $stmt->execute();

            header("Location: admin-books.php?updated=1");
            exit();

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO books (title, author, category, available_copies, block_name, floor_number, section_name, shelf_number, rack_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssisssss",
                $title,
                $author,
                $category,
                $copies,
                $blockName,
                $floorNumber,
                $sectionName,
                $shelfNumber,
                $rackNumber
            );

            $stmt->execute();

            header("Location: admin-books.php?added=1");
            exit();
        }

    } elseif ($action === "delete") {

        $bookId = (int)($_POST["book_id"] ?? 0);

        if ($bookId <= 0) {
            $message = "Invalid book ID.";
            $messageType = "error";
        } else {

            $check = $conn->prepare(
                "SELECT COUNT(*) AS total FROM borrow_records WHERE book_id=?"
            );

            $check->bind_param("i", $bookId);
            $check->execute();

            $history = $check->get_result()->fetch_assoc();

            if ((int)$history["total"] > 0) {

                $message = "This book has borrowing history and cannot be deleted.";
                $messageType = "error";

            } else {

                $stmt = $conn->prepare(
                    "DELETE FROM books WHERE book_id=?"
                );

                $stmt->bind_param("i", $bookId);
                $stmt->execute();

                header("Location: admin-books.php?deleted=1");
                exit();
            }
        }
    }
}

// Success messages
if (isset($_GET["added"])) {
    $message = "Book added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Book updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Book deleted successfully!";
}

// Edit book
if (isset($_GET["edit"])) {

    $bookId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM books WHERE book_id=?"
    );

    $stmt->bind_param("i", $bookId);
    $stmt->execute();

    $editBook = $stmt->get_result()->fetch_assoc();
}

// Fetch all books
$result = $conn->query(
    "SELECT * FROM books ORDER BY book_id DESC"
);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Books | Library Admin</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f8f2e8;
    color: #39252a;
}

.navbar {
    background: #681f30;
    color: #fffaf0;
    padding: 18px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
}

.logo span {
    color: #e0bd7c;
}

.nav-links {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
}

.nav-links a {
    color: #fffaf0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.nav-links a:hover {
    color: #e0bd7c;
}

.container {
    max-width: 1250px;
    margin: 35px auto;
    padding: 0 22px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    color: #681f30;
    font-size: 29px;
    margin-bottom: 8px;
}

.page-heading p {
    color: #81736b;
}

.panel {
    background: #fffaf2;
    border: 1px solid #eadcc8;
    border-radius: 13px;
    padding: 25px;
    margin-bottom: 28px;
    box-shadow: 0 5px 18px rgba(80,40,40,.05);
}

.panel h2 {
    color: #681f30;
    font-size: 21px;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-size: 14px;
    font-weight: 600;
    color: #60434a;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddcbb8;
    border-radius: 7px;
    background: white;
    font-size: 14px;
    outline: none;
}

.form-group input:focus {
    border-color: #8b394e;
    box-shadow: 0 0 0 3px rgba(104,31,48,.08);
}

.form-actions {
    margin-top: 20px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    border: none;
    padding: 11px 19px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #681f30;
    color: white;
}

.btn-secondary {
    background: #e9ddcc;
    color: #4b3036;
}

.btn-edit {
    background: #e7d5a9;
    color: #543c18;
}

.btn-delete {
    background: #f3d8d8;
    color: #8a2525;
}

.btn:hover {
    opacity: .85;
}

.alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert.success {
    background: #e4f3e4;
    color: #276334;
}

.alert.error {
    background: #fbe4e4;
    color: #922d2d;
}

.search-box {
    width: 100%;
    max-width: 360px;
    padding: 12px;
    border: 1px solid #ddcbb8;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th {
    background: #681f30;
    color: #fffaf0;
    padding: 14px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px 14px;
    border-bottom: 1px solid #eee2d4;
    font-size: 14px;
}

tr:hover td {
    background: #fbf3e9;
}

.actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.actions form {
    display: inline;
}

.actions .btn {
    padding: 8px 12px;
    font-size: 12px;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81736b;
}

footer {
    text-align: center;
    padding: 25px;
    color: #8a7a70;
    border-top: 1px solid #e5d8c7;
    margin-top: 40px;
    font-size: 13px;
}

@media(max-width:650px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .page-heading h1 {
        font-size: 24px;
    }

    .panel {
        padding: 17px;
    }
}
</style>
</head>

<body>

<nav class="navbar">

    <div class="logo">
        📚 Library <span>Admin</span>
    </div>

    <div class="nav-links">
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="admin-books.php">Manage Books</a>
        <a href="admin-book-requests.php">Book Requests</a>
        <a href="admin-students.php">Students</a>
        <a href="admin-logout.php">Logout</a>
    </div>

</nav>

<main class="container">

    <div class="page-heading">
        <h1>📚 Manage Library Books</h1>
        <p>Add, update and manage your library collection.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <section class="panel">

        <h2>
            <?= $editBook ? "✏️ Edit Book Details" : "➕ Add New Book" ?>
        </h2>

        <form method="POST" action="admin-books.php">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="book_id"
                   value="<?= e($editBook["book_id"] ?? 0) ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" name="title"
                           maxlength="150" required
                           placeholder="Enter book title"
                           value="<?= e($editBook["title"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author"
                           maxlength="100" required
                           placeholder="Enter author name"
                           value="<?= e($editBook["author"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category"
                           maxlength="80" required
                           placeholder="Enter category"
                           value="<?= e($editBook["category"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Available Copies</label>
                    <input type="number" name="available_copies"
                           min="0" required
                           placeholder="Enter available copies"
                           value="<?= e($editBook["available_copies"] ?? 1) ?>">
                </div>

                <div class="form-group">
                    <label>Block Name</label>
                    <input type="text" name="block_name" maxlength="50"
                           placeholder="Example: Main Library"
                           value="<?= e($editBook["block_name"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Floor Number</label>
                    <input type="text" name="floor_number" maxlength="20"
                           placeholder="Example: 1st Floor"
                           value="<?= e($editBook["floor_number"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="section_name" maxlength="50"
                           placeholder="Example: Computer Science"
                           value="<?= e($editBook["section_name"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Shelf Number</label>
                    <input type="text" name="shelf_number" maxlength="50"
                           placeholder="Example: Shelf A3"
                           value="<?= e($editBook["shelf_number"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Rack Number</label>
                    <input type="text" name="rack_number" maxlength="50"
                           placeholder="Example: Rack 02"
                           value="<?= e($editBook["rack_number"] ?? "") ?>">
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    <?= $editBook ? "Update Book" : "Add Book" ?>
                </button>

                <?php if ($editBook): ?>
                    <a href="admin-books.php" class="btn btn-secondary">
                        Cancel Edit
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </section>

    <section class="panel">

        <h2>📖 Book Collection</h2>

        <input type="text" id="bookSearch"
               class="search-box"
               placeholder="🔍 Search by title, author or category...">

        <div class="table-wrap">

            <table id="booksTable">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Available Copies</th>
                        <th>Shelf Location</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($book = $result->fetch_assoc()): ?>

                        <tr>

                            <td><?= (int)$book["book_id"] ?></td>

                            <td><?= e($book["title"]) ?></td>

                            <td><?= e($book["author"]) ?></td>

                            <td><?= e($book["category"]) ?></td>

                            <td><?= (int)$book["available_copies"] ?></td>

                            <td>
                                <?= e(implode(" | ", array_filter([
                                    $book["block_name"] ?? "",
                                    $book["floor_number"] ?? "",
                                    $book["section_name"] ?? "",
                                    $book["shelf_number"] ?? "",
                                    $book["rack_number"] ?? ""
                                ], function ($value) { return $value !== ""; }))) ?: "Not assigned" ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="admin-books.php?edit=<?= (int)$book["book_id"] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="admin-books.php"
                                          onsubmit="return confirm('Are you sure you want to delete this book?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete">

                                        <input type="hidden"
                                               name="book_id"
                                               value="<?= (int)$book["book_id"] ?>">

                                        <button type="submit"
                                                class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No books found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<footer>
    © 2026 Online Library Management System
    <br>
    Admin Book Management | All Rights Reserved
</footer>

<script>
document.getElementById("bookSearch").addEventListener("input", function() {

    const search = this.value.toLowerCase();

    document.querySelectorAll("#booksTable tbody tr").forEach(function(row) {

        row.style.display = row.innerText.toLowerCase().includes(search)
            ? ""
            : "none";

    });

});
</script>

</body>
</html>

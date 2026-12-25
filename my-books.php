<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require '/var/www/library-config/db.php';

$student_id = (int)$_SESSION['student_id'];

if (empty($_SESSION['my_books_csrf'])) {
    $_SESSION['my_books_csrf'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Student asks to return an approved book. Admin must confirm the physical return.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["my_books_csrf"], $_POST["csrf_token"])
    ) {
        http_response_code(403);
        die("Invalid security token. Please refresh the page.");
    }

    $requestId = filter_var($_POST["request_id"] ?? null, FILTER_VALIDATE_INT);

    if ($requestId === false || $requestId <= 0) {
        $message = "Invalid book request.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare(
            "UPDATE book_requests
             SET status = 'Return Requested'
             WHERE request_id = ? AND student_id = ? AND status = 'Approved'"
        );
        $stmt->bind_param("ii", $requestId, $student_id);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            $message = "Return request sent to the library admin. Please hand over the physical book.";
        } else {
            $message = "This book cannot be submitted for return. Refresh the page and check its status.";
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Current college-library request workflow
$stmt = $conn->prepare("
    SELECT br.request_id, br.request_date, br.status, br.issue_date,
           br.due_date, br.admin_remarks, b.title, b.author,
           b.block_name, b.floor_number, b.section_name, b.shelf_number, b.rack_number
    FROM book_requests br
    INNER JOIN books b ON br.book_id = b.book_id
    WHERE br.student_id = ?
    ORDER BY br.request_date DESC, br.request_id DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$requestResult = $stmt->get_result();

$requests = [];
while ($row = $requestResult->fetch_assoc()) {
    $requests[] = $row;
}
$stmt->close();

// Keep older borrowing history visible for records created before admin approval was introduced.
$oldStmt = $conn->prepare("
    SELECT br.borrow_id, b.title, b.author, br.borrow_date, br.return_date, br.status
    FROM borrow_records br
    INNER JOIN books b ON br.book_id = b.book_id
    WHERE br.student_id = ?
    ORDER BY br.borrow_date DESC
");
$oldStmt->bind_param("i", $student_id);
$oldStmt->execute();
$oldResult = $oldStmt->get_result();
$oldRecords = [];
while ($row = $oldResult->fetch_assoc()) {
    $oldRecords[] = $row;
}
$oldStmt->close();

$totalRequests = count($requests);
$pendingCount = 0;
$activeCount = 0;
$returnedCount = 0;

foreach ($requests as $request) {
    if ($request["status"] === "Pending") $pendingCount++;
    if ($request["status"] === "Approved" || $request["status"] === "Return Requested") $activeCount++;
    if ($request["status"] === "Returned") $returnedCount++;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function locationText($row) {
    $parts = [];
    foreach ([
        "Block" => $row["block_name"] ?? "",
        "Floor" => $row["floor_number"] ?? "",
        "Section" => $row["section_name"] ?? "",
        "Shelf" => $row["shelf_number"] ?? "",
        "Rack" => $row["rack_number"] ?? ""
    ] as $label => $value) {
        if (trim((string)$value) !== "") $parts[] = $label . ": " . $value;
    }
    return $parts ? implode(" · ", $parts) : "Location not assigned yet";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Books | Online Library</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',Arial,sans-serif;background:linear-gradient(rgba(25,13,17,.76),rgba(25,13,17,.82)),url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2200&q=85');background-size:cover;background-position:center;background-attachment:fixed;min-height:100vh;color:#35232a}
.navbar{background:#581b2c;padding:18px 7%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px}
.logo{color:#f7e8c8;font-size:23px;font-weight:bold;letter-spacing:1px}
.nav-links{display:flex;gap:25px;flex-wrap:wrap}
.nav-links a{color:#fff4e5;text-decoration:none;font-size:14px}.nav-links a:hover{color:#e8c77c}
.hero{text-align:center;padding:45px 20px 30px;color:white}.hero h1{font-size:36px;margin-bottom:10px}.hero p{color:#f3dfc5}
.container{width:92%;max-width:1250px;margin:0 auto 45px;padding:28px;background:rgba(255,247,235,.97);border-radius:18px;box-shadow:0 15px 45px rgba(0,0,0,.3)}
.alert{padding:13px 16px;border-radius:8px;margin-bottom:20px}.alert.success{background:#e4f3e4;color:#276334}.alert.error{background:#fbe4e4;color:#922d2d}
.summary{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:28px}
.summary-card{padding:20px;border-radius:13px;text-align:center;background:#fffaf2;border:1px solid #ead8c1}
.summary-card h3{color:#785d61;font-size:14px;margin-bottom:9px}.summary-card p{color:#681f35;font-size:29px;font-weight:bold}
.section-title{color:#581b2c;font-size:24px;margin:12px 0 18px}
.search-box{width:100%;padding:13px 16px;border:1px solid #ddc8b3;border-radius:9px;margin-bottom:20px;font-size:15px;background:#fffdf8}
.book-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(235px,1fr));gap:20px}
.book-card{background:#fffdf8;border-radius:13px;overflow:hidden;border:1px solid #eadbc8;box-shadow:0 5px 15px rgba(70,30,40,.08)}
.book-cover{height:165px;background:#eadfce;display:flex;justify-content:center;align-items:center;overflow:hidden}
.book-cover img{width:100%;height:100%;object-fit:contain}.book-placeholder{font-size:60px}
.book-info{padding:17px}.book-info h3{color:#581b2c;font-size:17px;margin-bottom:7px}.author{color:#806d68;font-size:13px;margin-bottom:12px}
.detail{font-size:13px;color:#59474a;margin:8px 0;line-height:1.5;overflow-wrap:anywhere}
.location{background:#f5eddf;border-radius:7px;padding:9px;margin:10px 0;font-size:12px;color:#61474b;line-height:1.5}
.status{display:inline-block;padding:6px 11px;border-radius:20px;font-size:12px;font-weight:bold;margin:8px 0}
.Pending{color:#805800;background:#fff0c9}.Approved{color:#246334;background:#dcefe0}.Rejected{color:#922d2d;background:#f8dddd}.Return-Requested{color:#28558a;background:#dce8f8}.Returned{color:#59427d;background:#e8e2f2}
.return-btn,.browse-btn{display:inline-block;width:100%;text-align:center;background:#681f35;color:white;border:0;padding:11px;border-radius:7px;cursor:pointer;font-size:13px;font-weight:bold;text-decoration:none;margin-top:9px}
.return-btn:hover,.browse-btn:hover{background:#8a3049}
.note{font-size:12px;color:#806d68;margin-top:9px;line-height:1.45}
.empty-state{text-align:center;padding:35px 15px;color:#806d68}.empty-state .icon{font-size:55px;margin-bottom:10px}.empty-state h3{color:#581b2c;margin-bottom:8px}
.history{width:100%;border-collapse:collapse;min-width:650px}.table-wrap{overflow-x:auto}th{background:#681f30;color:#fffaf0;padding:12px;text-align:left;font-size:13px}td{padding:12px;border-bottom:1px solid #eee2d4;font-size:13px}
footer{text-align:center;color:#f5e6d0;padding:24px;font-size:13px}
@media(max-width:700px){.summary{grid-template-columns:1fr}.hero h1{font-size:28px}.container{width:95%;padding:17px}.navbar{justify-content:center}.nav-links{justify-content:center;gap:14px}}
</style>
</head>
<body>
<nav class="navbar">
  <div class="logo">📚 MY LIBRARY</div>
  <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="books.php">Browse Books</a>
    <a href="my-books.php">My Books</a>
    <a href="logout.php">Logout</a>
  </div>
</nav>

<section class="hero">
  <h1>My Book Collection</h1>
  <p>Track your requests, issued books and returns.</p>
</section>

<main class="container">
  <?php if ($message !== ""): ?>
    <div class="alert <?= e($messageType) ?>"><?= e($message) ?></div>
  <?php endif; ?>

  <section class="summary">
    <div class="summary-card"><h3>Total Requests</h3><p><?= $totalRequests ?></p></div>
    <div class="summary-card"><h3>Pending Requests</h3><p><?= $pendingCount ?></p></div>
    <div class="summary-card"><h3>Currently Issued / Return Requested</h3><p><?= $activeCount ?></p></div>
  </section>

  <h2 class="section-title">Your Book Requests</h2>
  <input type="text" class="search-box" id="bookSearch" placeholder="🔍 Search by title, author or status..." oninput="searchBooks()">

  <?php if ($totalRequests > 0): ?>
    <div class="book-grid" id="bookGrid">
      <?php foreach ($requests as $book): ?>
        <?php
          $coverUrl = "https://covers.openlibrary.org/b/title/" . rawurlencode($book["title"]) . "-L.jpg?default=false";
          $statusClass = str_replace(" ", "-", $book["status"]);
        ?>
        <article class="book-card">
          <div class="book-cover">
            <img src="<?= e($coverUrl) ?>" alt="Book cover" onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
            <div class="book-placeholder" style="display:none">📖</div>
          </div>
          <div class="book-info">
            <h3><?= e($book["title"]) ?></h3>
            <p class="author">By <?= e($book["author"]) ?></p>
            <p class="detail"><strong>Request #:</strong> <?= (int)$book["request_id"] ?></p>
            <p class="detail"><strong>Requested:</strong> <?= e($book["request_date"]) ?></p>
            <p class="detail"><strong>Issue date:</strong> <?= e($book["issue_date"] ?: "—") ?></p>
            <p class="detail"><strong>Due date:</strong> <?= e($book["due_date"] ?: "—") ?></p>
            <?php if ($book["status"] === "Approved" && !empty($book["due_date"]) && $book["due_date"] < date("Y-m-d")): ?>
              <p class="detail"><strong>Overdue:</strong> <span style="color:#a12626;font-weight:bold">Please return this book</span></p>
            <?php endif; ?>
            <span class="status <?= e($statusClass) ?>">● <?= e($book["status"]) ?></span>
            <div class="location">📍 <?= e(locationText($book)) ?></div>
            <?php if (!empty($book["admin_remarks"])): ?>
              <p class="note"><strong>Admin note:</strong> <?= e($book["admin_remarks"]) ?></p>
            <?php endif; ?>

            <?php if ($book["status"] === "Approved"): ?>
              <form method="POST" onsubmit="return confirm('Send a return request to the library admin? Please hand over the physical book to the library.');">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["my_books_csrf"]) ?>">
                <input type="hidden" name="request_id" value="<?= (int)$book["request_id"] ?>">
                <button type="submit" class="return-btn">Request Return</button>
              </form>
            <?php elseif ($book["status"] === "Return Requested"): ?>
              <p class="note">Your return request is waiting for admin confirmation. Please hand over the physical book.</p>
            <?php elseif ($book["status"] === "Returned"): ?>
              <p class="note" style="color:#28623c;font-weight:bold">✓ Return confirmed by library admin.</p>
            <?php elseif ($book["status"] === "Rejected"): ?>
              <p class="note">This request was not approved. You can submit a new request if copies are available.</p>
            <?php else: ?>
              <p class="note">Waiting for library admin approval. No copy has been issued yet.</p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state"><div class="icon">📚</div><h3>No Book Requests Yet</h3><p>Browse the collection and request a book to borrow.</p><a class="browse-btn" href="books.php">Browse Books</a></div>
  <?php endif; ?>

  <?php if (count($oldRecords) > 0): ?>
    <h2 class="section-title" style="margin-top:35px">Previous Borrowing Records</h2>
    <div class="table-wrap">
      <table class="history">
        <thead><tr><th>Book</th><th>Borrow Date</th><th>Return Date</th><th>Old Record Status</th></tr></thead>
        <tbody>
        <?php foreach ($oldRecords as $old): ?>
          <tr>
            <td><strong><?= e($old["title"]) ?></strong><br><span class="note"><?= e($old["author"]) ?></span></td>
            <td><?= e($old["borrow_date"] ?: "—") ?></td>
            <td><?= e($old["return_date"] ?: "—") ?></td>
            <td><?= e($old["status"]) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>

<footer>© <?= date("Y") ?> Online Library Management System. All Rights Reserved.</footer>
<script>
function searchBooks() {
  const filter = document.getElementById("bookSearch").value.toLowerCase();
  document.querySelectorAll("#bookGrid .book-card").forEach(card => {
    card.style.display = card.innerText.toLowerCase().includes(filter) ? "" : "none";
  });
}
</script>
</body>
</html>

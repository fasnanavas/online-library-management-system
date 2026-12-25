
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

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid security token. Please refresh the page.");
    }

    $requestId = filter_var(
        $_POST["request_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";
    $remarks = trim($_POST["admin_remarks"] ?? "");

    if ($requestId === false || $requestId <= 0 || mb_strlen($remarks) > 255) {
        $message = "Invalid request details.";
        $messageType = "error";
    } else {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT request_id, book_id, student_id, status, due_date
                 FROM book_requests
                 WHERE request_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $requestId);
            $stmt->execute();

            $request = $stmt->get_result()->fetch_assoc();

            if (!$request) {
                throw new Exception("Book request not found.");
            }

            // APPROVE REQUEST
            if ($action === "approve") {

                $issueDate = $_POST["issue_date"] ?? "";
                $dueDate = $_POST["due_date"] ?? "";

                $validIssue = DateTime::createFromFormat("!Y-m-d", $issueDate);
                $validDue = DateTime::createFromFormat("!Y-m-d", $dueDate);

                if ($request["status"] !== "Pending") {
                    throw new Exception("Only pending requests can be approved.");
                }

                if (
                    !$validIssue ||
                    $validIssue->format("Y-m-d") !== $issueDate ||
                    !$validDue ||
                    $validDue->format("Y-m-d") !== $dueDate ||
                    $dueDate < $issueDate
                ) {
                    throw new Exception("Enter valid issue and due dates.");
                }

                $bookStmt = $conn->prepare(
                    "SELECT available_copies
                     FROM books
                     WHERE book_id = ?
                     FOR UPDATE"
                );

                $bookStmt->bind_param("i", $request["book_id"]);
                $bookStmt->execute();

                $book = $bookStmt->get_result()->fetch_assoc();

                if (!$book || (int)$book["available_copies"] < 1) {
                    throw new Exception("No available copies remain.");
                }

                $updateBook = $conn->prepare(
                    "UPDATE books
                     SET available_copies = available_copies - 1
                     WHERE book_id = ? AND available_copies > 0"
                );

                $updateBook->bind_param("i", $request["book_id"]);
                $updateBook->execute();

                if ($updateBook->affected_rows !== 1) {
                    throw new Exception("Could not reserve book.");
                }

                $updateRequest = $conn->prepare(
                    "UPDATE book_requests
                     SET status = 'Approved',
                         issue_date = ?,
                         due_date = ?,
                         admin_remarks = ?
                     WHERE request_id = ? AND status = 'Pending'"
                );

                $updateRequest->bind_param(
                    "sssi",
                    $issueDate,
                    $dueDate,
                    $remarks,
                    $requestId
                );

                $updateRequest->execute();

                if ($updateRequest->affected_rows !== 1) {
                    throw new Exception("Request could not be approved.");
                }

                $message = "Book request approved successfully.";
            }

            // REJECT REQUEST
            elseif ($action === "reject") {

                if ($request["status"] !== "Pending") {
                    throw new Exception("Only pending requests can be rejected.");
                }

                $update = $conn->prepare(
                    "UPDATE book_requests
                     SET status = 'Rejected', admin_remarks = ?
                     WHERE request_id = ? AND status = 'Pending'"
                );

                $update->bind_param("si", $remarks, $requestId);
                $update->execute();

                if ($update->affected_rows !== 1) {
                    throw new Exception("Request could not be rejected.");
                }

                $message = "Book request rejected.";
            }

            // CONFIRM RETURN AND CALCULATE FINE
            elseif ($action === "confirm_return") {

                if ($request["status"] !== "Return Requested") {
                    throw new Exception("Only return-requested books can be returned.");
                }

                if (empty($request["due_date"])) {
                    throw new Exception("Due date is missing.");
                }

                $timezone = new DateTimeZone("Asia/Kolkata");
                $today = new DateTimeImmutable("today", $timezone);

                $dueDate = DateTimeImmutable::createFromFormat(
                    "!Y-m-d",
                    $request["due_date"],
                    $timezone
                );

                if (!$dueDate || $dueDate->format("Y-m-d") !== $request["due_date"]) {
                    throw new Exception("Invalid due date.");
                }

                $overdueDays = max(
                    0,
                    (int)$dueDate->diff($today)->format("%r%a")
                );

                $finePerDay = 5.00;
                $fineAmount = $overdueDays * $finePerDay;
                $returnedDate = $today->format("Y-m-d");

                // Lock book record
                $bookStmt = $conn->prepare(
                    "SELECT book_id FROM books
                     WHERE book_id = ?
                     FOR UPDATE"
                );

                $bookStmt->bind_param("i", $request["book_id"]);
                $bookStmt->execute();

                if (!$bookStmt->get_result()->fetch_assoc()) {
                    throw new Exception("Book record not found.");
                }

                // Save fine when overdue
                if ($overdueDays > 0) {

                    $fineStmt = $conn->prepare(
                        "INSERT INTO book_fines
                        (request_id, student_id, book_id,
                         due_date, returned_date, overdue_days,
                         fine_per_day, fine_amount, payment_status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Unpaid')"
                    );

                    $fineStmt->bind_param(
                        "iiissidd",
                        $request["request_id"],
                        $request["student_id"],
                        $request["book_id"],
                        $request["due_date"],
                        $returnedDate,
                        $overdueDays,
                        $finePerDay,
                        $fineAmount
                    );

                    if (!$fineStmt->execute()) {
                        throw new Exception("Fine record could not be saved.");
                    }
                }

                // Increase available copy count
                $updateBook = $conn->prepare(
                    "UPDATE books
                     SET available_copies = available_copies + 1
                     WHERE book_id = ?"
                );

                $updateBook->bind_param("i", $request["book_id"]);
                $updateBook->execute();

                if ($updateBook->affected_rows !== 1) {
                    throw new Exception("Available copy count could not be updated.");
                }

                // Update request status
                $updateRequest = $conn->prepare(
                    "UPDATE book_requests
                     SET status = 'Returned', admin_remarks = ?
                     WHERE request_id = ? AND status = 'Return Requested'"
                );

                $updateRequest->bind_param("si", $remarks, $requestId);
                $updateRequest->execute();

                if ($updateRequest->affected_rows !== 1) {
                    throw new Exception("Return status could not be updated.");
                }

                if ($overdueDays > 0) {
                    $message = "Return confirmed. Fine: Rs. " .
                        number_format($fineAmount, 2) .
                        " for " . $overdueDays .
                        " overdue day(s). Payment: Unpaid.";
                } else {
                    $message = "Return confirmed. No overdue fine.";
                }
            }

            else {
                throw new Exception("Unknown action.");
            }

            $conn->commit();
            $messageType = "success";

        } catch (Throwable $ex) {

            $conn->rollback();

            error_log("Library request error: " . $ex->getMessage());

            $message = "Operation failed: " . $ex->getMessage();
            $messageType = "error";
        }
    }
}

// FETCH REQUESTS AND FINE DETAILS
$sql = "SELECT
            br.request_id,
            br.request_date,
            br.status,
            br.issue_date,
            br.due_date,
            br.admin_remarks,
            s.name AS student_name,
            s.email AS student_email,
            b.title AS book_title,
            b.author AS book_author,
            b.available_copies,
            bf.overdue_days,
            bf.fine_amount,
            bf.payment_status

        FROM book_requests br

        INNER JOIN students s
            ON br.student_id = s.student_id

        INNER JOIN books b
            ON br.book_id = b.book_id

        LEFT JOIN book_fines bf
            ON br.request_id = bf.request_id

        ORDER BY
            CASE br.status
                WHEN 'Pending' THEN 1
                WHEN 'Return Requested' THEN 2
                WHEN 'Approved' THEN 3
                ELSE 4
            END,
            br.request_date DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Book Requests | Library Admin</title>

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
    gap: 20px;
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
    max-width: 1500px;
    margin: 35px auto;
    padding: 0 22px;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #681f30;
    font-size: 29px;
    margin-bottom: 8px;
}

.heading p {
    color: #81736b;
}

.panel {
    background: #fffaf2;
    border: 1px solid #eadcc8;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(80,40,40,.05);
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

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1200px;
}

th {
    background: #681f30;
    color: #fffaf0;
    padding: 13px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #eee2d4;
    font-size: 13px;
    vertical-align: top;
}

tr:hover td {
    background: #fbf3e9;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.Pending {
    background: #fff0c9;
    color: #805800;
}

.Approved {
    background: #dcefe0;
    color: #246334;
}

.Rejected {
    background: #f8dddd;
    color: #922d2d;
}

.Return-Requested {
    background: #dce8f8;
    color: #28558a;
}

.Returned {
    background: #e8e2f2;
    color: #59427d;
}

.action-form {
    display: grid;
    gap: 7px;
    min-width: 185px;
}

.action-form input[type=date],
.action-form input[type=text] {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddcbb8;
    border-radius: 6px;
    background: #fff;
    font-size: 12px;
}

.btn {
    border: 0;
    padding: 8px 11px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
}

.approve {
    background: #dcefe0;
    color: #246334;
}

.reject {
    background: #f8dddd;
    color: #922d2d;
}

.return {
    background: #e7d5a9;
    color: #543c18;
}

.muted {
    color: #81736b;
}

.fine-amount {
    color: #922d2d;
    font-weight: bold;
    font-size: 15px;
}

.empty {
    text-align: center;
    padding: 30px;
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

    .heading h1 {
        font-size: 24px;
    }

    .panel {
        padding: 14px;
    }

    .navbar {
        align-items: flex-start;
    }

    .nav-links {
        gap: 12px;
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

    <div class="heading">
        <h1>📋 Student Book Requests</h1>
        <p>
            Review requests, approve borrowing, confirm returns
            and manage overdue fines.
        </p>
    </div>

    <?php if ($message !== ""): ?>

        <div class="alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <section class="panel">

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Student</th>
                        <th>Book</th>
                        <th>Requested On</th>
                        <th>Status</th>
                        <th>Issue / Due Date</th>
                        <th>Fine Details</th>
                        <th>Admin Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= (int)$row["request_id"] ?>
                            </td>

                            <td>
                                <strong><?= e($row["student_name"]) ?></strong>
                                <br>
                                <span class="muted">
                                    <?= e($row["student_email"]) ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= e($row["book_title"]) ?></strong>
                                <br>
                                <span class="muted">
                                    <?= e($row["book_author"]) ?>
                                </span>
                                <br>
                                <span class="muted">
                                    Available: <?= (int)$row["available_copies"] ?>
                                </span>
                            </td>

                            <td>
                                <?= e($row["request_date"]) ?>
                            </td>

                            <td>

                                <span class="status <?= e(str_replace(' ', '-', $row["status"])) ?>">
                                    <?= e($row["status"]) ?>
                                </span>

                                <?php if (!empty($row["admin_remarks"])): ?>
                                    <br>
                                    <small class="muted">
                                        Note: <?= e($row["admin_remarks"]) ?>
                                    </small>
                                <?php endif; ?>

                            </td>

                            <td>
                                Issue: <?= e($row["issue_date"] ?: "—") ?>
                                <br>
                                Due: <?= e($row["due_date"] ?: "—") ?>
                            </td>

                            <td>

                                <?php if ($row["fine_amount"] !== null): ?>

                                    <span class="fine-amount">
                                        ₹<?= number_format((float)$row["fine_amount"], 2) ?>
                                    </span>

                                    <br>

                                    <span class="muted">
                                        <?= (int)$row["overdue_days"] ?> overdue day(s)
                                    </span>

                                    <br>

                                    <span class="status <?= $row["payment_status"] === "Paid" ? "Approved" : "Pending" ?>">
                                        <?= e($row["payment_status"]) ?>
                                    </span>

                                <?php else: ?>

                                    <span class="muted">No fine</span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($row["status"] === "Pending"): ?>

                                    <form method="POST" class="action-form">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="request_id"
                                               value="<?= (int)$row["request_id"] ?>">

                                        <label class="muted">Issue date</label>

                                        <input type="date"
                                               name="issue_date"
                                               value="<?= e(date("Y-m-d")) ?>"
                                               required>

                                        <label class="muted">Due date</label>

                                        <input type="date"
                                               name="due_date"
                                               value="<?= e(date("Y-m-d", strtotime("+14 days"))) ?>"
                                               min="<?= e(date("Y-m-d")) ?>"
                                               required>

                                        <input type="text"
                                               name="admin_remarks"
                                               maxlength="255"
                                               placeholder="Optional admin remark">

                                        <button class="btn approve"
                                                type="submit"
                                                name="action"
                                                value="approve">
                                            ✓ Approve
                                        </button>

                                        <button class="btn reject"
                                                type="submit"
                                                name="action"
                                                value="reject"
                                                onclick="return confirm('Reject this book request?')">
                                            ✕ Reject
                                        </button>

                                    </form>

                                <?php elseif ($row["status"] === "Return Requested"): ?>

                                    <form method="POST"
                                          class="action-form"
                                          onsubmit="return confirm('Confirm that this physical book has been returned?')">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="request_id"
                                               value="<?= (int)$row["request_id"] ?>">

                                        <input type="text"
                                               name="admin_remarks"
                                               maxlength="255"
                                               placeholder="Optional return remark">

                                        <button class="btn return"
                                                type="submit"
                                                name="action"
                                                value="confirm_return">
                                            ✓ Confirm Return
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="muted">
                                        No action required
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            No book requests found yet.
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
    Admin Book Requests | All Rights Reserved
</footer>

</body>
</html>

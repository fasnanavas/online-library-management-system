<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require "/var/www/library-config/db.php";

$result = $conn->query(
    "SELECT student_id, name, email FROM students ORDER BY student_id DESC"
);

$adminName = htmlspecialchars(
    $_SESSION["admin_name"] ?? "Admin",
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registered Students | Library Admin</title>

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
    max-width: 1150px;
    margin: 40px auto;
    padding: 0 22px;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #681f30;
    margin-bottom: 10px;
}

.heading p {
    color: #81736b;
}

.panel {
    background: #fffaf2;
    padding: 25px;
    border: 1px solid #eadcc8;
    border-radius: 13px;
    box-shadow: 0 5px 18px rgba(80,40,40,.06);
}

.panel h2 {
    color: #681f30;
    margin-bottom: 20px;
}

.search {
    width: 100%;
    max-width: 350px;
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
    min-width: 550px;
}

th {
    background: #681f30;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 14px;
    border-bottom: 1px solid #eadcc8;
}

tr:hover td {
    background: #fbf3e9;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81736b;
}

footer {
    text-align: center;
    padding: 25px;
    margin-top: 40px;
    color: #8a7a70;
    border-top: 1px solid #e5d8c7;
}

@media(max-width: 600px) {
    .panel {
        padding: 15px;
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
        <a href="admin-students.php">Students</a>
        <a href="admin-logout.php">Logout</a>
    </div>
</nav>

<main class="container">

    <section class="heading">
        <h1>👨‍🎓 Registered Students</h1>
        <p>Welcome, <?= $adminName ?>! View your library's registered students.</p>
    </section>

    <section class="panel">

        <h2>Student Records</h2>

        <input
            type="text"
            id="studentSearch"
            class="search"
            placeholder="🔍 Search students by name or email..."
        >

        <div class="table-wrap">

            <table id="studentsTable">

                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($student = $result->fetch_assoc()): ?>

                    <tr>
                        <td><?= (int)$student["student_id"] ?></td>
                        <td><?= htmlspecialchars($student["name"], ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= htmlspecialchars($student["email"], ENT_QUOTES, "UTF-8") ?></td>
                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No registered students found.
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
    Admin Student Management | All Rights Reserved
</footer>

<script>
document.getElementById("studentSearch").addEventListener("input", function() {

    const search = this.value.toLowerCase();

    document.querySelectorAll("#studentsTable tbody tr").forEach(function(row) {
        row.style.display = row.innerText.toLowerCase().includes(search)
            ? ""
            : "none";
    });

});
</script>

</body>
</html>

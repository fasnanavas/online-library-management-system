
<?php
session_start();
require '/var/www/library-config/db.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT student_id, name, password FROM students WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $student = $result->fetch_assoc();

        if (password_verify($password, $student['password'])) {

            session_regenerate_id(true);

            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['student_name'] = $student['name'];

            header("Location: dashboard.php");
            exit();

        } else {
            $message = "Invalid email or password.";
            $message_type = "error";
        }

    } else {
        $message = "Invalid email or password.";
        $message_type = "error";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Login | The Literary Haven</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    background: #F5EBDD;
    font-family: 'DM Sans', sans-serif;
    color: #3D292D;
    display: flex;
    flex-direction: column;
}

.navbar {
    padding: 25px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    font-weight: 700;
    color: #702C42;
}

.logo span {
    color: #B58A62;
}

.nav-link {
    color: #702C42;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
}

.main {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 35px 20px 60px;
}

.login-container {
    width: 100%;
    max-width: 1050px;
    min-height: 590px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #FFFCF7;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(75, 35, 48, 0.12);
}

.welcome-panel {
    background: #702C42;
    color: #FFF9F1;
    padding: 65px 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
}

.welcome-panel::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 50%;
    bottom: -90px;
    right: -75px;
}

.eyebrow {
    color: #E2C49D;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 22px;
}

.welcome-panel h1 {
    font-family: 'Playfair Display', serif;
    font-size: 43px;
    line-height: 1.2;
    margin-bottom: 22px;
}

.welcome-panel p {
    color: #F1DFD6;
    font-size: 14px;
    line-height: 1.9;
    max-width: 360px;
}

.decorative-line {
    width: 65px;
    height: 3px;
    background: #D7B98E;
    margin: 28px 0;
}

.quote {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    color: #E8D2B7;
    font-size: 17px;
}

.form-panel {
    padding: 65px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-panel h2 {
    font-family: 'Playfair Display', serif;
    color: #702C42;
    font-size: 34px;
    margin-bottom: 10px;
}

.subtitle {
    color: #8C7774;
    font-size: 14px;
    margin-bottom: 35px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
    color: #49343A;
}

.input-group {
    margin-bottom: 22px;
}

input {
    width: 100%;
    padding: 15px 16px;
    border: 1px solid #E5D8CD;
    border-radius: 9px;
    background: #FFFCF7;
    color: #3D292D;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    transition: 0.25s;
}

input:focus {
    border-color: #702C42;
    box-shadow: 0 0 0 3px rgba(112,44,66,0.09);
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: #702C42;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
}

.login-btn {
    width: 100%;
    padding: 16px;
    background: #702C42;
    color: white;
    border: none;
    border-radius: 9px;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s;
    margin-top: 8px;
}

.login-btn:hover {
    background: #512031;
    transform: translateY(-2px);
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 13px;
}

.error {
    color: #8B1E32;
    background: #FBE7E9;
    border: 1px solid #EFC6CC;
}

.register-text {
    text-align: center;
    margin-top: 26px;
    color: #8C7774;
    font-size: 13px;
}

.register-text a {
    color: #702C42;
    font-weight: 700;
    text-decoration: none;
}

.register-text a:hover,
.nav-link:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    padding: 20px;
    color: #927C76;
    font-size: 12px;
}

@media(max-width: 750px) {
    .navbar {
        padding: 20px 6%;
    }

    .login-container {
        grid-template-columns: 1fr;
    }

    .welcome-panel {
        padding: 40px 30px;
        min-height: 270px;
    }

    .welcome-panel h1 {
        font-size: 32px;
    }

    .form-panel {
        padding: 40px 28px;
    }

    .form-panel h2 {
        font-size: 29px;
    }
}
</style>
</head>

<body>

<header class="navbar">
    <div class="logo">The Literary <span>Haven.</span></div>
    <a href="admin-login.php" class="nav-link">Admin Login →</a>
</header>

<main class="main">

<div class="login-container">

    <section class="welcome-panel">
        <div class="eyebrow">Your Digital Library</div>

        <h1>Every book opens a new world.</h1>

        <div class="decorative-line"></div>

        <p>
            Discover stories, explore knowledge and continue your
            reading journey with our online library.
        </p>

        <div class="decorative-line"></div>

        <div class="quote">
            "A room without books is like a body without a soul."
        </div>
    </section>

    <section class="form-panel">

        <h2>Welcome Back</h2>
        <p class="subtitle">Sign in to continue your reading journey.</p>

        <?php if ($message): ?>
            <div class="message error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="input-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="input-group">
                <label for="password">Password</label>

                <div class="password-box">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >Show</button>
                </div>
            </div>

            <button type="submit" class="login-btn">
                Sign In →
            </button>

        </form>

        <div class="register-text">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </div>

    </section>

</div>
</main>

<footer class="footer">
    © 2026 The Literary Haven. All rights reserved.
</footer>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".toggle-password");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>

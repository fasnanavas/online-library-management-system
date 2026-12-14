
<?php
require '/var/www/library-config/db.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT student_id FROM students WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();
        $existing = $check->get_result();

        if ($existing->num_rows > 0) {
            $message = "This email is already registered.";
            $message_type = "error";
        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO students (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now login.";
                $message_type = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Registration | The Literary Haven</title>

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
    padding: 22px 8%;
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
    font-size: 14px;
    font-weight: 700;
}

.main {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 30px 20px 55px;
}

.register-container {
    width: 100%;
    max-width: 1050px;
    min-height: 610px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #FFFCF7;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(75,35,48,0.12);
}

.welcome-panel {
    background: #702C42;
    color: #FFF9F1;
    padding: 60px 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.welcome-panel::after {
    content: "";
    position: absolute;
    width: 240px;
    height: 240px;
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 50%;
    bottom: -100px;
    right: -70px;
}

.eyebrow {
    color: #E2C49D;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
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
    padding: 55px;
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
    margin-bottom: 28px;
}

.input-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
    color: #49343A;
}

input {
    width: 100%;
    padding: 14px 16px;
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

.register-btn {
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
    margin-top: 7px;
}

.register-btn:hover {
    background: #512031;
    transform: translateY(-2px);
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.5;
}

.error {
    color: #8B1E32;
    background: #FBE7E9;
    border: 1px solid #EFC6CC;
}

.success {
    color: #27633F;
    background: #E8F5EA;
    border: 1px solid #C7E6CF;
}

.login-text {
    text-align: center;
    margin-top: 23px;
    color: #8C7774;
    font-size: 13px;
}

.login-text a {
    color: #702C42;
    font-weight: 700;
    text-decoration: none;
}

.footer {
    text-align: center;
    padding: 18px;
    color: #927C76;
    font-size: 12px;
}

@media(max-width: 750px) {
    .navbar {
        padding: 20px 6%;
    }

    .register-container {
        grid-template-columns: 1fr;
    }

    .welcome-panel {
        padding: 38px 30px;
        min-height: 260px;
    }

    .welcome-panel h1 {
        font-size: 32px;
    }

    .form-panel {
        padding: 38px 28px;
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
    <a href="login.php" class="nav-link">Student Login →</a>
</header>

<main class="main">

<div class="register-container">

    <section class="welcome-panel">
        <div class="eyebrow">Join Our Community</div>

        <h1>Begin your next reading adventure.</h1>

        <div class="decorative-line"></div>

        <p>
            Create your library account and explore a world
            of books, stories and endless knowledge.
        </p>

        <div class="decorative-line"></div>

        <div class="quote">
            "Today a reader, tomorrow a leader."
        </div>
    </section>

    <section class="form-panel">

        <h2>Create Account</h2>
        <p class="subtitle">Register to become a member of our library.</p>

        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <div class="input-group">
                <label for="name">Student Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="input-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    autocomplete="email"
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
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="toggle-password"
                        onclick="togglePassword('password', this)">Show</button>
                </div>
            </div>

            <div class="input-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-box">
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="toggle-password"
                        onclick="togglePassword('confirm_password', this)">Show</button>
                </div>
            </div>

            <button type="submit" class="register-btn">
                Create Account →
            </button>

        </form>

        <div class="login-text">
            Already have an account?
            <a href="login.php">Sign In</a>
        </div>

    </section>

</div>
</main>

<footer class="footer">
    © 2026 The Literary Haven. All rights reserved.
</footer>

<script>
function togglePassword(id, button) {
    const password = document.getElementById(id);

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


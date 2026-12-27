<?php
require_once "includes/db.php";
require_once "includes/auth.php";

$error = "";
$success = "";

// Basic email validation using the string operations in the PHP slides.
// The HTML email input also validates email syntax in the browser.
function validEmail($email) {
    if (strlen($email) > 255 || strpos($email, " ") !== false ||
        strpos($email, "\t") !== false || strpos($email, "\r") !== false ||
        strpos($email, "\n") !== false) {
        return false;
    }

    $at = strpos($email, "@");
    if ($at === false || $at === 0) {
        return false;
    }

    $name = substr($email, 0, $at);
    $domain = substr($email, $at + 1);

    if ($domain === "" || strpos($domain, "@") !== false ||
        strpos($domain, ".") === false ||
        str_starts_with($domain, ".") || str_ends_with($domain, ".") ||
        str_starts_with($name, ".") || str_ends_with($name, ".") ||
        strpos($email, "..") !== false) {
        return false;
    }

    return true;
}

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

// New accounts are listeners and can immediately sign in.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register"])) {
    $username = "";
    $email = "";
    $password = "";
    $confirm_password = "";

    if (isset($_POST["username"]) && gettype($_POST["username"]) === "string") {
        $username = trim($_POST["username"]);
    }
    if (isset($_POST["email"]) && gettype($_POST["email"]) === "string") {
        $email = trim($_POST["email"]);
    }
    if (isset($_POST["password"]) && gettype($_POST["password"]) === "string") {
        $password = $_POST["password"];
    }
    if (isset($_POST["confirm_password"]) && gettype($_POST["confirm_password"]) === "string") {
        $confirm_password = $_POST["confirm_password"];
    }

    if ($username === "" || $email === "" || $password === "" || $confirm_password === "") {
        $error = "Please fill in all fields.";
    } elseif (strlen($username) > 50) {
        $error = "Username cannot exceed 50 characters.";
    } elseif (!validEmail($email)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT username FROM users WHERE username = :username");
            $stmt->execute([":username" => $username]);
            $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_user) {
                $error = "This username is already taken.";
            } else {
                $stmt = $pdo->prepare("SELECT email FROM users WHERE email = :email");
                $stmt->execute([":email" => $email]);
                $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing_user) {
                    $error = "This email is already registered.";
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users
                            (username, email, password_hash, role, approval_status)
                            VALUES (:username, :email, :password_hash, 'listener', 'approved')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ":username" => $username,
                        ":email" => $email,
                        ":password_hash" => $password_hash
                    ]);
                    $success = "Account created successfully! You can now log in.";
                }
            }
        } catch (PDOException $e) {
            $error = "Could not create the account. Please check the information and try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | SINE</title>

    <link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/register.css">

</head>

<body class="auth-page">

    <main class="auth-card">

        <div class="auth-brand">

            <div class="auth-logo">
                SINE<span>.</span>
            </div>

            <div class="auth-neon"></div>

        </div>

        <p class="auth-tagline">
            RATE. REVIEW. COLLECT. CONNECT.
        </p>

        <div class="auth-heading">

            <h1>Create Account</h1>

            <p>Start building your music collection.</p>

        </div>

        <?php if ($error != "") { ?>

            <div class="auth-error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php } ?>

        <?php if ($success != "") { ?>

            <div class="auth-success">
                <?php echo htmlspecialchars($success); ?>

                <p>
                    <a href="login.php">Go to Login</a>
                </p>

            </div>

        <?php } ?>

        <?php if ($success == "") { ?>

            <form method="POST" action="register.php">

                <div class="form-group">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Choose a username"
                        maxlength="50"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="At least 8 characters"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <button
                    type="submit"
                    name="register"
                    class="auth-button"
                >
                    Create Account
                </button>

            </form>

        <?php } ?>

        <div class="auth-footer">

            <p>
                Already have an account?
                <a href="login.php">Sign In</a>
            </p>

            <a href="index.php" class="home-link">
                ← Back to Home
            </a>

        </div>

    </main>

</body>

</html>

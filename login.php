<?php
require_once "includes/db.php";
require_once "includes/auth.php";

$error = "";

// Redirect users who are already logged in.
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: admin/index.php");
    } elseif (isArtist()) {
        header("Location: artist/index.php");
    } else {
        header("Location: explore.php");
    }
    exit;
}

// Process login using a prepared statement and password verification.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login"])) {
    $login = "";
    $password = "";

    if (isset($_POST["identity"]) && gettype($_POST["identity"]) === "string") {
        $login = trim($_POST["identity"]);
    }
    if (isset($_POST["password"]) && gettype($_POST["password"]) === "string") {
        $password = $_POST["password"];
    }

    if ($login === "" || $password === "") {
        $error = "Please enter your username/email and password.";
    } else {
        try {
            $sql = "SELECT * FROM users
                    WHERE username = :username OR email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([":username" => $login, ":email" => $login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user["password_hash"])) {
                if (!in_array($user["role"], ["listener", "artist", "admin"])) {
                    $error = "This account has an invalid account role.";
                } else {
                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["role"] = $user["role"];
                    $_SESSION["approval_status"] = $user["approval_status"];

                    if ($user["role"] === "admin") {
                        header("Location: admin/index.php");
                    } elseif ($user["role"] === "artist") {
                        header("Location: artist/index.php");
                    } else {
                        header("Location: explore.php");
                    }
                    exit;
                }
            } else {
                $error = "Invalid username/email or password.";
            }
        } catch (PDOException $e) {
            $error = "Could not log in. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SINE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">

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
            Different lives, same frequencies.
        </p>


        <div class="auth-heading">

            <h1>Welcome Back</h1>

            <p>Your music journey continues here.</p>

        </div>


        <?php if ($error != "") { ?>

            <div class="auth-error">

                <?php echo htmlspecialchars($error); ?>

            </div>

        <?php } ?>


        <form method="POST" action="login.php">


            <div class="form-group">

                <label for="identity">
                    Username or Email
                </label>

                <input
                    type="text"
                    id="identity"
                    name="identity"
                    placeholder="Enter your username or email"
                    autocomplete="username"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button
                type="submit"
                name="login"
                class="auth-button"
            >
                Sign In
            </button>

        </form>


        <div class="auth-footer">

            <p>
                New to SINE?
                <a href="register.php">Create an account</a>
            </p>

            <a href="index.php" class="home-link">
                ← Back to Home
            </a>

        </div>

    </main>

</body>

</html>
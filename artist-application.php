<?php
require_once "includes/db.php";
require_once "includes/auth.php";

requireLogin();

function escapeHtml($value) {
    return htmlspecialchars((string) $value);
}

$error = "";
$success = "";
$artistName = "";
$userId = $_SESSION["user_id"];

// Load the account from the database instead of trusting submitted user data.
$userStmt = $pdo->prepare(
    "SELECT role, approval_status FROM users WHERE user_id = :user_id"
);
$userStmt->execute([":user_id" => $userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["artist_name"]) && gettype($_POST["artist_name"]) === "string") {
        $artistName = trim($_POST["artist_name"]);
    }

    if ($user["role"] === "artist") {
        $error = "Your account is already registered as an artist.";
    } elseif ($user["role"] !== "listener") {
        $error = "Only listener accounts can submit an artist application.";
    } elseif ($user["approval_status"] === "pending") {
        $error = "You already have an artist application awaiting approval.";
    } elseif ($artistName === "") {
        $error = "Please enter your artist or stage name.";
    } elseif (strlen($artistName) > 150) {
        $error = "Artist name cannot exceed 150 bytes.";
    } else {
        try {
            // Reuse the artist record if it is already linked to this account.
            $artistStmt = $pdo->prepare(
                "SELECT artist_id FROM artists WHERE user_id = :user_id"
            );
            $artistStmt->execute([":user_id" => $userId]);
            $existingArtist = $artistStmt->fetch(PDO::FETCH_ASSOC);

            if ($existingArtist) {
                $stmt = $pdo->prepare(
                    "UPDATE artists
                     INNER JOIN users ON artists.user_id = users.user_id
                     SET artists.artist_name = :artist_name
                     WHERE artists.artist_id = :artist_id
                     AND users.user_id = :user_id
                     AND users.role = 'listener'
                     AND users.approval_status <> 'pending'"
                );
                $stmt->execute([
                    ":artist_name" => $artistName,
                    ":artist_id" => $existingArtist["artist_id"],
                    ":user_id" => $userId
                ]);
            } else {
                // The SELECT ensures that only a current listener can create the linked row.
                $stmt = $pdo->prepare(
                    "INSERT INTO artists (artist_name, user_id)
                     SELECT :artist_name, user_id FROM users
                     WHERE user_id = :user_id
                     AND role = 'listener'
                     AND approval_status <> 'pending'"
                );
                $stmt->execute([
                    ":artist_name" => $artistName,
                    ":user_id" => $userId
                ]);
            }

            // Keep the existing listener role until an administrator approves.
            // Only an account with a linked artist record may become pending.
            $stmt = $pdo->prepare(
                "UPDATE users
                 INNER JOIN artists ON users.user_id = artists.user_id
                 SET users.approval_status = 'pending'
                 WHERE users.user_id = :user_id
                 AND users.role = 'listener'
                 AND users.approval_status <> 'pending'"
            );
            $stmt->execute([":user_id" => $userId]);

            $userStmt->execute([":user_id" => $userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $user["role"] === "listener" && $user["approval_status"] === "pending") {
                $_SESSION["approval_status"] = "pending";
                $success = "Your artist application has been submitted. An administrator must approve it before your account becomes an artist.";
            } else {
                $error = "Your application could not be submitted. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "Something went wrong while submitting your application. Please try again.";
        }
    }
}

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}
$isArtist = $user["role"] === "artist";
$isPending = $user["role"] === "listener" && $user["approval_status"] === "pending";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Application | SINE</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        .application-panel {
            max-width: 760px;
            background:
                radial-gradient(circle at 92% 8%, rgba(37, 82, 143, .22), transparent 48%),
                #0C1420;
            border: 1px solid rgba(92, 135, 178, .25);
            border-radius: 11px;
            padding: 30px;
        }

        .application-panel p {
            color: #91A1B5;
            font-size: 13px;
            line-height: 1.8;
        }

        .application-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 25px;
        }

        .application-form label {
            color: #DCE6F0;
            font-size: 13px;
            font-weight: 600;
        }

        .application-form input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px 14px;
            border: 1px solid rgba(92, 135, 178, .35);
            border-radius: 7px;
            outline: none;
            background: #101C2B;
            color: #F2F5F9;
            font: inherit;
        }

        .application-form input:focus {
            border-color: #5C87B2;
        }

        .application-submit {
            align-self: flex-start;
            margin-top: 10px;
            padding: 12px 20px;
            border: 1px solid #35669E;
            border-radius: 7px;
            background: #17325C;
            color: #F2F5F9;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .application-submit:hover {
            background: #25528F;
        }

        .application-message {
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid rgba(92, 135, 178, .35);
            border-radius: 7px;
            background: #101C2B;
            color: #C9DDF0;
            font-size: 13px;
            line-height: 1.7;
        }

        .application-back {
            display: inline-block;
            margin-top: 22px;
            color: #9BC2DD;
            text-decoration: none;
            font-size: 13px;
        }

        .application-back:hover {
            color: #F2F5F9;
        }
    </style>
</head>
<body class="admin-page">
<div class="admin-layout">

    <aside class="admin-sidebar">
        <a href="index.php" class="admin-brand">SINE<span>.</span></a>
        <p class="sidebar-label">MY SPACE</p>

        <nav class="admin-nav" aria-label="Profile navigation">
            <a href="profile.php"><span class="nav-icon">♙</span> Profile</a>
            <a href="profile/favoritealbums.php"><span class="nav-icon">♡</span> Favorite Albums</a>
            <a href="profile/tbl.php"><span class="nav-icon">◷</span> TBL</a>
            <a href="profile/myratings.php"><span class="nav-icon">★</span> My Ratings</a>
            <a href="profile/myreviews.php"><span class="nav-icon">▤</span> My Reviews</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="profile.php" class="logout-link">Back to Profile</a>
            <br><br>
            <a href="logout.php" class="logout-link">Sign Out</a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <span class="breadcrumb">SINE / MY SPACE / ARTIST APPLICATION</span>
                <h1>Artist Application</h1>
            </div>
            <div class="admin-status"><span></span> Member Space</div>
        </header>

        <section class="admin-content">
            <div class="admin-intro">
                <div>
                    <h2>Become a SINE Artist</h2>
                    <p>Apply to manage your artist profile and music catalogue on SINE.</p>
                </div>
            </div>

            <section class="admin-panel application-panel">
                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">ARTIST ACCESS</span>
                        <h3>Submit Your Application</h3>
                    </div>
                    <div class="panel-symbol">♬</div>
                </div>

                <?php if ($error !== '') { ?>
                    <div class="application-message"><?php echo escapeHtml($error); ?></div>
                <?php } ?>

                <?php if ($success !== '') { ?>
                    <div class="application-message"><?php echo escapeHtml($success); ?></div>
                <?php } ?>

                <?php if ($isArtist) { ?>
                    <div class="application-message">Your account is already registered as an artist.</div>
                <?php } elseif ($isPending) { ?>
                    <div class="application-message">Your artist application is currently pending admin approval. You can continue using your listener account while you wait.</div>
                <?php } elseif ($user['role'] !== 'listener') { ?>
                    <div class="application-message">Only listener accounts can submit an artist application.</div>
                <?php } elseif ($success === '') { ?>
                    <p>Enter the artist or stage name you want displayed in the SINE music catalogue. Your application will be reviewed by an administrator. You will keep your listener features while it is being reviewed.</p>

                    <form class="application-form" method="POST" action="artist-application.php">


                        <label for="artist_name">Artist / Stage Name</label>
                        <input
                            type="text"
                            id="artist_name"
                            name="artist_name"
                            maxlength="150"
                            required
                            placeholder="Enter your artist or band name"
                            value="<?php echo escapeHtml($artistName); ?>"
                        >

                        <button type="submit" class="application-submit">Submit Application</button>
                    </form>
                <?php } ?>

                <a href="profile.php" class="application-back">← Back to Profile</a>
            </section>
        </section>
    </main>
</div>
</body>
</html>

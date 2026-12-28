<?php
require_once "includes/db.php";
require_once "includes/auth.php";

requireLogin();

// Accept JPG, PNG and WebP pictures, checking both the name and the type.
function profilePictureExtension($upload) {
    $name = strtolower(basename($upload["name"]));
    $type = $upload["type"];
    if ($type === "image/jpeg" && (str_ends_with($name, ".jpg") || str_ends_with($name, ".jpeg"))) {
        return "jpg";
    }
    if ($type === "image/png" && str_ends_with($name, ".png")) {
        return "png";
    }
    if ($type === "image/webp" && str_ends_with($name, ".webp")) {
        return "webp";
    }
    return "";
}

$error = "";
$success = "";
$userId = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    try {
        if ($action === "save_picture") {
            if (!isset($_FILES["picture"]) || $_FILES["picture"]["error"] === UPLOAD_ERR_NO_FILE) {
                $error = "Please choose a picture first.";
            } elseif ($_FILES["picture"]["error"] !== UPLOAD_ERR_OK || $_FILES["picture"]["size"] > 5 * 1024 * 1024) {
                $error = "The picture could not be uploaded or is larger than 5 MB.";
            } else {
                $extension = profilePictureExtension($_FILES["picture"]);
                if ($extension === "") {
                    $error = "Please use a JPG, PNG or WebP picture.";
                } else {
                    // Create our own filename instead of using the submitted one.
                    $path = "uploads/profiles/profile_" . $userId . "_" . time() . "." . $extension;
                    if (move_uploaded_file($_FILES["picture"]["tmp_name"], $path)) {
                        $stmt = $pdo->prepare("UPDATE users SET profile_picture = :picture WHERE user_id = :user_id");
                        $stmt->execute([":picture" => $path, ":user_id" => $userId]);
                        $success = "Your profile picture has been updated.";
                    } else {
                        $error = "The picture could not be saved.";
                    }
                }
            }
        } elseif ($action === "delete_picture") {
            $stmt = $pdo->prepare("UPDATE users SET profile_picture = NULL WHERE user_id = :user_id");
            $stmt->execute([":user_id" => $userId]);
            $success = "Your profile picture has been deleted.";
        } elseif ($action === "save_bio") {
            $bio = "";
            if (isset($_POST["bio"]) && gettype($_POST["bio"]) === "string") {
                $bio = trim($_POST["bio"]);
            }
            if ($bio === "") {
                $error = "Please write your bio first.";
            } elseif (strlen($bio) > 2500) {
                // The form allows 500 characters; some characters use several bytes.
                $error = "Your bio is too long.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET bio = :bio WHERE user_id = :user_id");
                $stmt->execute([":bio" => $bio, ":user_id" => $userId]);
                $success = "Your bio has been updated.";
            }
        } elseif ($action === "delete_bio") {
            $stmt = $pdo->prepare("UPDATE users SET bio = NULL WHERE user_id = :user_id");
            $stmt->execute([":user_id" => $userId]);
            $success = "Your bio has been deleted.";
        } else {
            // PHP also empties $_POST when an upload is larger than the server allows.
            $error = "Nothing was saved. If you chose a picture, it may be too large.";
        }
    } catch (PDOException $e) {
        $error = "Your changes could not be saved. Please try again.";
    }
}

$stmt = $pdo->prepare("SELECT username, profile_picture, bio FROM users WHERE user_id = :user_id");
$stmt->execute([":user_id" => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$bio = $user["bio"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | SINE</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        .profile-sidebar { border-right: 1px solid rgba(92, 135, 178, 0.28); }
        img.admin-avatar { object-fit: cover; }
        .profile-nav a.active { border-left: 3px solid #5C87B2; }

        /* BUTTONS */
        .activity-button {
            display: inline-block;
            padding: 11px 19px;
            background: #17325C;
            border: 1px solid #35669E;
            border-radius: 7px;
            color: #F2F5F9;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }
        .activity-button:hover { background: #25528F; }

        .edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }
        .edit-grid .panel-heading h3 { margin: 0; }

        /* EDIT PROFILE */
        .edit-picture {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 130px;
            height: 130px;
            margin-bottom: 24px;
            object-fit: cover;
            background: #101C2B;
            border: 2px solid #5C87B2;
            border-radius: 50%;
            font-size: 44px;
            font-weight: 700;
        }
        .admin-form-group textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 13px 14px;
            background: #080E17;
            border: 1px solid #293D55;
            border-radius: 7px;
            color: #F2F5F9;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.6;
            resize: vertical;
        }
        .admin-form-group textarea:focus { border-color: #4388D5; outline: none; }
        .edit-delete { margin: 16px 0 0; }
        .edit-delete .delete-button { padding: 10px 14px; font-size: 12px; }

        @media (max-width: 950px) {
            .edit-grid { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
</head>

<body class="admin-page">

<div class="admin-layout">

    <aside class="admin-sidebar profile-sidebar">

        <a href="index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">MY SPACE</p>

        <nav class="admin-nav profile-nav" aria-label="Profile navigation">
            <a href="profile.php" class="active" aria-current="page">
                <span class="nav-icon">♙</span>
                Profile
            </a>
            <a href="profile/favoritealbums.php">
                <span class="nav-icon">♡</span>
                Favorite Albums
            </a>
            <a href="profile/tbl.php">
                <span class="nav-icon">◷</span>
                TBL
            </a>
            <a href="profile/myratings.php">
                <span class="nav-icon">★</span>
                My Ratings
            </a>
            <a href="profile/myreviews.php">
                <span class="nav-icon">▤</span>
                My Reviews
            </a>
        </nav>

        <div class="sidebar-bottom">

            <div class="admin-user">
                <?php if ($user["profile_picture"]) { ?>
                    <img class="admin-avatar" src="<?php echo htmlspecialchars($user["profile_picture"]); ?>" alt="">
                <?php } else { ?>
                    <div class="admin-avatar"><?php echo htmlspecialchars(strtoupper(substr($user["username"], 0, 1))); ?></div>
                <?php } ?>
                <div>
                    <strong><?php echo htmlspecialchars($user["username"]); ?></strong>
                    <small>Member</small>
                </div>
            </div>

            <a href="index.php" class="logout-link">Back to Website</a>
            <br><br>
            <a href="logout.php" class="logout-link">Sign Out</a>

        </div>

    </aside>

    <main class="admin-main">

        <header class="admin-topbar">
            <div>
                <span class="breadcrumb">SINE / MY SPACE</span>
                <h1>Edit Profile</h1>
            </div>
            <div class="admin-status"><span></span>Member Space</div>
        </header>

        <section class="admin-content">

            <div class="admin-intro">
                <div>
                    <h2>Your Profile</h2>
                    <p>Change your picture and your bio.</p>
                </div>
                <a class="activity-button" href="profile.php">Back to Profile</a>
            </div>

            <?php if ($error !== "") { ?>
                <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php } elseif ($success !== "") { ?>
                <div class="admin-alert success"><?php echo htmlspecialchars($success); ?></div>
            <?php } ?>

            <div class="edit-grid">

                <section class="admin-panel">
                    <div class="panel-heading"><h3>Profile Picture</h3></div>

                    <?php if ($user["profile_picture"]) { ?>
                        <img class="edit-picture" src="<?php echo htmlspecialchars($user["profile_picture"]); ?>" alt="Your profile picture">
                    <?php } else { ?>
                        <div class="edit-picture"><?php echo htmlspecialchars(strtoupper(substr($user["username"], 0, 1))); ?></div>
                    <?php } ?>

                    <form method="post" action="edit_profile.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_picture">
                        <div class="admin-form-group">
                            <label for="picture"><?php if ($user["profile_picture"]) { echo "Change picture"; } else { echo "Add a picture"; } ?></label>
                            <input type="file" id="picture" name="picture" accept="image/jpeg,image/png,image/webp" required>
                            <small>JPG, PNG or WebP, up to 5 MB.</small>
                        </div>
                        <button class="admin-primary-button" type="submit">Save picture</button>
                    </form>

                    <?php if ($user["profile_picture"]) { ?>
                        <form class="edit-delete" method="post" action="edit_profile.php">
                            <input type="hidden" name="action" value="delete_picture">
                            <button class="delete-button" type="submit">Delete picture</button>
                        </form>
                    <?php } ?>
                </section>

                <section class="admin-panel">
                    <div class="panel-heading"><h3>Bio</h3></div>

                    <form method="post" action="edit_profile.php">
                        <input type="hidden" name="action" value="save_bio">
                        <div class="admin-form-group">
                            <label for="bio"><?php if ($bio !== "") { echo "Change your bio"; } else { echo "Add a bio"; } ?></label>
                            <textarea id="bio" name="bio" rows="8" maxlength="500" placeholder="Tell other listeners about yourself." required><?php echo htmlspecialchars($bio); ?></textarea>
                            <small>Up to 500 characters.</small>
                        </div>
                        <button class="admin-primary-button" type="submit">Save bio</button>
                    </form>

                    <?php if ($bio !== "") { ?>
                        <form class="edit-delete" method="post" action="edit_profile.php">
                            <input type="hidden" name="action" value="delete_bio">
                            <button class="delete-button" type="submit">Delete bio</button>
                        </form>
                    <?php } ?>
                </section>

            </div>

        </section>

    </main>

</div>

</body>
</html>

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

$profileBase = "";
$profilePage = "profile";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | SINE</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/activity.css">
</head>

<body class="admin-page">

<div class="admin-layout">

    <?php require_once "includes/profile_sidebar.php"; ?>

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

            <div class="preview-grid">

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

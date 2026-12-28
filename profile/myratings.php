<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

// Only listeners and approved artists can open this page.
requireListenerFeatures();

// Show a rating as five stars, for example 3 becomes ★★★☆☆.
function activityStars($rating) {
    $stars = "";
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= "★";
        } else {
            $stars .= "☆";
        }
    }
    return $stars;
}

// Read the message left by the action file once, then clear it.
$message = $_SESSION["activity_message"] ?? "";
$message_type = $_SESSION["activity_message_type"] ?? "success";
$_SESSION["activity_message"] = "";

$user = ["username" => $_SESSION["username"], "profile_picture" => null];
$albums = [];

try {
    // The username and picture are shown in the sidebar.
    $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE user_id = :user_id");
    $stmt->execute([":user_id" => $_SESSION["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Show only albums that are still available in Explore.
    $stmt = $pdo->prepare(
        "SELECT a.album_id, a.title, a.release_date, a.cover_path,
                ar.artist_id, ar.artist_name, g.genre_name,
                activity.rating, activity.review_text
         FROM user_album_activity activity
         JOIN albums a ON activity.album_id = a.album_id
         JOIN artists ar ON a.artist_id = ar.artist_id
         JOIN genres g ON a.genre_id = g.genre_id
         LEFT JOIN users u ON ar.user_id = u.user_id
         WHERE activity.user_id = :user_id
         AND a.approval_status = 'approved'
         AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))
         AND activity.rating IS NOT NULL
         ORDER BY activity.updated_at DESC, a.title"
    );
    $stmt->execute([":user_id" => $_SESSION["user_id"]]);
    while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $albums[] = $album;
    }
} catch (PDOException $e) {
    $message = "Unable to load your albums.";
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Ratings | SINE</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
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

        /* ALBUM COVER AND DETAILS */
        .activity-cover {
            flex: 0 0 96px;
            width: 96px;
            height: 96px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #17325C;
            border-radius: 8px;
            color: #9BC2DD;
            font-size: 13px;
            letter-spacing: 3px;
            text-decoration: none;
        }
        .activity-cover img { width: 100%; height: 100%; object-fit: cover; }
        .activity-details { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .activity-details h3 { margin: 0 0 7px; font-size: 17px; }
        .activity-details h3 a { color: #F2F5F9; text-decoration: none; }
        .activity-details h3 a:hover { color: #9BC2DD; }
        .activity-details p { margin: 0; color: #91A1B5; font-size: 13px; }
        .activity-details p a { color: #9BC2DD; text-decoration: none; }
        .activity-details .activity-stars { margin-top: 9px; color: #9BC2DD; font-size: 18px; }
        .activity-stars span { color: #A8B6C8; font-size: 13px; }

        /* FULL LIST PAGES */
        .activity-list { display: grid; gap: 14px; }
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            padding: 18px;
            background: #0C1420;
            border: 1px solid rgba(92, 135, 178, 0.2);
            border-radius: 11px;
        }
        .activity-item:hover { border-color: #35669E; }
        .activity-actions { display: flex; flex-wrap: wrap; gap: 9px; }
        .activity-actions form { margin: 0; }
        .activity-actions .edit-button,
        .activity-actions .delete-button { padding: 10px 14px; font-size: 12px; font-family: inherit; }
        .activity-empty { text-align: center; padding: 45px 25px; }
        .activity-empty p { margin: 0 0 20px; color: #91A1B5; }

        @media (max-width: 650px) {
            .activity-item { flex-wrap: wrap; gap: 14px; }
            .activity-item .activity-cover { flex-basis: 72px; width: 72px; height: 72px; }
            .activity-actions { width: 100%; }
        }
    </style>
</head>

<body class="admin-page">

<div class="admin-layout">

    <aside class="admin-sidebar profile-sidebar">

        <a href="../index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">MY SPACE</p>

        <nav class="admin-nav profile-nav" aria-label="Profile navigation">
            <a href="../profile.php">
                <span class="nav-icon">♙</span>
                Profile
            </a>
            <a href="favoritealbums.php">
                <span class="nav-icon">♡</span>
                Favorite Albums
            </a>
            <a href="tbl.php">
                <span class="nav-icon">◷</span>
                TBL
            </a>
            <a href="myratings.php" class="active" aria-current="page">
                <span class="nav-icon">★</span>
                My Ratings
            </a>
            <a href="myreviews.php">
                <span class="nav-icon">▤</span>
                My Reviews
            </a>
        </nav>

        <div class="sidebar-bottom">

            <div class="admin-user">
                <?php if ($user["profile_picture"]) { ?>
                    <img class="admin-avatar" src="../<?php echo htmlspecialchars($user["profile_picture"]); ?>" alt="">
                <?php } else { ?>
                    <div class="admin-avatar"><?php echo htmlspecialchars(strtoupper(substr($user["username"], 0, 1))); ?></div>
                <?php } ?>
                <div>
                    <strong><?php echo htmlspecialchars($user["username"]); ?></strong>
                    <small>Member</small>
                </div>
            </div>

            <a href="../index.php" class="logout-link">Back to Website</a>
            <br><br>
            <a href="../logout.php" class="logout-link">Sign Out</a>

        </div>

    </aside>

    <main class="admin-main">

        <header class="admin-topbar">
            <div>
                <span class="breadcrumb">SINE / MY SPACE</span>
                <h1>My Ratings</h1>
            </div>
            <div class="admin-status"><span></span>Member Space</div>
        </header>

        <section class="admin-content">

            <div class="admin-intro">
                <div>
                    <h2>Your Ratings</h2>
                    <p>Every album you rated out of 5.</p>
                </div>
                <div class="artist-total">
                    <span>Total</span>
                    <strong><?php echo count($albums); ?></strong>
                </div>
            </div>

            <?php if ($message !== "") { ?>
                <div class="admin-alert <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php } ?>

            <?php if (count($albums) === 0) { ?>
                <div class="admin-panel activity-empty">
                    <p>You have not rated any albums yet.</p>
                    <a class="activity-button" href="../explore.php">Explore albums</a>
                </div>
            <?php } else { ?>
                <div class="activity-list">
                    <?php foreach ($albums as $album) { ?>
                        <article class="activity-item">
                            <a class="activity-cover" href="../album.php?id=<?php echo (int) $album["album_id"]; ?>">
                                <?php if ($album["cover_path"]) { ?>
                                    <img src="../<?php echo htmlspecialchars($album["cover_path"]); ?>" alt="<?php echo htmlspecialchars($album["title"]); ?> cover">
                                <?php } else { ?>
                                    <span>SINE</span>
                                <?php } ?>
                            </a>
                            <div class="activity-details">
                                <h3><a href="../album.php?id=<?php echo (int) $album["album_id"]; ?>"><?php echo htmlspecialchars($album["title"]); ?></a></h3>
                                <p><a href="../artist.php?id=<?php echo (int) $album["artist_id"]; ?>"><?php echo htmlspecialchars($album["artist_name"]); ?></a> · <?php echo htmlspecialchars($album["genre_name"]); ?> · <?php echo htmlspecialchars(substr($album["release_date"], 0, 4)); ?></p>
                                <p class="activity-stars"><?php echo activityStars($album["rating"]); ?> <span><?php echo (int) $album["rating"]; ?> / 5</span></p>
                            </div>
                            <div class="activity-actions">
                                <a class="edit-button" href="../album.php?id=<?php echo (int) $album["album_id"]; ?>#my-activity">Change rating</a>
                                <form method="post" action="../actions/rating.php">
                                    <input type="hidden" name="album_id" value="<?php echo (int) $album["album_id"]; ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="from" value="profile">
                                    <button class="delete-button" type="submit">Remove rating</button>
                                </form>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            <?php } ?>

        </section>

    </main>

</div>

</body>
</html>

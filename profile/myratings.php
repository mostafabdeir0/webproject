<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "../includes/activity.php";

requireListenerFeatures();

$message = activityGetMessage();
$albums = [];

try {
    $albums = activityList($pdo, "ratings");
} catch (PDOException $e) {
    $message = ["text" => "Unable to load your albums.", "type" => "error"];
}

$profileBase = "../";
$profilePage = "ratings";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Ratings | SINE</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/activity.css">
</head>

<body class="admin-page">

<div class="admin-layout">

    <?php require_once "../includes/profile_sidebar.php"; ?>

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

            <?php if ($message["text"] !== "") { ?>
                <div class="admin-alert <?php echo $message["type"]; ?>"><?php echo activityEscape($message["text"]); ?></div>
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
                                    <img src="../<?php echo activityEscape($album["cover_path"]); ?>" alt="<?php echo activityEscape($album["title"]); ?> cover">
                                <?php } else { ?>
                                    <span>SINE</span>
                                <?php } ?>
                            </a>
                            <div class="activity-details">
                                <h3><a href="../album.php?id=<?php echo (int) $album["album_id"]; ?>"><?php echo activityEscape($album["title"]); ?></a></h3>
                                <p><a href="../artist.php?id=<?php echo (int) $album["artist_id"]; ?>"><?php echo activityEscape($album["artist_name"]); ?></a> · <?php echo activityEscape($album["genre_name"]); ?> · <?php echo activityEscape(substr($album["release_date"], 0, 4)); ?></p>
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

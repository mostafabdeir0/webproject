<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

// Accept positive whole numbers using the string functions from the lectures.
function positiveInteger($value) {
    if (gettype($value) !== "string" || $value === "") {
        return false;
    }

    for ($i = 0; $i < strlen($value); $i++) {
        if (strpos("0123456789", substr($value, $i, 1)) === false) {
            return false;
        }
    }

    if ($value < 1 || $value > 2147483647) {
        return false;
    }

    return (int) $value;
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete_review"])) {
    $user_id = positiveInteger($_POST["user_id"] ?? "");
    $album_id = positiveInteger($_POST["album_id"] ?? "");

    if (!$user_id || !$album_id) {
        $message = "Invalid review selected.";
        $message_type = "error";
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT user_id FROM user_album_activity
                 WHERE user_id = :user_id AND album_id = :album_id
                 AND review_text IS NOT NULL AND TRIM(review_text) != ''"
            );
            $stmt->execute([":user_id" => $user_id, ":album_id" => $album_id]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $message = "Review not found.";
                $message_type = "error";
            } else {
                // Clear only the written review; leave rating, favorite and TBL intact.
                $stmt = $pdo->prepare(
                    "UPDATE user_album_activity SET review_text = NULL
                     WHERE user_id = :user_id AND album_id = :album_id"
                );
                $stmt->execute([":user_id" => $user_id, ":album_id" => $album_id]);
                $message = "Review deleted successfully.";
                $message_type = "success";
            }
        } catch (PDOException $e) {
            $message = "Could not delete the review.";
            $message_type = "error";
        }
    }
}

$sql = "SELECT
            user_album_activity.user_id,
            user_album_activity.album_id,
            user_album_activity.review_text,
            user_album_activity.rating,
            user_album_activity.updated_at,
            users.username,
            albums.title,
            artists.artist_name
        FROM user_album_activity
        INNER JOIN users
            ON user_album_activity.user_id = users.user_id
        INNER JOIN albums
            ON user_album_activity.album_id = albums.album_id
        INNER JOIN artists
            ON albums.artist_id = artists.artist_id
        WHERE user_album_activity.review_text IS NOT NULL
        AND TRIM(user_album_activity.review_text) != ''
        ORDER BY user_album_activity.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$reviews = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $reviews[] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Moderation | SINE</title>

    <link rel="stylesheet" href="../assets/css/admin.css">


<style>
.review-list {
    display: grid;
    gap: 16px;
    padding: 0 25px 25px;
}
.review-card {
    background: #0E1928;
    border: 1px solid rgba(92, 135, 178, 0.2);
    border-radius: 10px;
    padding: 20px;
}
.review-heading,
.review-footer {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
}
.review-heading h3 {
    margin: 0 0 6px;
    font-size: 17px;
}
.review-heading p,
.review-author {
    color: #91A1B5;
    margin: 0;
    font-size: 13px;
}
.review-rating {
    color: #9BC2DD;
    background: #14263C;
    border: 1px solid #203D5E;
    border-radius: 7px;
    padding: 7px 11px;
    white-space: nowrap;
    font-size: 12px;
}
.review-author { margin-top: 17px; }
.review-author strong { color: #DCE5EF; }
.review-text {
    color: #DCE5EF;
    font-size: 14px;
    line-height: 1.75;
    margin: 14px 0 20px;
    overflow-wrap: anywhere;
}
.review-footer {
    align-items: center;
    border-top: 1px solid rgba(92, 135, 178, 0.16);
    padding-top: 15px;
}
.review-footer small { color: #8195AD; }
.review-footer .delete-form { margin: 0; }
.review-footer .delete-button { padding: 9px 13px; }
@media (max-width: 650px) {
    .review-heading, .review-footer { align-items: stretch; flex-direction: column; }
}
</style>

</head>

<body class="admin-page">

<div class="admin-layout">

    

    <aside class="admin-sidebar">

        <a href="index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">ADMINISTRATION</p>

      <nav class="admin-nav">

    <a href="index.php">
        <span class="nav-icon">▦</span>
        Dashboard
    </a>

    <a href="users.php">
        <span class="nav-icon">♙</span>
        Users
    </a>

    <a href="artists.php">
        <span class="nav-icon">♬</span>
        Artists
    </a>

    <a href="artist_applications.php">
        <span class="nav-icon">✉</span>
        Artist Applications
    </a>

    <a href="albums.php">
        <span class="nav-icon">▣</span>
        Albums
    </a>

    <a href="approvals.php">
        <span class="nav-icon">✓</span>
        Album Approvals
    </a>

    <a href="genres.php">
        <span class="nav-icon">◈</span>
        Genres
    </a>

    <a href="tracks.php">
        <span class="nav-icon">♫</span>
        Tracks
    </a>

    <a href="reviews.php" class="active">
        <span class="nav-icon">☰</span>
        Reviews
    </a>

</nav>
        <div class="sidebar-bottom">
            <div class="admin-user">
                <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION["username"], 0, 1)); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
            <a href="../index.php" class="logout-link">Back to Website</a><br><br>
            <a href="../logout.php" class="logout-link">↪ Sign Out</a>
        </div>

    </aside>


    

    <main class="admin-main">

        <header class="admin-topbar">

            <div>

                <span class="breadcrumb">Administration / Community</span>
                <h1>Review Moderation</h1>

            </div>

            <div class="admin-status">
                <span></span>
                Admin Panel
            </div>

        </header>


        <section class="admin-content">

            <div class="admin-intro">

                <div>

                    <h2>Reviews</h2>

                    <p>
                        View and moderate reviews submitted by SINE listeners.
                    </p>

                </div>

                <div class="artist-total">

                    <span>Total Reviews</span>

                    <strong>
                        <?php echo count($reviews); ?>
                    </strong>

                </div>

            </div>


            <?php if ($message != "") { ?>

                <div class="admin-alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>


            <div class="admin-panel artist-table-panel">

                <div class="table-heading">

                    <div>

                        <span class="panel-overline">
                            COMMUNITY
                        </span>

                        <h3>Submitted Reviews</h3>

                    </div>

                    <span class="record-count">
                        <?php echo count($reviews); ?> records
                    </span>

                </div>


                <?php if (count($reviews) > 0) { ?>

                    <div class="review-list">

                        <?php foreach ($reviews as $review) { ?>

                            <div class="review-card">

                                <div class="review-heading">

                                    <div>

                                        <h3>
                                            <?php echo htmlspecialchars($review["title"]); ?>
                                        </h3>

                                        <p>
                                            <?php echo htmlspecialchars($review["artist_name"]); ?>
                                        </p>

                                    </div>

                                    <span class="review-rating">

                                        <?php

                                        if ($review["rating"] !== null) {
                                            echo htmlspecialchars($review["rating"]) . "/5";
                                        }
                                        else {
                                            echo "Not rated";
                                        }

                                        ?>

                                    </span>

                                </div>


                                <p class="review-author">

                                    Reviewed by
                                    <strong>
                                        <?php echo htmlspecialchars($review["username"]); ?>
                                    </strong>

                                </p>


                                <div class="review-text">

                                    <?php
                                    echo str_replace("\n", "<br>", htmlspecialchars($review["review_text"]));
                                    ?>

                                </div>


                                <div class="review-footer">

                                    <small>
                                        Updated:
                                        <?php echo htmlspecialchars($review["updated_at"]); ?>
                                    </small>


                                    <form method="POST" class="delete-form">

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?php echo htmlspecialchars($review["user_id"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="album_id"
                                            value="<?php echo htmlspecialchars($review["album_id"]); ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_review"
                                            class="delete-button"
                                        >
                                            Delete Review
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                <?php } else { ?>

                    <div class="empty-table">

                        No reviews have been submitted yet.

                    </div>

                <?php } ?>

            </div>

        </section>

    </main>

</div>


</body>

</html>

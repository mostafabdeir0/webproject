<?php
require_once "includes/db.php";
require_once "includes/auth.php";

requireLogin();

function albumEscape($value) {
    return htmlspecialchars((string) $value);
}

// Read a valid positive database ID using lecture string functions.
function albumPositiveInteger($value) {
    if (gettype($value) !== "string") {
        return false;
    }
    $value = trim($value);
    if (str_starts_with($value, "+")) {
        $value = substr($value, 1);
    }
    $number = (int) $value;
    if ($number > 0 && $number <= 2147483647 && (string) $number === $value) {
        return $number;
    }
    return false;
}

function albumHasCover($cover) {
    if (!str_starts_with(strtolower($cover), "uploads/covers/")) {
        return false;
    }

    $fileName = substr($cover, strlen("uploads/covers/"));
    $lowerName = strtolower($fileName);
    $extensions = [".jpg", ".jpeg", ".png", ".webp", ".gif"];
    $hasExtension = false;
    foreach ($extensions as $extension) {
        if (str_ends_with($lowerName, $extension) && strlen($fileName) > strlen($extension)) {
            $hasExtension = true;
        }
    }
    if (!$hasExtension) {
        return false;
    }

    $allowed = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_.-";
    for ($i = 0; $i < strlen($fileName); $i++) {
        if (strpos($allowed, substr($fileName, $i, 1)) === false) {
            return false;
        }
    }

    return true;
}

// Accept links to the supported music services using the taught string functions.
function albumExternalUrl($value, $hosts) {
    $url = trim((string) $value);
    $lowerUrl = strtolower($url);
    foreach ($hosts as $host) {
        $prefix = "https://" . $host;
        if ($lowerUrl === $prefix || str_starts_with($lowerUrl, $prefix . "/") ||
            str_starts_with($lowerUrl, $prefix . "?") ||
            str_starts_with($lowerUrl, $prefix . "#")) {
            return $url;
        }
    }
    return "";
}

// Format seconds as minutes:seconds using arithmetic and conditions.
function albumDuration($duration) {
    if ($duration === null) {
        return "—";
    }
    $duration = (int) $duration;
    if ($duration < 0) {
        $duration = 0;
    }
    $minutes = (int) ($duration / 60);
    $seconds = $duration % 60;
    if ($seconds < 10) {
        return $minutes . ":0" . $seconds;
    }
    return $minutes . ":" . $seconds;
}

// Show a rating as five stars, for example 3 becomes ★★★☆☆.
function albumStars($rating) {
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

$id = albumPositiveInteger($_GET["id"] ?? "");
$album = false;
$tracks = [];
if ($id !== false) {
    $stmt = $pdo->prepare("SELECT a.album_id, a.title, a.release_date, a.cover_path, a.spotify_url, a.youtube_url, ar.artist_id, ar.artist_name, ar.user_id AS artist_user_id, g.genre_name FROM albums a JOIN artists ar ON a.artist_id = ar.artist_id JOIN genres g ON a.genre_id = g.genre_id LEFT JOIN users u ON ar.user_id = u.user_id WHERE a.album_id = :id AND a.approval_status = 'approved' AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))");
    $stmt->execute(["id" => $id]);
    $album = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($album) {
        $stmt = $pdo->prepare("SELECT track_number, track_title, duration_seconds FROM tracks WHERE album_id = :id ORDER BY track_number");
        $stmt->execute(["id" => $id]);
        while ($track = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tracks[] = $track;
        }
    }
}
if (!$album) {
    header("HTTP/1.1 404 Not Found");
}

// Permission flags for favorites/TBL and for ratings/reviews.
$canUseAlbumActivity = $album && canUseListenerFeatures();
$canRateOrReview = $canUseAlbumActivity && ($album["artist_user_id"] === null || (int) $album["artist_user_id"] !== (int) $_SESSION["user_id"]);

// Read the message left by the action file once, then clear it.
$message = $_SESSION["activity_message"] ?? "";
$message_type = $_SESSION["activity_message_type"] ?? "success";
$_SESSION["activity_message"] = "";

// Load this user's activity and all written reviews of the album.
$activity = false;
$reviews = [];
if ($album) {
    if ($canUseAlbumActivity) {
        $stmt = $pdo->prepare("SELECT rating, review_text, is_favorite, is_tbl FROM user_album_activity WHERE user_id = :user_id AND album_id = :album_id");
        $stmt->execute(["user_id" => $_SESSION["user_id"], "album_id" => $id]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    $stmt = $pdo->prepare("SELECT users.username, user_album_activity.rating, user_album_activity.review_text FROM user_album_activity JOIN users ON user_album_activity.user_id = users.user_id WHERE user_album_activity.album_id = :id AND user_album_activity.review_text IS NOT NULL AND TRIM(user_album_activity.review_text) <> '' ORDER BY user_album_activity.updated_at DESC");
    $stmt->execute(["id" => $id]);
    while ($review = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $reviews[] = $review;
    }
}
$isFavorite = $activity && (int) $activity["is_favorite"] === 1;
$isTbl = $activity && (int) $activity["is_tbl"] === 1;
$myRating = (int) ($activity["rating"] ?? 0);
$myReview = $activity["review_text"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php if ($album) { echo albumEscape($album['title']); } else { echo 'Album not found'; } ?> | SINE</title>
<link rel="stylesheet" href="assets/css/style.css?v=4">
<link rel="stylesheet" href="assets/css/discovery.css?v=3">
<style>
/* SINE - album favorites, TBL, rating and reviews */
.sine-discovery .album-activity { padding:22px; border:1px solid #263A55; border-radius:10px; background:rgba(12,24,45,.92); }
.sine-discovery .album-list-buttons { display:flex; flex-wrap:wrap; gap:12px; }
.sine-discovery .album-list-buttons form { margin:0; }
.sine-discovery .album-toggle { min-height:44px; padding:10px 18px; border:1px solid #25528F; border-radius:6px; background:#0C182D; color:#9BC2DD; font:inherit; cursor:pointer; }
.sine-discovery .album-toggle:hover, .sine-discovery .album-toggle-on { background:#17325C; color:#F2F5F9; }
.sine-discovery .album-hint { margin:12px 0 0; color:#A8B6C8; font-size:13px; }
.sine-discovery .album-forms { display:flex; flex-wrap:wrap; gap:26px; margin-top:22px; padding-top:22px; border-top:1px solid #263A55; }
.sine-discovery .album-forms form { margin:0; }
.sine-discovery .album-forms .album-review-field { flex:3 1 320px; }
.sine-discovery .album-forms textarea { display:block; width:100%; padding:12px; border:1px solid #263A55; border-radius:6px; background:#0C182D; color:#F2F5F9; font:inherit; font-size:14px; resize:vertical; }
.sine-discovery .album-forms .discovery-submit { margin-top:12px; }
.sine-discovery .album-remove { margin-top:10px; padding:8px 0; border:0; background:none; color:#E58C95; font:inherit; font-size:13px; cursor:pointer; }
.sine-discovery .album-remove:hover { text-decoration:underline; }
.sine-discovery .album-message { margin:0 0 14px; padding:13px 16px; border-radius:7px; font-size:14px; }
.sine-discovery .album-message-success { color:#9BE0B8; background:rgba(35,120,75,.15); border:1px solid rgba(70,180,120,.3); }
.sine-discovery .album-message-error { color:#F0A1A8; background:rgba(150,45,55,.15); border:1px solid rgba(190,75,85,.3); }
.sine-discovery .album-review { margin-bottom:12px; padding:18px; border:1px solid #263A55; border-radius:9px; background:rgba(12,24,45,.94); overflow-wrap:anywhere; }
.sine-discovery .album-review-heading { display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; }
.sine-discovery .album-review-heading span { color:#9BC2DD; font-size:14px; }
.sine-discovery .album-review p { margin:10px 0 0; color:#A8B6C8; line-height:1.7; white-space:pre-wrap; }
</style>
</head>
<body class="sine-discovery">
<?php require_once 'includes/header.php'; ?>
<main class="discovery-main">
<?php if (!$album) { ?>
<section class="discovery-empty"><h1>Album not found.</h1><p>This album is unavailable.</p><a href="explore.php">Return to Explore</a></section>
<?php } else { ?>
<?php
$cover = (string) $album['cover_path'];
$hasCover = albumHasCover($cover);
$spotify = albumExternalUrl($album['spotify_url'], ['open.spotify.com']);
$youtube = albumExternalUrl($album['youtube_url'], ['youtube.com','www.youtube.com','music.youtube.com','youtu.be']);
?>
<section class="discovery-album-hero">
<div class="discovery-artwork">
<?php if ($hasCover) { ?><img src="<?php echo albumEscape($cover); ?>" alt="<?php echo albumEscape($album['title']); ?> cover"><?php } else { ?><span class="discovery-placeholder">SINE.</span><?php } ?>
</div>
<div class="discovery-intro">
<p class="discovery-eyebrow">Album</p>
<h1><?php echo albumEscape($album['title']); ?></h1>
<p class="album-artist-link"><a href="artist.php?id=<?php echo (int) $album['artist_id']; ?>"><?php echo albumEscape($album['artist_name']); ?></a></p>
<p><?php echo albumEscape($album['genre_name']); ?><?php if ($album['release_date']) { ?> · <?php echo albumEscape($album['release_date']); ?><?php } ?> · <?php echo count($tracks); ?> <?php if (count($tracks) === 1) { echo 'track'; } else { echo 'tracks'; } ?></p>
<?php if ($spotify || $youtube) { ?>
<div class="album-external-links">
<?php if ($spotify) { ?><a href="<?php echo albumEscape($spotify); ?>" target="_blank" rel="noopener noreferrer">Listen on Spotify</a><?php } ?>
<?php if ($youtube) { ?><a href="<?php echo albumEscape($youtube); ?>" target="_blank" rel="noopener noreferrer">Listen on YouTube</a><?php } ?>
</div>
<?php } ?>
</div>
</section>
<?php if ($canUseAlbumActivity) { ?>
<section class="discovery-results" id="my-activity" aria-labelledby="activity-title">
<div class="discovery-results-heading"><h2 id="activity-title">Your activity</h2></div>
<?php if ($message !== "") { ?><p class="album-message album-message-<?php echo $message_type; ?>"><?php echo albumEscape($message); ?></p><?php } ?>
<div class="album-activity">
<div class="album-list-buttons">
<form method="post" action="actions/favorite.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="<?php if ($isFavorite) { echo 'remove'; } else { echo 'add'; } ?>">
<button class="album-toggle <?php if ($isFavorite) { echo 'album-toggle-on'; } ?>" type="submit"><?php if ($isFavorite) { echo '♥ Remove from favorites'; } else { echo '♡ Add to favorites'; } ?></button>
</form>
<form method="post" action="actions/tbl.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="<?php if ($isTbl) { echo 'remove'; } else { echo 'add'; } ?>">
<button class="album-toggle <?php if ($isTbl) { echo 'album-toggle-on'; } ?>" type="submit"><?php if ($isTbl) { echo '✓ Remove from TBL'; } else { echo '◷ Add to TBL'; } ?></button>
</form>
</div>
<p class="album-hint">TBL = To Be Listened</p>
<?php if ($canRateOrReview) { ?>
<div class="album-forms">
<div class="discovery-field">
<form method="post" action="actions/rating.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="save">
<label for="rating">Your rating out of 5</label>
<select id="rating" name="rating" required>
<option value="">Choose a rating</option>
<?php for ($i = 5; $i >= 1; $i--) { ?>
<option value="<?php echo $i; ?>" <?php if ($myRating === $i) { echo 'selected'; } ?>><?php echo albumStars($i) . ' ' . $i . ' / 5'; ?></option>
<?php } ?>
</select>
<button class="discovery-submit" type="submit">Save rating</button>
</form>
<?php if ($myRating > 0) { ?>
<form method="post" action="actions/rating.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="remove">
<button class="album-remove" type="submit">Remove rating</button>
</form>
<?php } ?>
</div>
<div class="discovery-field album-review-field">
<form method="post" action="actions/review.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="save">
<label for="review_text">Your review</label>
<textarea id="review_text" name="review_text" rows="5" maxlength="1000" placeholder="What did you think of this album?" required><?php echo albumEscape($myReview); ?></textarea>
<button class="discovery-submit" type="submit">Save review</button>
</form>
<?php if ($myReview !== "") { ?>
<form method="post" action="actions/review.php">
<input type="hidden" name="album_id" value="<?php echo (int) $album['album_id']; ?>">
<input type="hidden" name="action" value="remove">
<button class="album-remove" type="submit">Delete review</button>
</form>
<?php } ?>
</div>
</div>
<?php } else { ?>
<p class="album-hint">This is your own album, so you cannot rate or review it.</p>
<?php } ?>
</div>
</section>
<?php } ?>
<section class="discovery-results" aria-labelledby="tracklist-title">
<div class="discovery-results-heading"><h2 id="tracklist-title">Tracklist</h2></div>
<?php if (!$tracks) { ?><div class="discovery-empty"><p>No tracks available yet.</p></div><?php } else { ?>
<table class="album-tracklist"><thead><tr><th scope="col">#</th><th scope="col">Title</th><th scope="col">Duration</th></tr></thead><tbody>
<?php foreach ($tracks as $track) { ?>
<tr><td><?php echo (int) $track['track_number']; ?></td><td><?php echo albumEscape($track['track_title']); ?></td><td><?php echo albumDuration($track['duration_seconds']); ?></td></tr>
<?php } ?>
</tbody></table>
<?php } ?>
</section>
<section class="discovery-results" aria-labelledby="reviews-title">
<div class="discovery-results-heading"><h2 id="reviews-title">Reviews</h2><p><?php echo count($reviews); ?> <?php if (count($reviews) === 1) { echo 'review'; } else { echo 'reviews'; } ?></p></div>
<?php if (!$reviews) { ?><div class="discovery-empty"><p>No reviews yet.</p></div><?php } else { ?>
<?php foreach ($reviews as $review) { ?>
<article class="album-review">
<div class="album-review-heading"><strong><?php echo albumEscape($review['username']); ?></strong><?php if ($review['rating'] !== null) { ?><span><?php echo albumStars($review['rating']) . ' ' . (int) $review['rating'] . ' / 5'; ?></span><?php } ?></div>
<p><?php echo albumEscape($review['review_text']); ?></p>
</article>
<?php } ?>
<?php } ?>
</section>
<?php } ?>
</main>
<?php require_once 'includes/footer.php'; ?>
</body>
</html>

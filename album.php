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

// Member 2 uses these same permission flags for album actions.
$canUseAlbumActivity = $album && canUseListenerFeatures();
$canRateOrReview = $canUseAlbumActivity && ($album["artist_user_id"] === null || (int) $album["artist_user_id"] !== (int) $_SESSION["user_id"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php if ($album) { echo albumEscape($album['title']); } else { echo 'Album not found'; } ?> | SINE</title>
<link rel="stylesheet" href="assets/css/style.css?v=4">
<link rel="stylesheet" href="assets/css/discovery.css?v=3">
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
<!-- Member 2: favorites/TBL use $canUseAlbumActivity; rating uses $canRateOrReview. -->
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
<!-- Member 2: display reviews to logged-in users; review form uses $canRateOrReview. -->
<?php } ?>
</main>
<?php require_once 'includes/footer.php'; ?>
</body>
</html>

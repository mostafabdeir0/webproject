<?php
require_once "includes/db.php";
require_once "includes/auth.php";

requireLogin();

function artistEscape($value) {
    return htmlspecialchars((string) $value);
}

// Read a valid positive database ID using lecture string functions.
function artistPositiveInteger($value) {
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

function artistHasCover($cover) {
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

$id = artistPositiveInteger($_GET["id"] ?? "");
$artist = false;
$albums = [];
if ($id !== false) {
    $stmt = $pdo->prepare("SELECT ar.artist_id, ar.artist_name FROM artists ar LEFT JOIN users u ON ar.user_id = u.user_id WHERE ar.artist_id = :id AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))");
    $stmt->execute(["id" => $id]);
    $artist = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($artist) {
        $stmt = $pdo->prepare("SELECT a.album_id, a.title, a.release_date, a.cover_path, g.genre_name FROM albums a JOIN genres g ON a.genre_id = g.genre_id WHERE a.artist_id = :id AND a.approval_status = 'approved' ORDER BY a.release_date DESC, a.album_id DESC");
        $stmt->execute(["id" => $id]);
        while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $albums[] = $album;
        }
    }
}
if (!$artist) {
    header("HTTP/1.1 404 Not Found");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($artist) { echo artistEscape($artist['artist_name']); } else { echo 'Artist not found'; } ?> | SINE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=4">
    <link rel="stylesheet" href="assets/css/discovery.css?v=2">
</head>
<body class="sine-discovery">
    <?php require_once 'includes/header.php'; ?>
    <main class="discovery-main">
        <?php if (!$artist) { ?>
            <div class="discovery-empty"><h1>Artist not found.</h1><p>This artist is unavailable.</p><a href="explore.php">Return to Explore</a></div>
        <?php } else { ?>
            <section class="discovery-intro discovery-artist-hero">
                <p class="discovery-eyebrow">Artist</p>
                <h1><?php echo artistEscape($artist['artist_name']); ?><span>.</span></h1>
                <p><?php echo count($albums); ?> <?php if (count($albums) === 1) { echo 'album'; } else { echo 'albums'; } ?> available on SINE</p>
            </section>
            <section class="discovery-results" aria-labelledby="discography-title">
                <div class="discovery-results-heading"><h2 id="discography-title">Discography</h2></div>
                <?php if (!$albums) { ?>
                    <div class="discovery-empty"><h3>No albums available yet</h3><p>Approved releases will appear here.</p></div>
                <?php } else { ?>
                <div class="discovery-grid">
                    <?php foreach ($albums as $album) { ?>
                        <?php $cover = (string) $album['cover_path'];
                        $hasCover = artistHasCover($cover); ?>
                        <article class="discovery-album">
                            <a class="discovery-artwork" href="album.php?id=<?php echo (int) $album['album_id']; ?>" aria-label="View <?php echo artistEscape($album['title']); ?>">
                                <?php if ($hasCover) { ?>
                                    <img src="<?php echo artistEscape($cover); ?>" alt="" loading="lazy">
                                <?php } else { ?>
                                    <span class="discovery-placeholder" aria-hidden="true">SINE</span>
                                <?php } ?>
                            </a>
                            <div class="discovery-album-info">
                                <h3><a href="album.php?id=<?php echo (int) $album['album_id']; ?>"><?php echo artistEscape($album['title']); ?></a></h3>
                                <p><?php echo artistEscape($album['genre_name']); ?><?php if (isset($album['release_date']) && $album['release_date'] !== '') { ?> · <?php echo artistEscape(substr($album['release_date'], 0, 4)); ?><?php } ?></p>
                            </div>
                        </article>
                    <?php } ?>
                </div>
                <?php } ?>
            </section>
        <?php } ?>
    </main>
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>

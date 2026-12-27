<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

function positiveInteger($value) {
    if (gettype($value) !== "string") {
        return false;
    }
    $value = trim($value);
    if (str_starts_with($value, "+")) {
        $value = substr($value, 1);
    }
    $number = (int) $value;
    if ($number > 0 && (string) $number === $value) {
        return $number;
    }
    return false;
}

function discoveryEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Validate the saved database path with the string functions from the course.
function discoveryHasCover($cover) {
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

$search = '';
if (isset($_GET['q']) && gettype($_GET['q']) === 'string') {
    $search = trim($_GET['q']);
}
$genre = positiveInteger($_GET['genre'] ?? '');
$sort = 'newest';
if (isset($_GET['sort']) && gettype($_GET['sort']) === 'string') {
    $sort = $_GET['sort'];
}
$orders = [
    'newest' => 'a.release_date DESC, a.album_id DESC',
    'oldest' => 'a.release_date ASC, a.album_id ASC',
    'title' => 'a.title ASC, a.album_id ASC'
];
if (!isset($orders[$sort])) { $sort = 'newest'; }

$genres = [];
$genreStmt = $pdo->query('SELECT genre_id, genre_name FROM genres ORDER BY genre_name');
while ($item = $genreStmt->fetch(PDO::FETCH_ASSOC)) {
    $genres[] = $item;
}
$sql = "SELECT a.album_id, a.title, a.release_date, a.cover_path,
               ar.artist_id, ar.artist_name, g.genre_name
        FROM albums a
        JOIN artists ar ON a.artist_id = ar.artist_id
        JOIN genres g ON a.genre_id = g.genre_id
        LEFT JOIN users u ON ar.user_id = u.user_id
        WHERE a.approval_status = 'approved'
        AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))";
$params = [];
if ($search !== '') {
    $sql .= ' AND (a.title LIKE :album_search OR ar.artist_name LIKE :artist_search)';
    $params['album_search'] = '%' . $search . '%';
    $params['artist_search'] = '%' . $search . '%';
}
if ($genre !== false) {
    $sql .= ' AND a.genre_id = :genre';
    $params['genre'] = $genre;
}
$sql .= ' ORDER BY ' . $orders[$sort];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$albums = [];
while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $albums[] = $album;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore | SINE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=4">
    <link rel="stylesheet" href="assets/css/discovery.css">
</head>
<body class="sine-discovery">
    <?php require_once 'includes/header.php'; ?>
    <main class="discovery-main">
        <section class="discovery-intro">
            <p class="discovery-eyebrow">Find your frequency</p>
            <h1>Explore <span>music.</span></h1>
            <p>Discover albums and artists across different genres.</p>
        </section>
        <form class="discovery-filters" method="get" action="explore.php">
            <div class="discovery-field discovery-search">
                <label for="q">Search</label>
                <input type="search" id="q" name="q" placeholder="Album or artist" value="<?php echo discoveryEscape($search); ?>">
            </div>
            <div class="discovery-field">
                <label for="genre">Genre</label>
                <select id="genre" name="genre">
                    <option value="">All genres</option>
                    <?php foreach ($genres as $item) { ?>
                        <option value="<?php echo (int) $item['genre_id']; ?>" <?php if ($genre === (int) $item['genre_id']) { echo 'selected'; } else { echo ''; } ?>><?php echo discoveryEscape($item['genre_name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="discovery-field">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <option value="newest" <?php if ($sort === 'newest') { echo 'selected'; } else { echo ''; } ?>>Newest release</option>
                    <option value="oldest" <?php if ($sort === 'oldest') { echo 'selected'; } else { echo ''; } ?>>Oldest release</option>
                    <option value="title" <?php if ($sort === 'title') { echo 'selected'; } else { echo ''; } ?>>Album title A–Z</option>
                </select>
            </div>
            <button class="discovery-submit" type="submit">Apply</button>
            <a class="discovery-reset" href="explore.php">Reset</a>
        </form>
        <section class="discovery-results" aria-labelledby="results-title">
            <div class="discovery-results-heading">
                <h2 id="results-title">Albums</h2>
                <p><?php echo count($albums); ?> <?php if (count($albums) === 1) { echo 'album'; } else { echo 'albums'; } ?></p>
            </div>
            <?php if (!$albums) { ?>
                <div class="discovery-empty">
                    <h3><?php if ($search !== '' || $genre !== false) { echo 'No matching albums'; } else { echo 'The catalogue is empty'; } ?></h3>
                    <p><?php if ($search !== '' || $genre !== false) { echo 'Try another search or genre.'; } else { echo 'Approved albums will appear here when they are added.'; } ?></p>
                    <?php if ($search !== '' || $genre !== false) { ?><a href="explore.php">Clear filters</a><?php } ?>
                </div>
            <?php } else { ?>
                <div class="discovery-grid">
                    <?php foreach ($albums as $album) { ?>
                        <?php $cover = (string) $album['cover_path'];
                        $hasCover = discoveryHasCover($cover); ?>
                        <article class="discovery-album">
                            <a class="discovery-artwork" href="album.php?id=<?php echo (int) $album['album_id']; ?>" aria-label="View <?php echo discoveryEscape($album['title']); ?>">
                                <?php if ($hasCover) { ?>
                                    <img src="<?php echo discoveryEscape($cover); ?>" alt="" loading="lazy">
                                <?php } else { ?>
                                    <span class="discovery-placeholder" aria-hidden="true">SINE</span>
                                <?php } ?>
                            </a>
                            <div class="discovery-album-info">
                                <h3><a href="album.php?id=<?php echo (int) $album['album_id']; ?>"><?php echo discoveryEscape($album['title']); ?></a></h3>
                                <a class="discovery-artist" href="artist.php?id=<?php echo (int) $album['artist_id']; ?>"><?php echo discoveryEscape($album['artist_name']); ?></a>
                                <p><?php echo discoveryEscape($album['genre_name']); ?><?php if (isset($album['release_date']) && $album['release_date'] !== '') { ?> · <?php echo discoveryEscape(substr($album['release_date'], 0, 4)); ?><?php } ?></p>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    </main>
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>

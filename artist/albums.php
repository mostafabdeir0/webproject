<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
requireApprovedArtist();

// Use the uploaded filename and type, and assign a course-based filename.
// Only the current cover_path in the database is displayed.
function albumCoverExtension($upload) {
    $name = strtolower(basename($upload["name"] ?? ""));
    $type = $upload["type"] ?? "";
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

function newAlbumCoverName($pdo, $extension) {
    // The session counter distinguishes uploads made within the same second.
    $number = $_SESSION["album_upload_number"] ?? 0;
    $timestamp = time();
    $inUse = true;
    while ($inUse) {
        $number++;
        $name = "album_" . $_SESSION["user_id"] . "_" . $timestamp . "_" . $number . "." . $extension;
        $stmt = $pdo->prepare("SELECT album_id FROM albums WHERE cover_path = :cover_path");
        $stmt->execute([":cover_path" => "uploads/covers/" . $name]);
        $inUse = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    $_SESSION["album_upload_number"] = $number;
    return $name;
}

$stmt = $pdo->prepare("SELECT artist_id, artist_name FROM artists WHERE user_id = :user_id");
$stmt->execute(["user_id" => $_SESSION["user_id"]]);
$artist = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$artist) {
    header("Location: index.php");
    exit;
}
$artistId = $artist["artist_id"];
$error = "";
$edit = null;
$genres = [];
$stmt = $pdo->query("SELECT genre_id, genre_name FROM genres ORDER BY genre_name");
while ($genre = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $genres[] = $genre;
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $id = $_POST["album_id"] ?? "";
    try {
        $owned = null;
        if ($action === "edit" || $action === "delete") {
            $stmt = $pdo->prepare("SELECT * FROM albums WHERE album_id = :id AND artist_id = :artist_id");
            $stmt->execute(["id" => $id, "artist_id" => $artistId]);
            $owned = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$owned) { $error = "Album not found in your catalogue."; }
        }
        if ($error === "" && $action === "delete") {
            if (($_POST["confirm_delete"] ?? "") !== "yes") {
                $error = "Confirm deletion first.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM albums WHERE album_id = :id AND artist_id = :artist_id");
                $stmt->execute(["id" => $id, "artist_id" => $artistId]);

            }
        } elseif ($error === "" && ($action === "create" || $action === "edit")) {
            $title = trim($_POST["title"] ?? "");
            $genreId = $_POST["genre_id"] ?? "";
            $date = $_POST["release_date"] ?? "";
            $spotify = trim($_POST["spotify_url"] ?? "");
            $youtube = trim($_POST["youtube_url"] ?? "");
            $cover = $owned["cover_path"] ?? null;
            $stmt = $pdo->prepare("SELECT genre_id FROM genres WHERE genre_id = :id");
            $stmt->execute(["id" => $genreId]);
            if ($title === "" || strlen($title) > 200 || $date === "" || !$stmt->fetch(PDO::FETCH_ASSOC)) {
                $error = "Enter a title, release date and valid genre.";
            } elseif (strlen($spotify) > 500 || strlen($youtube) > 500 || ($spotify !== "" && !str_starts_with($spotify, "https://open.spotify.com/")) || ($youtube !== "" && !str_starts_with($youtube, "https://www.youtube.com/") && !str_starts_with($youtube, "https://youtu.be/") && !str_starts_with($youtube, "https://music.youtube.com/"))) {
                $error = "Use valid Spotify or YouTube HTTPS links.";
            }
            if ($error === "" && isset($_FILES["cover"]) && $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES["cover"]["error"] !== UPLOAD_ERR_OK || $_FILES["cover"]["size"] > 5 * 1024 * 1024) {
                    $error = "Artwork upload failed or exceeds 5 MB.";
                } else {
                    $tmp = $_FILES["cover"]["tmp_name"];
                    $extension = albumCoverExtension($_FILES["cover"]);
                    if ($extension === "") { $error = "Use JPG, PNG or WebP artwork."; }
                    else {
                        $newCover = "uploads/covers/" . newAlbumCoverName($pdo, $extension);
                        if (move_uploaded_file($tmp, "../" . $newCover)) {
                            $cover = $newCover;

                        }
                        else { $error = "Could not save artwork."; }
                    }
                }
            }
            if ($error === "") {
                $status = "pending";
                if ($owned && $owned["approval_status"] === "approved") { $status = "approved"; }
                $values = ["artist_id" => $artistId, "genre_id" => $genreId, "title" => $title, "release_date" => $date, "cover_path" => $cover, "spotify_url" => $spotify, "youtube_url" => $youtube];
                if ($action === "create") {
                    $stmt = $pdo->prepare("INSERT INTO albums (artist_id, genre_id, title, release_date, cover_path, spotify_url, youtube_url, approval_status) VALUES (:artist_id, :genre_id, :title, :release_date, :cover_path, :spotify_url, :youtube_url, 'pending')");
                } else {
                    $stmt = $pdo->prepare("UPDATE albums SET genre_id = :genre_id, title = :title, release_date = :release_date, cover_path = :cover_path, spotify_url = :spotify_url, youtube_url = :youtube_url, approval_status = :status WHERE album_id = :id AND artist_id = :artist_id");
                    $values["id"] = $id;
                    $values["status"] = $status;
                }
                $stmt->execute($values);

            }
        } else { if ($error === "") { $error = "Invalid action."; } }
        if ($error === "") { header("Location: albums.php?saved=1"); exit; }
    } catch (PDOException $e) {

        $error = "Unable to save changes. Check the entered information.";
    }
}
if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare("SELECT * FROM albums WHERE album_id = :id AND artist_id = :artist_id");
    $stmt->execute(["id" => $_GET["edit"], "artist_id" => $artistId]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}
$stmt = $pdo->prepare("SELECT * FROM albums WHERE artist_id = :artist_id ORDER BY album_id DESC");
$stmt->execute(["artist_id" => $artistId]);
$albums = [];
while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) { $albums[] = $album; }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My albums | SINE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/artist.css"></head>
<body class="sine-artist-studio">
<header class="studio-header"><a class="studio-brand" href="../index.php">SINE.</a><nav class="studio-top-nav"><a href="../explore.php">Explore</a><a href="../profile.php">My Profile</a><a href="../logout.php">Log out</a></nav></header>
<div class="studio-layout"><aside class="studio-sidebar"><p class="studio-eyebrow">Artist studio</p><nav><a href="index.php">Dashboard</a><a class="studio-active" href="albums.php">My albums</a><a href="tracks.php">My tracks</a><a href="edit_profile.php">Edit artist profile</a></nav></aside>
<main class="studio-main"><p class="studio-eyebrow">Your catalogue</p><h1>My albums</h1><p class="studio-muted">Submit and manage your releases.</p>
<?php if ($error !== "") { ?><p class="studio-message studio-rejected"><?php echo htmlspecialchars($error); ?></p><?php } elseif (isset($_GET["saved"])) { ?><p class="studio-message studio-approved">Changes saved.</p><?php } ?>
<section class="studio-panel"><div class="studio-panel-heading"><h2><?php if ($edit) { echo "Edit album"; } else { echo "Add album"; } ?></h2><?php if ($edit) { ?><a href="albums.php">Cancel</a><?php } ?></div>
<?php if (count($genres) === 0) { ?><p class="studio-muted">An administrator must add a genre first.</p><?php } else { ?>
<form class="studio-album-form" method="post" enctype="multipart/form-data">
<input type="hidden" name="action" value="<?php if ($edit) { echo "edit"; } else { echo "create"; } ?>"><input type="hidden" name="album_id" value="<?php echo htmlspecialchars($edit["album_id"] ?? ""); ?>">
<label>Album title<input name="title" required maxlength="200" value="<?php echo htmlspecialchars($edit["title"] ?? ""); ?>"></label>
<label>Genre<select name="genre_id" required><?php foreach ($genres as $genre) { ?><option value="<?php echo htmlspecialchars($genre["genre_id"]); ?>" <?php if ($edit && $edit["genre_id"] == $genre["genre_id"]) { echo "selected"; } ?>><?php echo htmlspecialchars($genre["genre_name"]); ?></option><?php } ?></select></label>
<label>Release date<input type="date" name="release_date" required value="<?php echo htmlspecialchars($edit["release_date"] ?? ""); ?>"></label>
<label>Artwork (JPG, PNG or WebP, max 5 MB)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
<label>Spotify URL<input type="url" name="spotify_url" maxlength="500" value="<?php echo htmlspecialchars($edit["spotify_url"] ?? ""); ?>"></label>
<label>YouTube URL<input type="url" name="youtube_url" maxlength="500" value="<?php echo htmlspecialchars($edit["youtube_url"] ?? ""); ?>"></label>
<button class="studio-button" type="submit">Save album</button></form><?php } ?></section>
<section class="studio-panel"><div class="studio-panel-heading"><h2>Your releases</h2></div><div class="studio-table-wrap"><table class="studio-table"><thead><tr><th>Album</th><th>Release date</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($albums as $album) { ?><tr><td><?php echo htmlspecialchars($album["title"]); ?></td><td><?php echo htmlspecialchars($album["release_date"]); ?></td><td class="studio-status studio-<?php echo htmlspecialchars($album["approval_status"]); ?>"><?php echo htmlspecialchars($album["approval_status"]); ?></td><td><div class="studio-actions"><a class="studio-button" href="albums.php?edit=<?php echo htmlspecialchars($album["album_id"]); ?>">Edit</a><a class="studio-button" href="tracks.php?album_id=<?php echo htmlspecialchars($album["album_id"]); ?>">Tracks</a><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="album_id" value="<?php echo htmlspecialchars($album["album_id"]); ?>"><label><input type="checkbox" name="confirm_delete" value="yes" required> Confirm permanent deletion</label> <button class="studio-button" type="submit">Delete</button></form></div></td></tr><?php } ?>
</tbody></table></div><?php if (count($albums) === 0) { ?><p class="studio-empty">No albums yet.</p><?php } ?></section></main></div>
<?php include_once "../includes/footer.php"; ?></body></html>

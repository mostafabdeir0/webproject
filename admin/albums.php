<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

$uploadDirectory = "../uploads/covers/";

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



// Get artists
$artistQuery = $pdo->query(
    "SELECT artist_id, artist_name
     FROM artists
     ORDER BY artist_name ASC"
);

$artists = [];
while ($artist = $artistQuery->fetch(PDO::FETCH_ASSOC)) {
    $artists[] = $artist;
}


// Get genres
$genreQuery = $pdo->query(
    "SELECT genre_id, genre_name
     FROM genres
     ORDER BY genre_name ASC"
);

$genres = [];
while ($genre = $genreQuery->fetch(PDO::FETCH_ASSOC)) {
    $genres[] = $genre;
}


// Add, update or delete albums
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $coverPath = null;
    try {
        // DELETE ALBUM
        if (isset($_POST["delete_album"])) {

            $album_id = $_POST["album_id"];

            $stmt = $pdo->prepare(
                "DELETE FROM albums WHERE album_id = :id"
            );

            $stmt->execute([":id" => $album_id]);

            $success = "Album deleted successfully.";

        }

        // ADD OR UPDATE ALBUM
        else {

            $action = $_POST["action"] ?? "";

            $title = trim($_POST["title"] ?? "");
            $artist_id = $_POST["artist_id"] ?? "";
            $genre_id = $_POST["genre_id"] ?? "";
            $release_date = $_POST["release_date"] ?? "";
            $spotify_url = trim($_POST["spotify_url"] ?? "");
            $youtube_url = trim($_POST["youtube_url"] ?? "");

            $coverPath = null;

            // Validate required fields
            if (
                $title == "" ||
                $artist_id == "" ||
                $genre_id == "" ||
                $release_date == ""
            ) {

                $error = "Please fill in all required fields.";

            }

            // Validate artist and genre IDs
            if (!isset($error)) {

                $stmt = $pdo->prepare(
                    "SELECT artist_id FROM artists WHERE artist_id = :id"
                );

                $stmt->execute([":id" => $artist_id]);

                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "Please select a valid artist.";
                }

                $stmt = $pdo->prepare(
                    "SELECT genre_id FROM genres WHERE genre_id = :id"
                );

                $stmt->execute([":id" => $genre_id]);

                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "Please select a valid genre.";
                }

            }

            // Handle cover upload
            if (
                !isset($error) &&
                isset($_FILES["cover"]) &&
                $_FILES["cover"]["error"] != UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["cover"]["error"] != UPLOAD_ERR_OK) {

                    $error = "There was a problem uploading the cover.";

                }
                elseif ($_FILES["cover"]["size"] > 5 * 1024 * 1024) {

                    $error = "The cover image must be smaller than 5 MB.";

                }
                else {

                    $extension = albumCoverExtension($_FILES["cover"]);

                    if ($extension === "") {
                        $error = "Only JPG, PNG and WEBP images are allowed.";
                    }
                    else {
                        $fileName = newAlbumCoverName($pdo, $extension);

                        $destination = $uploadDirectory . $fileName;

                        if (move_uploaded_file(
                            $_FILES["cover"]["tmp_name"],
                            $destination
                        )) {

                            $coverPath = "uploads/covers/" . $fileName;

                        }
                        else {

                            $error = "Could not save the uploaded cover.";

                        }

                    }

                }

            }


            if (!isset($error)) {

                if ($action == "add") {

                  $sql = "INSERT INTO albums
            (artist_id, genre_id, title, release_date,
             cover_path, spotify_url, youtube_url, approval_status)
            VALUES
            (:artist_id, :genre_id, :title, :release_date,
             :cover_path, :spotify_url, :youtube_url, 'approved')";
                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        ":artist_id" => $artist_id,
                        ":genre_id" => $genre_id,
                        ":title" => $title,
                        ":release_date" => $release_date,
                        ":cover_path" => $coverPath,
                        ":spotify_url" => $spotify_url,
                        ":youtube_url" => $youtube_url
                    ]);

                    $success = "Album added successfully.";

                }

                elseif ($action == "update") {

                    $album_id = $_POST["album_id"];

                    // Get existing cover
                    $stmt = $pdo->prepare(
                        "SELECT cover_path FROM albums WHERE album_id = :id"
                    );

                    $stmt->execute([":id" => $album_id]);

                    $oldAlbum = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$oldAlbum) {
                        $error = "Album not found.";

                    }
                    elseif ($coverPath === null) {

                        $sql = "UPDATE albums
                                SET artist_id = :artist_id,
                                    genre_id = :genre_id,
                                    title = :title,
                                    release_date = :release_date,
                                    spotify_url = :spotify_url,
                                    youtube_url = :youtube_url
                                WHERE album_id = :album_id";

                        $stmt = $pdo->prepare($sql);

                        $stmt->execute([
                            ":artist_id" => $artist_id,
                            ":genre_id" => $genre_id,
                            ":title" => $title,
                            ":release_date" => $release_date,
                            ":spotify_url" => $spotify_url,
                            ":youtube_url" => $youtube_url,
                            ":album_id" => $album_id
                        ]);

                    }
                    else {

                        $sql = "UPDATE albums
                                SET artist_id = :artist_id,
                                    genre_id = :genre_id,
                                    title = :title,
                                    release_date = :release_date,
                                    cover_path = :cover_path,
                                    spotify_url = :spotify_url,
                                    youtube_url = :youtube_url
                                WHERE album_id = :album_id";

                        $stmt = $pdo->prepare($sql);

                        $stmt->execute([
                            ":artist_id" => $artist_id,
                            ":genre_id" => $genre_id,
                            ":title" => $title,
                            ":release_date" => $release_date,
                            ":cover_path" => $coverPath,
                            ":spotify_url" => $spotify_url,
                            ":youtube_url" => $youtube_url,
                            ":album_id" => $album_id
                        ]);


                    }

                    if ($oldAlbum) {
                        $success = "Album updated successfully.";
                    }

                }
                else {
                    $error = "Invalid album action.";

                }

            }

        }
    } catch (PDOException $e) {

        $error = "Unable to save changes. Check the album details.";
    }

}


// Get album being edited
$editAlbum = null;

if (isset($_GET["edit"])) {

    $album_id = $_GET["edit"];

    $stmt = $pdo->prepare(
        "SELECT * FROM albums WHERE album_id = :id"
    );

    $stmt->execute([":id" => $album_id]);

    $editAlbum = $stmt->fetch(PDO::FETCH_ASSOC);

}


// Get all albums
$albumQuery = $pdo->query(
    "SELECT albums.*,
            artists.artist_name,
            genres.genre_name
     FROM albums
     INNER JOIN artists
        ON albums.artist_id = artists.artist_id
     INNER JOIN genres
        ON albums.genre_id = genres.genre_id
     ORDER BY albums.album_id DESC"
);

$albums = [];
while ($album = $albumQuery->fetch(PDO::FETCH_ASSOC)) {
    $albums[] = $album;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SINE</title>

    <link rel="stylesheet" href="../assets/css/admin.css">


</head>

<body class="admin-page">

    <div class="admin-layout">

        <aside class="admin-sidebar">

            <a href="../index.php" class="admin-brand">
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

    <a href="albums.php" class="active">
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

    <a href="reviews.php">
        <span class="nav-icon">☰</span>
        Reviews
    </a>

</nav>

            <div class="sidebar-bottom">
                <div class="admin-user">
                    <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION["username"], 0, 1)); ?></div>
                    <div><strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong><small>Administrator</small></div>
                </div>
                <a href="../logout.php" class="logout-link">↪ Sign Out</a>
            </div>

        </aside>

        <main class="admin-main">

            <header class="admin-topbar">
                <div>
                    <span class="breadcrumb">Administration / Catalogue</span>
                    <h1>Album Management</h1>
                </div>
                <span class="admin-status"><span></span>Admin Panel</span>
            </header>

            <section class="admin-content">

                <div class="admin-intro">
                    <div>
                        <h2>Albums</h2>
                        <p>Manage the albums featured in the SINE catalogue.</p>
                    </div>
                    <div class="artist-total">
                        <span>Total Albums</span>
                        <strong><?php echo count($albums); ?></strong>
                    </div>
                </div>


            <?php if (isset($success)) { ?>

                <div class="admin-alert success">
                    <?php echo htmlspecialchars($success); ?>
                </div>

            <?php } ?>

            <?php if (isset($error)) { ?>

                <div class="admin-alert error">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php } ?>


            <div class="artist-grid">


                <!-- ALBUM FORM -->

                <section class="admin-panel artist-form-panel">

                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">CATALOGUE MANAGEMENT</span>
                            <h3><?php if ($editAlbum) { echo "Edit Album"; } else { echo "Add New Album"; } ?></h3>
                        </div>
                        <span class="panel-symbol">+</span>
                    </div>

                    <form method="POST" enctype="multipart/form-data">

                        <?php if ($editAlbum) { ?>

                            <input
                                type="hidden"
                                name="album_id"
                                value="<?php echo $editAlbum["album_id"]; ?>"
                            >

                        <?php } ?>


                        <div class="admin-form-group">

                            <label>Album Title</label>

                            <input
                                type="text"
                                name="title"
                                placeholder="Enter album title"
                                value="<?php echo htmlspecialchars($editAlbum["title"] ?? ""); ?>"
                                required
                            >

                        </div>


                        <div class="admin-form-group">

                            <label>Artist</label>

                            <select name="artist_id" required>

                                <option value="">Select Artist</option>

                                <?php foreach ($artists as $artist) { ?>

                                    <option
                                        value="<?php echo $artist["artist_id"]; ?>"
                                        <?php
                                        if (
                                            isset($editAlbum["artist_id"]) &&
                                            $editAlbum["artist_id"] == $artist["artist_id"]
                                        ) {
                                            echo "selected";
                                        }
                                        ?>
                                    >

                                        <?php echo htmlspecialchars($artist["artist_name"]); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <div class="admin-form-group">

                            <label>Genre</label>

                            <select name="genre_id" required>

                                <option value="">Select Genre</option>

                                <?php foreach ($genres as $genre) { ?>

                                    <option
                                        value="<?php echo $genre["genre_id"]; ?>"
                                        <?php
                                        if (
                                            isset($editAlbum["genre_id"]) &&
                                            $editAlbum["genre_id"] == $genre["genre_id"]
                                        ) {
                                            echo "selected";
                                        }
                                        ?>
                                    >

                                        <?php echo htmlspecialchars($genre["genre_name"]); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <div class="admin-form-group">

                            <label>Release Date</label>

                            <input
                                type="date"
                                name="release_date"
                                value="<?php echo htmlspecialchars($editAlbum["release_date"] ?? ""); ?>"
                                required
                            >

                        </div>


                        <div class="admin-form-group">

                            <label>Album Cover</label>

                            <input
                                type="file"
                                name="cover"
                                accept="image/jpeg, image/png, image/webp"
                            >

                            <small>JPG, PNG or WEBP. Maximum 5 MB.</small>

                            <?php if (isset($editAlbum["cover_path"]) && $editAlbum["cover_path"] !== "") { ?>

                                <p>Current cover:</p>

                                <img
                                    src="../<?php echo htmlspecialchars($editAlbum["cover_path"]); ?>"
                                    alt="Current album cover"
                                    width="120"
                                >

                            <?php } ?>

                        </div>


                        <div class="admin-form-group">

                            <label>Spotify URL</label>

                            <input
                                type="url"
                                name="spotify_url"
                                placeholder="https://open.spotify.com/..."
                                value="<?php echo htmlspecialchars($editAlbum["spotify_url"] ?? ""); ?>"
                            >

                        </div>


                        <div class="admin-form-group">

                            <label>YouTube URL</label>

                            <input
                                type="url"
                                name="youtube_url"
                                placeholder="https://youtube.com/..."
                                value="<?php echo htmlspecialchars($editAlbum["youtube_url"] ?? ""); ?>"
                            >

                        </div>


                        <button
                            type="submit"
                            name="action"
                            value="<?php if ($editAlbum) { echo "update"; } else { echo "add"; } ?>"
                            class="admin-primary-button"
                        >

                            <?php if ($editAlbum) { echo "Update Album"; } else { echo "Add Album"; } ?>

                        </button>


                        <?php if ($editAlbum) { ?>

                            <a href="albums.php" class="admin-cancel-button">
                                Cancel
                            </a>

                        <?php } ?>

                    </form>

                </section>


                <section class="admin-panel artist-info-panel">
                    <span class="panel-overline">SINE CATALOGUE</span>
                    <h3>Build the collection.</h3>

                    <p>
                        Each album belongs to an artist and a genre.
                        You can also attach its cover artwork and streaming links.
                    </p>

                    <p>
                        Make sure the artist and genre exist before adding an album.
                    </p>

                </section>

            </div>


            <!-- ALBUM TABLE -->

            <section class="admin-panel artist-table-panel">
                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">DATABASE RECORDS</span>
                        <h3>All Albums</h3>
                    </div>
                    <span class="record-count"><?php echo count($albums); ?> records</span>
                </div>

                <div class="admin-table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Cover</th>
                                <th>Album</th>
                                <th>Artist</th>
                                <th>Genre</th>
                                <th>Release Date</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php if (count($albums) > 0) { ?>

                                <?php foreach ($albums as $album) { ?>

                                    <tr>

                                        <td>
                                            <?php echo $album["album_id"]; ?>
                                        </td>

                                        <td>

                                            <?php if (isset($album["cover_path"]) && $album["cover_path"] !== "") { ?>

                                                <img
                                                    src="../<?php echo htmlspecialchars($album["cover_path"]); ?>"
                                                    alt="Album cover"
                                                    width="50"
                                                    height="50"
                                                    style="object-fit: cover; border-radius: 6px;"
                                                >

                                            <?php } else { ?>

                                                No cover

                                            <?php } ?>

                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($album["title"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($album["artist_name"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($album["genre_name"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($album["release_date"]); ?>
                                        </td>

                                        <td class="artist-actions">

                                            <a
                                                href="albums.php?edit=<?php echo $album["album_id"]; ?>"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST" class="delete-form">

                                                <input
                                                    type="hidden"
                                                    name="album_id"
                                                    value="<?php echo $album["album_id"]; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_album"
                                                    class="delete-button"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="7" class="empty-table">
                                        No albums have been added yet.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </section>

    </main>

</div>



</body>
</html>

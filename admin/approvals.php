<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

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

$error = "";
$success = "";

// PROCESS APPROVAL OR REJECTION
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $album_id = positiveInteger($_POST["album_id"] ?? "");
    $action = $_POST["action"] ?? "";

    if (!$album_id) {
        $error = "Invalid album.";
    }
    elseif ($action !== "approve" && $action !== "reject") {
        $error = "Invalid approval action.";
    }
    else {
        try {
            // Only pending albums of approved, registered artists can be processed.
            $stmt = $pdo->prepare(
                "SELECT albums.album_id
                 FROM albums
                 INNER JOIN artists ON albums.artist_id = artists.artist_id
                 INNER JOIN users ON artists.user_id = users.user_id
                 WHERE albums.album_id = :album_id
                 AND albums.approval_status = 'pending'
                 AND users.role = 'artist'
                 AND users.approval_status = 'approved'"
            );
            $stmt->execute([":album_id" => $album_id]);
            $album = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$album) {
                $error = "Album not found, already processed, or not eligible for approval.";
            }
            else {
                if ($action === "approve") {
                    $new_status = "approved";
                } else {
                    $new_status = "rejected";
                }

                // The status and account conditions are also checked when updating.
                $stmt = $pdo->prepare(
                    "UPDATE albums
                     INNER JOIN artists ON albums.artist_id = artists.artist_id
                     INNER JOIN users ON artists.user_id = users.user_id
                     SET albums.approval_status = :approval_status
                     WHERE albums.album_id = :album_id
                     AND albums.approval_status = 'pending'
                     AND users.role = 'artist'
                     AND users.approval_status = 'approved'"
                );
                $stmt->execute([
                    ":approval_status" => $new_status,
                    ":album_id" => $album_id
                ]);

                $stmt = $pdo->prepare("SELECT approval_status FROM albums WHERE album_id = :album_id");
                $stmt->execute([":album_id" => $album_id]);
                $updated = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$updated || $updated["approval_status"] !== $new_status) {
                    $error = "The album status could not be updated.";
                }
                elseif ($action === "approve") {
                    $success = "Album and its tracklist approved successfully.";
                }
                else {
                    $success = "Album submission rejected. Its tracks have been preserved.";
                }
            }
        }
        catch (PDOException $e) {
            $error = "A database error occurred while processing the album.";
        }
    }
}

// GET PENDING ARTIST ALBUM SUBMISSIONS
try {

    $stmt = $pdo->query(
        "SELECT
            albums.album_id,
            albums.title,
            albums.release_date,
            albums.cover_path,
            albums.spotify_url,
            albums.youtube_url,
            artists.artist_name,
            users.username,
            genres.genre_name,
            COUNT(tracks.track_id) AS track_count
         FROM albums
         INNER JOIN artists
            ON albums.artist_id = artists.artist_id
         INNER JOIN users
            ON artists.user_id = users.user_id
         INNER JOIN genres
            ON albums.genre_id = genres.genre_id
         LEFT JOIN tracks
            ON albums.album_id = tracks.album_id
         WHERE albums.approval_status = 'pending'
         AND users.role = 'artist'
         AND users.approval_status = 'approved'
         GROUP BY
            albums.album_id,
            albums.title,
            albums.release_date,
            albums.cover_path,
            albums.spotify_url,
            albums.youtube_url,
            artists.artist_name,
            users.username,
            genres.genre_name
         ORDER BY albums.release_date DESC"
    );

    $albums = [];
    while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $albums[] = $album;
    }

}
catch (PDOException $e) {

    $albums = [];
    $error = "Unable to load pending album submissions.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Album Approvals | SINE Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body class="admin-page">

    <div class="admin-layout">

        <!-- SIDEBAR -->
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

                <a href="albums.php">
                    <span class="nav-icon">▣</span>
                    Albums
                </a>

                <a href="approvals.php" class="active">
                    <span class="nav-icon">✓</span>
                    Approvals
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

                    <div class="admin-avatar">
                        <?php
                        echo htmlspecialchars(
                            strtoupper(substr($_SESSION["username"] ?? "A", 0, 1)),
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </div>

                    <div>

                        <strong>
                            <?php
                            echo htmlspecialchars(
                                $_SESSION["username"] ?? "Admin",
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>
                        </strong>

                        <small>Administrator</small>

                    </div>

                </div>

                <a href="../logout.php" class="logout-link">
                    ↪ Sign Out
                </a>

            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="admin-main">

            <header class="admin-topbar">

                <div>

                    <span class="breadcrumb">
                        Administration / Catalogue
                    </span>

                    <h1>Album Approvals</h1>

                </div>

                <span class="admin-status">
                    <span></span>
                    Admin Panel
                </span>

            </header>


            <section class="admin-content">

                <div class="admin-intro">

                    <div>

                        <h2>Pending Album Submissions</h2>

                        <p>
                            Review albums submitted by approved SINE artists
                            before they appear in the public catalogue.
                        </p>

                    </div>

                    <div class="artist-total">

                        <span>Pending Submissions</span>

                        <strong>
                            <?php echo count($albums); ?>
                        </strong>

                    </div>

                </div>


                <?php if ($success !== "") { ?>

                    <div class="admin-alert success">

                        <?php
                        echo htmlspecialchars(
                            $success,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </div>

                <?php } ?>


                <?php if ($error !== "") { ?>

                    <div class="admin-alert error">

                        <?php
                        echo htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </div>

                <?php } ?>


                <section class="admin-panel artist-table-panel">

                    <div class="table-heading">

                        <div>

                            <span class="panel-overline">
                                CATALOGUE MODERATION
                            </span>

                            <h3>Submitted Albums</h3>

                        </div>

                        <span class="record-count">
                            <?php echo count($albums); ?> pending
                        </span>

                    </div>


                    <?php if (count($albums) > 0) { ?>

                        <div class="admin-table-wrapper">

                            <table class="admin-table">

                                <thead>

                                    <tr>
                                        <th>Album</th>
                                        <th>Artist</th>
                                        <th>Genre</th>
                                        <th>Release Date</th>
                                        <th>Tracks</th>
                                        <th>Actions</th>
                                    </tr>

                                </thead>


                                <tbody>

                                    <?php foreach ($albums as $album) { ?>

                                        <tr>

                                            <td class="artist-name-cell">

                                                <?php
                                                echo htmlspecialchars(
                                                    $album["title"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>

                                                <?php if (isset($album["spotify_url"]) && $album["spotify_url"] !== "") { ?>

                                                    <br>

                                                    <a
                                                        href="<?php echo htmlspecialchars($album["spotify_url"], ENT_QUOTES, "UTF-8"); ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        Spotify
                                                    </a>

                                                <?php } ?>

                                                <?php if (isset($album["youtube_url"]) && $album["youtube_url"] !== "") { ?>

                                                    <br>

                                                    <a
                                                        href="<?php echo htmlspecialchars($album["youtube_url"], ENT_QUOTES, "UTF-8"); ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        YouTube
                                                    </a>

                                                <?php } ?>

                                            </td>


                                            <td>

                                                <?php
                                                echo htmlspecialchars(
                                                    $album["artist_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>

                                                <br>

                                                <small>
                                                    @<?php
                                                    echo htmlspecialchars(
                                                        $album["username"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    );
                                                    ?>
                                                </small>

                                            </td>


                                            <td>

                                                <?php
                                                echo htmlspecialchars(
                                                    $album["genre_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>

                                            </td>


                                            <td>

                                                <?php
                                                echo htmlspecialchars(
                                                    $album["release_date"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>

                                            </td>


                                            <td>

                                                <span class="album-count">
                                                    <?php echo (int) $album["track_count"]; ?>
                                                </span>

                                                <details>

                                                    <summary>View tracks</summary>

                                                    <?php

                                                    $trackStmt = $pdo->prepare(
                                                        "SELECT
                                                            track_number,
                                                            track_title,
                                                            duration_seconds
                                                         FROM tracks
                                                         WHERE album_id = :album_id
                                                         ORDER BY track_number ASC"
                                                    );

                                                    $trackStmt->execute([
                                                        ":album_id" => $album["album_id"]
                                                    ]);

                                                    $albumTracks = [];
                                                    while ($track = $trackStmt->fetch(PDO::FETCH_ASSOC)) {
                                                        $albumTracks[] = $track;
                                                    }

                                                    ?>

                                                    <?php if (count($albumTracks) > 0) { ?>

                                                        <ol>

                                                            <?php foreach ($albumTracks as $track) { ?>

                                                                <li>

                                                                    <?php
                                                                    echo htmlspecialchars(
                                                                        $track["track_title"],
                                                                        ENT_QUOTES,
                                                                        "UTF-8"
                                                                    );
                                                                    ?>

                                                                    <?php if ($track["duration_seconds"] !== null) { ?>

                                                                        <small>
                                                                            (
                                                                            <?php
                                                                            $seconds = $track["duration_seconds"] % 60;
                                                                            $minutes = ($track["duration_seconds"] - $seconds) / 60;
                                                                            echo $minutes . ":";
                                                                            if ($seconds < 10) {
                                                                                echo "0";
                                                                            }
                                                                            echo $seconds;
                                                                            ?>
                                                                            )
                                                                        </small>

                                                                    <?php } ?>

                                                                </li>

                                                            <?php } ?>

                                                        </ol>

                                                    <?php } else { ?>

                                                        <p>No tracks submitted yet.</p>

                                                    <?php } ?>

                                                </details>

                                            </td>


                                            <td>

                                                <div class="artist-actions">

                                                    <form
                                                        method="POST"
                                                        action="approvals.php"
                                                        onsubmit="return confirm('Approve this album and its tracklist?');"
                                                    >



                                                        <input
                                                            type="hidden"
                                                            name="album_id"
                                                            value="<?php echo (int) $album["album_id"]; ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="action"
                                                            value="approve"
                                                            class="edit-button"
                                                        >
                                                            Approve
                                                        </button>

                                                    </form>


                                                    <form
                                                        method="POST"
                                                        action="approvals.php"
                                                        onsubmit="return confirm('Reject this album submission? Its tracks will be preserved.');"
                                                    >



                                                        <input
                                                            type="hidden"
                                                            name="album_id"
                                                            value="<?php echo (int) $album["album_id"]; ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="action"
                                                            value="reject"
                                                            class="delete-button"
                                                        >
                                                            Reject
                                                        </button>

                                                    </form>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

                    <?php } else { ?>

                        <div class="empty-table">
                            No pending album submissions.
                        </div>

                    <?php } ?>

                </section>

            </section>

        </main>

    </div>

</body>

</html>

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

// GET ALBUMS FOR THE FORM
$albumQuery = $pdo->prepare(
    "SELECT album_id, title FROM albums ORDER BY title ASC"
);
$albumQuery->execute();
$albums = [];
while ($row = $albumQuery->fetch(PDO::FETCH_ASSOC)) {
    $albums[] = $row;
}

// ADD OR UPDATE A TRACK
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    (isset($_POST["add_track"]) || isset($_POST["update_track"]))) {

    $updating = isset($_POST["update_track"]);
    $track_id = positiveInteger($_POST["track_id"] ?? "");
    $album_id = positiveInteger($_POST["album_id"] ?? "");
    $track_number = positiveInteger($_POST["track_number"] ?? "");
    $track_title = "";
    if (isset($_POST["track_title"]) && gettype($_POST["track_title"]) === "string") {
        $track_title = trim($_POST["track_title"]);
    }
    $duration_input = $_POST["duration_seconds"] ?? "";
    $duration_seconds = null;
    if ($duration_input !== "") {
        $duration_seconds = positiveInteger($duration_input);
    }

    if (!$album_id || $track_title === "") {
        $error = "Please fill in all required fields and select a valid album.";
    } elseif (!$track_number) {
        $error = "Track number must be a positive integer.";
    } elseif ($duration_seconds === false) {
        $error = "Duration must be a positive number of seconds.";
    } elseif ($updating && !$track_id) {
        $error = "Invalid track selected.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT album_id FROM albums WHERE album_id = :album_id");
            $stmt->execute([":album_id" => $album_id]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $error = "Please select a valid album.";
            }

            if ($updating && !isset($error)) {
                $stmt = $pdo->prepare("SELECT track_id FROM tracks WHERE track_id = :track_id");
                $stmt->execute([":track_id" => $track_id]);
                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "Track not found.";
                }
            }

            if (!isset($error)) {
                $sql = "SELECT track_id FROM tracks
                        WHERE album_id = :album_id AND track_number = :track_number";
                $params = [":album_id" => $album_id, ":track_number" => $track_number];

                if ($updating) {
                    $sql .= " AND track_id != :track_id";
                    $params[":track_id"] = $track_id;
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "This track number already exists for this album.";
                } else {
                    $params = [
                        ":album_id" => $album_id,
                        ":track_number" => $track_number,
                        ":track_title" => $track_title,
                        ":duration_seconds" => $duration_seconds
                    ];

                    if ($updating) {
                        $sql = "UPDATE tracks SET album_id = :album_id,
                                track_number = :track_number, track_title = :track_title,
                                duration_seconds = :duration_seconds
                                WHERE track_id = :track_id";
                        $params[":track_id"] = $track_id;
                    } else {
                        $sql = "INSERT INTO tracks (album_id, track_number, track_title, duration_seconds)
                                VALUES (:album_id, :track_number, :track_title, :duration_seconds)";
                    }

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    if ($updating) {
                        $success = "Track updated successfully.";
                    } else {
                        $success = "Track added successfully.";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Could not save the track. Please check the entered information.";
        }
    }
}

// DELETE A TRACK
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete_track"])) {
    $track_id = positiveInteger($_POST["track_id"] ?? "");

    if (!$track_id) {
        $error = "Invalid track selected.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT track_id FROM tracks WHERE track_id = :track_id");
            $stmt->execute([":track_id" => $track_id]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $error = "Track not found.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM tracks WHERE track_id = :track_id");
                $stmt->execute([":track_id" => $track_id]);
                $success = "Track deleted successfully.";
            }
        } catch (PDOException $e) {
            $error = "Could not delete the track.";
        }
    }
}

// GET THE TRACK BEING EDITED
$editTrack = null;

if (isset($_GET["edit"])) {
    $track_id = positiveInteger($_GET["edit"]);
    if ($track_id) {
        $stmt = $pdo->prepare("SELECT * FROM tracks WHERE track_id = :track_id");
        $stmt->execute([":track_id" => $track_id]);
        $editTrack = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$editTrack && !isset($success)) {
        $error = "Track not found.";
    }
}

// GET ALL TRACKS
$trackQuery = $pdo->prepare(
    "SELECT tracks.*, albums.title AS album_title
     FROM tracks INNER JOIN albums ON tracks.album_id = albums.album_id
     ORDER BY albums.title ASC, tracks.track_number ASC"
);
$trackQuery->execute();
$tracks = [];
while ($row = $trackQuery->fetch(PDO::FETCH_ASSOC)) {
    $tracks[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Track Management | SINE Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

	

<style>
/* Keep the Track Information card only as tall as its own content. */
.track-grid {
    align-items: start;
}
.track-info-panel {
    align-self: start;
    height: fit-content;
}
.track-info-panel p:last-child {
    margin-bottom: 0;
}
</style>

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

    <a href="tracks.php" class="active">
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
                <h1>Track Management</h1>
            </div>
            <span class="admin-status"><span></span>Admin Panel</span>
        </header>


        <section class="admin-content">

            <div class="admin-intro">
                <div>
                    <h2>Tracks</h2>
                    <p>Manage tracks belonging to albums in the SINE catalogue.</p>
                </div>
                <div class="artist-total">
                    <span>Total Tracks</span>
                    <strong><?php echo count($tracks); ?></strong>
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


            <div class="artist-grid track-grid">


              

                <div class="admin-panel">

                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">CATALOGUE MANAGEMENT</span>
                            <h3><?php if ($editTrack) { echo "Edit Track"; } else { echo "Add New Track"; } ?></h3>
                        </div>
                        <span class="panel-symbol">+</span>
                    </div>

                    <form method="POST">

                        <?php if ($editTrack) { ?>

                            <input
                                type="hidden"
                                name="track_id"
                                value="<?php echo $editTrack["track_id"]; ?>"
                            >

                        <?php } ?>


                        <div class="admin-form-group">

                            <label>Album</label>

                            <select name="album_id" required>

                                <option value="">Select Album</option>

                                <?php foreach ($albums as $album) { ?>

                                    <option
                                        value="<?php echo $album["album_id"]; ?>"
                                        <?php
                                        if (
                                            isset($editTrack["album_id"]) &&
                                            $editTrack["album_id"] == $album["album_id"]
                                        ) {
                                            echo "selected";
                                        }
                                        ?>
                                    >

                                        <?php echo htmlspecialchars($album["title"]); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <div class="admin-form-group">

                            <label>Track Number</label>

                            <input
                                type="number"
                                name="track_number"
                                min="1"
                                placeholder="e.g. 1"
                                value="<?php echo htmlspecialchars((string)($editTrack["track_number"] ?? "")); ?>"
                                required
                            >

                        </div>


                        <div class="admin-form-group">

                            <label>Track Title</label>

                            <input
                                type="text"
                                name="track_title"
                                placeholder="Enter track title"
                                value="<?php echo htmlspecialchars($editTrack["track_title"] ?? ""); ?>"
                                maxlength="200"
                                required
                            >

                        </div>


                        <div class="admin-form-group">

                            <label>Duration (seconds)</label>

                            <input
                                type="number"
                                name="duration_seconds"
                                min="1"
                                placeholder="e.g. 245"
                                value="<?php echo htmlspecialchars((string)($editTrack["duration_seconds"] ?? "")); ?>"
                            >

                            <small>Optional. Example: 245 = 4 minutes 5 seconds.</small>

                        </div>


                        <button
                            type="submit"
                            name="<?php if ($editTrack) { echo "update_track"; } else { echo "add_track"; } ?>"
                            class="admin-primary-button"
                        >

                            <?php if ($editTrack) { echo "Update Track"; } else { echo "Add Track"; } ?>

                        </button>


                        <?php if ($editTrack) { ?>

                            <a href="tracks.php" class="admin-cancel-button">
                                Cancel
                            </a>

                        <?php } ?>

                    </form>

                </div>




                <div class="admin-panel artist-info-panel track-info-panel">

                    <h3>Track Information</h3>

                    <p>
                        Each track belongs to one album.
                        Track numbers determine the playback order.
                    </p>

                    <p>
                        Duration is stored in seconds.
                        For example, a track lasting 3 minutes and 30 seconds
                        should be entered as 210.
                    </p>

                </div>

            </div>


        

            <div class="admin-panel records-panel">

                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">DATABASE RECORDS</span>
                        <h3>All Tracks</h3>
                    </div>
                    <span class="record-count"><?php echo count($tracks); ?> records</span>
                </div>

                <div class="admin-table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Track Number</th>
                                <th>Track Title</th>
                                <th>Album</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php if (count($tracks) > 0) { ?>

                                <?php foreach ($tracks as $track) { ?>

                                    <tr>

                                        <td>
                                            <?php echo $track["track_id"]; ?>
                                        </td>

                                        <td>
                                            <?php echo $track["track_number"]; ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($track["track_title"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($track["album_title"]); ?>
                                        </td>

                                        <td>

                                            <?php

                                            if ($track["duration_seconds"] !== null) {

                                                $minutes = (int) ($track["duration_seconds"] / 60);
                                                $seconds = $track["duration_seconds"] % 60;
                                                echo $minutes . ":";
                                                if ($seconds < 10) {
                                                    echo "0";
                                                }
                                                echo $seconds;

                                            }
                                            else {

                                                echo "Not specified";

                                            }

                                            ?>

                                        </td>

                                        <td class="artist-actions">

                                            <a
                                                href="tracks.php?edit=<?php echo $track["track_id"]; ?>"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST" class="delete-form">

                                                <input
                                                    type="hidden"
                                                    name="track_id"
                                                    value="<?php echo $track["track_id"]; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_track"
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
                                    <td colspan="6" class="empty-table">
                                        No tracks have been added yet.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>


</body>
</html>

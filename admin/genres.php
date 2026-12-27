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

// ADD OR UPDATE GENRE
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    (isset($_POST["add_genre"]) || isset($_POST["update_genre"]))) {

    $updating = isset($_POST["update_genre"]);
    $genre_id = positiveInteger($_POST["genre_id"] ?? "");
    $genre_name = "";
    if (isset($_POST["genre_name"]) && gettype($_POST["genre_name"]) === "string") {
        $genre_name = trim($_POST["genre_name"]);
    }

    if ($genre_name === "") {
        $error = "Please enter a genre name.";
    } elseif ($updating && !$genre_id) {
        $error = "Invalid genre selected.";
    } else {
        try {
            if ($updating) {
                $stmt = $pdo->prepare("SELECT genre_id FROM genres WHERE genre_id = :genre_id");
                $stmt->execute([":genre_id" => $genre_id]);
                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "Genre not found.";
                }
            }

            if (!isset($error)) {
                $sql = "SELECT genre_id FROM genres WHERE genre_name = :genre_name";
                $params = [":genre_name" => $genre_name];

                if ($updating) {
                    $sql .= " AND genre_id != :genre_id";
                    $params[":genre_id"] = $genre_id;
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "This genre already exists.";
                } else {
                    if ($updating) {
                        $sql = "UPDATE genres SET genre_name = :genre_name WHERE genre_id = :genre_id";
                    } else {
                        $sql = "INSERT INTO genres (genre_name) VALUES (:genre_name)";
                    }

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    if ($updating) {
                        $success = "Genre updated successfully.";
                    } else {
                        $success = "Genre added successfully.";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Could not save the genre. Please check the entered information.";
        }
    }
}

// DELETE GENRE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete_genre"])) {
    $genre_id = positiveInteger($_POST["genre_id"] ?? "");

    if (!$genre_id) {
        $error = "Invalid genre selected.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT genre_id FROM genres WHERE genre_id = :genre_id");
            $stmt->execute([":genre_id" => $genre_id]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $error = "Genre not found.";
            } else {
                $stmt = $pdo->prepare("SELECT album_id FROM albums WHERE genre_id = :genre_id");
                $stmt->execute([":genre_id" => $genre_id]);

                if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                    $error = "This genre cannot be deleted because albums use it.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM genres WHERE genre_id = :genre_id");
                    $stmt->execute([":genre_id" => $genre_id]);
                    $success = "Genre deleted successfully.";
                }
            }
        } catch (PDOException $e) {
            $error = "Could not delete the genre.";
        }
    }
}

// GET GENRE BEING EDITED
$editGenre = null;

if (isset($_GET["edit"])) {
    $genre_id = positiveInteger($_GET["edit"]);
    if ($genre_id) {
        $stmt = $pdo->prepare("SELECT * FROM genres WHERE genre_id = :genre_id");
        $stmt->execute([":genre_id" => $genre_id]);
        $editGenre = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$editGenre && !isset($success)) {
        $error = "Genre not found.";
    }
}

// GET ALL GENRES
$genreQuery = $pdo->prepare(
    "SELECT genres.*, COUNT(albums.album_id) AS album_count
     FROM genres LEFT JOIN albums ON genres.genre_id = albums.genre_id
     GROUP BY genres.genre_id ORDER BY genres.genre_name ASC"
);
$genreQuery->execute();
$genres = [];
while ($row = $genreQuery->fetch(PDO::FETCH_ASSOC)) {
    $genres[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Genre Management | SINE Admin</title>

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

    <a href="artists.php" >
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

    <a href="genres.php" class="active">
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


    <!-- MAIN CONTENT -->

    <main class="admin-main">

        <header class="admin-topbar">
            <div>
                <span class="breadcrumb">Administration / Catalogue</span>
                <h1>Genre Management</h1>
            </div>
            <span class="admin-status"><span></span>Admin Panel</span>
        </header>


        <section class="admin-content">

            <div class="admin-intro">
                <div>
                    <h2>Genres</h2>
                    <p>Organize the musical genres available in SINE.</p>
                </div>
                <div class="artist-total">
                    <span>Total Genres</span>
                    <strong><?php echo count($genres); ?></strong>
                </div>
            </div>


            <!-- MESSAGES -->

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


                <!-- GENRE FORM -->

                <div class="admin-panel">

                    <div class="panel-heading">
                        <div>
                            <span class="panel-overline">CATALOGUE MANAGEMENT</span>
                            <h3><?php if ($editGenre) { echo "Edit Genre"; } else { echo "Add New Genre"; } ?></h3>
                        </div>
                        <span class="panel-symbol">+</span>
                    </div>

                    <form method="POST">

                        <?php if ($editGenre) { ?>

                            <input
                                type="hidden"
                                name="genre_id"
                                value="<?php echo $editGenre["genre_id"]; ?>"
                            >

                        <?php } ?>


                        <div class="admin-form-group">

                            <label>Genre Name</label>

                            <input
                                type="text"
                                name="genre_name"
                                placeholder="e.g. Rock, Jazz, Pop"
                                value="<?php echo htmlspecialchars($editGenre["genre_name"] ?? ""); ?>"
                                maxlength="50"
                                required
                            >

                        </div>


                        <button
                            type="submit"
                            name="<?php if ($editGenre) { echo "update_genre"; } else { echo "add_genre"; } ?>"
                            class="admin-primary-button"
                        >

                            <?php if ($editGenre) { echo "Update Genre"; } else { echo "Add Genre"; } ?>

                        </button>


                        <?php if ($editGenre) { ?>

                            <a href="genres.php" class="admin-cancel-button">
                                Cancel
                            </a>

                        <?php } ?>

                    </form>

                </div>


                <!-- INFORMATION PANEL -->

                <div class="admin-panel artist-info-panel">

                    <h3>About Genres</h3>

                    <p>
                        Genres help listeners discover music by style
                        and organize the SINE catalogue.
                    </p>

                    <p>
                        Each album must be assigned one genre.
                        Genres already used by albums cannot be deleted.
                    </p>

                </div>

            </div>


            <!-- GENRE TABLE -->

            <div class="admin-panel records-panel">

                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">DATABASE RECORDS</span>
                        <h3>All Genres</h3>
                    </div>
                    <span class="record-count"><?php echo count($genres); ?> records</span>
                </div>

                <div class="admin-table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Genre</th>
                                <th>Albums</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php if (count($genres) > 0) { ?>

                                <?php foreach ($genres as $genre) { ?>

                                    <tr>

                                        <td>
                                            <?php echo $genre["genre_id"]; ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($genre["genre_name"]); ?>
                                        </td>

                                        <td>
                                            <?php echo $genre["album_count"]; ?>
                                        </td>

                                        <td class="artist-actions">

                                            <a
                                                href="genres.php?edit=<?php echo $genre["genre_id"]; ?>"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST" class="delete-form">

                                                <input
                                                    type="hidden"
                                                    name="genre_id"
                                                    value="<?php echo $genre["genre_id"]; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_genre"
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
                                    <td colspan="4">
                                        No genres have been added yet.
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

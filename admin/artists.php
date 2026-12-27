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
$message = "";

// HANDLE ADD, UPDATE AND DELETE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"])) {
    $action = $_POST["action"];
    $artist_id = positiveInteger($_POST["artist_id"] ?? "");
    $artist_name = "";
    if (isset($_POST["artist_name"]) && gettype($_POST["artist_name"]) === "string") {
        $artist_name = trim($_POST["artist_name"]);
    }

    try {
        if ($action === "add" || $action === "update") {
            if ($action === "update") {
                if (!$artist_id) {
                    $error = "Invalid artist selected.";
                } else {
                    $stmt = $pdo->prepare("SELECT artist_id FROM artists WHERE artist_id = :artist_id");
                    $stmt->execute([":artist_id" => $artist_id]);
                    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                        $error = "Artist not found.";
                    }
                }
            }

            if ($error === "") {
                if ($artist_name === "") {
                    $error = "Please enter an artist name.";
                } elseif (strlen($artist_name) > 150) {
                    $error = "Artist name cannot exceed 150 bytes.";
                } elseif ($action === "add") {
                    // A catalogue artist created by the admin is not a user account.
                    $stmt = $pdo->prepare("INSERT INTO artists (artist_name) VALUES (:artist_name)");
                    $stmt->execute([":artist_name" => $artist_name]);
                    header("Location: artists.php?status=added");
                    exit;
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE artists SET artist_name = :artist_name WHERE artist_id = :artist_id"
                    );
                    $stmt->execute([
                        ":artist_name" => $artist_name,
                        ":artist_id" => $artist_id
                    ]);
                    header("Location: artists.php?status=updated");
                    exit;
                }
            }
        } elseif ($action === "delete") {
            if (!$artist_id) {
                $error = "Invalid artist selected.";
            } else {
                $stmt = $pdo->prepare("SELECT user_id FROM artists WHERE artist_id = :artist_id");
                $stmt->execute([":artist_id" => $artist_id]);
                $artist = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$artist) {
                    $error = "Artist not found.";
                } elseif ($artist["user_id"] !== null) {
                    header("Location: artists.php?status=account_linked");
                    exit;
                } else {
                    // Do not delete an artist whose catalogue contains albums.
                    $stmt = $pdo->prepare("SELECT album_id FROM albums WHERE artist_id = :artist_id");
                    $stmt->execute([":artist_id" => $artist_id]);

                    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                        header("Location: artists.php?status=linked");
                        exit;
                    } else {
                        // Check that the record is still unlinked when deleting it.
                        // The albums foreign key also prevents deleting an artist with albums.
                        $stmt = $pdo->prepare(
                            "DELETE FROM artists WHERE artist_id = :artist_id AND user_id IS NULL"
                        );
                        $stmt->execute([":artist_id" => $artist_id]);

                        // Confirm the record is gone using the course's fetch() method.
                        $stmt = $pdo->prepare("SELECT artist_id FROM artists WHERE artist_id = :artist_id");
                        $stmt->execute([":artist_id" => $artist_id]);
                        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                            $error = "The artist could not be deleted.";
                        } else {
                            header("Location: artists.php?status=deleted");
                            exit;
                        }
                    }
                }
            }
        } else {
            $error = "Invalid artist action.";
        }
    } catch (PDOException $e) {
        $error = "Unable to save changes. Check the artist details and linked records.";
    }
}

// STATUS MESSAGES
if (isset($_GET["status"])) {

    if ($_GET["status"] == "added") {
        $message = "Artist added successfully.";
    }
    else if ($_GET["status"] == "updated") {
        $message = "Artist updated successfully.";
    }
    else if ($_GET["status"] == "deleted") {
        $message = "Artist deleted successfully.";
    }
    else if ($_GET["status"] == "linked") {
        $error = "This artist cannot be deleted because albums are linked to it.";
    }
    else if ($_GET["status"] == "account_linked") {
        $error = "This artist is linked to a user account. Manage the account through User Management.";
    }

}
// GET ARTIST FOR EDITING
$edit_artist = null;

if (isset($_GET["edit"])) {

    $edit_id = positiveInteger($_GET["edit"]);

    $sql = "SELECT * FROM artists
            WHERE artist_id = :artist_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":artist_id" => $edit_id
    ]);

    $edit_artist = $stmt->fetch(PDO::FETCH_ASSOC);

}

// GET ALL ARTISTS
$sql = "SELECT artists.artist_id,
               artists.artist_name,
               COUNT(albums.album_id) AS album_count
        FROM artists
        LEFT JOIN albums
        ON artists.artist_id = albums.artist_id
        GROUP BY artists.artist_id, artists.artist_name
        ORDER BY artists.artist_name ASC";

$stmt = $pdo->query($sql);

$artists = [];
while ($artist = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $artists[] = $artist;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Artist Management | SINE Admin</title>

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

    <a href="artists.php" class="active">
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

    <a href="reviews.php">
        <span class="nav-icon">☰</span>
        Reviews
    </a>

</nav>
            <div class="sidebar-bottom">

                <div class="admin-user">

                    <div class="admin-avatar">
                        <?php echo htmlspecialchars(strtoupper(substr($_SESSION["username"], 0, 1))); ?>
                    </div>

                    <div>
                        <strong>
                            <?php echo htmlspecialchars($_SESSION["username"]); ?>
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
                    <span class="breadcrumb">Administration / Catalogue</span>
                    <h1>Artist Management</h1>
                </div>

                <span class="admin-status">
                    <span></span>
                    Admin Panel
                </span>

            </header>

            <section class="admin-content">

                <div class="admin-intro">

                    <div>
                        <h2>Artists</h2>
                        <p>Manage the artists featured in the SINE catalogue.</p>
                    </div>

                    <div class="artist-total">
                        <span>Total Artists</span>
                        <strong><?php echo count($artists); ?></strong>
                    </div>

                </div>

                <!-- MESSAGES -->
                <?php if ($message != "") { ?>

                    <div class="admin-alert success">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

                <?php } ?>

                <?php if ($error != "") { ?>

                    <div class="admin-alert error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php } ?>

                <div class="artist-grid">

                    <!-- ARTIST FORM -->
                    <section class="admin-panel artist-form-panel">

                        <div class="panel-heading">

                            <div>
                                <span class="panel-overline">
                                    CATALOGUE MANAGEMENT
                                </span>

                                <h3>
                                    <?php
                                    if ($edit_artist) { echo "Edit Artist"; } else { echo "Add New Artist"; }
                                    ?>
                                </h3>
                            </div>

                            <span class="panel-symbol">+</span>

                        </div>

                        <form method="POST" action="artists.php">

                            <?php if ($edit_artist) { ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="update"
                                >

                                <input
                                    type="hidden"
                                    name="artist_id"
                                    value="<?php echo $edit_artist["artist_id"]; ?>"
                                >

                            <?php } else { ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="add"
                                >

                            <?php } ?>

                            <div class="admin-form-group">

                                <label for="artist_name">
                                    Artist Name
                                </label>

                                <input
                                    type="text"
                                    id="artist_name"
                                    name="artist_name"
                                    maxlength="150"
                                    placeholder="e.g. Radiohead"
                                    value="<?php
                                    if ($edit_artist) { echo htmlspecialchars($edit_artist["artist_name"]); }
                                    ?>"
                                    required
                                >

                                <small>
                                    Enter the artist or band's official name.
                                </small>

                            </div>

                            <button type="submit" class="admin-primary-button">

                                <?php
                                if ($edit_artist) { echo "Save Changes"; } else { echo "Add Artist"; }
                                ?>

                            </button>

                            <?php if ($edit_artist) { ?>

                                <a href="artists.php" class="admin-cancel-button">
                                    Cancel
                                </a>

                            <?php } ?>

                        </form>

                    </section>

                    <!-- ARTIST INFORMATION -->
                    <section class="admin-panel artist-info-panel">

                        <span class="panel-overline">
                            SINE CATALOGUE
                        </span>

                        <h3>Build the collection.</h3>

                        <p>
                            Artists are the foundation of the music catalogue.
                            Add artists before creating their albums and tracks.
                        </p>

                        <div class="info-stat">
                            <strong><?php echo count($artists); ?></strong>
                            <span>Artists currently registered</span>
                        </div>

                    </section>

                </div>

                <!-- ARTIST TABLE -->
                <section class="admin-panel artist-table-panel">

                    <div class="table-heading">

                        <div>
                            <span class="panel-overline">
                                DATABASE RECORDS
                            </span>

                            <h3>All Artists</h3>
                        </div>

                        <span class="record-count">
                            <?php echo count($artists); ?> records
                        </span>

                    </div>

                    <div class="admin-table-wrapper">

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>ID</th>
                                    <th>Artist Name</th>
                                    <th>Albums</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (count($artists) > 0) { ?>

                                    <?php foreach ($artists as $artist) { ?>

                                        <tr>

                                            <td class="artist-id">
                                                #<?php echo $artist["artist_id"]; ?>
                                            </td>

                                            <td class="artist-name-cell">
                                                <?php echo htmlspecialchars($artist["artist_name"]); ?>
                                            </td>

                                            <td>
                                                <span class="album-count">
                                                    <?php echo $artist["album_count"]; ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="artist-actions">

                                                    <a
                                                        href="artists.php?edit=<?php echo $artist["artist_id"]; ?>"
                                                        class="edit-button"
                                                    >
                                                        Edit
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="artists.php"
                                                        onsubmit="return confirm('Are you sure you want to delete this artist?');"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="delete"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="artist_id"
                                                            value="<?php echo $artist["artist_id"]; ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="delete-button"
                                                        >
                                                            Delete
                                                        </button>

                                                    </form>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php } ?>

                                <?php } else { ?>

                                    <tr>

                                        <td colspan="4" class="empty-table">
                                            No artists have been added yet.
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
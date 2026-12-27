<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
requireApprovedArtist();

$error = "";
$success = "";

// Retrieve the artist linked to the logged-in account.
$stmt = $pdo->prepare("SELECT artist_id, artist_name FROM artists WHERE user_id = :user_id");
$stmt->execute([":user_id" => $_SESSION["user_id"]]);
$artist = $stmt->fetch(PDO::FETCH_ASSOC);

if ($artist && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST["artist_name"]) || gettype($_POST["artist_name"]) !== "string") {
        $error = "Please enter your artist name.";
    } else {
        $artist_name = trim($_POST["artist_name"]);

        if ($artist_name == "") {
            $error = "Please enter your artist name.";
        } elseif (strlen($artist_name) > 150) {
            $error = "Artist name cannot exceed 150 characters.";
        } else {
            try {
                // Update only the artist owned by the current account.
                $stmt = $pdo->prepare("UPDATE artists
                    SET artist_name = :artist_name
                    WHERE artist_id = :artist_id AND user_id = :user_id");
                $stmt->execute([
                    ":artist_name" => $artist_name,
                    ":artist_id" => $artist["artist_id"],
                    ":user_id" => $_SESSION["user_id"]
                ]);

                $artist["artist_name"] = $artist_name;
                $success = "Your artist profile has been updated.";
            } catch (PDOException $e) {
                $error = "Your changes could not be saved. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Artist Profile | SINE</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/artist.css">
</head>
<body class="sine-artist-studio">
    <header class="studio-header">
        <a class="studio-brand" href="../index.php">SINE.</a>
        <nav class="studio-top-nav">
            <a href="../explore.php">Explore</a>
            <a href="../profile.php">My Profile</a>
            <a href="../logout.php">Log out</a>
        </nav>
    </header>
    <div class="studio-layout">
        <aside class="studio-sidebar">
            <p class="studio-eyebrow">Artist studio</p>
            <nav>
                <a href="index.php">Dashboard</a>
                <?php if ($artist) { ?>
                    <a href="albums.php">My albums</a>
                    <a href="tracks.php">My tracks</a>
                    <a class="studio-active" href="edit_profile.php">Edit artist profile</a>
                <?php } ?>
            </nav>
        </aside>
        <main class="studio-main">
            <h1>Edit artist profile.</h1>
            <?php if (!$artist) { ?>
                <p class="studio-muted">Artist profile unavailable. Please contact the administrator.</p>
                <a class="studio-button" href="index.php">Back to dashboard</a>
            <?php } else { ?>
                <p class="studio-muted">Manage the name shown on your artist page and releases.</p>
                <section class="studio-panel">
                    <div class="studio-panel-heading">
                        <h2>Artist details</h2>
                        <a class="studio-button" href="index.php">Back to dashboard</a>
                    </div>
                    <?php if ($error != "") { ?>
                        <p class="studio-rejected"><?php echo htmlspecialchars($error); ?></p>
                    <?php } ?>
                    <?php if ($success != "") { ?>
                        <p class="studio-approved"><?php echo htmlspecialchars($success); ?></p>
                    <?php } ?>
                    <form method="POST" action="edit_profile.php">

                        <div class="form-group">
                            <label for="artist_name">Artist / stage name</label>
                            <input type="text" id="artist_name" name="artist_name"
                                maxlength="150" required
                                value="<?php echo htmlspecialchars($artist["artist_name"]); ?>">
                        </div>
                        <button class="auth-button" type="submit">Save changes</button>
                    </form>
                </section>
            <?php } ?>
        </main>
    </div>
    <?php include_once "../includes/footer.php"; ?>
</body>
</html>

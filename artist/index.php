<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
requireApprovedArtist();

$stmt = $pdo->prepare("SELECT artist_id, artist_name FROM artists WHERE user_id = :user_id");
$stmt->execute(["user_id" => $_SESSION["user_id"]]);
$artist = $stmt->fetch(PDO::FETCH_ASSOC);
$albums = [];
$approved = 0;
$pending = 0;
$rejected = 0;
if ($artist) {
    $stmt = $pdo->prepare("SELECT album_id, title, release_date, approval_status FROM albums WHERE artist_id = :artist_id ORDER BY album_id DESC");
    $stmt->execute(["artist_id" => $artist["artist_id"]]);
    while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $albums[] = $album;
        if ($album["approval_status"] == "approved") {
            $approved++;
        } elseif ($album["approval_status"] == "pending") {
            $pending++;
        } elseif ($album["approval_status"] == "rejected") {
            $rejected++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Dashboard | SINE</title>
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
                <a class="studio-active" href="index.php">Dashboard</a>
                <?php if ($artist) { ?>
                    <a href="albums.php">My albums</a>
                    <a href="tracks.php">My tracks</a>
                    <a href="edit_profile.php">Edit artist profile</a>
                <?php } ?>
            </nav>
        </aside>
        <main class="studio-main">
            <p class="studio-eyebrow">Artist dashboard</p>
            <?php if (!$artist) { ?>
                <h1>Artist profile unavailable.</h1>
                <p>Please contact the administrator to check your linked artist profile.</p>
            <?php } else { ?>
                <h1>Welcome, <?php echo htmlspecialchars($artist["artist_name"]); ?>.</h1>
                <p class="studio-muted">Manage your music and track your submissions.</p>
                <section class="studio-stats">
                    <div class="studio-stat"><span>Total albums</span><strong><?php echo count($albums); ?></strong></div>
                    <div class="studio-stat"><span>Approved</span><strong class="studio-approved"><?php echo $approved; ?></strong></div>
                    <div class="studio-stat"><span>Pending</span><strong class="studio-pending"><?php echo $pending; ?></strong></div>
                    <div class="studio-stat"><span>Rejected</span><strong class="studio-rejected"><?php echo $rejected; ?></strong></div>
                </section>
                <section class="studio-panel">
                    <div class="studio-panel-heading">
                        <div><p class="studio-eyebrow">Your catalogue</p><h2>My releases</h2></div>
                        <a class="studio-button" href="albums.php">+ Add album</a>
                    </div>
                    <?php if (count($albums) == 0) { ?>
                        <p class="studio-empty">No albums yet. Add your first release to get started.</p>
                    <?php } else { ?>
                        <div class="studio-table-wrap">
                            <table class="studio-table">
                                <thead><tr><th>Album</th><th>Release date</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($albums as $album) { ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($album["title"]); ?></td>
                                        <td><?php echo htmlspecialchars($album["release_date"] ?? ""); ?></td>
                                        <td><span class="studio-status studio-<?php echo htmlspecialchars($album["approval_status"]); ?>"><?php echo htmlspecialchars($album["approval_status"]); ?></span></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </section>
            <?php } ?>
        </main>
    </div>
    <?php include_once "../includes/footer.php"; ?>
</body>
</html>

<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireApprovedArtist();
$stmt = $pdo->prepare('SELECT artist_id FROM artists WHERE user_id = :user_id');
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$artist = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$artist) { header('Location: index.php'); exit; }
$artistId = $artist['artist_id'];
$stmt = $pdo->prepare('SELECT album_id, title, approval_status FROM albums WHERE artist_id = :artist_id ORDER BY title');
$stmt->execute(['artist_id' => $artistId]);
$albums = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { $albums[] = $row; }
$albumId = $_POST['album_id'] ?? $_GET['album_id'] ?? ($albums[0]['album_id'] ?? '');
$album = null;
foreach ($albums as $row) { if ((string)$row['album_id'] === $albumId || $row['album_id'] === $albumId) { $album = $row; } }
$error = '';
$edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $trackId = $_POST['track_id'] ?? '';
    if (!$album) { $error = 'Select an album you own.'; }
    else {
        try {
            if ($action === 'delete') {
                if (($_POST['confirm_delete'] ?? '') !== 'yes') { $error = 'Confirm deletion first.'; }
                else {
                    $stmt = $pdo->prepare('DELETE FROM tracks WHERE track_id = :id AND album_id = :album_id');
                    $stmt->execute(['id' => $trackId, 'album_id' => $albumId]);
                }
            } elseif ($action === 'create' || $action === 'edit') {
                $title = trim($_POST['track_title'] ?? '');
                $number = $_POST['track_number'] ?? '';
                $duration = $_POST['duration_seconds'] ?? '';
                // Check each character using the string functions from the course.
                $valid = gettype($number) === 'string' && gettype($duration) === 'string' && $number !== '';
                for ($i = 0; $valid && $i < strlen($number); $i++) {
                    if (strpos('0123456789', substr($number, $i, 1)) === false) { $valid = false; }
                }
                for ($i = 0; $valid && $i < strlen($duration); $i++) {
                    if (strpos('0123456789', substr($duration, $i, 1)) === false) { $valid = false; }
                }
                if (!$valid || $number < 1 || $number > 2147483647 || ($duration !== '' && ($duration < 1 || $duration > 2147483647)) || $title === '' || strlen($title) > 200) {
                    $error = 'Enter a valid title, positive track number and optional positive duration.';
                } else {
                    $stmt = $pdo->prepare('SELECT track_id FROM tracks WHERE album_id = :album_id AND track_number = :number');
                    $stmt->execute(['album_id' => $albumId, 'number' => $number]);
                    $duplicate = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($duplicate && ($action === 'create' || $duplicate['track_id'] != $trackId)) { $error = 'That track number is already used.'; }
                    else {
                        if ($duration === '') { $duration = null; }
                        $values = ['album_id' => $albumId, 'number' => $number, 'title' => $title, 'duration' => $duration];
                        if ($action === 'create') {
                            $stmt = $pdo->prepare('INSERT INTO tracks (album_id, track_number, track_title, duration_seconds) VALUES (:album_id, :number, :title, :duration)');
                        } else {
                            $stmt = $pdo->prepare('UPDATE tracks SET track_number = :number, track_title = :title, duration_seconds = :duration WHERE track_id = :id AND album_id = :album_id');
                            $values['id'] = $trackId;
                        }
                        $stmt->execute($values);
                    }
                }
            } else { $error = 'Invalid action.'; }
            if ($error === '') { header('Location: tracks.php?album_id=' . $album['album_id'] . '&saved=1'); exit; }
        } catch (PDOException $e) { $error = 'Unable to save changes. Check the track details.'; }
    }
}
$tracks = [];
if ($album) {
    $stmt = $pdo->prepare('SELECT * FROM tracks WHERE album_id = :album_id ORDER BY track_number');
    $stmt->execute(['album_id' => $albumId]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { $tracks[] = $row; }
    if (isset($_GET['edit'])) {
        foreach ($tracks as $row) { if ((string)$row['track_id'] === $_GET['edit']) { $edit = $row; } }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My tracks | SINE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/artist.css"></head>
<body class="sine-artist-studio">
<header class="studio-header"><a class="studio-brand" href="../index.php">SINE.</a><nav class="studio-top-nav"><a href="../explore.php">Explore</a><a href="../profile.php">My Profile</a><a href="../logout.php">Log out</a></nav></header>
<div class="studio-layout"><aside class="studio-sidebar"><p class="studio-eyebrow">Artist studio</p><nav><a href="index.php">Dashboard</a><a href="albums.php">My albums</a><a class="studio-active" href="tracks.php">My tracks</a><a href="edit_profile.php">Edit artist profile</a></nav></aside>
<main class="studio-main"><p class="studio-eyebrow">Your catalogue</p><h1>My tracks</h1><p class="studio-muted">Manage the songs in your releases.</p>
<?php if ($error !== '') { ?><p class="studio-message studio-rejected"><?php echo htmlspecialchars($error); ?></p><?php } elseif (isset($_GET['saved'])) { ?><p class="studio-message studio-approved">Changes saved.</p><?php } ?>
<section class="studio-panel"><h2>Select album</h2>
<?php if (count($albums) === 0) { ?><p class="studio-muted">Create an album first.</p><a class="studio-button" href="albums.php">My albums</a><?php } else { ?>
<form method="get" class="studio-album-form"><label>Album<select name="album_id" required><?php foreach ($albums as $row) { ?><option value="<?php echo htmlspecialchars($row['album_id']); ?>" <?php if ($album && $row['album_id'] == $album['album_id']) { echo 'selected'; } ?>><?php echo htmlspecialchars($row['title']); ?></option><?php } ?></select></label><button class="studio-button" type="submit">View tracks</button></form><?php } ?></section>
<?php if ($album) { ?>
<section class="studio-panel"><div class="studio-panel-heading"><h2><?php if ($edit) { echo 'Edit track'; } else { echo 'Add track'; } ?></h2><span class="studio-status studio-<?php echo htmlspecialchars($album['approval_status']); ?>"><?php echo htmlspecialchars($album['approval_status']); ?></span></div>
<form method="post" class="studio-album-form"><input type="hidden" name="album_id" value="<?php echo htmlspecialchars($album['album_id']); ?>"><input type="hidden" name="track_id" value="<?php echo htmlspecialchars($edit['track_id'] ?? ''); ?>"><input type="hidden" name="action" value="<?php if ($edit) { echo 'edit'; } else { echo 'create'; } ?>">
<label>Track number<input type="number" name="track_number" min="1" max="2147483647" step="1" required value="<?php echo htmlspecialchars($edit['track_number'] ?? ''); ?>"></label>
<label>Track title<input name="track_title" maxlength="200" required value="<?php echo htmlspecialchars($edit['track_title'] ?? ''); ?>"></label>
<label>Duration in seconds (optional)<input type="number" name="duration_seconds" min="1" max="2147483647" step="1" value="<?php echo htmlspecialchars($edit['duration_seconds'] ?? ''); ?>"></label><button class="studio-button" type="submit">Save track</button><?php if ($edit) { ?><a href="tracks.php?album_id=<?php echo htmlspecialchars($album['album_id']); ?>">Cancel editing</a><?php } ?></form></section>
<section class="studio-panel"><h2><?php echo htmlspecialchars($album['title']); ?> — Tracklist</h2><?php if (count($tracks) === 0) { ?><p class="studio-muted">No tracks yet.</p><?php } else { ?><div class="studio-table-wrap"><table class="studio-table"><thead><tr><th>No.</th><th>Title</th><th>Seconds</th><th>Actions</th></tr></thead><tbody><?php foreach ($tracks as $row) { ?><tr><td><?php echo htmlspecialchars($row['track_number']); ?></td><td><?php echo htmlspecialchars($row['track_title']); ?></td><td><?php echo htmlspecialchars($row['duration_seconds'] ?? '—'); ?></td><td><div class="studio-actions"><a class="studio-button" href="tracks.php?album_id=<?php echo htmlspecialchars($album['album_id']); ?>&amp;edit=<?php echo htmlspecialchars($row['track_id']); ?>">Edit</a><form method="post"><input type="hidden" name="album_id" value="<?php echo htmlspecialchars($album['album_id']); ?>"><input type="hidden" name="track_id" value="<?php echo htmlspecialchars($row['track_id']); ?>"><input type="hidden" name="action" value="delete"><label><input type="checkbox" name="confirm_delete" value="yes" required> Confirm</label> <button class="studio-button" type="submit">Delete</button></form></div></td></tr><?php } ?></tbody></table></div><?php } ?></section><?php } ?>
</main></div><?php require '../includes/footer.php'; ?></body></html>

<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "../includes/activity.php";

requireListenerFeatures();

$album_id = activityPositiveInteger($_POST["album_id"] ?? "");
$action = $_POST["action"] ?? "";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !$album_id) {
    header("Location: ../explore.php");
    exit;
}

try {
    if ($action === "add") {
        if (!activityFindAlbum($pdo, $album_id)) {
            activitySetMessage("This album is unavailable.", "error");
        } else {
            activityCreateRow($pdo, $album_id);
            $stmt = $pdo->prepare(
                "UPDATE user_album_activity SET is_favorite = 1
                 WHERE user_id = :user_id AND album_id = :album_id"
            );
            $stmt->execute([":user_id" => $_SESSION["user_id"], ":album_id" => $album_id]);
            activitySetMessage("Album added to your favorites.", "success");
        }
    } elseif ($action === "remove") {
        // Clear only this list; keep the other activity on the album.
        $stmt = $pdo->prepare(
            "UPDATE user_album_activity SET is_favorite = 0
             WHERE user_id = :user_id AND album_id = :album_id"
        );
        $stmt->execute([":user_id" => $_SESSION["user_id"], ":album_id" => $album_id]);
        activitySetMessage("Album removed from your favorites.", "success");
    } else {
        activitySetMessage("Invalid action.", "error");
    }
} catch (PDOException $e) {
    activitySetMessage("Your changes could not be saved. Please try again.", "error");
}

// Return to the page that contained the button.
if (($_POST["from"] ?? "") === "profile") {
    header("Location: ../profile/favoritealbums.php");
} else {
    header("Location: ../album.php?id=" . $album_id . "#my-activity");
}
exit;

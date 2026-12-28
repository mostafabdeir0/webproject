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
    if ($action === "save") {
        $rating = activityPositiveInteger($_POST["rating"] ?? "");
        $album = activityFindAlbum($pdo, $album_id);

        if (!$album) {
            activitySetMessage("This album is unavailable.", "error");
        } elseif (activityIsOwnAlbum($album)) {
            activitySetMessage("You cannot rate your own album.", "error");
        } elseif (!$rating || $rating > 5) {
            activitySetMessage("Please choose a rating from 1 to 5.", "error");
        } else {
            activityCreateRow($pdo, $album_id);
            $stmt = $pdo->prepare(
                "UPDATE user_album_activity SET rating = :rating
                 WHERE user_id = :user_id AND album_id = :album_id"
            );
            $stmt->execute([
                ":rating" => $rating,
                ":user_id" => $_SESSION["user_id"],
                ":album_id" => $album_id
            ]);
            activitySetMessage("Your rating has been saved.", "success");
        }
    } elseif ($action === "remove") {
        // Clear only the rating; keep the other activity on the album.
        $stmt = $pdo->prepare(
            "UPDATE user_album_activity SET rating = NULL
             WHERE user_id = :user_id AND album_id = :album_id"
        );
        $stmt->execute([":user_id" => $_SESSION["user_id"], ":album_id" => $album_id]);
        activitySetMessage("Your rating has been removed.", "success");
    } else {
        activitySetMessage("Invalid action.", "error");
    }
} catch (PDOException $e) {
    activitySetMessage("Your changes could not be saved. Please try again.", "error");
}

// Return to the page that contained the form.
if (($_POST["from"] ?? "") === "profile") {
    header("Location: ../profile/myratings.php");
} else {
    header("Location: ../album.php?id=" . $album_id . "#my-activity");
}
exit;

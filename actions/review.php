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
        $review_text = "";
        if (isset($_POST["review_text"]) && gettype($_POST["review_text"]) === "string") {
            $review_text = trim($_POST["review_text"]);
        }
        $album = activityFindAlbum($pdo, $album_id);

        if (!$album) {
            activitySetMessage("This album is unavailable.", "error");
        } elseif (activityIsOwnAlbum($album)) {
            activitySetMessage("You cannot review your own album.", "error");
        } elseif ($review_text === "") {
            activitySetMessage("Please write your review first.", "error");
        } elseif (strlen($review_text) > 5000) {
            // The form allows 1000 characters; some characters use several bytes.
            activitySetMessage("Your review is too long.", "error");
        } else {
            activityCreateRow($pdo, $album_id);
            $stmt = $pdo->prepare(
                "UPDATE user_album_activity SET review_text = :review_text
                 WHERE user_id = :user_id AND album_id = :album_id"
            );
            $stmt->execute([
                ":review_text" => $review_text,
                ":user_id" => $_SESSION["user_id"],
                ":album_id" => $album_id
            ]);
            activitySetMessage("Your review has been saved.", "success");
        }
    } elseif ($action === "remove") {
        // Clear only the review; keep the other activity on the album.
        $stmt = $pdo->prepare(
            "UPDATE user_album_activity SET review_text = NULL
             WHERE user_id = :user_id AND album_id = :album_id"
        );
        $stmt->execute([":user_id" => $_SESSION["user_id"], ":album_id" => $album_id]);
        activitySetMessage("Your review has been removed.", "success");
    } else {
        activitySetMessage("Invalid action.", "error");
    }
} catch (PDOException $e) {
    activitySetMessage("Your changes could not be saved. Please try again.", "error");
}

// Return to the page that contained the form.
if (($_POST["from"] ?? "") === "profile") {
    header("Location: ../profile/myreviews.php");
} else {
    header("Location: ../album.php?id=" . $album_id . "#my-activity");
}
exit;

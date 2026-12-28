<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

// Only listeners and approved artists can save activity.
requireListenerFeatures();

// Read a valid positive database ID.
function activityPositiveInteger($value) {
    if (gettype($value) !== "string") {
        return false;
    }
    $value = trim($value);
    $number = (int) $value;
    if ($number > 0 && $number <= 2147483647 && (string) $number === $value) {
        return $number;
    }
    return false;
}

// Find an album that is visible in Explore. Returns false when unavailable.
function activityFindAlbum($pdo, $albumId) {
    $stmt = $pdo->prepare(
        "SELECT a.album_id, ar.user_id AS artist_user_id
         FROM albums a
         JOIN artists ar ON a.artist_id = ar.artist_id
         LEFT JOIN users u ON ar.user_id = u.user_id
         WHERE a.album_id = :album_id
         AND a.approval_status = 'approved'
         AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))"
    );
    $stmt->execute([":album_id" => $albumId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Keep a message in the session so the next page can show it.
function activitySetMessage($message, $type) {
    $_SESSION["activity_message"] = $message;
    $_SESSION["activity_message_type"] = $type;
}

// Get the current user's activity on one album. Returns false when there is none.
function activityFind($pdo, $albumId) {
    $stmt = $pdo->prepare(
        "SELECT album_id
         FROM user_album_activity
         WHERE user_id = :user_id AND album_id = :album_id"
    );
    $stmt->execute([
        ":user_id" => $_SESSION["user_id"],
        ":album_id" => $albumId
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Each user has one row per album, so create it before the first update.
function activityCreateRow($pdo, $albumId) {
    if (!activityFind($pdo, $albumId)) {
        $stmt = $pdo->prepare(
            "INSERT INTO user_album_activity (user_id, album_id)
             VALUES (:user_id, :album_id)"
        );
        $stmt->execute([
            ":user_id" => $_SESSION["user_id"],
            ":album_id" => $albumId
        ]);
    }
}

// Artists cannot rate or review their own albums.
function activityIsOwnAlbum($album) {
    return $album["artist_user_id"] !== null &&
           (int) $album["artist_user_id"] === (int) $_SESSION["user_id"];
}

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

<?php
// Shared functions for favorites, TBL (To Be Listened), ratings and reviews.
// Pages must load db.php and auth.php before this file.

function activityEscape($value) {
    return htmlspecialchars((string) $value);
}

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

// Artists cannot rate or review their own albums.
function activityIsOwnAlbum($album) {
    return $album["artist_user_id"] !== null &&
           (int) $album["artist_user_id"] === (int) $_SESSION["user_id"];
}

// Get the current user's activity on one album. Returns false when there is none.
function activityFind($pdo, $albumId) {
    $stmt = $pdo->prepare(
        "SELECT rating, review_text, is_favorite, is_tbl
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

// Get the current user's albums for one list: favorites, tbl, ratings or reviews.
function activityList($pdo, $list) {
    switch ($list) {
        case "favorites":
            $condition = "activity.is_favorite = 1";
            break;
        case "tbl":
            $condition = "activity.is_tbl = 1";
            break;
        case "ratings":
            $condition = "activity.rating IS NOT NULL";
            break;
        default:
            $condition = "activity.review_text IS NOT NULL AND TRIM(activity.review_text) <> ''";
    }

    $stmt = $pdo->prepare(
        "SELECT a.album_id, a.title, a.release_date, a.cover_path,
                ar.artist_id, ar.artist_name, g.genre_name,
                activity.rating, activity.review_text
         FROM user_album_activity activity
         JOIN albums a ON activity.album_id = a.album_id
         JOIN artists ar ON a.artist_id = ar.artist_id
         JOIN genres g ON a.genre_id = g.genre_id
         LEFT JOIN users u ON ar.user_id = u.user_id
         WHERE activity.user_id = :user_id
         AND a.approval_status = 'approved'
         AND (ar.user_id IS NULL OR (u.role = 'artist' AND u.approval_status = 'approved'))
         AND " . $condition . "
         ORDER BY activity.updated_at DESC, a.title"
    );
    $stmt->execute([":user_id" => $_SESSION["user_id"]]);

    $albums = [];
    while ($album = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $albums[] = $album;
    }
    return $albums;
}

// Show a rating as five stars, for example 3 becomes ★★★☆☆.
function activityStars($rating) {
    $stars = "";
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= "★";
        } else {
            $stars .= "☆";
        }
    }
    return $stars;
}

// Keep one message in the session so it can be shown after a redirect.
function activitySetMessage($message, $type) {
    $_SESSION["activity_message"] = $message;
    $_SESSION["activity_message_type"] = $type;
}

// Read the message once, then clear it.
function activityGetMessage() {
    $message = [
        "text" => $_SESSION["activity_message"] ?? "",
        "type" => $_SESSION["activity_message_type"] ?? "success"
    ];
    $_SESSION["activity_message"] = "";
    return $message;
}

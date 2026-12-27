<?php
// Start or resume the session before any HTML is sent.
if (!isset($_SESSION)) {
    session_start();
}

require_once "db.php";

// Refresh the account once per request, using the current database role.
$sineSessionChecked = false;
$sineSessionValid = false;

function refreshUserSession() {
    global $pdo, $sineSessionChecked, $sineSessionValid;

    if ($sineSessionChecked) {
        return $sineSessionValid;
    }

    $sineSessionChecked = true;

    if (!isset($_SESSION["user_id"])) {
        return false;
    }

    try {
        $sql = "SELECT user_id, username, role, approval_status
                FROM users
                WHERE user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([":user_id" => $_SESSION["user_id"]]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !in_array($user["role"], ["listener", "artist", "admin"])) {
            $_SESSION = [];
            return false;
        }

        // Keep the session synchronized with admin approval and role changes.
        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["approval_status"] = $user["approval_status"];

        $sineSessionValid = true;
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function isLoggedIn() {
    return refreshUserSession();
}

function isAdmin() {
    return isLoggedIn() && $_SESSION["role"] === "admin";
}

function isListener() {
    return isLoggedIn() && $_SESSION["role"] === "listener";
}

function isArtist() {
    return isLoggedIn() && $_SESSION["role"] === "artist";
}

// Pages available to all signed-in accounts.
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /SINE-Web/login.php");
        exit;
    }
}

// Administrator pages.
function requireAdmin() {
    requireLogin();

    if (!isAdmin()) {
        if (isArtist() && $_SESSION["approval_status"] === "approved") {
            header("Location: /SINE-Web/artist/index.php");
        } else {
            header("Location: /SINE-Web/explore.php");
        }
        exit;
    }
}

// Listener-only pages, such as applications to become an artist.
function requireListener() {
    requireLogin();

    if (!isListener()) {
        if (isAdmin()) {
            header("Location: /SINE-Web/admin/index.php");
        } elseif (isArtist() && $_SESSION["approval_status"] === "approved") {
            header("Location: /SINE-Web/artist/index.php");
        } else {
            header("Location: /SINE-Web/explore.php");
        }
        exit;
    }
}

// Require an artist account.
function requireArtist() {
    requireLogin();

    if (!isArtist()) {
        if (isAdmin()) {
            header("Location: /SINE-Web/admin/index.php");
        } else {
            header("Location: /SINE-Web/explore.php");
        }
        exit;
    }
}

// Only approved artists can enter the artist studio.
function requireApprovedArtist() {
    requireArtist();

    if ($_SESSION["approval_status"] !== "approved") {
        // The artist dashboard itself requires approval, so avoid a redirect loop.
        header("Location: /SINE-Web/explore.php");
        exit;
    }
}

// Listeners and approved artists can use favorites, TBL, ratings and reviews.
function canUseListenerFeatures() {
    if (!isLoggedIn()) {
        return false;
    }

    if ($_SESSION["role"] === "listener") {
        return true;
    }

    return $_SESSION["role"] === "artist" &&
           $_SESSION["approval_status"] === "approved";
}

function requireListenerFeatures() {
    requireLogin();

    if (!canUseListenerFeatures()) {
        if (isAdmin()) {
            header("Location: /SINE-Web/admin/index.php");
        } else {
            header("Location: /SINE-Web/explore.php");
        }
        exit;
    }
}

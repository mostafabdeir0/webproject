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
$success = "";

// PROCESS APPLICATION DECISION
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id = positiveInteger($_POST["user_id"] ?? "");
    $action = $_POST["action"] ?? "";

    if (!$user_id) {
        $error = "Invalid application.";
    } elseif ($action !== "approve" && $action !== "reject") {
        $error = "Invalid application action.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT users.user_id
                 FROM users
                 INNER JOIN artists ON users.user_id = artists.user_id
                 WHERE users.user_id = :user_id
                 AND users.role = 'listener'
                 AND users.approval_status = 'pending'"
            );
            $stmt->execute([":user_id" => $user_id]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                $error = "Application not found or already processed.";
            } else {
                if ($action === "approve") {
                    // Promote the same account; do not change its personal data.
                    $stmt = $pdo->prepare(
                        "UPDATE users
                         INNER JOIN artists ON users.user_id = artists.user_id
                         SET users.role = 'artist', users.approval_status = 'approved'
                         WHERE users.user_id = :user_id
                         AND users.role = 'listener'
                         AND users.approval_status = 'pending'"
                    );
                } else {
                    // One SQL update both rejects the application and unlinks the artist.
                    // Preserve the catalogue artist and any associated albums.
                    $stmt = $pdo->prepare(
                        "UPDATE users
                         INNER JOIN artists ON users.user_id = artists.user_id
                         SET users.approval_status = 'rejected', artists.user_id = NULL
                         WHERE users.user_id = :user_id
                         AND users.role = 'listener'
                         AND users.approval_status = 'pending'"
                    );
                }
                $stmt->execute([":user_id" => $user_id]);

                // Read back the account to confirm the requested decision.
                $stmt = $pdo->prepare(
                    "SELECT role, approval_status FROM users WHERE user_id = :user_id"
                );
                $stmt->execute([":user_id" => $user_id]);
                $updated = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($action === "approve" && $updated &&
                    $updated["role"] === "artist" && $updated["approval_status"] === "approved") {
                    $success = "Artist application approved successfully.";
                } elseif ($action === "reject" && $updated &&
                    $updated["role"] === "listener" && $updated["approval_status"] === "rejected") {
                    $success = "Artist application rejected.";
                } else {
                    $error = "The application could not be processed.";
                }
            }
        } catch (PDOException $e) {
            $error = "A database error occurred while processing the application.";
        }
    }
}

// GET PENDING APPLICATIONS
try {

    $stmt = $pdo->query(
        "SELECT
            users.user_id,
            users.username,
            users.email,
            users.created_at,
            artists.artist_name
         FROM users
         INNER JOIN artists
            ON users.user_id = artists.user_id
         WHERE users.role = 'listener'
         AND users.approval_status = 'pending'
         ORDER BY users.created_at ASC"
    );

    $applications = [];
    while ($application = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $applications[] = $application;
    }

}
catch (PDOException $e) {

    $applications = [];
    $error = "Unable to load artist applications.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Artist Applications | SINE Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="admin-page">

    <div class="admin-layout">

        <aside class="admin-sidebar">

            <a href="../index.php" class="admin-brand">
                SINE<span>.</span>
            </a>

            <p class="sidebar-label">ADMINISTRATION</p>

            <nav class="admin-nav">

                <a href="index.php">
                    <span class="nav-icon">▦</span>Dashboard
                </a>

                <a href="users.php">
                    <span class="nav-icon">♙</span>Users
                </a>

                <a href="artists.php">
                    <span class="nav-icon">♬</span>Artists
                </a>

                <a href="artist_applications.php" class="active">
                    <span class="nav-icon">✉</span>Artist Applications
                </a>

                <a href="albums.php">
                    <span class="nav-icon">▣</span>Albums
                </a>

                <a href="approvals.php">
                    <span class="nav-icon">✓</span>Album Approvals
                </a>

                <a href="genres.php">
                    <span class="nav-icon">◈</span>Genres
                </a>

                <a href="tracks.php">
                    <span class="nav-icon">♫</span>Tracks
                </a>

                <a href="reviews.php">
                    <span class="nav-icon">☰</span>Reviews
                </a>

            </nav>

            <div class="sidebar-bottom">

                <div class="admin-user">

                    <div class="admin-avatar">
                        <?php
                        echo htmlspecialchars(
                            strtoupper(substr($_SESSION["username"] ?? "A", 0, 1)),
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </div>

                    <div>
                        <strong>
                            <?php
                            echo htmlspecialchars(
                                $_SESSION["username"] ?? "Admin",
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>
                        </strong>

                        <small>Administrator</small>
                    </div>

                </div>

                <a href="../logout.php" class="logout-link">
                    ↪ Sign Out
                </a>

            </div>

        </aside>

        <main class="admin-main">

            <header class="admin-topbar">

                <div>
                    <span class="breadcrumb">
                        Administration / Artist Applications
                    </span>

                    <h1>Artist Applications</h1>
                </div>

                <span class="admin-status">
                    <span></span>Admin Panel
                </span>

            </header>

            <section class="admin-content">

                <div class="admin-intro">

                    <div>
                        <h2>Pending Applications</h2>

                        <p>
                            Review users requesting access to the SINE Artist platform.
                        </p>
                    </div>

                    <div class="artist-total">

                        <span>Pending Applications</span>

                        <strong>
                            <?php echo count($applications); ?>
                        </strong>

                    </div>

                </div>

                <?php if ($success !== "") { ?>

                    <div class="admin-alert success">
                        <?php
                        echo htmlspecialchars(
                            $success,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </div>

                <?php } ?>

                <?php if ($error !== "") { ?>

                    <div class="admin-alert error">
                        <?php
                        echo htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </div>

                <?php } ?>

                <section class="admin-panel artist-table-panel">

                    <div class="table-heading">

                        <div>
                            <span class="panel-overline">
                                USER MANAGEMENT
                            </span>

                            <h3>Applications</h3>
                        </div>

                        <span class="record-count">
                            <?php echo count($applications); ?> pending
                        </span>

                    </div>

                    <?php if (count($applications) > 0) { ?>

                        <div class="admin-table-wrapper">

                            <table class="admin-table">

                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Artist Name</th>
                                        <th>Submitted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($applications as $application) { ?>

                                        <tr>

                                            <td>
                                                <?php
                                                echo htmlspecialchars(
                                                    $application["username"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>
                                            </td>

                                            <td>
                                                <?php
                                                echo htmlspecialchars(
                                                    $application["email"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>
                                            </td>

                                            <td class="artist-name-cell">
                                                <?php
                                                echo htmlspecialchars(
                                                    $application["artist_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>
                                            </td>

                                            <td>
                                                <?php
                                                echo htmlspecialchars(
                                                    $application["created_at"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                );
                                                ?>
                                            </td>

                                            <td>

                                                <div class="artist-actions">

                                                    <form
                                                        method="POST"
                                                        action="artist_applications.php"
                                                        onsubmit="return confirm('Approve this artist application?');"
                                                    >

                                                        

                                                        <input
                                                            type="hidden"
                                                            name="user_id"
                                                            value="<?php
                                                            echo (int) $application["user_id"];
                                                            ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="action"
                                                            value="approve"
                                                            class="edit-button"
                                                        >
                                                            Approve
                                                        </button>

                                                    </form>

                                                    <form
                                                        method="POST"
                                                        action="artist_applications.php"
                                                        onsubmit="return confirm('Reject this artist application?');"
                                                    >

                                                        

                                                        <input
                                                            type="hidden"
                                                            name="user_id"
                                                            value="<?php
                                                            echo (int) $application["user_id"];
                                                            ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="action"
                                                            value="reject"
                                                            class="delete-button"
                                                        >
                                                            Reject
                                                        </button>

                                                    </form>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

                    <?php } else { ?>

                        <div class="empty-table">
                            No pending artist applications.
                        </div>

                    <?php } ?>

                </section>

            </section>

        </main>

    </div>

</body>

</html>

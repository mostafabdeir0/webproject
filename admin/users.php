<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

// Accept positive whole numbers using the string functions from the lectures.
function positiveInteger($value) {
    if (gettype($value) !== "string" || $value === "") {
        return false;
    }

    for ($i = 0; $i < strlen($value); $i++) {
        if (strpos("0123456789", substr($value, $i, 1)) === false) {
            return false;
        }
    }

    if ($value < 1 || $value > 2147483647) {
        return false;
    }

    return (int) $value;
}

$error = "";
$message = "";

// DELETE USER ACCOUNT
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (($_POST["action"] ?? "") != "delete_user") {
        $error = "Invalid action.";
    } else {
        $user_id = positiveInteger($_POST["user_id"] ?? "");

        if (!$user_id) {
            $error = "Invalid user selected.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "SELECT user_id, role FROM users WHERE user_id = :user_id"
                );
                $stmt->execute([":user_id" => $user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $error = "User not found.";
                } elseif ($user["role"] == "admin") {
                    $error = "Administrator accounts cannot be deleted from User Management.";
                } else {
                    $stmt = $pdo->prepare(
                        "SELECT artist_id FROM artists WHERE user_id = :user_id"
                    );
                    $stmt->execute([":user_id" => $user_id]);
                    $linked_artist = $stmt->fetch(PDO::FETCH_ASSOC);

                    // The existing foreign keys remove user activity and unlink the artist.
                    $stmt = $pdo->prepare(
                        "DELETE FROM users WHERE user_id = :user_id AND role != 'admin'"
                    );
                    $stmt->execute([":user_id" => $user_id]);

                    $stmt = $pdo->prepare(
                        "SELECT user_id FROM users WHERE user_id = :user_id"
                    );
                    $stmt->execute([":user_id" => $user_id]);

                    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                        $error = "The account could not be deleted.";
                    } else {
                        $message = "User account deleted successfully. Any catalogue artist record with albums was preserved.";

                        if ($linked_artist) {
                            // Keep catalogue artists that have albums. Remove unused artist applications.
                            try {
                                $artist_id = $linked_artist["artist_id"];
                                $stmt = $pdo->prepare(
                                    "SELECT album_id FROM albums WHERE artist_id = :artist_id"
                                );
                                $stmt->execute([":artist_id" => $artist_id]);

                                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $stmt = $pdo->prepare(
                                        "DELETE FROM artists WHERE artist_id = :artist_id AND user_id IS NULL"
                                    );
                                    $stmt->execute([":artist_id" => $artist_id]);
                                }
                            } catch (PDOException $e) {
                                $message = "User account deleted. The unused artist record could not be removed.";
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                $error = "A database error occurred while deleting or checking the account.";
            }
        }
    }
}

// GET USERS AND THEIR LINKED ARTIST / ACTIVITY COUNTS
$sql = "SELECT
            u.user_id,
            u.username,
            u.email,
            u.role,
            u.approval_status,
            u.created_at,
            a.artist_name,
            COALESCE(album_totals.album_count, 0) AS album_count,
            COALESCE(activity_totals.activity_count, 0) AS activity_count
        FROM users u
        LEFT JOIN artists a
            ON a.user_id = u.user_id
        LEFT JOIN (
            SELECT artist_id, COUNT(*) AS album_count
            FROM albums
            GROUP BY artist_id
        ) album_totals
            ON album_totals.artist_id = a.artist_id
        LEFT JOIN (
            SELECT user_id, COUNT(*) AS activity_count
            FROM user_album_activity
            GROUP BY user_id
        ) activity_totals
            ON activity_totals.user_id = u.user_id
        ORDER BY u.created_at DESC, u.user_id DESC";

$stmt = $pdo->query($sql);
$users = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $users[] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | SINE Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">


</head>

<body class="admin-page">

    <div class="admin-layout">

        <!-- SIDEBAR -->
        <aside class="admin-sidebar">

            <a href="../index.php" class="admin-brand">
                SINE<span>.</span>
            </a>

            <p class="sidebar-label">ADMINISTRATION</p>

            <nav class="admin-nav">

                <a href="index.php">
                    <span class="nav-icon">▦</span>
                    Dashboard
                </a>

                <a href="users.php" class="active">
                    <span class="nav-icon">♙</span>
                    Users
                </a>

                <a href="artists.php">
                    <span class="nav-icon">♬</span>
                    Artists
                </a>

                <a href="artist_applications.php">
                    <span class="nav-icon">✉</span>
                    Artist Applications
                </a>

                <a href="albums.php">
                    <span class="nav-icon">▣</span>
                    Albums
                </a>

                <a href="approvals.php">
                    <span class="nav-icon">✓</span>
                    Album Approvals
                </a>

                <a href="genres.php">
                    <span class="nav-icon">◈</span>
                    Genres
                </a>

                <a href="tracks.php">
                    <span class="nav-icon">♫</span>
                    Tracks
                </a>

                <a href="reviews.php">
                    <span class="nav-icon">☰</span>
                    Reviews
                </a>

            </nav>

            <div class="sidebar-bottom">

                <div class="admin-user">

                    <div class="admin-avatar">
                        <?php
                        echo htmlspecialchars(
                            strtoupper(substr($_SESSION["username"] ?? "A", 0, 1))
                        );
                        ?>
                    </div>

                    <div>
                        <strong>
                            <?php echo htmlspecialchars($_SESSION["username"] ?? "Admin"); ?>
                        </strong>

                        <small>Administrator</small>
                    </div>

                </div>

                <a href="../logout.php" class="logout-link">
                    ↪ Sign Out
                </a>

            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="admin-main">

            <header class="admin-topbar">

                <div>
                    <span class="breadcrumb">Administration / Accounts</span>
                    <h1>User Management</h1>
                </div>

                <span class="admin-status">
                    <span></span>
                    Admin Panel
                </span>

            </header>


            <section class="admin-content">

                <div class="admin-intro">

                    <div>
                        <h2>Registered Users</h2>

                        <p>
                            Review account roles and statuses, and manage
                            non-administrator accounts.
                        </p>
                    </div>

                    <div class="artist-total">
                        <span>Total Users</span>
                        <strong><?php echo count($users); ?></strong>
                    </div>

                </div>


                <!-- MESSAGES -->
                <?php if ($message != "") { ?>

                    <div class="admin-alert success">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

                <?php } ?>


                <?php if ($error != "") { ?>

                    <div class="admin-alert error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php } ?>


                <!-- USERS TABLE -->
                <section class="admin-panel artist-table-panel">

                    <div class="table-heading">

                        <div>
                            <span class="panel-overline">
                                ACCOUNT DATABASE
                            </span>

                            <h3>All Users</h3>
                        </div>

                        <span class="record-count">
                            <?php echo count($users); ?> accounts
                        </span>

                    </div>


                    <div class="admin-table-wrapper">

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Approval Status</th>
                                    <th>Artist / Albums</th>
                                    <th>Activity</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>


                            <tbody>

                                <?php if (count($users) > 0) { ?>

                                    <?php foreach ($users as $user) { ?>

                                        <tr>

                                            <td>
                                                #<?php echo (int) $user["user_id"]; ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($user["username"]); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($user["email"]); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars(strtoupper(substr($user["role"], 0, 1)) . substr($user["role"], 1)); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars(strtoupper(substr($user["approval_status"], 0, 1)) . substr($user["approval_status"], 1)); ?>
                                            </td>

                                            <td>

                                                <?php if ($user["artist_name"] !== null) { ?>

                                                    <?php echo htmlspecialchars($user["artist_name"]); ?>

                                                    <span class="album-count">
                                                        <?php echo (int) $user["album_count"]; ?> albums
                                                    </span>

                                                <?php } else { ?>

                                                    —

                                                <?php } ?>

                                            </td>

                                            <td>
                                                <?php echo (int) $user["activity_count"]; ?> records
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($user["created_at"]); ?>
                                            </td>

                                            <td>

                                                <?php if ($user["role"] == "admin") { ?>

                                                    <span class="record-count">
                                                        Protected
                                                    </span>

                                                <?php } else { ?>

                                                    <form
                                                        method="POST"
                                                        action="users.php"
                                                        onsubmit="return confirm('Delete this user account? User activity will be deleted. Any artist catalogue identity with albums will be preserved.');"
                                                    >

                                                        

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="delete_user"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="user_id"
                                                            value="<?php echo (int) $user["user_id"]; ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="delete-button"
                                                        >
                                                            Delete
                                                        </button>

                                                    </form>

                                                <?php } ?>

                                            </td>

                                        </tr>

                                    <?php } ?>

                                <?php } else { ?>

                                    <tr>
                                        <td colspan="9" class="empty-table">
                                            No users have registered yet.
                                        </td>
                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                </section>


                <p class="breadcrumb">
                    Deleting a user also removes that account's ratings,
                    reviews, favorites and TBL records through the existing
                    database relationship. Artist catalogue records with
                    albums are preserved and detached from the deleted account.
                </p>

            </section>

        </main>

    </div>

</body>
</html>

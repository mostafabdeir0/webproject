<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$escapeHtml = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$userStmt = $pdo->prepare(
    "SELECT username, profile_picture, bio, created_at, role, approval_status
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);
$userStmt->execute(['user_id' => $_SESSION['user_id']]);
$profile = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$initial = strtoupper(substr((string) $profile['username'], 0, 1));
$memberDate = !empty($profile['created_at'])
    ? date('F j, Y', strtotime($profile['created_at']))
    : 'Unknown';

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

// Get the current user's albums for one preview.
// $condition is always written in this file, never taken from the user.
function previewAlbums($pdo, $condition) {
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

// Previews are for listeners and approved artists only.
$previews = [];
if (canUseListenerFeatures()) {
    $previews = [
        ["title" => "Favorite Albums", "list" => "favorites", "condition" => "activity.is_favorite = 1", "page" => "favoritealbums.php", "empty" => "No favorite albums yet."],
        ["title" => "TBL (To Be Listened)", "list" => "tbl", "condition" => "activity.is_tbl = 1", "page" => "tbl.php", "empty" => "Your TBL is empty."],
        ["title" => "My Ratings", "list" => "ratings", "condition" => "activity.rating IS NOT NULL", "page" => "myratings.php", "empty" => "No ratings yet."],
        ["title" => "My Reviews", "list" => "reviews", "condition" => "activity.review_text IS NOT NULL AND TRIM(activity.review_text) <> ''", "page" => "myreviews.php", "empty" => "No reviews yet."]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SINE</title>
    <link rel="stylesheet" href="assets/css/admin.css">

    <style>
        /* Profile-specific styling, following the SINE admin dashboard palette. */
        .profile-overview-card {
            background:
                radial-gradient(circle at 92% 8%, rgba(37, 82, 143, .22), transparent 48%),
                #0C1420;
            border: 1px solid rgba(92, 135, 178, .28);
            border-radius: 11px;
            padding: 34px;
            min-height: 260px;
        }

        .profile-overview-inner {
            display: grid;
            grid-template-columns: 150px minmax(0, 1fr);
            align-items: center;
            gap: 36px;
        }

        .profile-photo,
        .profile-photo-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #5C87B2;
            background: #101C2B;
            box-shadow: 0 0 0 7px rgba(92, 135, 178, .10);
        }

        .profile-photo-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #F2F5F9;
            font-size: 48px;
            font-weight: 700;
        }

        .profile-details {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .profile-details .panel-overline {
            display: block;
            margin-bottom: 12px;
            color: #7FA9D1;
            letter-spacing: 1.8px;
        }

        .profile-details h2 {
            margin: 0 0 18px;
            color: #F2F5F9;
            font-size: 29px;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .profile-bio {
            max-width: 720px;
            margin: 0 0 25px;
            color: #AAB9CA;
            font-size: 14px;
            line-height: 1.9;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .profile-member-date {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin: 0 0 27px;
        }

        .profile-member-date span {
            color: #8195AC;
            font-size: 12px;
        }

        .profile-member-date time {
            color: #E1EAF3;
            font-size: 14px;
        }

        .profile-edit-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 11px 19px;
            border: 1px solid #35669E;
            border-radius: 7px;
            background: #17325C;
            color: #F2F5F9;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .profile-edit-link:hover {
            background: #25528F;
            border-color: #5C87B2;
            transform: translateY(-1px);
        }

        .profile-action-buttons {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .profile-artist-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 11px 19px;
            border: 1px solid rgba(92, 135, 178, .55);
            border-radius: 7px;
            background: #101C2B;
            color: #AFCBE5;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .profile-artist-link:hover {
            background: #14263C;
            border-color: #5C87B2;
            color: #F2F5F9;
            transform: translateY(-1px);
        }

        .profile-application-pending {
            color: #9BC2DD;
            font-size: 13px;
            font-weight: 700;
        }

        /* Keep the sidebar visually separated, even if admin.css has minimal borders. */
        .profile-sidebar {
            border-right: 1px solid rgba(92, 135, 178, .28);
        }

        .profile-nav a {
            text-decoration: none;
        }

        .profile-nav a.active {
            border-left: 3px solid #5C87B2;
        }

        @media (max-width: 760px) {
            .profile-overview-inner {
                grid-template-columns: 1fr;
                gap: 28px;
            }

            .profile-overview-card {
                padding: 25px;
            }
        }

        @media (max-width: 520px) {
            .profile-photo,
            .profile-photo-placeholder {
                width: 118px;
                height: 118px;
            }

            .profile-details h2 {
                font-size: 24px;
            }
        }

        /* PREVIEWS OF FAVORITES, TBL, RATINGS AND REVIEWS */
        img.admin-avatar { object-fit: cover; }

        /* BUTTONS */
        .activity-button {
            display: inline-block;
            padding: 11px 19px;
            background: #17325C;
            border: 1px solid #35669E;
            border-radius: 7px;
            color: #F2F5F9;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }
        .activity-button:hover { background: #25528F; }

        /* ALBUM COVER AND DETAILS */
        .activity-cover {
            flex: 0 0 96px;
            width: 96px;
            height: 96px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #17325C;
            border-radius: 8px;
            color: #9BC2DD;
            font-size: 13px;
            letter-spacing: 3px;
            text-decoration: none;
        }
        .activity-cover img { width: 100%; height: 100%; object-fit: cover; }
        .activity-details { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .activity-details h3 { margin: 0 0 7px; font-size: 17px; }
        .activity-details h3 a { color: #F2F5F9; text-decoration: none; }
        .activity-details h3 a:hover { color: #9BC2DD; }
        .activity-details p { margin: 0; color: #91A1B5; font-size: 13px; }
        .activity-details .activity-stars { margin-top: 9px; color: #9BC2DD; font-size: 18px; }

        /* PROFILE PREVIEWS */
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-top: 22px;
        }
        .preview-grid .panel-heading h3 { margin: 0; }
        .preview-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-top: 1px solid rgba(92, 135, 178, 0.16);
        }
        .preview-item .activity-cover { flex-basis: 58px; width: 58px; height: 58px; font-size: 10px; letter-spacing: 1px; }
        .preview-item .activity-details h3 { font-size: 14px; margin-bottom: 4px; }
        .preview-item .activity-stars { margin-top: 4px; font-size: 14px; }
        .preview-item .preview-review {
            margin-top: 5px;
            color: #DCE5EF;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .preview-empty { color: #8195AD; font-size: 13px; margin: 0; }
        .preview-grid .activity-button { margin-top: 18px; }

        @media (max-width: 950px) {
            .preview-grid { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
</head>

<body class="admin-page">

<div class="admin-layout">

    <!-- PROFILE SIDEBAR -->
    <aside class="admin-sidebar profile-sidebar">

        <a href="index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">MY SPACE</p>

        <nav class="admin-nav profile-nav" aria-label="Profile navigation">

            <a href="profile.php" class="active" aria-current="page">
                <span class="nav-icon">♙</span>
                Profile
            </a>

            <a href="profile/favoritealbums.php">
                <span class="nav-icon">♡</span>
                Favorite Albums
            </a>

            <a href="profile/tbl.php">
                <span class="nav-icon">◷</span>
                TBL
            </a>

            <a href="profile/myratings.php">
                <span class="nav-icon">★</span>
                My Ratings
            </a>

            <a href="profile/myreviews.php">
                <span class="nav-icon">▤</span>
                My Reviews
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-user">

                <?php if (!empty($profile['profile_picture'])): ?>
                    <img
                        class="admin-avatar"
                        src="<?= $escapeHtml($profile['profile_picture']) ?>"
                        alt=""
                    >
                <?php else: ?>
                    <div class="admin-avatar">
                        <?= $escapeHtml($initial) ?>
                    </div>
                <?php endif; ?>

                <div>
                    <strong><?= $escapeHtml($profile['username']) ?></strong>
                    <small>Member</small>
                </div>

            </div>

            <a href="index.php" class="logout-link">
                Back to Website
            </a>

            <br><br>

            <a href="logout.php" class="logout-link">
                Sign Out
            </a>

        </div>

    </aside>


    <!-- MAIN PROFILE CONTENT -->
    <main class="admin-main">

        <header class="admin-topbar">

            <div>
                <span class="breadcrumb">SINE / MY SPACE</span>
                <h1>My Profile</h1>
            </div>

            <div class="admin-status">
                <span></span>
                Member Space
            </div>

        </header>


        <section class="admin-content">

            <div class="admin-intro">

                <div>
                    <h2>Profile Overview</h2>
                    <p>Your personal space on SINE.</p>
                </div>

            </div>


            <section class="admin-panel profile-overview-card">

                <div class="panel-heading">
                    <div>
                        <span class="panel-overline">SINE MEMBER</span>
                        <h3>Account Information</h3>
                    </div>
                    <div class="panel-symbol">♙</div>
                </div>

                <div class="profile-overview-inner">

                    <?php if (!empty($profile['profile_picture'])): ?>
                        <img
                            class="profile-photo"
                            src="<?= $escapeHtml($profile['profile_picture']) ?>"
                            alt="<?= $escapeHtml($profile['username']) ?>'s profile picture"
                        >
                    <?php else: ?>
                        <div class="profile-photo-placeholder" aria-hidden="true">
                            <?= $escapeHtml($initial) ?>
                        </div>
                    <?php endif; ?>

                    <div class="profile-details">

                        <span class="panel-overline">YOUR SINE ACCOUNT</span>

                        <h2><?= $escapeHtml($profile['username']) ?></h2>

                        <p class="profile-bio"><?= $escapeHtml(
                                trim((string) ($profile['bio'] ?? '')) !== ''
                                    ? $profile['bio']
                                    : 'No bio added yet.'
                            ) ?></p>

                        <div class="profile-member-date">
                            <span>Member since</span>
                            <time datetime="<?= $escapeHtml($profile['created_at'] ?? '') ?>">
                                <?= $escapeHtml($memberDate) ?>
                            </time>
                        </div>

                        <div class="profile-action-buttons">
                            <a href="edit_profile.php" class="profile-edit-link">
                                Edit Profile
                            </a>

                            <?php if (($profile['role'] ?? '') === 'listener' && ($profile['approval_status'] ?? '') !== 'pending'): ?>
                                <a href="artist-application.php" class="profile-artist-link">
                                    Become an Artist
                                </a>
                            <?php elseif (($profile['approval_status'] ?? '') === 'pending' && ($profile['role'] ?? '') === 'listener'): ?>
                                <span class="profile-application-pending">
                                    Artist Application Pending
                                </span>
                            <?php endif; ?>
                        </div>

                    </div>

                </div>

            </section>

            <?php if ($previews) { ?>
            <div class="preview-grid">
                <?php foreach ($previews as $preview) { ?>
                    <?php $albums = previewAlbums($pdo, $preview["condition"]); ?>
                    <section class="admin-panel">
                        <div class="panel-heading">
                            <h3><?php echo $preview["title"]; ?></h3>
                            <span class="record-count"><?php echo count($albums); ?></span>
                        </div>

                        <?php if (count($albums) === 0) { ?>
                            <p class="preview-empty"><?php echo $preview["empty"]; ?></p>
                        <?php } ?>

                        <?php for ($i = 0; $i < count($albums) && $i < 3; $i++) { ?>
                            <?php $album = $albums[$i]; ?>
                            <div class="preview-item">
                                <a class="activity-cover" href="album.php?id=<?php echo (int) $album["album_id"]; ?>">
                                    <?php if ($album["cover_path"]) { ?>
                                        <img src="<?php echo $escapeHtml($album["cover_path"]); ?>" alt="<?php echo $escapeHtml($album["title"]); ?> cover">
                                    <?php } else { ?>
                                        <span>SINE</span>
                                    <?php } ?>
                                </a>
                                <div class="activity-details">
                                    <h3><a href="album.php?id=<?php echo (int) $album["album_id"]; ?>"><?php echo $escapeHtml($album["title"]); ?></a></h3>
                                    <p><?php echo $escapeHtml($album["artist_name"]); ?></p>
                                    <?php if ($preview["list"] === "ratings") { ?>
                                        <p class="activity-stars"><?php echo activityStars($album["rating"]); ?></p>
                                    <?php } elseif ($preview["list"] === "reviews") { ?>
                                        <p class="preview-review"><?php echo $escapeHtml($album["review_text"]); ?></p>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>

                        <a class="activity-button" href="profile/<?php echo $preview["page"]; ?>">View all</a>
                    </section>
                <?php } ?>
            </div>
            <?php } ?>

        </section>

    </main>

</div>

</body>
</html>

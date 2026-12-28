<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/activity.php';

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

// Previews are for listeners and approved artists only.
$previews = [];
if (canUseListenerFeatures()) {
    $previews = [
        ["title" => "Favorite Albums", "list" => "favorites", "page" => "favoritealbums.php", "empty" => "No favorite albums yet."],
        ["title" => "TBL (To Be Listened)", "list" => "tbl", "page" => "tbl.php", "empty" => "Your TBL is empty."],
        ["title" => "My Ratings", "list" => "ratings", "page" => "myratings.php", "empty" => "No ratings yet."],
        ["title" => "My Reviews", "list" => "reviews", "page" => "myreviews.php", "empty" => "No reviews yet."]
    ];
}

$profileBase = "";
$profilePage = "profile";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SINE</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/activity.css">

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
    </style>
</head>

<body class="admin-page">

<div class="admin-layout">

    <!-- PROFILE SIDEBAR -->
    <?php require_once "includes/profile_sidebar.php"; ?>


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
                    <?php $albums = activityList($pdo, $preview["list"]); ?>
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
                                        <img src="<?php echo activityEscape($album["cover_path"]); ?>" alt="<?php echo activityEscape($album["title"]); ?> cover">
                                    <?php } else { ?>
                                        <span>SINE</span>
                                    <?php } ?>
                                </a>
                                <div class="activity-details">
                                    <h3><a href="album.php?id=<?php echo (int) $album["album_id"]; ?>"><?php echo activityEscape($album["title"]); ?></a></h3>
                                    <p><?php echo activityEscape($album["artist_name"]); ?></p>
                                    <?php if ($preview["list"] === "ratings") { ?>
                                        <p class="activity-stars"><?php echo activityStars($album["rating"]); ?></p>
                                    <?php } elseif ($preview["list"] === "reviews") { ?>
                                        <p class="preview-review"><?php echo activityEscape($album["review_text"]); ?></p>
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

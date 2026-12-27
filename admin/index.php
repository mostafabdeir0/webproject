<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

// Get total number of users
$sql = "SELECT COUNT(*) AS total FROM users";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$userCount = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total number of artists
$sql = "SELECT COUNT(*) AS total FROM artists";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$artistCount = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total number of albums
$sql = "SELECT COUNT(*) AS total FROM albums";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$albumCount = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total number of tracks
$sql = "SELECT COUNT(*) AS total FROM tracks";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$trackCount = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total number of reviews
$sql = "SELECT COUNT(*) AS total
        FROM user_album_activity
        WHERE review_text IS NOT NULL
        AND TRIM(review_text) <> ''";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$reviewCount = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SINE Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>

        /* DASHBOARD STATISTICS */

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .dashboard-stat {
            background: #0C1420;
            border: 1px solid rgba(92, 135, 178, 0.2);
            border-radius: 11px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: 0.2s;
        }

        .dashboard-stat:hover {
            border-color: #35669E;
            transform: translateY(-3px);
        }

        .dashboard-stat span {
            display: block;
            color: #91A1B5;
            font-size: 12px;
            margin-bottom: 13px;
        }

        .dashboard-stat strong {
            display: block;
            font-size: 32px;
            color: #F2F5F9;
            font-weight: 700;
        }

        .dashboard-stat small {
            display: block;
            color: #6683A5;
            font-size: 11px;
            margin-top: 9px;
        }

        .dashboard-stat-icon {
            position: absolute;
            right: 22px;
            top: 20px;
            font-size: 25px;
            color: #5C87B2;
            opacity: 0.7;
        }

        /* DASHBOARD LOWER SECTION */

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
        }

        .dashboard-link-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .dashboard-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: #101C2B;
            border: 1px solid rgba(92, 135, 178, 0.13);
            border-radius: 8px;
            text-decoration: none;
            color: #F2F5F9;
            transition: 0.2s;
        }

        .dashboard-link:hover {
            background: #14263C;
            border-color: #35669E;
            transform: translateX(3px);
        }

        .dashboard-link span {
            color: #8EA2B9;
            font-size: 12px;
        }

        .dashboard-welcome {
            background:
                radial-gradient(
                    circle at 90% 10%,
                    rgba(37, 82, 143, 0.3),
                    transparent 55%
                ),
                #0C1420;
        }

        .dashboard-welcome h3 {
            font-size: 23px;
            margin: 15px 0;
        }

        .dashboard-welcome p {
            color: #91A1B5;
            font-size: 13px;
            line-height: 1.8;
        }

        .dashboard-welcome strong {
            color: #9BC2DD;
        }

        .dashboard-footer {
            margin-top: 25px;
            padding-top: 18px;
            border-top: 1px solid rgba(92, 135, 178, 0.2);
            color: #71849C;
            font-size: 11px;
        }

        @media (max-width: 950px) {

            .dashboard-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 500px) {

            .dashboard-stats {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body class="admin-page">

<div class="admin-layout">

    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <a href="index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">ADMINISTRATION</p>

        <nav class="admin-nav">

            <a href="index.php" class="active">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>

            <a href="users.php">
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
                <span class="nav-icon">▤</span>
                Reviews
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-user">

                <div class="admin-avatar">
                    <?php echo htmlspecialchars(strtoupper(substr($_SESSION["username"], 0, 1))); ?>
                </div>

                <div>

                    <strong>
                        <?php echo htmlspecialchars($_SESSION["username"]); ?>
                    </strong>

                    <small>Administrator</small>

                </div>

            </div>

            <a href="../index.php" class="logout-link">
                Back to Website
            </a>

            <br><br>

            <a href="../logout.php" class="logout-link">
                Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="admin-main">

        <header class="admin-topbar">

            <div>

                <span class="breadcrumb">
                    SINE / ADMINISTRATION
                </span>

                <h1>Dashboard</h1>

            </div>

            <div class="admin-status">
                <span></span>
                System Overview
            </div>

        </header>


        <section class="admin-content">

            <div class="admin-intro">

                <div>

                    <h2>
                        Welcome back, <?php echo htmlspecialchars($_SESSION["username"]); ?>
                    </h2>

                    <p>
                        Here's an overview of your SINE music platform.
                    </p>

                </div>

            </div>


            <!-- STATISTICS -->

            <div class="dashboard-stats">

                <div class="dashboard-stat">

                    <span>Registered Users</span>

                    <strong>
                        <?php echo $userCount["total"]; ?>
                    </strong>

                    <small>Total accounts</small>

                    <div class="dashboard-stat-icon">♙</div>

                </div>


                <div class="dashboard-stat">

                    <span>Artists</span>

                    <strong>
                        <?php echo $artistCount["total"]; ?>
                    </strong>

                    <small>Catalogue artists</small>

                    <div class="dashboard-stat-icon">♬</div>

                </div>


                <div class="dashboard-stat">

                    <span>Albums</span>

                    <strong>
                        <?php echo $albumCount["total"]; ?>
                    </strong>

                    <small>Published albums</small>

                    <div class="dashboard-stat-icon">▣</div>

                </div>


                <div class="dashboard-stat">

                    <span>Tracks</span>

                    <strong>
                        <?php echo $trackCount["total"]; ?>
                    </strong>

                    <small>Catalogue tracks</small>

                    <div class="dashboard-stat-icon">♫</div>

                </div>


                <div class="dashboard-stat">

                    <span>Reviews</span>

                    <strong>
                        <?php echo $reviewCount["total"]; ?>
                    </strong>

                    <small>Submitted user reviews</small>

                    <div class="dashboard-stat-icon">▤</div>

                </div>

            </div>


            <!-- LOWER DASHBOARD -->

            <div class="dashboard-grid">


                <div class="admin-panel">

                    <div class="panel-heading">

                        <div>

                            <span class="panel-overline">
                                MANAGEMENT
                            </span>

                            <h3>Catalogue Management</h3>

                        </div>

                        <div class="panel-symbol">⚙</div>

                    </div>


                    <div class="dashboard-link-list">

                        <a href="users.php" class="dashboard-link">

                            <strong>Manage Users</strong>

                            <span>User accounts →</span>

                        </a>


                        <a href="artists.php" class="dashboard-link">

                            <strong>Manage Artists</strong>

                            <span>Artist records →</span>

                        </a>


                        <a href="artist_applications.php" class="dashboard-link">

                            <strong>Artist Applications</strong>

                            <span>Review artist requests →</span>

                        </a>


                        <a href="albums.php" class="dashboard-link">

                            <strong>Manage Albums</strong>

                            <span>Album catalogue →</span>

                        </a>


                        <a href="approvals.php" class="dashboard-link">

                            <strong>Album Approvals</strong>

                            <span>Review album submissions →</span>

                        </a>


                        <a href="genres.php" class="dashboard-link">

                            <strong>Manage Genres</strong>

                            <span>Music categories →</span>

                        </a>


                        <a href="tracks.php" class="dashboard-link">

                            <strong>Manage Tracks</strong>

                            <span>Track listings →</span>

                        </a>


                        <a href="reviews.php" class="dashboard-link">

                            <strong>Moderate Reviews</strong>

                            <span>User submissions →</span>

                        </a>

                    </div>

                </div>


                <div class="admin-panel dashboard-welcome">

                    <span class="panel-overline">
                        SINE ADMINISTRATION
                    </span>

                    <h3>Your Music Platform.</h3>

                    <p>
                        Manage the music catalogue, maintain artist and album
                        information, organize tracks, and moderate community
                        reviews from one central location.
                    </p>

                    <p>
                        Keep the SINE experience organized, accurate, and
                        enjoyable for every listener.
                    </p>

                    <div class="dashboard-footer">

                        SINE · MUSIC DISCOVERY & COMMUNITY

                    </div>

                </div>


            </div>

        </section>

    </main>

</div>

</body>

</html>

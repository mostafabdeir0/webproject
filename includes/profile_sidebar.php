<?php
// Shared sidebar for the member pages.
// Set $profileBase ("" or "../") and $profilePage before including this file.
$sidebarStmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE user_id = :user_id");
$sidebarStmt->execute([":user_id" => $_SESSION["user_id"]]);
$sidebarUser = $sidebarStmt->fetch(PDO::FETCH_ASSOC);

$sidebarLinks = [
    "profile" => ["profile.php", "♙", "Profile"]
];
// Favorites, TBL, ratings and reviews belong to listeners and approved artists.
if (canUseListenerFeatures()) {
    $sidebarLinks["favorites"] = ["profile/favoritealbums.php", "♡", "Favorite Albums"];
    $sidebarLinks["tbl"] = ["profile/tbl.php", "◷", "TBL"];
    $sidebarLinks["ratings"] = ["profile/myratings.php", "★", "My Ratings"];
    $sidebarLinks["reviews"] = ["profile/myreviews.php", "▤", "My Reviews"];
}
$sidebarLinks["explore"] = ["explore.php", "◎", "Explore"];
if (isArtist() && $_SESSION["approval_status"] === "approved") {
    $sidebarLinks["studio"] = ["artist/index.php", "♬", "Artist Studio"];
}
?>
    <aside class="admin-sidebar profile-sidebar">

        <a href="<?php echo $profileBase; ?>index.php" class="admin-brand">
            SINE<span>.</span>
        </a>

        <p class="sidebar-label">MY SPACE</p>

        <nav class="admin-nav profile-nav" aria-label="Profile navigation">
            <?php foreach ($sidebarLinks as $key => $link) { ?>
                <a href="<?php echo $profileBase . $link[0]; ?>" <?php if ($key === $profilePage) { echo 'class="active" aria-current="page"'; } ?>>
                    <span class="nav-icon"><?php echo $link[1]; ?></span>
                    <?php echo $link[2]; ?>
                </a>
            <?php } ?>
        </nav>

        <div class="sidebar-bottom">

            <div class="admin-user">
                <?php if ($sidebarUser["profile_picture"]) { ?>
                    <img class="admin-avatar" src="<?php echo $profileBase . htmlspecialchars($sidebarUser["profile_picture"]); ?>" alt="">
                <?php } else { ?>
                    <div class="admin-avatar"><?php echo htmlspecialchars(strtoupper(substr($sidebarUser["username"], 0, 1))); ?></div>
                <?php } ?>
                <div>
                    <strong><?php echo htmlspecialchars($sidebarUser["username"]); ?></strong>
                    <small><?php if (isArtist()) { echo "Artist"; } else { echo "Member"; } ?></small>
                </div>
            </div>

            <a href="<?php echo $profileBase; ?>index.php" class="logout-link">Back to Website</a>
            <br><br>
            <a href="<?php echo $profileBase; ?>logout.php" class="logout-link">Sign Out</a>

        </div>

    </aside>

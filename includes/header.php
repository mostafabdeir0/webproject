<?php
require_once 'auth.php';

$sineBase = '/SINE-Web/';
$sinePage = $_SERVER['SCRIPT_NAME'] ?? '';
$sineHome = $sinePage === $sineBase || $sinePage === $sineBase . 'index.php';
$sineExplore = $sinePage === $sineBase . 'explore.php';
$sineLoggedIn = isLoggedIn();
$sineRole = '';
if ($sineLoggedIn) {
    $sineRole = $_SESSION['role'] ?? '';
}
?>
<header class="home-header sine-site-header">
    <a class="home-logo" href="<?php echo $sineBase; ?>index.php">SINE.</a>
    <nav class="home-nav" aria-label="Main navigation">
        <?php if ($sineLoggedIn && !$sineHome && !$sineExplore) { ?>
            <a href="<?php echo $sineBase; ?>explore.php">Explore</a>
        <?php } ?>
        <?php if (!$sineLoggedIn) { ?>
            <a href="<?php echo $sineBase; ?>login.php">Log in</a>
            <a class="home-button" href="<?php echo $sineBase; ?>register.php">Sign up</a>
        <?php } else { ?>
            <?php if (canUseListenerFeatures()) { ?>
                <a href="<?php echo $sineBase; ?>profile/favoritealbums.php">Favorites</a>
                <a href="<?php echo $sineBase; ?>profile/tbl.php">TBL</a>
                <a href="<?php echo $sineBase; ?>profile.php">Profile</a>
            <?php } ?>
            <?php if ($sineRole === 'artist') { ?>
                <a href="<?php echo $sineBase; ?>artist/index.php">Dashboard</a>
            <?php } elseif ($sineRole === 'admin') { ?>
                <a href="<?php echo $sineBase; ?>admin/index.php">Dashboard</a>
            <?php } ?>
            <a href="<?php echo $sineBase; ?>logout.php">Log out</a>
        <?php } ?>
    </nav>
</header>

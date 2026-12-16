<?php
/**
 * LUXESTAY Admin Header Component
 * Reusable header with meta tags and CSS imports
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? 'LUXESTAY Premium Hotel Management System';
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <title><?php echo htmlspecialchars($pageTitle); ?> - LUXESTAY Admin</title>
    
    <!-- LUXESTAY Design System -->
    <link rel="stylesheet" href="../assets/css/luxestay.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    
    <!-- Additional page-specific CSS -->
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <a href="#main-content" class="skip-to-content">Skip to main content</a>

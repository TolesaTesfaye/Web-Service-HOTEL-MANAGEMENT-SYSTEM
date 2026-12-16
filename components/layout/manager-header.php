<?php
/**
 * LUXESTAY Manager Header Component
 * HTML head with design system imports
 */
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo $pageDescription ?? 'LUXESTAY Hotel Management System'; ?>">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - LUXESTAY Manager' : 'LUXESTAY Manager Portal'; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/design-system/reset.css">
    <link rel="stylesheet" href="../assets/css/design-system/tokens.css">
    <link rel="stylesheet" href="../assets/css/design-system/utilities.css">
    
    <!-- Layout CSS -->
    <link rel="stylesheet" href="../assets/css/layouts/sidebar.css">
    <link rel="stylesheet" href="../assets/css/layouts/topbar.css">
    <link rel="stylesheet" href="../assets/css/layouts/dashboard.css">
    
    <!-- Component CSS -->
    <link rel="stylesheet" href="../assets/css/components/buttons.css">
    <link rel="stylesheet" href="../assets/css/components/cards.css">
    <link rel="stylesheet" href="../assets/css/components/forms.css">
    <link rel="stylesheet" href="../assets/css/components/tables.css">
    <link rel="stylesheet" href="../assets/css/components/modals.css">
    <link rel="stylesheet" href="../assets/css/components/badges.css">
    <link rel="stylesheet" href="../assets/css/components/alerts.css">
    <link rel="stylesheet" href="../assets/css/components/dropdowns.css">
    
    <!-- Page-specific CSS -->
    <?php if (isset($customCSS)): ?>
        <?php foreach ($customCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body class="app-layout">
    <div class="app-container">

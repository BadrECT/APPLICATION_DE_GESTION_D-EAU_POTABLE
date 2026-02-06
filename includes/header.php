<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// التحقق من الجلسة
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>جمعية إمي أوڭوك</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo time(); ?>">
    <!-- FontAwesome for Icons (CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- ربط ملف JavaScript -->
    <script src="assets/js/main.js?v=<?php echo time(); ?>" defer></script>
</head>
<body>
    <div class="sidebar-overlay"></div> <!-- Overlay for mobile -->
    <div class="app-container">
        <!-- استدعاء القائمة الجانبية من المجلد الفرعي -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>
        
        <main class="main-content">
            <header class="top-navbar">
                <div class="toggle-menu">
                    <i class="fas fa-bars fa-lg" style="cursor: pointer; color: var(--primary-color);"></i>
                </div>
                
                <div class="user-profile">
                    <span style="font-weight: 600; color: var(--text-main);">
                        مرحباً، <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'المستخدم'); ?>
                    </span>
                    <a href="logout.php" style="margin-right: 15px; color: var(--danger-color); text-decoration: none;">
                        <i class="fas fa-sign-out-alt"></i> خروج
                    </a>
                </div>
            </header>

<?php
session_start();
// تحديد اللغة
// الافتراضي عربية
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';

// تغيير اللغة عند الطلب
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    $_SESSION['lang'] = $lang;
}

// قاموس الترجمة
$trans = [
    'ar' => [
        'dir' => 'rtl',
        'title' => 'الرئيسية - جمعية إمي أوڭوك',
        'assoc_name' => 'جمعية إمي أوڭوك',
        'admin_area' => 'فضاء الإدارة',
        'hero_title' => 'مرحباً بكم في بوابة جمعية إمي أوڭوك',
        'hero_desc' => 'نلتزم بتوفير وتسيير الماء الصالح للشرب لدواوير المنطقة بمهنية وشفافية. هدفنا ضمان استدامة هذه الموارد الحيوية وخدمة الساكنة بأفضل المعايير.',
        'visitor_btn' => 'ولوج الزوار (الإحصائيات)',
        'services_title' => 'خدماتنا وأهدافنا',
        'service_1_title' => 'توفير الماء الصالح للشرب',
        'service_1_desc' => 'ضمان وصول الماء الشروب لجميع المشتركين في الدواوير المستفيدة بصفة مستمرة.',
        'service_2_title' => 'تتبع دقيق للاستهلاك',
        'service_2_desc' => 'اعتماد نظام عدادات رقمي لتسجيل الاستهلاك وضمان فوترة عادلة للجميع.',
        'service_3_title' => 'صيانة وتوسعة الشبكة',
        'service_3_desc' => 'السهر على صيانة شبكة التوزيع والقيام بالإصلاحات اللازمة فور حدوثها.',
        'footer_rights' => 'جميع الحقوق محفوظة - جمعية إمي أوڭوك للتنمية والتعاون - A.I.O.E.P',
        'footer_loc' => 'جماعة إمي مقورن، إقليم شتوكة آيت باها'
    ],
    'fr' => [
        'dir' => 'ltr',
        'title' => 'Accueil - Association Imi Agougue',
        'assoc_name' => 'Association Imi Agougue',
        'admin_area' => 'Espace Administration',
        'hero_title' => 'Bienvenue sur le portail de l\'Association Imi Agougue',
        'hero_desc' => 'Nous nous engageons à fournir et gérer l\'eau potable pour les douars de la région avec professionnalisme et transparence. Notre objectif est de garantir la durabilité de ces ressources vitales et de servir la population selon les meilleures normes.',
        'visitor_btn' => 'Accès Visiteurs (Statistiques)',
        'services_title' => 'Nos Services et Objectifs',
        'service_1_title' => 'Fourniture d\'eau potable',
        'service_1_desc' => 'Assurer un accès continu à l\'eau potable pour tous les abonnés des douars bénéficiaires.',
        'service_2_title' => 'Suivi précis de la consommation',
        'service_2_desc' => 'Adoption d\'un système de comptage numérique pour enregistrer la consommation et garantir une facturation équitable pour tous.',
        'service_3_title' => 'Maintenance et extension du réseau',
        'service_3_desc' => 'Veiller à la maintenance du réseau de distribution et effectuer les réparations nécessaires immédiatement.',
        'footer_rights' => 'Tous droits réservés - Association Imi Agougue pour le Développement et la Coopération - A.I.O.E.P',
        'footer_loc' => 'Commune Imi Mqourn, Province Chtouka Ait Baha'
    ]
];

$t = $trans[$lang];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $t['dir']; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['title']; ?></title>
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: <?php echo $lang == 'fr' ? "'Roboto', sans-serif" : "'Cairo', sans-serif"; ?>; }
        
        /* Landing Page Specific Styles */
        .landing-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 3rem;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-sizing: border-box; /* Fix padding issue */
        }

        .landing-hero {
            height: 100vh;
            background: url('assets/images/logo.png') no-repeat center center/cover;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding-top: 80px;
            position: relative;
            overflow: hidden;
        }

        .landing-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 60, 100, 0.85); /* Same as auth-container overlay */
            backdrop-filter: blur(5px); /* Same as auth-container blur */
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }
        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .hero-content p {
            font-size: 1.3rem;
            max-width: 800px;
            margin: 0 auto 2.5rem;
            line-height: 1.8;
            opacity: 0.95;
        }

        .cta-button {
            display: inline-block;
            padding: 15px 40px;
            background: var(--accent-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(247, 127, 0, 0.4);
        }

        .cta-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(247, 127, 0, 0.6);
        }

        .features-section {
            padding: 5rem 2rem;
            background: white;
            text-align: center;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 3rem;
            max-width: 1200px;
            margin: 4rem auto 0;
        }

        .feature-card {
            padding: 2.5rem;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            border: 1px solid #eee;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .feature-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            background: #f0f7ff;
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
        }

        .landing-footer {
            background: var(--primary-dark);
            color: white;
            padding: 3rem 2rem;
            text-align: center;
        }
        
        /* Premium Language Switcher */
        .lang-switch {
            background: #f0f2f5;
            padding: 4px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.06);
            border: 1px solid #e1e4e8;
        }
        
        .lang-switch a {
            text-decoration: none;
            color: #6c757d;
            font-weight: 800;
            font-size: 0.85rem;
            padding: 6px 18px;
            border-radius: 25px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            letter-spacing: 0.5px;
        }
        
        .lang-switch a:hover {
            color: var(--primary-color);
        }

        .lang-switch a.active {
            background: white;
            color: var(--primary-color); /* Brand Color */
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .landing-header { padding: 1rem; flex-direction: column; gap: 10px; height: auto; position: relative;}
            .landing-hero { height: auto; min-height: 80vh; padding: 40px 20px; }
            .hero-content h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="landing-header">
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="index.php" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
                <img src="assets/images/logo.png" alt="Logo" style="width: 50px; height: 50px; border-radius: 50%;">
                <h3 style="margin: 0; color: var(--primary-dark); font-size: 1.2rem;"><?php echo $t['assoc_name']; ?></h3>
            </a>
            
            <!-- Language Switcher -->
            <div class="lang-switch" style="font-size: 0.9em; display:flex; gap: 5px; background: #eee; padding: 5px; border-radius: 20px;">
                <a href="?lang=ar" class="<?php echo $lang=='ar'?'active':''; ?>">AR</a>
                <a href="?lang=fr" class="<?php echo $lang=='fr'?'active':''; ?>">FR</a>
            </div>
        </div>

        <a href="login.php" class="btn-primary" style="width: auto; padding: 10px 25px; text-decoration: none; border-radius: 20px; font-size: 0.95rem;">
            <i class="fas fa-user-shield"></i> <?php echo $t['admin_area']; ?>
        </a>
    </header>

    <!-- Hero Section -->
    <section class="landing-hero">
        <div class="hero-content">
            <h1><?php echo $t['hero_title']; ?></h1>
            <p><?php echo $t['hero_desc']; ?></p>
            <a href="public_stats.php" class="cta-button"><?php echo $t['visitor_btn']; ?></a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <h2 style="color: var(--primary-dark); font-size: 2rem; margin-bottom: 1rem;"><?php echo $t['services_title']; ?></h2>
        <div style="width: 60px; height: 4px; background: var(--accent-color); margin: 0 auto;"></div>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-hand-holding-water"></i></div>
                <h3><?php echo $t['service_1_title']; ?></h3>
                <p><?php echo $t['service_1_desc']; ?></p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-tachometer-alt"></i></div>
                <h3><?php echo $t['service_2_title']; ?></h3>
                <p><?php echo $t['service_2_desc']; ?></p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-tools"></i></div>
                <h3><?php echo $t['service_3_title']; ?></h3>
                <p><?php echo $t['service_3_desc']; ?></p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="landing-footer">
        <div style="margin-bottom: 20px;">
            <img src="assets/images/logo.png" alt="Logo" style="width: 60px; height: 60px; border-radius: 50%; opacity: 0.8; filter: grayscale(100%);">
        </div>
        <p>&copy; <?php echo date('Y'); ?> <?php echo $t['footer_rights']; ?></p>
        <p style="font-size: 0.9em; opacity: 0.7;"><?php echo $t['footer_loc']; ?></p>
    </footer>

</body>
</html>

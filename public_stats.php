<?php
session_start();
require_once 'config/db.php';

// Logic de Langue (Copied from index.php)
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    $_SESSION['lang'] = $lang;
}

// Translations
$trans = [
    'ar' => [
        'dir' => 'rtl',
        'assoc_name' => 'جمعية إمي أوڭوك',
        'admin_btn' => 'فضاء الإدارة',
        'title' => 'الإحصائيات العامة للجمعية',
        'subtitle' => 'بكل شفافية، نقدم لكم أرقام ومؤشرات تسيير مرفق الماء الصالح للشرب بالمنطقة.',
        'card_subscribers' => 'عدد المشتركين',
        'sub_subscribers' => 'مستفيد من الخدمة',
        'card_douars' => 'الدواوير المغطاة',
        'sub_douars' => 'تغطية شاملة للشبكة',
        'card_money' => 'مجموع التحصيلات',
        'sub_money' => 'مساهمة في استدامة المشروع',
        'back_home' => '&larr; العودة للصفحة الرئيسية'
    ],
    'fr' => [
        'dir' => 'ltr',
        'assoc_name' => 'Association Imi Agougue',
        'admin_btn' => 'Espace Administration',
        'title' => 'Statistiques Générales',
        'subtitle' => 'En toute transparence, nous vous présentons les chiffres et indicateurs de gestion de l\'eau potable dans la région.',
        'card_subscribers' => 'Nombre d\'Abonnés',
        'sub_subscribers' => 'Bénéficiaires du service',
        'card_douars' => 'Douars Couverts',
        'sub_douars' => 'Couverture complète du réseau',
        'card_money' => 'Total Recouvrement',
        'sub_money' => 'Contribution à la durabilité du projet',
        'back_home' => '&larr; Retour à l\'accueil'
    ]
];
$t = $trans[$lang];

// Fetch Stats
try {
    $countSubscribers = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
    $countDouars = $pdo->query("SELECT COUNT(*) FROM douars")->fetchColumn();
    $paidAmount = $pdo->query("SELECT SUM(amount_paid) FROM payments")->fetchColumn();
    
    $countSubscribers = $countSubscribers ?: 0;
    $countDouars = $countDouars ?: 0;
    $paidAmount = $paidAmount ?: 0;
} catch (PDOException $e) {
    $countSubscribers = 0; $countDouars = 0; $paidAmount = 0;
}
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
        body { font-family: <?php echo $lang == 'fr' ? "'Roboto', sans-serif" : "'Cairo', sans-serif"; ?>; background-color: #f4f6f9; }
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
            color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            transform: scale(1.05);
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="top-navbar" style="position: sticky; top: 0; z-index: 1000; padding: 10px 30px; display: flex; justify-content: space-between; align-items: center; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <a href="index.php" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
                <img src="assets/images/logo.png" alt="Logo" style="width: 45px; height: 45px; border-radius: 50%;">
                <h3 style="margin: 0; color: var(--primary-dark); font-size: 1.1rem;"><?php echo $t['assoc_name']; ?></h3>
            </a>
            <!-- Language Switcher -->
            <div class="lang-switch" style="font-size: 0.9em; display:flex; gap: 5px; background: #eee; padding: 5px; border-radius: 20px;">
                <a href="?lang=ar" class="<?php echo $lang=='ar'?'active':''; ?>">AR</a>
                <a href="?lang=fr" class="<?php echo $lang=='fr'?'active':''; ?>">FR</a>
            </div>
        </div>

        <a href="login.php" class="btn btn-primary" style="width: auto; padding: 8px 20px; font-size: 0.9em; text-decoration: none;">
            <i class="fas fa-user-shield"></i> <?php echo $t['admin_btn']; ?>
        </a>
    </header>

    <div class="app-container" style="display: block; max-width: 1200px; margin: 40px auto; padding: 0 20px;">
        
        <div style="text-align: center; margin-bottom: 50px;">
            <h1 style="color: var(--primary-dark); font-size: 2.5rem; margin-bottom: 15px;"><?php echo $t['title']; ?></h1>
            <p style="color: #666; font-size: 1.1rem; max-width: 700px; margin: 0 auto;">
                <?php echo $t['subtitle']; ?>
            </p>
        </div>

        <!-- Cards Container -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-bottom: 50px;">
            
            <!-- Card 1 -->
            <div class="stat-card" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; border-top: 5px solid var(--primary-color);">
                <div style="width: 70px; height: 70px; background: rgba(0, 119, 182, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-users fa-2x" style="color: var(--primary-color);"></i>
                </div>
                <h3 style="margin: 0 0 10px; color: #555;"><?php echo $t['card_subscribers']; ?></h3>
                <span style="font-size: 3rem; font-weight: bold; color: var(--primary-dark);"><?php echo $countSubscribers; ?></span>
                <p style="color: #999; margin-top: 5px;"><?php echo $t['sub_subscribers']; ?></p>
            </div>

            <!-- Card 2 -->
            <div class="stat-card" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; border-top: 5px solid var(--success-color);">
                <div style="width: 70px; height: 70px; background: rgba(40, 167, 69, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-map-marker-alt fa-2x" style="color: var(--success-color);"></i>
                </div>
                <h3 style="margin: 0 0 10px; color: #555;"><?php echo $t['card_douars']; ?></h3>
                <span style="font-size: 3rem; font-weight: bold; color: var(--success-color);"><?php echo $countDouars; ?></span>
                <p style="color: #999; margin-top: 5px;"><?php echo $t['sub_douars']; ?></p>
            </div>

            <!-- Card 3 -->
            <div class="stat-card" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; border-top: 5px solid var(--accent-color);">
                <div style="width: 70px; height: 70px; background: rgba(247, 127, 0, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-hand-holding-water fa-2x" style="color: var(--accent-color);"></i>
                </div>
                <h3 style="margin: 0 0 10px; color: #555;"><?php echo $t['card_money']; ?></h3>
                <span style="font-size: 2.5rem; font-weight: bold; color: var(--accent-color); direction: ltr; display: inline-block;"><?php echo number_format($paidAmount, 0); ?> DH</span>
                <p style="color: #999; margin-top: 5px;"><?php echo $t['sub_money']; ?></p>
            </div>
            
        </div>

        <div style="text-align: center;">
            <a href="index.php" style="color: #777; text-decoration: none; font-size: 0.9em;"><?php echo $t['back_home']; ?></a>
        </div>

    </div>
</body>
</html>

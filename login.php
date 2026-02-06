<?php
session_start();
require_once 'config/db.php';

// توجيه المستخدم إذا كان مسجلاً للدخول
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Logic de Langue
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    $_SESSION['lang'] = $lang;
}

// Translations
$trans = [
    'ar' => [
        'dir' => 'rtl',
        'title' => 'تسجيل الدخول - جمعية إمي أوڭوك',
        'assoc_name' => 'جمعية إمي أوڭوك',
        'system_name' => 'نظام تسيير الماء الصالح للشرب',
        'lbl_username' => 'اسم المستخدم',
        'lbl_password' => 'كلمة المرور',
        'ph_username' => 'أدخل اسم المستخدم',
        'ph_password' => 'أدخل كلمة المرور',
        'btn_login' => 'تسجيل الدخول',
        'back_home' => '&larr; العودة للرئيسية',
        'footer' => 'جميع الحقوق محفوظة',
        'err_empty' => 'المرجو إدخال اسم المستخدم وكلمة المرور',
        'err_invalid' => 'بيانات الدخول غير صحيحة',
        'err_sys' => 'خطأ في النظام: '
    ],
    'fr' => [
        'dir' => 'ltr',
        'title' => 'Connexion - Association Imi Agougue',
        'assoc_name' => 'Association Imi Agougue',
        'system_name' => 'Système de Gestion d\'Eau Potable',
        'lbl_username' => 'Nom d\'utilisateur',
        'lbl_password' => 'Mot de passe',
        'ph_username' => 'Votre identifiant',
        'ph_password' => 'Votre mot de passe',
        'btn_login' => 'Se connecter',
        'back_home' => '&larr; Retour à l\'accueil',
        'footer' => 'Tous droits réservés',
        'err_empty' => 'Veuillez entrer le nom d\'utilisateur et le mot de passe',
        'err_invalid' => 'Identifiants incorrects',
        'err_sys' => 'Erreur système: '
    ]
];
$t = $trans[$lang];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = $t['err_empty'];
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = $t['err_invalid'];
            }
        } catch (PDOException $e) {
            $error = $t['err_sys'] . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $t['dir']; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['title']; ?></title>
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: <?php echo $lang == 'fr' ? "'Roboto', sans-serif" : "'Cairo', sans-serif"; ?>; }
        
        /* Premium Language Switcher (Embedded for Login) */
        .lang-switch-container {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }
        .lang-switch {
            background: #f0f2f5;
            padding: 4px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.06);
            border: 1px solid #e1e4e8;
            width: fit-content;
        }
        .lang-switch a {
            text-decoration: none;
            color: #6c757d;
            font-weight: 800;
            font-size: 0.8rem;
            padding: 5px 15px;
            border-radius: 25px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            letter-spacing: 0.5px;
            display: block;
        }
        .lang-switch a:hover { color: var(--primary-color); }
        .lang-switch a.active {
            background: white;
            color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            transform: scale(1.05);
        }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="auth-card" style="position: relative;">
        <!-- Logo -->
        <a href="index.php">
            <img src="assets/images/logo.png" alt="Logo" class="auth-logo" onerror="this.src='https://ui-avatars.com/api/?name=AIO&background=0D8ABC&color=fff&size=128'">
        </a>
        
        <!-- Language Switcher in Card -->
        <div class="lang-switch-container">
            <div class="lang-switch">
                <a href="?lang=ar" class="<?php echo $lang=='ar'?'active':''; ?>">AR</a>
                <a href="?lang=fr" class="<?php echo $lang=='fr'?'active':''; ?>">FR</a>
            </div>
        </div>
        
        <h2 class="auth-title"><?php echo $t['assoc_name']; ?></h2>
        <p class="auth-subtitle"><?php echo $t['system_name']; ?></p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group" style="text-align: <?php echo $lang=='fr'?'left':'right'; ?>;">
                <label for="username" class="form-label"><?php echo $t['lbl_username']; ?></label>
                <input type="text" name="username" id="username" class="form-control" placeholder="<?php echo $t['ph_username']; ?>" required autocomplete="username">
            </div>

            <div class="form-group" style="text-align: <?php echo $lang=='fr'?'left':'right'; ?>;">
                <label for="password" class="form-label"><?php echo $t['lbl_password']; ?></label>
                <input type="password" name="password" id="password" class="form-control" placeholder="<?php echo $t['ph_password']; ?>" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn-primary"><?php echo $t['btn_login']; ?></button>
        </form>
        
        <div style="margin-top: 15px;">
            <a href="index.php" style="color: #666; text-decoration: none; font-size: 0.9em;"><?php echo $t['back_home']; ?></a>
        </div>

        <div class="footer-credits">
            &copy; <?php echo date('Y') . ' ' . $t['footer']; ?>
        </div>
    </div>
</div>

</body>
</html>

<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من الصلاحيات (للمدراء فقط)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $currentPage = 'settings';
    $pageTitle = 'إعدادات النظام';
    require_once 'includes/header.php';
    echo "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية الوصول لهذه الصفحة.</div>";
    echo "</main></div></body></html>";
    exit;
}

$message = '';
if (isset($_SESSION['settings_flash'])) {
    $message = $_SESSION['settings_flash'];
    unset($_SESSION['settings_flash']);
}

// 1. التأكد من وجود جدول الإعدادات وإنشائه إذا لم يكن موجوداً
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value VARCHAR(255) NOT NULL
    )");

    // إدخال القيم الافتراضية إذا لم تكن موجودة
    $stmt = $pdo->query("SELECT COUNT(*) FROM settings");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('price_per_ton', '5'),
            ('fixed_fee', '15')
        ");
    }
} catch (PDOException $e) {
    // Error handling
}

// 2. معالجة تحديث الأسعار (الواجب الثابت فقط)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pricing'])) {
    $fee = $_POST['fixed_fee'];
    $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'fixed_fee'")->execute([$fee]);
    $_SESSION['settings_flash'] = "<div class='alert alert-success'>✅ تم تحديث الرسوم الثابتة بنجاح.</div>";
    header("Location: settings.php");
    exit;
}

// 3. معالجة إضافة/تعديل دوار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_douar']) || isset($_POST['edit_douar']))) {
    $douarName = trim($_POST['douar_name']);
    $douarId = $_POST['douar_id'] ?? null;

    if (!empty($douarName)) {
        if ($douarId) {
            $stmt = $pdo->prepare("UPDATE douars SET name_ar = ? WHERE id = ?");
            $stmt->execute([$douarName, $douarId]);
            $_SESSION['settings_flash'] = "<div class='alert alert-success'>✅ تم تحديث اسم الدوار بنجاح.</div>";
        } else {
            $stmt = $pdo->prepare("INSERT INTO douars (name_ar) VALUES (?)");
            $stmt->execute([$douarName]);
            $_SESSION['settings_flash'] = "<div class='alert alert-success'>✅ تم إضافة الدوار بنجاح.</div>";
        }
    }
    header("Location: settings.php");
    exit;
}

// 4. معالجة حذف دوار
if (isset($_GET['delete_douar'])) {
    $id = $_GET['delete_douar'];
    $stmt = $pdo->prepare("DELETE FROM douars WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['settings_flash'] = "<div class='alert alert-success'>🗑️ تم حذف الدوار.</div>";
    header("Location: settings.php");
    exit;
}

$currentPage = 'settings';
$pageTitle = 'إعدادات النظام';
require_once 'includes/header.php';


// جلب الإعدادات الحالية
$settings = $pdo->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$currentPrice = $settings['price_per_ton'] ?? 5;
$currentFee = $settings['fixed_fee'] ?? 15;

// جلب قائمة الدواوير
$douars = $pdo->query("SELECT * FROM douars ORDER BY id ASC")->fetchAll();
?>

<div class="page-header">
    <h2><i class="fas fa-cogs"></i> إعدادات النظام</h2>
</div>

<?php echo $message; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">

    <!-- قسم التسعيرة -->
    <div class="card" style="background: white; padding: 25px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
        <h3 style="margin-top: 0; padding-bottom: 10px; border-bottom: 1px solid #eee; color: var(--primary-dark);">
            <i class="fas fa-tags"></i> تسعيرة استهلاك الماء
        </h3>
        <p style="color: #666; font-size: 0.9em;">تحديد الرسوم الثابتة التي تطبق على الفواتير.</p>
        
        <form method="POST">
            <div class="form-group">
                <label>الواجب الثابت (درهم)</label>
                <input type="number" step="0.01" name="fixed_fee" class="form-control" value="<?php echo $currentFee; ?>" required>
            </div>
            <button type="submit" name="update_pricing" class="btn btn-primary" style="width: auto;">
                <i class="fas fa-save"></i> حفظ التغييرات
            </button>
        </form>
    </div>

    <!-- قسم الدواوير -->
    <div class="card" style="background: white; padding: 25px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
        <h3 style="margin-top: 0; padding-bottom: 10px; border-bottom: 1px solid #eee; color: var(--success-color);">
            <i class="fas fa-map-marked-alt"></i> إدارة الدواوير
        </h3>
        
        <!-- إضافة -->
        <form method="POST" style="display: flex; gap: 10px; margin-bottom: 20px;">
            <input type="text" name="douar_name" class="form-control" placeholder="اسم الدوار الجديد..." required style="flex: 1;">
            <button type="submit" name="add_douar" class="btn btn-primary" style="width: auto; background: var(--success-color);">
                <i class="fas fa-plus"></i> إضافة
            </button>
        </form>

        <!-- قائمة -->
        <h4 style="font-size: 1em; color: #555;">الدواوير المسجلة:</h4>
        <ul style="list-style: none; padding: 0; max-height: 200px; overflow-y: auto; border: 1px solid #eee; border-radius: 4px;">
            <?php foreach ($douars as $d): ?>
             <li style="padding: 10px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                <span><?php echo htmlspecialchars($d['name_ar']); ?></span>
                <div style="display: flex; gap: 10px;">
                    <a href="javascript:void(0)" onclick="openEditDouar(<?php echo $d['id']; ?>, '<?php echo addslashes($d['name_ar']); ?>')" style="color: #0077b6;">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="?delete_douar=<?php echo $d['id']; ?>" onclick="return confirm('حذف هذا الدوار؟');" style="color: red;">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

</div>

<!-- نافذة تعديل دوار -->
<div id="douarEditModal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="background: white; width: 90%; max-width: 400px; padding: 25px; border-radius: 12px; position: relative;">
        <h3 style="margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px;">تعديل اسم الدوار</h3>
        <button onclick="closeEditDouar()" style="position: absolute; top: 15px; left: 15px; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        
        <form method="POST">
            <input type="hidden" name="douar_id" id="edit_douar_id">
            <div class="form-group">
                <label>اسم الدوار</label>
                <input type="text" name="douar_name" id="edit_douar_name" class="form-control" required>
            </div>
            <button type="submit" name="edit_douar" class="btn btn-primary" style="margin-top: 10px;">حفظ التغييرات</button>
        </form>
    </div>
</div>

<script>
    function openEditDouar(id, name) {
        document.getElementById('edit_douar_id').value = id;
        document.getElementById('edit_douar_name').value = name;
        document.getElementById('douarEditModal').style.display = 'flex';
    }
    function closeEditDouar() {
        document.getElementById('douarEditModal').style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target == document.getElementById('douarEditModal')) {
            closeEditDouar();
        }
    }
</script>

</main>
</div>
</body>
</html>

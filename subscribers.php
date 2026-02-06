<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/db.php';

// --- Auto-migration Logic ---
try {
    $pdo->exec("ALTER TABLE subscribers ADD COLUMN installation_fee DECIMAL(10,2) DEFAULT 2200.00");
} catch (PDOException $e) {}

try {
    $pdo->exec("ALTER TABLE subscribers ADD COLUMN installation_paid DECIMAL(10,2) DEFAULT 0.00");
} catch (PDOException $e) {}

// Fix for existing members
$countUnpaid = $pdo->query("SELECT COUNT(*) FROM subscribers WHERE installation_paid = 0 AND installation_fee > 0")->fetchColumn();
if ($countUnpaid > 10) {
     $pdo->exec("UPDATE subscribers SET installation_paid = installation_fee WHERE installation_paid = 0");
}
// -----------------------------

// --- ACTION HANDLING (POST/GET) ---

$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// 1. Delete Subscriber (Admins Only)
if (isset($_GET['delete_id'])) {
    if (!$isAdmin) {
        $_SESSION['flash_message'] = '<div class="alert alert-danger">⛔ عذراً، هذه الخاصية للمدراء فقط.</div>';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = ?");
            $stmt->execute([$_GET['delete_id']]);
            
            // Auto-renumber disabled to keep numbers stable
            // require_once __DIR__ . '/utils/auto_renumber.php';
            // reorderSubscribers($pdo);
            
            $_SESSION['flash_message'] = '<div class="alert alert-success">تم حذف المشترك بنجاح!</div>';
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = '<div class="alert alert-danger">لا يمكن حذف المشترك لوجود بيانات مرتبطة به (قراءات/فواتير).</div>';
        }
    }
    header("Location: subscribers.php");
    exit();
}

// 2. Save Subscriber (Add/Edit) (Admins Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_subscriber'])) {
    if (!$isAdmin) {
        $_SESSION['flash_message'] = '<div class="alert alert-danger">⛔ عذراً، لا تملك صلاحية إضافة أو تعديل المشتركين.</div>';
    } else {
        try {
            $inst_fee = !empty($_POST['installation_fee']) ? floatval($_POST['installation_fee']) : 2200.00;
            
            if (!empty($_POST['subscriber_id'])) {
                // Update
                $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar=?, cin=?, phone=?, douar_id=?, subscription_number=?, category=?, installation_fee=? WHERE id=?");
                $stmt->execute([
                    $_POST['full_name'], $_POST['cin'], $_POST['phone'], $_POST['douar_id'],
                    $_POST['sub_num'], $_POST['category'], $inst_fee, $_POST['subscriber_id']
                ]);
                $_SESSION['flash_message'] = '<div class="alert alert-success">تم تحديث بيانات المشترك بنجاح!</div>';
            } else {
                // New
                $init_pay = !empty($_POST['initial_payment']) ? floatval($_POST['initial_payment']) : 0.00;
                $subNum = $_POST['sub_num']; // Used user provided number
                $autoMeter = 'M-' . time() . rand(100,999);
                
                $stmt = $pdo->prepare("INSERT INTO subscribers (full_name_ar, cin, phone, douar_id, subscription_number, category, meter_number, installation_fee, installation_paid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['full_name'], $_POST['cin'], $_POST['phone'], $_POST['douar_id'],
                    $subNum, 
                    $_POST['category'], $autoMeter,
                    $inst_fee, $init_pay
                ]);
                
                // Auto-renumber disabled to keep numbers stable
                // require_once __DIR__ . '/utils/auto_renumber.php';
                // reorderSubscribers($pdo);
                
                $_SESSION['flash_message'] = '<div class="alert alert-success">تم إضافة المشترك بنجاح!</div>';
            }
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = '<div class="alert alert-danger">خطأ: ' . $e->getMessage() . '</div>';
        }
    }
    header("Location: subscribers.php");
    exit();
}

// 3. Save Fee Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_fee_payment'])) {
    try {
        $sub_id = $_POST['subscriber_id'];
        $amount = floatval($_POST['amount']);
        
        if ($amount > 0) {
            $stmt = $pdo->prepare("UPDATE subscribers SET installation_paid = installation_paid + ? WHERE id = ?");
            $stmt->execute([$amount, $sub_id]);
            $_SESSION['flash_message'] = '<div class="alert alert-success">تم تسجيل الدفعة بنجاح!</div>';
        }
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = '<div class="alert alert-danger">خطأ: ' . $e->getMessage() . '</div>';
    }
    header("Location: subscribers.php");
    exit();
}

// --- VIEW LOGIC ---
$currentPage = 'subscribers';
$pageTitle = 'إدارة المشتركين';
require_once 'includes/header.php';
?>

<style>
    /* تحسينات العرض للهواتف */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 10px;
        }
        .page-header button {
            width: 100% !important;
        }
        .search-form {
            flex-direction: column !important;
            align-items: stretch !important;
        }
        .search-form > div, .search-form button, .search-form a {
            width: 100% !important;
            margin-bottom: 10px;
        }
        /* إخفاء بعض الأعمدة غير الضرورية في الهاتف لتوفير المساحة */
        .hide-mobile {
            display: none;
        }
        table {
            font-size: 14px;
        }
        th, td {
            padding: 8px !important;
        }
    }
</style>

<?php
// جلب قائمة المشتركين
// جلب قائمة المشتركين
// جلب Douras أولاً لاستخدامها في التحقق
$douars = $pdo->query("SELECT * FROM douars")->fetchAll();

// منطق الفلترة (بحث + دوار)
$search = $_GET['search'] ?? '';
$douar_filter = $_GET['douar_filter'] ?? '';
$params = [];
$conditions = [];

if (!empty($search)) {
    $searchKey = trim($search);
    $conditions[] = "(s.full_name_ar LIKE ? OR s.subscription_number LIKE ?)";
    $params[] = "%$searchKey%";
    $params[] = "%$searchKey%";
}

if (!empty($douar_filter)) {
    $conditions[] = "s.douar_id = ?";
    $params[] = $douar_filter;
}

$whereClause = "";
if (count($conditions) > 0) {
    $whereClause = "WHERE " . implode(" AND ", $conditions);
}

$query = "
    SELECT s.*, d.name_ar as douar_name 
    FROM subscribers s 
    LEFT JOIN douars d ON s.douar_id = d.id 
    $whereClause
    ORDER BY CAST(s.subscription_number AS UNSIGNED) ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$subscribers = $stmt->fetchAll();



// حساب رقم العقدة التالي تلقائياً
$next_sub_num = 1;
try {
    $stmt_max = $pdo->query("SELECT MAX(CAST(subscription_number AS UNSIGNED)) FROM subscribers");
    $max_sub = $stmt_max->fetchColumn();
    if ($max_sub) {
        $next_sub_num = $max_sub + 1;
    }
} catch (Exception $e) {
    // في حالة حدوث خطأ، نبقي القيمة 1
}
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
    <h2><i class="fas fa-users"></i> لائحة المشتركين</h2>
    <?php if (count($douars) > 0): ?>
        <?php if ($isAdmin): ?>
        <button onclick="document.getElementById('addModal').style.display='block'" class="btn btn-primary" style="width: auto; min-width: 180px;">
            <i class="fas fa-plus"></i> إضافة مشترك
        </button>
        <?php endif; ?>
    <?php else: ?>
    <a href="settings.php" class="btn btn-primary" style="width: auto; background: var(--warning-color); color: #333;">
        <i class="fas fa-exclamation-triangle"></i> يجب إضافة دوار أولاً
    </a>
    <?php endif; ?>
</div>

<?php if (count($douars) == 0): ?>
<div class="alert alert-danger" style="border-right: 5px solid red;">
    <strong>تنبيه هام:</strong> لا يمكن إضافة مشتركين لأن قاعدة البيانات لا تحتوي على أي "دوار".<br>
    المرجو الذهاب إلى <a href="settings.php" style="text-decoration: underline; font-weight: bold;">صفحة الإعدادات</a> لإضافة الدواوير التي تغطيها الجمعية (مثل: دوار المركز، دوار السوق...).
</div>
<?php endif; ?>

<?php 
if (isset($_SESSION['flash_message'])) {
    echo $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
?>

<!-- مربع البحث -->
<div class="card">
    <form method="GET" class="search-form" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <div style="flex-grow: 1; position: relative; min-width: 250px;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
            <input type="text" name="search" placeholder="ابحث باسم المشترك أو رقم العقدة..." class="form-control" value="<?php echo htmlspecialchars($search); ?>" style="padding-right: 35px; width: 100%;">
        </div>
        
        <div style="flex-grow: 1; min-width: 200px;">
            <select name="douar_filter" class="form-control" onchange="this.form.submit()">
                <option value="">-- كل الدواوير --</option>
                <?php foreach ($douars as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo ($douar_filter == $d['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($d['name_ar']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" style="padding: 8px 20px; width: auto; white-space: nowrap;">بحث</button>
            <?php if(!empty($search) || !empty($douar_filter)): ?>
                <a href="subscribers.php" class="btn" style="background: #7f8c8d; color: white; border: none; width: auto; white-space: nowrap; padding: 8px 15px; display: inline-flex; align-items: center; gap: 5px; text-decoration: none; border-radius: 4px; transition: background 0.3s;">
                    <i class="fas fa-times"></i> إلغاء
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- جدول المشتركين -->
<div class="table-responsive">
    <?php if (count($subscribers) > 0): ?>
    <table style="width: 100%; border-collapse: collapse; min-width: 800px;">
        <thead>
            <tr style="background: #f8f9fa; text-align: right; border-bottom: 2px solid #eee;">
                <th style="padding: 12px; text-align: center;">رقم العقدة</th>
                <th style="padding: 12px;">الاسم الكامل</th>
                <th style="padding: 12px;">الدوار</th>
                <th style="padding: 12px; text-align: center;">نوع الاشتراك</th>
                <th style="padding: 12px; text-align: center;">الحالة</th>
                <th style="padding: 12px; text-align: center;">رسوم الربط (العداد)</th>
                <th style="padding: 12px; text-align: center;">إجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subscribers as $sub): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px; font-weight: bold; text-align: center;"><?php echo htmlspecialchars($sub['subscription_number']); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($sub['full_name_ar']); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($sub['douar_name'] ?? 'غير محدد'); ?></td>
                <td style="padding: 12px; text-align: center;">
                    <?php 
                    $cats = ['household' => 'منزلي', 'mosque' => 'مسجد', 'school' => 'مدرسة', 'public' => 'سقاية'];
                    echo $cats[$sub['category']] ?? $sub['category'];
                    ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.8em; 
                        background: <?php echo $sub['status'] == 'active' ? '#d4edda' : '#f8d7da'; ?>; 
                        color: <?php echo $sub['status'] == 'active' ? '#155724' : '#721c24'; ?>;">
                        <?php echo $sub['status'] == 'active' ? 'نشط' : 'متوقف'; ?>
                    </span>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <?php 
                    $fee = isset($sub['installation_fee']) ? floatval($sub['installation_fee']) : 2200;
                    $paid = isset($sub['installation_paid']) ? floatval($sub['installation_paid']) : 0;
                    $remaining = $fee - $paid;
                    $percent = ($fee > 0) ? min(100, ($paid / $fee) * 100) : 0;
                    
                    if ($remaining <= 0) {
                        echo '<div style="background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 20px; font-size: 0.8em; display: inline-flex; align-items: center; gap: 5px; font-weight: bold; width: fit-content; margin: 0 auto;">
                                <i class="fas fa-check-circle"></i> مدفوع
                              </div>';
                    } else {
                        // Progress Bar Container
                        echo '<div style="width: 140px; margin: 0 auto;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.75em; margin-bottom: 4px; color: #555; font-family: monospace; direction: ltr; font-weight: bold;">
                                    <span>'.number_format($paid, 0).'</span>
                                    <span style="color: #999;">/ '.number_format($fee, 0).'</span>
                                </div>
                                <div style="background: #e9ecef; height: 6px; border-radius: 3px; overflow: hidden; mb-2: 5px;">
                                    <div style="background: #3498db; width: '.$percent.'%; height: 100%;"></div>
                                </div>
                            <button onclick="openFeeModal('.$sub['id'].', \''.htmlspecialchars($sub['full_name_ar'] ?? '').'\', '.$remaining.')" 
                                    class="btn btn-sm" 
                                    style="background: white; color: #1a5f7a; border: 1px solid #1a5f7a; padding: 2px 10px; font-size: 0.75em; border-radius: 12px; cursor: pointer; display: flex; align-items: center; gap: 5px; margin-top: 6px; width: 100%; justify-content: center; hover: background: #f0f0f0;">
                                    <i class="fas fa-plus"></i> تسديد جزء
                                </button>
                              </div>';
                    }
                    ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <?php if ($isAdmin): ?>
                    <a href="#" onclick='editSubscriber(<?php echo json_encode($sub); ?>); return false;' style="color: var(--primary-color); margin-left: 10px;"><i class="fas fa-edit"></i></a>
                    <a href="?delete_id=<?php echo $sub['id']; ?>" onclick="return confirm('هل أنت متأكد من حذف هذا المشترك؟');" style="color: var(--danger-color);"><i class="fas fa-trash"></i></a>
                    <?php else: ?>
                    <span style="color: #ccc; font-size: 0.8em;">للقراءة فقط</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align: center; color: var(--text-muted); padding: 20px;">لا يوجد مشتركين حالياً. ابدأ بإضافة واحد جديد.</p>
    <?php endif; ?>
</div>

<!-- نافذة إضافة/تعديل (Modal) -->
<div id="addModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="background: white; width: 90%; max-width: 500px; margin: 50px auto; padding: 25px; border-radius: 12px; position: relative; animation: slideUp 0.3s;">
        <span onclick="closeModal()" style="position: absolute; left: 20px; top: 20px; cursor: pointer; font-size: 1.5rem;">&times;</span>
        <h3 id="modalTitle" style="margin-top: 0; color: var(--primary-dark);">إضافة مشترك جديد</h3>
        
        <form method="POST" id="subForm">
            <input type="hidden" name="subscriber_id" id="subscriber_id">
            
            <div class="form-group">
                <label>الاسم الكامل (بالعربية)</label>
                <input type="text" name="full_name" id="full_name" class="form-control" required>
            </div>
            
            <div style="display: flex; gap: 10px;">
                <div class="form-group" style="flex: 1;">
                    <label>رقم العقدة</label>
                    <input type="text" name="sub_num" id="sub_num" class="form-control" required value="<?php echo $next_sub_num; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>الدوار</label>
                <select name="douar_id" id="douar_id" class="form-control" required>
                    <option value="">اختر الدوار...</option>
                    <?php foreach ($douars as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name'] ?? $d['name_ar'] ?? 'دوار '.$d['id']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>نوع الاشتراك</label>
                <select name="category" id="category" class="form-control">
                    <option value="household">منزلي</option>
                    <option value="mosque">مسجد</option>
                    <option value="school">مدرسة</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>رقم الهاتف</label>
                <input type="text" name="phone" id="phone" class="form-control">
                <input type="hidden" name="cin" id="cin" value="">
            </div>
            
            <div id="fee_fields_container" style="display: flex; gap: 10px; background: #f8fbff; padding: 10px; border-radius: 8px; border: 1px dashed #1a5f7a;">
                <div class="form-group" style="flex: 1;">
                    <label style="color: #1a5f7a;">رسوم الربط (المجموع)</label>
                    <input type="number" name="installation_fee" id="installation_fee" class="form-control" value="2200" step="0.01">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label style="color: #27ae60;">دفعة أولية (اختياري)</label>
                    <input type="number" name="initial_payment" id="initial_payment" class="form-control" value="0" step="0.01">
                </div>
            </div>

            <button type="submit" name="save_subscriber" class="btn btn-primary">حفظ البيانات</button>
        </form>
    </div>
</div>

<!-- نافذة دفع الرسوم (Fee Modal) -->
<div id="feeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="background: white; width: 90%; max-width: 400px; margin: 100px auto; padding: 25px; border-radius: 12px; position: relative; animation: slideUp 0.3s; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
        <span onclick="closeFeeModal()" style="position: absolute; left: 20px; top: 20px; cursor: pointer; font-size: 1.5rem;">&times;</span>
        <h3 style="margin-top: 0; color: #1a5f7a; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;"><i class="fas fa-hand-holding-usd"></i> دفع رسوم الربط</h3>
        
        <form method="POST">
            <input type="hidden" name="subscriber_id" id="fee_subscriber_id">
            <input type="hidden" name="save_fee_payment" value="1">
            
            <div style="margin-bottom: 20px;">
                <label style="color: #666; font-size: 0.9em;">المشترك:</label>
                <div id="fee_subscriber_name" style="font-weight: bold; font-size: 1.1em;"></div>
            </div>
            
            <div style="margin-bottom: 20px; background: #e7f5ff; padding: 10px; border-radius: 6px;">
                <label style="color: #1a5f7a; font-size: 0.9em;">المبلغ المتبقي:</label>
                <div id="fee_remaining_display" style="font-weight: bold; font-size: 1.2em; color: #1a5f7a; direction: ltr;"></div>
            </div>
            
            <div class="form-group">
                <label>مبلغ الدفعة (درهم)</label>
                <input type="number" name="amount" id="fee_amount" class="form-control" step="0.01" required placeholder="0.00">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">تسجيل الدفعة</button>
        </form>
    </div>
</div>

<script>
function editSubscriber(data) {
    document.getElementById('addModal').style.display = 'block';
    
    // Fill data
    document.getElementById('modalTitle').innerText = 'تعديل بيانات المشترك';
    document.getElementById('subscriber_id').value = data.id;
    document.getElementById('full_name').value = data.full_name_ar;
    document.getElementById('sub_num').value = data.subscription_number;
    document.getElementById('douar_id').value = data.douar_id;
    document.getElementById('category').value = data.category;
    document.getElementById('phone').value = data.phone;
    if(document.getElementById('cin')) document.getElementById('cin').value = data.cin;
    
    // Fill and Hide Fees in Edit Mode
    if(document.getElementById('fee_fields_container')) {
        document.getElementById('fee_fields_container').style.display = 'none';
        // Keep the value correct for update
        document.getElementById('installation_fee').value = data.installation_fee || 2200;
    }
}

function closeModal() {
    document.getElementById('addModal').style.display = 'none';
    // Reset form
    document.getElementById('subForm').reset();
    document.getElementById('subscriber_id').value = '';
    document.getElementById('modalTitle').innerText = 'إضافة مشترك جديد';
    
    // Show Fees in Add Mode
    if(document.getElementById('fee_fields_container')) {
        document.getElementById('fee_fields_container').style.display = 'flex';
        document.getElementById('installation_fee').value = 2200;
        document.getElementById('initial_payment').value = 0;
    }
}

function openFeeModal(id, name, remaining) {
    document.getElementById('feeModal').style.display = 'block';
    document.getElementById('fee_subscriber_id').value = id;
    document.getElementById('fee_subscriber_name').innerText = name;
    document.getElementById('fee_remaining_display').innerText = remaining + ' DH';
    document.getElementById('fee_amount').max = remaining;
    document.getElementById('fee_amount').value = '';
    document.getElementById('fee_amount').focus();
}

function closeFeeModal() {
    document.getElementById('feeModal').style.display = 'none';
}
</script>

<?php 
// إغلاق layout
?>
        </main>
    </div>
</body>
</html>

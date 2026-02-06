<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Array for Arabic Months
$arabicMonths = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

// Auto-create table if not exists (Self-healing)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category ENUM('electricity', 'agent', 'material', 'other') NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        month INT NOT NULL,
        year INT NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Ensure 'other' exists in ENUM if table already exists
    $pdo->exec("ALTER TABLE expenses MODIFY COLUMN category ENUM('electricity', 'agent', 'material', 'other') NOT NULL");

    // Create Purchase Orders Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchase_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_ref VARCHAR(50) NOT NULL,
        total_amount DECIMAL(10,2) DEFAULT 0.00,
        items_count INT DEFAULT 0,
        order_type VARCHAR(20) DEFAULT 'material',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Ensure order_type exists
    try {
        $pdo->exec("ALTER TABLE purchase_orders ADD COLUMN order_type VARCHAR(20) DEFAULT 'material'");
    } catch(Exception $e) {}

    // Create Purchase Order Items Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchase_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        unit_price DECIMAL(10,2) DEFAULT 0.00,
        qty INT DEFAULT 1,
        note VARCHAR(255),
        FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Silent error
}

// Handle Expenses Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_expense'])) {
    $category = $_POST['category'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $amount = floatval($_POST['amount']);
    $desc = $_POST['description'] ?? '';

    // Simple validation
    if ($amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO expenses (category, month, year, amount, description) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$category, $month, $year, $amount, $desc])) {
            $_SESSION['flash_message'] = "<div class='alert alert-success'>✅ تم حفظ المصاريف بنجاح.</div>";
        } else {
            $_SESSION['flash_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء الحفظ.</div>";
        }
    } else {
        $_SESSION['flash_message'] = "<div class='alert alert-warning'>⚠️ يجب إدخال مبلغ صحيح.</div>";
    }
    
    // Redirect to prevent form resubmission
    header("Location: tools.php");
    exit;
}

// Handle Expense Deletion
if (isset($_GET['delete_expense_id'])) {
    if (!$isAdmin) {
        $_SESSION['flash_message'] = "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية حذف المصاريف.</div>";
    } else {
        $delId = intval($_GET['delete_expense_id']);
        try {
            $pdo->beginTransaction();
            
            // Get description to find related purchase order
            $stmtDesc = $pdo->prepare("SELECT description FROM expenses WHERE id = ?");
            $stmtDesc->execute([$delId]);
            $description = $stmtDesc->fetchColumn();

            // 1. Delete Expense
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
            $stmt->execute([$delId]);

            // 2. Delete related Purchase Order if exists
            if ($description && preg_match('/رقم\s+([A-Z0-9-]+)/u', $description, $matches)) {
                $orderRef = $matches[1];
                $pdo->prepare("DELETE FROM purchase_orders WHERE order_ref = ?")->execute([$orderRef]);
            }

            $pdo->commit();
            $_SESSION['flash_message'] = "<div class='alert alert-success'>✅ تم حذف العملية والوثائق المرتبطة بها بنجاح.</div>";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء الحذف.</div>";
        }
    }
    header("Location: tools.php");
    exit;
}

// Handle Expense Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_expense_submit'])) {
    if (!$isAdmin) {
        $_SESSION['flash_message'] = "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية تعديل المصاريف.</div>";
    } else {
        $id = intval($_POST['expense_id']);
        $category = $_POST['category'];
        $description = trim($_POST['description']);
        $amount = floatval($_POST['amount']);
        $month = intval($_POST['month']);
        $year = intval($_POST['year']);

        try {
            $pdo->beginTransaction();
            
            // 1. تحديث جدول المصاريف
            $stmt = $pdo->prepare("UPDATE expenses SET category = ?, description = ?, amount = ?, month = ?, year = ? WHERE id = ?");
            $stmt->execute([$category, $description, $amount, $month, $year, $id]);

            // 2. مزامنة المبلغ مع سجل "البونات" (Purchase Orders) إذا كانت هناك مرجعية
            if (preg_match('/رقم\s+([A-Z0-9-]+)/u', $description, $matches)) {
                $orderRef = $matches[1];
                
                // تحديث المبلغ الإجمالي في الطلب
                $stmtPO = $pdo->prepare("UPDATE purchase_orders SET total_amount = ? WHERE order_ref = ?");
                $stmtPO->execute([$amount, $orderRef]);
                
                // تحديث ثمن العناصر لضمان تطابق الطباعة (في حالة وجود عنصر واحد)
                $stmtGetPO = $pdo->prepare("SELECT id FROM purchase_orders WHERE order_ref = ?");
                $stmtGetPO->execute([$orderRef]);
                $poId = $stmtGetPO->fetchColumn();
                
                if ($poId) {
                    $stmtCheckItems = $pdo->prepare("SELECT COUNT(*) FROM purchase_order_items WHERE order_id = ?");
                    $stmtCheckItems->execute([$poId]);
                    if ($stmtCheckItems->fetchColumn() == 1) {
                        $pdo->prepare("UPDATE purchase_order_items SET unit_price = ? WHERE order_id = ?")->execute([$amount, $poId]);
                    }
                }
            }

            $pdo->commit();
            $_SESSION['flash_message'] = "<div class='alert alert-success'>✅ تم تحديث بيانات العملية بنجاح.</div>";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء التحديث: " . $e->getMessage() . "</div>";
        }
    }
    header("Location: tools.php");
    exit;
}

// Handle Purchase Order Deletion
if (isset($_GET['delete_order_id'])) {
    if (!$isAdmin) {
        $_SESSION['flash_message'] = "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية حذف طلبات الشراء.</div>";
    } else {
        $delId = intval($_GET['delete_order_id']);
        try {
            $pdo->beginTransaction();
            
            // الحصول على المرجع قبل الحذف لمزامنته مع المصاريف
            $stmtRef = $pdo->prepare("SELECT order_ref FROM purchase_orders WHERE id = ?");
            $stmtRef->execute([$delId]);
            $orderRef = $stmtRef->fetchColumn();

            // 1. حذف الطلب (سيتم حذف العناصر تلقائياً بفضل cascading)
            $stmt = $pdo->prepare("DELETE FROM purchase_orders WHERE id = ?");
            $stmt->execute([$delId]);

            // 2. حذف العملية المالية المرتبطة في سجل المصاريف
            if ($orderRef) {
                $stmtDelExp = $pdo->prepare("DELETE FROM expenses WHERE description LIKE ?");
                $stmtDelExp->execute(["%رقم $orderRef%"]);
            }

            $pdo->commit();
            $_SESSION['flash_message'] = "<div class='alert alert-success'>✅ تم حذف طلب الشراء والعملية المرتبطة به بنجاح.</div>";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء الحذف.</div>";
        }
    }
    header("Location: tools.php");
    exit;
}

$currentPage = 'tools';
$pageTitle = 'المصاريف والمعدات';
require_once 'includes/header.php';

// Retrieve Flash Message
$message = '';
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// --- HISTORY TAB FILTERING ---
$historyYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$historyMonth = isset($_GET['month']) ? $_GET['month'] : date('n');

$histQuery = "SELECT * FROM expenses WHERE 1=1";
$histParams = [];
if (!empty($historyYear)) {
    $histQuery .= " AND year = ?";
    $histParams[] = $historyYear;
}
if ($historyMonth !== '') {
    $histQuery .= " AND month = ?";
    $histParams[] = $historyMonth;
}
$histQuery .= " ORDER BY created_at DESC LIMIT 50";
$stmtHist = $pdo->prepare($histQuery);
$stmtHist->execute($histParams);
$recentExpenses = $stmtHist->fetchAll();

// Get Recent Purchase Orders
try {
    $recentOrders = $pdo->query("SELECT * FROM purchase_orders WHERE order_type = 'material' ORDER BY created_at DESC LIMIT 10")->fetchAll();
    $recentOtherExpenses = $pdo->query("SELECT * FROM purchase_orders WHERE order_type = 'other' ORDER BY created_at DESC LIMIT 10")->fetchAll();
} catch (Exception $e) {
    $recentOrders = [];
    $recentOtherExpenses = [];
}
?>

<?php
// --- FINANCIAL REPORT LOGIC ---
// --- FINANCIAL REPORT LOGIC ---
$reportYear = isset($_GET['report_year']) ? intval($_GET['report_year']) : date('Y');
$reportMonth = isset($_GET['report_month']) ? intval($_GET['report_month']) : date('n');

// 1. Get Monthly Water Revenue (Invoices) - Grouped by Month
$sqlRevenue = "SELECT mr.month as m, SUM(i.total_amount) as total 
               FROM invoices i
               JOIN meter_readings mr ON i.reading_id = mr.id 
               WHERE mr.year = ? 
               GROUP BY mr.month";
$stmtRev = $pdo->prepare($sqlRevenue);
$stmtRev->execute([$reportYear]);
$revenues = $stmtRev->fetchAll(PDO::FETCH_KEY_PAIR); // [Month => Amount]

// 2. Get Monthly Expenses
$sqlExpenses = "SELECT month, SUM(amount) as total 
                FROM expenses 
                WHERE year = ? 
                GROUP BY month";
$stmtExp = $pdo->prepare($sqlExpenses);
$stmtExp->execute([$reportYear]);
$expensesMap = $stmtExp->fetchAll(PDO::FETCH_KEY_PAIR); // [Month => Amount]

// 3. Merge & Calculate Totals (Annual)
$financialData = [];
$totalAnnualRevenue = 0;
$totalAnnualExpenses = 0;

for ($m = 1; $m <= 12; $m++) {
    $rev = $revenues[$m] ?? 0;
    $exp = $expensesMap[$m] ?? 0;
    $balance = $rev - $exp;
    
    $financialData[$m] = [
        'revenue' => $rev,
        'expense' => $exp,
        'balance' => $balance
    ];
    
    $totalAnnualRevenue += $rev;
    $totalAnnualExpenses += $exp;
}
$netAnnualBalance = $totalAnnualRevenue - $totalAnnualExpenses;

// 4. Calculate Monthly Data (for selected month)
$monthRevenue = $financialData[$reportMonth]['revenue'] ?? 0;
$monthExpenses = $financialData[$reportMonth]['expense'] ?? 0;
$monthBalance = $financialData[$reportMonth]['balance'] ?? 0;
// ------------------------------
?>

<style>
    /* Tabs Styling */
    .nav-pills {
        display: flex;
        gap: 15px;
        margin-bottom: 30px;
        justify-content: center;
        flex-wrap: wrap;
        padding: 5px;
    }
    
    .nav-link {
        padding: 12px 25px;
        border-radius: 50px;
        font-weight: 600;
        color: #666;
        background: white;
        border: 1px solid #eee;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        font-size: 0.95rem;
    }
    
    .nav-link:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        color: var(--primary-color);
    }
    
    .nav-link.active {
        background: linear-gradient(135deg, #1a5f7a, #2980b9);
        color: white;
        border-color: transparent;
        box-shadow: 0 5px 15px rgba(26, 95, 122, 0.3);
    }
    
    .nav-link i {
        font-size: 1.1em;
    }
    
    /* Content Area */
    .tab-section {
        display: none;
        animation: fadeIn 0.4s ease;
    }
    .tab-section.active {
        display: block;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .form-group label {
        font-weight: 600;
        margin-bottom: 8px;
        display: block;
        color: #333;
    }

    .dynamic-row {
        display: grid;
        grid-template-columns: 2fr 2fr 1fr 1fr 50px;
        gap: 10px;
        margin-bottom: 10px;
        align-items: center;
        background: #f9f9f9;
        padding: 10px;
        border-radius: 8px;
    }
    .dynamic-row-other {
        display: grid;
        grid-template-columns: 2.5fr 2.5fr 1.2fr 50px;
        gap: 10px;
        margin-bottom: 10px;
        align-items: center;
        background: #f8f9fa;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #edf2f7;
    }

    @media (max-width: 900px) {
        .dynamic-row {
            grid-template-columns: 1fr 1fr;
        }
    }
    @media (max-width: 600px) {
        .dynamic-row {
            grid-template-columns: 1fr;
        }
    }

</style>

<div class="container-fluid">
    <div class="page-header" style="margin-bottom: 20px;">
        <h2><i class="fas fa-wallet"></i> المصاريف وطلب المعدات</h2>
    </div>

    <?php echo $message; ?>

    <!-- Navigation Tabs -->
    <div class="nav-pills">
        <button class="nav-link active" onclick="switchTab('orders')">
            <i class="fas fa-file-invoice"></i> طلب المعدات (Bon de commande)
        </button>
        <button class="nav-link" onclick="switchTab('other_expenses_tab')">
            <i class="fas fa-receipt"></i> مصاريف أخرى
        </button>
        <button class="nav-link" onclick="switchTab('electricity')">
            <i class="fas fa-bolt"></i> مصاريف الكهرباء
        </button>
        <button class="nav-link" onclick="switchTab('agent')">
            <i class="fas fa-user-tie"></i> مصاريف العون (الأجرة)
        </button>
        <button class="nav-link" onclick="switchTab('history')">
            <i class="fas fa-history"></i> سجل المصاريف
        </button>
        <button class="nav-link" onclick="switchTab('financial')">
            <i class="fas fa-chart-line"></i> التقرير المالي (Bilan)
        </button>
    </div>

    <!-- TAB 1: Order Generation (Materials) -->
    <div id="orders" class="tab-section active">
        <div class="card">
            <h3 style="margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px;">
                <i class="fas fa-shopping-cart" style="color: var(--primary-color);"></i> إنشاء طلب شراء جديد
            </h3>
            
            <form action="print_order.php" method="POST" target="_blank" onsubmit="return validateOrderForm()">
                
                <!-- Date Selection for Order -->
                <div class="row" style="display: flex; gap: 20px; margin-bottom: 20px; background: #f8fbff; padding: 15px; border-radius: 8px; border: 1px solid #e1e8ed;">
                    <div class="col" style="flex: 1;">
                        <label>السنة المالية</label>
                        <select name="order_year" class="form-control">
                            <?php for($y=2026; $y<=2060; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col" style="flex: 1;">
                        <label>شهر الطلب</label>
                        <select name="order_month" class="form-control">
                            <?php foreach($arabicMonths as $k => $v): ?>
                                <option value="<?php echo $k; ?>" <?php echo ($k == date('n')) ? 'selected' : ''; ?>><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div id="materials-container">
                    <!-- Dynamic Rows will appear here -->
                    <div class="dynamic-row">
                        <div>
                            <label>المعدة / المادة</label>
                            <input type="text" name="items[0][name]" class="form-control" placeholder="مثال: أنبوب حجم 25" required>
                        </div>
                        <div>
                            <label>الوصف (اختياري)</label>
                            <input type="text" name="items[0][note]" class="form-control" placeholder="وصف إضافي...">
                        </div>
                        <div>
                            <label>المبلغ (درهم)</label>
                            <input type="number" name="items[0][price]" class="form-control" placeholder="0.00" step="0.01">
                        </div>
                        <div>
                            <label>الكمية</label>
                            <input type="number" name="items[0][qty]" class="form-control" value="1" min="1" required style="text-align: center;">
                        </div>
                        <div style="padding-top: 28px;">
                            <!-- Placeholder for delete button alignment -->
                        </div>
                    </div>
                </div>

                <div style="margin-top: 15px; margin-bottom: 30px; text-align: center;">
                    <button type="button" class="btn" onclick="addMaterialRow()" style="background: white; border: 2px dashed #1a5f7a; color: #1a5f7a; padding: 12px 25px; border-radius: 8px; font-weight: bold; transition: all 0.3s; cursor: pointer; width: 100%; max-width: 400px; display: inline-flex; justify-content: center; align-items: center; gap: 10px;">
                        <i class="fas fa-plus-circle" style="font-size: 1.2em;"></i> إضافة مادة أخرى للقائمة
                    </button>
                    <!-- Hover Effect script is inline for simplicity or handled via CSS below -->
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-weight: bold; font-size: 1.1em; background: linear-gradient(45deg, #1a5f7a, #2980b9); border: none; border-radius: 8px; box-shadow: 0 4px 15px rgba(26, 95, 122, 0.3);">
                    <i class="fas fa-print" style="margin-left: 10px;"></i> طباعة وحفظ الطلب
                </button>
            </form>
        </div>

        <!-- NEW: Recent Orders History -->
        <div class="action-card" style="margin-top: 25px;">
            <h3 style="margin-top: 0; color: #444; font-size: 1.1em; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 15px;">
                <i class="fas fa-history" style="color: #666;"></i> أرشيف طلبات الشراء
            </h3>
            
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 1px solid #ddd;">
                        <th style="padding: 10px; text-align: right; color: #555;">رقم الطلب</th>
                        <th style="padding: 10px; text-align: center; color: #555;">التاريخ</th>
                        <th style="padding: 10px; text-align: center; color: #555;">عدد المواد</th>
                        <th style="padding: 10px; text-align: left; color: #555;">المبلغ الإجمالي</th>
                        <th style="padding: 10px; text-align: center; color: #555;">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recentOrders) > 0): ?>
                        <?php foreach($recentOrders as $order): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 12px; font-weight: bold; color: #1a5f7a;"><?php echo $order['order_ref']; ?></td>
                            <td style="padding: 12px; text-align: center; font-size: 0.9em;"><?php echo date('Y/m/d H:i', strtotime($order['created_at'])); ?></td>
                            <td style="padding: 12px; text-align: center;"><?php echo $order['items_count']; ?></td>
                            <td style="padding: 12px; text-align: left; font-weight: bold; color: #27ae60;"><?php echo number_format($order['total_amount'], 2); ?> dh</td>
                            <td style="padding: 12px; text-align: center;">
                                <a href="print_order.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary" style="padding: 5px 10px; font-size: 0.85rem; border: 1px solid #1a5f7a; color: #1a5f7a; border-radius: 4px; text-decoration: none;">
                                    <i class="fas fa-print"></i> عرض
                                </a>
                                <?php if ($isAdmin): ?>
                                <a href="?delete_order_id=<?php echo $order['id']; ?>" 
                                   onclick="return confirm('هل أنت متأكد من حذف هذا الطلب؟');" 
                                   class="btn btn-sm" style="color: #e74c3c; padding: 5px; margin-right: 5px;">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: #999;">لا توجد طلبات سابقة.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB: Other Expenses (Dynamic like Orders) -->
    <div id="other_expenses_tab" class="tab-section">
        <div class="card">
            <h3 style="margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px;">
                <i class="fas fa-receipt" style="color: #34495e;"></i> تسجيل مصاريف أخرى متنوعة
            </h3>
            
            <form action="print_order.php" method="POST" target="_blank">
                <input type="hidden" name="order_type" value="other">
                
                <!-- Date Selection -->
                <div class="row" style="display: flex; gap: 20px; margin-bottom: 20px; background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div class="col" style="flex: 1;">
                        <label>السنة المالية</label>
                        <select name="order_year" class="form-control">
                            <?php for($y=2026; $y<=2060; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col" style="flex: 1;">
                        <label>الشهر</label>
                        <select name="order_month" class="form-control">
                            <?php foreach($arabicMonths as $k => $v): ?>
                                <option value="<?php echo $k; ?>" <?php echo ($k == date('n')) ? 'selected' : ''; ?>><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="other-items-container">
                    <div class="dynamic-row-other">
                        <div>
                            <label>اسم المصروف / الغرض</label>
                            <input type="text" name="items[0][name]" class="form-control" placeholder="مثال: إصلاح مضخة" required>
                        </div>
                        <div>
                            <label>الوصف / ملاحظات</label>
                            <input type="text" name="items[0][note]" class="form-control" placeholder="تفails إضافية...">
                        </div>
                        <div>
                            <label>المبلغ (درهم)</label>
                            <input type="number" name="items[0][price]" class="form-control" placeholder="0.00" step="0.01" required>
                            <input type="hidden" name="items[0][qty]" value="1">
                        </div>
                        <div style="padding-top: 28px;"></div>
                    </div>
                </div>

                <div style="margin-top: 15px; margin-bottom: 30px; text-align: center;">
                    <button type="button" class="btn" onclick="addOtherRow()" style="background: white; border: 2px dashed #34495e; color: #34495e; padding: 12px 25px; border-radius: 8px; font-weight: bold; cursor: pointer; width: 100%; max-width: 400px; display: inline-flex; justify-content: center; align-items: center; gap: 10px;">
                        <i class="fas fa-plus-circle"></i> إضافة مصروف آخر في نفس العملية
                    </button>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-weight: bold; background: linear-gradient(45deg, #2c3e50, #34495e); border: none; border-radius: 8px;">
                    <i class="fas fa-save" style="margin-left: 10px;"></i> حفظ وطباعة وصل المصاريف
                </button>
            </form>
        </div>

        <!-- History of Other Expenses -->
        <div class="action-card" style="margin-top: 25px;">
            <h3 style="margin-top: 0; color: #444; font-size: 1.1em; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 15px;">
                <i class="fas fa-history"></i> سجل المصاريف الأخرى (Bons de dépenses)
            </h3>
            
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 1px solid #ddd;">
                        <th style="padding: 10px; text-align: right;">الرقم المرجعي</th>
                        <th style="padding: 10px; text-align: center;">التاريخ</th>
                        <th style="padding: 10px; text-align: center;">العناصر</th>
                        <th style="padding: 10px; text-align: left;">المجموع</th>
                        <th style="padding: 10px; text-align: center;">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recentOtherExpenses) > 0): ?>
                        <?php foreach($recentOtherExpenses as $other): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 12px; font-weight: bold; color: #34495e;"><?php echo $other['order_ref']; ?></td>
                            <td style="padding: 12px; text-align: center;"><?php echo date('Y/m/d', strtotime($other['created_at'])); ?></td>
                            <td style="padding: 12px; text-align: center;"><?php echo $other['items_count']; ?></td>
                            <td style="padding: 12px; text-align: left; font-weight: bold; color: #e74c3c;"><?php echo number_format($other['total_amount'], 2); ?> dh</td>
                            <td style="padding: 12px; text-align: center;">
                                <a href="print_order.php?id=<?php echo $other['id']; ?>" target="_blank" class="btn btn-sm" style="border: 1px solid #34495e; color: #34495e; padding: 5px 10px; border-radius: 4px; text-decoration: none;">
                                    <i class="fas fa-print"></i> عرض
                                </a>
                                <?php if ($isAdmin): ?>
                                <a href="?delete_order_id=<?php echo $other['id']; ?>" onclick="return confirm('حذف هذه العملية؟');" style="color: #e74c3c; margin-right: 10px;"><i class="fas fa-trash-alt"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 20px; color: #999;">لا توجد عمليات مسجلة.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: Electricity Expenses -->
    <div id="electricity" class="tab-section">
        <div class="action-card">
            <h3 style="margin-top: 0; color: #f39c12;">
                <i class="fas fa-bolt"></i> تسجيل فاتورة الكهرباء
            </h3>
            <p class="text-muted">تسجيل المبلغ الشهري المؤدى للمكتب الوطني للكهرباء (ONE)</p>
            
            <form method="POST">
                <input type="hidden" name="category" value="electricity">
                <input type="hidden" name="save_expense" value="1">
                
                <div class="row" style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div class="col" style="flex: 1;">
                        <div class="form-group">
                            <label>السنة</label>
                            <select name="year" class="form-control">
                                <?php for($y=2026; $y<=2060; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col" style="flex: 1;">
                        <div class="form-group">
                            <label>الشهر</label>
                            <select name="month" class="form-control">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
                                        <?php echo $m; ?> - <?php echo $arabicMonths[$m]; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 15px;">
                    <label>المبلغ (درهم)</label>
                    <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 20px; background: #f39c12; border-color: #f39c12;">
                    <i class="fas fa-save"></i> حفظ المصاريف
                </button>
            </form>
        </div>
    </div>

    <!-- TAB 3: Agent Expenses -->
    <div id="agent" class="tab-section">
        <div class="action-card">
            <h3 style="margin-top: 0; color: #27ae60;">
                <i class="fas fa-user-tie"></i> أجرة العون (Agent)
            </h3>
            <p class="text-muted">تسجيل المستحقات الشهرية للعون المكلف</p>
            
            <form method="POST">
                <input type="hidden" name="category" value="agent">
                <input type="hidden" name="save_expense" value="1">
                
                <div class="row" style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div class="col" style="flex: 1;">
                        <div class="form-group">
                            <label>السنة</label>
                            <select name="year" class="form-control">
                                <?php for($y=2026; $y<=2060; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col" style="flex: 1;">
                        <div class="form-group">
                            <label>الشهر</label>
                            <select name="month" class="form-control">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
                                        <?php echo $m; ?> - <?php echo $arabicMonths[$m]; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 15px;">
                    <label>المبلغ (درهم)</label>
                    <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="margin-top: 20px; background: #27ae60; border-color: #27ae60;">
                    <i class="fas fa-save"></i> تسجيل العملية
                </button>
            </form>
        </div>
    </div>

    <!-- TAB 4: History -->
    <div id="history" class="tab-section">
        <div class="card">
            <div class="flex-between" style="margin-bottom: 20px;">
                <h3 style="margin: 0;">سجل آخر العمليات المسجلة</h3>
                
                <form action="tools.php" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <select name="year" class="form-control" onchange="this.form.submit()" style="width: auto; padding: 6px 12px; border-radius: 4px; border: 1px solid #ddd;">
                        <?php for($y=2026; $y<=2060; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo ($y == $historyYear) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                    
                    <select name="month" class="form-control" onchange="this.form.submit()" style="width: auto; padding: 6px 12px; border-radius: 4px; border: 1px solid #ddd;">
                        <option value="">-- كل السنة --</option>
                        <?php foreach($arabicMonths as $k => $v): ?>
                            <option value="<?php echo $k; ?>" <?php echo ($historyMonth !== '' && $k == $historyMonth) ? 'selected' : ''; ?>><?php echo $v; ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" formaction="print_expenses.php" formtarget="_blank" class="btn btn-secondary" style="background: #e74c3c; color: white; border: none; padding: 6px 15px; border-radius: 5px; font-size: 0.9em; cursor: pointer;">
                        <i class="fas fa-file-pdf"></i> استخراج
                    </button>
                </form>
            </div>
            
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 2px solid #ddd;">
                        <th style="padding: 10px; text-align: right;">النوع</th>
                        <th style="padding: 10px; text-align: right;">الفترة</th>
                        <th style="padding: 10px; text-align: right;">الوصف</th>
                        <th style="padding: 10px; text-align: left;">المبلغ</th>
                        <th style="padding: 10px; text-align: center;">التاريخ</th>
                        <th style="padding: 10px; text-align: center;">حذف</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($recentExpenses) > 0): ?>
                        <?php foreach($recentExpenses as $exp): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">
                                <?php if($exp['category'] == 'electricity'): ?>
                                    <span style="color: #f39c12; font-weight: bold;"><i class="fas fa-bolt"></i> كهرباء</span>
                                <?php elseif($exp['category'] == 'agent'): ?>
                                    <span style="color: #27ae60; font-weight: bold;"><i class="fas fa-user-tie"></i> عون</span>
                                <?php elseif($exp['category'] == 'material'): ?>
                                    <span style="color: #1a5f7a; font-weight: bold;"><i class="fas fa-shopping-cart"></i> مواد</span>
                                <?php elseif($exp['category'] == 'other'): ?>
                                    <span style="color: #34495e; font-weight: bold;"><i class="fas fa-receipt"></i> أخرى</span>
                                <?php else: ?>
                                    <span style="color: #555;">أخرى</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 10px;"><?php echo $exp['month'] . '/' . $exp['year']; ?></td>
                            <td style="padding: 10px; color: #666; font-size: 0.9em;">
                                <?php echo htmlspecialchars($exp['description'] ?? '-'); ?>
                            </td>
                            <td style="padding: 10px; text-align: left; font-weight: bold;">
                                <?php echo number_format($exp['amount'], 2); ?> dh
                            </td>
                            <td style="padding: 10px; text-align: center; font-size: 0.8em; color: #999;">
                                <?php echo date('Y-m-d', strtotime($exp['created_at'])); ?>
                            </td>
                            <td style="padding: 10px; text-align: center;">
                                <?php if ($isAdmin): ?>
                                <button onclick='openEditExpenseModal(<?php echo json_encode($exp); ?>)' 
                                        style="background: none; border: none; color: #0077b6; cursor: pointer; margin-left: 10px;" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete_expense_id=<?php echo $exp['id']; ?>" 
                                   onclick="return confirm('هل أنت متأكد من حذف هذه العملية؟');" 
                                   style="color: #e74c3c;" title="حذف">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                                <?php else: ?>
                                <span style="color: #ccc;"><i class="fas fa-lock"></i></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 20px;">لا توجد سجلات بعد.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 5: Financial Report -->
    <div id="financial" class="tab-section">
        <div class="card">
            <div class="flex-between" style="margin-bottom: 30px;">
                <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                    <h3 style="margin: 0; color: #1a5f7a;"><i class="fas fa-balance-scale"></i> التقرير المالي للجمعية</h3>
                    <a href="print_financial_report.php?year=<?php echo $reportYear; ?>&month=<?php echo $reportMonth; ?>" target="_blank" class="btn btn-secondary" style="background: #e74c3c; color: white; text-decoration: none; padding: 6px 15px; border-radius: 5px; font-size: 0.9em; display: flex; align-items: center; gap: 5px;">
                        <i class="fas fa-file-pdf"></i> طباعة التقرير
                    </a>
                </div>
                
            <!-- Filter Form -->
            <form method="GET" class="form-inline" style="display: flex; gap: 15px; align-items: center; background: #f8fbff; padding: 10px 15px; border-radius: 8px; border: 1px solid #e1e8ed; margin-bottom: 20px; flex-wrap: wrap;">
                <label style="font-weight: bold; color: #555;">فلترة التقرير:</label>
                
                <div style="display: flex; align-items: center; gap: 5px;">
                    <label>السنة:</label>
                    <select name="report_year" class="form-control form-control-sm" onchange="this.form.submit()" style="width: auto;">
                        <?php for($y=2026; $y<=2060; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo ($reportYear == $y) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div style="display: flex; align-items: center; gap: 5px;">
                    <label>الشهر:</label>
                    <select name="report_month" class="form-control form-control-sm" onchange="this.form.submit()" style="width: auto;">
                        <option value="">-- التقرير السنوي الشامل --</option>
                        <?php foreach($arabicMonths as $k => $v): ?>
                            <option value="<?php echo $k; ?>" <?php echo ($reportMonth == $k) ? 'selected' : ''; ?>><?php echo $v; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
            </div>

            <?php if (!empty($reportMonth)): ?>
            <!-- SECTION 1: MONTHLY REPORT -->
            <h4 style="margin-top: 0; margin-bottom: 15px; color: #1a5f7a; border-right: 4px solid #f39c12; padding-right: 10px;">
                <i class="fas fa-calendar-day"></i> التقرير الشهري (<?php echo $arabicMonths[$reportMonth]; ?>)
            </h4>
            <div class="grid-auto" style="margin-bottom: 40px;">
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: #27ae60; background: #fafffc;">
                        <div class="stat-title">مداخيل الشهر</div>
                        <div class="stat-value" style="color: #27ae60;"><?php echo number_format($monthRevenue, 2); ?> DH</div>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: #c0392b; background: #fffdfd;">
                        <div class="stat-title">مصاريف الشهر</div>
                        <div class="stat-value" style="color: #c0392b;"><?php echo number_format($monthExpenses, 2); ?> DH</div>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: <?php echo ($monthBalance >= 0) ? '#2980b9' : '#c0392b'; ?>;">
                        <div class="stat-title">صافي الشهر</div>
                        <div class="stat-value" style="color: <?php echo ($monthBalance >= 0) ? '#2980b9' : '#c0392b'; ?>;">
                            <?php echo ($monthBalance > 0 ? '+' : '') . number_format($monthBalance, 2); ?> DH
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- SECTION 2: ANNUAL REPORT -->
            <h4 style="margin-bottom: 15px; color: #1a5f7a; border-right: 4px solid #1a5f7a; padding-right: 10px;">
                <i class="fas fa-chart-pie"></i> التقرير السنوي الشامل (<?php echo $reportYear; ?>)
            </h4>
            <!-- Annual Summary Cards -->
            <div class="grid-auto" style="margin-bottom: 30px;">
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: #2ecc71;">
                        <div class="stat-title">مداخيل سنوية (الماء)</div>
                        <div class="stat-value" style="color: #2ecc71;"><?php echo number_format($totalAnnualRevenue, 2); ?> DH</div>
                        <small style="color: #999;">مجموع فواتير السنة</small>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: #e74c3c;">
                        <div class="stat-title">مصاريف سنوية</div>
                        <div class="stat-value" style="color: #e74c3c;"><?php echo number_format($totalAnnualExpenses, 2); ?> DH</div>
                        <small style="color: #999;">كهرباء، عون، تجهيزات...</small>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card" style="border-bottom-color: <?php echo ($netAnnualBalance >= 0) ? '#3498db' : '#e74c3c'; ?>;">
                        <div class="stat-title">الرصيد السنوي الصافي</div>
                        <div class="stat-value" style="color: <?php echo ($netAnnualBalance >= 0) ? '#3498db' : '#c0392b'; ?>;">
                            <?php echo ($netAnnualBalance > 0 ? '+' : '') . number_format($netAnnualBalance, 2); ?> DH
                        </div>
                        <small style="color: #999;">الفرق الصافي</small>
                    </div>
                </div>
            </div>

            <!-- Monthly Breakdown -->
            <h4 style="margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">تفاصيل الميزانية الشهرية</h4>
            <div class="table-responsive">
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <thead>
                    <tr style="background: #f1f2f6; color: #555;">
                        <th style="padding: 12px; text-align: right;">الشهر</th>
                        <th style="padding: 12px; text-align: left;">المداخيل (الماء)</th>
                        <th style="padding: 12px; text-align: left;">المصاريف</th>
                        <th style="padding: 12px; text-align: left;">الرصيد الشهري</th>
                        <th style="padding: 12px; text-align: center;">الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($financialData as $m => $data): ?>
                    <tr style="border-bottom: 1px solid #eee; <?php echo ($m == $reportMonth) ? 'background: #fff8e1;' : ''; ?>">
                        <td style="padding: 12px; font-weight: bold;">
                            <?php echo $m . ' - ' . $arabicMonths[$m]; ?> 
                            <?php if($m == $reportMonth) echo '<i class="fas fa-check-circle" style="color: #f39c12; margin-right: 5px;"></i>'; ?>
                        </td>
                        <td style="padding: 12px; color: #27ae60; direction: ltr; font-family: monospace; font-size: 1.1em;"><?php echo ($data['revenue'] > 0) ? number_format($data['revenue'], 2) : '-'; ?></td>
                        <td style="padding: 12px; color: #c0392b; direction: ltr; font-family: monospace; font-size: 1.1em;"><?php echo ($data['expense'] > 0) ? number_format($data['expense'], 2) : '-'; ?></td>
                        <td style="padding: 12px; direction: ltr; font-weight: bold; color: <?php echo ($data['balance'] >= 0) ? '#2980b9' : '#c0392b'; ?>;">
                            <?php echo number_format($data['balance'], 2); ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <?php if($data['balance'] > 0): ?>
                                <i class="fas fa-arrow-up" style="color: #2ecc71;"></i> فـائض
                            <?php elseif($data['balance'] < 0): ?>
                                <i class="fas fa-arrow-down" style="color: #e74c3c;"></i> عجـز
                            <?php else: ?>
                                <span style="color: #ccc;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>
</div>

<script>
    let itemCounter = 1;
    function addMaterialRow() {
        const container = document.getElementById('materials-container');
        const rowCount = container.children.length;
        
        const newDiv = document.createElement('div');
        newDiv.className = 'dynamic-row';
        newDiv.innerHTML = `
            <div>
                <label>المعدة / المادة</label>
                <input type="text" name="items[${rowCount}][name]" class="form-control" placeholder="اسم المادة" required>
            </div>
            <div>
                <label>الوصف</label>
                <input type="text" name="items[${rowCount}][note]" class="form-control" placeholder="وصف">
            </div>
            <div>
                <label>المبلغ (درهم)</label>
                <input type="number" name="items[${rowCount}][price]" class="form-control" placeholder="0.00" step="0.01">
            </div>
            <div>
                <label>الكمية</label>
                <input type="number" name="items[${rowCount}][qty]" class="form-control" value="1" min="1" required style="text-align: center;">
            </div>
            <div style="padding-top: 28px; text-align: center;">
                <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #e74c3c; cursor: pointer;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newDiv);
    }

    function addOtherRow() {
        const container = document.getElementById('other-items-container');
        const rowCount = container.children.length;
        
        const newDiv = document.createElement('div');
        newDiv.className = 'dynamic-row-other';
        newDiv.innerHTML = `
            <div>
                <label>اسم المصروف / الغرض</label>
                <input type="text" name="items[${rowCount}][name]" class="form-control" placeholder="مثال: إصلاح مضخة" required>
            </div>
            <div>
                <label>الوصف / ملاحظات</label>
                <input type="text" name="items[${rowCount}][note]" class="form-control" placeholder="تفاصيل إضافية...">
            </div>
            <div>
                <label>المبلغ (درهم)</label>
                <input type="number" name="items[${rowCount}][price]" class="form-control" placeholder="0.00" step="0.01" required>
                <input type="hidden" name="items[${rowCount}][qty]" value="1">
            </div>
            <div style="padding-top: 28px; text-align: center;">
                <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #e74c3c; cursor: pointer;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newDiv);
    }

    function removeRow(btn) {
        const row = btn.closest('.dynamic-row') || btn.closest('.dynamic-row-other');
        if (row) row.remove();
    }

    /* Tab Switching Logic */
    function switchTab(tabId) {
        // Hide all sections
        document.querySelectorAll('.tab-section').forEach(el => el.classList.remove('active'));
        // Show target section
        document.getElementById(tabId).classList.add('active');
        
        // Update nav styling
        document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
        // Find the button that triggered this switchTab call
        const clickedButton = event.currentTarget;
        if (clickedButton) {
            clickedButton.classList.add('active');
        } else {
            // Fallback for initial load or if event.currentTarget is not available
            const buttons = document.querySelectorAll('.nav-link');
            buttons.forEach(btn => {
                if(btn.getAttribute('onclick').includes(tabId)) {
                    btn.classList.add('active');
                }
            });
        }
        
        // Save state (optional)
        localStorage.setItem('activeToolTab', tabId);
    }
    
    function validateOrderForm() {
        // Basic validation if needed
        return true;
    }

    // Restore active tab on reload if exists
    document.addEventListener('DOMContentLoaded', () => {
        const savedTab = localStorage.getItem('activeToolTab');
        
        // Use URL parameter if present (from year filter) or saved tab
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('report_year')) {
             // If we just filtered the report, force show the financial tab
             const reportBtn = document.querySelector('button[onclick="switchTab(\'financial\')"]');
             if(reportBtn) reportBtn.click();
        } else if (urlParams.has('year') || urlParams.has('month')) {
             // If we filtered the history, force show the history tab
             const histBtn = document.querySelector('button[onclick="switchTab(\'history\')"]');
             if(histBtn) histBtn.click();
        } else if (savedTab) {
            const btn = document.querySelector(`button[onclick="switchTab('${savedTab}')"]`);
            if (btn) btn.click();
        } else {
            // Default to 'orders' tab if no saved tab and no report_year param
            document.querySelector('button[onclick="switchTab(\'orders\')"]').click();
        }
    });

function openEditExpenseModal(exp) {
    document.getElementById('edit_expense_id').value = exp.id;
    document.getElementById('edit_expense_category').value = exp.category;
    document.getElementById('edit_expense_description').value = exp.description;
    document.getElementById('edit_expense_amount').value = exp.amount;
    document.getElementById('edit_expense_month').value = exp.month;
    document.getElementById('edit_expense_year').value = exp.year;
    document.getElementById('expenseEditModal').style.display = 'flex';
}

function closeExpenseEditModal() {
    document.getElementById('expenseEditModal').style.display = 'none';
}
</script>

<!-- Modal for Editing Expense -->
<div id="expenseEditModal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10001; align-items: center; justify-content: center;">
    <div class="card" style="width: 90%; max-width: 450px; padding: 25px; border-radius: 12px; position: relative; background: white;">
        <h3 style="margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px;">تعديل العملية</h3>
        <button onclick="closeExpenseEditModal()" style="position: absolute; top: 15px; left: 15px; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        
        <form method="POST">
            <input type="hidden" name="expense_id" id="edit_expense_id">
            <div class="form-group">
                <label>نوع العملية</label>
                <select name="category" id="edit_expense_category" class="form-control" required>
                    <option value="electricity">كهرباء</option>
                    <option value="agent">عون (أجرة)</option>
                    <option value="materials">تجهيزات ومعدات</option>
                    <option value="other">أخرى</option>
                </select>
            </div>
            <div class="form-group">
                <label>الوصف</label>
                <input type="text" name="description" id="edit_expense_description" class="form-control">
            </div>
            <div class="form-group">
                <label>المبلغ (درهم)</label>
                <input type="number" step="0.01" name="amount" id="edit_expense_amount" class="form-control" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label>الشهر</label>
                    <select name="month" id="edit_expense_month" class="form-control">
                        <?php for($m=1; $m<=12; $m++): ?>
                            <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>السنة</label>
                    <select name="year" id="edit_expense_year" class="form-control" required>
                        <?php for($y=2026; $y<=2060; $y++): ?>
                            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="edit_expense_submit" class="btn btn-primary" style="margin-top: 10px;">حفظ التعديلات</button>
        </form>
    </div>
</div>

<?php 
// End of file
?>
        </main>
    </div>
</body>
</html>

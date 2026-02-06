<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// جلب الرسوم الثابتة من الإعدادات
$settings = $pdo->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$FIXED_FEE = isset($settings['fixed_fee']) ? floatval($settings['fixed_fee']) : 10.00;

$message = '';
if (isset($_SESSION['invoice_flash'])) {
    $message = $_SESSION['invoice_flash'];
    unset($_SESSION['invoice_flash']);
}

// 1. معالجة توليد الفواتير
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_invoices'])) {
    try {
        // البحث عن القراءات التي ليس لها فاتورة بعد
        $sql = "
            SELECT r.*, s.id as sub_id 
            FROM meter_readings r
            JOIN subscribers s ON r.subscriber_id = s.id
            WHERE r.id NOT IN (SELECT reading_id FROM invoices)
        ";
        $pendingReadings = $pdo->query($sql)->fetchAll();

        if (count($pendingReadings) > 0) {
            $pdo->beginTransaction();
            $count = 0;
            
            foreach ($pendingReadings as $reading) {
                // التحقق أولاً: هل توجد فاتورة لهذه القراءة بالفعل؟ (لتفادي التكرار)
                $checkStmt = $pdo->prepare("SELECT id FROM invoices WHERE reading_id = ?");
                $checkStmt->execute([$reading['id']]);
                if ($checkStmt->rowCount() > 0) {
                    continue; // تخطي إذا كانت موجودة
                }

                $consumption = $reading['consumption'];
                
                // Nouvelle règle de calcul STRICTEMENT respectée
                if ($consumption == 0) {
                    $applied_fixed_fee = 30.00;
                    $amount = 0.00;
                } else {
                    $applied_fixed_fee = 15.00; // Taxe fixe +15 dh
                    $amount = 0.00;
                    $remaining = $consumption;

                    // Tranche 1: 1T -> 5T : 7 dh / T
                    $t1 = min($remaining, 5);
                    $amount += $t1 * 7;
                    $remaining -= $t1;

                    if ($remaining > 0) {
                        // Tranche 2: 6T -> 9T : 10 dh / T (soit 4 tonnes dans cette tranche)
                        $t2 = min($remaining, 4);
                        $amount += $t2 * 10;
                        $remaining -= $t2;
                    }

                    if ($remaining > 0) {
                        // Tranche 3: 10T : 20 dh / T (1 seule tonne: la 10ème)
                        $t3 = min($remaining, 1);
                        $amount += $t3 * 20;
                        $remaining -= $t3;
                    }

                    if ($remaining > 0) {
                        // Tranche 4: 11T -> 15T : 50 dh / T (soit 5 tonnes)
                        $t4 = min($remaining, 5);
                        $amount += $t4 * 50;
                        $remaining -= $t4;
                    }

                    if ($remaining > 0) {
                        // Tranche 5: 16T -> 20T : 100 dh / T (soit 5 tonnes)
                        $t5 = min($remaining, 5);
                        $amount += $t5 * 100;
                        $remaining -= $t5;
                    }

                    if ($remaining > 0) {
                        // Tranche 6: au-delà de 20T : 200 dh / T
                        $amount += $remaining * 200;
                    }
                }

                $total = $amount + $applied_fixed_fee;
                
                // رقم الفاتورة: السنة-الشهر-رقم_المشترك
                $invoiceNum = sprintf("INV-%d-%02d-%04d", $reading['year'], $reading['month'], $reading['subscriber_id']);
                
                // التحقق من رقم الفاتورة أيضاً
                $checkNum = $pdo->prepare("SELECT id FROM invoices WHERE invoice_number = ?");
                $checkNum->execute([$invoiceNum]);
                if ($checkNum->rowCount() > 0) {
                     $invoiceNum .= '-' . rand(10,99);
                }

                // إنشاء الفاتورة
                $stmt = $pdo->prepare("INSERT INTO invoices 
                    (invoice_number, subscriber_id, reading_id, consumption_amount, fixed_fee, total_amount, status, issue_date, due_date)
                    VALUES (?, ?, ?, ?, ?, ?, 'unpaid', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY))");
                
                $stmt->execute([
                    $invoiceNum,
                    $reading['subscriber_id'],
                    $reading['id'],
                    $amount,
                    $applied_fixed_fee,
                    $total
                ]);
                $count++;
            }
            
            $pdo->commit();
            $_SESSION['invoice_flash'] = "<div class='alert alert-success'>✅ تم إصدار $count فاتورة جديدة بنجاح.</div>";
        } else {
            $_SESSION['invoice_flash'] = "<div class='alert alert-info'>لا توجد قراءات جديدة لإصدار فواتير لها (تأكد من تسجيل العدادات أولاً).</div>";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['invoice_flash'] = "<div class='alert alert-danger'>خطأ: " . $e->getMessage() . "</div>";
    }
    header("Location: invoices.php");
    exit;
}

$currentPage = 'invoices';
$pageTitle = 'إدارة الفواتير';
require_once 'includes/header.php';


// 2. فلتر البحث
$filterStatus = $_GET['status'] ?? '';
$whereClause = "";
if ($filterStatus) {
    $whereClause = "WHERE i.status = '$filterStatus'";
}

// 3. جلب الفواتير
$query = "
    SELECT i.*, s.full_name_ar, s.subscription_number, d.name_ar as douar_name, m.month, m.year, m.consumption
    FROM invoices i
    JOIN subscribers s ON i.subscriber_id = s.id
    LEFT JOIN douars d ON s.douar_id = d.id
    JOIN meter_readings m ON i.reading_id = m.id
    $whereClause
    ORDER BY i.created_at DESC
    LIMIT 100
";
$invoices = $pdo->query($query)->fetchAll();

// حساب عدد القراءات المعلقة (لتنبيه المستخدم)
$pendingCount = $pdo->query("SELECT COUNT(*) FROM meter_readings WHERE id NOT IN (SELECT reading_id FROM invoices)")->fetchColumn();
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2><i class="fas fa-file-invoice-dollar"></i> الفواتير الشهرية</h2>
    
    <div style="display: flex; gap: 10px; align-items: center;">
        <a href="invoice_reports.php" class="btn btn-info" style="color: white; background-color: #17a2b8; padding: 8px 15px; border-radius: 5px; text-decoration: none;">
            <i class="fas fa-chart-pie"></i> التقارير السنوية والشهرية
        </a>

        <!-- زر التوليد يظهر فقط إذا كانت هناك قراءات معلقة -->
        <?php if ($pendingCount > 0): ?>
        <form method="POST" onsubmit="return confirm('هل أنت متأكد من إصدار فواتير للقراءات الجديدة المسجلة؟');" style="margin: 0;">
            <button type="submit" name="generate_invoices" class="btn btn-primary" style="background: var(--warning-color); color: #333;">
                <i class="fas fa-magic"></i> إصدار فواتير جديدة (<?php echo $pendingCount; ?>)
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php echo $message; ?>

<!-- فلتر الحالة -->
<div style="display: flex; justify-content: center; margin-bottom: 20px;">
    <div class="filter-container">
        <a href="invoices.php" class="filter-btn <?php echo ($filterStatus == '') ? 'active' : ''; ?>">
            <i class="fas fa-list"></i> الكل
        </a>
        <a href="invoices.php?status=unpaid" class="filter-btn <?php echo ($filterStatus == 'unpaid') ? 'active' : ''; ?>" data-filter="unpaid">
            <i class="fas fa-times-circle"></i> غير مدفوعة
        </a>
        <a href="invoices.php?status=paid" class="filter-btn <?php echo ($filterStatus == 'paid') ? 'active' : ''; ?>" data-filter="paid">
            <i class="fas fa-check-circle"></i> مدفوعة
        </a>
    </div>
</div>

<!-- جدول الفواتير -->
<div class="card" style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); overflow-x: auto;">
    <?php if (count($invoices) > 0): ?>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #f8f9fa; border-bottom: 2px solid #ddd;">
                <th style="padding: 12px; text-align: right;">رقم الفاتورة</th>
                <th style="padding: 12px; text-align: right;">المشترك</th>
                <th style="padding: 12px; text-align: right;">الشهر/السنة</th>
                <th style="padding: 12px; text-align: center;">الاستهلاك</th>
                <th style="padding: 12px; text-align: right;">المبلغ الإجمالي</th>
                <th style="padding: 12px; text-align: center;">الحالة</th>
                <th style="padding: 12px; text-align: center;">إجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $inv): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px; font-weight: bold; color: var(--primary-color);">
                    <?php echo htmlspecialchars($inv['invoice_number']); ?>
                </td>
                <td style="padding: 12px;">
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($inv['full_name_ar']); ?></div>
                    <small style="color: #999;"><?php echo $inv['subscription_number']; ?> - <?php echo htmlspecialchars($inv['douar_name'] ?? 'غير محدد'); ?></small>
                </td>
                <td style="padding: 12px;">
                    <?php echo $inv['month'] . ' / ' . $inv['year']; ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <span style="background: #eef; padding: 2px 8px; border-radius: 4px;">
                        <?php echo $inv['consumption']; ?> m³
                    </span>
                </td>
                <td style="padding: 12px; font-weight: bold; font-size: 1.1em;">
                    <?php echo number_format($inv['total_amount'], 2); ?> DH
                </td>
                <td style="padding: 12px; text-align: center;">
                    <?php if ($inv['status'] == 'paid'): ?>
                        <span style="color: green; background: #d4edda; padding: 4px 10px; border-radius: 20px; font-size: 0.85em;">
                            <i class="fas fa-check"></i> مدفوعة
                        </span>
                    <?php else: ?>
                        <span style="color: red; background: #f8d7da; padding: 4px 10px; border-radius: 20px; font-size: 0.85em;">
                            <i class="fas fa-times"></i> غير مدفوعة
                        </span>
                    <?php endif; ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <?php if ($inv['status'] == 'unpaid'): ?>
                        <a href="payments.php?invoice_id=<?php echo $inv['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8em;">
                            <i class="fas fa-money-bill"></i> استخلاص
                        </a>
                    <?php else: ?>
                        <a href="print_invoice.php?id=<?php echo $inv['id']; ?>" target="_blank" class="btn" style="background: #17a2b8; color: white; padding: 5px 10px; font-size: 0.8em;">
                            <i class="fas fa-print"></i> طباعة
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align: center; color: #777; padding: 20px;">
            لا توجد فواتير لعرضها. 
            <?php if ($pendingCount > 0) echo "اضغط على زر 'إصدار فواتير جديدة' في الأعلى."; ?>
        </p>
    <?php endif; ?>
</div>

<?php 
// إغلاق layout
?>
        </main>
    </div>
</body>
</html>

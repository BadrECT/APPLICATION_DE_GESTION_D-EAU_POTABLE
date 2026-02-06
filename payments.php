<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
if (isset($_SESSION['payment_flash'])) {
    $message = $_SESSION['payment_flash'];
    unset($_SESSION['payment_flash']);
}

// 1. معالجة عملية الدفع
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_invoice'])) {
    try {
        $invoiceId = $_POST['invoice_id'];
        $amount = $_POST['amount'];
        $searchQuery = $_GET['search'] ?? '';
        
        $pdo->beginTransaction();
        
        // تحديث حالة الفاتورة
        $stmt = $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE id = ?");
        $stmt->execute([$invoiceId]);
        
        // تسجيل عملية الدفع
        $stmt = $pdo->prepare("INSERT INTO payments (invoice_id, amount_paid, payment_date, collected_by) VALUES (?, ?, NOW(), ?)");
        $stmt->execute([$invoiceId, $amount, $_SESSION['user_id'] ?? 1]);
        
        $pdo->commit();
        $_SESSION['payment_flash'] = "<div class='alert alert-success'>✅ تم استخلاص الفاتورة بنجاح.</div>";
        header("Location: payments.php" . ($searchQuery ? "?search=".urlencode($searchQuery) : ""));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['payment_flash'] = "<div class='alert alert-danger'>خطأ: " . $e->getMessage() . "</div>";
        header("Location: payments.php" . ($searchQuery ? "?search=".urlencode($searchQuery) : ""));
        exit;
    }
}

$currentPage = 'payments';
$pageTitle = 'الصندوق والأداءات';
require_once 'includes/header.php';


// 2. البحث عن مشترك
$search = $_GET['search'] ?? '';
$unpaidInvoices = [];
$subscriberInfo = null;

if ($search) {
    // جلب معلومات المشترك
    $stmt = $pdo->prepare("
        SELECT s.*, d.name_ar as douar_name 
        FROM subscribers s
        LEFT JOIN douars d ON s.douar_id = d.id
        WHERE s.subscription_number = ? OR s.full_name_ar LIKE ? OR s.cin = ?
    ");
    $stmt->execute([$search, "%$search%", $search]);
    $subscriberInfo = $stmt->fetch();

    if ($subscriberInfo) {
        // جلب الفواتير غير المدفوعة لهذا المشترك
        $stmt = $pdo->prepare("
            SELECT i.*, m.month, m.year, m.consumption 
            FROM invoices i
            JOIN meter_readings m ON i.reading_id = m.id
            WHERE i.subscriber_id = ? AND i.status = 'unpaid'
            ORDER BY i.issue_date ASC
        ");
        $stmt->execute([$subscriberInfo['id']]);
        $unpaidInvoices = $stmt->fetchAll();
    }
}

// إذا تم تحويلنا من صفحة الفواتير مع ID محدد للفاتورة
if (isset($_GET['invoice_id']) && empty($search)) {
    // سنقوم بجلب رقم المشترك تلقائياً للبحث عنه
    $invId = $_GET['invoice_id'];
    $subId = $pdo->query("SELECT subscriber_id FROM invoices WHERE id = $invId")->fetchColumn();
    $subNum = $pdo->query("SELECT subscription_number FROM subscribers WHERE id = $subId")->fetchColumn();
    if ($subNum) {
        // إعادة توجيه للبحث عنه
        echo "<script>window.location.href='payments.php?search=$subNum';</script>";
        exit;
    }
}

// 3. جلب آخر المدفوعات (لليوم)
$recentPayments = $pdo->query("
    SELECT p.*, i.invoice_number, s.full_name_ar 
    FROM payments p
    JOIN invoices i ON p.invoice_id = i.id
    JOIN subscribers s ON i.subscriber_id = s.id
    ORDER BY p.payment_date DESC LIMIT 10
")->fetchAll();
?>

<div class="page-header">
    <h2><i class="fas fa-cash-register"></i> استخلاص الفواتير</h2>
</div>

<?php echo $message; ?>

<!-- صندوق البحث -->
<div class="card" style="background: white; padding: 25px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); margin-bottom: 25px;">
    <form method="GET" action="" style="display: flex; gap: 10px;">
        <input type="text" name="search" class="form-control" placeholder="بحث برقم العقدة، الاسم، أو البطاقة الوطنية..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1;" required>
        <button type="submit" class="btn btn-primary" style="width: auto; padding: 0 40px;"><i class="fas fa-search"></i> بحث</button>
    </form>
</div>

<div class="payment-grid">
    
    <!-- القسم الأيمن: نتائج البحث والدفع -->
    <div>
        <?php if ($search && $subscriberInfo): ?>
            <!-- معلومات المشترك -->
            <div class="card" style="background: #f0f7ff; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #cce5ff;">
                <h3 style="margin: 0 0 10px; color: var(--primary-dark);">
                    <?php echo htmlspecialchars($subscriberInfo['full_name_ar']); ?>
                </h3>
                <p style="margin: 0; color: #555;">
                    <strong>رقم العقدة:</strong> <?php echo $subscriberInfo['subscription_number']; ?> | 
                    <strong>الدوار:</strong> <?php echo htmlspecialchars($subscriberInfo['douar_name']); ?>
                </p>
            </div>

            <!-- جدول الفواتير المستحقة -->
            <?php if (count($unpaidInvoices) > 0): ?>
                <h4 style="margin-bottom: 15px; color: var(--danger-color);">🔴 فواتير بانتظار الأداء</h4>
                <?php foreach ($unpaidInvoices as $inv): ?>
                <div class="card" style="background: white; padding: 15px; border-radius: 8px; box-shadow: var(--shadow-sm); margin-bottom: 15px; border-right: 5px solid var(--danger-color); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>شهر: <?php echo $inv['month'] . '/' . $inv['year']; ?></strong>
                        <div style="color: #666; font-size: 0.9em;">استهلاك: <?php echo $inv['consumption']; ?> m³</div>
                        <div style="font-size: 0.8em; color: #999;"><?php echo $inv['invoice_number']; ?></div>
                    </div>
                    <div style="text-align: left;">
                        <span style="display: block; font-size: 1.2em; font-weight: bold; color: var(--primary-dark); margin-bottom: 5px;">
                            <?php echo number_format($inv['total_amount'], 2); ?> DH
                        </span>
                        <form method="POST" onsubmit="return confirm('تأكيد استخلاص المبلغ؟');">
                            <input type="hidden" name="invoice_id" value="<?php echo $inv['id']; ?>">
                            <input type="hidden" name="amount" value="<?php echo $inv['total_amount']; ?>">
                            <button type="submit" name="pay_invoice" class="btn btn-primary" style="width: auto; padding: 5px 15px; font-size: 0.9em;">
                                <i class="fas fa-hand-holding-usd"></i> استخلاص
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-success">✨ هذا المشترك ليس عليه أي مستحقات.</div>
            <?php endif; ?>

        <?php elseif ($search): ?>
            <div class="alert alert-danger">لم يتم العثور على أي مشترك بهذا الاسم أو الرقم.</div>
        <?php endif; ?>
    </div>

    <!-- القسم الأيسر: آخر المقبوضات -->
    <div>
        <div class="card" style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
            <h4 style="margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                <i class="fas fa-history"></i> آخر العمليات
            </h4>
            <div style="max-height: 400px; overflow-y: auto;">
                <?php if (count($recentPayments) > 0): ?>
                    <?php foreach ($recentPayments as $pay): ?>
                    <div style="padding: 10px 0; border-bottom: 1px solid #f5f5f5; font-size: 0.9rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="font-weight: bold;"><?php echo htmlspecialchars($pay['full_name_ar']); ?></span>
                            <span style="color: green; font-weight: bold;"><?php echo number_format($pay['amount_paid'], 2); ?> DH</span>
                        </div>
                        <div style="color: #999; font-size: 0.8em; margin-top: 3px;">
                            <?php echo date('H:i d/m', strtotime($pay['payment_date'])); ?> 
                            (<?php echo $pay['invoice_number']; ?>)
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; margin-top: 20px;">لا توجد عمليات اليوم.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php 
// إغلاق layout
?>
        </main>
    </div>
</body>
</html>

<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = 'الصفحة قيد التطوير';
require_once 'includes/header.php';
?>

<div style="text-align: center; padding: 50px; background: white; border-radius: 12px; box-shadow: var(--shadow-md);">
    <i class="fas fa-hard-hat fa-3x" style="color: var(--warning-color); margin-bottom: 20px;"></i>
    <h2 style="color: var(--primary-dark);">هذه الوحدة قيد التطوير</h2>
    <p style="color: var(--text-muted); font-size: 1.1rem; margin-bottom: 30px;">
        نحن نعمل حالياً على بناء وتجهيز وحدة 
        <strong>
        <?php 
            $names = [
                'readings' => 'تسجيل العدادات',
                'invoices' => 'إدارة الفواتير',
                'payments' => 'الصندوق والأداءات',
                'users' => 'إدارة المستخدمين',
                'settings' => 'إعدادات النظام'
            ];
            echo $names[$currentPage] ?? 'النظام';
        ?>
        </strong>.
    </p>
    <a href="dashboard.php" class="btn btn-primary" style="display: inline-block; width: auto; padding: 10px 30px;">
        العودة للرئيسية
    </a>
</div>

<?php 
// إغلاق الـ main والـ container
?>
        </main>
    </div>
</body>
</html>

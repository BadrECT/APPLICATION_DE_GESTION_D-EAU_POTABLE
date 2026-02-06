<?php
require_once 'config/db.php';
session_start();

// التحقق من الصلاحيات
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? 0;

try {
    // جلب بيانات الفاتورة
    $stmt = $pdo->prepare("
        SELECT i.*, s.full_name_ar, s.subscription_number, s.address, d.name_ar as douar,
               m.previous_reading, m.current_reading, m.consumption, m.year, m.month
        FROM invoices i
        JOIN subscribers s ON i.subscriber_id = s.id
        LEFT JOIN douars d ON s.douar_id = d.id
        JOIN meter_readings m ON i.reading_id = m.id
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    $inv = $stmt->fetch();

    if (!$inv) {
        die("الفاتورة غير موجودة.");
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة رقم <?php echo $inv['invoice_number']; ?></title>
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #eee; font-family: 'Cairo', sans-serif; }
        .invoice-box {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            font-size: 16px;
            line-height: 24px;
            background: white;
            color: #555;
        }
        
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #eee;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        
        .header-logo img { width: 80px; }
        .header-info { text-align: left; }
        
        .client-info {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
        }
        
        .invoice-details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .invoice-details-table th, .invoice-details-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: right;
        }
        
        .invoice-details-table th { background: #f4f4f4; }
        
        .totals {
            text-align: left;
            margin-top: 20px;
        }
        
        .total-row {
            font-size: 1.2em;
            font-weight: bold;
            color: var(--primary-dark);
        }
        
        .status-stamp {
            position: absolute;
            top: 200px;
            left: 50px;
            border: 3px solid green;
            color: green;
            padding: 10px 20px;
            font-size: 2rem;
            font-weight: bold;
            border-radius: 10px;
            transform: rotate(-20deg);
            opacity: 0.8;
        }

        .print-btn {
            text-align: center;
            margin-top: 20px;
        }

        @media print {
            body { background: white; }
            .invoice-box { border: none; box-shadow: none; margin: 0; padding: 0; }
            .print-btn { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="invoice-box">
        <!-- Stamp if paid -->
        <?php if ($inv['status'] == 'paid'): ?>
        <div class="status-stamp">خالصة</div>
        <?php endif; ?>

        <div class="header-section">
            <div style="text-align: right;">
                <h2 style="margin:0; color: var(--primary-dark);">جمعية إمي أوڭوك</h2>
                <p style="margin:5px 0;">نظام تسيير الماء الصالح للشرب</p>
            </div>
            <div class="header-logo">
                <img src="assets/images/logo.png" alt="Logo">
            </div>
            <div class="header-info">
                <strong>رقم الفاتورة:</strong> <?php echo $inv['invoice_number']; ?><br>
                <strong>التاريخ:</strong> <?php echo $inv['issue_date']; ?><br>
                <strong>الفترة:</strong> <?php echo $inv['month'] . '/' . $inv['year']; ?>
            </div>
        </div>

        <div class="client-info">
            <div>
                <strong>المشترك:</strong> <?php echo htmlspecialchars($inv['full_name_ar']); ?><br>
                <strong>الدوار:</strong> <?php echo htmlspecialchars($inv['douar'] ?? 'غير محدد'); ?>
            </div>
            <div style="text-align: left;">
                <strong>رقم العقدة:</strong> <?php echo $inv['subscription_number']; ?><br>
            </div>
        </div>

        <table class="invoice-details-table">
            <thead>
                <tr>
                    <th>البيان</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>القراءة الحالية</td>
                    <td><?php echo $inv['current_reading']; ?></td>
                </tr>
                <tr>
                    <td style="background: #eef;"><strong>الاستهلاك (طن)</strong></td>
                    <td style="background: #eef;"><strong><?php echo $inv['consumption']; ?> m³</strong></td>
                </tr>
            </tbody>
        </table>
        
        <table class="invoice-details-table" style="width: 50%; margin-right: auto;">
            <tr>
                <td>قيمة الاستهلاك</td>
                <td><?php echo number_format($inv['consumption_amount'], 2); ?> DH</td>
            </tr>
            <tr>
                <td>الواجب الثابت</td>
                <td><?php echo number_format($inv['fixed_fee'], 2); ?> DH</td>
            </tr>
            <tr style="background: #333; color: white;">
                <td><strong>المبلغ الإجمالي للدفع</strong></td>
                <td><strong><?php echo number_format($inv['total_amount'], 2); ?> DH</strong></td>
            </tr>
        </table>
        
        <div style="margin-top: 50px; display: flex; justify-content: space-between;">
            <div>
                <strong>توقيع المستلم:</strong>
                <br><br><br>
                .........................
            </div>
            <div>
                <strong>توقيع أمين المال/الرئيس:</strong>
                <br><br><br>
                .........................
            </div>
        </div>
        
        <div style="margin-top: 40px; font-size: 0.8em; text-align: center; border-top: 1px solid #ddd; padding-top: 10px;">
            شكراً لالتزامكم بأداء مستحقات الماء في وقتها.
        </div>
    </div>

    <div class="print-btn" style="display: flex; flex-direction: column; align-items: center; gap: 15px; margin-bottom: 30px;">
        <button onclick="window.print()" class="btn btn-primary" style="width: auto; min-width: 200px; padding: 12px 30px; font-size: 1.2em;">
            <i class="fas fa-print"></i> طباعة الفاتورة
        </button>
        <a href="invoices.php" class="btn" style="background: #555; color: white; width: auto; min-width: 200px; padding: 12px 30px; font-size: 1.1em; text-decoration: none; border-radius: 8px; text-align: center;">
            <i class="fas fa-arrow-right"></i> رجوع للقائمة
        </a>
    </div>

</body>
</html>

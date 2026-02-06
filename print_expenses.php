<?php
require_once 'config/db.php';

// Fetch all expenses or filter by year/month
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) && !empty($_GET['month']) ? intval($_GET['month']) : null;

$sql = "SELECT * FROM expenses WHERE year = ?";
$params = [$year];

$monthNames = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

if ($month) {
    $sql .= " AND month = ?";
    $params[] = $month;
    $periodTitle = "شهر " . ($monthNames[$month] ?? $month) . " " . $year;
} else {
    $periodTitle = "سنة " . $year;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalElectricity = 0;
$totalAgent = 0;
$totalMaterial = 0;
$totalOther = 0;

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل المصاريف</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap');
        
        @page {
            size: A4;
            margin: 0;
        }

        body { 
            font-family: 'Tajawal', sans-serif; 
            background: #e0e0e0; 
            margin: 0; 
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        
        .report-container { 
            background: white; 
            width: 210mm; 
            min-height: 297mm;
            margin: 20px auto; 
            padding: 15mm; 
            box-sizing: border-box; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* Decorative Header Line */
        .header-line {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 8px;
            background: #1a5f7a;
        }
        
        /* Header Section */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            margin-top: 20px;
            margin-bottom: 40px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
        }

        .logo-box img { 
            width: 90px; 
            height: auto; 
        }

        .association-info {
            text-align: center;
        }
        .association-info h2 { 
            margin: 0 0 5px; 
            color: #1a5f7a; 
            font-size: 1.6rem;
        }
        .association-info p { 
            margin: 2px 0; 
            color: #666;
            font-size: 0.85rem;
        }

        .report-meta {
            text-align: left;
            font-size: 0.9rem;
            color: #555;
            background: #f9f9f9;
            padding: 10px 15px;
            border-radius: 6px;
            border-right: 3px solid #1a5f7a;
        }

        .title { text-align: center; margin-bottom: 30px; }
        .title h1 { 
            margin: 0; 
            color: #333; 
            font-size: 1.8rem;
            display: inline-block;
            border-bottom: 3px solid #f39c12;
            padding-bottom: 5px;
        }
        
        /* Table Styling */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 40px;
            font-size: 0.95rem;
        }
        
        th { 
            background-color: #1a5f7a; 
            color: white;
            padding: 12px 10px;
            text-align: center;
            font-weight: 600;
        }
        
        td { 
            padding: 12px 10px; 
            text-align: center; 
            border-bottom: 1px solid #eee;
            color: #333;
        }

        tr:nth-child(even) { background-color: #f8fbff; }
        
        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85em;
            font-weight: bold;
            display: inline-block;
            min-width: 80px;
        }
        .badge-elec { background: #fdf2e9; color: #d35400; border: 1px solid #fadbd8; }
        .badge-agent { background: #e9f7ef; color: #27ae60; border: 1px solid #abebc6; }
        .badge-mat { background: #eaf2f8; color: #1a5f7a; border: 1px solid #aed6f1; }
        .badge-other { background: #f4f6f7; color: #7f8c8d; border: 1px solid #dadfe3; }

        /* Summary Section */
        .summary-container {
            margin-top: auto;
            page-break-inside: avoid;
        }

        .summary-grid {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 25px;
            border-top: 2px solid #eee;
            padding-top: 20px;
        }

        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-size: 0.95rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        }
        
        .grand-total-box {
            background: #2c3e50;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 60%;
            margin: 0 auto;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .grand-total-label { font-size: 1.1rem; }
        .grand-total-value { font-size: 1.4rem; font-weight: bold; color: #f1c40f; direction: ltr; }

        .footer {
            margin-top: 40px;
            text-align: center;
            color: #999;
            font-size: 0.8rem;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }

        @media print {
            body { background: white; }
            .report-container { 
                width: 100%; 
                margin: 0; 
                box-shadow: none; 
                min-height: 100vh;
            }
            .no-print { display: none !important; }
            button { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="no-print" style="position: fixed; top: 20px; right: 20px; z-index: 1000; display: flex; gap: 10px;">
    <button onclick="window.print()" style="padding: 12px 24px; cursor: pointer; background: #1a5f7a; color: white; border: none; border-radius: 6px; font-weight: bold; font-family: 'Tajawal'; box-shadow: 0 4px 6px rgba(0,0,0,0.2);">
        <i class="fas fa-print"></i> طباعة
    </button>
    <a href="tools.php" style="padding: 12px 24px; text-decoration: none; background: #555; color: white; border-radius: 6px; font-weight: bold; font-family: 'Tajawal'; box-shadow: 0 4px 6px rgba(0,0,0,0.2); display: flex; align-items: center; gap: 8px;">
        <i class="fas fa-arrow-right"></i> رجوع
    </a>
</div>

<div class="report-container">
    <div class="header-line"></div>
    
    <div class="header">
        <div class="report-meta">
            <strong>تاريخ الاستخراج:</strong><br>
            <?php echo date('d/m/Y'); ?><br>
            <?php echo date('H:i'); ?>
        </div>
        
        <div class="association-info">
            <h2>جمعية إمي أوڭوك</h2>
            <p>لتسيير الماء الصالح للشرب</p>
            <p>دوار إيمي أوغوك - جماعة تورتيت</p>
        </div>

        <div class="logo-box">
             <img src="assets/images/logo.png" alt="Logo">
        </div>
    </div>

    <div class="title">
        <h1>سجل المصاريف المالية - <?php echo $periodTitle; ?></h1>
    </div>

    <table>
        <thead>
            <tr>
                <th width="15%">التاريخ</th>
                <th width="20%">النوع</th>
                <th width="15%">الفترة</th>
                <th width="30%">التفاصيل / الوصف</th>
                <th width="20%">المبلغ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($expenses as $exp): 
                if ($exp['category'] == 'electricity') $totalElectricity += $exp['amount'];
                elseif ($exp['category'] == 'agent') $totalAgent += $exp['amount'];
                elseif ($exp['category'] == 'material') $totalMaterial += $exp['amount'];
                elseif ($exp['category'] == 'other') $totalOther += $exp['amount'];
            ?>
            <tr>
                <td style="direction: ltr;"><?php echo date('d/m/Y', strtotime($exp['created_at'])); ?></td>
                <td>
                    <?php if($exp['category'] == 'electricity'): ?>
                        <span class="badge badge-elec">كهرباء</span>
                    <?php elseif($exp['category'] == 'agent'): ?>
                        <span class="badge badge-agent">أجرة العون</span>
                     <?php elseif($exp['category'] == 'material'): ?>
                        <span class="badge badge-mat">تجهيزات</span>
                    <?php elseif($exp['category'] == 'other'): ?>
                        <span class="badge badge-other">أخرى</span>
                    <?php endif; ?>
                </td>
                <td style="direction: ltr;"><?php echo $exp['month'] . '/' . $exp['year']; ?></td>
                <td style="text-align: right; color: #555;"><?php echo htmlspecialchars($exp['description'] ?? '-'); ?></td>
                <td style="font-weight: bold; direction: ltr;"><?php echo number_format($exp['amount'], 2); ?> DH</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="summary-container">
        <div class="summary-grid">
            <div class="summary-box" style="background: #eaf2f8; border: 1px solid #d6eaf8;">
                <div style="color: #555; margin-bottom: 5px;">مجموع التجهيزات</div>
                <div style="color: #1a5f7a; font-weight: bold; font-size: 1.1em; direction: ltr;"><?php echo number_format($totalMaterial, 2); ?> DH</div>
            </div>
            <div class="summary-box" style="background: #fdf2e9; border: 1px solid #fae5d3;">
                <div style="color: #555; margin-bottom: 5px;">مجموع الكهرباء</div>
                <div style="color: #d35400; font-weight: bold; font-size: 1.1em; direction: ltr;"><?php echo number_format($totalElectricity, 2); ?> DH</div>
            </div>
            <div class="summary-box" style="background: #e9f7ef; border: 1px solid #d4efdf;">
                <div style="color: #555; margin-bottom: 5px;">مجموع الأجور</div>
                <div style="color: #27ae60; font-weight: bold; font-size: 1.1em; direction: ltr;"><?php echo number_format($totalAgent, 2); ?> DH</div>
            </div>
            
            <?php if ($totalOther > 0): ?>
            <div class="summary-box" style="background: #f4f6f7; border: 1px solid #dadfe3;">
                <div style="color: #555; margin-bottom: 5px;">مصاريف أخرى</div>
                <div style="color: #7f8c8d; font-weight: bold; font-size: 1.1em; direction: ltr;"><?php echo number_format($totalOther, 2); ?> DH</div>
            </div>
            <?php endif; ?>
        </div>

        <div class="grand-total-box">
            <span class="grand-total-label">المجموع العام للمصاريف</span>
            <span class="grand-total-value"><?php echo number_format($totalElectricity + $totalAgent + $totalMaterial + $totalOther, 2); ?> DH</span>
        </div>

        <div class="footer">
            تم استخراج هذا التقرير من النظام المعلوماتي للجمعية - <?php echo date('Y'); ?> ©
        </div>
    </div>
</div>

</body>
</html>

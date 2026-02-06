<?php
require_once 'config/db.php';

// Check type
$type = $_GET['type'] ?? '';
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

$data = [];
$title = "";
$subTitle = "";

function getMonthNameAr($monthNum) {
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    return isset($months[$monthNum]) ? $months[$monthNum] : $monthNum;
}

if ($type == 'annual') {
    $title = "التقرير المالي السنوي";
    $subTitle = "السنة المالية: " . $year;
    
    $sql = "
        SELECT 
            s.full_name_ar,
            d.name_ar as douar_name,
            s.subscription_number,
            COALESCE(SUM(m.consumption), 0) as col1,
            COALESCE(SUM(i.total_amount), 0) as col2,
            COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.total_amount ELSE 0 END), 0) as col3,
            COALESCE(SUM(CASE WHEN i.status = 'unpaid' THEN i.total_amount ELSE 0 END), 0) as col4
        FROM subscribers s
        LEFT JOIN douars d ON s.douar_id = d.id
        LEFT JOIN meter_readings m ON s.id = m.subscriber_id AND m.year = ?
        LEFT JOIN invoices i ON m.id = i.reading_id
        GROUP BY s.id, d.name_ar
        HAVING col2 > 0 OR col1 > 0
        ORDER BY s.subscription_number ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$year]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $headers = ['رقم الاشتراك', 'المشترك', 'الاستهلاك (m³)', 'المستحقات', 'المدفوع', 'المتبقي'];

} elseif ($type == 'monthly') {
    $title = "كشف الاستهلاك الشهري";
    $subTitle = "الفترة: " . getMonthNameAr($month) . " " . $year;

    $sql = "
        SELECT 
            s.full_name_ar,
            d.name_ar as douar_name,
            s.subscription_number,
            m.consumption as col1,
            i.total_amount as col2,
            CASE WHEN i.status = 'paid' THEN 'تم الدفع' ELSE 'غير مدفوع' END as col3
        FROM subscribers s
        LEFT JOIN douars d ON s.douar_id = d.id
        JOIN meter_readings m ON s.id = m.subscriber_id 
        LEFT JOIN invoices i ON m.id = i.reading_id
        WHERE m.year = ? AND m.month = ?
        ORDER BY s.subscription_number ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$year, $month]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $headers = ['رقم الاشتراك', 'المشترك', 'الاستهلاك (m³)', 'المبلغ المطالب به', 'التسوية'];
} else {
    die("Invalid request");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap');
        
        body { 
            font-family: 'Tajawal', sans-serif; 
            background: #f0f2f5; 
            margin: 0; 
            padding: 20px 0;
            -webkit-print-color-adjust: exact;
        }
        
        .report-container { 
            background: white; 
            width: 210mm; 
            min-height: 297mm; /* Full A4 height */
            margin: 0 auto; 
            padding: 30px 40px; 
            box-sizing: border-box; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            border-top: 8px solid #1a5f7a;
            display: flex;
            flex-direction: column;
        }

        /* --- Similar Header Style to print_order.php --- */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .logo-box img { 
            width: 90px; 
            height: 90px; 
            object-fit: cover;
            border-radius: 12px;
        }

        .association-info h2 { 
            margin: 0; 
            color: #1a5f7a; 
            font-size: 1.4rem;
        }
        
        .association-info p { 
            margin: 2px 0; 
            color: #666;
            font-size: 0.85rem;
        }

        .report-meta {
            text-align: left;
            background: #f8fbff;
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 3px solid #1a5f7a;
            min-width: 150px;
        }
        
        .report-meta p { margin: 3px 0; font-size: 0.8rem; }
        .date-val { color: #1a5f7a; font-weight: bold; font-family: monospace; font-size: 1rem; }

        /* --- Title Section --- */
        .title { text-align: center; margin-bottom: 30px; }
        .title h1 { 
            margin: 0; 
            color: #333; 
            font-size: 1.6rem;
            position: relative;
            display: inline-block;
        }
        .title h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 20%;
            right: 20%;
            height: 2px;
            background: #1a5f7a;
        }
        .sub-title {
            color: #666;
            margin-top: 8px;
            font-size: 1rem;
            letter-spacing: 0.5px;
        }

        /* --- Table Styling --- */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 30px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            font-size: 0.9rem;
        }
        
        th { 
            background: #1a5f7a; 
            color: white;
            padding: 12px;
            text-align: center;
            font-weight: 500;
            white-space: nowrap;
        }
        
        td { 
            padding: 10px 12px; 
            text-align: center; 
            border-bottom: 1px solid #eee;
            color: #444;
        }
        
        /* Specific Columns */
        td:nth-child(2) { /* Name Column */
            text-align: right;
            font-weight: 600;
            color: #2c3e50;
        }

        tr:nth-child(even) { background-color: #fcfdfe; }
        
        /* Totals Row */
        .totals-row td {
            background-color: #e9ecef;
            font-weight: bold;
            color: #1a5f7a;
            border-top: 2px solid #1a5f7a;
            font-size: 1rem;
            text-align: center;
        }

        /* --- Footer & Signatures --- */
        .footer { 
            display: flex; 
            justify-content: space-between; 
            margin-top: auto; /* Pushes footer to bottom */
            padding-top: 40px;
            margin-bottom: 20px;
        }
        
        .signature-box { 
            width: 220px; 
            text-align: center; 
        }
        
        .signature-line {
            margin-top: 50px;
            border-top: 1px solid #333;
            padding-top: 10px;
            font-weight: bold;
            color: #333;
            font-size: 0.9rem;
        }

        .page-footer-note {
            text-align: center;
            color: #aaa;
            font-size: 0.7rem;
            border-top: 1px solid #f0f0f0;
            padding-top: 10px;
        }

        /* --- Print Controls --- */
        @media print {
            @page { size: A4; margin: 0; }
            body { background: white; padding: 0; margin: 0; }
            .report-container { 
                box-shadow: none; 
                margin: 0; 
                width: 100%; 
                border-top: 10px solid #1a5f7a !important;
                padding: 15mm;
                height: auto; /* Allow auto height for multiple pages if needed, or strict '100vh' for single page */
                min-height: 100vh;
            }
            .no-print { display: none !important; }
            /* Ensure footer stays at bottom of page content */
            .footer { page-break-inside: avoid; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="no-print" style="text-align: center; margin-bottom: 20px; display: flex; justify-content: center; gap: 10px;">
    <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer; background: #1a5f7a; color: white; border: none; border-radius: 5px; font-weight: bold; font-family: 'Tajawal'; box-shadow: 0 4px 6px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 8px;">
        <i class="fas fa-print"></i> طباعة التقرير
    </button>
    <a href="invoice_reports.php" style="padding: 10px 20px; text-decoration: none; background: #555; color: white; border: none; border-radius: 5px; font-weight: bold; font-family: 'Tajawal'; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <i class="fas fa-arrow-right"></i> رجوع
    </a>
    <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer; background: #e4e6eb; border: none; border-radius: 5px; font-weight: bold; font-family: 'Tajawal'; color: #333;">إغلاق النافذة</button>
</div>

<div class="report-container">
    <!-- Header Section -->
    <div class="header">
        <div class="logo-box">
            <!-- Ensure logo path is correct relative to this file location (root) -->
            <img src="assets/images/logo.png" alt="Logo" onerror="this.style.display='none'">
        </div>
        <div class="association-info">
            <h2>جمعية إمي أوڭوك</h2>
            <p>لتسيير الماء الصالح للشرب</p>
            <p>دوار إيمي أوغوك - جماعة تورتيت</p>
            <p style="font-family: monospace; letter-spacing: 1px; font-size: 0.8rem;">A.I.O.E.P</p>
        </div>
        <div class="report-meta">
            <p><strong>تاريخ التقرير:</strong></p>
            <p class="date-val"><?php echo date('d/m/Y'); ?></p>
            <p style="margin-top: 5px;"><strong>السنة المالية:</strong> <?php echo $year; ?></p>
        </div>
    </div>

    <!-- Title Section -->
    <div class="title">
        <h1><?php echo $title; ?></h1>
        <div class="sub-title"><?php echo $subTitle; ?></div>
    </div>

    <!-- Data Table -->
    <table>
        <thead>
            <tr>
                <?php foreach($headers as $h): ?>
                    <th><?php echo $h; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php 
                $sum1 = 0; $sum2 = 0; $sum3 = 0; $sum4 = 0;
                if (!empty($data)): 
                    foreach($data as $row):
                        // Safely sum up values
                        if (isset($row['col1']) && is_numeric($row['col1'])) $sum1 += $row['col1'];
                        if (isset($row['col2']) && is_numeric($row['col2'])) $sum2 += $row['col2'];
                        if (isset($row['col3']) && is_numeric($row['col3'])) $sum3 += $row['col3'];
                        if (isset($row['col4']) && is_numeric($row['col4'])) $sum4 += $row['col4'];
            ?>
            <tr>
                <!-- Swapped order: Sub Number first, then Name -->
                <td style="font-family: monospace; font-weight: bold; color: #1a5f7a;"><?php echo $row['subscription_number']; ?></td>
                <td style="text-align: right;">
                    <div style="font-size: 0.95rem; color: #2c3e50; font-weight: 600;"><?php echo htmlspecialchars($row['full_name_ar']); ?></div>
                    <div style="font-size: 0.7rem; color: #7f8c8d; font-weight: normal; margin-top: 2px;">
                        <i class="fas fa-map-marker-alt" style="font-size: 0.6rem;"></i> <?php echo htmlspecialchars($row['douar_name'] ?? 'غير محدد'); ?>
                    </div>
                </td>
                
                <?php if($type == 'annual'): ?>
                    <td><?php echo number_format($row['col1']); ?></td>
                    <td><?php echo number_format($row['col2'], 2); ?></td>
                    <td><?php echo number_format($row['col3'], 2); ?></td>
                    <td style="color: #c0392b; font-weight: bold;"><?php echo number_format($row['col4'], 2); ?></td>
                <?php else: ?>
                    <td><?php echo number_format($row['col1']); ?></td>
                    <td><?php echo number_format($row['col2'], 2); ?></td>
                    <td style="font-weight: bold; <?php echo $row['col3'] == 'تم الدفع' ? 'color: #27ae60;' : 'color: #c0392b;'; ?>">
                        <?php echo $row['col3']; ?>
                    </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            
            <!-- Totals Row -->
            <tr class="totals-row">
                <td colspan="2" style="text-align: center;">المجموع الكلي</td>
                <?php if($type == 'annual'): ?>
                    <td><?php echo number_format($sum1); ?></td>
                    <td><?php echo number_format($sum2, 2); ?></td>
                    <td><?php echo number_format($sum3, 2); ?></td>
                    <td><?php echo number_format($sum4, 2); ?></td>
                <?php else: ?>
                    <td><?php echo number_format($sum1); ?></td>
                    <td><?php echo number_format($sum2, 2); ?></td>
                    <td>-</td>
                <?php endif; ?>
            </tr>
            <?php else: ?>
                <tr><td colspan="6" style="padding: 40px; color: #999;">لا توجد بيانات متاحة لهذا التقرير.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Footer Signatures -->
    <div class="footer">
        <div class="signature-box">
            <div class="signature-line">توقيع الرئيس</div>
        </div>
        <div class="signature-box">
            <div class="signature-line">توقيع أمين المال</div>
        </div>
    </div>
    
    <div class="page-footer-note">
        نظام تدبير الماء الصالح للشرب - جمعية إمي أوڭوك &copy; <?php echo date('Y'); ?>
    </div>
</div>

</body>
</html>

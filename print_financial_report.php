<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    exit('Access Denied');
}

$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) && !empty($_GET['month']) ? intval($_GET['month']) : null;

// Arabic Months
$arabicMonths = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

$printDate = date('Y/m/d');
$reportTitle = $month 
    ? "التقرير المالي الشهري - " . $arabicMonths[$month] . " " . $year 
    : "التقرير المالي السنوي - " . $year;

// --- DATA FETCHING ---

// 1. ANNUAL DATA (Required for Annual Report OR Fallback)
if (!$month) {
    // 1. Get Monthly Water Revenue (Invoices) - Grouped by Month
    $sqlRevenue = "SELECT mr.month as m, SUM(i.total_amount) as total 
                   FROM invoices i
                   JOIN meter_readings mr ON i.reading_id = mr.id 
                   WHERE mr.year = ? 
                   GROUP BY mr.month";
    $stmtRev = $pdo->prepare($sqlRevenue);
    $stmtRev->execute([$year]);
    $revenues = $stmtRev->fetchAll(PDO::FETCH_KEY_PAIR);

    // 2. Get Monthly Expenses
    $sqlExpenses = "SELECT month, SUM(amount) as total 
                    FROM expenses 
                    WHERE year = ? 
                    GROUP BY month";
    $stmtExp = $pdo->prepare($sqlExpenses);
    $stmtExp->execute([$year]);
    $expensesMap = $stmtExp->fetchAll(PDO::FETCH_KEY_PAIR);

    // Calculate Totals
    $totalRevenue = 0;
    $totalExpenses = 0;
    $monthlyData = [];

    for ($m = 1; $m <= 12; $m++) {
        $rev = $revenues[$m] ?? 0;
        $exp = $expensesMap[$m] ?? 0;
        $balance = $rev - $exp;
        
        $monthlyData[$m] = [
            'revenue' => $rev,
            'expense' => $exp,
            'balance' => $balance
        ];
        
        $totalRevenue += $rev;
        $totalExpenses += $exp;
    }
    $netBalance = $totalRevenue - $totalExpenses;

} else {
    // 2. MONTHLY DATA (Specific Mode)
    
    // Revenue for specific month
    $sqlRevenue = "SELECT SUM(i.total_amount) as total 
                   FROM invoices i
                   JOIN meter_readings mr ON i.reading_id = mr.id 
                   WHERE mr.year = ? AND mr.month = ?";
    $stmtRev = $pdo->prepare($sqlRevenue);
    $stmtRev->execute([$year, $month]);
    $monthRevenue = floatval($stmtRev->fetchColumn());

    // Expenses for specific month (Detailed)
    $sqlExpenses = "SELECT * FROM expenses WHERE year = ? AND month = ? ORDER BY created_at ASC";
    $stmtExp = $pdo->prepare($sqlExpenses);
    $stmtExp->execute([$year, $month]);
    $monthExpensesList = $stmtExp->fetchAll();

    $monthTotalExpenses = 0;
    foreach ($monthExpensesList as $exp) {
        $monthTotalExpenses += $exp['amount'];
    }

    $monthNetBalance = $monthRevenue - $monthTotalExpenses;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?php echo $reportTitle; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap');
        
        body {
            font-family: 'Cairo', sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        
        .container {
            max-width: 210mm; /* A4 width */
            margin: 0 auto;
            background: white;
            padding: 40px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #1a5f7a;
            padding-bottom: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .title-area h1 {
            color: #1a5f7a;
            margin: 0;
            font-size: 24px;
        }
        .title-area p {
            margin: 5px 0 0;
            color: #666;
        }

        .summary-cards {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            flex: 1;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #eee;
            background: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .card-title {
            font-size: 14px;
            color: #777;
            margin-bottom: 10px;
        }

        .card-value {
            font-size: 24px;
            font-weight: bold;
            direction: ltr; /* Ensure numbers format correctly */
        }

        .table-container {
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #1a5f7a;
            color: white;
            padding: 12px;
            text-align: center;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .amount {
            font-family: monospace;
            font-size: 1.1em;
            direction: ltr;
            text-align: center;
        }

        .positive { color: #27ae60; font-weight: bold; }
        .negative { color: #c0392b; font-weight: bold; }

        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        
        .badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.85em;
        }
        .badge-elec { background: #fdf2e9; color: #d35400; border: 1px solid #fadbd8; }
        .badge-agent { background: #e9f7ef; color: #27ae60; border: 1px solid #abebc6; }
        .badge-mat { background: #eaf2f8; color: #1a5f7a; border: 1px solid #aed6f1; }
        .badge-other { background: #f4f6f7; color: #7f8c8d; border: 1px solid #dadfe3; }

        @media print {
            body { background: white; padding: 0; }
            .container { box-shadow: none; padding: 20px; max-width: 100%; width: 100%; }
            .no-print { display: none !important; }
            @page { margin: 1cm; size: A4 portrait; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="text-align: center; margin-bottom: 20px; display: flex; justify-content: center; gap: 10px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #1a5f7a; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Cairo';">
            طباعة التقرير
        </button>
        <a href="tools.php" style="padding: 10px 20px; background: #555; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Cairo'; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
            رجوع
        </a>
    </div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="text-align: right;">
                <h3 style="margin:0; color: #333;">جمعية إمي أوڭوك</h3>
                <small>لتسيير الماء الصالح للشرب</small>
            </div>
            <div class="title-area">
                <h1><?php echo $month ? "التقرير المالي الشهري" : "التقرير المالي السنوي"; ?></h1>
                <p><?php echo $month ? "شهر: " . $arabicMonths[$month] . " " . $year : "السنة المالية: " . $year; ?></p>
            </div>
            <div style="text-align: left;">
                <p style="margin:0; font-size: 12px;">تاريخ الاستخراج:</p>
                <strong><?php echo $printDate; ?></strong>
            </div>
        </div>

        <?php if ($month): ?>
            <!-- ================= MONTHLY LAYOUT ================= -->
            
            <!-- Monthly Summary Cards -->
            <div class="summary-cards">
                <div class="card" style="border-bottom: 4px solid #27ae60;">
                    <div class="card-title">مداخيل الشهر</div>
                    <div class="card-value" style="color: #27ae60;">
                        <?php echo number_format($monthRevenue, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
                <div class="card" style="border-bottom: 4px solid #c0392b;">
                    <div class="card-title">مصاريف الشهر</div>
                    <div class="card-value" style="color: #c0392b;">
                        <?php echo number_format($monthTotalExpenses, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
                <div class="card" style="border-bottom: 4px solid <?php echo ($monthNetBalance >= 0) ? '#2980b9' : '#c0392b'; ?>;">
                    <div class="card-title">صافي الشهر</div>
                    <div class="card-value" style="color: <?php echo ($monthNetBalance >= 0) ? '#2980b9' : '#c0392b'; ?>;">
                        <?php echo ($monthNetBalance > 0 ? '+' : '') . number_format($monthNetBalance, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
            </div>

            <!-- Detailed Monthly Expenses Table -->
            <h3 style="border-right: 4px solid #f39c12; padding-right: 10px; margin-bottom: 15px;">تفاصيل المصاريف</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>النوع</th>
                            <th>الوصف</th>
                            <th>المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($monthExpensesList) > 0): ?>
                            <?php foreach ($monthExpensesList as $exp): ?>
                            <tr>
                                <td style="direction: ltr;"><?php echo date('Y/m/d', strtotime($exp['created_at'])); ?></td>
                                <td>
                                    <?php if($exp['category'] == 'electricity'): ?>
                                        <span class="badge badge-elec">كهرباء</span>
                                    <?php elseif($exp['category'] == 'agent'): ?>
                                        <span class="badge badge-agent">أجرة</span>
                                    <?php elseif($exp['category'] == 'material'): ?>
                                        <span class="badge badge-mat">تجهيزات</span>
                                    <?php elseif($exp['category'] == 'other'): ?>
                                        <span class="badge badge-other">أخرى</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; color: #555;"><?php echo htmlspecialchars($exp['description'] ?? '-'); ?></td>
                                <td class="amount" style="font-weight: bold;"><?php echo number_format($exp['amount'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="color: #888; padding: 20px;">لا توجد مصاريف مسجلة لهذا الشهر.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f1f1; font-weight: bold;">
                            <td colspan="3" style="text-align: center;">المجموع الكلي للمصاريف</td>
                            <td class="amount" style="color: #c0392b; font-size: 1.2em;"><?php echo number_format($monthTotalExpenses, 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        <?php else: ?>
            <!-- ================= ANNUAL LAYOUT ================= -->
            
            <div class="summary-cards">
                <div class="card" style="border-bottom: 4px solid #2ecc71;">
                    <div class="card-title">مداخيل الماء</div>
                    <div class="card-value" style="color: #2ecc71;">
                        <?php echo number_format($totalRevenue, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
                <div class="card" style="border-bottom: 4px solid #e74c3c;">
                    <div class="card-title">المصاريف</div>
                    <div class="card-value" style="color: #e74c3c;">
                        <?php echo number_format($totalExpenses, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
                <div class="card" style="border-bottom: 4px solid <?php echo ($netBalance >= 0) ? '#3498db' : '#c0392b'; ?>;">
                    <div class="card-title">الرصيد الصافي (Bilan)</div>
                    <div class="card-value" style="color: <?php echo ($netBalance >= 0) ? '#3498db' : '#c0392b'; ?>;">
                        <?php echo ($netBalance > 0 ? '+' : '') . number_format($netBalance, 2); ?> <span style="font-size: 0.6em;">DH</span>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th width="15%">الشهر</th>
                            <th width="25%">المداخيل (استهلاك الماء)</th>
                            <th width="25%">المصاريف العامة</th>
                            <th width="20%">الرصيد الشهري</th>
                            <th width="15%">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlyData as $m => $data): ?>
                        <tr>
                            <td style="font-weight: bold;"><?php echo $arabicMonths[$m]; ?></td>
                            <td class="amount" style="color: #27ae60;">
                                <?php echo ($data['revenue'] > 0) ? number_format($data['revenue'], 2) : '-'; ?>
                            </td>
                            <td class="amount" style="color: #c0392b;">
                                <?php echo ($data['expense'] > 0) ? number_format($data['expense'], 2) : '-'; ?>
                            </td>
                            <td class="amount <?php echo ($data['balance'] >= 0) ? 'positive' : 'negative'; ?>">
                                <?php echo number_format($data['balance'], 2); ?>
                            </td>
                            <td>
                                <?php if ($data['balance'] > 0): ?>
                                    <span style="color: #2ecc71; font-weight: bold;">فائض</span>
                                <?php elseif ($data['balance'] < 0): ?>
                                    <span style="color: #e74c3c; font-weight: bold;">عجز</span>
                                <?php else: ?>
                                    <span style="color: #aaa;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #eee; font-weight: bold;">
                            <td style="padding: 15px;">المجموع السنوي</td>
                            <td class="amount" style="color: #27ae60; border-top: 2px solid #ccc;">
                                <?php echo number_format($totalRevenue, 2); ?>
                            </td>
                            <td class="amount" style="color: #c0392b; border-top: 2px solid #ccc;">
                                <?php echo number_format($totalExpenses, 2); ?>
                            </td>
                            <td class="amount <?php echo ($netBalance >= 0) ? 'positive' : 'negative'; ?>" style="font-size: 1.2em; border-top: 2px solid #ccc;">
                                <?php echo number_format($netBalance, 2); ?>
                            </td>
                            <td style="border-top: 2px solid #ccc;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        <?php endif; ?>

        <div class="footer">
            <p>تم استخراج هذا التقرير تلقائياً من نظام تسيير الماء الصالح للشرب - جمعية إمي أوڭوك</p>
        </div>
    </div>
</body>
</html>

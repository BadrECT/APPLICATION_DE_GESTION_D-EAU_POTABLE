<?php
$currentPage = 'invoices';
$pageTitle = 'تقارير الفواتير'; // Invoice Reports
require_once 'includes/header.php';
require_once 'config/db.php';

// --- Parameters ---
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$selectedMonth = isset($_GET['month']) ? intval($_GET['month']) : date('n');

// 1. Get available years (Fixed range 2026-2060)
$years = range(2026, 2060);

// 2. ANNUAL REPORT QUERY
$annualSql = "
    SELECT 
        s.id,
        s.full_name_ar,
        d.name_ar as douar_name,
        s.subscription_number,
        COALESCE(SUM(m.consumption), 0) as total_consumption,
        COALESCE(SUM(i.total_amount), 0) as total_billed,
        COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.total_amount ELSE 0 END), 0) as total_paid,
        COALESCE(SUM(CASE WHEN i.status = 'unpaid' THEN i.total_amount ELSE 0 END), 0) as total_unpaid
    FROM subscribers s
    LEFT JOIN douars d ON s.douar_id = d.id
    LEFT JOIN meter_readings m ON s.id = m.subscriber_id AND m.year = ?
    LEFT JOIN invoices i ON m.id = i.reading_id
    GROUP BY s.id, d.name_ar
    HAVING total_billed > 0 OR total_consumption > 0
    ORDER BY s.subscription_number ASC
";
$stmtAnn = $pdo->prepare($annualSql);
$stmtAnn->execute([$selectedYear]);
$annualData = $stmtAnn->fetchAll(PDO::FETCH_ASSOC);

// 3. MONTHLY REPORT QUERY
$monthlySql = "
    SELECT 
        s.id,
        s.full_name_ar,
        d.name_ar as douar_name,
        s.subscription_number,
        m.consumption,
        i.total_amount,
        i.status,
        i.invoice_number
    FROM subscribers s
    LEFT JOIN douars d ON s.douar_id = d.id
    JOIN meter_readings m ON s.id = m.subscriber_id 
    LEFT JOIN invoices i ON m.id = i.reading_id
    WHERE m.year = ? AND m.month = ?
    ORDER BY s.subscription_number ASC
";
$stmtMon = $pdo->prepare($monthlySql);
$stmtMon->execute([$selectedYear, $selectedMonth]);
$monthlyData = $stmtMon->fetchAll(PDO::FETCH_ASSOC);

function getMonthNameAr($monthNum) {
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    return isset($months[$monthNum]) ? $months[$monthNum] : $monthNum;
}
?>

<style>
    /* Premium Dashboard Styles */
    :root {
        --primary-gradient: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        --hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        --border-color: #eef2f7;
        --table-head-bg: #f8f9fa;
        --text-dark: #2d3436;
        --text-muted: #636e72;
    }

    .dashboard-container {
        max-width: 1400px;
        margin: 0 auto;
        padding-bottom: 50px;
    }

    /* Page Header */
    .page-header-custom {
        background: white;
        padding: 25px 30px;
        border-radius: 16px;
        box-shadow: var(--card-shadow);
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        border-right: 5px solid var(--primary-color);
    }

    .page-title h2 {
        margin: 0;
        color: var(--text-dark);
        font-weight: 800;
        font-size: 1.8rem;
    }
    
    .page-title p {
        margin: 5px 0 0 0;
        color: var(--text-muted);
    }
    
    /* Filters Section */
    .filters-card {
        background: white;
        padding: 20px 30px;
        border-radius: 16px;
        box-shadow: var(--card-shadow);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 20px;
        border: 1px solid var(--border-color);
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #f8f9fa;
        padding: 8px 15px;
        border-radius: 10px;
        border: 1px solid #e1e4e8;
    }

    .filter-label {
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
    }

    .custom-select {
        border: none;
        background: transparent;
        font-family: inherit;
        font-size: 1rem;
        color: var(--primary-color);
        font-weight: 600;
        cursor: pointer;
        padding-right: 20px;
        outline: none;
        min-width: 80px;
    }

    /* Data Cards */
    .data-card {
        background: white;
        border-radius: 16px;
        box-shadow: var(--card-shadow);
        overflow: hidden;
        margin-bottom: 35px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid var(--border-color);
    }

    .data-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--hover-shadow);
    }

    .card-header-styled {
        padding: 20px 30px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(to right, #ffffff, #fcfcfc);
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(30, 60, 114, 0.1);
        color: var(--primary-color);
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 1.2rem;
    }

    /* Buttons */
    .btn-glass {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        cursor: pointer;
    }

    .btn-return {
        background: #1a5f7a;
        color: white;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .btn-return:hover {
        background: #134e66;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    .btn-print-styled {
        background: var(--primary-gradient);
        color: white;
        box-shadow: 0 4px 15px rgba(42, 82, 152, 0.2);
    }

    .btn-print-styled:hover {
        box-shadow: 0 6px 20px rgba(42, 82, 152, 0.3);
        transform: translateY(-1px);
        color: white;
    }

    /* Table Styling */
    .table-container {
        padding: 0;
        overflow-x: auto;
    }

    .modern-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .modern-table th {
        background: #f1f5f9;
        color: #495057;
        font-weight: 700;
        padding: 18px 25px;
        text-align: center;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e1e4e8;
    }

    .modern-table th:first-child {
        text-align: right;
    }

    .modern-table td {
        padding: 16px 25px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-dark);
        vertical-align: middle;
        font-size: 0.95rem;
        text-align: center;
    }

    .modern-table td:first-child {
        text-align: right;
    }

    .modern-table tr:last-child td {
        border-bottom: none;
    }

    .modern-table tr:hover td {
        background-color: #f8fbff;
    }

    /* Specific Elements */
    .sub-name {
        font-weight: 700;
        color: #2c3e50;
        display: block;
        margin-bottom: 2px;
    }
    
    .sub-meta {
        font-size: 0.8rem;
        color: #95a5a6;
        background: #f8f9fa;
        padding: 2px 8px;
        border-radius: 4px;
        display: inline-block;
    }

    .amount-display {
        font-family: 'Segoe UI', sans-serif; /* Better for numbers */
        font-weight: 600;
        letter-spacing: 0.3px;
    }

    .badge-status {
        padding: 6px 15px;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .badge-paid {
        background: rgba(39, 174, 96, 0.1);
        color: #27ae60;
    }
    
    .badge-unpaid {
        background: rgba(231, 76, 60, 0.1);
        color: #e74c3c;
    }

    .total-row td {
        background: #f8f9fa;
        font-weight: 800;
        border-top: 2px solid #e1e4e8;
        color: #2d3436;
        padding: 20px 25px;
    }
</style>

<div class="dashboard-container">
    
    <!-- Page Header -->
    <div class="page-header-custom">
        <div class="page-title">
            <h2>لوحة التحكم والتقارير</h2>
            <p>إحصائيات استهلاك المياه والفواتير لجمعية إمي أوكون</p>
        </div>
        <a href="invoices.php" class="btn-glass btn-return">
            <i class="fas fa-arrow-right"></i> العودة للفواتير
        </a>
    </div>

    <!-- Filters Control Panel -->
    <div class="filters-card">
        <i class="fas fa-filter" style="color: var(--primary-color); font-size: 1.2rem;"></i>
        <form method="GET" style="display: flex; gap: 20px; width: 100%;">
            <div class="filter-group">
                <span class="filter-label">السنة المالية:</span>
                <select name="year" class="custom-select" onchange="this.form.submit()">
                    <?php for($y=2026; $y<=2060; $y++): ?>
                        <option value="<?php echo $y; ?>" <?php echo ($y == $selectedYear) ? 'selected' : ''; ?>>
                            <?php echo $y; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <span class="filter-label">شهر العرض:</span>
                <select name="month" class="custom-select" onchange="this.form.submit()">
                    <?php for($m=1; $m<=12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo ($m == $selectedMonth) ? 'selected' : ''; ?>>
                            <?php echo getMonthNameAr($m); ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Annual Report Card -->
    <div class="data-card">
        <div class="card-header-styled">
            <div class="card-title">
                <div class="card-icon"><i class="fas fa-chart-pie"></i></div>
                التقرير السنوي الشامل (<?php echo $selectedYear; ?>)
            </div>
            <a href="print_report.php?type=annual&year=<?php echo $selectedYear; ?>" target="_blank" class="btn-glass btn-print-styled">
                <i class="fas fa-print"></i> طباعة التقرير السنوي
            </a>
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>المشترك</th>
                        <th>الاستهلاك السنوي</th>
                        <th>المستحقات</th>
                        <th>المدفوع</th>
                        <th>المتبقي</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($annualData) > 0): ?>
                        <?php foreach ($annualData as $row): ?>
                        <tr>
                            <td>
                                <span class="sub-name"><?php echo htmlspecialchars($row['full_name_ar']); ?></span>
                                <span class="sub-meta">رقم: <?php echo $row['subscription_number']; ?> - <?php echo htmlspecialchars($row['douar_name'] ?? 'غير محدد'); ?></span>
                            </td>
                            <td><span class="amount-display"><?php echo number_format($row['total_consumption']); ?> m³</span></td>
                            <td><span class="amount-display" style="color: #2c3e50;"><?php echo number_format($row['total_billed'], 2); ?> DH</span></td>
                            <td><span class="amount-display" style="color: #27ae60;"><?php echo number_format($row['total_paid'], 2); ?> DH</span></td>
                            <td><span class="amount-display" style="color: #e74c3c;"><?php echo number_format($row['total_unpaid'], 2); ?> DH</span></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td>المجموع الكلي</td>
                            <td><?php echo number_format(array_sum(array_column($annualData, 'total_consumption'))); ?> m³</td>
                            <td><?php echo number_format(array_sum(array_column($annualData, 'total_billed')), 2); ?> DH</td>
                            <td style="color: #27ae60;"><?php echo number_format(array_sum(array_column($annualData, 'total_paid')), 2); ?> DH</td>
                            <td style="color: #e74c3c;"><?php echo number_format(array_sum(array_column($annualData, 'total_unpaid')), 2); ?> DH</td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 40px; color: #999;">لا توجد بيانات متاحة لهذه السنة.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Monthly Report Card -->
    <div class="data-card">
        <div class="card-header-styled">
            <div class="card-title">
                <div class="card-icon"><i class="fas fa-calendar-alt"></i></div>
                التقرير الشهري المفصل (<?php echo getMonthNameAr($selectedMonth); ?>)
            </div>
            <a href="print_report.php?type=monthly&year=<?php echo $selectedYear; ?>&month=<?php echo $selectedMonth; ?>" target="_blank" class="btn-glass btn-print-styled">
                <i class="fas fa-print"></i> طباعة التقرير الشهري
            </a>
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>المشترك</th>
                        <th>رقم الفاتورة</th>
                        <th>الاستهلاك</th>
                        <th>المبلغ المستحق</th>
                        <th>حالة الدفع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($monthlyData) > 0): ?>
                        <?php foreach ($monthlyData as $row): ?>
                        <tr>
                            <td>
                                <span class="sub-name"><?php echo htmlspecialchars($row['full_name_ar']); ?></span>
                                <span class="sub-meta">رقم: <?php echo $row['subscription_number']; ?> - <?php echo htmlspecialchars($row['douar_name'] ?? 'غير محدد'); ?></span>
                            </td>
                            <td><span style="font-family: 'Courier New', monospace; color: #555;"><?php echo $row['invoice_number'] ? $row['invoice_number'] : '-'; ?></span></td>
                            <td><span class="amount-display"><?php echo number_format($row['consumption']); ?> m³</span></td>
                            <td><span class="amount-display" style="font-size: 1.1em; color: var(--primary-color);"><?php echo number_format($row['total_amount'], 2); ?> DH</span></td>
                            <td>
                                <?php if ($row['status'] == 'paid'): ?>
                                    <span class="badge-status badge-paid"><i class="fas fa-check-circle"></i> مدفوعة</span>
                                <?php elseif ($row['status'] == 'unpaid'): ?>
                                    <span class="badge-status badge-unpaid"><i class="fas fa-times-circle"></i> غير مدفوعة</span>
                                <?php else: ?>
                                    <span style="color: gray;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="2">المجموع الشهري</td>
                            <td><?php echo number_format(array_sum(array_column($monthlyData, 'consumption'))); ?> m³</td>
                            <td><?php echo number_format(array_sum(array_column($monthlyData, 'total_amount')), 2); ?> DH</td>
                            <td></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 40px; color: #999;">لا توجد فواتير صادرة لهذا الشهر.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php 
// End structure
?>
        </main>
    </div>
</body>
</html>

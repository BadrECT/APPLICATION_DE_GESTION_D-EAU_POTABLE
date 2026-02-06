<?php
// إعداد الجلسة وقاعدة البيانات
$currentPage = 'dashboard';
$pageTitle = 'لوحة التحكم';

// بما أننا لم ننشئ header.php بعد في المجلد الرئيسي، سنضمنه من includes
// لكن header.php يحتوي على <html> و <body>، لذا يجب أن يكون في البداية
require_once 'includes/header.php';
require_once 'config/db.php';

// جلب الإحصائيات
try {
    $countSubscribers = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
    $countDouars = $pdo->query("SELECT COUNT(*) FROM douars")->fetchColumn();
    
    // جلب مجموع المبالغ غير المؤداة
    $unpaidSum = $pdo->query("SELECT SUM(total_amount) FROM invoices WHERE status = 'unpaid'")->fetchColumn();
    
    // تحويل القيم إلى 0 إذا كانت فارغة
    $countSubscribers = $countSubscribers ?: 0;
    $countDouars = $countDouars ?: 0;
    $unpaidSum = $unpaidSum ?: 0.00;
} catch (PDOException $e) {
    $countSubscribers = 0;
    $countDouars = 0;
    $unpaidSum = 0;
}
?>

<div class="dashboard-content">
    <h2 style="margin-bottom: 20px; color: var(--text-main);">نظرة عامة</h2>
    
    <!-- Cards Container -->
    <div class="grid-auto" style="margin-bottom: 30px;">
        
        <!-- Card 1: المشتركين -->
        <div class="stat-card">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <h4 style="margin: 0 0 10px; color: var(--text-muted);">إجمالي المشتركين</h4>
                    <span style="font-size: 2rem; font-weight: bold; color: var(--primary-dark);"><?php echo $countSubscribers; ?></span>
                </div>
                <div style="background: var(--bg-body); padding: 10px; border-radius: 50%;">
                    <i class="fas fa-users fa-lg" style="color: var(--primary-color);"></i>
                </div>
            </div>
        </div>

        <!-- Card 2: الدواوير -->
        <div class="stat-card" style="border-right-color: var(--success-color);">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <h4 style="margin: 0 0 10px; color: var(--text-muted);">الداواوير المستفيدة</h4>
                    <span style="font-size: 2rem; font-weight: bold; color: var(--success-color);"><?php echo $countDouars; ?></span>
                </div>
                <div style="background: var(--bg-body); padding: 10px; border-radius: 50%;">
                    <i class="fas fa-map-marker-alt fa-lg" style="color: var(--success-color);"></i>
                </div>
            </div>
        </div>

        <!-- Card 3: الفواتير غير المدفوعة (مثال ثابت حالياً) -->
        <div class="stat-card" style="border-right-color: var(--danger-color);">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <h4 style="margin: 0 0 10px; color: var(--text-muted);">مستحقات غير مدفوعة</h4>
                    <span style="font-size: 2rem; font-weight: bold; color: var(--danger-color);"><?php echo number_format($unpaidSum, 2); ?> <small>د.م</small></span>
                </div>
                <div style="background: var(--bg-body); padding: 10px; border-radius: 50%;">
                    <i class="fas fa-exclamation-circle fa-lg" style="color: var(--danger-color);"></i>
                </div>
            </div>
        </div>
        
    </div>

    </div>

    <!-- Charts Section -->
    <div class="grid-auto" style="margin-bottom: 30px;">
        <!-- Financial Chart -->
        <div style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
            <h4 style="margin-bottom: 15px; color: var(--text-main); border-bottom: 1px solid #eee; padding-bottom: 10px;">
                <i class="fas fa-chart-bar" style="color: var(--primary-color);"></i> المداخيل والمصاريف (آخر 12 شهرًا)
            </h4>
            <canvas id="financialChart" style="max-height: 300px;"></canvas>
        </div>

        <!-- Consumption Chart -->
        <div style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
            <h4 style="margin-bottom: 15px; color: var(--text-main); border-bottom: 1px solid #eee; padding-bottom: 10px;">
                <i class="fas fa-tint" style="color: var(--info-color);"></i> استهلاك الماء (طن)
            </h4>
            <canvas id="consumptionChart" style="max-height: 300px;"></canvas>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h3 style="margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px;">عمليات سريعة</h3>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="subscribers.php?action=add" class="btn btn-primary" style="background: var(--primary-color); text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-user-plus"></i> إضافة مشترك
            </a>
            <a href="readings.php" class="btn btn-primary" style="background: var(--success-color); text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-edit"></i> تسجيل القراءات
            </a>
            <a href="payments.php" class="btn btn-primary" style="background: var(--warning-color); color: #333; text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-money-bill-wave"></i> استخلاص فاتورة
            </a>
        </div>
    </div>
</div>

<?php
// --- Data Fetching for Charts ---
$months = [];
$revenueData = [];
$expensesData = [];
$consumptionData = [];

// Generate fixed 12 months for the CURRENT YEAR (Jan to Dec)
$currentYear = date('Y');
for ($i = 1; $i <= 12; $i++) {
    $months[] = sprintf("%d-%02d", $currentYear, $i);
}

// Arabic Month Names (Fixed list)
$arabicMonthNames = [
    '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
    '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
    '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
];

try {
    // 1. Revenue (Invoices/Billed) - Aligned with Financial Report in tools.php
    // We now fetch per 'Reading Month' instead of 'Payment Date' to match the user's report expectation.
    $revStmt = $pdo->prepare("
        SELECT CONCAT(mr.year, '-', LPAD(mr.month, 2, '0')) as m, SUM(i.total_amount) as total 
        FROM invoices i
        JOIN meter_readings mr ON i.reading_id = mr.id 
        WHERE mr.year = ? 
        GROUP BY m
    ");
    $revStmt->execute([$currentYear]);
    $revRaw = $revStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // 2. Expenses - for Current Year
    $expRaw = [];
    try {
        $expStmt = $pdo->prepare("SELECT CONCAT(year, '-', LPAD(month, 2, '0')) as m, SUM(amount) as total FROM expenses WHERE year = ? GROUP BY m");
        $expStmt->execute([$currentYear]);
        $expRaw = $expStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch(PDOException $e) { /* ignore */ }

    // 3. Consumption - for Current Year
    $consStmt = $pdo->prepare("SELECT CONCAT(year, '-', LPAD(month, 2, '0')) as m, SUM(current_reading - previous_reading) as total FROM meter_readings WHERE year = ? GROUP BY m");
    $consStmt->execute([$currentYear]);
    $consRaw = $consStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Align data with Labels
    foreach ($months as $m) {
        $revenueData[] = $revRaw[$m] ?? 0;
        $expensesData[] = $expRaw[$m] ?? 0;
        $consumptionData[] = $consRaw[$m] ?? 0;
    }

} catch (PDOException $e) {
    // Fail silently
}
?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Global Defaults for Premium Look
    Chart.defaults.font.family = "'Cairo', 'Roboto', sans-serif";
    Chart.defaults.color = '#64748b';
    Chart.defaults.scale.grid.color = '#f1f5f9';
    Chart.defaults.scale.grid.borderColor = 'transparent';

    const labels = <?php 
        $arLabels = array_map(function($m) use ($arabicMonthNames) {
            $parts = explode('-', $m);
            $monthNum = $parts[1]; // '01', '02', etc.
            return ($arabicMonthNames[$monthNum] ?? $m) . ' ' . $parts[0];
        }, $months);
        echo json_encode($arLabels); 
    ?>;
    
    // --- Helper to create Gradients ---
    function createGradient(ctx, colorStart, colorEnd) {
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, colorStart);
        gradient.addColorStop(1, colorEnd);
        return gradient;
    }

    // --- Financial Chart (Bar) ---
    const ctxFin = document.getElementById('financialChart').getContext('2d');
    const gradIncome = createGradient(ctxFin, '#10b981', 'rgba(16, 185, 129, 0.2)');
    const gradExpense = createGradient(ctxFin, '#ef4444', 'rgba(239, 68, 68, 0.2)');

    new Chart(ctxFin, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'المداخيل',
                    data: <?php echo json_encode($revenueData); ?>,
                    backgroundColor: gradIncome,
                    borderColor: '#10b981',
                    borderWidth: 0,
                    borderRadius: 8,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                },
                {
                    label: 'المصاريف',
                    data: <?php echo json_encode($expensesData); ?>,
                    backgroundColor: gradExpense,
                    borderColor: '#ef4444',
                    borderWidth: 0,
                    borderRadius: 8,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { 
                    position: 'top',
                    align: 'end',
                    labels: { usePointStyle: true, boxWidth: 8, font: { size: 12 } }
                },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.95)',
                    titleColor: '#1e293b',
                    bodyColor: '#475569',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 10,
                    displayColors: true,
                    boxPadding: 4
                }
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    grid: { borderDash: [5, 5] },
                    ticks: { callback: function(value) { return value + ' DH'; } }
                },
                x: {
                    grid: { display: false }
                }
            },
            interaction: {
                mode: 'index',
                intersect: false,
            },
        }
    });

    // --- Consumption Chart (Smooth Line with Glow) ---
    const ctxCons = document.getElementById('consumptionChart').getContext('2d');
    const gradCons = createGradient(ctxCons, 'rgba(59, 130, 246, 0.5)', 'rgba(59, 130, 246, 0.0)');

    new Chart(ctxCons, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'الاستهلاك (طن)',
                data: <?php echo json_encode($consumptionData); ?>,
                borderColor: '#3b82f6',
                backgroundColor: gradCons,
                borderWidth: 3,
                tension: 0.4, // Smooth curves
                fill: true,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#3b82f6',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 8,
                pointHoverBorderWidth: 3,
                pointHoverBackgroundColor: '#3b82f6',
                pointHoverBorderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.9)',
                    titleColor: '#1e293b',
                    bodyColor: '#3b82f6',
                    borderColor: '#e2e8f0',
                    borderWidth: 1,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' طن';
                        }
                    }
                }
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    grid: { borderDash: [5, 5] }
                },
                x: {
                    grid: { display: false }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index',
            },
        }
    });
</script>

<?php 
// إغلاق الـ main والـ container الموجودين في header.php
?>
        </main>
    </div> <!-- End app-container -->
</body>
</html>

<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
if (isset($_SESSION['reading_message'])) {
    $message = $_SESSION['reading_message'];
    unset($_SESSION['reading_message']);
}

// 1. معالجة حفظ القراءات عند الضغط على الزر
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_readings'])) {
    try {
        $readingDate = $_POST['reading_date'];
        $month = date('m', strtotime($readingDate));
        $year = date('Y', strtotime($readingDate));
        $savedCount = 0;
        $douarId = $_GET['douar_id'] ?? '';

        $pdo->beginTransaction();

        foreach ($_POST['readings'] as $subId => $consumptionInput) {
            // تجاوز الحقول الفارغة
            if ($consumptionInput === '') continue;

            $prevReading = $_POST['prev_readings'][$subId];
            $consumption = floatval($consumptionInput);
            
            // حساب القراءة الحالية بناءً على الاستهلاك المدخل
            $currentReading = $prevReading + $consumption;

            // إدخال القراءة في قاعدة البيانات
            $stmt = $pdo->prepare("INSERT INTO meter_readings 
                (subscriber_id, reading_date, previous_reading, current_reading, month, year, reader_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $subId,
                $readingDate,
                $prevReading,
                $currentReading,
                $month,
                $year,
                $_SESSION['user_id'] ?? 1
            ]);
            
            $savedCount++;
        }

        $pdo->commit();
        $_SESSION['reading_message'] = "<div class='alert alert-success'>✅ تم حفظ $savedCount قراءة/قراءات بنجاح.</div>";
        header("Location: readings.php" . ($douarId ? "?douar_id=$douarId" : ""));
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['reading_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء الحفظ: " . $e->getMessage() . "</div>";
        header("Location: readings.php" . ($douarId ? "?douar_id=$douarId" : ""));
        exit;
    }
}

// 2. حذف قراءة
if (isset($_GET['delete_reading'])) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['reading_message'] = "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية الحذف.</div>";
    } else {
        $delId = intval($_GET['delete_reading']);
        
        // التحقق مما إذا كانت القراءة مرتبطة بفاتورة
        $checkStmt = $pdo->prepare("SELECT id FROM invoices WHERE reading_id = ?");
        $checkStmt->execute([$delId]);
        if ($checkStmt->fetch()) {
            $_SESSION['reading_message'] = "<div class='alert alert-danger'>❌ لا يمكن حذف هذه القراءة لأنها مرتبطة بفاتورة صادرة. يجب حذف الفاتورة أولاً.</div>";
        } else {
            $stmt = $pdo->prepare("DELETE FROM meter_readings WHERE id = ?");
            if ($stmt->execute([$delId])) {
                $_SESSION['reading_message'] = "<div class='alert alert-success'>🗑️ تم حذف القراءة بنجاح.</div>";
            }
        }
    }
    header("Location: readings.php");
    exit;
}

// 3. تعديل قراءة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_reading_submit'])) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['reading_message'] = "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية التعديل.</div>";
    } else {
        $readingId = intval($_POST['edit_id']);
        $newConsumption = floatval($_POST['edit_consumption']);
        $preReading = floatval($_POST['edit_prev']);
        $newCurrent = $preReading + $newConsumption;
        $newDate = $_POST['edit_date'];
        
        $stmt = $pdo->prepare("UPDATE meter_readings SET current_reading = ?, reading_date = ? WHERE id = ?");
        if ($stmt->execute([$newCurrent, $newDate, $readingId])) {
            $_SESSION['reading_message'] = "<div class='alert alert-success'>✅ تم تحديث القراءة بنجاح.</div>";
        } else {
            $_SESSION['reading_message'] = "<div class='alert alert-danger'>❌ حدث خطأ أثناء التحديث.</div>";
        }
    }
    header("Location: readings.php");
    exit;
}

$currentPage = 'readings';
$pageTitle = 'تسجيل العدادات';
require_once 'includes/header.php';

$douars = $pdo->query("SELECT * FROM douars")->fetchAll();
$selectedDouar = $_GET['douar_id'] ?? '';

// 3. جلب المشتركين حسب الدوار المختار
$subscribers = [];
if ($selectedDouar) {
    // استعلام ذكي يجلب المشترك + آخر قراءة مسجلة له (لتكون هي القراءة السابقة)
    $sql = "
        SELECT s.*, d.name_ar as douar_name,
               COALESCE(
                   (SELECT current_reading 
                    FROM meter_readings mr 
                    WHERE mr.subscriber_id = s.id 
                    ORDER BY mr.reading_date DESC LIMIT 1), 
               0) as last_reading
        FROM subscribers s
        LEFT JOIN douars d ON s.douar_id = d.id
        WHERE s.douar_id = ? AND s.status = 'active'
        ORDER BY CAST(s.subscription_number AS UNSIGNED) ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$selectedDouar]);
    $subscribers = $stmt->fetchAll();
}
?>

<div class="page-header">
    <h2><i class="fas fa-tachometer-alt"></i> تسجيل استهلاك العدادات</h2>
</div>

<?php echo $message; ?>

<!-- صندوق اختيار الدوار -->
<div class="card" style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); margin-bottom: 20px;">
    <form method="GET" action="" style="display: flex; gap: 15px; align-items: end;">
        <div class="form-group" style="flex: 1; margin-bottom: 0;">
            <label for="douar_id" style="font-weight: bold;">اختر الدوار لإدخال القراءات:</label>
            <select name="douar_id" id="douar_id" class="form-control" onchange="this.form.submit()">
                <option value="">-- اختر --</option>
                <?php foreach ($douars as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo $selectedDouar == $d['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($d['name_ar']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex: 2;"></div> <!-- مسافة فارغة -->
    </form>
</div>

<?php if ($selectedDouar && count($subscribers) > 0): ?>
    <form method="POST" action="">
        <div class="card" style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); overflow-x: auto;">
            
            <div style="margin-bottom: 20px; display: flex; gap: 20px; align-items: center; justify-content: space-between; background: #f0f7ff; padding: 15px; border-radius: 8px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <label style="font-weight: bold; white-space: nowrap;">تاريخ القراءة:</label>
                    <input type="date" name="reading_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" style="width: auto;" required>
                </div>
                
                <div style="display: flex; align-items: center; gap: 10px; flex-grow: 1; max-width: 400px;">
                    <i class="fas fa-search" style="color: var(--text-muted);"></i>
                    <input type="text" id="tableSearchInput" onkeyup="filterTable()" class="form-control" placeholder="ابحث بالاسم أو رقم العقدة..." style="width: 100%;">
                </div>
            </div>

            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--primary-dark); color: white;">
                        <th style="padding: 12px; border-radius: 0 8px 8px 0; text-align: center;">رقم العقدة</th>
                        <th style="padding: 12px; text-align: center;">المشترك</th>
                        <th style="padding: 12px; background: #e67e22; text-align: center;">القراءة السابقة</th>
                        <th style="padding: 12px; background: #3498db; border-radius: 8px 0 0 8px; text-align: center;">الاستهلاك (طن)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $sub): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 10px; font-weight: bold; text-align: center;"><?php echo htmlspecialchars($sub['subscription_number']); ?></td>
                        <td style="padding: 10px; text-align: center;">
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($sub['full_name_ar']); ?></div>
                            <small style="color: #999; font-size: 0.75em;"><?php echo htmlspecialchars($sub['douar_name'] ?? 'غير محدد'); ?></small>
                        </td>
                        
                        <!-- القراءة السابقة -->
                        <td style="padding: 10px; font-weight: bold; color: #e67e22; text-align: center;">
                            <?php echo $sub['last_reading']; ?>
                            <input type="hidden" name="prev_readings[<?php echo $sub['id']; ?>]" id="prev_<?php echo $sub['id']; ?>" value="<?php echo $sub['last_reading']; ?>">
                        </td>
                        
                        <!-- إدخال الاستهلاك مباشرة -->
                        <td style="padding: 10px; text-align: center;">
                            <input type="number" 
                                   name="readings[<?php echo $sub['id']; ?>]" 
                                   id="cons_input_<?php echo $sub['id']; ?>" 
                                   class="form-control" 
                                   style="width: 120px; text-align: center; margin: 0 auto; border-color: #3498db; font-weight: bold;"
                                   min="0"
                                   placeholder="0">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top: 20px; text-align: left;">
                <button type="submit" name="save_readings" class="btn btn-primary" style="padding: 12px 30px; font-size: 1.1em;">
                    <i class="fas fa-save"></i> حفظ جميع القراءات
                </button>
            </div>
        </div>
    </form>
    
    <!-- سكريبت بسيط لحساب الاستهلاك فوري -->
    <script>
    function filterTable() {
        const input = document.getElementById('tableSearchInput');
        const filter = input.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }

    // سيتم حساب القراءة الحالية في الخلفية عند الحفظ لضمان سلامة البيانات
    </script>

<?php elseif ($selectedDouar): ?>
    <div class="alert alert-danger">لا يوجد مشتركين في هذا الدوار حالياً.</div>
<?php endif; ?>

<!-- سجل القراءات الأخيرة -->
<div class="card" style="margin-top: 40px; background: white; padding: 25px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm);">
    <h3 style="margin-bottom: 20px; color: var(--primary-dark); border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
        <i class="fas fa-history"></i> سجل القراءات الأخيرة (آخر 20 عملية)
    </h3>
    
    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa; text-align: right; border-bottom: 2px solid #eee;">
                    <th style="padding: 12px;">التاريخ</th>
                    <th style="padding: 12px;">المشترك</th>
                    <th style="padding: 12px;">الرقم</th>
                    <th style="padding: 12px; text-align: center;">سابق</th>
                    <th style="padding: 12px; text-align: center;">حالي</th>
                    <th style="padding: 12px; text-align: center;">استهلاك</th>
                    <th style="padding: 12px; text-align: center;">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recentSql = "SELECT mr.*, s.full_name_ar, s.subscription_number, d.name_ar as douar_name,
                              (SELECT id FROM invoices i WHERE i.reading_id = mr.id) as invoice_id
                              FROM meter_readings mr 
                              JOIN subscribers s ON mr.subscriber_id = s.id 
                              LEFT JOIN douars d ON s.douar_id = d.id
                              ORDER BY mr.created_at DESC LIMIT 20";
                $recentReadings = $pdo->query($recentSql)->fetchAll();
                
                foreach ($recentReadings as $r):
                    $cons = $r['current_reading'] - $r['previous_reading'];
                ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 10px;"><?php echo $r['reading_date']; ?></td>
                    <td style="padding: 10px;">
                        <div style="font-weight: bold;"><?php echo htmlspecialchars($r['full_name_ar']); ?></div>
                        <small style="color: #999; font-size: 0.8em;"><?php echo htmlspecialchars($r['douar_name'] ?? 'غير محدد'); ?></small>
                    </td>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($r['subscription_number']); ?></td>
                    <td style="padding: 10px; text-align: center; color: #777;"><?php echo $r['previous_reading']; ?></td>
                    <td style="padding: 10px; text-align: center; color: #2c3e50; font-weight: bold;"><?php echo $r['current_reading']; ?></td>
                    <td style="padding: 10px; text-align: center; font-weight: bold; color: var(--primary-color);"><?php echo $cons; ?> طن</td>
                    <td style="padding: 10px; text-align: center;">
                        <?php if ($r['invoice_id']): ?>
                            <span title="فاتورة مفلترة" style="color: #ccc; font-size: 0.8em;"><i class="fas fa-file-invoice-dollar"></i> (مفوترة)</span>
                        <?php else: ?>
                            <button onclick='editReading(<?php echo json_encode($r); ?>)' class="btn" style="background: none; border: none; color: #0077b6; cursor: pointer; margin-left: 10px;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete_reading=<?php echo $r['id']; ?>&douar_id=<?php echo $selectedDouar; ?>" onclick="return confirm('حذف هذه القراءة؟');" style="color: red;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal تعديل القراءة -->
<div id="editReadingModal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="background: white; width: 90%; max-width: 400px; padding: 25px; border-radius: 12px; position: relative;">
        <h3 style="margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px;">تعديل القراءة</h3>
        <button onclick="closeEditModal()" style="position: absolute; top: 15px; left: 15px; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        
        <form method="POST">
            <input type="hidden" name="edit_id" id="edit_id">
            <input type="hidden" name="edit_prev" id="edit_prev">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>تاريخ القراءة</label>
                <input type="date" name="edit_date" id="edit_date" class="form-control" required>
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>الاستهلاك (بالطن)</label>
                <input type="number" step="0.01" name="edit_consumption" id="edit_consumption" class="form-control" required min="0">
                <small style="color: #666;">سيتم تحديث القراءة الحالية تلقائياً.</small>
            </div>
            <button type="submit" name="edit_reading_submit" class="btn btn-primary" style="margin-top: 10px; width: 100%;">حفظ التعديلات</button>
        </form>
    </div>
</div>

<script>
    function editReading(r) {
        document.getElementById('edit_id').value = r.id;
        document.getElementById('edit_date').value = r.reading_date;
        document.getElementById('edit_prev').value = r.previous_reading;
        document.getElementById('edit_consumption').value = r.current_reading - r.previous_reading;
        document.getElementById('editReadingModal').style.display = 'flex';
    }
    function closeEditModal() {
        document.getElementById('editReadingModal').style.display = 'none';
    }
    
    // لإغلاق المودال عند الضغط خارجه
    window.onclick = function(event) {
        if (event.target == document.getElementById('editReadingModal')) closeEditModal();
        if (typeof checkDouarModal === 'function') checkDouarModal(event); // if settings modal exists
    }
</script>

<?php 
// إغلاق layout
?>
        </main>
    </div>
</body>
</html>

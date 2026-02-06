<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Ensure we have access
if (!isset($_SESSION['user_id'])) {
    die('Unauthorized access');
}

$selectedItems = [];
$totalOrderAmount = 0;
$orderRef = date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
$orderDate = date('Y-m-d H:i:s');
$isReprint = false;

// --- CASE 1: VIEW/REPRINT EXISTING ORDER (GET) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $orderId = intval($_GET['id']);
    
    // Fetch Order
    $stmt = $pdo->prepare("SELECT * FROM purchase_orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if ($order) {
        $orderRef = $order['order_ref'];
        $orderDate = $order['created_at'];
        $orderType = $order['order_type'] ?? 'material';
        $isReprint = true;
        
        // Fetch Items
        $stmtItems = $pdo->prepare("SELECT * FROM purchase_order_items WHERE order_id = ?");
        $stmtItems->execute([$orderId]);
        $dbItems = $stmtItems->fetchAll();
        
        foreach ($dbItems as $dbItem) {
            $selectedItems[] = [
                'name'  => $dbItem['name'],
                'unit'  => $dbItem['note'],
                'qty'   => $dbItem['qty'],
                'price' => floatval($dbItem['unit_price'])
            ];
            $totalOrderAmount += ($dbItem['qty'] * $dbItem['unit_price']);
        }
    } else {
        die("Order not found");
    }
}

// --- CASE 2: NEW ORDER SUBMISSION (POST) ---
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Determine Date from User Selection or Default to detailed current time
    $pYear = isset($_POST['order_year']) ? intval($_POST['order_year']) : date('Y');
    $pMonth = isset($_POST['order_month']) ? intval($_POST['order_month']) : date('n');
    $orderType = isset($_POST['order_type']) ? $_POST['order_type'] : 'material';
    
    // Safely construct timestamp preserving current time but changing Y/M
    // Fix: Always use the 1st day of the selected month as requested
    $dayToUse = 1;
    
    // mktime(hour, minute, second, month, day, year)
    $orderDate = date("Y-m-d H:i:s", mktime(date('H'), date('i'), date('s'), $pMonth, $dayToUse, $pYear));

    // NEW FORMAT (From dynamic rows)
    if (isset($_POST['items']) && is_array($_POST['items'])) {
        foreach ($_POST['items'] as $item) {
            if (!empty($item['name'])) {
                $qty = (isset($item['qty']) && $item['qty'] > 0) ? intval($item['qty']) : 1;
                $rowPrice = isset($item['price']) ? floatval($item['price']) : 0;
                $note = !empty($item['note']) ? $item['note'] : '-';
                
                $selectedItems[] = [
                    'name'  => $item['name'],
                    'unit'  => $note,
                    'qty'   => $qty,
                    'price' => $rowPrice
                ];
                $totalOrderAmount += ($qty * $rowPrice);
            }
        }
    } 

    if (empty($selectedItems)) {
        echo "<script>alert('الرجاء إضافة مادة واحدة على الأقل'); window.close();</script>";
        exit;
    }

    // --- SAVE TO DB ---
    try {
        $pdo->beginTransaction();

        // 1. Insert Order Header with Custom Date and Type
        $stmtOrder = $pdo->prepare("INSERT INTO purchase_orders (order_ref, total_amount, items_count, order_type, created_at) VALUES (?, ?, ?, ?, ?)");
        $stmtOrder->execute([$orderRef, $totalOrderAmount, count($selectedItems), $orderType, $orderDate]);
        $newOrderId = $pdo->lastInsertId();

        // 2. Insert Order Items
        $stmtItem = $pdo->prepare("INSERT INTO purchase_order_items (order_id, name, unit_price, qty, note) VALUES (?, ?, ?, ?, ?)");
        foreach ($selectedItems as $item) {
            $stmtItem->execute([$newOrderId, $item['name'], $item['price'], $item['qty'], $item['unit']]);
        }

        // 3. Insert Expense Record (For Financial Report) using Selected Month/Year
        if ($totalOrderAmount > 0) {
            $label = ($orderType == 'other') ? "وصل مصاريف" : "طلب شراء";
            $desc = "$label رقم $orderRef";
            $category = ($orderType == 'other') ? 'other' : 'material';
            
            $stmtExp = $pdo->prepare("INSERT INTO expenses (category, month, year, amount, description, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtExp->execute([$category, $pMonth, $pYear, $totalOrderAmount, $desc, $orderDate]);
        }
        
        $pdo->commit();
        
        // Redirect to View Mode to prevent re-submission
        header("Location: print_order.php?id=" . $newOrderId);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error saving order: " . $e->getMessage());
    }
} else {
    // Neither POST nor GET with ID
    die('Invalid Request');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?php echo ($orderType == 'other') ? 'وصل مصاريف متنوعة' : 'طلب شراء معدات (Bon de commande)'; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap');
        
        body { 
            font-family: 'Tajawal', sans-serif; 
            background: #f0f2f5; 
            margin: 0; 
            padding: 20px 0;
            -webkit-print-color-adjust: exact;
        }
        
        .order-container { 
            background: white; 
            width: 210mm; 
            margin: 0 auto; 
            padding: 30px 40px; 
            box-sizing: border-box; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            border-top: 8px solid <?php echo ($orderType == 'other') ? '#34495e' : '#1a5f7a'; ?>;
            min-height: 297mm;
            display: flex;
            flex-direction: column;
        }

        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .logo-box img { 
            width: 100px; 
            height: 100px; 
            object-fit: cover;
            border-radius: 12px;
        }

        .association-info h2 { 
            margin: 0; 
            color: #1a5f7a; 
            font-size: 1.5rem;
        }
        
        .association-info p { 
            margin: 2px 0; 
            color: #666;
            font-size: 0.9rem;
        }

        .order-meta {
            text-align: left;
            background: #f8fbff;
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 3px solid <?php echo ($orderType == 'other') ? '#34495e' : '#1a5f7a'; ?>;
        }
        
        .order-meta p { margin: 3px 0; font-size: 0.85rem; }

        .title { text-align: center; margin-bottom: 30px; }
        .title h1 { 
            margin: 0; 
            color: #333; 
            font-size: 1.8rem;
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

        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 30px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        th { 
            background: <?php echo ($orderType == 'other') ? '#34495e' : '#1a5f7a'; ?>; 
            color: white;
            padding: 12px;
            text-align: center;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        td { 
            padding: 10px 12px; 
            text-align: center; 
            border-bottom: 1px solid #eee;
            color: #444;
            font-size: 0.9rem;
        }

        tr:nth-child(even) { background-color: #fcfdfe; }

        .total-row td {
            background-color: #e9ecef;
            font-weight: bold;
            color: <?php echo ($orderType == 'other') ? '#34495e' : '#1a5f7a'; ?>;
            border-top: 2px solid <?php echo ($orderType == 'other') ? '#34495e' : '#1a5f7a'; ?>;
            font-size: 1.1rem;
        }

        .notes-section {
            background: #fff9f0;
            padding: 15px;
            border-radius: 8px;
            border: 1px dashed #ffd8a8;
            margin-bottom: 40px;
        }

        .footer { 
            display: flex; 
            justify-content: space-between; 
            margin-top: auto; 
            padding-top: 20px;
            padding-bottom: 20px;
        }
        
        .signature-box { 
            width: 220px; 
            text-align: center; 
        }
        
        .signature-line {
            margin-top: 40px;
            border-top: 1px solid #333;
            padding-top: 8px;
            font-weight: bold;
            color: #333;
            font-size: 0.9rem;
        }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            body { background: white; padding: 0; margin: 0; }
            .order-container { 
                box-shadow: none; 
                margin: 0; 
                width: 100%; 
                border-top: 10px solid #1a5f7a !important;
                padding: 15mm;
                min-height: 100vh;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="no-print" style="text-align: center; margin-bottom: 20px; display: flex; justify-content: center; gap: 10px;">
    <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer; background: #1a5f7a; color: white; border: none; border-radius: 5px; font-weight: bold; font-family: 'Tajawal'; display: flex; align-items: center; gap: 8px;">
        <i class="fas fa-print"></i> طباعة الطلب
    </button>
    <a href="tools.php" style="padding: 10px 20px; text-decoration: none; background: #555; color: white; border-radius: 5px; font-weight: bold; font-family: 'Tajawal'; display: flex; align-items: center; gap: 8px;">
        <i class="fas fa-arrow-right"></i> رجوع
    </a>
    <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer; background: #f0f2f5; border: none; border-radius: 5px; font-weight: bold; font-family: 'Tajawal';">إغلاق النافذة</button>
</div>

<div class="order-container">
    <div class="header">
        <div class="logo-box">
             <!-- Logo -->
            <img src="assets/images/logo.png" alt="Logo">
        </div>
        <div class="association-info">
            <h2>جمعية إمي أوڭوك</h2>
            <p>لتسيير الماء الصالح للشرب</p>
            <p>دوار إيمي أوغوك - جماعة تورتيت</p>
            <p style="font-family: monospace; letter-spacing: 1px; font-size: 0.8rem;">A.I.O.E.P</p>
        </div>
        <div class="order-meta">
            <p><strong>الرقم:</strong> <span style="color: #1a5f7a; font-family: monospace; font-weight: bold;"><?php echo $orderRef; ?></span></p>
            <p><strong>التاريخ:</strong> <?php echo date('d/m/Y', strtotime($orderDate)); ?></p>
            <p><strong>الوقت:</strong> <?php echo date('H:i', strtotime($orderDate)); ?></p>
        </div>
    </div>

    <div class="title">
        <?php if ($orderType == 'other'): ?>
            <h1 style="color: #2c3e50;">وصل مصاريف ونفقات متنوعة</h1>
            <p style="color: #7f8c8d; margin-top: 5px; letter-spacing: 1px; font-size: 0.8rem;">BON DE DÉPENSES DIVERSES</p>
        <?php else: ?>
            <h1>طلب شراء لوازم ومعدات</h1>
            <p style="color: #666; margin-top: 5px; letter-spacing: 1px; font-size: 0.8rem;">BON DE COMMANDE</p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">#</th>
                <th style="text-align: right;">البند / الغرض</th>
                <th>الوصف / ملاحظات</th>
                <?php if ($orderType != 'other'): ?>
                    <th style="width: 80px;">الكمية</th>
                    <th style="width: 100px;">ثمن الوحدة</th>
                <?php endif; ?>
                <th style="width: 120px;">المجموع (درهم)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $grandTotal = 0;
            foreach ($selectedItems as $index => $item): 
                $lineTotal = $item['qty'] * $item['price'];
                $grandTotal += $lineTotal;
            ?>
            <tr>
                <td><?php echo $index + 1; ?></td>
                <td style="text-align: right; font-weight: 500;"><?php echo htmlspecialchars($item['name']); ?></td>
                <td style="color: #666;"><?php echo htmlspecialchars($item['unit']); ?></td>
                <?php if ($orderType != 'other'): ?>
                    <td style="font-weight: bold;"><?php echo htmlspecialchars($item['qty']); ?></td>
                    <td><?php echo ($item['price'] > 0) ? number_format($item['price'], 2) : '-'; ?></td>
                <?php endif; ?>
                <td style="font-weight: bold; color: <?php echo ($orderType == 'other') ? '#2c3e50' : '#1a5f7a'; ?>;"><?php echo ($lineTotal > 0) ? number_format($lineTotal, 2) : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
            
            <?php if ($grandTotal > 0): ?>
            <tr class="total-row">
                <td colspan="<?php echo ($orderType == 'other') ? '3' : '5'; ?>" style="text-align: left; padding-left: 20px;">المجموع الكلي</td>
                <td style="text-align: center;"><?php echo number_format($grandTotal, 2); ?> DH</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($orderType != 'other'): ?>
    <div class="notes-section">
        <p style="margin: 0; color: #856404; font-size: 0.9rem;"><strong>ملاحظات هامة:</strong></p>
        <p style="margin: 3px 0 0; color: #856404; font-size: 0.85rem;">
            يرجى توفير هذه المعدات بجودة عالية وفي أقرب الآجال لضمان استمرارية تزويد الدوار بالماء الصالح للشرب.
        </p>
    </div>
    <?php endif; ?>

    <div class="footer">
        <div class="signature-box">
            <div class="signature-line">توقيع الرئيس</div>
        </div>
        <div class="signature-box">
            <div class="signature-line">توقيع أمين المال</div>
        </div>
    </div>
    
    <div style="text-align: center; color: #aaa; font-size: 0.65rem; border-top: 1px solid #f0f0f0; padding-top: 8px;">
        تم إنشاء هذا المستند عبر نظام إدارة جمعية إمي أوڭوك الرقمي - <?php echo date('Y'); ?>
    </div>
</div>

</body>
</html>

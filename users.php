<?php
$currentPage = 'users';
$pageTitle = 'إدارة المستخدمين';
require_once 'includes/header.php';
require_once 'config/db.php';

// التحقق من الصلاحيات (للمدراء فقط)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='alert alert-danger'>⛔ عذراً، لا تملك صلاحية الوصول لهذه الصفحة.</div>";
    echo "</main></div></body></html>";
    exit;
}

$message = '';

// 1. إضافة أو تعديل مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_user']) || isset($_POST['edit_user']))) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $userId = $_POST['user_id'] ?? null;

    if (empty($full_name) || empty($username)) {
        $message = "<div class='alert alert-danger'>الاسم واسم المستخدم مطلوبان.</div>";
    } else {
        try {
            if ($userId) {
                // Update User
                if (!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, role = ?, password = ? WHERE id = ?");
                    $stmt->execute([$full_name, $username, $role, $hashed_password, $userId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?");
                    $stmt->execute([$full_name, $username, $role, $userId]);
                }
                $message = "<div class='alert alert-success'>✅ تم تحديث بيانات المستخدم بنجاح.</div>";
            } else {
                // Add User
                $password = $_POST['password'];
                if (empty($password)) {
                    $message = "<div class='alert alert-danger'>كلمة المرور مطلوبة للمستخدم الجديد.</div>";
                } else {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    if ($stmt->fetch()) {
                        $message = "<div class='alert alert-danger'>❌ اسم المستخدم هذا مستخدم بالفعل.</div>";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$full_name, $username, $hashed_password, $role]);
                        $message = "<div class='alert alert-success'>✅ تم إنشاء المستخدم بنجاح.</div>";
                    }
                }
            }
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>خطأ: " . $e->getMessage() . "</div>";
        }
    }
}

// 2. حذف مستخدم
if (isset($_GET['delete'])) {
    $idToDelete = $_GET['delete'];
    if ($idToDelete == $_SESSION['user_id']) {
        $message = "<div class='alert alert-danger'>⚠️ لا يمكنك حذف حسابك الحالي!</div>";
    } else {
        // التحقق من وجوده وحذفه
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$idToDelete]);
        $message = "<div class='alert alert-success'>🗑️ تم حذف المستخدم بنجاح.</div>";
    }
}

// 3. جلب قائمة المستخدمين
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h2><i class="fas fa-users-cog"></i> إدارة المستخدمين</h2>
    <button onclick="openModal()" class="btn btn-primary" style="width: auto;">
        <i class="fas fa-user-plus"></i> إضافة مستخدم جديد
    </button>
</div>

<?php echo $message; ?>

<div class="card" style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #f8f9fa; border-bottom: 2px solid #ddd;">
                <th style="padding: 12px; text-align: right;">الاسم الكامل</th>
                <th style="padding: 12px; text-align: right;">اسم المستخدم</th>
                <th style="padding: 12px; text-align: center;">الدور / الصلاحية</th>
                <th style="padding: 12px; text-align: center;">تاريخ التسجيل</th>
                <th style="padding: 12px; text-align: center;">إجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px; font-weight: bold;">
                    <?php echo htmlspecialchars($u['full_name']); ?>
                    <?php if ($u['id'] == $_SESSION['user_id']) echo "<small style='color:green'>(أنت)</small>"; ?>
                </td>
                <td style="padding: 12px; font-family: sans-serif;"><?php echo htmlspecialchars($u['username']); ?></td>
                <td style="padding: 12px; text-align: center;">
                    <?php if ($u['role'] === 'admin'): ?>
                        <span style="background: #d4edda; color: #155724; padding: 4px 10px; border-radius: 20px; font-size: 0.85em;">مدير (Admin)</span>
                    <?php else: ?>
                        <span style="background: #e2e3e5; color: #383d41; padding: 4px 10px; border-radius: 20px; font-size: 0.85em;">موظف (Operator)</span>
                    <?php endif; ?>
                </td>
                <td style="padding: 12px; text-align: center; color: #777;">
                    <?php echo date('Y/m/d', strtotime($u['created_at'])); ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <button onclick='editUser(<?php echo json_encode($u); ?>)' class="btn" style="background: #eef7ff; color: #0077b6; padding: 5px 10px; margin-left: 5px; border: none; cursor: pointer;">
                        <i class="fas fa-edit"></i> تعديل
                    </button>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="?delete=<?php echo $u['id']; ?>" onclick="return confirm('هل أنت متأكد من حذف المستخدم <?php echo $u['username']; ?>؟ لا يمكن التراجع عن هذا الإجراء.');" class="btn" style="background: #fee; color: red; padding: 5px 10px; text-decoration: none; border-radius: 4px;">
                            <i class="fas fa-trash-alt"></i> حذف
                        </a>
                    <?php else: ?>
                        <span style="opacity: 0.5; color: #999;">(لا يمكن حذف نفسك)</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- نافذة إضافة مستخدم -->
<div id="userModal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; width: 90%; max-width: 450px; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); position: relative;">
        <h3 style="margin-top: 0; color: var(--primary-dark);">👤 مستخدم جديد</h3>
        <button onclick="closeModal()" style="position: absolute; top: 15px; left: 15px; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        
        <form method="POST">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group">
                <label>الاسم الكامل</label>
                <input type="text" name="full_name" id="edit_full_name" class="form-control" placeholder="مثلاً: محمد أحمد" required>
            </div>
            <div class="form-group">
                <label>اسم الدخول (Username)</label>
                <input type="text" name="username" id="edit_username" class="form-control" required>
            </div>
            <div class="form-group">
                <label id="passLabel">كلمة المرور</label>
                <input type="password" name="password" id="edit_password" class="form-control">
                <small id="passHint" style="display:none; color: #666;">اتركها فارغة إذا كنت لا تريد تغييرها.</small>
            </div>
            <div class="form-group">
                <label>نوع الحساب</label>
                <select name="role" id="edit_role" class="form-control">
                    <option value="operator">موظف (صلاحيات محدودة)</option>
                    <option value="admin">مدير (كامل الصلاحيات)</option>
                </select>
            </div>
            <button type="submit" name="add_user" id="submitBtn" class="btn btn-primary" style="margin-top: 10px;">حفظ وإضافة</button>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('edit_user_id').value = '';
        document.getElementById('edit_full_name').value = '';
        document.getElementById('edit_username').value = '';
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_password').required = true;
        document.getElementById('passHint').style.display = 'none';
        document.getElementById('submitBtn').innerText = 'حفظ وإضافة';
        document.getElementById('submitBtn').name = 'add_user';
        document.getElementById('userModal').style.display = 'flex';
    }
    
    function editUser(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_full_name').value = user.full_name;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_password').required = false;
        document.getElementById('passHint').style.display = 'block';
        document.getElementById('submitBtn').innerText = 'تحديث البيانات';
        document.getElementById('submitBtn').name = 'edit_user';
        document.getElementById('userModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('userModal').style.display = 'none';
    }
    // إغلاق النافذة عند الضغط خارجها
    window.onclick = function(event) {
        var modal = document.getElementById('userModal');
        if (event.target == modal) {
            closeModal();
        }
    }
</script>

<?php 
// إغلاق التخطيط العام
?>
        </main>
    </div>
</body>
</html>

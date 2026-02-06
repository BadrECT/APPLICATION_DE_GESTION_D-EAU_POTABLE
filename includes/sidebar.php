<aside class="sidebar">
    <div class="sidebar-header" style="padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
        <a href="dashboard.php" style="text-decoration: none; color: inherit; display: block;">
            <img src="assets/images/logo.png" alt="Logo" style="width: 80px; height: 80px; border-radius: 50%; background: white; padding: 5px; margin-bottom: 10px; object-fit: cover; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.3s;">
            <h3 style="margin: 0; font-size: 1.2rem;">جمعية إمي أوڭوك</h3>
        </a>
        <small style="color: var(--primary-light); opacity: 0.8;">A.I.O.E.P</small>
    </div>

    <nav class="sidebar-menu" style="padding: 20px 0;">
        <ul style="list-style: none; padding: 0;">
            <!-- القائمة الرئيسية -->
            <li style="margin-bottom: 5px;">
                <a href="dashboard.php" class="<?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>" 
                   style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent; <?php echo ($currentPage == 'dashboard') ? 'background: rgba(255,255,255,0.1); border-right-color: var(--accent-color);' : ''; ?>">
                    <i class="fas fa-home fa-fw" style="margin-left: 10px;"></i> الرئيسية
                </a>
            </li>

            <li style="margin-bottom: 5px;">
                <a href="subscribers.php" class="<?php echo ($currentPage == 'subscribers') ? 'active' : ''; ?>"
                   style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent;">
                    <i class="fas fa-users fa-fw" style="margin-left: 10px;"></i> المشتركين
                </a>
            </li>

            <li style="margin-bottom: 5px;">
                <a href="readings.php" class="<?php echo ($currentPage == 'readings') ? 'active' : ''; ?>"
                   style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent;">
                    <i class="fas fa-tachometer-alt fa-fw" style="margin-left: 10px;"></i> تسجيل العدادات
                </a>
            </li>

            <li style="margin-bottom: 5px;">
                <a href="invoices.php" class="<?php echo ($currentPage == 'invoices') ? 'active' : ''; ?>"
                   style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent;">
                    <i class="fas fa-file-invoice-dollar fa-fw" style="margin-left: 10px;"></i> الفواتير
                </a>
            </li>

            <li style="margin-bottom: 5px;">
                <a href="payments.php" class="<?php echo ($currentPage == 'payments') ? 'active' : ''; ?>"
                   style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent;">
                    <i class="fas fa-cash-register fa-fw" style="margin-left: 10px;"></i> الصندوق
                </a>
            </li>

            <?php if(isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'operator')): ?>
            <li style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 10px;">
                <span style="display: block; padding: 0 20px 10px; font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">الإدارة</span>
                
                <a href="tools.php" class="<?php echo ($currentPage == 'tools') ? 'active' : ''; ?>" style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent; <?php echo ($currentPage == 'tools') ? 'background: rgba(255,255,255,0.1); border-right-color: var(--accent-color);' : ''; ?>">
                    <i class="fas fa-wallet fa-fw" style="margin-left: 10px;"></i> المصاريف وطلب المعدات
                </a>
                
                <?php if($_SESSION['role'] === 'admin'): ?>
                <a href="settings.php" class="<?php echo ($currentPage == 'settings') ? 'active' : ''; ?>" style="display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; border-right: 4px solid transparent; <?php echo ($currentPage == 'settings') ? 'background: rgba(255,255,255,0.1); border-right-color: var(--accent-color);' : ''; ?>">
                    <i class="fas fa-cogs fa-fw" style="margin-left: 10px;"></i> الإعدادات
                </a>
                <?php endif; ?>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

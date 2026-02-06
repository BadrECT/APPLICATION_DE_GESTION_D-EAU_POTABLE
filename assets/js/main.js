document.addEventListener('DOMContentLoaded', function () {
    // جلب العناصر
    const toggleButton = document.querySelector('.toggle-menu'); // Select parent div for easier clicking
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    function toggleSidebar() {
        // التحقق من حجم الشاشة
        if (window.innerWidth <= 768) {
            // Mobile: Toggle 'active'
            sidebar.classList.toggle('active');
            if (overlay) overlay.classList.toggle('active');
        } else {
            // Desktop: Toggle 'collapsed'
            sidebar.classList.toggle('collapsed');
        }
    }

    // زر القائمة
    if (toggleButton && sidebar) {
        toggleButton.addEventListener('click', toggleSidebar);
    }

    // إغلاق القائمة عند النقر على الـ Overlay (Mobile only)
    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }

    // تعديل السلوك عند تغيير حجم النافذة
    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            // Remove mobile classes when switching to desktop
            sidebar.classList.remove('active');
            if (overlay) overlay.classList.remove('active');
        } else {
            // Remove desktop classes when switching to mobile
            sidebar.classList.remove('collapsed');
        }
    });
});

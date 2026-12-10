/**
 * Interaksi Frontend (Vanilla JavaScript)
 * Sistem Informasi Manajemen UKM Olahraga Berbasis Web
 */

document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('appSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('show');
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 992 && document.body.classList.contains('sidebar-open')) {
            closeSidebar();
        }
    });

    // Otomatis tutup sidebar saat link menu diklik pada layar mobile
    const sidebarLinks = document.querySelectorAll('.app-sidebar .sidebar-link, .app-sidebar .sidebar-logout-btn');
    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 992) {
                closeSidebar();
            }
        });
    });

    // Auto-dismiss flash alert setelah 6 detik
    const flashAlert = document.getElementById('flashAlert');
    if (flashAlert) {
        setTimeout(function () {
            flashAlert.style.transition = 'opacity 0.4s ease';
            flashAlert.style.opacity = '0';
            setTimeout(function () {
                if (flashAlert.parentElement) {
                    flashAlert.remove();
                }
            }, 400);
        }, 6000);
    }

    // Preview Gambar Otomatis pada Input File
    const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
    fileInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            const targetId = input.getAttribute('data-preview');
            const previewEl = document.getElementById(targetId);
            if (!previewEl || !input.files || !input.files[0]) return;

            const file = input.files[0];
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewEl.src = e.target.result;
                    previewEl.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // Modal Konfirmasi Logout di Tengah Layar
    const logoutModal = document.getElementById('logoutConfirmModal');
    const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    const logoutTriggers = document.querySelectorAll('[data-logout-trigger]');

    if (logoutModal && logoutTriggers.length > 0) {
        function openLogoutModal(href) {
            if (confirmLogoutBtn && href) {
                confirmLogoutBtn.setAttribute('href', href);
            }
            logoutModal.classList.add('show');
            logoutModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function closeLogoutModal() {
            logoutModal.classList.remove('show');
            logoutModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        logoutTriggers.forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                openLogoutModal(trigger.getAttribute('href'));
            });
        });

        if (cancelLogoutBtn) {
            cancelLogoutBtn.addEventListener('click', closeLogoutModal);
        }

        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) {
                closeLogoutModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && logoutModal.classList.contains('show')) {
                closeLogoutModal();
            }
        });
    }

    // Petunjuk geser horizontal otomatis untuk tabel yang melebar di mobile
    const responsiveTables = document.querySelectorAll('.table-responsive');
    if (responsiveTables.length > 0) {
        const hintEls = [];
        responsiveTables.forEach(function (wrap) {
            if (!wrap.previousElementSibling || !wrap.previousElementSibling.classList.contains('table-scroll-hint')) {
                const hint = document.createElement('div');
                hint.className = 'table-scroll-hint no-print';
                hint.innerHTML = '<span>&#8596; Geser tabel ke samping untuk melihat seluruh kolom</span>';
                wrap.parentNode.insertBefore(hint, wrap);
                hintEls.push({ wrap: wrap, hint: hint });
            }
        });

        function updateTableScrollHints() {
            hintEls.forEach(function (item) {
                const canScroll = item.wrap.scrollWidth > item.wrap.clientWidth + 4;
                item.hint.classList.toggle('is-visible', canScroll);
            });
        }

        updateTableScrollHints();
        window.addEventListener('resize', updateTableScrollHints);
    }
});

/**
 * Helper fitur "Tandai Semua Hadir" pada halaman Absensi Latihan & Program Kerja
 */
function markAllHadir() {
    const hadirRadios = document.querySelectorAll('input[type="radio"][value="Hadir"]');
    hadirRadios.forEach(function (radio) {
        radio.checked = true;
    });
}


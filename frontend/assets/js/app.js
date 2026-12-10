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


            </main>
            <footer class="app-footer no-print" style="padding:18px 24px;border-top:1px solid rgba(255,255,255,0.07);background:rgba(11,19,38,0.5);font-size:12.5px;color:#64748b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>&copy; <?= date('Y') ?> <strong>Sistem Informasi Manajemen UKM Olahraga</strong> &bull; Politeknik Negeri Lampung</div>
                <div>PHP Native &bull; MySQL &bull; Polinela Sport Hub</div>
            </footer>
        </div>
    </div>

    <!-- Modal Konfirmasi Logout (Tengah Layar) -->
    <?php
    $footerBaseUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/ukm-olahraga';
    $appJsHref = function_exists('asset_url') ? asset_url('assets/js/app.js') : ($footerBaseUrl . '/assets/js/app.js?v=1');
    ?>
    <div class="logout-modal-overlay no-print" id="logoutConfirmModal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle" aria-hidden="true">
        <div class="logout-modal-card">
            <div class="logout-modal-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </div>
            <h3 class="logout-modal-title" id="logoutModalTitle">Keluar dari Sistem?</h3>
            <p class="logout-modal-desc">Apakah Anda yakin ingin mengakhiri sesi ini dan keluar dari akun Anda?</p>
            <div class="logout-modal-actions">
                <button type="button" class="logout-btn-cancel" id="cancelLogoutBtn">Batal</button>
                <a href="<?= $footerBaseUrl ?>/auth/logout.php" class="logout-btn-confirm" id="confirmLogoutBtn">Ya, Keluar</a>
            </div>
        </div>
    </div>

    <!-- Script Interaksi Navigasi Mobile & Sidebar -->
    <script src="<?= $appJsHref ?>"></script>
</body>
</html>

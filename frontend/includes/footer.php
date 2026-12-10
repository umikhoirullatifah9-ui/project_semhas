            </main>
            <footer class="app-footer no-print" style="padding:18px 24px;border-top:1px solid rgba(255,255,255,0.07);background:rgba(11,19,38,0.5);font-size:12.5px;color:#64748b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>&copy; <?= date('Y') ?> <strong>Sistem Informasi Manajemen UKM Olahraga</strong> &bull; Politeknik Negeri Lampung</div>
                <div>PHP Native &bull; MySQL &bull; Polinela Sport Hub</div>
            </footer>
        </div>
    </div>

    <!-- Script Interaksi Navigasi Mobile & Sidebar -->
    <?php
    $footerBaseUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/ukm-olahraga';
    $appJsHref = function_exists('asset_url') ? asset_url('assets/js/app.js') : ($footerBaseUrl . '/assets/js/app.js?v=1');
    ?>
    <script src="<?= $appJsHref ?>"></script>
</body>
</html>

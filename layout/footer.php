  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="brand" style="margin-bottom: 12px;">
            <span class="brand-mark" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 18V5l12-2v13"/>
                <circle cx="6" cy="18" r="3"/>
                <circle cx="18" cy="16" r="3"/>
              </svg>
            </span>
            <span class="brand-text">
              <span class="brand-title">MAX LOGISTIK</span>
              <span class="brand-sub">UKM Musik IPB University</span>
            </span>
          </div>
          <p class="text-muted" style="font-size: 14px; max-width: 360px; margin: 0;">
            Platform manajemen inventaris, persewaan alat musik, persetujuan kontrak, dan pemantauan termin pembayaran UKM Musik IPB University.
          </p>
        </div>

        <div>
          <h4 class="footer-title">Proses Bisnis Utama</h4>
          <ul class="footer-links">
            <li><a href="<?= $basePath ?>alat/index.php">Katalog &amp; Kelayakan Alat</a></li>
            <li><a href="<?= $basePath ?>kontrak/index.php">Kontrak &amp; Rincian Sewa</a></li>
            <li><a href="<?= $basePath ?>termin/index.php">Termin &amp; Status Pelunasan</a></li>
          </ul>
        </div>

        <div>
          <h4 class="footer-title">Aksi Cepat</h4>
          <ul class="footer-links">
            <li><a href="<?= $basePath ?>alat/create.php">+ Tambah Alat Musik</a></li>
            <li><a href="<?= $basePath ?>kontrak/create.php">+ Ajukan Kontrak Sewa</a></li>
            <li><a href="<?= $basePath ?>termin/create.php">+ Catat Termin Pembayaran</a></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> MAX Logistik — UKM Musik IPB University</span>
        <span>PHP Native + PostgreSQL (PDO Prepared Statements)</span>
      </div>
    </div>
  </footer>

  <script src="<?= $basePath ?>assets/js/app.js"></script>
</body>
</html>

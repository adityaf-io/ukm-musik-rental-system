# MAX Logistik — Sistem Manajemen Logistik & Persewaan Alat UKM Musik IPB University

Aplikasi web CRUD berbasis **PHP Native + PostgreSQL (PDO Prepared Statements)** untuk Tugas Proyek Fase 4 Mata Kuliah Basis Data.

---

## 1. Proses Bisnis Utama
**Persewaan Alat Musik UKM Musik IPB University**, yang menghubungkan 3 modul inti dalam satu alur transaksi:
1. **Inventaris Alat Musik (`alat_musik`, `kategori_alat`)** — Pencatatan katalog instrumen dan pemantauan status kelayakan (`Layak`, `Perlu Perbaikan`, `Rusak`).
2. **Kontrak & Rincian Sewa (`kontrak_sewa`, `rincian_sewa`)** — Pengajuan kontrak sewa (Mahasiswa Internal / Vendor Eksternal), penambahan item alat yang divalidasi otomatis oleh Trigger PostgreSQL, serta proses *approval* (`Menunggu` → `Disetujui` / `Ditolak`).
3. **Termin Pembayaran (`termin_pembayaran`)** — Pengelolaan cicilan bertahap (maksimal 3 termin per kontrak), verifikasi pelunasan (`Belum` → `Lunas`), rekap sisa tagihan, dan deteksi tunggakan.

---

## 2. Fitur CRUD & Validasi Database
* **Alat Musik (`/alat/`):** Read + filter/pencarian, Create, Update (ubah kategori/status kelayakan), Delete (mendemonstrasikan `ON DELETE RESTRICT` jika alat sudah pernah disewa).
* **Kontrak & Rincian Sewa (`/kontrak/`):** Read, Create, Detail terpadu (tambah/hapus item alat, tombol cepat *Setujui/Tolak*), Update, Delete (mendemonstrasikan `ON DELETE CASCADE` ke `rincian_sewa` dan `termin_pembayaran`).
* **Termin Pembayaran (`/termin/`):** Read + filter (*Semua*, *Belum Lunas*, *Menunggak*, *Lunas*) + Rekap per Kontrak, Create (validasi maks. 3 termin), Update + tombol cepat *Tandai Lunas*, Delete.
* **Demo Trigger & Constraint:**
  * Mencoba menambahkan alat berstatus **Rusak** (misal `Speaker Aktif JBL EON615`) ke rincian sewa akan otomatis ditolak oleh Trigger `trg_cek_kelayakan_alat`.
  * Tanggal selesai < tanggal mulai ditolak oleh `CHECK (tanggal_selesai >= tanggal_mulai)`.
  * Duplikasi alat dalam 1 kontrak atau urutan termin ganda ditolak oleh constraint `UNIQUE`.

---

## 3. Cara Menjalankan Aplikasi

### A. Setup Database PostgreSQL
1. Pastikan layanan **PostgreSQL** sudah berjalan.
2. Buat database baru bernama `sistem_logistik_ukm_musik`:
   ```sql
   CREATE DATABASE sistem_logistik_ukm_musik;
   ```
3. Import / jalankan file [`database/sistem_logistik_ukm_musik.sql`](database/sistem_logistik_ukm_musik.sql) di dalam database tersebut (via DBeaver, pgAdmin, atau `psql`).

### B. Konfigurasi PHP & Koneksi Database
1. Pastikan ekstensi **`pdo_pgsql`** aktif di file `php.ini` (hapus tanda `;` di depan `extension=pdo_pgsql` dan `extension=pgsql`, lalu restart Apache/Laragon jika memakai web server).
2. Buka [`config/db.php`](config/db.php) dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, serta `DB_PASS` dengan akun PostgreSQL lokal Anda (default: user `postgres`, password `postgres`).

### C. Menjalankan Website
* **Cara 1 (PHP Built-in Server — paling cepat):**
  Buka terminal/PowerShell di folder proyek ini, lalu jalankan:
  ```powershell
  php -S localhost:8000
  ```
  Kemudian buka browser ke `http://localhost:8000`.
* **Cara 2 (XAMPP / Laragon):**
  Salin folder `ukm-musik-ipb-logistik` ke `C:\xampp\htdocs\` (XAMPP) atau `C:\laragon\www\` (Laragon), lalu buka `http://localhost/ukm-musik-ipb-logistik/`.

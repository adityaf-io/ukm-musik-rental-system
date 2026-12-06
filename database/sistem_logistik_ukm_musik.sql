-- ============================================================================
-- SISTEM MANAJEMEN LOGISTIK DAN PERSEWAAN ALAT MUSIK
-- UKM MUSIK IPB UNIVERSITY
-- DBMS: PostgreSQL
-- ============================================================================
-- Cara penggunaan:
-- 1. Buat database: CREATE DATABASE sistem_logistik_ukm_musik;
-- 2. Jalankan seluruh skrip ini di dalam database sistem_logistik_ukm_musik.
-- ============================================================================

DROP TABLE IF EXISTS inspeksi_kondisi CASCADE;
DROP TABLE IF EXISTS termin_pembayaran CASCADE;
DROP TABLE IF EXISTS rincian_sewa CASCADE;
DROP TABLE IF EXISTS kontrak_sewa CASCADE;
DROP TABLE IF EXISTS riwayat_tarif_vendor CASCADE;
DROP TABLE IF EXISTS alat_musik CASCADE;
DROP TABLE IF EXISTS kategori_alat CASCADE;
DROP TABLE IF EXISTS pengurus_logistik CASCADE;
DROP TABLE IF EXISTS vendor_eksternal CASCADE;
DROP TABLE IF EXISTS mahasiswa_internal CASCADE;
DROP TABLE IF EXISTS pihak_transaksi CASCADE;

-- 1. PIHAK_TRANSAKSI
CREATE TABLE pihak_transaksi (
    pihak_id     SERIAL PRIMARY KEY,
    nama         VARCHAR(100) NOT NULL,
    nomor_kontak VARCHAR(15)  NOT NULL UNIQUE,
    alamat       VARCHAR(200)
);

-- 2. MAHASISWA_INTERNAL (Subclass)
CREATE TABLE mahasiswa_internal (
    pihak_id      INT PRIMARY KEY,
    nim           VARCHAR(15) NOT NULL UNIQUE,
    program_studi VARCHAR(50) NOT NULL,
    CONSTRAINT fk_mahasiswa_pihak FOREIGN KEY (pihak_id)
        REFERENCES pihak_transaksi(pihak_id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 3. VENDOR_EKSTERNAL (Subclass)
CREATE TABLE vendor_eksternal (
    pihak_id        INT PRIMARY KEY,
    npwp            VARCHAR(20)  NOT NULL UNIQUE,
    nama_perusahaan VARCHAR(100) NOT NULL,
    CONSTRAINT fk_vendor_pihak FOREIGN KEY (pihak_id)
        REFERENCES pihak_transaksi(pihak_id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 4. PENGURUS_LOGISTIK (Relasi Rekursif)
CREATE TABLE pengurus_logistik (
    staf_id       SERIAL PRIMARY KEY,
    nama_lengkap  VARCHAR(100) NOT NULL,
    jabatan       VARCHAR(50)  NOT NULL,
    supervisor_id INT,
    CONSTRAINT fk_pengurus_supervisor FOREIGN KEY (supervisor_id)
        REFERENCES pengurus_logistik(staf_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_bukan_supervisor_sendiri CHECK (supervisor_id <> staf_id)
);

-- 5. KATEGORI_ALAT
CREATE TABLE kategori_alat (
    kategori_id   SERIAL PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    deskripsi     TEXT
);

-- 6. ALAT_MUSIK
CREATE TABLE alat_musik (
    alat_id          SERIAL PRIMARY KEY,
    nama_alat        VARCHAR(100) NOT NULL,
    status_kelayakan VARCHAR(20)  NOT NULL DEFAULT 'Layak',
    kategori_id      INT          NOT NULL,
    CONSTRAINT chk_status_kelayakan
        CHECK (status_kelayakan IN ('Layak', 'Perlu Perbaikan', 'Rusak')),
    CONSTRAINT fk_alat_kategori FOREIGN KEY (kategori_id)
        REFERENCES kategori_alat(kategori_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 7. RIWAYAT_TARIF_VENDOR (Entitas Temporal)
CREATE TABLE riwayat_tarif_vendor (
    tarif_id        SERIAL PRIMARY KEY,
    tanggal_mulai   DATE           NOT NULL,
    tanggal_selesai DATE,
    tarif_sewa      NUMERIC(12, 2) NOT NULL,
    kategori_id     INT            NOT NULL,
    vendor_id       INT            NOT NULL,
    CONSTRAINT chk_tarif_nonnegatif CHECK (tarif_sewa >= 0),
    CONSTRAINT chk_tarif_tanggal CHECK (tanggal_selesai >= tanggal_mulai),
    CONSTRAINT uq_tarif_periode UNIQUE (vendor_id, kategori_id, tanggal_mulai),
    CONSTRAINT fk_tarif_kategori FOREIGN KEY (kategori_id)
        REFERENCES kategori_alat(kategori_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tarif_vendor FOREIGN KEY (vendor_id)
        REFERENCES vendor_eksternal(pihak_id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 8. KONTRAK_SEWA
CREATE TABLE kontrak_sewa (
    kontrak_id      SERIAL PRIMARY KEY,
    tanggal_mulai   DATE           NOT NULL,
    tanggal_selesai DATE           NOT NULL,
    status_approval VARCHAR(20)    NOT NULL DEFAULT 'Menunggu',
    total_biaya     NUMERIC(12, 2) NOT NULL DEFAULT 0,
    pihak_id        INT            NOT NULL,
    staf_id         INT            NOT NULL,
    CONSTRAINT chk_tanggal_kontrak CHECK (tanggal_selesai >= tanggal_mulai),
    CONSTRAINT chk_total_biaya CHECK (total_biaya >= 0),
    CONSTRAINT chk_status_approval
        CHECK (status_approval IN ('Menunggu', 'Disetujui', 'Ditolak')),
    CONSTRAINT fk_kontrak_pihak FOREIGN KEY (pihak_id)
        REFERENCES pihak_transaksi(pihak_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_kontrak_staf FOREIGN KEY (staf_id)
        REFERENCES pengurus_logistik(staf_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 9. RINCIAN_SEWA (Relasi M:N)
CREATE TABLE rincian_sewa (
    rincian_id SERIAL PRIMARY KEY,
    jumlah     INT NOT NULL DEFAULT 1,
    kontrak_id INT NOT NULL,
    alat_id    INT NOT NULL,
    CONSTRAINT chk_jumlah_positif CHECK (jumlah > 0),
    CONSTRAINT uq_rincian_kontrak_alat UNIQUE (kontrak_id, alat_id),
    CONSTRAINT fk_rincian_kontrak FOREIGN KEY (kontrak_id)
        REFERENCES kontrak_sewa(kontrak_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rincian_alat FOREIGN KEY (alat_id)
        REFERENCES alat_musik(alat_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 10. TERMIN_PEMBAYARAN (Entitas Lemah)
CREATE TABLE termin_pembayaran (
    termin_id           SERIAL PRIMARY KEY,
    urutan_termin       INT            NOT NULL,
    nominal             NUMERIC(12, 2) NOT NULL,
    tanggal_jatuh_tempo DATE           NOT NULL,
    status_lunas        VARCHAR(10)    NOT NULL DEFAULT 'Belum',
    kontrak_id          INT            NOT NULL,
    CONSTRAINT chk_urutan_termin CHECK (urutan_termin > 0),
    CONSTRAINT chk_nominal_termin CHECK (nominal > 0),
    CONSTRAINT chk_status_lunas CHECK (status_lunas IN ('Belum', 'Lunas')),
    CONSTRAINT uq_termin_kontrak UNIQUE (kontrak_id, urutan_termin),
    CONSTRAINT fk_termin_kontrak FOREIGN KEY (kontrak_id)
        REFERENCES kontrak_sewa(kontrak_id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 11. INSPEKSI_KONDISI (Entitas Dependen)
CREATE TABLE inspeksi_kondisi (
    inspeksi_id     SERIAL PRIMARY KEY,
    kondisi_awal    TEXT           NOT NULL,
    kondisi_akhir   TEXT,
    biaya_kerusakan NUMERIC(12, 2) NOT NULL DEFAULT 0,
    rincian_id      INT            NOT NULL,
    staf_id         INT            NOT NULL,
    CONSTRAINT chk_biaya_kerusakan CHECK (biaya_kerusakan >= 0),
    CONSTRAINT fk_inspeksi_rincian FOREIGN KEY (rincian_id)
        REFERENCES rincian_sewa(rincian_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inspeksi_staf FOREIGN KEY (staf_id)
        REFERENCES pengurus_logistik(staf_id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ============================================================================
-- INDEX UNTUK OPTIMASI QUERY
-- ============================================================================
CREATE INDEX idx_alat_kategori   ON alat_musik(kategori_id);
CREATE INDEX idx_alat_status     ON alat_musik(status_kelayakan);
CREATE INDEX idx_kontrak_pihak   ON kontrak_sewa(pihak_id);
CREATE INDEX idx_kontrak_tanggal ON kontrak_sewa(tanggal_mulai, tanggal_selesai);
CREATE INDEX idx_rincian_alat    ON rincian_sewa(alat_id);
CREATE INDEX idx_termin_status   ON termin_pembayaran(status_lunas, tanggal_jatuh_tempo);
CREATE INDEX idx_inspeksi_rincian ON inspeksi_kondisi(rincian_id);

-- ============================================================================
-- TRIGGER VALIDASI KELAYAKAN ALAT
-- ============================================================================
CREATE OR REPLACE FUNCTION cek_kelayakan_alat()
RETURNS TRIGGER AS $$
DECLARE
    status_alat VARCHAR(20);
BEGIN
    SELECT status_kelayakan INTO status_alat
    FROM alat_musik WHERE alat_id = NEW.alat_id;

    IF status_alat = 'Rusak' THEN
        RAISE EXCEPTION 'Alat (id=%) berstatus Rusak dan tidak boleh disewakan', NEW.alat_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cek_kelayakan_alat
BEFORE INSERT OR UPDATE ON rincian_sewa
FOR EACH ROW EXECUTE FUNCTION cek_kelayakan_alat();

-- ============================================================================
-- DATA CONTOH (SEED DATA FASE 3)
-- ============================================================================
INSERT INTO pihak_transaksi (nama, nomor_kontak, alamat) VALUES
('Raka Aditya Putra',  '08121110001', 'Asrama Putra Sylva, Dramaga, Bogor'),
('Nadia Salsabila',    '08121110002', 'Perumahan Dramaga Cantik, Bogor'),
('Farhan Maulana',     '08121110003', 'Babakan Raya, Dramaga, Bogor'),
('Citra Ayuningtyas',  '08121110004', 'Babakan Lebak, Dramaga, Bogor'),
('Dimas Prakoso',      '08121110005', 'Asrama Putra Sylva, Dramaga, Bogor'),
('Hendra Wijaya',      '08121120001', 'Jl. Raya Pajajaran No. 12, Bogor'),
('Maya Kusuma',        '08121120002', 'Jl. Dewi Sartika No. 45, Depok'),
('Budi Santoso',       '08121120003', 'Jl. Ahmad Yani No. 8, Bogor'),
('Lestari Wulandari',  '08121120004', 'Jl. Margonda Raya No. 101, Depok'),
('Arif Rahman',        '08121120005', 'Jl. Raya Tajur No. 27, Bogor');

INSERT INTO mahasiswa_internal (pihak_id, nim, program_studi) VALUES
(1, 'M0403251201', 'Ilmu Komputer'),
(2, 'G5401251034', 'Statistika'),
(3, 'A2401251017', 'Agribisnis'),
(4, 'C5401251052', 'Teknologi Pangan'),
(5, 'M0403251233', 'Ilmu Komputer');

INSERT INTO vendor_eksternal (pihak_id, npwp, nama_perusahaan) VALUES
(6,  '0123456789012001', 'CV Nada Sejahtera'),
(7,  '0123456789012002', 'PT Harmoni Audio Pro'),
(8,  '0123456789012003', 'Bogor Music Rental'),
(9,  '0123456789012004', 'Sinar Stage & Sound'),
(10, '0123456789012005', 'Melodi Jaya Sewa Alat');

INSERT INTO pengurus_logistik (nama_lengkap, jabatan, supervisor_id) VALUES
('Bagas Setiawan',  'Ketua Divisi Logistik',       NULL),
('Salma Rahmawati', 'Wakil Ketua Divisi Logistik', 1),
('Rizky Ananda',    'Staf Inventaris',             2),
('Putri Maharani',  'Staf Peminjaman',             2),
('Yoga Pratama',    'Staf Perawatan',              2);

INSERT INTO kategori_alat (nama_kategori, deskripsi) VALUES
('Gitar dan Bass',   'Gitar akustik, gitar elektrik, dan bass'),
('Drum dan Perkusi', 'Drum set, cajon, dan alat perkusi lain'),
('Keyboard',         'Keyboard, piano digital, dan synthesizer'),
('Alat Gesek',       'Biola, viola, dan cello'),
('Sound System',     'Mixer, speaker, mikrofon, dan perlengkapan audio');

INSERT INTO alat_musik (nama_alat, status_kelayakan, kategori_id) VALUES
('Gitar Akustik Yamaha F310', 'Layak',           1),
('Bass Elektrik Ibanez GSR200', 'Layak',         1),
('Drum Set Pearl Roadshow',   'Layak',           2),
('Cajon Meinl Headliner',     'Layak',           2),
('Keyboard Yamaha PSR-E373',  'Layak',           3),
('Biola Cremona SV-75',       'Perlu Perbaikan', 4),
('Mixer Behringer X1204USB',  'Layak',           5),
('Speaker Aktif JBL EON615',  'Rusak',           5);

INSERT INTO riwayat_tarif_vendor (tanggal_mulai, tanggal_selesai, tarif_sewa, kategori_id, vendor_id) VALUES
('2026-01-01', '2026-06-30', 75000.00,  1, 6),
('2026-07-01', NULL,         80000.00,  1, 6),
('2026-01-01', NULL,         250000.00, 2, 7),
('2026-03-01', NULL,         500000.00, 5, 8),
('2026-01-01', '2026-12-31', 120000.00, 3, 9),
('2026-02-01', NULL,         90000.00,  4, 10);

INSERT INTO kontrak_sewa (tanggal_mulai, tanggal_selesai, status_approval, total_biaya, pihak_id, staf_id) VALUES
('2026-11-02', '2026-11-05', 'Disetujui', 300000.00, 1, 3),
('2026-11-10', '2026-11-12', 'Disetujui', 200000.00, 2, 4),
('2026-11-15', '2026-11-18', 'Disetujui', 450000.00, 3, 3),
('2026-11-20', '2026-11-22', 'Menunggu',  150000.00, 4, 4),
('2026-11-25', '2026-11-27', 'Disetujui', 600000.00, 7, 1),
('2026-11-28', '2026-11-30', 'Ditolak',   100000.00, 5, 3);

INSERT INTO rincian_sewa (kontrak_id, alat_id, jumlah) VALUES
(1, 1, 1),
(1, 2, 1),
(2, 5, 1),
(3, 3, 1),
(3, 7, 1),
(4, 4, 2),
(5, 5, 1),
(6, 1, 1);

INSERT INTO termin_pembayaran (kontrak_id, urutan_termin, nominal, tanggal_jatuh_tempo, status_lunas) VALUES
(1, 1, 150000.00, '2026-11-02', 'Lunas'),
(1, 2, 150000.00, '2026-11-05', 'Lunas'),
(2, 1, 100000.00, '2026-11-10', 'Lunas'),
(2, 2, 100000.00, '2026-11-12', 'Belum'),
(3, 1, 200000.00, '2026-11-15', 'Lunas'),
(3, 2, 250000.00, '2026-11-18', 'Belum'),
(5, 1, 300000.00, '2026-11-24', 'Belum'),
(5, 2, 300000.00, '2026-11-27', 'Belum');

INSERT INTO inspeksi_kondisi (rincian_id, kondisi_awal, kondisi_akhir, biaya_kerusakan, staf_id) VALUES
(1, 'Baik, senar lengkap dan tidak ada retak', 'Baik, tidak ada kerusakan', 0.00,      3),
(2, 'Baik, jack input berfungsi',              'Baik, goresan kecil pada body', 0.00,  3),
(3, 'Baik, seluruh tuts berfungsi',            'Dua tuts macet',            150000.00, 4),
(4, 'Baik, lengkap dengan hardware',           'Kulit snare robek',         250000.00, 3),
(5, 'Baik, seluruh channel berfungsi',         NULL,                        0.00,      4);

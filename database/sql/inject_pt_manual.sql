-- ============================================================================
--  Injeksi paket Personal Trainer untuk data yang sudah ada
-- ============================================================================
--
--  Kasus: member sudah punya paket PT (dibuat manual / bayar offline) dan
--  sesinya sudah berjalan, tetapi paketnya tidak terhubung ke akun yang
--  dipakai member untuk daftar sendiri di web.
--
--  Skrip ini membuat:
--    1. Order PT lunas (supaya paket punya jejak transaksi & masuk rekap)
--    2. Paket PT aktif yang terhubung ke order tersebut
--    3. Sesi PT yang sudah terpakai (opsional)
--
--  CARA PAKAI
--  ----------
--  1. Isi nilai di blok "PARAMETER" di bawah.
--  2. Jalankan di database production:
--         mysql -u USER -p NAMADB < inject_pt_manual.sql
--     atau tempel isinya di phpMyAdmin > tab SQL.
--  3. Skrip aman dijalankan ulang: kalau paket untuk member itu sudah ada
--     dengan nama paket yang sama, tidak ada yang diduplikasi.
--
--  CATATAN
--  ------
--  - Ganti @member_email dengan email akun yang dipakai member untuk login.
--  - @plan_code harus salah satu kode paket PT di aq_mst_plans
--    (pt_6 / pt_12 / pt_20).
--  - @trainer_gender menentukan PT yang di-assign: ikhwan / akhwat.
--    Kalau dikosongkan (NULL), paket dibiarkan "Menunggu PT".
--  - @sessions_done diisi jumlah sesi yang sudah benar-benar terpakai.
--    Sesi detail (tanggal & jam) diisi di bagian 4.
-- ============================================================================

-- ---------------------------------------------------------------------------
-- PARAMETER — ubah bagian ini
-- ---------------------------------------------------------------------------
SET @member_email   = 'byan7bayanaka@gmail.com';
SET @plan_code      = 'pt_6';
SET @trainer_gender = 'ikhwan';
SET @sessions_done  = 2;
SET @paid_date      = '2026-12-15';   -- tanggal pembayaran diterima
SET @payment_note   = 'Pembayaran tunai/offline, dicatat manual oleh admin';
SET @admin_name     = 'Admin AQWA';

-- ---------------------------------------------------------------------------
-- 0. Validasi: member & paket harus ada
-- ---------------------------------------------------------------------------
SET @user_id = (SELECT id FROM aq_users WHERE email = @member_email LIMIT 1);
SET @plan_id = (SELECT id FROM aq_mst_plans WHERE code = @plan_code AND type = 'pt' LIMIT 1);

SELECT
    IF(@user_id IS NULL,  CONCAT('GAGAL: member ', @member_email, ' tidak ditemukan'),  'OK: member ditemukan')  AS cek_member,
    IF(@plan_id IS NULL,  CONCAT('GAGAL: paket ',  @plan_code,    ' tidak ditemukan'), 'OK: paket ditemukan')   AS cek_paket;

-- Berhenti kalau salah satu tidak ada (hasil 0 baris = lanjut).
SELECT 1 FROM DUAL WHERE @user_id IS NOT NULL AND @plan_id IS NOT NULL;

-- ---------------------------------------------------------------------------
-- 1. Order PT lunas
--    Dilewati kalau sudah ada order PT lunas untuk member + paket ini.
-- ---------------------------------------------------------------------------
SET @order_id = (
    SELECT id FROM aq_orders
    WHERE user_id = @user_id
      AND pt_plan_id = @plan_id
      AND status = 'paid'
    ORDER BY id DESC
    LIMIT 1
);

SET @plan_price = (SELECT COALESCE(promo_price, price) FROM aq_mst_plans WHERE id = @plan_id);
SET @plan_name  = (SELECT name FROM aq_mst_plans WHERE id = @plan_id);

INSERT INTO aq_orders (
    reference, user_id, plan_id, pt_plan_id, pt_amount,
    amount, base_amount, discount, unique_code, fee, total, paid_total,
    payment_status, status, payment_type, payment_method,
    paid_at, verified_at, verified_by_name, admin_note,
    created_at, updated_at
)
SELECT
    CONCAT('AQW-PT-', DATE_FORMAT(@paid_date, '%y%m%d'), '-', UPPER(SUBSTRING(MD5(CONCAT(@user_id, @plan_id, @paid_date)), 1, 6))),
    @user_id, @plan_id, @plan_id, @plan_price,
    @plan_price, @plan_price, 0, NULL, 0, @plan_price, @plan_price,
    'paid', 'paid', 'manual', 'cash',
    @paid_date, CONCAT(@paid_date, ' 00:00:00'), @admin_name, @payment_note,
    CONCAT(@paid_date, ' 00:00:00'), CONCAT(@paid_date, ' 00:00:00')
FROM DUAL
WHERE @order_id IS NULL
  AND @user_id IS NOT NULL
  AND @plan_id IS NOT NULL;

SET @order_id = COALESCE(@order_id, LAST_INSERT_ID());

-- ---------------------------------------------------------------------------
-- 2. Paket PT
--    Dilewati kalau member sudah punya paket dengan nama yang sama.
-- ---------------------------------------------------------------------------
SET @package_id = (
    SELECT id FROM aq_pt_packages
    WHERE user_id = @user_id
      AND package_name = @plan_name
    ORDER BY id DESC
    LIMIT 1
);

SET @trainer_id = (
    SELECT id FROM aq_pt_trainers
    WHERE gender = @trainer_gender AND is_active = 1
    ORDER BY sort_order, id
    LIMIT 1
);

INSERT INTO aq_pt_packages (
    user_id, order_id, plan_id, trainer_id, package_name,
    total_sessions, used_sessions, session_duration_minutes,
    starts_at, expires_at, status, assigned_at, assigned_by, note,
    created_at, updated_at
)
SELECT
    @user_id, @order_id, @plan_id, @trainer_id, @plan_name,
    p.session_count, 0, COALESCE(p.session_duration_minutes, 60),
    @paid_date,
    DATE_ADD(@paid_date, INTERVAL COALESCE(p.validity_months, 3) MONTH),
    IF(@trainer_id IS NULL, 'pending', 'active'),
    IF(@trainer_id IS NULL, NULL, CONCAT(@paid_date, ' 00:00:00')),
    IF(@trainer_id IS NULL, NULL, @admin_name),
    'Paket dibuat manual oleh admin (tanpa checkout online)',
    CONCAT(@paid_date, ' 00:00:00'), CONCAT(@paid_date, ' 00:00:00')
FROM aq_mst_plans p
WHERE p.id = @plan_id
  AND @package_id IS NULL
  AND @user_id IS NOT NULL;

SET @package_id = COALESCE(@package_id, LAST_INSERT_ID());

-- ---------------------------------------------------------------------------
-- 3. Sesi PT yang sudah terpakai
--    Isi daftar sesi di bawah. Nomor sesi dihitung otomatis.
--    Sesi yang sudah ada (nomor sama) tidak diduplikasi.
-- ---------------------------------------------------------------------------
-- Contoh: dua sesi selesai pada 15 & 19 Desember 2026, pukul 10:00-11:00.
INSERT INTO aq_pt_sessions (
    pt_package_id, user_id, trainer_id, session_no,
    session_date, start_time, end_time, duration_minutes,
    sessions_used, status, checked_in_at, checked_out_at,
    checked_in_by, checked_out_by, created_by, created_at, updated_at
)
SELECT
    @package_id, @user_id, @trainer_id, d.session_no,
    d.session_date, d.start_time, d.end_time, 60,
    1, 'done',
    CONCAT(d.session_date, ' ', d.start_time, ':00'),
    CONCAT(d.session_date, ' ', d.end_time, ':00'),
    @admin_name, @admin_name, @admin_name,
    CONCAT(d.session_date, ' ', d.start_time, ':00'),
    CONCAT(d.session_date, ' ', d.end_time, ':00')
FROM (
    SELECT 1 AS session_no, '2026-12-15' AS session_date, '10:00' AS start_time, '11:00' AS end_time
    UNION ALL SELECT 2, '2026-12-19', '10:00', '11:00'
) AS d
WHERE @package_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM aq_pt_sessions s
      WHERE s.pt_package_id = @package_id AND s.session_no = d.session_no
  );

-- ---------------------------------------------------------------------------
-- 4. Hitung ulang kuota terpakai dari sesi yang benar-benar ada
-- ---------------------------------------------------------------------------
UPDATE aq_pt_packages p
SET p.used_sessions = (
        SELECT COALESCE(SUM(s.sessions_used), 0)
        FROM aq_pt_sessions s
        WHERE s.pt_package_id = p.id
          AND s.status IN ('done', 'missed')
    ),
    p.status = CASE
        WHEN p.status = 'cancelled' THEN 'cancelled'
        WHEN (SELECT COALESCE(SUM(s.sessions_used), 0) FROM aq_pt_sessions s
              WHERE s.pt_package_id = p.id AND s.status IN ('done', 'missed')) >= p.total_sessions
            THEN 'completed'
        WHEN p.trainer_id IS NULL THEN 'pending'
        ELSE 'active'
    END,
    p.updated_at = NOW()
WHERE p.id = @package_id;

-- ---------------------------------------------------------------------------
-- 5. Ringkasan hasil
-- ---------------------------------------------------------------------------
SELECT
    u.name                AS member,
    u.member_code         AS kode_member,
    u.email,
    pkg.package_name      AS paket,
    pkg.total_sessions    AS total_sesi,
    pkg.used_sessions     AS terpakai,
    pkg.total_sessions - pkg.used_sessions AS sisa,
    pkg.starts_at,
    pkg.expires_at,
    pkg.status,
    t.name                AS personal_trainer,
    o.reference           AS order_ref,
    o.total               AS nominal
FROM aq_pt_packages pkg
JOIN aq_users u        ON u.id = pkg.user_id
LEFT JOIN aq_pt_trainers t ON t.id = pkg.trainer_id
LEFT JOIN aq_orders o  ON o.id = pkg.order_id
WHERE pkg.id = @package_id;

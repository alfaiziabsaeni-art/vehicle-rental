-- ============================================================================
-- 75 DATABASE TESTING SCENARIOS (SQLite) - RENT VEHICLES MANAGEMENT SYSTEM
-- ============================================================================
-- CARA PAKAI UNTUK SCREENSHOT:
-- 1. Jalankan blok [SETUP UTAMA] 1 kali di awal (tidak perlu di-screenshot).
-- 2. Blok query per nomor (TC-DB-001 s.d. TC-DB-075), lalu Run Query (Ctrl+Shift+Q).
-- 3. Untuk nomor bertanda [FK/CASCADE], ikut blok baris "PRAGMA foreign_keys = ON;"
--    di atasnya pas klik Run Query biar aturan relasi SQLite aktif.
-- 4. Simpan screenshot dengan nama file persis sesuai ID: TC-DB-001.png dst.
-- ============================================================================

-- [SETUP UTAMA - JALANKAN 1X SAJA, TIDAK PERLU DI-SCREENSHOT]
PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO users (name, email, phone, password, role, created_at, updated_at)
VALUES
  ('TC Tenant', 'tc.tenant@test.local', '62899000111', 'hashed_pw', 'tenant', datetime('now'), datetime('now')),
  ('TC Worker', 'tc.worker@test.local', '62899000222', 'hashed_pw', 'field_worker', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO vehicles (name, brand, type, plate_number, transmission, seats, price_per_day, status, created_at, updated_at)
VALUES
  ('TC Avanza', 'Toyota', 'mpv', 'B 9901 TC', 'automatic', 7, 450000, 'available', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, status, qr_token, created_at, updated_at)
VALUES (
  'TC-BOOK-001',
  (SELECT id FROM users WHERE email = 'tc.tenant@test.local'),
  (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'),
  '2026-12-20 09:00:00',
  '2026-12-22 09:00:00',
  900000,
  'confirmed',
  '11111111-1111-4111-8111-111111111111',
  datetime('now'), datetime('now')
);

INSERT OR IGNORE INTO payments (appointment_id, gateway, gateway_order_id, amount, status, expires_at, created_at, updated_at)
VALUES (
  (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'),
  'midtrans',
  'TC-PAY-001',
  900000,
  'pending',
  datetime('now', '+30 minutes'),
  datetime('now'), datetime('now')
);


-- ============================================================================
-- BATCH 1: CONSTRAINT UNIQUE, NOT NULL & DEFAULT VALUE (TC-DB-001 s.d. 015)
-- ============================================================================

-- TC-DB-001 [Positive] Default users.role = 'tenant' -> Expected: role = tenant
INSERT INTO users (name, email, password, created_at, updated_at)
VALUES ('TC Default Role', 'tc.def.role@test.local', 'hashed_pw', datetime('now'), datetime('now'));
SELECT id, name, email, role FROM users WHERE email = 'tc.def.role@test.local';

-- TC-DB-002 [Negative] Tolak users.email duplikat -> Expected: UNIQUE constraint failed: users.email
INSERT INTO users (name, email, password, created_at, updated_at)
VALUES ('TC Duplikat', 'tc.tenant@test.local', 'hashed_pw', datetime('now'), datetime('now'));

-- TC-DB-003 [Negative] Tolak vehicles.plate_number duplikat -> Expected: UNIQUE constraint failed: vehicles.plate_number
INSERT INTO vehicles (name, brand, type, plate_number, price_per_day, created_at, updated_at)
VALUES ('TC Duplikat Plat', 'Toyota', 'mpv', 'B 9901 TC', 400000, datetime('now'), datetime('now'));

-- TC-DB-004 [Negative] Tolak appointments.booking_code duplikat -> Expected: UNIQUE constraint failed: appointments.booking_code
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-001', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-25 09:00:00', '2026-12-26 09:00:00', 450000, datetime('now'), datetime('now'));

-- TC-DB-005 [Negative] Tolak appointments.qr_token duplikat -> Expected: UNIQUE constraint failed: appointments.qr_token
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, qr_token, created_at, updated_at)
VALUES ('TC-BOOK-QR-DUP', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-25 09:00:00', '2026-12-26 09:00:00', 450000, '11111111-1111-4111-8111-111111111111', datetime('now'), datetime('now'));

-- TC-DB-006 [Negative] Tolak payments.gateway_order_id duplikat -> Expected: UNIQUE constraint failed: payments.gateway_order_id
INSERT INTO payments (appointment_id, gateway_order_id, amount, expires_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), 'TC-PAY-001', 900000, datetime('now', '+30 minutes'), datetime('now'), datetime('now'));

-- TC-DB-007 [Negative] Tolak vehicles tanpa price_per_day -> Expected: NOT NULL constraint failed: vehicles.price_per_day
INSERT INTO vehicles (name, brand, type, plate_number, created_at, updated_at)
VALUES ('TC No Price', 'Honda', 'sedan', 'B 9902 TC', datetime('now'), datetime('now'));

-- TC-DB-008 [Negative] Tolak register_forms tanpa phone_number -> Expected: NOT NULL constraint failed: register_forms.phone_number
INSERT INTO register_forms (tenant_id, vehicle_id, appointment_date, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-24 10:00:00', datetime('now'), datetime('now'));

-- TC-DB-009 [Negative] Tolak register_forms tanpa appointment_date -> Expected: NOT NULL constraint failed: register_forms.appointment_date
INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '62899000111', datetime('now'), datetime('now'));

-- TC-DB-010 [Negative] Tolak appointments tanpa pickup_at -> Expected: NOT NULL constraint failed: appointments.pickup_at
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-NOPICKUP', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-26 09:00:00', 450000, datetime('now'), datetime('now'));

-- TC-DB-011 [Negative] Tolak payments tanpa expires_at -> Expected: NOT NULL constraint failed: payments.expires_at
INSERT INTO payments (appointment_id, gateway_order_id, amount, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), 'TC-PAY-NOEXP', 900000, datetime('now'), datetime('now'));

-- TC-DB-012 [Positive] Default vehicles (transmission, seats, status) -> Expected: automatic, 4, available
INSERT INTO vehicles (name, brand, type, plate_number, price_per_day, created_at, updated_at)
VALUES ('TC Default Mobil', 'Honda', 'hatchback', 'B 9903 TC', 350000, datetime('now'), datetime('now'));
SELECT id, name, transmission, seats, status FROM vehicles WHERE plate_number = 'B 9903 TC';

-- TC-DB-013 [Positive] Default appointments.status = 'pending_payment' -> Expected: pending_payment
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-DEF', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-27 09:00:00', '2026-12-28 09:00:00', 450000, datetime('now'), datetime('now'));
SELECT id, booking_code, status FROM appointments WHERE booking_code = 'TC-BOOK-DEF';

-- TC-DB-014 [Positive] Default payments (gateway, status) -> Expected: midtrans, pending
INSERT INTO payments (appointment_id, gateway_order_id, amount, expires_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-DEF'), 'TC-PAY-DEF', 450000, datetime('now', '+30 minutes'), datetime('now'), datetime('now'));
SELECT id, gateway_order_id, gateway, status FROM payments WHERE gateway_order_id = 'TC-PAY-DEF';

-- TC-DB-015 [Positive] Default whatsapp_notifications.status = 'queued' -> Expected: queued
INSERT INTO whatsapp_notifications (appointment_id, recipient_phone, event_type, message_body, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-DEF'), '62899000111', 'payment_pending', 'Testing default status WA', datetime('now'), datetime('now'));
SELECT id, event_type, status FROM whatsapp_notifications WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-DEF');

-- [CLEANUP BATCH 1 - TIDAK PERLU DI-SCREENSHOT]
PRAGMA foreign_keys = ON;
DELETE FROM users WHERE email = 'tc.def.role@test.local';
DELETE FROM vehicles WHERE plate_number = 'B 9903 TC';
DELETE FROM appointments WHERE booking_code = 'TC-BOOK-DEF';


-- ============================================================================
-- BATCH 2: FOREIGN KEY, COMPOSITE UNIQUE, RESTRICT & CASCADE (TC-DB-016 s.d. 030)
-- ============================================================================

-- TC-DB-016 [Negative][FK] Tolak appointments dengan tenant_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-FK-USER', 999999, (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-25 09:00:00', '2026-12-26 09:00:00', 450000, datetime('now'), datetime('now'));

-- TC-DB-017 [Negative][FK] Tolak appointments dengan vehicle_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-FK-VEH', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), 999999, '2026-12-25 09:00:00', '2026-12-26 09:00:00', 450000, datetime('now'), datetime('now'));

-- TC-DB-018 [Negative][FK] Tolak register_forms dengan tenant_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, appointment_date, created_at, updated_at)
VALUES (999999, (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '62899000111', '2026-12-25 10:00:00', datetime('now'), datetime('now'));

-- TC-DB-019 [Negative][FK] Tolak register_forms dengan vehicle_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, appointment_date, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.tenant@test.local'), 999999, '62899000111', '2026-12-25 10:00:00', datetime('now'), datetime('now'));

-- TC-DB-020 [Negative][FK] Tolak payments dengan appointment_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO payments (appointment_id, gateway_order_id, amount, expires_at, created_at, updated_at)
VALUES (999999, 'TC-PAY-FK-ERR', 450000, datetime('now', '+30 minutes'), datetime('now'), datetime('now'));

-- TC-DB-021 [Negative][FK] Tolak handover_checklists dengan field_worker_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), 999999, 'pickup', 'full', datetime('now'), datetime('now'));

-- TC-DB-022 [Negative][FK] Tolak whatsapp_notifications dengan appointment_id tidak valid -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
INSERT INTO whatsapp_notifications (appointment_id, recipient_phone, event_type, message_body, created_at, updated_at)
VALUES (999999, '62899000111', 'payment_pending', 'Tes FK gagal', datetime('now'), datetime('now'));

-- TC-DB-023 [Positive] 1 Appointment punya 2 Handover (pickup & return) -> Expected: 2 baris (pickup & return)
PRAGMA foreign_keys = ON;
INSERT INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, mirrors_ok, body_ok, notes, created_at, updated_at)
VALUES
  ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'pickup', 'full', 1, 1, 'Pickup mulus', datetime('now'), datetime('now')),
  ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'return', '3/4', 1, 1, 'Return aman', datetime('now'), datetime('now'));
SELECT id, appointment_id, handover_type, fuel_level FROM handover_checklists WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001');

-- TC-DB-024 [Negative] Tolak 2 Handover tipe pickup sama di 1 Appointment -> Expected: UNIQUE constraint failed
INSERT INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'pickup', 'full', datetime('now'), datetime('now'));

-- TC-DB-025 [Negative][FK] Tolak hapus Field Worker yang punya histori checklist -> Expected: FOREIGN KEY constraint failed
PRAGMA foreign_keys = ON;
DELETE FROM users WHERE email = 'tc.worker@test.local';

-- TC-DB-026 [Positive] 1 Appointment punya riwayat multi-payment -> Expected: 2 baris payment
PRAGMA foreign_keys = ON;
INSERT INTO payments (appointment_id, gateway_order_id, amount, status, expires_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), 'TC-PAY-002', 900000, 'rejected', datetime('now', '+30 minutes'), datetime('now'), datetime('now'));
SELECT id, appointment_id, gateway_order_id, status FROM payments WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001') ORDER BY id;

-- [SETUP CASCADE - JALANKAN 1X, TIDAK PERLU DI-SCREENSHOT]
PRAGMA foreign_keys = ON;
INSERT OR IGNORE INTO users (name, email, phone, password, role, created_at, updated_at)
VALUES ('TC Cascade Tenant', 'tc.casc.tenant@test.local', '62899000999', 'hashed_pw', 'tenant', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO vehicles (name, brand, type, plate_number, price_per_day, created_at, updated_at)
VALUES ('TC Cascade Mobil', 'Daihatsu', 'mpv', 'B 9909 TC', 300000, datetime('now'), datetime('now'));

INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-CASC', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-28 09:00:00', '2026-12-29 09:00:00', 450000, datetime('now'), datetime('now'));

INSERT OR IGNORE INTO payments (appointment_id, gateway_order_id, amount, expires_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-CASC'), 'TC-PAY-CASC', 450000, datetime('now', '+30 minutes'), datetime('now'), datetime('now'));

INSERT OR IGNORE INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, notes, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-CASC'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'pickup', 'full', 'TC-CASC-HANDOVER', datetime('now'), datetime('now'));

INSERT INTO whatsapp_notifications (appointment_id, recipient_phone, event_type, message_body, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-CASC'), '62899000111', 'payment_pending', 'TC-CASC-WA', datetime('now'), datetime('now'));

INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, appointment_date, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9909 TC'), '62899000888', '2026-12-28 10:00:00', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-CASC-VEH', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9909 TC'), '2026-12-28 09:00:00', '2026-12-29 09:00:00', 300000, datetime('now'), datetime('now'));

INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, appointment_date, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.casc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '62899000999', '2026-12-29 10:00:00', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, created_at, updated_at)
VALUES ('TC-BOOK-CASC-USR', (SELECT id FROM users WHERE email = 'tc.casc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-29 09:00:00', '2026-12-30 09:00:00', 450000, datetime('now'), datetime('now'));

-- TC-DB-027 [Positive][CASCADE] Hapus appointment otomatis hapus payments, handovers & WA logs -> Expected: semua sisa = 0
PRAGMA foreign_keys = ON;
DELETE FROM appointments WHERE booking_code = 'TC-BOOK-CASC';
SELECT
  (SELECT COUNT(*) FROM payments WHERE gateway_order_id = 'TC-PAY-CASC') AS sisa_payments,
  (SELECT COUNT(*) FROM handover_checklists WHERE notes = 'TC-CASC-HANDOVER') AS sisa_handovers,
  (SELECT COUNT(*) FROM whatsapp_notifications WHERE message_body = 'TC-CASC-WA') AS sisa_wa_logs;

-- TC-DB-028 [Positive][CASCADE] Hapus vehicle otomatis hapus register_forms & appointments terkait -> Expected: semua sisa = 0
PRAGMA foreign_keys = ON;
DELETE FROM vehicles WHERE plate_number = 'B 9909 TC';
SELECT
  (SELECT COUNT(*) FROM register_forms WHERE phone_number = '62899000888') AS sisa_register_forms,
  (SELECT COUNT(*) FROM appointments WHERE booking_code = 'TC-BOOK-CASC-VEH') AS sisa_appointments;

-- TC-DB-029 [Positive][CASCADE] Hapus user otomatis hapus register_forms & appointments miliknya -> Expected: semua sisa = 0
PRAGMA foreign_keys = ON;
DELETE FROM users WHERE email = 'tc.casc.tenant@test.local';
SELECT
  (SELECT COUNT(*) FROM register_forms WHERE phone_number = '62899000999') AS sisa_register_forms,
  (SELECT COUNT(*) FROM appointments WHERE booking_code = 'TC-BOOK-CASC-USR') AS sisa_appointments;

-- TC-DB-030 [Positive] Relasi 1-to-Many: 1 Tenant punya banyak Appointment + JOIN vehicles -> Expected: 2 baris appointment
PRAGMA foreign_keys = ON;
INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, status, created_at, updated_at)
VALUES ('TC-BOOK-002', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-30 09:00:00', '2026-12-31 09:00:00', 450000, 'pending_payment', datetime('now'), datetime('now'));
SELECT u.name AS tenant_name, a.booking_code, v.name AS vehicle_name, a.status
FROM appointments a
JOIN users u ON u.id = a.tenant_id
JOIN vehicles v ON v.id = a.vehicle_id
WHERE u.email = 'tc.tenant@test.local'
ORDER BY a.booking_code;

-- [CLEANUP BATCH 2 - TIDAK PERLU DI-SCREENSHOT]
PRAGMA foreign_keys = ON;
DELETE FROM handover_checklists WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001');
DELETE FROM payments WHERE gateway_order_id = 'TC-PAY-002';
DELETE FROM appointments WHERE booking_code = 'TC-BOOK-002';


-- ============================================================================
-- BATCH 3: FILTER KATALOG & STATUS KETERSEDIAAN KENDARAAN (TC-DB-031 s.d. 045)
-- ============================================================================

-- [SETUP KATALOG DUMMY - JALANKAN 1X, TIDAK PERLU DI-SCREENSHOT]
INSERT OR IGNORE INTO vehicles (name, brand, type, plate_number, transmission, seats, price_per_day, status, created_at, updated_at)
VALUES
  ('TC Brio Satya', 'Honda', 'hatchback', 'B 9904 TC', 'manual', 5, 300000, 'available', datetime('now'), datetime('now')),
  ('TC Fortuner GR', 'Toyota', 'suv', 'B 9905 TC', 'automatic', 7, 850000, 'rented', datetime('now'), datetime('now')),
  ('TC Civic RS', 'Honda', 'sedan', 'B 9906 TC', 'automatic', 5, 650000, 'available', datetime('now'), datetime('now'));

-- TC-DB-031 [Positive] Filter kendaraan status 'available' -> Expected: 3 mobil TC muncul (kecuali Fortuner)
SELECT name, brand, type, plate_number, status FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND status = 'available' ORDER BY id;

-- TC-DB-032 [Positive] Filter kendaraan status 'rented' -> Expected: TC Fortuner GR muncul
SELECT name, brand, type, plate_number, status FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND status = 'rented';

-- TC-DB-033 [Positive] Filter katalog berdasarkan type = 'mpv' -> Expected: TC Avanza muncul
SELECT name, brand, type, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND type = 'mpv';

-- TC-DB-034 [Positive] Filter katalog berdasarkan transmission = 'manual' -> Expected: TC Brio Satya muncul
SELECT name, brand, transmission, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND transmission = 'manual';

-- TC-DB-035 [Positive] Filter katalog minimal kursi (seats >= 7) -> Expected: TC Avanza & TC Fortuner GR muncul
SELECT name, type, seats, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND seats >= 7 ORDER BY seats;

-- TC-DB-036 [Positive] Filter rentang harga (300.000 - 500.000) -> Expected: TC Avanza & TC Brio Satya muncul
SELECT name, type, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND price_per_day BETWEEN 300000 AND 500000 ORDER BY price_per_day;

-- TC-DB-037 [Positive] Pencarian katalog berdasarkan nama ('Avanza') -> Expected: TC Avanza muncul
SELECT id, name, brand, plate_number FROM vehicles WHERE name LIKE '%Avanza%';

-- TC-DB-038 [Positive] Pencarian katalog berdasarkan merek ('Honda') -> Expected: TC Brio Satya & TC Civic RS muncul
SELECT id, name, brand, plate_number FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND brand LIKE '%Honda%';

-- TC-DB-039 [Positive] Pencarian katalog berdasarkan plat nomor ('9905') -> Expected: TC Fortuner GR muncul
SELECT id, name, brand, plate_number FROM vehicles WHERE plate_number LIKE '%9905%';

-- TC-DB-040 [Positive] Urutkan katalog dari harga termurah (ASC) -> Expected: Brio (300k) paling atas
SELECT name, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' ORDER BY price_per_day ASC;

-- TC-DB-041 [Positive] Urutkan katalog dari harga termahal (DESC) -> Expected: Fortuner (850k) paling atas
SELECT name, price_per_day FROM vehicles WHERE plate_number LIKE 'B 990% TC' ORDER BY price_per_day DESC;

-- TC-DB-042 [Positive] Kombinasi multi-filter (type='suv' AND transmission='automatic' AND seats>=7) -> Expected: TC Fortuner GR
SELECT name, type, transmission, seats FROM vehicles WHERE plate_number LIKE 'B 990% TC' AND type = 'suv' AND transmission = 'automatic' AND seats >= 7;

-- TC-DB-043 [Positive] Pencarian kata kunci tidak ditemukan -> Expected: 0 baris (kosong tanpa error)
SELECT id, name, brand FROM vehicles WHERE name LIKE '%MobilTidakAdaXYZ%';

-- TC-DB-044 [Positive] Ubah status kendaraan 'available' menjadi 'rented' saat pickup -> Expected: status = rented
UPDATE vehicles SET status = 'rented', updated_at = datetime('now') WHERE plate_number = 'B 9904 TC';
SELECT name, plate_number, status FROM vehicles WHERE plate_number = 'B 9904 TC';

-- TC-DB-045 [Positive] Kembalikan status kendaraan 'rented' menjadi 'available' saat return -> Expected: status = available
UPDATE vehicles SET status = 'available', updated_at = datetime('now') WHERE plate_number = 'B 9904 TC';
SELECT name, plate_number, status FROM vehicles WHERE plate_number = 'B 9904 TC';


-- ============================================================================
-- BATCH 4: DETEKSI BENTROK JADWAL / SMART SLOT PICKER (TC-DB-046 s.d. 060)
-- ============================================================================
-- Acuan jadwal aktif TC-BOOK-001 (B 9901 TC): 2026-12-20 09:00:00 s.d. 2026-12-22 09:00:00 (confirmed)

-- TC-DB-046 [Positive] Cek slot SEBELUM jadwal aktif (18-19 Des) -> Expected: konflik = 0 (Aman)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-19 09:00:00' AND return_at > '2026-12-18 09:00:00';

-- TC-DB-047 [Positive] Cek slot SETELAH jadwal aktif (23-24 Des) -> Expected: konflik = 0 (Aman)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-24 09:00:00' AND return_at > '2026-12-23 09:00:00';

-- TC-DB-048 [Positive] Cek slot TEPAT DI JAM SELESAI (pickup = 2026-12-22 09:00:00) -> Expected: konflik = 0 (Aman)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-23 09:00:00' AND return_at > '2026-12-22 09:00:00';

-- TC-DB-049 [Positive] Cek slot BENTROK DI AWAL (19-21 Des) -> Expected: konflik = 1 (Terkunci)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-21 09:00:00' AND return_at > '2026-12-19 09:00:00';

-- TC-DB-050 [Positive] Cek slot BENTROK DI AKHIR (21-23 Des) -> Expected: konflik = 1 (Terkunci)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-23 09:00:00' AND return_at > '2026-12-21 09:00:00';

-- TC-DB-051 [Positive] Cek slot BENTROK DI DALAM RENTANG (20 Des 12:00 - 21 Des 12:00) -> Expected: konflik = 1 (Terkunci)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-21 12:00:00' AND return_at > '2026-12-20 12:00:00';

-- TC-DB-052 [Positive] Cek slot MENYELIMUTI JADWAL AKTIF (19-23 Des) -> Expected: konflik = 1 (Terkunci)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-23 09:00:00' AND return_at > '2026-12-19 09:00:00';

-- TC-DB-053 [Positive] Cek slot PERSIS SAMA (20-22 Des) -> Expected: konflik = 1 (Terkunci)
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-22 09:00:00' AND return_at > '2026-12-20 09:00:00';

-- TC-DB-054 [Positive] Booking status 'cancelled' TIDAK mengunci slot -> Expected: konflik = 0
INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, status, created_at, updated_at)
VALUES ('TC-BOOK-CANC', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), '2026-12-25 09:00:00', '2026-12-26 09:00:00', 450000, 'cancelled', datetime('now'), datetime('now'));
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-26 09:00:00' AND return_at > '2026-12-25 09:00:00';

-- TC-DB-055 [Positive] Booking status 'completed' TIDAK mengunci slot -> Expected: konflik = 0
UPDATE appointments SET status = 'completed' WHERE booking_code = 'TC-BOOK-CANC';
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-26 09:00:00' AND return_at > '2026-12-25 09:00:00';

-- TC-DB-056 [Positive] Booking status 'pending_payment' TETAP mengunci slot -> Expected: konflik = 1
UPDATE appointments SET status = 'pending_payment' WHERE booking_code = 'TC-BOOK-CANC';
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-26 09:00:00' AND return_at > '2026-12-25 09:00:00';

-- TC-DB-057 [Positive] Booking status 'in_use' TETAP mengunci slot -> Expected: konflik = 1
UPDATE appointments SET status = 'in_use' WHERE booking_code = 'TC-BOOK-CANC';
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-26 09:00:00' AND return_at > '2026-12-25 09:00:00';

-- TC-DB-058 [Positive] Tanggal sama pada KENDARAAN BERBEDA (B 9904 TC) tidak bentrok -> Expected: konflik = 0
SELECT COUNT(*) AS jumlah_konflik FROM appointments
WHERE vehicle_id = (SELECT id FROM vehicles WHERE plate_number = 'B 9904 TC')
  AND status IN ('pending_payment', 'confirmed', 'in_use')
  AND pickup_at < '2026-12-22 09:00:00' AND return_at > '2026-12-20 09:00:00';

-- TC-DB-059 [Positive] Query daftar kendaraan TC yang TERSEDIA pada 20-22 Des -> Expected: Brio, Fortuner, Civic (tanpa Avanza)
SELECT v.name, v.plate_number FROM vehicles v
WHERE v.plate_number LIKE 'B 990% TC'
  AND NOT EXISTS (
    SELECT 1 FROM appointments a
    WHERE a.vehicle_id = v.id
      AND a.status IN ('pending_payment', 'confirmed', 'in_use')
      AND a.pickup_at < '2026-12-22 09:00:00' AND a.return_at > '2026-12-20 09:00:00'
  )
ORDER BY v.id;

-- TC-DB-060 [Positive] Query daftar kendaraan TC yang TERPAKAI pada 20-22 Des -> Expected: hanya TC Avanza
SELECT v.name, v.plate_number, a.booking_code, a.status FROM vehicles v
JOIN appointments a ON a.vehicle_id = v.id
WHERE v.plate_number LIKE 'B 990% TC'
  AND a.status IN ('pending_payment', 'confirmed', 'in_use')
  AND a.pickup_at < '2026-12-22 09:00:00' AND a.return_at > '2026-12-20 09:00:00';


-- ============================================================================
-- BATCH 5: TRANSAKSI LENGKAP, REGISTER FORMS, QR PASS, HANDOVER, WA & INDEX (TC-DB-061 s.d. 075)
-- ============================================================================

-- TC-DB-061 [Positive] Simpan register_forms oleh tenant & JOIN users + vehicles -> Expected: 1 baris data form
PRAGMA foreign_keys = ON;
INSERT INTO register_forms (tenant_id, vehicle_id, phone_number, appointment_date, created_at, updated_at)
VALUES ((SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9906 TC'), '62899000111', '2026-12-28 10:00:00', datetime('now'), datetime('now'));
SELECT rf.id, u.name AS tenant_name, v.name AS vehicle_name, rf.phone_number, rf.appointment_date
FROM register_forms rf
JOIN users u ON u.id = rf.tenant_id
JOIN vehicles v ON v.id = rf.vehicle_id
WHERE rf.phone_number = '62899000111';

-- TC-DB-062 [Positive] Admin ubah jadwal appointment_date di register_forms -> Expected: tanggal berubah ke 2026-12-29 14:00:00
UPDATE register_forms SET appointment_date = '2026-12-29 14:00:00', updated_at = datetime('now') WHERE phone_number = '62899000111';
SELECT id, phone_number, appointment_date FROM register_forms WHERE phone_number = '62899000111';

-- TC-DB-063 [Positive] Admin hapus data register_forms -> Expected: sisa = 0
DELETE FROM register_forms WHERE phone_number = '62899000111';
SELECT COUNT(*) AS sisa_register_forms FROM register_forms WHERE phone_number = '62899000111';

-- TC-DB-064 [Positive] Admin approve pembayaran -> payment 'paid', appointment 'confirmed' & qr_token terisi
UPDATE payments SET status = 'paid', paid_at = datetime('now'), updated_at = datetime('now') WHERE gateway_order_id = 'TC-PAY-001';
UPDATE appointments SET status = 'confirmed', qr_issued_at = datetime('now'), updated_at = datetime('now') WHERE booking_code = 'TC-BOOK-001';
SELECT a.booking_code, a.status AS booking_status, a.qr_token, p.status AS payment_status, p.paid_at
FROM appointments a JOIN payments p ON p.appointment_id = a.id
WHERE a.booking_code = 'TC-BOOK-001';

-- TC-DB-065 [Positive] Admin reject pembayaran -> payment 'rejected', appointment tetap 'pending_payment'
INSERT OR IGNORE INTO payments (appointment_id, gateway_order_id, amount, status, expires_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-CANC'), 'TC-PAY-REJ', 450000, 'rejected', datetime('now', '+30 minutes'), datetime('now'), datetime('now'));
UPDATE appointments SET status = 'pending_payment' WHERE booking_code = 'TC-BOOK-CANC';
SELECT a.booking_code, a.status AS booking_status, p.gateway_order_id, p.status AS payment_status
FROM appointments a JOIN payments p ON p.appointment_id = a.id
WHERE p.gateway_order_id = 'TC-PAY-REJ';

-- TC-DB-066 [Positive] Auto-cancel booking melewati batas waktu 30 menit -> Expected: status berubah jadi 'cancelled'
UPDATE payments SET status = 'pending', expires_at = datetime('now', '-5 minutes') WHERE gateway_order_id = 'TC-PAY-REJ';
UPDATE appointments SET status = 'cancelled', updated_at = datetime('now')
WHERE status = 'pending_payment'
  AND id IN (SELECT appointment_id FROM payments WHERE status = 'pending' AND expires_at < datetime('now'));
SELECT booking_code, status FROM appointments WHERE booking_code = 'TC-BOOK-CANC';

-- TC-DB-067 [Positive] Field Worker scan QR Pass (lookup berdasarkan qr_token) -> Expected: ketemu TC-BOOK-001
SELECT a.booking_code, u.name AS tenant_name, v.name AS vehicle_name, v.plate_number, a.status
FROM appointments a
JOIN users u ON u.id = a.tenant_id
JOIN vehicles v ON v.id = a.vehicle_id
WHERE a.qr_token = '11111111-1111-4111-8111-111111111111';

-- TC-DB-068 [Positive] Field Worker submit checklist PICKUP -> appointment 'in_use', vehicle 'rented'
PRAGMA foreign_keys = ON;
INSERT INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, mirrors_ok, body_ok, notes, checked_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'pickup', 'full', 1, 1, 'Serah terima awal OK', datetime('now'), datetime('now'), datetime('now'));
UPDATE appointments SET status = 'in_use', updated_at = datetime('now') WHERE booking_code = 'TC-BOOK-001';
UPDATE vehicles SET status = 'rented', updated_at = datetime('now') WHERE plate_number = 'B 9901 TC';
SELECT a.booking_code, a.status AS booking_status, v.status AS vehicle_status, hc.handover_type, hc.fuel_level
FROM appointments a
JOIN vehicles v ON v.id = a.vehicle_id
JOIN handover_checklists hc ON hc.appointment_id = a.id
WHERE a.booking_code = 'TC-BOOK-001';

-- TC-DB-069 [Positive] Field Worker submit checklist RETURN -> appointment 'completed', vehicle 'available'
PRAGMA foreign_keys = ON;
INSERT INTO handover_checklists (appointment_id, field_worker_id, handover_type, fuel_level, mirrors_ok, body_ok, notes, checked_at, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), (SELECT id FROM users WHERE email = 'tc.worker@test.local'), 'return', 'full', 1, 1, 'Pengembalian lengkap OK', datetime('now'), datetime('now'), datetime('now'));
UPDATE appointments SET status = 'completed', updated_at = datetime('now') WHERE booking_code = 'TC-BOOK-001';
UPDATE vehicles SET status = 'available', updated_at = datetime('now') WHERE plate_number = 'B 9901 TC';
SELECT a.booking_code, a.status AS booking_status, v.status AS vehicle_status, COUNT(hc.id) AS total_checklist
FROM appointments a
JOIN vehicles v ON v.id = a.vehicle_id
JOIN handover_checklists hc ON hc.appointment_id = a.id
WHERE a.booking_code = 'TC-BOOK-001'
GROUP BY a.id;

-- TC-DB-070 [Positive] Log WhatsApp notification & update status jadi 'sent' -> Expected: status = sent, sent_at terisi
PRAGMA foreign_keys = ON;
INSERT INTO whatsapp_notifications (appointment_id, recipient_phone, event_type, message_body, status, created_at, updated_at)
VALUES ((SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001'), '62899000111', 'payment_approved', 'Pembayaran lunas, ini QR Pass Anda', 'queued', datetime('now'), datetime('now'));
UPDATE whatsapp_notifications SET status = 'sent', sent_at = datetime('now'), updated_at = datetime('now')
WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001') AND event_type = 'payment_approved';
SELECT id, event_type, status, sent_at FROM whatsapp_notifications
WHERE appointment_id = (SELECT id FROM appointments WHERE booking_code = 'TC-BOOK-001');

-- TC-DB-071 [Positive] Query kandidat pengingat WA H-1 jam -> Expected: 1 booking (TC-BOOK-REM) terdeteksi
INSERT OR IGNORE INTO appointments (booking_code, tenant_id, vehicle_id, pickup_at, return_at, total_price, status, created_at, updated_at)
VALUES ('TC-BOOK-REM', (SELECT id FROM users WHERE email = 'tc.tenant@test.local'), (SELECT id FROM vehicles WHERE plate_number = 'B 9901 TC'), datetime('now', '+45 minutes'), datetime('now', '+1 day'), 450000, 'confirmed', datetime('now'), datetime('now'));
SELECT booking_code, pickup_at, status FROM appointments
WHERE booking_code = 'TC-BOOK-REM'
  AND status = 'confirmed'
  AND pickup_at BETWEEN datetime('now') AND datetime('now', '+1 hour');

-- TC-DB-072 [Positive] Query metrik Dashboard Admin: jumlah kendaraan per status -> Expected: rekap available & rented
SELECT status, COUNT(*) AS total_kendaraan FROM vehicles GROUP BY status;

-- TC-DB-073 [Positive] Query metrik Dashboard Admin: total pemasukan dari pembayaran 'paid' -> Expected: total > 0
SELECT COUNT(*) AS transaksi_lunas, SUM(amount) AS total_pemasukan FROM payments WHERE status = 'paid';

-- TC-DB-074 [Positive] Verifikasi index komposit & unik terpasang di SQLite -> Expected: daftar index muncul
SELECT name AS index_name, tbl_name AS table_name FROM sqlite_master
WHERE type = 'index' AND tbl_name IN ('vehicles', 'appointments', 'payments') AND name NOT LIKE 'sqlite_autoindex%'
ORDER BY tbl_name, name;

-- TC-DB-075 [Positive] Pembersihan seluruh data uji 'TC-' & verifikasi database bersih -> Expected: semua sisa = 0
PRAGMA foreign_keys = ON;
DELETE FROM handover_checklists WHERE appointment_id IN (SELECT id FROM appointments WHERE booking_code LIKE 'TC-%');
DELETE FROM appointments WHERE booking_code LIKE 'TC-%';
DELETE FROM vehicles WHERE plate_number LIKE 'B 990% TC';
DELETE FROM users WHERE email LIKE 'tc.%@test.local';
SELECT
  (SELECT COUNT(*) FROM users WHERE email LIKE 'tc.%@test.local') AS sisa_users,
  (SELECT COUNT(*) FROM vehicles WHERE plate_number LIKE 'B 990% TC') AS sisa_vehicles,
  (SELECT COUNT(*) FROM appointments WHERE booking_code LIKE 'TC-%') AS sisa_appointments;
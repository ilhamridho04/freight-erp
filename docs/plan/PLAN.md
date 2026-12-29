# Plan: Adaptasi ERP untuk Esensial Global Forwarding (Indonesia)

> Tujuan: aplikasi siap dipakai operasional perusahaan Indonesia, dengan data
> perusahaan dan pajak yang bisa diatur admin dari dashboard Filament.

---

## Arsitektur kunci: Settings di Dashboard

Semua data perusahaan (NPWP, alamat, telepon, bank, PPN rate, mata uang)
disimpan di database dan diatur lewat halaman Settings di panel admin,
bukan lewat `.env`.

**Desain:**
- Tabel `settings` (key-value, value json) + model `App\Models\Setting`
  dengan helper `Setting::get($key, $default)` / `Setting::set($key, $value)`
  (di-cache supaya tidak query tiap request).
- `AppServiceProvider::boot()` memuat settings dari DB lalu merge ke config:
  `config(['company.name' => ..., 'tax.ppn_rate' => ...])`
  sehingga seluruh kode yang sudah memakai `config('company.*')` otomatis
  ikut berubah tanpa refactor besar. Guard dengan `Schema::hasTable()`
  agar aman saat migrate/console.
- Halaman Filament `Pengaturan Perusahaan` (custom Page dengan form),
  hanya bisa diakses admin.
- `.env` tetap jadi fallback/default pertama kali (nilai di `.env` dipakai
  untuk seed awal tabel settings).

---

## Fase 0 - Fondasi lokalisasi

**0.1 Timezone -> Asia/Jakarta**
- `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')`
- `.env`: tambah `APP_TIMEZONE=Asia/Jakarta`
- Ganti 6 hardcode `Asia/Dubai`:
  `app/Filament/Resources/HouseBills/Tables/HouseBillsTable.php`,
  `app/Filament/Resources/HouseBills/Pages/ViewHouseBill.php`,
  `app/Filament/Resources/MasterBills/RelationManagers/HouseBillsRelationManager.php`, dll
  -> `config('app.timezone')`

**0.2 Locale Indonesia**
- `.env`: `APP_LOCALE=id` (fallback tetap `en`)
- Terjemahan `id` Filament sudah tersedia di vendor
- Terjemahkan label custom (nama resource, field) secara bertahap

**0.3 Format angka & uang Indonesia**
- Helper `App\Support\Format::money()`:
  - IDR: `number_format($v, 0, ',', '.')` (0 desimal)
  - USD/AED: 2 desimal
- Ganti `number_format(x, 2)` di PDF invoice/remittance/arrival notice
  (sekitar 10 lokasi)
- Format tanggal konsisten `d/m/Y`

**Cek:** PDF invoice lama tampil `1.234.567`, tanggal `16/12/2026`,
log timestamp WIB.

---

## Fase 1 - Settings di Dashboard (source of truth)

**1.1 Tabel & model**
- Migration `create_settings_table`: `key` (unique), `value` (json/text), timestamps
- `app/Models/Setting.php`: `get/set` + cache (`Cache::rememberForever`, invalidate on save)
- Seeder awal: isi dari nilai `.env` saat ini (company, bank, currency, ppn)

**1.2 Merge ke config**
- `AppServiceProvider::boot()`: load settings -> `config([...])`
- Key yang dipetakan: `company.name/legal_name/address/city/country/phone/email/website/npwp/currency`, `company.bank.*`, `tax.ppn_rate`, `tax.pph_rate`

**1.3 Halaman Filament `Pengaturan Perusahaan`**
- Section **Identitas**: nama, legal name, NPWP, alamat, kota, negara, telepon, email, website
- Section **Bank**: nama bank, atas nama, no. rekening, SWIFT, IBAN (opsional)
- Section **Pajak & Mata Uang**: currency (IDR/USD/AED), PPN rate (%), PPh rate (%)
- Akses khusus admin (cek role/permission Shield)
- Validasi: NPWP 15/16 digit, rate 0-100, dll

**Cek:** admin ubah nama perusahaan + PPN rate di dashboard -> PDF invoice
langsung ikut berubah tanpa edit `.env`.

---

## Fase 2 - Identitas legal dokumen

**2.1 NPWP**
- Rename config `company.trn` -> `company.npwp` (fallback `COMPANY_NPWP`)
- Ganti label "TRN" -> "NPWP" di:
  `resources/views/pdf/invoices/show.blade.php`,
  `resources/views/pdf/remittance_advices/show.blade.php`,
  `resources/views/pdf/arrival_notices/show.blade.php`,
  `resources/views/pdf/layouts/document.blade.php`

**2.2 Bank**
- PDF invoice: sembunyikan baris IBAN untuk bank Indonesia (SWIFT tetap)
- Data bank diisi admin dari halaman Settings

**2.3 Kontak & alamat**
- Semua dari Settings (bukan `.env`)

**Cek:** cetak PDF invoice -> header menampilkan NPWP benar, bank tanpa IBAN.

---

## Fase 3 - Pajak PPN

**3.1 Rate PPN dari Settings**
- `config/tax.php`: `ppn_rate` dari settings (default 0.11)

**3.2 Auto-calc di invoice item**
- `app/Models/InvoiceItem.php`: field `vat` `->live()` + hitung
  `subtotal x ppn_rate` (tetap bisa override manual untuk kasus khusus)
- PDF invoice & remittance: baris "PPN 11%" (bukan "VAT")
- Validasi total invoice = subtotal + PPN

**3.3 (Opsional) PPh 23**
- Kolom `pph_amount` di invoices + input form + tampil di PDF
- Dikerjakan hanya kalau dibutuhkan

**Cek:** buat invoice demo -> PPN otomatis sesuai rate di Settings,
PDF menampilkan breakdown PPN.

---

## Fase 4 - Operasional produksi

- [ ] Queue worker: systemd/supervisor `php artisan queue:work`
- [ ] Scheduler: cron `* * * * * php artisan schedule:run`
- [ ] Mail: SMTP/Resend valid + tes kirim invoice email
- [ ] Backup: cron `pg_dump` harian + backup `storage/app`
- [ ] Hardening: `APP_ENV=production`, `APP_DEBUG=false`, ganti password admin default
- [ ] `npm run build` final + `php artisan optimize`

**Cek:** email invoice masuk inbox, backup muncul tiap hari, queue aktif.

---

## Fase 5 - Integrasi pajak resmi (terpisah, opsional)

- e-Faktur / Coretax: generate faktur pajak resmi
- Scope besar, perlu keputusan bisnis & spec tersendiri. Tidak dikerjakan
  di plan ini kecuali diminta.

---

## Quality gate di setiap fase

- `php artisan test --compact` tetap hijau
- `vendor/bin/pint --dirty --format agent`
- Verifikasi visual PDF + halaman Filament

## Urutan eksekusi

Fase 0 -> 1 -> 2 -> 3 -> 4, masing-masing selesai sebelum lanjut.

## Status

- [x] Fase 0 - Fondasi lokalisasi (timezone Asia/Jakarta, locale id, helper format `App\Support\Format`)
- [x] Fase 1 - Settings di Dashboard (tabel `settings`, model `Setting` + cache, halaman `ManageSettings` di `/pengaturan`)
- [x] Fase 2 - Identitas legal dokumen (label NPWP, bank tanpa IBAN)
- [x] Fase 3 - Pajak PPN (auto-calc dari rate di Settings; PPh 23 belum - opsional)
- [ ] Fase 4 - Operasional produksi
- [ ] Fase 5 - Integrasi pajak resmi (opsional)

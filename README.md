# TaskMate Campus

Sistem informasi berbasis website untuk membantu mahasiswa UIN Sunan Gunung Djati Bandung
**mencatat tugas kuliah dari berbagai sumber, menentukan prioritas berdasarkan deadline,
dan tidak terlambat mengumpulkan tugas.**

Proyek mata kuliah **Computational Thinking** — Kelompok 5, Kelas B.

| Nama | NIM | Peran |
|---|---|---|
| Fhatan Rafsya Indarto | 1267050019 | Fasilitator |
| Khaira Hanifah Ramadhina | 1267050006 | Analisis CT |
| M. Faris Adam Sumakerti Al-Hakim | 1267050110 | Designer / Presenter |

**Teknologi:** Laravel 12 · Laravel Breeze (autentikasi) · Bootstrap 5.3 + Bootstrap Icons · MySQL 8

---

## Fitur

- **Landing page** untuk pengunjung yang belum login (`/`): masalah, fitur, cara kerja,
  dan target KPI 80%. Pengguna yang sudah login langsung diarahkan ke dashboard.
- **Akun mahasiswa**: daftar, masuk, lupa password, edit profil (nama, NIM, prodi, semester).
- **Halaman Profil**: kartu mahasiswa (periode akademik otomatis, mis. "Ganjil 2026/2027"), statistik,
  mata kuliah aktif, tombol **Bagikan progres**, dan **Pengaturan Aplikasi** yang tersimpan otomatis:
  pengurutan default daftar tugas, ringkasan dashboard, pengingat H-1/H-2/H-3, pop-up pengingat,
  dan **mode gelap**.
- **Mata kuliah**: tambah dan hapus mata kuliah aktif.
- **Tugas**: tambah, edit, hapus, tandai selesai (dengan chip pilihan cepat mata kuliah).
- **Lampiran dokumen**: maks. 5 file per tugas, 10 MB per file (PDF, JPG, PNG, Word, Excel,
  PowerPoint, TXT, ZIP). Disimpan di storage **privat** dan hanya bisa dibuka pemilik tugas.
- **Halaman Detail Tugas + Rekomendasi Sumber Belajar** (klik judul tugas): tombol pencarian
  ke Google Scholar, Garuda, Wikipedia, YouTube, dan Google Books. Kata kunci diambil otomatis
  dari judul tugas (kata umum seperti "Makalah", "Pertemuan 5" dibuang) dan bisa diganti sendiri.
  Tanpa AI dan tanpa API: murni aturan.
- **Prioritas otomatis**: tugas diurutkan berdasarkan deadline terdekat.
- **Sisa hari & penanda status**: `Terlambat`, `Segera` (≤ 2 hari), `Aktif`, `Selesai`.
- **Dashboard**: total tugas, persentase tepat waktu, tugas aktif, banner tugas terlambat,
  3 prioritas teratas, dan mata kuliah aktif.
- **Pencarian & filter**: berdasarkan nama tugas, mata kuliah, dan status.
- **Notifikasi di website**: lonceng 🔔 dengan jumlah pengingat di setiap halaman, pop-up
  pengingat sekali setelah login, dan halaman Notifikasi (Terlambat → Hari ini → Besok → 2–3 hari lagi).
  Bisa diatur di Profil: mulai diingatkan **H-1 / H-2 / H-3**, dan pop-up **aktif / nonaktif**.
  Notifikasi baru hilang setelah tugasnya ditandai selesai.
- **Pengingat WhatsApp** (Profil → kartu Pengingat WhatsApp): mahasiswa mengisi nomor WA,
  memilih jam kirim, dan menyalakan saklar. Setiap jam, aplikasi mengirim **satu pesan ringkasan**
  berisi tugas belum selesai yang deadline-nya **H-1** dan **H-2**, lewat gateway
  [Fonnte](https://fonnte.com). Ada tombol **Kirim Pesan Uji**. Satu tugas tidak pernah diingatkan
  dua kali di hari yang sama, dan pengiriman yang gagal dicoba lagi pada jam berikutnya.
- **Keamanan data**: setiap mahasiswa hanya bisa melihat dan mengubah datanya sendiri.

---

## Cara Menjalankan (Windows + Laragon)

> **Penting:** gunakan PHP milik Laragon (PHP 8.2–8.4 dengan ekstensi `pdo_mysql`, `fileinfo`, `zip`).
> Cara termudah: klik kanan ikon Laragon → **Terminal**, lalu jalankan perintah di bawah dari folder proyek.

**Kebutuhan:** Laragon (PHP + MySQL), Composer, Node.js.

```bash
# 1. Pasang dependensi
composer install
npm install

# 2. Siapkan konfigurasi
copy .env.example .env
php artisan key:generate
#    lalu buka .env dan isi DB_PASSWORD sesuai password MySQL di laptop masing-masing

# 3. Buat database "taskmate_campus" di MySQL (lewat HeidiSQL / phpMyAdmin), lalu:
php artisan migrate --seed

# 4. Build tampilan (CSS & JS)
npm run build

# 5. Jalankan server
php artisan serve
```

Buka **http://127.0.0.1:8000**.

### Akun demo

| Email | Password |
|---|---|
| `demo@taskmate.test` | `password` |

Akun demo berisi 5 mata kuliah dan 7 tugas dengan status bervariasi. Deadline dibuat
**relatif terhadap hari ini**, jadi kapan pun dijalankan statusnya tetap beragam.
Untuk mengembalikan data demo ke kondisi awal (**menghapus semua data!**):

```bash
php artisan migrate:fresh --seed
```

### Menjalankan test otomatis

```bash
php artisan test
```

---

## Deploy Online (Railway)

Railway mendeteksi Laravel otomatis (builder **Railpack**): `composer install`, `npm run build`,
lalu cache konfigurasi. Semua pengaturan deploy diisi langsung di **dashboard Railway**
(tidak memakai file `railway.json`, karena fitur *Config as Code* Railway dihentikan mulai 2027-01-01).

1. Kode di GitHub (`.env` lokal tidak ikut karena ada di `.gitignore`).
2. railway.com → **New Project → Deploy from GitHub repo**.
3. **+ Create → Database → MySQL**.
4. Service aplikasi → **Variables → Raw Editor** (isi SEBELUM deploy, karena konfigurasi di-cache saat build):

   ```env
   APP_NAME="TaskMate Campus"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:...            # hasil: php artisan key:generate --show
   APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=en
   APP_TIMEZONE=Asia/Jakarta
   LOG_CHANNEL=stderr
   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   PHP_INI_SCAN_DIR=:/app/deploy/php
   FONNTE_TOKEN=...              # token device dari fonnte.com (Pengingat WhatsApp)
   ```

   `PHP_INI_SCAN_DIR` membuat server membaca `deploy/php/uploads.ini` (batas upload 12 MB per file).

5. **Volume untuk lampiran**: klik kanan service aplikasi → **Attach Volume** → mount path
   `/app/storage/app/private`. Tanpa volume, file lampiran hilang setiap kali deploy ulang.
6. Service aplikasi → **Settings**:

   | Bagian | Pengaturan | Isi |
   |---|---|---|
   | Build | Builder | **Railpack** |
   | Deploy | Pre-deploy Command | `php artisan migrate --force && php artisan db:seed --force` (seeder aman diulang) |
   | Deploy | Healthcheck Path | `/up` (timeout `120` detik) |
   | Deploy | Restart Policy | **On Failure** |

7. **Settings → Networking → Generate Domain**, lalu **Redeploy**.

Karena `APP_URL` memakai `https://`, `AppServiceProvider` memaksa semua link ke https,
dan `bootstrap/app.php` mempercayai proxy Railway (`trustProxies`).
Setiap `git push`, Railway otomatis deploy ulang.

### Cron Service untuk Pengingat WhatsApp

Pengingat WhatsApp butuh "jam weker" yang menjalankan `php artisan reminders:whatsapp` setiap jam.
Di Railway ini dibuat sebagai **service kedua** dari repo yang sama, yang hanya hidup beberapa detik
setiap jam lalu mati lagi.

1. Di project Railway: **+ Create → GitHub Repo →** pilih repo `taskmate-campus` lagi.
   Ganti nama service baru ini menjadi `pengingat-wa` (klik nama service).
   (Di project kami service ini bernama acak `imaginative-trust`.)
2. Service `pengingat-wa` → **Settings → Deploy**:

   | Pengaturan | Isi |
   |---|---|
   | Custom Start Command | `php artisan reminders:whatsapp` |
   | Cron Schedule | **Hourly** (= `0 * * * *`, setiap jam menit ke-0) |
   | Restart Policy | **Never** |

   Jangan isi Pre-deploy Command dan Healthcheck di service ini; migrasi sudah diurus service aplikasi.
3. Service `pengingat-wa` → **Variables → Raw Editor**, isi dengan *reference variable*
   (nilainya mengikuti service aplikasi, jadi tidak perlu disalin ulang jika berubah):

   ```env
   APP_NAME="TaskMate Campus"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=${{taskmate-campus.APP_KEY}}
   APP_URL=https://${{taskmate-campus.RAILWAY_PUBLIC_DOMAIN}}
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta
   LOG_CHANNEL=stderr
   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
   CACHE_STORE=database
   FONNTE_TOKEN=${{taskmate-campus.FONNTE_TOKEN}}
   ```

   `taskmate-campus` adalah nama service aplikasi web; sesuaikan jika namanya berbeda.
   `APP_URL` harus alamat web aplikasi, karena dipakai untuk link "Buka TaskMate" di pesan WA.
4. Klik **Deploy**. Cron Railway memakai jam **UTC**, tetapi tidak masalah: perintah berjalan
   setiap jam, dan perbandingan "jam kirim sudah tiba?" dilakukan Laravel dalam WIB.
5. Cek di tab **Deployments** service `pengingat-wa` → **View logs**. Setiap jam akan muncul baris
   seperti `Terkirim: 1 · Tidak ada tugas H-2/H-1: 3 · Gagal: 0`.

Di laptop, jadwal yang sama bisa dijalankan dengan `php artisan schedule:work`
(lihat `routes/console.php`), atau sekali jalan dengan `php artisan reminders:whatsapp`.

---

## Dari Computational Thinking ke Kode

| Tahap CT (laporan) | Wujud di kode |
|---|---|
| **Dekomposisi** 1 — Menerima info tugas dari berbagai sumber | Form Tambah Tugas: satu tempat untuk mencatat semua tugas |
| **Dekomposisi** 2 — Mencatat nama tugas, mata kuliah, deadline | `TaskController@store` + validasi `TaskRequest` |
| **Dekomposisi** 3 — Memantau tugas & menentukan prioritas | Dashboard + Daftar Tugas |
| **Dekomposisi** 4 — Menyelesaikan tugas & memperbarui status | Tombol centang (`tasks.toggle`) dan form Edit |
| **Abstraksi** — Variabel kunci: nama tugas, mata kuliah, deadline, status | Tabel `tasks`: `title`, `course_id`, `deadline`, `is_done` + `completed_at` |
| **Aturan inti #1** — Tampilkan berdasarkan deadline terdekat | `Task::scopePriority()` |
| **Aturan inti #2** — Hitung sisa hari menuju deadline | `$task->days_left` |
| **Aturan inti #3** — Tugas selesai ditandai | `$task->markDone()` |
| **Aturan inti #4** — Tugas terlambat diberi penanda | `$task->status` |
| **Responsible AI** — Perlindungan data pribadi | Login (Breeze), `TaskPolicy`, `CoursePolicy` |
| **AI Card: Workflow Creation** — Alur pengingat deadline otomatis | `User::reminderTasks()` + lonceng & pop-up notifikasi |
| **Responsible AI** — Pengaturan waktu & frekuensi notifikasi | Pengaturan Notifikasi di Profil (`reminder_days`, `reminder_popup`) |
| **Pengingat WhatsApp H-2 & H-1** — Algoritma 4 langkah: siapa → tugas apa → susun pesan → kirim & catat | `WhatsAppReminder::run()`, memakai ulang Aturan #2 (`days_left`) dan #3 (`is_done`) |
| **Rekomendasi Sumber Belajar** — Dekomposisi → Abstraksi → Pola → Algoritma | `LearningSources::keywordFor()` (judul → kata kunci) + `LearningSources::for()` (kata kunci → tautan) |

Logika status (algoritma) di `app/Models/Task.php`:

```
Apakah tugas sudah selesai?           → Ya  → SELESAI
Apakah deadline sudah lewat?          → Ya  → TERLAMBAT
Apakah deadline ≤ 2 hari lagi?        → Ya  → SEGERA
Selain itu                                  → AKTIF
```

Status **tidak disimpan** di database, melainkan **dihitung** setiap kali ditampilkan,
karena nilainya selalu berubah mengikuti waktu.

---

## Peta File Penting

| File | Isi |
|---|---|
| `app/Models/Task.php` | **Inti CT** — 4 aturan inti |
| `app/Models/User.php`, `app/Models/Course.php` | Model & relasi |
| `app/Http/Controllers/DashboardController.php` | Perhitungan statistik dashboard |
| `app/Http/Controllers/TaskController.php` | CRUD tugas, pencarian, filter |
| `app/Http/Controllers/CourseController.php` | CRUD mata kuliah |
| `app/Http/Controllers/NotificationController.php` | Halaman & pengaturan notifikasi |
| `app/Providers/AppServiceProvider.php` | Data lonceng notifikasi untuk semua halaman (View Composer) |
| `app/Listeners/QueueReminderPopup.php` | Menandai pop-up pengingat setelah login |
| `app/Http/Requests/TaskRequest.php` | Validasi form tugas + lampiran + cek hak akses |
| `app/Models/TaskAttachment.php`, `AttachmentController.php` | Lampiran: aturan upload, buka/unduh, hapus |
| `app/Services/WhatsAppReminder.php` | Pengingat WhatsApp H-2 & H-1: siapa dikirimi, tugas apa, isi pesan |
| `app/Services/WhatsAppSender.php` | Jembatan ke API Fonnte (kirim pesan WA) |
| `app/Console/Commands/SendWhatsAppReminders.php` | Perintah `php artisan reminders:whatsapp` (dijalankan tiap jam) |
| `app/Http/Controllers/WhatsAppSettingsController.php` | Simpan nomor/jam/saklar WA + tombol Kirim Pesan Uji |
| `app/Support/LearningSources.php` | Rekomendasi Sumber Belajar (aturan kata kunci + daftar situs) |
| `app/Policies/TaskPolicy.php`, `CoursePolicy.php` | Hak akses: hanya pemilik data |
| `database/migrations/` | Struktur tabel |
| `database/seeders/DatabaseSeeder.php` | Data demo |
| `resources/views/` | Tampilan (Blade + Bootstrap) |
| `resources/scss/app.scss` | Tema warna hijau |
| `lang/id/` | Pesan dalam Bahasa Indonesia |
| `tests/Feature/TaskRulesTest.php` | Test untuk 4 aturan inti |

## Batasan Sistem

Sesuai pembatasan masalah: TaskMate Campus **hanya** berfokus pada pencatatan dan pemantauan
tugas kuliah — bukan aplikasi manajemen waktu secara keseluruhan dan bukan sistem
pengelolaan akademik.

# Bahan Presentasi — TaskMate Campus

> Panduan bicara untuk presentasi UAS Computational Thinking, Kelompok 5 Kelas B.
> Urutan bagian di bawah = urutan yang disarankan saat presentasi.

---

## 1. Pembuka (± 1 menit)

**TaskMate Campus** adalah website untuk membantu mahasiswa UIN Sunan Gunung Djati Bandung
**mencatat tugas kuliah dari berbagai sumber, mengurutkannya berdasarkan deadline,
dan tidak terlambat mengumpulkan tugas.**

**Masalah yang diangkat:** info tugas tersebar (grup WhatsApp, e-Knows, papan kelas, lisan dosen),
sehingga mahasiswa lupa atau terlambat mengumpulkan.

**Solusi:** satu tempat untuk mencatat semua tugas, dengan prioritas dan pengingat otomatis.

---

## 2. Teknologi yang Digunakan

### Ringkasan

| Bagian | Teknologi | Versi | Fungsinya di proyek ini |
|---|---|---|---|
| Bahasa pemrograman (server) | **PHP** | 8.3 | Menjalankan logika aplikasi |
| Framework backend | **Laravel** | 12 | Kerangka utama: routing, database, login, validasi |
| Autentikasi | **Laravel Breeze** | 2.4 | Fitur daftar, masuk, lupa password, ubah password |
| Framework tampilan | **Bootstrap** | 5.3 | Tata letak, tombol, kartu, form, responsif |
| Ikon | **Bootstrap Icons** | 1.13 | Ikon di menu, tombol, dan status |
| Template tampilan | **Blade** (bawaan Laravel) | — | Menggabungkan HTML dengan data dari database |
| Gaya / warna | **Sass (SCSS)** | — | Tema hijau & mode gelap |
| Build CSS & JS | **Vite** | 7 | Menggabungkan & memperkecil file CSS/JS |
| JavaScript | **JavaScript biasa** (tanpa framework) | — | Konfirmasi hapus, simpan pengaturan otomatis, tombol bagikan |
| Database | **MySQL** | 8.4 | Menyimpan akun, mata kuliah, dan tugas |
| Server lokal | **Laragon** | — | Menjalankan PHP + MySQL di laptop |
| Lihat database | **HeidiSQL** | — | Melihat isi tabel secara langsung |
| Pengujian | **PHPUnit** (bawaan Laravel) | — | 81 test otomatis |
| Version control | **Git + GitHub** | — | Menyimpan riwayat perubahan kode |
| Hosting online | **Railway** | — | Agar website bisa diakses orang lain lewat internet |
| Editor | **Visual Studio Code** | — | Menulis kode |

### Kenapa memilih ini? (jawaban singkat kalau ditanya)

- **Laravel** — framework PHP paling populer, sudah menyediakan login, validasi, dan koneksi
  database, sehingga kami bisa fokus ke logika Computational Thinking, bukan membuat dari nol.
- **Bootstrap** — tampilan rapi dan **responsif** (HP, tablet, laptop) tanpa harus menulis CSS dari awal.
- **MySQL** — database relasional yang cocok untuk data terstruktur: mahasiswa → mata kuliah → tugas.
- **Breeze** — paket login resmi Laravel yang ringan; tampilannya kami ubah ke Bootstrap
  dan Bahasa Indonesia.
- **Tanpa fitur AI** — sengaja, agar logika sistem bisa kami pahami dan jelaskan sepenuhnya.
  Semua keputusan sistem memakai **aturan (rule-based)** yang jelas.

---

## 3. Cara Kerja Aplikasi (Arsitektur MVC)

Laravel memakai pola **MVC (Model – View – Controller)**:

```
Pengguna klik / isi form
        │
        ▼
   ROUTE (routes/web.php)          → menentukan alamat, mis. /tasks, /dashboard
        │
        ▼
   CONTROLLER (app/Http/Controllers) → mengatur alur: ambil data, simpan, hapus
        │
        ▼
   MODEL (app/Models)              → aturan data & logika CT (status, sisa hari, prioritas)
        │                            ↕  MySQL
        ▼
   VIEW (resources/views, Blade + Bootstrap) → halaman yang dilihat pengguna
```

**Contoh alur "Tambah Tugas":**
1. Mahasiswa mengisi form (nama tugas, mata kuliah, deadline).
2. `TaskRequest` memeriksa isian (wajib diisi, format tanggal benar, mata kuliah miliknya sendiri).
3. `TaskController@store` menyimpan ke tabel `tasks`.
4. Halaman Daftar Tugas menampilkan tugas, otomatis terurut berdasarkan deadline terdekat.

---

## 4. Struktur Database

Ada **4 tabel utama** (tabel lain seperti `sessions` dan `cache` adalah bawaan Laravel):

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `users` | name, nim, prodi, semester, email, password, pengaturan (pengingat, tema, urutan) | Data mahasiswa. Password disimpan **terenkripsi (hash)** |
| `courses` | user_id, name | Mata kuliah milik tiap mahasiswa |
| `tasks` | user_id, course_id, title, description, deadline, is_done, completed_at | Data tugas |
| `task_attachments` | task_id, original_name, path, mime_type, size | Lampiran dokumen tugas (file-nya di storage privat) |

**Relasi:** satu mahasiswa punya banyak mata kuliah, dan satu mata kuliah punya banyak tugas.
Jika mata kuliah dihapus, tugas di dalamnya ikut terhapus (*cascade*).

> **Poin menarik:** status tugas (Terlambat / Segera / Aktif / Selesai) **tidak disimpan** di database,
> tetapi **dihitung setiap kali ditampilkan**, karena status selalu berubah mengikuti waktu.

---

## 5. Hubungan dengan Computational Thinking ⭐ (bagian terpenting)

| Pilar CT | Penerapan di TaskMate Campus |
|---|---|
| **Dekomposisi** | Masalah besar "sering telat kumpul tugas" dipecah menjadi: menerima info tugas → mencatat → memantau & menentukan prioritas → menyelesaikan & memperbarui status. Tiap bagian jadi satu fitur. |
| **Pengenalan Pola** | Semua tugas punya pola yang sama: nama, mata kuliah, deadline, status. Tugas yang dekat deadline selalu butuh perhatian lebih. |
| **Abstraksi** | Hanya data penting yang disimpan: `title`, `course_id`, `deadline`, `is_done`. Detail lain (misal siapa dosennya) diabaikan. |
| **Algoritma** | 4 aturan inti di `app/Models/Task.php` (lihat di bawah). |

### 4 Aturan Inti (Algoritma)

1. **Urutkan berdasarkan deadline terdekat** → `scopePriority()`
2. **Hitung sisa hari** menuju deadline → `days_left`
3. **Tandai tugas yang selesai** → `markDone()`
4. **Beri penanda tugas terlambat** → `status`

**Logika penentuan status:**

```
Apakah tugas sudah selesai?        → Ya → SELESAI   (hijau)
Apakah deadline sudah lewat?       → Ya → TERLAMBAT (merah)
Apakah deadline ≤ 2 hari lagi?     → Ya → SEGERA    (kuning)
Selain itu                               → AKTIF     (biru)
```

**Alur pengingat (Workflow Creation):** sistem mencari tugas yang belum selesai dan deadline-nya
≤ H-1 / H-2 / H-3 (sesuai pengaturan mahasiswa) → tampil di lonceng 🔔, halaman Notifikasi,
dan pop-up sekali setelah login.

---

## 6. Daftar Fitur

| Fitur | Penjelasan singkat |
|---|---|
| Landing page | Halaman pengenalan untuk pengunjung yang belum login |
| Daftar / Masuk / Lupa password | Akun mahasiswa (NIM, prodi, semester) |
| Dashboard | Total tugas, % tepat waktu, tugas aktif, 3 prioritas teratas, tugas terlambat |
| Daftar Tugas | Tambah, edit, hapus, centang selesai; pencarian & filter (mata kuliah, status) |
| Lampiran dokumen | Upload PDF, JPG, PNG, Word, Excel, PowerPoint, TXT, ZIP — maks. 5 file, 10 MB per file |
| Mata Kuliah | Tambah & hapus mata kuliah aktif |
| Notifikasi | Lonceng berisi jumlah pengingat, halaman Notifikasi, pop-up setelah login |
| Profil | Kartu mahasiswa, statistik, tombol **Bagikan progres** |
| Pengaturan | Urutan default, ringkasan dashboard, pengingat H-1/2/3, pop-up, **mode gelap** |
| Responsif | Tampilan menyesuaikan HP (menu bawah), tablet, dan laptop (menu samping) |

---

## 7. Keamanan & Responsible Computing

- **Login wajib** — semua halaman data hanya bisa dibuka setelah masuk.
- **Data pribadi terlindungi** — mahasiswa A tidak bisa melihat/mengubah tugas mahasiswa B
  (`TaskPolicy`, `CoursePolicy`). Sudah diuji: percobaan akses data orang lain ditolak (403).
- **Password di-hash** — tidak tersimpan dalam bentuk asli di database.
- **Validasi input** — isian form diperiksa sebelum disimpan (pesan error dalam Bahasa Indonesia).
- **Lampiran aman** — disimpan di folder privat dengan nama acak, hanya bisa dibuka pemilik tugas;
  jenis file dicek dari **isinya**, jadi file `.exe` yang diganti nama menjadi `.pdf` tetap ditolak.
- **Proteksi CSRF** — bawaan Laravel, mencegah pengiriman form palsu dari situs lain.
- **Pengguna mengatur sendiri notifikasinya** — kapan diingatkan dan apakah pop-up muncul.

---

## 8. Pengujian

- **90 test otomatis** (PHPUnit), semuanya **lulus**. Jalankan dengan `php artisan test`.
- Yang diuji antara lain: 4 aturan inti CT, tambah/edit/hapus tugas, pencarian & filter,
  hak akses (tidak bisa membuka data orang lain), notifikasi, pengaturan profil, dan landing page.
- Tampilan dicek di 4 ukuran layar: 360px (HP), 768px (tablet), 1280px (laptop), 1920px (monitor),
  dalam mode terang dan gelap.

---

## 9. Deploy (Online)

- Kode disimpan di **GitHub**, lalu **Railway** otomatis membangun dan menjalankan website.
- Railway menyediakan **server PHP + database MySQL** dan link **HTTPS**.
- Setiap ada perubahan kode (`git push`), Railway otomatis memperbarui website.
- File rahasia (`.env` berisi password) **tidak ikut diunggah** ke GitHub.

---

## 10. Alur Demo yang Disarankan (± 5 menit)

1. Buka **landing page** → jelaskan masalah & solusi.
2. **Masuk** dengan akun demo: `demo@taskmate.test` / `password` → tunjukkan **pop-up pengingat**.
3. **Dashboard** → statistik, tugas terlambat (merah), prioritas teratas.
4. **Tambah Tugas** dengan deadline besok dan **lampirkan file PDF soal** → kembali ke daftar, tugas langsung berlabel **"Besok"**
   dan naik ke urutan atas (bukti aturan prioritas).
5. **Centang** satu tugas → status berubah jadi **Selesai**, persentase di dashboard ikut berubah.
6. **Cari & filter** tugas berdasarkan mata kuliah / status.
7. **Lonceng notifikasi** & halaman Notifikasi.
8. **Profil → Pengaturan** → ubah pengingat H-3 dan nyalakan **mode gelap**.
9. Tekan **F12 → Ctrl+Shift+M** di Chrome untuk menunjukkan tampilan **HP & tablet** (responsif).
10. (Opsional) Buka **HeidiSQL** → tunjukkan tabel `tasks` terisi data yang baru ditambahkan.

---

## 11. Antisipasi Pertanyaan Dosen

| Pertanyaan | Jawaban singkat |
|---|---|
| Kenapa status tidak disimpan di database? | Karena berubah mengikuti waktu. Kalau disimpan, tugas yang kemarin "Aktif" bisa salah karena hari ini sudah "Terlambat". Jadi dihitung ulang setiap ditampilkan. |
| Bagaimana sistem menentukan prioritas? | Tugas belum selesai diurutkan dari deadline terdekat; tugas selesai ditaruh paling bawah. |
| Apa bedanya "Segera" dan "Aktif"? | "Segera" = deadline ≤ 2 hari lagi; "Aktif" = deadline masih lebih dari 2 hari. |
| Apakah data mahasiswa lain bisa dilihat? | Tidak. Setiap data dicek pemiliknya lewat Policy; sudah diuji dengan test otomatis. |
| Kenapa tidak pakai AI? | Agar seluruh logika bisa dipahami dan dijelaskan. Semua keputusan memakai aturan yang jelas (rule-based). |
| Kenapa notifikasi tidak lewat email/WhatsApp? | Untuk tahap ini cukup di dalam website (lonceng + pop-up) agar sederhana dan tidak bergantung layanan luar. Bisa dikembangkan nanti. |
| Apa batasan sistem? | Hanya fokus pada pencatatan & pemantauan tugas kuliah — bukan manajemen waktu menyeluruh atau sistem akademik kampus. |
| Pengembangan ke depan? | Notifikasi email/WhatsApp, lampiran file tugas, kalender, berbagi tugas antar teman sekelas. |

---

## 12. Tim

| Nama | Peran |
|---|---|
| Fhatan Rafsya Indarto | Fasilitator |
| Khaira Hanifah Ramadhina | Analisis CT |
| M. Faris Adam Sumakerti Al-Hakim | Designer / Presenter |

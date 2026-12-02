# Portal Tim — backend operasional

Branch: `feature/team-portal`. UI tim yang sudah ada dihubungkan ke Laravel/Eloquent. Asumsi di bawah belum merupakan persetujuan mitra.

## Fitur

Revisi pengguna 2 Desember 2026: kode booking baru diterbitkan pada penerimaan Admin/Owner, bukan pengajuan pelanggan. Detail internal menyediakan kode, tombol salin dan tautan chat manual; pelanggan melihat popup sukses tanpa kode. Migration tambahan `2026_12_03_000003` mempertahankan kode lama dan mengizinkan NULL bagi pengajuan baru. Tombol WhatsApp mengambang memakai `WEVSNAP_WHATSAPP` yang harus diisi nomor resmi. Glyph WhatsApp berasal dari [Bootstrap Icons](https://github.com/twbs/icons/blob/main/icons/whatsapp.svg), berlisensi MIT; salinan lisensi disertakan di `public/images/wevsnap/whatsapp.LICENSE.txt`.

- Login internal berbasis email/password, regenerasi sesi, logout, rate limit, pemeriksaan akun aktif setiap request, dan respons internal tanpa cache.
- Owner/Admin: daftar/tambah booking, data pelanggan, fiksasi jadwal, alternatif manual, penolakan beralasan, kalender, proyek/brief, penugasan/checklist, pengelolaan kru, laporan jumlah status dan arsip proyek selesai.
- Editor: hanya tugas sendiri, brief, deadline, checklist, progres/riwayat, dan penyerahan tautan HTTPS. ID tugas milik Editor lain ditolak 404.
- Owner mewarisi fungsi Admin. Admin hanya membuat/mengubah akun Editor; perubahan akun Owner/Admin hanya oleh Owner. Akun sendiri tidak dapat dinonaktifkan/diganti perannya; minimal satu Owner aktif dipertahankan.
- Hasil dari Editor selalu `siap_dikirim`. Owner/Admin mencatat `terkirim` setelah konfirmasi pengiriman manual. Tidak ada WhatsApp API, payment gateway, atau upload video besar.

## Asumsi implementasi untuk review tim

1. Kolom akun lama `users.name` dan `users.email` dipertahankan; label nama dipetakan ke `name`, login memakai email. Tidak ada tabel akun kedua atau rename kolom lama menjadi `nama`/`username`. Migration menambahkan `role` dan `aktif`; akun lama default nonaktif.
2. Kapasitas sementara satu booking final per tanggal. Unique constraint `jadwal.tanggal_final` menjaga keputusan bersamaan. Booking dikunci dalam transaksi dan benturan diperiksa ulang saat fiksasi. Bila mitra mengizinkan acara paralel, perlu keputusan kapasitas, revisi validasi dan migration baru. Ini batas konservatif, bukan aturan mitra yang sudah final.
3. `status_jadwal=terkonfirmasi` digunakan untuk jadwal final. Status booking/proyek/tugas/hasil tetap terpisah dan mengikuti nilai kontrak.
4. Tanggal alternatif tidak menyetujui booking. Setelah konfirmasi klien manual, isi tanggal final dan periksa ulang. Penolakan juga boleh karena kebutuhan tidak dapat dipenuhi, tidak terbatas pada jadwal bentrok.
5. Kolom teknis `persentase_progres` pada `penugasan` dan snapshot `progres_pekerjaan` mendukung form persentase UI. Belum dikerjakan=0%, dikerjakan=1–99%, selesai=100%. Progres proyek adalah rata-rata bulat ke bawah dari persentase tugas tersimpan; proyek tanpa tugas tidak diberi persentase. Proyek hanya dapat ditandai selesai bila ada tugas dan semuanya selesai.
6. Waktu operasional memakai WIB (`Asia/Jakarta`). Menu brief/checklist/editing/upload/reminder memakai daftar tugas sendiri dan aksi pada detail tugas. Koordinasi memakai kalender final. Tidak ada notifikasi otomatis. Laporan tahap ini berupa jumlah status keseluruhan, belum filter periode atau laporan finansial.

## Menjalankan

Migration baru bersifat penambahan; migration lama tidak diubah.

```powershell
php artisan migrate
php artisan wevsnap:demo-team
composer run dev
```

Buka `http://127.0.0.1:8000/tim/login`. Perintah demo hanya untuk local/testing. Email: `owner.demo@example.test`, `admin.demo@example.test`, `editor.demo@example.test`. Password acak ditulis ke `storage/app/private/team-demo-credentials.txt`, diabaikan Git, jangan dipublikasikan. Akun yang sudah ada tidak ditimpa. Untuk produksi, operator harus menyediakan akun/kredensial privat, jangan memakai akun demo.

## Pengujian

```powershell
php artisan test
node --test tests/Frontend/booking.test.mjs tests/Frontend/customer-progress.test.mjs tests/Frontend/team.test.mjs tests/Frontend/team-operations.test.mjs tests/Frontend/team-work.test.mjs
npm.cmd run build
node tests/Frontend/team.browser.mjs
node tests/Frontend/team-operations.browser.mjs
node tests/Frontend/team-work.browser.mjs
node tests/Frontend/team-backend.browser.mjs
php tests/Fixtures/run-team-mysql.php
```

Harness MySQL membuat database acak terpisah pada koneksi lokal, menjalankan tes backend, lalu menghapus hanya database yang dibuat invocation itu. Tidak menjalankan `migrate:fresh` pada database aplikasi.

Acuan Figma yang dibaca langsung: desktop login `298:3`, dashboard Owner `313:3`, Admin `313:8`, Editor `313:14`, penugasan `313:13`, serta mobile pilihan akun `1463:1227` dan login Owner `1519:662`. Komponen, aset lokal, dan token UI lama dipakai kembali. Form tambahan mengikuti komponen lokal; tidak mengklaim semua layar pixel-perfect.

Cek progres publik tetap pekerjaan integrasi berikutnya dan tidak membuka data lewat endpoint yang belum selesai.

## Hasil verifikasi awal 2 Desember 2026 (sebelum revisi kode booking)

- Full suite: 87 tes PHP lulus, 671 assertions.
- Suite JavaScript: 24 tes lulus; Vite build berhasil.
- MySQL terisolasi: 38 tes booking/kode/backend tim lulus, 235 assertions; database pengujian dihapus setelah tes. Ini juga menguji batas input booking 100 karakter pada MySQL.
- Browser E2E memakai route/controller, CSRF, sesi dan SQLite tersimpan terisolasi, bukan endpoint tiruan. Alur publik booking → Admin fiksasi/proyek/penugasan → Editor checklist/progres/hasil → Owner pengiriman manual/proyek selesai lulus.
- Pada E2E, dashboard tiga peran dan form operasional diperiksa di 390/768/1024/1440 px tanpa horizontal overflow atau exception JavaScript. Artefak lokal di `storage/app/team-e2e` (diabaikan Git).
- Tiga suite browser fixture tim (dashboard/login, operasi booking/kalender, kru/tugas/hasil) juga lulus pada keempat viewport, termasuk menu keyboard, validasi, kondisi gagal, dan receipt yang cocok. Fixture secara eksplisit tidak memakai kontrak login/logout produksi.
- Migration penambahan dan akun demo dijalankan pada database pengembangan lokal. GET `/tim/login` merespons HTTP 200. Tidak ada commit, push, atau merge otomatis.

Usulan commit: `feat(team): implement role-based operational portal`.

## Verifikasi revisi kode booking

- 94 tes PHP lulus, 730 assertions; 43 tes domain pada MySQL terisolasi lulus, 283 assertions. Termasuk kode hanya saat persetujuan, kode lama dipertahankan, penerimaan ulang tidak mengganti kode, dan kegagalan/duplikasi kode membatalkan seluruh transaksi jadwal/status.
- 25 tes JavaScript lulus dan build Vite berhasil. Respons pengajuan publik tidak mengandung kode/ID; konfirmasi HTML fallback juga tidak menampilkan kode lama dari sesi.
- Browser form booking lulus pada empat viewport dengan popup sukses tanpa kode atau redirect. Nomor WhatsApp untuk tombol publik diambil dari konfigurasi tervalidasi, tanpa fallback nomor palsu.
- E2E Laravel tersimpan juga lulus setelah revisi: popup tanpa kode pada pelanggan, kode muncul setelah penerimaan, tombol salin benar-benar menulis ke clipboard, dan tautan chat manual tersedia. Tidak ada exception JavaScript atau overflow pada empat viewport. Uji tautan WhatsApp publik menggunakan nomor simulasi khusus tes, bukan konfigurasi lokal yang masih menunggu nomor resmi.
- Usulan commit revisi: `fix(booking): issue codes on approval and add floating WhatsApp contact`.


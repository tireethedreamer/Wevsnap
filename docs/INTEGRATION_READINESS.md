# Kesiapan Integrasi Wevsnap — Prompt 10

> Pembaruan 2 Desember 2026: dokumen ini adalah catatan audit historis 1 Desember, bukan inventaris backend terkini. Booking dan backend Portal Tim sudah ditambahkan; status dan hasil verifikasi terbaru ada di [TEAM_BACKEND.md](./TEAM_BACKEND.md). Cek progres publik tetap belum diimplementasikan.

Tanggal audit: **1 Desember 2026**. Branch: `feature/ui-pelanggan`.

**Kesimpulan:** antarmuka Prompt 01–09 dapat diperagakan dengan fixture terisolasi berlabel simulasi. Alur operasional booking → keputusan → proyek → progres → hasil **belum siap untuk demonstrasi end-to-end dengan data tersimpan**. Sistem **belum siap produksi**. MySQL tidak dapat dihubungi saat audit, dua endpoint publik masih HTTP 501, dan backend Portal Tim belum tersedia.

Audit tidak mengubah controller, model, route, middleware, migration, database, atau `.env`. Tidak menjalankan migration, seeder, pembuatan akun, commit, push, merge, pull, atau perpindahan branch. Tidak membaca/mencetak kredensial maupun data pelanggan. Dokumen spesifikasi lama yang menyatakan coding belum dimulai adalah konteks rancangan; inventaris berikut berasal dari source dan pengujian saat audit.

## 1. Inventaris backend yang benar-benar ada

`php artisan route:list --except-vendor -v` menunjukkan **9 route bisnis**, semuanya memakai grup `web`:

| Method / path | Named route | Controller dan perilaku source | Bukti pengujian / keterbatasan |
| --- | --- | --- | --- |
| GET `/` | `beranda` | `BerandaController@index`: paket aktif dari Eloquent → `pelanggan.beranda` | Rendering Blade diuji; query nyata terhalang MySQL |
| GET `/paket` | `paket.index` | `PaketController@index`: paket aktif → katalog | UI diuji dengan model transient; belum diuji dengan DB nyata |
| GET `/paket/{paket}` | `paket.show` | Binding `PaketLayanan`; paket tidak aktif ditolak 404 | Mapping id/named route diuji di UI; binding DB belum E2E |
| GET `/portofolio` | `portofolio.index` | `PortofolioController@index`: view galeri aset lokal | HTTP feature test 200, tanpa DB |
| GET `/booking` | `booking.create` | `BookingController@create`: paket aktif, query `paket` → `paketTerpilih` | Frontend memakai data tersebut; query DB belum dapat diverifikasi |
| POST `/booking` | `booking.store` | `BookingController@store`: `abort(501)` | HTTP feature test benar-benar menghasilkan 501 untuk HTML/JSON, termasuk isian kosong |
| GET `/booking/terkirim` | `booking.terkirim` | Kode dari session `kode_booking`; tanpa kode redirect ke form | Redirect HTTP diuji; kode session diuji terisolasi, bukan hasil persistensi booking |
| GET `/cek-progres` | `cek-progres.form` | `CekProgresController@form`: form tanpa akun | HTTP feature test 200, tanpa DB |
| POST `/cek-progres` | `cek-progres.cek` | `CekProgresController@cek`: `abort(501)` | HTTP feature test benar-benar menghasilkan 501 untuk HTML/JSON |

Selain route bisnis terdapat health route `/up` dari konfigurasi framework. Tidak ditemukan route API bisnis, login/logout, dashboard, kru, proyek, penugasan, keputusan booking, atau endpoint jadwal.

Model tersedia: `User`, `PaketLayanan`, `Klien`, `Booking`; enum `StatusBooking` memuat `menunggu_konfirmasi`, `disetujui`, `ditolak`. `Booking` memiliki relasi `klien` dan `paket`. Tidak ditemukan Form Request, service bisnis booking/lookup, policy, atau middleware peran aplikasi. Grup `web` menyediakan mekanisme standar session/CSRF Laravel; keberadaannya bukan bukti otorisasi domain atau validasi bisnis.

`config/auth.php` memakai session guard `web` dan provider Eloquent `User`. Ini konfigurasi dasar, **bukan implementasi login**. `bootstrap/app.php` belum mendaftarkan pemeriksaan peran aplikasi. Tidak ada route internal yang dibuka ke publik untuk menampilkan fixture.

## 2. Fitur terintegrasi dan batas fungsinya

| Fitur | Status integrasi saat audit |
| --- | --- |
| Header/footer, navigasi pelanggan, Beranda, Paket, Detail Paket, Portofolio | Named route nyata dipakai. Portofolio bekerja pada tes HTTP. Beranda/katalog/detail telah terhubung ke controller/model, tetapi keberhasilan membaca data nyata belum terbukti karena DB gagal terhubung. Galeri adalah aset presentasi, bukan hasil pekerjaan operasional. |
| Paket → Form Booking | Query GET `paket={id}` dibaca controller; radio POST memakai `paket_layanan_id`. Handoff, nilai terpilih, `old()` dan escaping diuji dengan fixture/model transient. |
| Form Booking | Action `booking.store`, method POST dan CSRF nyata. Validasi/kalender/dialog frontend berfungsi dalam tes. Persistensi, validasi server, kode unik dan status awal belum diimplementasikan. 501 ditampilkan sebagai gagal/belum tersedia. |
| Konfirmasi booking | Hanya memakai kode session dari server; tanpa kode tidak ada sukses. Redirect sukses di browser diuji dengan server fixture, **bukan keberhasilan backend produksi**. |
| Kalender pelanggan / jadwal bentrok | Komponen menerima `tanggalTidakTersedia` bila backend memasoknya. Controller saat ini belum memasok data/endpoint ketersediaan. UI menyatakan data ketersediaan belum tersedia; tanggal yang dapat dipilih bukan bukti jadwal kosong. |
| Cek Progres | Form memakai `cek-progres.cek`, POST `kode_booking` dan CSRF. GET form berfungsi; pencarian asli 501. Informasi booking dan tahapan hanya ditampilkan bila data server tersedia. Tidak ada progres/persentase sintetis. |
| Login/logout dan dashboard Owner/Admin/Editor | View, layout terpisah, error/loading/empty state siap. Tidak ada endpoint login/logout atau controller dashboard; agregat dan akun tidak diciptakan. Portal belum dapat diakses sebagai fitur aplikasi melalui route nyata. |
| Booking Masuk dan keputusan | Daftar/detail/dialog siap menerima data dan named route. Tidak ada endpoint keputusan atau data bentrok dari backend. Tidak ada perubahan status optimistis atau WhatsApp otomatis. |
| Kalender Tim, monitoring/detail proyek | Filter, navigasi bulan, pengurutan deadline, progress bar dan riwayat tersedia pada UI; data/route operasional belum ada. Persentase/deadline hanya dari input server, bukan perhitungan berdasarkan status. |
| Kru dan penugasan Editor | Daftar/detail/filter siap. Tidak ada backend pengelolaan kru atau penugasan; record transient hanya di fixture tes. |
| Pembaruan progres / catatan Editor | Form/riwayat reusable siap; komponen riwayat juga dipakai detail proyek Owner/Admin. Belum ada persistensi/riwayat nyata. |
| Hasil pekerjaan | Daftar/pratinjau hanya dari URL yang disediakan; URL berbahaya ditolak dan media kosong memiliki fallback. Penyerahan berupa tautan eksternal, tanpa upload video besar. Endpoint penyimpanan belum ada. |

Tidak ditemukan pemuatan fixture tes dari `app`, route produksi, atau resource runtime. Fixture dan registrasi route simulasi berada dalam `tests/Fixtures` dan hanya dieksekusi oleh harness lokal. Screenshot menggunakan label SIMULASI UI. Data demo paket, jika kelak dipakai, tetap harus berlabel demo dan tidak dianggap penawaran resmi.

## 3. Kontrak field, method, respons, dan konflik

| Bagian | Kontrak UI / bukti saat ini | Ketergantungan yang belum selesai |
| --- | --- | --- |
| Booking | POST `nama`, `nomor_whatsapp`, `jenis_acara`, `tanggal_diminta`, `lokasi`, `catatan`, `paket_layanan_id`; sesuai atribut domain `Klien`/`Booking` yang ada | `store` belum membaca/memvalidasi/menyimpan field. Batas panjang dan aturan frontend belum menjadi kontrak validasi server. Wajib validasi paket aktif, transaksi, kode acak unik dan status awal menunggu konfirmasi. |
| Ketersediaan | View opsional `tanggalTidakTersedia` berupa daftar tanggal | Belum ada sumber jadwal; jangan menghubungkan kalender ke data tebakan. Pemeriksaan bentrok dan fiksasi harus diulang server. |
| Lookup publik | POST `kode_booking`; view menerima `Booking` dengan relasi paket yang sudah dimuat dan opsional `tahapan` | Belum ada pencarian, verifikasi tambahan, pembatasan data/rate limit. Bentuk HTML `data-progress-response` adalah kontrak frontend yang disiapkan, belum respons controller nyata. |
| Akun internal | Model aktual `users`: `name`, `email`, `password`; UI dapat dikonfigurasi memakai email/username | Rancangan dokumen menyebut `nama`, `username`, `role`, `aktif`; migration/model aktual belum menyediakan kolom peran/aktif/username. Tim harus menyepakati pemetaan sebelum integrasi. Tidak mengganti field/backend secara diam-diam. |
| Dashboard dan operasional | View memakai data presentasi dan pemetaan named route yang disuplai controller | Tidak ada controller/route pemasok. Readiness route pada UI hanya memeriksa nama/method/parameter, **bukan** jaminan endpoint bekerja atau aman. |
| Keputusan booking | Kontrak opsional named POST accept/reject; alasan penolakan dan data bentrok dari server | Receipt `data-ops-decision` harus berasal dari backend setelah keputusan tersimpan, dengan id/status cocok. Backend saat ini belum menghasilkannya. |
| Progres/tugas/kru/hasil | Field domain: `status_pekerjaan`, `catatan`, `tautan_hasil`, `role`, `aktif`; POST dengan spoof PUT/PATCH bila kontrak menentukannya | `memberContract.name_field` harus cocok dengan backend. `progressContract.percentage_field` wajib diberikan secara eksplisit; rancangan data belum menentukan penyimpanan persentase. Tidak menambah kolom/status baru. |
| Respons penyimpanan | UI hanya menerima receipt `data-work-result` dengan target, jenis dan nilai cocok; JSON error 422 dipetakan ke field | Receipt adalah usulan integrasi frontend, belum kontrak controller yang tersedia. Respons 200 umum tidak dianggap berhasil. Riwayat/ringkasan tidak diubah secara optimistis; muat ulang mengambil data baru. Detail kontrak: `FRONTEND_TEAM_WORK.md`. |
| WhatsApp | Komunikasi manual; tidak ada pengiriman otomatis | `app/config/wevsnap.php` berada di luar `config/`; probe menunjukkan `config('wevsnap')` belum termuat. Perlu integrator backend memperbaiki lokasinya dan mengonfirmasi nomor resmi. Audit tidak memindahkan file atau mengaktifkan tautan berdasarkan dugaan. |

### Database dan otorisasi

Probe `tests/Fixtures/probe-integration.php` menjalankan **SELECT 1** dan, hanya jika berhasil, metadata schema baca-saja. Hasil aktual, termasuk pengulangan di luar sandbox: driver `mysql`, koneksi **gagal**, `Illuminate\Database\QueryException`, kode error **2002**. Driver session runtime `file`; config WhatsApp tidak termuat. Kegagalan tidak membuktikan schema kosong: tabel/kolom/data DB yang terpasang **belum dapat diperiksa**.

Source migration hanya berisi tabel framework (`users`, sessions/password reset, cache, jobs) dan `paket_layanan`. Tidak ditemukan migration domain `klien`, `booking`, `jadwal`, `proyek`, `penugasan`, checklist, progres, hasil. Keberadaan model Booking/Klien tidak membuktikan tabelnya sudah ada. Status migration terpasang tidak diuji dan migration tidak dijalankan.

Pelanggan tetap tanpa akun. Owner/Admin memiliki himpunan fungsi navigasi yang sama dengan urutan dashboard berbeda. Editor difilter oleh id penugasan pada tampilan; layout menolak data tanpa pengguna/peran yang cocok. **Semua ini hanya guard presentasi.** Otorisasi server, scoped query, akses lintas id, sesi login/logout, dan pembatasan data lookup belum dapat diuji karena endpoint terkait belum tersedia. Menyembunyikan tombol bukan perlindungan akses.

## 4. Pengujian yang benar-benar dijalankan

| Perintah / pemeriksaan | Hasil dan batas cakupan |
| --- | --- |
| `npm.cmd run build` | Lulus; Vite membangun Tailwind/Alpine. Diulang setelah perbaikan fokus menu pelanggan. |
| `php artisan route:list --except-vendor -v` | Berhasil; 9 route bisnis dengan middleware `web`. |
| `php tests/Fixtures/probe-integration.php` | Probe berjalan; koneksi MySQL gagal dengan kode 2002. Tidak ada write/query data pelanggan. |
| `php artisan test --filter='Customer\|TeamPortalViewTest\|TeamOperationsViewTest\|TeamWorkViewTest\|IntegrationReadinessTest'` | **47 tes lulus, 431 assertions**. Blade, HTTP publik tanpa DB, escaping, old input, guard tampilan, data kosong, dan kontrak. CSRF dinonaktifkan oleh Laravel dalam feature test; ini bukan verifikasi CSRF sesi produksi. |
| `node --test tests/Frontend/booking.test.mjs tests/Frontend/customer-progress.test.mjs tests/Frontend/team.test.mjs tests/Frontend/team-operations.test.mjs tests/Frontend/team-work.test.mjs` | **23 tes lulus**. Kalender, validasi, filter, pengurutan, kegagalan jaringan/HTTP, dan tidak ada sukses palsu. |
| `node tests/Frontend/booking.browser.mjs` | Lulus; empat viewport, validasi/fokus/old input, tombol sama lebar, kalender/keyboard/tanggal terblokir/tooltip/dialog, 501/422/200 tak dikenal, dan redirect konfirmasi simulasi. |
| `node tests/Frontend/customer-progress.browser.mjs` | Lulus; empat viewport, ditemukan/tidak ditemukan/kosong/error, loading, POST/CSRF form, tidak ada hasil lama tertinggal, kegagalan HTTP/jaringan. |
| `node tests/Frontend/team.browser.mjs` | Lulus; empat viewport, login/tiga dashboard, menu/profil, empty state, filter/kalender, loading dan gagal autentikasi. |
| `node tests/Frontend/team-operations.browser.mjs` | Lulus; empat viewport, lima layar operasional, filter/kalender/deadline, dialog, guard peran, kegagalan server dan receipt keputusan simulasi yang cocok. |
| `node tests/Frontend/team-work.browser.mjs` | Lulus; empat viewport, enam layar/empty state, filter/navigasi, validasi, loading/duplikasi submit, respons gagal, receipt cocok/tidak cocok, guard pemilik tampilan, riwayat, URL/media. |
| `node tests/Frontend/customer-pages.browser.mjs` | Lulus; empat viewport, Beranda/Paket/Detail/Portofolio, menu keyboard dan pemulihan fokus, handoff paket, galeri/aset gambar serta overflow. Gambar lazy di bawah viewport dimuat untuk screenshot penuh. |

Keenam skrip browser selesai dengan exit code 0 dan tanpa exception JavaScript. Seluruh browser memakai fixture/server lokal terisolasi. Pemeriksaan overflow dilakukan pada **390, 768, 1024, 1440 px**, disertai pencatatan exception JavaScript. Ini pengujian UI lintas ukuran dalam Chrome headless, bukan pengujian semua perangkat/browser atau transaksi backend nyata.

Full suite tanpa filter **tidak dijalankan**: `PaketLayananSeederTest` menggunakan `RefreshDatabase`/seeder, bertentangan dengan batasan tugas. `ExampleTest` meminta Beranda yang membutuhkan DB. Tidak ada klaim tes persistensi/E2E nyata lulus.

Artefak screenshot dan hasil JSON di `storage/app/customer-pages-ui`, `booking-ui`, `progress-ui`, `team-ui`, `operations-ui`, `work-ui` (diabaikan Git). Contoh desktop/mobile: `customer-pages-ui/customer-home-{1440,390}.png`, `booking-ui/booking-{1440,390}.png`, `work-ui/work-progress-{1440,390}.png`.

## 5. Perubahan audit

- `resources/js/app.js`: menu pelanggan mengembalikan fokus ke tombol pembuka saat ditutup, atau konten utama saat berubah ke ukuran desktop.
- `tests/Frontend/booking.browser.mjs`: tunggu body yang tersedia selama redirect; mencegah kegagalan tes akibat DOM transisi.
- `tests/Frontend/team-work.browser.mjs`: tunggu halaman detail siap sebelum klik tautan progres.
- Tambahan `IntegrationReadinessTest`, probe metadata baca-saja, fixture/browser test halaman pelanggan, dan laporan ini. Tidak menambah endpoint atau data produksi.

Usulan pesan commit untuk review berikutnya (tidak dijalankan): `test: audit frontend integration readiness and restore menu focus`, tetap pada branch `feature/ui-pelanggan`.

Dua kegagalan awal tes browser booking/Editor berasal dari waktu tunggu navigasi dan lulus setelah skrip diperbaiki. Tes halaman pelanggan menemukan pemulihan fokus menu yang belum konsisten; frontend diperbaiki dan diuji ulang. Riwayat kegagalan ini tidak dianggap kegagalan persistensi atau keberhasilan backend.

## 6. Prioritas pekerjaan backend dan kesiapan UAS

1. **P0 — Lingkungan dan skema:** pulihkan koneksi MySQL, review schema/migration yang disepakati, selaraskan akun internal (`name`/`nama`, email/username, role/aktif), dan perbaiki pemuatan config. Penerapan migration/data resmi dilakukan integrator setelah persetujuan, bukan oleh audit ini.
2. **P0 — Booking publik:** Form Request + transaksi Klien/Booking, paket aktif, kode acak unik, status awal `menunggu_konfirmasi`, respons error 422 dan redirect dengan kode session sesudah berhasil. Uji pengiriman ulang/duplikasi dan kegagalan transaksi.
3. **P0 — Akses aman:** login/logout dengan pengelolaan sesi, middleware/policy Owner=Admin, scope penugasan Editor. Tentukan verifikasi lookup publik dan rate limit sebelum membuka data booking/progres.
4. **P1 — Jadwal/keputusan/proyek:** sumber jadwal nyata, pemeriksaan ulang bentrok saat fiksasi, keputusan dan alasan penolakan, proyek dari booking disetujui, kalender dan agregat dashboard. Konfirmasi WhatsApp tetap manual.
5. **P1 — Tugas/progres/hasil:** sepakati persentase dan bentuk respons, simpan riwayat bertanggal/catatan Editor dan URL hasil dengan otorisasi, pasok view-model ke komponen yang ada. Jangan menghasilkan angka/log palsu.
6. **P1 — E2E dan gladi UAS:** setelah backend siap, uji pelanggan mengajukan → kode → Owner/Admin memutuskan → penugasan → Editor menyimpan progres/hasil → pelanggan melihat ringkasan. Uji penolakan akses lintas pengguna, verifikasi/rate limit, validasi server, CSRF dan kondisi kegagalan dengan DB pengujian yang diizinkan.

**Demo antarmuka:** tersedia sebagai materi screenshot/pengujian lokal berlabel simulasi. **Demo sistem fungsional tersimpan:** belum siap; booking/lookup 501 dan Portal Tim belum memiliki backend. **Produksi:** tidak siap. Jangan menyajikan receipt fixture atau akun transient sebagai bukti transaksi/otorisasi nyata.

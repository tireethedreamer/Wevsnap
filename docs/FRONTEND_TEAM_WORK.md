# Frontend Portal Tim — Prompt 09

Implementasi menggunakan layout Portal Tim Prompt 07–08 dan sumber Figma desktop `297:3`, mobile `1460:3`. Halaman belum dipublikasikan melalui route produksi karena autentikasi, otorisasi, dan endpoint internal belum tersedia. Tidak ada perubahan database atau backend.

## View dan data integrasi

| View | Data dari backend |
| --- | --- |
| `tim.crew.index` | `members`, `aktivitasKru` |
| `tim.crew.show` | `member`, `penugasanAnggota`, `memberContract` |
| `tim.tasks.index` | `tugas`, `prioritas` |
| `tim.tasks.show` | `task`, `riwayatProgres` |
| `tim.tasks.progress` | `task`, `checklist`, `riwayatProgres`, `progressContract` |
| `tim.tasks.results` | `task`, `hasilPekerjaan`, `handoffContract` |

Data daftar/detail berupa array presentasi, bukan asumsi relasi Eloquent. Nama/domain status mengikuti `DATA_CONTRACT.md`. `foto_url`, `preview_url`, `jenis_media`, `nama_proyek`, `persentase_progres`, label waktu, dan ringkasan penugasan bersifat opsional dan harus berasal dari backend. Foto/pratinjau yang tidak tersedia memakai placeholder teks. Persentase tidak dihitung dari status atau checklist. Riwayat memakai `catatan`, `waktu_pembaruan`, `status_baru` atau label server, dan opsional `editor`; komponen yang sama dipakai detail proyek Owner/Admin.

`teamRoutes` memetakan nama route GET tanpa parameter untuk sidebar (`crew`, `tasks`, `dashboard`). `workRoutes` memetakan `member-show`, `task-show`, `task-progress`, `task-results`; setiap record membawa `detail_params` sesuai nama parameter route yang nyata. Tanpa route terdaftar, tautan menampilkan kondisi belum tersedia. `teamBackUrl` memakai route tersebut bila tersedia.

## Penyimpanan yang masih menunggu backend

Kontrak form opsional: `route` (nama route nyata), `parameters`, `method` (`POST`, `PATCH`, `PUT`). `memberContract` harus memberikan `name_field` (`name` atau `nama`) berdasarkan kontrak endpoint. `progressContract` harus memberikan `percentage_field` yang disepakati backend; ini bukan penetapan kolom database baru. Field lainnya adalah `status_pekerjaan`, `catatan`, `role`, `aktif`, dan `tautan_hasil` sesuai jenis form. Semua form menyertakan CSRF dan mendukung `old()`/error bag.

Tanpa kontrak lengkap, UI tidak mengirim perubahan dan menjelaskan bahwa penyimpanan belum tersedia. Respons HTTP 200 tanpa konfirmasi yang dikenal tidak dianggap berhasil. Kontrak respons yang disiapkan: backend merender `tim.work.receipt` hanya sesudah persistensi berhasil, dengan `targetId`, `kind` dan nilai yang benar-benar tersimpan (`status` + `percentage`, `link`, atau `name` + `role` + `active`). UI memeriksa kecocokan target/nilai, lalu menawarkan muat ulang. UI tidak menambahkan log atau mengubah ringkasan secara optimistis. Integrasi ini perlu disesuaikan jika backend menetapkan respons lain; bukan kontrak backend yang sudah tersedia.

Backend wajib menerapkan `auth`, pemeriksaan peran/policy, pembatasan query penugasan Editor, validasi server, dan kontrol akses hasil. Owner/Admin mempunyai fungsi pengelolaan yang sama. Pemeriksaan peran/pemilik pada Blade hanya pertahanan tampilan, bukan otorisasi. Penyerahan hasil menyimpan tautan HTTPS eksternal; tidak ada upload video/file besar. HTTP hanya diizinkan untuk origin aplikasi sendiri agar kompatibel dengan pengembangan lokal.

## Verifikasi terisolasi

`php artisan test --filter=TeamWorkViewTest`, `node --test tests/Frontend/team-work.test.mjs`, `node tests/Frontend/team-work.browser.mjs`, dan `npm run build`.

Browser memakai fixture PHP yang tidak menyentuh database maupun route aplikasi. Akun, kru, tugas, pratinjau SVG dan hasil simulasi diberi label SIMULASI UI. Screenshot keenam halaman pada 390 dan 1440 px disimpan di `storage/app/work-ui/work-{crew,member,tasks,task,progress,results}-{390,1440}.png`. Viewport 768/1024 juga diuji untuk overflow. Folder hasil uji diabaikan Git.

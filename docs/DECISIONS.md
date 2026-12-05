# WEVSNAP — Keputusan Proyek dan Hal yang Perlu Dikonfirmasi

## Keputusan yang sudah jelas dari diskusi dan sumber

| Keputusan | Status | Dampak |
|---|---|---|
| Studi kasus Wevsnap | Tetap | Satu sistem untuk RPL dan tugas terkait |
| Fokus pengembangan awal | Tetap | Portal pelanggan dulu, lalu integrasi tim |
| Bahasa & stack | Dipilih kelompok melalui diskusi | PHP, Laravel, Blade, Tailwind CSS, Alpine.js, MySQL |
| Klien tanpa akun | Sesuai UML | Form publik dan cek status terbatas |
| Booking tidak otomatis diterima | Sesuai UML | Status awal Menunggu Konfirmasi, keputusan Admin/Owner |
| Owner memiliki akses Admin | Sesuai UML | `role` pada user internal |
| WhatsApp manual | Sesuai UML | Tombol tautan, tidak ada bot/API otomatis |
| Hasil disimpan berupa tautan | Sesuai UML | Tidak mengunggah video besar ke server |
| UI pelanggan ada desktop + mobile | Terlihat di Figma | Responsif, pola visual mengikuti Figma |
| Desain Figma tersedia; aplikasi sudah memiliki UI pelanggan, Portal Tim, dan integrasi progres awal | Status repository per 5 Desember 2026 | Kesiapan produksi dan persetujuan mitra tetap belum dinyatakan |

## Belum final — perlu diputuskan dan ditulis di sini sebelum coding terkait

| Topik | Usulan default aman | Yang harus dikonfirmasi |
|---|---|---|
| Cek progres publik | Usulan aman: kode booking acak + nomor WA tervalidasi, rate limit, pesan error generik. Implementasi awal memakai kode saja atas pilihan pengguna pada 5 Desember 2026 | Apakah mitra/kelompok menyetujui kode saja, kode+WA, atau tautan token/OTP? |
| DP/pembayaran | Hanya informasi dan konfirmasi manual, tanpa payment gateway | Langkah DP pada Figma akan dioperasikan bagaimana oleh mitra? |
| Harga/fasilitas paket | Diambil dari data mitra yang dikonfirmasi, bukan diarang | Paket mana aktif, harga sah, isi layanan final |
| Testimoni/portofolio | Gunakan aset dan testimoni asli berizin atau placeholder bertanda demo | Persetujuan publikasi konten |
| Struktur tabel user | **Dipilih dalam paket ini: `users`** Laravel untuk `Pengguna` internal | Tim memastikan semua modul memakai satu tabel yang sama |
| Penamaan tabel domain | **Dipilih dalam paket ini:** nama singular berbahasa Indonesia dari `DATA_CONTRACT.md` | Jangan mengubah tanpa PR dan pembaruan kontrak |
| Status proyek/hasil | Gunakan label status awal di `DATA_CONTRACT.md` | Persetujuan mitra akan alur kerja nyata |
| Informasi jam acara | Tanggal wajib, jam final dikelola Admin | Apakah klien harus memilih jam saat booking? |
| Hosting/domain dan backup | Baru pilih setelah aplikasi dan kebutuhan privasi jelas | Siapa operator, biaya, hosting, domain, HTTPS, backup |

## Format pencatatan keputusan baru

### 2026-12-02 — Revisi waktu pembuatan kode booking dan kontak WhatsApp
- Permintaan/otorisasi: pengguna meminta popup sukses tanpa kode saat pengajuan pelanggan; kode baru dibuat saat Admin/Owner menerima booking dan dikirim manual melalui WhatsApp.
- Keputusan implementasi: booking baru berstatus `menunggu_konfirmasi` menyimpan `kode_booking=null`. Penerimaan membuat kode acak unik dalam transaksi yang sama dengan jadwal dan status. Penolakan/alternatif tidak membuat kode. Kode yang sudah ada sebelum revisi dipertahankan.
- Detail booking internal menampilkan kode setelah disetujui, tombol salin, dan tautan chat manual pelanggan. Tidak ada WhatsApp API atau pengiriman pesan otomatis.
- Semua halaman pelanggan mendapat tombol WhatsApp mengambang yang memakai `WEVSNAP_WHATSAPP`. Nomor kosong/tidak valid tidak menghasilkan tautan palsu. Nomor resmi harus dikonfirmasi pengguna/mitra sebelum konfigurasi diaktifkan.
- Dampak: migration baru membuat `booking.kode_booking` nullable dengan indeks unik tetap dipertahankan. Endpoint JSON pengajuan sukses memakai HTTP 201 dengan `pengajuan_tersimpan=true`, tanpa kode/ID pelanggan. Halaman sukses lama dipertahankan sebagai fallback form non-JavaScript.


### 2026-12-02 — Asumsi implementasi backend Portal Tim (belum persetujuan mitra)
- Permintaan pengguna: lanjutkan portal Owner, Admin, dan Editor.
- Pemetaan teknis: pertahankan akun Laravel `users.name`/`email`, tambahkan `role`/`aktif`; login memakai email. Akun lama tidak aktif secara default.
- Jadwal sementara dibatasi satu booking final per tanggal dengan unique constraint; kapasitas acara paralel masih perlu keputusan mitra. Jadwal final memakai `status_jadwal=terkonfirmasi`.
- Tambahan data teknis: `persentase_progres` pada penugasan dan snapshot riwayat; status proyek/tugas/hasil mengikuti nilai kontrak yang ada. Waktu operasional WIB.
- Owner mendapat semua fungsi Admin; Admin tidak dapat mengangkat akun menjadi Owner/Admin. Pengiriman hasil dicatat manual setelah Editor menyerahkan tautan.
- Detail batasan, skema, route, dan verifikasi: `docs/TEAM_BACKEND.md`. Seluruh poin kapasitas/status operasional tetap perlu review tim/mitra sebelum produksi.

### 2026-12-05 — Integrasi awal lookup progres pelanggan (pilihan pengguna; belum persetujuan mitra/kelompok)
- Pilihan pengguna: pencarian menggunakan kode booking saja, mengikuti form yang tersedia. Frame Figma dan usulan aman di atas mencatat kode + WhatsApp; perbedaan ini perlu dikonfirmasi sebelum produksi.
- Implementasi: POST, lima percobaan per menit per IP, respons tidak ditemukan generik, `Cache-Control: no-store`, dan keluaran terbatas pada status booking, nama paket, tanggal yang diajukan, progres rata-rata tugas, serta status penyerahan hasil.
- Data pelanggan, nomor WhatsApp, lokasi, catatan internal, brief, nama tugas/kru, dan tautan Drive tidak dikirim ke tampilan publik. Tidak ada perubahan skema.

### 2026-12-05 — Klasifikasi tahap progres Editor untuk demo (asumsi implementasi; belum persetujuan mitra/kelompok)
- Permintaan pengguna: sambungkan update Editor ke tahapan progres yang dilihat pelanggan agar alur dapat diuji end-to-end.
- Implementasi: Admin/Owner memilih kategori `sesi_foto_video` atau `editing` saat memberi penugasan. Tampilan pelanggan merangkum status dan persentase berdasarkan tugas dalam kategori itu; status booking yang disetujui menjadi tahap booking selesai, dan status hasil tetap mengikuti pencatatan pengiriman manual.
- Migration penambahan menambahkan `penugasan.tahap_publik` nullable. Tugas lama tanpa kategori tetap tampil sebagai agregat `Pengerjaan proyek`; tugas dan nama Editor tidak dipublikasikan.
- Ini asumsi pemetaan minimal berdasarkan kontrak tampilan Figma, bukan persetujuan mitra atas proses kerja final. Nilai status booking, tugas, dan hasil tidak diubah atau ditambah.

### 2026-12-05 — Membuka tautan hasil terkirim untuk pelanggan (implementasi demo; belum persetujuan mitra/kelompok)
- Permintaan pengguna: pelanggan dapat melihat dan membuka tautan hasil dari halaman cek progres.
- Implementasi: tautan HTTPS ditampilkan pada tahap Penyerahan hasil hanya setelah Owner/Admin mencatat status `terkirim`; tautan `siap_dikirim` atau URL tidak valid tidak ditampilkan. Tidak ada perubahan skema.
- Lookup tetap memakai kode booking saja sesuai pilihan demo sebelumnya. Kode bertindak sebagai akses ke ringkasan dan tautan hasil; metode ini perlu persetujuan mitra/kelompok dan verifikasi yang lebih kuat sebelum produksi.


```md
### YYYY-MM-DD — Judul keputusan
- Masalah: ...
- Disetujui oleh: ...
- Keputusan akhir: ...
- Berkas terdampak: ...
- Alasan / catatan: ...
```

**Aturan:** AI tidak boleh mengubah kolom `Status` dari “belum final” menjadi “disetujui” tanpa keputusan nyata dari tim/mitra.

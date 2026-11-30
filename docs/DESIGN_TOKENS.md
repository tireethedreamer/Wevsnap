# Token desain UI pelanggan Wevsnap

Sumber: Figma IMK-PROJECT, header desktop `712:3136`, footer desktop `712:3617`, header mobile `1397:4`, footer mobile `1580:282`, dan overlay menu `1572:640`. Konteks desain serta screenshot header, footer desktop, dan overlay diperiksa saat implementasi. Render footer mobile dari alat Figma tampak kosong; nilainya diambil dari konteks layer, sehingga perlu perbandingan visual lanjutan.

Token warna dan font berada di `resources/css/app.css` melalui `@theme` Tailwind 4.

| Token | Nilai | Penggunaan |
|---|---|---|
| `font-sans` | DM Sans, system fallback | Bobot 400, 500, 600, 700; disajikan lokal oleh plugin font Vite dari Bunny |
| `brand` | `#46080B` | Warna utama, footer mobile |
| `booking` | `#5E121B` | CTA Ajukan Booking |
| `cream` | `#F7EBE4` | Navigasi aktif desktop, footer desktop |
| `ink` | `#302323` | Teks isi desktop |
| `muted` | `#786763` | Navigasi dan teks sekunder desktop |
| `line` | `#E9DDD4` | Border desktop |
| `wordmark` | `#4A0B18` | Wordmark desktop |
| `caption` | `#9B706B` | Caption wordmark desktop |
| `mobile-brand` | `#581521` | Wordmark dan teks menu mobile |
| `mobile-muted` | `#857579` | Caption mobile; normalisasi layer overlay `#867579` |
| `menu-surface` | `#F7ECE8` | Hamburger, tombol tutup, menu aktif mobile |
| `menu-line` | `#EADCD6` | Border menu mobile |
| `footer-link` | `#641B26` | Kartu navigasi footer mobile; normalisasi tombol desktop `#641C2C` |
| `footer-line` | `#7A3842` | Border kartu footer |
| `on-brand` | `#F1E5E3` | Isi footer mobile |
| `on-brand-muted` | `#EBD8D7` | Caption/alamat footer mobile |
| `copyright` | `#D6BFC0` | Copyright footer mobile |

## Ukuran dan perilaku

| Elemen | Acuan dan implementasi |
|---|---|
| Header | Desktop 84 px termasuk border; mobile 70 px termasuk border |
| Container header | Maksimum 1440 px; padding desktop 44 px, mobile kiri 17 px/kanan 24 px |
| Wordmark | Desktop 32 px/bold; mobile 24 px/bold; berupa teks sesuai header Figma |
| Caption | Desktop 10 px; mobile 8 px |
| Navigasi desktop | 13 px; aktif bold, radius 11 px, tinggi 43 px |
| CTA header | 160 × 44 px, 13 px semibold, radius 11 px |
| Hamburger | 48 × 43 px, radius 10 px; ikon SVG asli 26 × 26 px |
| Overlay | Panel kanan maksimum 318 px; sisa minimum 32 px untuk backdrop; backdrop `rgba(31,31,36,.44)` |
| Item overlay | Minimum tinggi 55 px, jarak 12 px, radius 9 px |
| Footer desktop | Maksimum 1350 px, margin horizontal 46 px pada 1440 px, padding 39 px, radius 14 px; tiga kolom fleksibel |
| Footer mobile | Padding horizontal 20 px, satu kolom; tinggi mengikuti konten agar tetap terbaca |
| Breakpoint | `lg`/1024 px untuk navigasi horizontal dan footer krem; **pilihan implementasi**, bukan breakpoint yang ditentukan Figma |
| Lebar verifikasi | 390, 768, 1024, 1440 px |

Menu menggunakan dialog native dan Alpine.js: fokus terkurung saat modal terbuka, Escape/tombol tutup/backdrop menutup menu, scroll latar dikunci, dan resize ke desktop menutup menu. Navigasi tanpa JavaScript disediakan melalui `noscript` dan footer.

## Aset dan batas integrasi

- `public/images/wevsnap/logo-footer.svg`: aset resmi layer `712:3618`, ukuran asli 100 × 76.6355 px. Hanya dipakai pada footer desktop; footer mobile tetap menggunakan teks WEVSNAP.
- `public/images/wevsnap/menu.svg`: aset asli layer `1572:550`, ukuran 26 × 26 px.
- Nomor dan alamat di footer disalin dari Figma, bukan data pelanggan. Tautan WhatsApp belum diaktifkan karena nomor publikasinya belum dikonfirmasi dalam keputusan proyek. Tidak ada WhatsApp API.
- Portal Tim tampil sebagai teks noninteraktif dengan `aria-disabled`, karena belum ada named route internal. Tidak dibuat URL backend atau tautan ke prototipe Figma.
- Instagram memakai URL yang tercantum pada desain, membuka tab baru dengan `noopener noreferrer`.
- Beranda kini memuat Hero, Cara Booking, galeri karya, paket dari `$pakets`, CTA, dan testimoni ilustratif. Harga/fasilitas paket tidak diambil dari contoh Figma; data demo diberi penanda dan bukan penawaran resmi.
- Named route tetap digunakan; halaman tujuan selain Beranda belum memiliki view. Beranda HTTP masih bergantung pada query paket di controller yang sudah ada; fondasi Blade dapat diperiksa secara terisolasi tanpa mengubah backend/DB.

## Verifikasi ulang

Jalankan `npm run build`, lalu `php artisan test --filter=CustomerLayoutTest`. Tes ini merender Blade dan kontrak navigasi tanpa query database, migration, atau seeder. Pengujian browser harus memeriksa overflow, state aktif, ukuran aset, keyboard, Escape, backdrop, pengembalian fokus, serta resize saat menu terbuka.

Hasil pemeriksaan 1 Desember 2026:

- `npm run build`: berhasil; DM Sans beserta CSS/JS tersedia sebagai aset produksi lokal. Build pertama membutuhkan akses jaringan untuk mengambil font.
- `php artisan test --filter=CustomerLayoutTest`: 2 tes lulus, 18 assertion; seluruh komponen Blade dirender tanpa controller/DB.
- `node --check resources/js/app.js`, `php -l tests/Feature/CustomerLayoutTest.php`, dan `git diff --check`: berhasil.
- Chrome headless: tidak ada overflow horizontal pada 390/768/1024/1440 px; header 70 px pada mobile/tablet dan 84 px pada desktop; warna footer, font, dan geometri aset terverifikasi. Buka/tutup menu, Tab, Escape, klik backdrop, pengembalian fokus dan resize saat modal terbuka berhasil. Tidak ada error JavaScript atau pemuatan resource.
- Screenshot dan laporan lokal: `storage/framework/testing/ui-foundation/` (diabaikan Git), termasuk `layout-390.png`, `layout-768.png`, `layout-1024.png`, `layout-1440.png`, `menu-390.png`, `menu-768.png`, dan `report.json`. Script `render.php` dan `browser.mjs` di folder tersebut digunakan hanya sebagai harness pemeriksaan terisolasi.
- Route HTTP Beranda dan koneksi/tabel database belum diuji. Tidak dijalankan migration, seeder, atau seluruh suite yang mengandung tes database.

Integrasi Alpine mengikuti [dokumentasi instalasi resmi](https://alpinejs.dev/essentials/installation), dan pipeline CSS mempertahankan [plugin Tailwind untuk Vite](https://tailwindcss.com/docs/installation/using-vite).

## Tambahan Hero dan Cara Booking

Sumber yang diperiksa: Hero desktop `712:3155`, Hero mobile `1397:12`, timeline desktop `746:108`, judul mobile `1578:341`/`1578:342`, dan kelima kartu mobile `1578:250`–`1578:274`.

- DM Sans tetap digunakan untuk UI dan Hero mobile. Judul Hero desktop memakai `font-display`: **Cormorant Garamond 600**, sesuai frame yang diperiksa. Vite menyajikan font tersebut secara lokal; layout hanya ditambah alias font pada `@fonts`.
- Hero mobile: radius 18 px, tinggi 300 px, margin horizontal 16 px, judul 24/31 px, CTA 164 × 44 px. Desktop: radius 22 px, tinggi minimum 585 px, dua kolom berbanding 830:520, judul maksimum 83 px, CTA 258 × 57 px dan 240 × 57 px. CTA dapat turun ke baris berikutnya pada desktop sempit.
- Motif asli `public/images/wevsnap/hero-rosette.svg` berukuran 41.8 × 61.8 px, diulang dalam grid 77 × 76 px pada panel desktop. Ukuran intrinsiknya dipertahankan. Tidak digunakan sebagai logo atau foto pengganti.
- Foto latar tampak pada screenshot Figma tetapi tidak disertakan dalam aset hasil `get_design_context`. Bidang `brand` dengan label **Placeholder foto — aset resmi belum tersedia** dipakai sampai foto resmi tersedia; hasil belum sama persis dengan desain.
- Cara Booking mobile: lima kartu vertikal setinggi minimum 65 px, jarak 9 px, nomor 42 × 39 px, judul 14 px dan deskripsi 12 px. Desktop: lima kolom dengan nomor bulat 40 px, garis setinggi 7 px, judul section 30 px. Pergantian tampilan memakai breakpoint `lg` yang sudah ada.
- Pada tahap ini Cara Booking ditempatkan setelah Hero. Bagian desktop lain yang berada di antara kedua section pada Figma belum dibuat. Catatan konfirmasi Admin dan DP manual ditambahkan untuk memperjelas alur; tidak ada formulir atau integrasi pembayaran.

Token tambahan berada di `resources/css/app.css`:

| Kelompok token | Nilai |
|---|---|
| `hero-pattern`, `hero-wordmark`, `hero-pattern-caption` | `#661D2B`, `#FFF8F3`, `#E8C9C2` |
| `hero-eyebrow`, `hero-mobile-eyebrow` | `#E3B7AE`, `#F3D9D9` |
| `hero-services`, `hero-mobile-services`, `hero-description` | `#F9E8DE`, `#F5DFE0`, `#E9C9C1` |
| `hero-cta`, `hero-mobile-cta`, `hero-cta-ink` | `#F3E6DD`, `#F7EDE9`, `#4F1120` |
| `hero-secondary`, `hero-secondary-line` | `#632030`, `#BA8581` |
| `steps-surface`, `steps-heading`, `steps-intro` | `#F5EAE4`, `#4B1823`, `#755B5B` |
| `steps-track`, `steps-number` | `#CEB1AD`, `#672339` |
| `steps-title`, `steps-description` | `#50212B`, `#806D6B` |
| `steps-mobile-title`, `steps-mobile-description` | `#33272A`, `#806F73` |

Verifikasi tambahan: `npm run build` berhasil; `php artisan test --filter=CustomerLayoutTest` lulus 3 tes/29 assertion, termasuk urutan lima langkah dan CTA named route. Pemeriksaan Chrome headless pada 390/768/1024/1440 px lulus tanpa overflow, clipping CTA, atau error resource/JavaScript; font desktop dan geometri motif terverifikasi. Screenshot `home-sections-{390,768,1024,1440}.png` dan `home-sections-report.json` tersedia di `storage/framework/testing/ui-foundation/` yang diabaikan Git. Pemeriksaan menggunakan render Blade terisolasi tanpa query backend, migration, atau seeder.

## Pelengkapan Beranda: galeri, paket, testimoni, CTA

Sumber: galeri desktop `712:3633`, galeri mobile `1578:275`, kartu paket desktop `1102:192`/`1102:97`/`1102:287`, kartu mobile `1578:309`, testimoni desktop `746:132`, testimoni mobile `1580:230`, dan CTA desktop `712:3608`. Struktur dan konteks setiap section diperiksa langsung di Figma.

- Urutan desktop: Hero → Galeri → Paket → Cara Booking → CTA → Testimoni. Mobile: Hero → Cara Booking → Galeri → Paket → CTA → Testimoni. Grid area mengatur urutan visual tanpa menduplikasi komponen. Header, footer, Hero, dan isi Cara Booking dipertahankan. Panduan singkat desktop tiga langkah berada di luar section yang diminta dan belum ditambahkan.
- CSS tambahan terisolasi di `resources/css/home.css`, diimpor dari `app.css`. Jarak section 30 px pada mobile dan 60 px pada desktop, mengikuti pola layout yang sudah ada.
- Galeri: sepuluh kartu; mobile 206 px dengan media 212 px, desktop 262 px dengan media 420 px. Horizontal scroll native mendukung sentuhan, wheel horizontal, dan keyboard saat region mendapat fokus; petunjuk tersedia untuk pembaca layar. Foto, caption, dan urutan kini memakai satu daftar bersama di `gallery.blade.php`, tanpa `<source media>` yang mengganti foto berdasarkan breakpoint.
- Finalisasi Prompt 03 menemukan bahwa Figma desktop dan mobile memang memasangkan beberapa foto berbeda ke caption yang sama. Sesuai permintaan konsistensi antarlayar, **pemetaan mobile `1578:275` yang lengkap menjadi acuan bersama**: Wedding Story/a79bc, Prewedding/56fcc, Behind the Scenes/275e0, Tim Dokumentasi/f6e51, On Location/6e2f2, Wedding Highlights/6de9a, Momen Pilihan/a79bc, Persiapan Acara/275e0, Tim Kreatif/6e2f2, Dokumentasi/6de9a. Ini penyeragaman implementasi berdasarkan permintaan finalisasi, bukan klaim bahwa Figma asli identik. Seluruh foto berasal dari aset Figma yang sudah diunduh; tidak ada foto rekaan. Placeholder galeri desktop dan crop khusus pemetaan lama dihapus; ukuran kartu tetap berbeda, dengan `object-cover` yang menjaga rasio foto. Foto Hero tetap placeholder dari tahap sebelumnya.
- Tombol **More on Instagram** memakai `instagram` = `#B3293D` pada kedua ukuran sesuai permintaan tombol merah (desktop Figma memakai burgundy `#561523`). Tautan menuju Instagram resmi yang sudah ada dalam desain, dengan `noopener noreferrer`.
- Paket memakai satu `package-card` reusable. Urutan visual dari Figma: Sapphire, Emerald, Diamond. Hanya paket aktif dalam `$pakets` yang ditampilkan. Data kosong memiliki empty state; tidak ada tiga paket palsu sebagai fallback produksi. Deskripsi di-escape, nominal diformat dari string decimal tanpa float, harga/durasi nol atau data `[DEMO]` tidak dipromosikan sebagai penawaran final.
- Paket mobile memakai header `#F8EFEB`; desktop `#571422`. Penanda Sapphire `#4F84AF`, Emerald `#2D825F`, Diamond `#82619A`; latar ikon masing-masing `#E8F0FA`, `#E5F3EA`, `#E8F3FA`. Ketiga SVG asli berukuran 30 × 30 px dan tidak diubah ukurannya. Tinggi kartu fleksibel untuk rincian dari backend, minimum desktop 488 px.
- Sepuluh testimoni memakai teks dan nama contoh dari Figma. **Setiap kartu**, selain pengantar section, diberi label **Ilustrasi · bukan ulasan asli**. Tidak ada klaim bahwa nama/kutipan tersebut pelanggan terverifikasi. Lebar kartu 284 px mobile dan 394 px desktop; tinggi dapat bertambah untuk label yang wajib terlihat. Desktop memakai surface `#FCF9F5`, border `#E9D9D2`, judul `#481321`, isi `#4C3438`, penulis `#986D6B`.
- Mobile mempertahankan CTA ringkas **Ajukan Booking**. Desktop menampilkan panel **Book Your Appointment** dengan route `booking.create` dan `cek-progres.form`. Label **Cek Status Progres** di Figma memiliki tautan WhatsApp yang tidak sesuai; implementasi mengikuti fungsi label dan named route. Tidak ada WhatsApp yang diaktifkan.
- Pemeriksaan ulang `1397:3` dan `1578:339` mengonfirmasi bahwa CTA mobile hanya tombol 48 px setelah paket dan sebelum testimoni; tidak ada teks tambahan yang perlu ditambahkan. Urutan section desktop/mobile di atas dikonfirmasi ulang dari posisi node Figma dan dipertahankan. Konten serta desain CTA desktop tidak diubah.
- Pratinjau terisolasi memakai tiga model paket **tanpa disimpan**, berlabel `[DEMO]`, tanpa harga atau durasi rekaan. Fixture hanya ada di harness lokal `storage/framework/testing/ui-foundation/render.php`, bukan controller atau view produksi. Pengujian HTTP/DB dan halaman detail paket masih di luar cakupan.

Verifikasi: `npm run build` berhasil; `php artisan test --filter=CustomerLayoutTest` lulus 6 tes/57 assertion, termasuk empty state, data harga/durasi yang diberikan, escaping, paket nonaktif, sepuluh label ilustrasi, dan CTA. Chrome headless memeriksa 390/768/1024/1440 px, urutan section, overflow halaman, pemuatan aset, ikon 30 × 30 px, serta scroll keyboard/wheel dan akses ke kartu terakhir pada kedua carousel. Screenshot `home-complete-{390,768,1024,1440}.png` dan laporan `home-complete-report.json` disimpan dalam folder harness yang diabaikan Git. Tidak dijalankan migration atau seeder.

Setelah finalisasi pemetaan galeri: build berhasil dan tes meningkat menjadi **7 tes/99 assertion**. Pemeriksaan browser empat viewport kembali lulus, termasuk pembandingan semua pasangan `currentSrc`/caption dan urutannya antarlayar, CTA mobile hanya tombol 48 px, informasi desktop tetap terlihat, kedua horizontal scroll, dan tidak ada overflow/error resource. Screenshot dan laporan di folder harness diperbarui memakai fixture paket terisolasi tanpa query database.

# Ringkasan Sistem WebGIS PLN SIPJU UP3 Cirebon (Kondisi Terkini)

Dokumen ini merangkum arsitektur, data, dan seluruh fitur aktual aplikasi **PLN SIPJU (Sistem Informasi Penerangan Jalan Umum) UP3 Cirebon** sebagai acuan penyusunan **Laporan Tugas Akhir (TA)**, **Laporan Proyek SIG**, **Materi Presentasi (PPT)**, dan **Simulasi Tanya Jawab Dosen**.

## 1. Identitas & Akses Sistem
1. **Nama Aplikasi:** PLN SIPJU — Sistem Informasi Geografis Pemetaan dan Pengelolaan PJU PT PLN (Persero) UP3 Cirebon
2. **Pemilik / Pengembang:** Khonsaa Hilmi Mufiida (H1D023069)
3. **Domain Live:** https://www.sipju.id
4. **Repositori GitHub:** https://github.com/saahilmie/pju_cirebon
5. **Wilayah Cakupan (5 Kab/Kota UP3 Cirebon):** Kabupaten Cirebon, Kota Cirebon, Kabupaten Indramayu, Kabupaten Majalengka, dan Kabupaten Kuningan

## 2. Arsitektur & Tech Stack
1. **Backend:** Laravel 12 (PHP 8.3), REST API JSON terkompresi gzip
2. **Database:** PostgreSQL 17 (di Railway, volume persisten 500 MB, data aktual ~83,4 MB)
3. **Frontend & WebGIS:** Blade Templates, Alpine.js, Tailwind CSS v4, Vite, Leaflet.js 1.9.4 + Leaflet.markercluster 1.4.1
4. **Real-Time Notification:** Pusher WebSocket / Laravel Echo
5. **Deployment & Keandalan:** Docker container di Railway (`https://www.sipju.id`, TLS/SSL aktif) + Backup Otomatis Mingguan PostgreSQL via GitHub Actions (`.github/workflows/weekly-db-backup.yml`) yang menjalankan `pg_dump` v17 dan enkripsi **AES-256-CBC (PBKDF2)** tiap Senin 03:00 WIB (retensi artifact 90 hari)

## 3. Profil Data Aktual di Sistem
1. **Total Record Database:** ~119.555 baris data PJU (gabungan data PLN UP3 Cirebon & data inventaris Dishub)
2. **Titik PJU Terpetakan (dengan koordinat valid):** 45.000 titik aktif ditampilkan di peta:
   1. Meterisasi (`M`): 6.633 titik (hijau `#17C353`)
   2. Abonemen (`A`): 103 titik (kuning `#FBED21`)
   3. Unclear / Anomali (`U`): 38.264 titik (merah `#EB2027`)
3. **Data Spasial Batas Wilayah (GeoJSON resmi HDX-BPS, CRS EPSG:4326 / WGS 84):**
   1. 5 Kabupaten/Kota (`public/geojson/kabupaten.geojson`, 28 KB)
   2. 134 Kecamatan (`public/geojson/kecamatan.geojson`, 228 KB)
   3. 1.484 Desa/Kelurahan (`public/geojson/desa/*.geojson`, dimuat *lazy* per kabupaten saat zoom dekat atau saat memilih wilayah)

## 4. Fitur Utama Halaman WebGIS Map (`/map`)
1. **Batas Administrasi Multi-Level (GeoJSON Asli):**
   1. Menampilkan batas Kabupaten/Kota (garis putus-putus biru tua `#0369A1`), Kecamatan (garis putus-putus biru `#1E8CC0`), hingga Desa/Kelurahan (garis titik-titik biru muda `#29AAE1` saat zoom `>= 12` atau memilih wilayah, berhenti di level Desa tanpa RT/RW).
   2. Efek hover interaktif: area menjadi lebih terang dengan garis batas biru muda khas SIPJU (`#29AAE1`) serta tooltip nama wilayah dan jumlah titik PJU (`/api/map/area-counts`).
2. **Optimasi Performa & Marker Clustering "Bernapas" (Pulsing):**
   1. Endpoint `/api/pju-markers-lite` hanya mengirim tuple data inti dan dikompresi **gzip** sehingga 45.000 titik hanya berukuran ~354 KB (dimuat sekali tanpa tarik ulang saat geser/zoom).
   2. Pengelompokan titik menggunakan `Leaflet.markercluster` (`chunkedLoading`) dengan efek halo bernapas halus: warna **Biru khas SIPJU (`#29AAE1`)** secara default, dan otomatis mengikuti warna status (`#17C353` / `#FBED21` / `#EB2027`) ketika filter status aktif.
   3. Detail lengkap, foto (termasuk carousel foto untuk IDPEL Main), dan garis penghubung IDPEL Main ke tiang cabang dimuat secara *lazy* saat titik diklik (`/api/pju-markers/detail/{id}`).
3. **Verifikasi Koordinat Lapangan & Pin Penanda Data Dishub:**
   1. Input `Latitude`, `Longitude`, dan `IDPEL` (opsional) di pojok kiri bawah peta untuk memverifikasi data lapangan/Dishub secara langsung.
   2. **Analisis Spasial Point-in-Polygon** otomatis mendeteksi apakah titik masuk ke Desa/Kecamatan/Kabupaten di 5 wilayah UP3 Cirebon atau melenceng keluar wilayah.
   3. **Analisis Jarak Terdekat (Nearest Neighbor — Rumus Haversine)** lewat `/api/pju-markers/nearest` dalam radius 250 m: membedakan IDPEL valid yang sedikit bergeser dengan indikasi anomali/tidak sesuai (serta melacak lokasi IDPEL tersebut di database jika tercatat di koordinat lain).
   4. Fitur **Tancapkan Pin** dengan kolom catatan/deskripsi tersimpan di browser + menu **Filter `Pin (N)`** dengan mode **Tampilkan Pin Saja** dan tombol zoom langsung ke pin.
4. **Kontrol GIS & Ekspor Cetak Verifikasi:**
   1. Pencarian IDPEL, filter berjenjang Regional -> Kecamatan -> Desa/Kelurahan, Status, Daya (`10 VA` / `20 VA Potensi Ilegal`), dan toggle `With Photo` / `All Data`.
   2. **Basemap Switcher** gratis tanpa API key: Peta Jalan Standar (OpenStreetMap), Citra Satelit (Esri World Imagery), dan Peta Polos Terang (monokrom OSM).
   3. Toolbar kiri: Zoom `+`/`-`, Reset View (Home ke seluruh 5 wilayah), Fullscreen, toggle Cek Koordinat, toggle Legend, dan **Cetak / Simpan Peta (PDF)** lengkap dengan tabel daftar Pin Verifikasi untuk dibagikan internal ke petugas lapangan/Dishub tanpa membuka akses login web ke pihak luar.
   4. MiniMap inset tersinkronisasi (pojok kanan bawah), Scale Bar (pojok kiri bawah), serta tampilan detail gaya Google Maps (mini-popup + panel detail kanan tanpa menutup/menggelapkan peta).

## 5. Fitur Manajemen Data Lainnya
1. **Dashboard (`/dashboard`):** Ringkasan KPI, progres kelengkapan data (Foto, Koordinat, IDPEL, District), grafik Stats Progress, peta ringkas Maps Progress, distribusi regional, dan ringkasan pengguna.
2. **PJU Report (`/pju-report`):** Tabel inventaris PJU lengkap dengan pencarian multi-kolom, filter Regional/Status/IDPEL, tambah/edit/hapus, bulk update status, bulk delete, import CSV/Excel, dan export Excel.
3. **Analytics (`/analytics`):** Grafik distribusi Status Meter, jumlah PJU per Wilayah, distribusi Daya, serta analisis anomali IDPEL.
4. **Update Data Kolektif:**
   1. **Bulk Photo Upload (`/photo-upload`):** Upload banyak foto sekaligus dengan auto-matching 4 format penamaan file (`IDPEL.jpg`, cabang `(1)`, dan koordinat `_lat,lng`).
   2. **Bulk Status Update (`/bulk-status-update`):** Pembaruan status KDAM massal langsung dari file Excel (`.xlsx`/`.xls`) atau CSV dengan pratinjau jumlah data updated, skipped, dan not found.
   3. Keduanya dilengkapi panduan **Process Chart chevron horizontal** yang ringkas dan profesional.
5. **User Management (`/users`):** Kontrol akses berbasis peran (RBAC: Super Admin, Admin, Employee), dengan pengelolaan pengguna dibatasi khusus untuk Super Admin.

## 6. Standar Tampilan & Catatan Penulisan
1. **Palet Warna Resmi PLN SIPJU:** Biru muda (`#29AAE1`), putih (`#FFFFFF`), warna status (`#17C353`, `#FBED21`, `#EB2027`), bulk edit (`#F97316`, `#A855F7`), dan 5 warna regional di legend. Sudut komponen diseragamkan tegas `4px`.
2. **Aturan Penulisan Laporan & PPT:** Sajikan seluruh fitur di atas sebagai bagian integral dari sistem (tidak perlu ditulis sebagai "fitur update baru"), gunakan bahasa akademis namun ringkas, dan hindari teks terlalu padat pada slide PPT.

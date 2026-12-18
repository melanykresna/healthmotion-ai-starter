# HealthMotion AI — Starter Project

Prototype aplikasi monitoring postur duduk berbasis Laravel, MySQL, MediaPipe Pose, dan Python FastAPI.

## Arsitektur

- Laravel: antarmuka web, endpoint aplikasi, dan penyimpanan riwayat.
- MediaPipe Pose Landmarker: berjalan di browser melalui webcam dan menghasilkan 33 landmark.
- FastAPI: menghitung fitur postur dan melakukan klasifikasi.
- MySQL: menyimpan ringkasan sesi monitoring.
- Random Forest: disiapkan sebagai model ML yang dapat dilatih dari dataset berlabel. Sebelum model tersedia, API menggunakan baseline aturan geometris agar prototipe tetap dapat dicoba.

**Batasan:** ini prototipe edukasi ergonomi, bukan alat diagnosis medis. Kategori postur bukan penilaian klinis.

## Kebutuhan

- Windows 10/11 64-bit
- PHP 8.2+ dan Composer (gunakan Laragon jika tersedia)
- MySQL/MariaDB
- Python 3.10–3.12
- Webcam dan browser modern
- Koneksi internet saat pertama kali membuka halaman untuk mengambil library dan model MediaPipe dari CDN.

## Instalasi Windows

1. Ekstrak folder ini ke `C:\laragon\www\healthmotion-ai`.
2. Buka PowerShell di folder tersebut.
3. Jalankan:

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\setup.ps1
```

Script akan membuat proyek Laravel pada subfolder `laravel`, memasang dependensi Python pada `python-service\.venv`, dan menyalin berkas integrasi.

4. Buat database MySQL bernama `healthmotion_ai` melalui phpMyAdmin atau Laragon.
5. Edit `laravel\.env` dan sesuaikan bagian DB:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=healthmotion_ai
DB_USERNAME=root
DB_PASSWORD=
```

6. Jalankan migrasi:

```powershell
cd laravel
php artisan migrate
```

7. Terminal pertama, jalankan API Python:

```powershell
cd ..\python-service
.\.venv\Scripts\Activate.ps1
uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload
```

8. Terminal kedua, jalankan Laravel:

```powershell
cd ..\laravel
php artisan serve
```

9. Buka `http://127.0.0.1:8000/monitoring`.

## Cara menggunakan

1. Izinkan akses webcam.
2. Duduk dalam posisi yang terlihat dari kepala sampai pinggul. Letakkan kamera di depan/samping serong dengan pencahayaan cukup.
3. Tekan **Mulai Monitoring**.
4. Aplikasi menampilkan kerangka pose, fitur geometri, dan kategori postur.
5. Tekan **Simpan Sampel Dataset** untuk menyimpan fitur dengan label yang dipilih. Lakukan hanya pada relawan dewasa yang telah memberikan persetujuan.
6. Setelah data berlabel terkumpul, ekspor/ambil `python-service/data/posture_samples.csv` dan latih model menggunakan:

```powershell
cd python-service
.\.venv\Scripts\Activate.ps1
python train.py
```

Model hasil pelatihan tersimpan di `python-service/models/posture_rf.joblib`. Restart FastAPI agar model dimuat ulang.

## Label dataset

Gunakan label operasional berikut secara konsisten:
- `netral`
- `kepala_maju`
- `badan_membungkuk`
- `miring_lateral`

Jangan menggabungkan data dari orang yang sama ke train dan test secara acak jika akan mengklaim generalisasi antarpengguna. Untuk evaluasi penelitian, pisahkan data berdasarkan identitas peserta (subject-wise split), dokumentasikan prosedur pelabelan, dan minta validasi pembimbing/ahli ergonomi.

## Privasi dan etika

- Starter ini tidak menyimpan video atau gambar webcam.
- Browser mengirim landmark tubuh ke API lokal.
- Kumpulkan data hanya dari relawan dewasa dengan persetujuan.
- Jangan gunakan data pasien/rekam medis.
- Batasi akses ke dataset, samarkan identitas peserta, dan tetapkan prosedur penghapusan data.
- Jangan gunakan hasil sebagai diagnosis atau dasar keputusan klinis.

## Troubleshooting

- **Webcam tidak muncul:** izinkan kamera untuk `localhost`/`127.0.0.1`, tutup aplikasi lain yang memakai kamera, lalu muat ulang.
- **Model MediaPipe gagal dimuat:** pastikan internet aktif saat pertama kali membuka halaman; CDN/model diambil dari Google.
- **Laravel tidak terhubung ke Python:** pastikan Uvicorn aktif pada port 8001.
- **Database error:** pastikan database `healthmotion_ai` telah dibuat dan kredensial `.env` benar.
- **PowerShell memblokir aktivasi venv:** jalankan `Set-ExecutionPolicy -Scope Process Bypass`.

## Status fitur

Starter ini menyediakan alur dasar yang dapat dijalankan: webcam → pose landmarks → fitur → baseline klasifikasi → penyimpanan riwayat. Model Random Forest belum berisi bobot terlatih karena dataset nyata harus dikumpulkan secara sah dan diberi label terlebih dahulu.

# Panduan Pengguna MedTrack

## Memulai

1. Buka URL MedTrack yang diberikan administrator.
2. Masuk menggunakan username atau email dan password akun.
3. Menu dan halaman yang tersedia mengikuti role akun.
4. Pilih **Keluar** setelah selesai, terutama pada perangkat bersama.

MedTrack menyimpan informasi terapi dan laporan jadwal. Untuk demo akademik, gunakan data simulasi. Aplikasi tidak memberi diagnosis atau rekomendasi medis dan tidak menggantikan konsultasi tenaga kesehatan.

## Panduan Admin

### Membuat dan mengelola akun

1. Buka **Pengguna**, lalu pilih **Tambah akun**.
2. Isi nama, username, email, role, dan kode profil yang diminta.
3. Gunakan password awal minimal 12 karakter dan berikan kepada pemilik akun melalui kanal privat.
4. Setelah akun dibuat, pengguna dapat masuk memakai username/email dan password tersebut. Jika lupa password, pilih **Lupa password?** pada halaman Masuk. Masukkan email akun; jika akun aktif cocok, tautan pemulihan akan dikirim ke email tersebut. Tautan berlaku 30 menit dan hanya bisa dipakai sekali.

Admin dapat memperbarui informasi, role sesuai kebijakan, dan status aktif/nonaktif. Akun tidak dihapus melalui UI agar relasi dan histori tetap terjaga. Sistem mencegah menonaktifkan Admin terakhir yang masih aktif.

### Mengatur penugasan Dokter-Pasien

1. Buka **Penugasan**.
2. Pilih Dokter dan Pasien aktif, lalu simpan.
3. Periksa daftar penugasan yang tersedia.
4. Untuk mencabut akses, pilih **Cabut akses** dan konfirmasi.

Mencabut penugasan menghapus relasi akses saat ini dan dicatat di audit log. Admin mengelola hubungan akses, tetapi tidak mengelola data klinis terapi.

### Mengelola katalog obat dan audit log

- Buka **Data master obat** untuk menambah atau memperbarui nama/deskripsi katalog.
- Obat katalog tidak dihapus agar riwayat terapi tetap mengacu pada data yang sama.
- Buka **Audit log** untuk meninjau aktivitas. Audit mencatat aktor, tindakan, objek, waktu, dan IP jika tersedia. Gunakan filter untuk mencari catatan, lalu pilih **Unduh CSV** atau **Cetak / simpan PDF**. Laporan audit dapat memuat identitas dan IP; simpan dan bagikan melalui kanal yang sesuai.

## Panduan Dokter

### Melihat pasien

1. Buka **Pasien**.
2. Gunakan kolom pencarian untuk mencari nama, kode, atau email.
3. Pilih **Lihat detail** hanya untuk pasien yang ditugaskan kepada akun Dokter.

Jika pasien tidak ada dalam penugasan, minta Admin mengatur akses. Backend tetap memeriksa penugasan meski ID pada URL diubah.

### Membuat terapi dan jadwal

1. Dari detail pasien, pilih **Buat terapi**.
2. Isi nama terapi, tanggal mulai/selesai, dan keterangan sesuai informasi dari tenaga klinis.
3. Buka terapi dan pilih obat dari katalog. Isi dosis, instruksi, frekuensi, serta periode penggunaan sesuai arahan klinis.
4. Pada bagian jadwal, pilih rentang tanggal, pola harian/mingguan, hari bila mingguan, dan satu atau beberapa waktu.
5. Tinjau jadwal tersimpan pada tabel.

MedTrack menyimpan waktu jadwal lokal sesuai zona waktu konfigurasi (default `Asia/Jakarta`). Sistem tidak menghitung dosis atau memberi rekomendasi obat. Perubahan regimen sebaiknya dicatat sebagai terapi baru agar jadwal dan konfirmasi sebelumnya tetap dapat ditelusuri.

### Memantau konfirmasi dan kepatuhan

- Dashboard dan detail pasien menampilkan jadwal jatuh tempo, laporan `taken`, `skipped`, dan jadwal yang belum dikonfirmasi.
- Persentase dihitung sebagai jadwal jatuh tempo berstatus `taken` dibagi semua jadwal jatuh tempo pada periode yang ditampilkan.
- Jadwal masa depan tidak dihitung. Jadwal tanpa log berarti belum ada laporan.
- Konfirmasi adalah laporan mandiri Pasien, bukan bukti medis atau verifikasi fisik bahwa obat telah diminum.
- Bila administrator mengaktifkan email pengingat, pengguna akan menerima email singkat saat jadwal mendekat. Rincian obat tetap dilihat setelah masuk ke aplikasi.
- Dari daftar pasien, Dokter dapat memilih **Unduh laporan CSV** atau **Cetak / simpan PDF** untuk ringkasan periode kepatuhan.

## Panduan Pasien

### Melihat jadwal

1. Buka **Jadwal obat** atau **Dashboard**.
2. Periksa nama obat, dosis/instruksi, tanggal, waktu, dan status.
3. Jadwal masa depan belum menyediakan tombol konfirmasi.

### Mengirim konfirmasi

1. Tunggu sampai jadwal jatuh tempo.
2. Pilih **Sudah diminum** jika melaporkan obat telah dikonsumsi, atau **Dilewati** jika melaporkan tidak mengonsumsi.
3. Isi catatan opsional bila diperlukan (maksimal 500 karakter).
4. Setujui dialog konfirmasi. Laporan yang tersimpan tidak dapat diubah.
5. Tunggu pesan hasil dari aplikasi. Status baru berubah setelah backend menyimpan laporan.

Satu jadwal hanya dapat dikonfirmasi satu kali. `taken` dan `skipped` adalah laporan Pasien; tidak adanya laporan berbeda dari status `skipped`.

### Melihat riwayat dan kepatuhan

- Dashboard menampilkan jadwal hari ini, terapi aktif, dan ringkasan kepatuhan.
- **Riwayat konsumsi** menampilkan status dan waktu konfirmasi.
- **Riwayat terapi** menampilkan terapi, obat, jadwal, serta catatan yang dimiliki akun sendiri.
- Jika terapi atau jadwal yang diharapkan tidak terlihat, hubungi Dokter yang menangani.

## Batasan aplikasi

- MedTrack adalah sistem pencatatan dan monitoring, bukan alat diagnosis.
- Sistem tidak memberikan rekomendasi medis otomatis dan tidak menggantikan konsultasi dengan tenaga kesehatan.
- Persentase kepatuhan merupakan indikator administratif berdasarkan jadwal dan laporan pengguna.
- Integrasi rumah sakit/klinik dan penggunaan klinis tidak termasuk dalam cakupan aplikasi ini.

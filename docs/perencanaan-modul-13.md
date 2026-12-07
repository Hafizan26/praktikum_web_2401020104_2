# Dokumen Perencanaan Praktik Aplikasi Terintegrasi (Modul 13)

- **Proyek**: `praktikum_web_2401020104_2`
- **Mahasiswa**: Hafizan Ziqkry Hartanto (`2401020104`)
- **Basis Keadaan Awal**: Hasil Modul 12 (Commit `26ea8ef` pada branch `master`)
- **Target Implementasi**: Modul 14 (pada branch `praktik/filter-buku`) dan Evaluasi Modul 15

---

## 1. Analisis Kasus dan Lembar Kebutuhan Pengguna

**Kasus – Katalog Buku Laboratorium:**
Petugas laboratorium (`admin`) bertugas mengelola data katalog buku laboratorium, sedangkan mahasiswa (`pembaca`) membutuhkan sarana untuk mencari buku berdasarkan judul atau kategori tanpa dapat mengubah data katalog. Aplikasi hasil Modul 12 telah memiliki autentikasi session, dua peran (`admin` dan `pembaca`), serta CRUD buku dan relasi kategori. Pengembangan yang direncanakan untuk Modul 14 adalah penambahan fitur **pencarian judul dan filter kategori berbasis HTTP GET** pada halaman daftar buku (`/buku`).

| Pengguna | Masalah | Kebutuhan Terukur |
| :--- | :--- | :--- |
| **Admin** (Petugas Laboratorium) | Daftar buku sulit ditelusuri saat jumlah koleksi bertambah. | Dapat mencari judul dan memfilter kategori melalui parameter GET pada `/buku`, serta tetap dapat menambah, mengubah, dan menghapus buku. |
| **Pembaca** (Mahasiswa) | Tidak dapat menemukan buku yang dicari dengan cepat pada tabel daftar. | Dapat mencari judul dan memfilter kategori pada `/buku` tanpa melihat maupun mengakses fungsi tulis (`403 Forbidden`). |

**Batasan Rancangan:**
1. Menggunakan elemen HTML dan kontrol form browser standar tanpa tambahan CSS maupun JavaScript framework.
2. Melanjutkan satu aplikasi dan satu repository individu dari Modul 12 (`praktikum_web_2401020104_2`).
3. Tidak menambah fitur peminjaman buku dan tidak menambah tabel baru di luar tiga tabel yang sudah berjalan (`users`, `kategoris`, `bukus`).

---

## 2. Matriks Kebutuhan dan Hak Akses

| Fitur | Route / Endpoint | Admin | Pembaca | Kriteria Penerimaan Singkat |
| :--- | :--- | :---: | :---: | :--- |
| Login / Logout | `GET /login`, `POST /login`, `POST /logout` | Ya | Ya | Akun menyimpan password ber-hash; tombol Keluar mengakhiri sesi (`invalidate`). |
| Daftar dan Cari Judul | `GET /buku?cari=...` | Ya | Ya | Permintaan `cari=Laravel` hanya menampilkan baris `BK002` (*Belajar Laravel*). |
| Filter Kategori | `GET /buku?kategori_id=...` | Ya | Ya | Pilihan kategori *Pemrograman* menampilkan `BK001` dan `BK002`. |
| Tambah / Ubah / Hapus | `GET /buku/create`, `POST /buku`, `GET /buku/{buku}/edit`, `PUT/DELETE /buku/{buku}` | Ya | Tidak | Pembaca tidak melihat tombol aksi dan mendapat `403 Forbidden` walau mengetik URL langsung. |

---

## 3. Skema Basis Data Tiga Tabel

| Entitas / Tabel | Atribut Pokok & Tipe | Relasi dan Aturan Integritas |
| :--- | :--- | :--- |
| `users` | `id` (PK, bigint), `name` (varchar), `email` (varchar, unique), `password` (varchar, hashed), `role` (varchar(20), default `'pembaca'`) | Menyimpan akun pengguna; `email` wajib unik; `role` bernilai `'admin'` atau `'pembaca'`. |
| `kategoris` | `id` (PK, bigint), `nama` (varchar, unique) | Menyimpan kelompok buku; `nama` kategori wajib unik; relasi `1:N` (`hasMany`) ke tabel `bukus`. |
| `bukus` | `id` (PK, bigint), `kode` (varchar(10), unique), `judul` (varchar(255)), `kategori_id` (FK, bigint) | Menyimpan katalog buku; `kode` wajib unik; `kategori_id` merupakan *Foreign Key* (`belongsTo`) yang mengacu ke `kategoris.id`. |

---

## 4. Rancangan Alur MVC Pencarian dan Filter

1. **Permintaan Pengguna**: Pembaca atau Admin mengirimkan form filter `GET /buku?cari=Laravel` menuju `BukuController@index`.
2. **Validasi Input Query**: `BukuController@index(Request $request)` memvalidasi parameter query menggunakan aturan `cari` (`nullable|string|max:100`) dan `kategori_id` (`nullable|integer|exists:kategoris,id`).
3. **Query Model Eloquent**: Model `Buku` dengan eager loading `with('kategori')` memfilter kolom `judul` (`LIKE %cari%`) dan/atau `kategori_id`, diurutkan berdasarkan `id`, serta mengambil daftar `Kategori::orderBy('nama')->get()` untuk mengisi pilihan dropdown filter kategori.
4. **Penyajian View Blade**: View `resources/views/buku/index.blade.php` menampilkan form filter GET dan tabel hasil (`BK002`), sementara direktif `@can('kelola-buku')` menampilkan kolom Aksi hanya untuk `admin`.
5. **Perlindungan Akses Tulis**: Apabila `pembaca` mengakses `/buku/create` secara langsung, middleware `auth` dan `can:kelola-buku` menghentikan request dengan `403 Forbidden` sebelum mencapai method CRUD pada `BukuController`.

---

## 5. Backlog Praktik Individu untuk Modul 14

| Urutan | Langkah Praktik Modul 14 | Komponen Sasaran | Bukti Selesai |
| :-: | :--- | :--- | :--- |
| 1 | Validasi parameter `cari` (maksimal 100 karakter) dan `kategori_id` yang terdaftar. | `BukuController@index` | Input salah ditolak validasi; input benar diterima. |
| 2 | Memfilter query data buku menggunakan Eloquent (`when` / `where`) beserta relasi kategori. | `BukuController@index`, Model `Buku` | Hanya `BK002` yang tampil saat `cari=Laravel`. |
| 3 | Menambahkan form filter GET pada Blade daftar buku dan tetap membedakan tampilan peran. | `resources/views/buku/index.blade.php` | Form filter tampil; `admin` melihat kolom Aksi, `pembaca` tidak. |
| 4 | Menguji operasi CRUD `admin`, larangan `403` pada `pembaca`, serta kesesuaian relasi kategori. | Seluruh route `/buku` | Matriks pengujian terisi lengkap dan tidak ada regresi keamanan. |
| 5 | Menyimpan commit pada branch `praktik/filter-buku` dan menyusun laporan hasil implementasi. | Repository Git | Riwayat Git tercatat rapi beserta tangkapan layar browser asli. |

---

## 6. Kriteria Penerimaan (Acceptance Criteria)

1. **KP-01 (Pencarian Judul oleh Pembaca)**: Diberikan akun `pembaca` yang sudah login serta data `BK001` (*Dasar PHP*) dan `BK002` (*Belajar Laravel*); ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil pada tabel dan tidak terdapat tautan Tambah Buku maupun kolom Aksi.
2. **KP-02 (Pencarian Judul oleh Admin)**: Diberikan akun `admin` yang sudah login serta data `BK001` dan `BK002`; ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil pada tabel beserta tautan Tambah Buku dan kolom Aksi (Ubah/Hapus).
3. **KP-03 (Filter Berdasarkan Kategori)**: Diberikan kategori *Pemrograman* (memiliki `BK001` dan `BK002`) dan *Basis Data*; ketika pengguna memilih kategori *Pemrograman* pada filter `GET /buku`; maka sistem menampilkan `BK001` dan `BK002`.
4. **KP-04 (Filter Kosong / Semua Kategori)**: Diberikan pengguna yang telah login; ketika mengakses `GET /buku` dengan kolom `cari` kosong dan kategori `Semua`; maka seluruh data buku pada katalog ditampilkan secara lengkap.
5. **KP-05 (Proteksi Route Tulis dari Pembaca)**: Diberikan akun `pembaca` yang sedang login; ketika mengetik URL `GET /buku/create` atau mengirim `POST /buku` secara langsung; maka sistem menolak akses dengan status `403 Forbidden` dan data buku tetap tidak berubah.
6. **KP-06 (Validasi Input Filter Tidak Valid)**: Diberikan pengguna yang sedang login; ketika mengirimkan parameter `cari` lebih dari 100 karakter atau `kategori_id` yang tidak terdaftar di tabel `kategoris` (misalnya `kategori_id=999`); maka validasi menolak input tersebut dan tidak mengeksekusi query filter yang salah.

---

## 7. Catatan Hasil Konsultasi dan Revisi Rancangan

- **Catatan Konsultasi**:
  1. Metode `BukuController@index` dari Modul 12 baru mengirimkan variabel `$bukus`, sehingga perlu direncanakan pengiriman variabel `$kategoris` (`Kategori::orderBy('nama')->get()`) agar dropdown filter kategori pada `index.blade.php` terisi secara dinamis.
  2. Aturan validasi pada parameter GET perlu dirinci secara eksplisit sebagai `nullable` dengan batas panjang `max:100` dan pemeriksaan `exists:kategoris,id`, serta dilengkapi kriteria penerimaan untuk masukan filter tidak valid.
- **Revisi Rancangan yang Diterapkan**:
  1. Memperbarui langkah ke-2 dan ke-3 pada **Rancangan Alur MVC** dengan aturan validasi `nullable|string|max:100` (`cari`), `nullable|integer|exists:kategoris,id` (`kategori_id`), serta pengiriman koleksi `Kategori::orderBy('nama')->get()`.
  2. Menambahkan kriteria penerimaan **KP-06 (Validasi Input Filter Tidak Valid)** pada daftar kriteria penerimaan Modul 14.
- **Strategi Repository**:
  Branch `master` tetap mempertahankan kode aplikasi Modul 12 yang stabil tanpa perubahan kode fitur. Implementasi pengodean filter buku pada minggu ke-14 akan dikerjakan pada branch baru `praktik/filter-buku` yang hanya mengubah `BukuController@index` dan `resources/views/buku/index.blade.php`.


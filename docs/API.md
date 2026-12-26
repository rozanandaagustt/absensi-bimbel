# REST API v1

Base URL: `{server}/api/v1`. Semua body berformat JSON.

```
Content-Type: application/json
Authorization: Bearer {token}        (semua endpoint kecuali login)
```

## Format respons

```json
{ "success": true, "message": "Data berhasil disimpan", "data": {}, "meta": {} }
{ "success": false, "message": "Nama siswa wajib diisi.", "data": {}, "errors": { "nama_siswa": "Nama siswa wajib diisi." } }
```

| Status | Arti |
|---|---|
| 200 / 201 | Berhasil / data dibuat |
| 400 | JSON tidak valid |
| 401 | Token tidak ada, salah, kedaluwarsa, atau login gagal |
| 403 | Tidak berhak |
| 404 / 405 | Tidak ditemukan / method salah |
| 409 | Konflik: presensi ganda, sudah lunas, sudah dibayar |
| 422 | Validasi gagal |
| 429 | Terlalu banyak percobaan login |
| 500 | Kesalahan server |

Pagination: `?page=1&per_page=10`. `meta` berisi `total, page, per_page, total_pages`. Tanggal `YYYY-MM-DD`, nominal berupa angka rupiah.

## Autentikasi

| Method | Path | Body / keterangan |
|---|---|---|
| POST | `/auth/login` | `{"username","password"}` → `data.token`, `data.expires_at`, `data.user` |
| POST | `/auth/logout` | Mencabut token yang dipakai |
| GET | `/auth/profile` | Profil admin |

Token berlaku 30 hari; server hanya menyimpan hash SHA-256. Simpan token di `flutter_secure_storage`. Saat menerima 401, arahkan ke layar login.

## Siswa

| Method | Path | Keterangan |
|---|---|---|
| GET | `/siswa` | Query `cari`, `status` (aktif/nonaktif). Tiap baris berisi `sisa_tagihan` |
| GET | `/siswa/{id}` | Detail, rekap kehadiran, total tagihan |
| POST | `/siswa` | Lihat body di bawah |
| PUT | `/siswa/{id}` | Boleh sebagian, mis. `{"status_siswa":"nonaktif"}` |

```json
{ "nama_siswa": "Ahmad", "jenis_kelamin": "L", "alamat": "Jl. Melati", "nama_wali": "Budi",
  "no_hp_wali": "081200000001", "tarif_pertemuan": 15000, "status_siswa": "aktif" }
```

## Presensi

| Method | Path | Keterangan |
|---|---|---|
| GET | `/presensi` | Query `bulan`, `tahun`, `cari`, `jenis` (reguler/privat). Mengembalikan `kalender`, `siswa` (dengan `sisa_tagihan` semua bulan), `presensi`. `per_page` berlaku untuk siswa (default 50, maks 500) |
| POST | `/presensi` | `{"id_siswa":1,"tanggal":"2026-12-21","status_kehadiran":"hadir","bayar":false}`. `bayar: true` sekaligus melunasi pertemuan itu (hanya hadir) |
| PUT | `/presensi/{id}` | `{"status_kehadiran","bayar"}` |
| DELETE | `/presensi/{id}` | Ditolak bila sudah dibayar |

`status_pembayaran`: `lunas`, `sebagian`, `belum`, `tidak_ditagih`.

## Pembayaran

| Method | Path | Keterangan |
|---|---|---|
| GET | `/pembayaran` | Riwayat. Query `id_siswa`, `dari`, `sampai`, `cari`. `meta.total_nominal` |
| GET | `/pembayaran/{id}` | Transaksi beserta alokasi |
| GET | `/pembayaran/tagihan?id_siswa=1` | Rincian tagihan satu siswa (`dari`, `sampai` opsional) |
| GET | `/pembayaran/tagihan` | Daftar siswa yang masih punya tagihan |
| POST | `/pembayaran` | Simpan transaksi |

```json
{ "id_siswa": 1, "id_presensi": [3, 4, 5], "jumlah_bayar": 40000,
  "metode_pembayaran": "sekaligus", "keterangan": "opsional", "kunci_idempoten": "a1b2c3d4e5f6" }
```

Untuk "bayar semua tagihan": ambil `/pembayaran/tagihan?id_siswa=`, kirim semua `id_presensi` dan `sisa_tagihan`.

**Flutter wajib mengirim `kunci_idempoten`** (atau header `Idempotency-Key`, 8-64 karakter): buat satu kunci per transaksi dan pakai lagi saat mengirim ulang karena jaringan putus. Server membalas 200 dengan transaksi yang sama, bukan membuat duplikat.

## Kalender

| Method | Path | Keterangan |
|---|---|---|
| GET | `/kalender?bulan=1&tahun=2027` | Semua tanggal dalam sebulan |
| PUT | `/kalender/{tanggal}` | `{"status_hari":"libur","nama_libur":"..."}` atau `{"status_hari":"masuk"}` |
| DELETE | `/kalender/{tanggal}` | Kembali ke pengaturan otomatis |
| POST | `/kalender/sinkron` | `{"tahun":2027}` |

## Laporan

| Method | Path | `jenis` dan parameter |
|---|---|---|
| GET | `/laporan/presensi` | `bulanan` (`bulan`,`tahun`), `per_siswa` (`id_siswa`,`dari`,`sampai`) |
| GET | `/laporan/pembayaran` | `transaksi`, `per_siswa`, `pemasukan` (`dari`,`sampai`), `per_bulan` (`tahun`), `tagihan` |

Respons: `data.judul`, `data.kolom[]` (`key,label,tipe`), `data.baris[]`, `data.ringkasan[]`.

## Lainnya

| Method | Path | Keterangan |
|---|---|---|
| GET | `/dashboard` | Statistik, grafik, aktivitas |
| GET | `/pengaturan` | Nilai pengaturan dan `password_bawaan` (true/false) |
| PUT | `/pengaturan` | `nama_bimbel, alamat_bimbel, telepon_bimbel` |
| PUT | `/pengaturan/password` | `password_lama, password, konfirmasi`. Semua token dicabut |

## CORS

Aplikasi mobile tidak memerlukannya. Untuk Flutter Web, isi `cors_origins` di `config/app.php`.

## Master tarif

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/tarif?jenis=&status=` | Daftar tarif (`jenis`: reguler/privat, `status`: aktif/nonaktif) |
| POST | `/tarif` | `jenis`, `nama_tarif`, `nominal` (> 0) |
| PUT | `/tarif/{id}` | `status_tarif` (nominal tidak bisa diubah) |

`/siswa` menerima `jenis_siswa` (bawaan `reguler`) dan `id_tarif` (wajib saat menambah siswa).
`tarif_pertemuan` selalu diambil dari Master Tarif; nilai kiriman klien diabaikan.
`GET /siswa?jenis=privat` menyaring menurut jenis.

`DELETE /siswa/{id}` menghapus permanen. Bila siswa punya presensi atau pembayaran, kirim
`{"hapus_riwayat": true}` agar semuanya ikut terhapus; tanpa itu ditolak (422).

## Import siswa

| Method | Path | Keterangan |
|---|---|---|
| GET | `/siswa/impor` | `pilihan_tarif` (label tarif aktif) dan `maks` |
| POST | `/siswa/impor` | `{"simpan": false, "baris": [{"baris":2,"nama_siswa","jenis_kelamin","tarif","nama_wali","no_hp_wali","alamat"}]}`. `simpan: true` menambahkan baris yang lolos. Nama + wali yang sudah ada dilewati |

`alamat` dan `no_hp_wali` opsional (disimpan sebagai teks kosong).

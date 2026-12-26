# Database `bimbel_ahha`

Definisi lengkap: `database/schema.sql`.

## ERD

```mermaid
erDiagram
    users ||--o{ presensi_siswa : mencatat
    users ||--o{ pembayaran : mencatat
    users ||--o{ api_tokens : memiliki
    users |o--o{ kalender_bimbel : mengubah
    siswa ||--o{ presensi_siswa : hadir
    siswa ||--o{ pembayaran : membayar
    pembayaran ||--|{ detail_pembayaran : terdiri
    presensi_siswa ||--o{ detail_pembayaran : dilunasi

    users { bigint id_user PK
            varchar username UK }
    siswa { bigint id_siswa PK
            decimal tarif_pertemuan
            enum status_siswa }
    presensi_siswa { bigint id_presensi PK
            bigint id_siswa FK
            date tanggal
            decimal tarif_saat_presensi }
    pembayaran { bigint id_pembayaran PK
            varchar kode_pembayaran UK
            bigint id_siswa FK
            decimal jumlah_bayar
            varchar kunci_idempoten UK }
    detail_pembayaran { bigint id_detail PK
            bigint id_pembayaran FK
            bigint id_presensi FK
            decimal jumlah_dibayar }
    kalender_bimbel { bigint id_kalender PK
            date tanggal UK
            enum status_hari
            enum sumber }
    api_tokens { bigint id_token PK
            bigint id_user FK
            varchar token_hash UK }
```

Tabel tanpa relasi: `pengaturan`, `percobaan_login`.

## Tambahan terhadap spesifikasi awal

| Tambahan | Alasan |
|---|---|
| `kalender_bimbel.status_otomatis, jenis_otomatis, nama_otomatis` | Sinkronisasi memperbarui nilai otomatis tanpa menimpa keputusan admin, dan admin bisa mengembalikannya |
| `pembayaran.kunci_idempoten` | Mencegah transaksi ganda akibat klik dua kali atau kirim ulang dari mobile |
| Tabel `percobaan_login` | Pembatasan percobaan login |

## Integritas

- Presensi dan pembayaran memakai `ON DELETE RESTRICT`; siswa tidak dihapus, hanya dinonaktifkan.
- `UNIQUE (id_siswa, tanggal)` mencegah presensi ganda.
- Pembayaran berjalan dalam transaksi: baris siswa dikunci (`FOR UPDATE`), lalu baris presensi, sehingga total alokasi tidak bisa melampaui tarif.
- Status lunas tidak disimpan sebagai kolom; selalu dihitung dari `detail_pembayaran`.
- Aturan "alokasi tidak melebihi tarif" dijaga aplikasi. Jangan mengubah data pembayaran langsung lewat SQL.

## sesi (khusus versi Vercel)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id_sesi | VARCHAR(128) PK | ID session PHP |
| data | MEDIUMBLOB | Isi session |
| diperbarui | INT UNSIGNED | Waktu akses terakhir (epoch) |


## master_tarif

`id_tarif`, `jenis` (reguler/privat), `nama_tarif`, `nominal`, `status_tarif`, `created_at`, `updated_at`.
`siswa` mendapat kolom `jenis_siswa` dan `id_tarif` (boleh NULL = tarif khusus).
`siswa.tarif_pertemuan` tetap menjadi nilai yang dipakai presensi.
Database lama: jalankan `database/migrasi_001_tarif.sql` sekali.

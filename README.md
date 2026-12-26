# Bimbel AHHA, versi Vercel

Aplikasi yang sama dengan versi XAMPP/Laragon (tampilan, fitur, dan REST API), disesuaikan agar
jalan di Vercel: PHP 8.5 lewat runtime komunitas `vercel-php`, database MySQL-compatible di cloud.

> **Paket Vercel:** paket gratis (Hobby) hanya untuk pemakaian pribadi non-komersial.
> Bimbel yang memungut bayaran termasuk komersial, jadi perlu paket Pro.
> Ketentuan: https://vercel.com/docs/limits/fair-use-guidelines

## 1. Database (TiDB Cloud Starter)

1. Daftar di https://tidbcloud.com, buat cluster **Starter**, region **Singapore**.
2. Buka **SQL Editor**, tempel seluruh isi `database/schema.sql`, pilih semua, jalankan.
3. Buka tombol **Connect** pada cluster, buat password, lalu catat **Host**, **Port** (4000),
   **User**, dan **Password**.

## 2. Deploy ke Vercel (butuh Node.js di komputer)

Di dalam folder ini:

```bash
npm install -g vercel
vercel login
vercel            # pertama kali: buat proyek baru, jawab pertanyaan dengan Enter
```

Lalu di dasbor Vercel, proyek Anda, **Settings > Environment Variables** (untuk Production):

| Nama | Isi |
|---|---|
| `DB_HOST` | Host dari TiDB |
| `DB_PORT` | `4000` |
| `DB_USER` | User dari TiDB (termasuk awalannya) |
| `DB_PASSWORD` | Password dari TiDB |
| `DB_DATABASE` | `bimbel_ahha` |
| `ADMIN_PASSWORD` | Password admin pilihan Anda, minimal 8 karakter |

Setelah variabel diisi, terbitkan:

```bash
vercel --prod
```

Buka alamat produksi yang ditampilkan, masuk dengan `admin` dan isi `ADMIN_PASSWORD`.
Akun admin dibuat saat login pertama. Setelah itu password diganti lewat menu Pengaturan;
mengubah `ADMIN_PASSWORD` tidak lagi berpengaruh.

Lewat GitHub juga bisa: jadikan **isi folder ini** akar repositori (**private**), lalu Import di Vercel.

## 3. Aplikasi Flutter

```bash
flutter build apk --release --dart-define=API_URL=https://NAMA-PROYEK.vercel.app
```

Atau tekan lama logo di layar login dan isi alamat tersebut. Untuk Flutter versi web, tambahkan
variabel `CORS_ORIGINS` berisi alamat web Flutter-nya.

## Bila bermasalah

| Gejala | Periksa |
|---|---|
| "Terjadi kesalahan pada server" | Environment variables, lalu redeploy. Detail ada di tab **Logs** |
| Login selalu salah | `ADMIN_PASSWORD` minimal 8 karakter dan diisi **sebelum** deploy terakhir |
| `Table ... doesn't exist` di Logs | `schema.sql` belum dijalankan, atau `DB_DATABASE` salah |

## Yang berbeda dari versi XAMPP

- Session login disimpan di tabel baru `sesi`. Struktur tabel lain sama.
- Koneksi database wajib SSL (`config/cacert.pem`). `DB_SSL=0` hanya untuk uji lokal.
- Akun admin dibuat dari `ADMIN_PASSWORD`, tidak ada `admin123` dan tidak ada data contoh.
- Pintu masuk `api/index.php`, pengaturan Vercel di `vercel.json`.

Data XAMPP/Laragon **tidak ikut pindah** otomatis.

## Status pengujian

Diuji dengan `vercel build` asli, binary PHP milik runtime Vercel, dan MySQL 8 ber-SSL:
40 uji API serta uji browser lulus. **Belum** diuji di server Vercel sungguhan maupun di TiDB.

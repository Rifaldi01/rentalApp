# Integrasi Stok Multi-Aplikasi

RentalDND mendukung integrasi dua arah dengan PenjualanApp, RentalDhyas, dan RentalAdhijasa. Semua aplikasi berkomunikasi melalui API; database setiap aplikasi tetap terpisah.

## Aplikasi tujuan yang didukung

| Kode sistem | Nama aplikasi | Keterangan |
|---|---|---|
| `penjualan` | PenjualanApp | Mendukung katalog Accessories, Item serial, dan pilihan divisi sumber |
| `rentaldhyas` | RentalDhyas | Menggunakan kontrak API Rental |
| `rentaladhijasa` | RentalAdhijasa | Menggunakan kontrak API Rental |

RentalDhyas dan RentalAdhijasa harus menjalankan implementasi API integrasi yang kompatibel dengan kontrak RentalDND (endpoint dan format payload di bawah). Menambahkan partner di daftar Super Admin saja tidak memasang API pada server partner.

## Konfigurasi partner dan API Key

1. Pada Super Admin → Integrasi Antar Aplikasi, daftarkan setiap partner dengan kode sistem yang sesuai, Base URL HTTPS, dan API Key partner.
2. API Key yang dibuat oleh aplikasi lokal adalah key yang harus didaftarkan pada aplikasi lawan untuk mengautentikasi permintaan masuk.
3. Isi kolom API Key Aplikasi Tujuan (`remote_api_key`) dengan key yang diterbitkan oleh aplikasi lawan untuk aplikasi lokal.
4. Aktifkan partner dan atur izinnya, lalu gunakan fitur uji koneksi.
5. Daftarkan identitas aplikasi pemanggil pada aplikasi penerima. Contoh: ketika RentalDND mengirim ke RentalDhyas, RentalDhyas harus mengenali pemanggil dengan kode `rentaldnd`.

Arti izin pada konfigurasi partner:
- `request_accessories` / `request_items`: partner boleh meminta stok dari aplikasi ini.
- `provide_accessories` / `provide_items`: aplikasi ini boleh meminta jenis barang tersebut dari partner.

Jangan menyimpan API Key atau shared secret di Git. Gunakan HTTPS dan key unik untuk setiap pasangan aplikasi.

## Form permintaan stok

- Pilih aplikasi tujuan terlebih dahulu.
- Jika tujuan adalah PenjualanApp, pilih divisi sumber sebelum memilih barang. Semua baris dalam satu permintaan harus berasal dari divisi PenjualanApp yang sama.
- Jika tujuan RentalDhyas atau RentalAdhijasa, katalog ditampilkan tanpa filter divisi.
- Accessories menggunakan mapping UUID per partner.
- Item diidentifikasi menggunakan nomor seri dan selalu satu unit per nomor seri.

Mapping antar-aplikasi dipisahkan berdasarkan `remote_system`; mapping satu partner tidak digunakan untuk partner lain.

## Alur transfer

1. Peminta mengambil katalog dari aplikasi tujuan.
2. Permintaan dikirim ke API partner dengan UUID transfer yang idempotent.
3. Penyedia menerima, memvalidasi mapping/ketersediaan, lalu memproses persetujuan dan pengiriman.
4. Penerima mengonfirmasi barang diterima.
5. Status dan permintaan retur disinkronkan kembali ke aplikasi asal.
6. Stok hanya berubah pada tahapan yang ditentukan oleh alur pengiriman/penerimaan dan dilindungi transaksi, row lock, serta penanda mutasi agar tidak terproses dua kali.

## Kontrak API v1

Semua endpoint memerlukan header `X-Integration-Key`.

| Endpoint | Fungsi |
|---|---|
| `GET /api/integration/v1/catalog` | Mengambil katalog stok; sistem Rental mengembalikan `system: rental`, Accessories, Item, dan `mapping_accessories` |
| `POST /api/integration/v1/mappings` | Menyinkronkan mapping Accessories atau Item |
| `POST /api/integration/v1/transfers` | Mengirim permintaan transfer |
| `PATCH /api/integration/v1/transfers/{transfer_uuid}/status` | Menyinkronkan status transfer |

Untuk permintaan menuju aplikasi Rental, payload menggunakan `provider_system: rental`; `requester_system` harus sama dengan kode partner yang terautentikasi pada aplikasi penerima. Untuk permintaan menuju PenjualanApp, gunakan `provider_system: penjualan` dan sertakan `source_division_id`.

UUID transfer yang sama dengan payload identik aman untuk retry; UUID sama dengan payload berbeda ditolak. API hanya menerima transisi status yang sah.

## Migrasi dan deployment

Backup database sebelum deployment. Jalankan migrasi normal pada database masing-masing:

```bash
php artisan migrate --force
php artisan route:list
php artisan test
npm install
npm run build
```

Jangan gunakan `migrate:fresh` pada database berisi data. Setelah kedua aplikasi terpasang, lakukan uji koneksi, mapping Accessories, transfer Item dengan nomor seri, approval, penerimaan, retur, dan retry sinkronisasi menggunakan data staging sebelum produksi.

# Web Push Notifications - RentalDND

Setelah pull branch ini:

1. Install dependency Web Push:
   `composer update laravel-notification-channels/webpush`
2. Generate VAPID key pair khusus untuk environment RentalDND:
   `php artisan webpush:vapid`
3. Simpan nilai yang dihasilkan di file `.env` lokal (jangan commit private key):

   ```dotenv
   VAPID_SUBJECT=https://alamat-rentaldnd-anda
   VAPID_PUBLIC_KEY=generated-public-key
   VAPID_PRIVATE_KEY=generated-private-key
   ```

4. Jalankan migrasi tambahan dan bersihkan cache:

   ```bash
   php artisan migrate
   php artisan optimize:clear
   ```

5. Login melalui HTTPS (atau localhost), buka ikon lonceng **Notifikasi Integrasi Stok**, lalu klik **Aktifkan notifikasi desktop** dan izinkan notifikasi dari Chrome.

Notifikasi dikirim kepada:
- Akun role `employe` ketika permintaan barang atau permintaan retur masuk ke RentalDND.
- Akun yang mengajukan permintaan ketika permintaannya disetujui atau ditolak oleh aplikasi partner.

Setiap akun menyimpan browser subscription masing-masing. Jika menggunakan beberapa komputer atau browser, aktifkan notifikasi pada setiap perangkat.

Web Push dapat muncul saat tab aplikasi tidak terbuka selama browser/OS masih mengizinkan push background. Server harus dapat mengakses layanan push browser melalui HTTPS/outbound internet. Pengiriman push bersifat best-effort.

Jangan pernah memasukkan `VAPID_PRIVATE_KEY` ke Git, JavaScript, atau membagikannya.

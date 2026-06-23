# Panduan Pengujian Keamanan (Security Verification Guide)

Dokumen ini menjelaskan cara memverifikasi bahwa perbaikan keamanan (hardening) telah berhasil diterapkan pada proyek.

## 1. Verifikasi SQL Injection (SQLi)
*   **Target**: Halaman login (`index.php` -> `authenticate.php`) dan profil (`profile.php`).
*   **Metode Pengujian**:
    1.  Masukkan input berikut pada kolom **Username**: `' OR 1=1 --` atau `' OR '1'='1`.
    2.  Kosongkan kolom **Password** atau masukkan nilai acak, lalu klik **Login**.
*   **Ekspektasi Keberhasilan Hardening**:
    *   Halaman akan menampilkan pesan error: `"Username / password salah"`.
    *   Sistem tidak mengizinkan bypass login karena telah menggunakan **Prepared Statements** (`mysqli_prepare`), sehingga input diperlakukan murni sebagai data literal dan bukan instruksi SQL.

## 2. Verifikasi Cross-Site Scripting (XSS)
*   **Target**: Halaman registrasi (`register.php`) dan home (`home.php`).
*   **Metode Pengujian**:
    1.  Buka halaman registrasi, lalu coba masukkan payload script berikut pada kolom **Username**: `<script>alert('SECULABKEREN')</script>`.
    2.  Masukkan password minimal 8 karakter, lalu klik **Register**.
*   **Ekspektasi Keberhasilan Hardening**:
    *   Sistem registrasi akan menolak dengan pesan error: `"Username hanya boleh mengandung huruf, angka, dan garis bawah."` (Validasi regex mencegah karakter khusus HTML).
    *   Apabila terdapat input tak terduga yang lolos, output pada halaman dashboard (`home.php`) disanitasi menggunakan `htmlspecialchars()`, sehingga script hanya akan dirender sebagai teks biasa di browser dan tidak akan dieksekusi.

## 3. Verifikasi Session Fixation & Cookies
*   **Target**: Cookie `PHPSESSID`.
*   **Metode Pengujian**:
    1.  Gunakan tools developer (F12) untuk melihat nilai cookie `PHPSESSID` sebelum login.
    2.  Lakukan login dengan akun yang valid.
    3.  Periksa kembali cookie `PHPSESSID` setelah login.
*   **Ekspektasi Keberhasilan Hardening**:
    *   Nilai cookie `PHPSESSID` berubah (beregenerasi) setelah proses login sukses karena dipanggilnya fungsi `session_regenerate_id(true)`.
    *   Cookie dikonfigurasi dengan flag `Secure` (hanya dikirim melalui HTTPS), `HttpOnly` (tidak dapat diakses oleh JavaScript client-side untuk mencegah pencurian token), dan `SameSite=Strict` (mencegah serangan CSRF).


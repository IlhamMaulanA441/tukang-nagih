# PROJECT_SPEC.md — Split Bill + "Tukang Nagih" Otomatis (Laravel + WhatsApp)

## 0. Pre-Flight: Setup Agent (WAJIB SELESAI SEBELUM MILESTONE 1)

> **Instruksi untuk AI agent:** jangan menulis kode aplikasi sebelum semua checklist 0.4 tercentang. Setelah itu, baca **Section 5 (Frontend Direction)** sebelum menyentuh satu pun file view/CSS/Blade/Livewire.

### 0.1 Skills

**a. Laravel Boost** (guidelines + skills resmi Laravel; MCP-nya dibahas di 0.2)

```bash
composer require laravel/boost --dev
php artisan boost:install        # pilih agent yang dipakai + aktifkan MCP, guidelines, skills
php artisan boost:update         # jalankan lagi tiap install package baru (tambah --discover untuk scan package baru)
```

Skill bawaan Boost dipasang otomatis berdasarkan `composer.json`. Untuk project ini yang relevan: `livewire-development`, `tailwindcss-development`, `pest-testing`.

**b. Custom skill project ini** (Boost memasang `SKILL.md` dari `.ai/skills/<nama>/` saat `boost:update`):

```text
.ai/skills/
├── split-bill-domain/SKILL.md     # aturan bisnis; baca sebelum menyentuh kalkulasi / nama / nomor WA
└── frontend-nyeleneh/SKILL.md     # ringkasan Section 5; baca sebelum menyentuh UI apa pun
```

Isi minimum `split-bill-domain`:
- Rumus pajak/service proporsional (Section 2D) dan menu sharing dibagi rata antar yang makan.
- Nama partisipan: disimpan lowercase, divalidasi `alpha:ascii`, dicocokkan case-insensitive.
- Nomor WA: dinormalisasi ke `628xxxxxxxxxx` lewat mutator model, bukan di controller/komponen.
- Setiap perubahan pada `SplitBillCalculator` wajib disertai test Pest (contoh: Rp 60.000 untuk 3 orang = Rp 20.000 per orang; rasio pajak benar saat porsi tidak sama).
- Isolasi data: akses bill selalu lewat `BillPolicy`, tidak pernah query `Bill::find()` mentah di sisi Host/Admin.

Isi minimum `frontend-nyeleneh`: salin Section 5.2 s/d 5.6 apa adanya.

**c. Skill `frontend-design`** (jika agent mendukung skill dan skill ini tersedia): aktifkan. Kalau ada konflik dengan Section 5, **Section 5 menang**.

### 0.2 MCP Servers

| MCP | Status | Fungsi untuk project ini |
| :--- | :--- | :--- |
| `laravel-boost` | Wajib | Tinker, search docs Laravel/Livewire/Tailwind sesuai versi terpasang, inspeksi aplikasi. Dipasang oleh `boost:install`. |
| `playwright` | Wajib | Buka app lokal, screenshot UI di 390px dan 1280px untuk self-critique frontend (Section 5.8). |
| `context7` | Opsional | Dokumentasi library non-Laravel (`chillerlan/php-qrcode`, dll.). |

Contoh `.mcp.json` di root project (Boost biasanya membuat entri `laravel-boost` sendiri; entri `playwright` ditambah manual):

```json
{
  "mcpServers": {
    "laravel-boost": {
      "command": "php",
      "args": ["artisan", "boost:mcp"]
    },
    "playwright": {
      "command": "npx",
      "args": ["@playwright/mcp@latest"]
    }
  }
}
```

> Catatan: konfigurasi `laravel-boost` mengikuti dokumentasi Laravel Boost. Entri `playwright` dan `context7` ditulis dari pengetahuan umum; cek README masing-masing kalau perintahnya berubah.

### 0.3 Graph (Knowledge Graph Codebase)

Tujuan: agent punya peta struktur kode (model, komponen Livewire, service, notifikasi) sehingga tidak perlu membaca ulang seluruh file tiap sesi.

```bash
pip install graphifyy && graphify install     # package PyPI-nya memang "graphifyy" (dua y); CLI tetap "graphify"
```

Lalu, di dalam agent (Claude Code):

```text
/graphify .            # bangun graph -> graphify-out/{graph.html, GRAPH_REPORT.md, graph.json}
graphify claude install   # aturan di CLAUDE.md + hook: baca GRAPH_REPORT.md sebelum menjawab pertanyaan arsitektur
graphify hook install     # rebuild otomatis tiap git commit
```

Buat `.graphifyignore`:

```text
vendor/
node_modules/
storage/
public/build/
bootstrap/cache/
database/*.sqlite
```

**Jadwal build graph** (project ini greenfield, jadi graph awal hampir kosong):
- Build pertama setelah **Milestone 1**, lalu biarkan hook commit yang memperbarui.
- Sebelum memulai tiap milestone, baca `graphify-out/GRAPH_REPORT.md`.
- Jangan commit `graphify-out/cache/`; `graphify-out/` boleh masuk `.gitignore`.

### 0.4 Checklist Pre-Flight

- [ ] Boost terpasang, `boost:install` selesai, MCP `laravel-boost` terdeteksi agent
- [ ] `.ai/skills/split-bill-domain/SKILL.md` dan `.ai/skills/frontend-nyeleneh/SKILL.md` dibuat, lalu `php artisan boost:update`
- [ ] MCP `playwright` aktif dan bisa membuka `http://localhost:8000`
- [ ] graphify terpasang, `.graphifyignore` dibuat (build graph pertama setelah Milestone 1)
- [ ] `docs/DESIGN.md` dibuat sesuai Section 5.8 (rencana desain + hasil review), **sebelum** view pertama ditulis

---

## 1. Tech Stack & Versi Komponen

Kombinasi teknologi berikut dirancang agar ringan, minim *boilerplate*, dan stabil dijalankan di environment lokal maupun VPS tanpa perlu setup *microservice* yang rumit.

| Layer | Teknologi / Package | Versi Rekomendasi | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| **Runtime** | PHP | `8.4` | Engine utama (wajib ekstensi `pdo_sqlite`, `gd`, `mbstring`, `curl`). |
| **Framework** | Laravel | `12.x` (atau `11.x`) | Core backend, routing, Eloquent ORM, Gate/Policy RBAC, Queue, & Scheduler. |
| **Starter Kit & Auth** | Laravel Breeze (Livewire) | `^2.3` | Autentikasi internal (registrasi publik ditutup) + komponen interaktif. |
| **RBAC & Otorisasi** | Laravel Native Gate & Policy | Bawaan Laravel | Pemisahan hak akses antara **Admin** (kelola user + patungan) dan **Host** (kelola patungan saja). |
| **Reactivity** | Livewire | `^3.5` | Form dinamis tambah menu, centang patungan, dan hitung total *real-time*. |
| **Styling** | Tailwind CSS | `^3.4` (atau `^4.0`) | Styling UI "Buku Utang" (Section 5) agar responsif di layar HP saat teman scan QR. |
| **Database** | SQLite (atau MySQL) | SQLite `3.x` / MySQL `8.0` | Penyimpanan data (SQLite sudah bawaan Laravel, nol konfigurasi). |
| **QR Code** | `chillerlan/php-qrcode` | `^5.0` | Generate QR Code format SVG murni tanpa butuh ekstensi server `imagick`. |
| **Notifikasi (Nagih)** | Laravel `Http` Client + Custom Channel | Bawaan Laravel | Kirim pesan WhatsApp otomatis via Gateway API (Fonnte / WAHA) + fallback link `wa.me`. |

---

## 2. Product Requirements Document (PRD)

### A. Ringkasan Produk
Aplikasi web *split bill* berbasis sesi acara dengan konsep manajemen akun ala **CMS**. Registrasi publik ditutup; **Admin** membuatkan akun khusus bagi teman yang kali ini atau saat itu sedang menalangi pembayaran (**Host**). Host/Admin mencatat rincian struk dan membagi porsi makanan ke teman-temannya, lalu membagikan **1 Link atau QR Code**. Teman yang membuka link/QR (tanpa perlu akun) wajib memasukkan nama panggilannya (validasi huruf saja) untuk melihat rincian tagihannya sendiri. Jika melewati tenggat waktu dan belum bayar, sistem otomatis mengirimkan pesan pengingat berkala ke **WhatsApp** (*Tukang Nagih*).

### B. User Roles & Hak Akses (RBAC)
1. **Admin (`role: admin`):**
   - Pengelola utama sistem.
   - Memiliki akses penuh ke fitur **Manajemen Akun (Users)** untuk membuat akun baru bagi teman yang sedang menalangi patungan, mereset password, atau menonaktifkan akun.
   - Juga memiliki seluruh hak akses pengelolaan patungan (membuat sesi patungan, input struk, share QR, verifikasi lunas) apabila Admin sendiri yang sedang menalangi.
2. **Host / Penanggung Jawab Patungan (`role: host`):**
   - Akun yang dibuatkan oleh Admin untuk orang yang kali ini/saat itu menalangi patungan.
   - Memiliki hak akses pengelolaan patungan yang **sama persis dengan Admin** (buat sesi patungan, atur menu, bagikan QR/Link, kirim tagihan manual `wa.me`, verifikasi lunas) khusus untuk sesi patungan miliknya sendiri.
   - **Batasan:** Tidak memiliki menu maupun akses untuk membuat, melihat, atau mengelola akun pengguna lain.
3. **Partisipan (Teman Patungan — Tanpa Akun):**
   - Tidak memerlukan akun/login.
   - Mengakses halaman lewat Link/QR, melewati gerbang validasi nama, melihat tagihan pribadi, mengisi nomor WA (jika belum didaftarkan Host), dan menekan tombol konfirmasi bayar.

### C. Alur Pengguna (User Flow)

#### 0. Alur Manajemen Akun (Khusus Admin)
- Halaman publik `/register` dinonaktifkan agar orang luar tidak bisa mendaftar sembarangan.
- Admin login ke dashboard -> buka menu **Kelola Akun (Users)**.
- Admin klik **Buat Akun Baru**, mengisi Nama (misal: *"Budi"*), Email, Password sementara, dan memilih Role (`Host` atau `Admin`).
- Admin menyerahkan akun tersebut kepada teman yang kali ini menjadi tukang nalangin acara.

#### 1. Alur Buat Sesi Patungan (Admin & Host)
- Login ke dashboard -> klik **Buat Patungan Baru**.
- Isi detail acara: Judul Acara (misal: *"Makan Suki"*), Info Pembayaran (No. Rekening / E-Wallet / upload gambar QRIS milik yang nalangin), Tenggat Bayar (`due_at`), dan toggle aktifkan **Tukang Nagih Otomatis**.
- Tambahkan daftar **Nama Teman** yang ikut (misal: `gusdur`, `budi`, `siti`) beserta **Nomor WhatsApp** opsional (misal: `081234567890`) untuk keperluan penagihan otomatis.
- Input daftar **Menu & Harga**, isi nominal **Pajak (PB1), Service Charge, dan Diskon** (jika ada).
- Centang siapa saja yang memakan tiap menu.
- Klik **Simpan & Generate Link/QR** -> sistem menampilkan 1 URL unik (`/s/{uuid}`) beserta gambar QR Code yang bisa langsung di-scan teman di meja makan.

#### 2. Alur Partisipan (Gerbang Nama & Tagihan)
- Teman scan QR Code atau klik link dari grup WhatsApp.
- Halaman menampilkan **Gerbang Nama**: *"Masukan nama lu:"*.
- Sistem memvalidasi input:
  - Hanya menerima karakter huruf (`A-Z`, `a-z`). Angka, spasi, dan simbol seperti `_ * / ' ; ] [ , > <` langsung ditolak.
  - Pencocokan bersifat *case-insensitive* (`GUSDUR`, `Gusdur`, dan `gusdur` dianggap sama).
- **Jika nama tidak ditemukan:** Muncul pesan error *"Nama lu gak terdaftar di patungan ini. Cek typo atau tanya yang nalangin."*
- **Jika nama cocok:** Session browser terbuka untuk nama tersebut, lalu tampil halaman rincian:
  - Sapaan: *"Halo Gusdur, nih tagihan lo segini:"*
  - Rincian menu yang dimakan (termasuk menu *sharing* yang dibagi rata), porsi pajak/service proporsional, dan **Total Akhir**.
  - Info rekening / QRIS milik Host yang nalangin.
  - Form opsional: *"Mau diingetin otomatis lewat WA kalau kelupaan? Masukin nomor WA lo"* (jika belum diisi Host).
  - Tombol **"Konfirmasi Sudah Bayar"** -> mengubah status menjadi `pending_verification`.

#### 3. Alur Background: "Tukang Nagih" Otomatis (WhatsApp)
- Setiap 1 jam, Laravel Scheduler menjalankan pengecekan tagihan yang berstatus `unpaid` dan sudah melewati `due_at`.
- Sistem mengirim pesan WhatsApp maksimal **1 kali per 24 jam** per orang dengan **jeda 5 detik antar-pengiriman** (anti-spam/anti-banned) dan gaya bahasa bertingkat berdasarkan jumlah pengingat (`reminder_count`):
  - **Pengingat ke-1 (H+1):** Ramah (*"Halo Gusdur, sekadar ngingetin patungan Makan Suki sebesar Rp 65.000 ya. 🙏"*).
  - **Pengingat ke-2 (H+2):** Mulai menyindir (*"Info saldo aman Gusdur? 👀 Struk Makan Suki sebesar Rp 65.000 masih nungguin nih."*).
  - **Pengingat ke-3 dst (H+3+):** Tegas (*"Woi Gusdur, udah telat 3 hari nih patungan Makan Suki (Rp 65.000). Yuk segera dilunasin! 🔥"*).
- Pengingat otomatis berhenti begitu status diubah menjadi `paid` oleh Host/Admin pembuat patungan.
- **Cadangan Gratis (`wa.me`):** Di halaman detail tagihan Host/Admin, tersedia tombol **"Nagih Manual via WA"** yang langsung membuka `https://wa.me/628xxx?text=...` berisi pesan tagihan yang sudah terformat otomatis jika kuota API gateway sedang habis.

### D. Aturan Bisnis & Rumus Perhitungan
- **Pembagian Menu Sharing:** Jika 1 menu seharga Rp 60.000 dicentang untuk 3 orang, maka masing-masing mendapat beban pokok Rp 20.000.
- **Pajak & Service Proporsional:** Biaya tambahan (Pajak + Service - Diskon) dibagi berdasarkan rasio belanja masing-masing orang, bukan dibagi rata:
  $$\text{Biaya Tambahan User} = \left( \frac{\text{Subtotal User}}{\text{Total Harga Semua Menu}} \right) \times \text{Total Pajak \& Service Bersih}$$
- **Isolasi Data Patungan:** Setiap user (`admin` maupun `host`) hanya mengelola daftar sesi patungan yang dibuat oleh akunnya masing-masing (`bills.user_id = auth()->id()`).
- **Validasi Nama Ketat:** Menggunakan aturan validasi Laravel `alpha:ascii` yang secara otomatis menolak seluruh karakter selain alfabet dasar (`a-z` dan `A-Z`).
- **Normalisasi Nomor WhatsApp:** Setiap input nomor telepon (`0812-3456-7890`, `+62 812...`, dll.) otomatis dibersihkan dan diformat menjadi standar internasional tanpa tanda plus (`6281234567890`) sebelum disimpan ke database.

---

## 3. Entity Relationship Diagram (ERD)

### Visualisasi Relasi Tabel

```text
+------------------+       +------------------------+       +---------------------+
|      users       |       |         bills          |       |     bill_items      |
+------------------+       +------------------------+       +---------------------+
| PK id            |1-----*| PK id                  |1-----*| PK id               |
|    name          |       | FK user_id             |       | FK bill_id          |
|    email         |       |    uuid (unique)       |       |    name             |
|    password      |       |    title               |       |    price            |
|    role (enum)   |       |    payment_info        |       |    qty              |
|    is_active     |       |    qris_image_path     |       +---------------------+
+------------------+       |    tax_amount          |                  | *
                           |    service_amount      |                  |
                           |    discount_amount     |                  |
                           |    due_at              |       +---------------------+
                           |    is_nagih_active     |       |bill_item_participant|
                           +------------------------+       +---------------------+
                                       | 1                  | PK id               |
                                       |                    | FK bill_item_id     |
                                       | *                  | FK participant_id   |
                           +------------------------+       +---------------------+
                           |      participants      |                  | *
                           +------------------------+                  |
                           | PK id                  |1-----------------+
                           | FK bill_id             |
                           |    name (lowercase)    |
                           |    whatsapp_number     |
                           |    status (enum)       |
                           |    reminder_count      |
                           |    last_reminded_at    |
                           +------------------------+
```

### Detail Struktur Tabel

1. **`users`** *(Akun internal: Admin & Host pembuat patungan)*
   - `id` (bigint, PK)
   - `name` (string)
   - `email` (string, unique)
   - `password` (string)
   - `role` (enum: `'admin'`, `'host'`, default `'host'`)
   - `is_active` (boolean, default `true` — untuk menonaktifkan akun Host jika sudah tidak dipakai tanpa menghapus histori struk)
   - `timestamps`
2. **`bills`** *(Sesi acara patungan)*
   - `id` (bigint, PK)
   - `user_id` (foreignId -> `users.id`, cascade delete — pemilik sesi patungan / yang nalangin)
   - `uuid` (uuid, unique — dipakai di URL publik `/s/{uuid}` agar ID asli tidak bisa ditebak)
   - `title` (string — contoh: `"Bukber Kantor"`)
   - `payment_info` (text — nomor rekening / nomor e-wallet Host)
   - `qris_image_path` (string, nullable — path gambar QRIS Host)
   - `tax_amount` (decimal 12,2, default 0)
   - `service_amount` (decimal 12,2, default 0)
   - `discount_amount` (decimal 12,2, default 0)
   - `due_at` (timestamp — tenggat waktu sebelum Tukang Nagih mulai bekerja)
   - `is_nagih_active` (boolean, default true)
   - `timestamps`
3. **`bill_items`** *(Daftar makanan/minuman pada struk)*
   - `id` (bigint, PK)
   - `bill_id` (foreignId -> `bills.id`, cascade delete)
   - `name` (string — nama menu)
   - `price` (decimal 12,2 — harga total item tersebut)
   - `qty` (integer, default 1)
   - `timestamps`
4. **`participants`** *(Daftar teman yang ikut patungan)*
   - `id` (bigint, PK)
   - `bill_id` (foreignId -> `bills.id`, cascade delete)
   - `name` (string — disimpan dalam format huruf kecil semua, misal: `"gusdur"`)
   - `whatsapp_number` (string, nullable — format `628xxxxxxxxxx`)
   - `status` (enum: `'unpaid'`, `'pending_verification'`, `'paid'`, default `'unpaid'`)
   - `reminder_count` (integer, default 0)
   - `last_reminded_at` (timestamp, nullable)
   - `timestamps`
   - *Constraint:* Kombinasi `(bill_id, name)` harus `unique` dalam 1 acara yang sama.
5. **`bill_item_participant`** *(Tabel pivot: siapa makan apa)*
   - `id` (bigint, PK)
   - `bill_item_id` (foreignId -> `bill_items.id`, cascade delete)
   - `participant_id` (foreignId -> `participants.id`, cascade delete)

---

## 4. Panduan Teknis & Implementasi

### Step 1: Inisialisasi Project & Install Package

```bash
# 1. Buat project Laravel baru
composer create-project laravel/laravel split-bill-nagih
cd split-bill-nagih

# 2. Install Breeze (pilih stack: Livewire, dark mode: optional, Pest/PHPUnit: default)
composer require laravel/breeze --dev
php artisan breeze:install livewire

# 3. Install package QR Code (SVG murni tanpa imagick)
composer require chillerlan/php-qrcode

# 4. Jalankan migrasi bawaan, storage link (untuk QRIS), & build asset
php artisan migrate
php artisan storage:link
npm install && npm run build
```

### Step 2: Konfigurasi RBAC (Tutup Registrasi Publik & Siapkan Gate)

1. **Nonaktifkan Route Register Publik (`routes/auth.php`):**
   Hapus atau beri komentar pada blok route `register` di `routes/auth.php`, dan hapus link *Register* di halaman login agar pembuatan akun hanya bisa dilakukan melalui dashboard **Admin**.
2. **Helper Role di Model `User` (`app/Models/User.php`):**

```php
public function isAdmin(): bool
{
    return $this->role === 'admin';
}

public function bills()
{
    return $this->hasMany(Bill::class);
}
```

3. **Daftarkan Gate & Policy (`app/Providers/AppServiceProvider.php`):**

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('manage-users', function (User $user) {
        return $user->isAdmin() && $user->is_active;
    });
}
```

4. **Seeder Akun Admin Pertama (`database/seeders/DatabaseSeeder.php`):**

```php
User::create([
    'name'      => 'Super Admin',
    'email'     => 'admin@patungan.test',
    'password'  => bcrypt('password'),
    'role'      => 'admin',
    'is_active' => true,
]);
```

### Step 3: Konfigurasi WhatsApp Gateway (`.env` & `config/services.php`)

Arsitektur ini mendukung **Fonnte** (cloud API lokal praktis) maupun **WAHA** (self-hosted Docker gratis) cukup dengan mengatur variabel `.env`.

```env
# .env
WA_DRIVER=fonnte
WA_API_URL=https://api.fonnte.com/send
WA_API_TOKEN=masukkan_token_api_disini
WA_SESSION=default
```

```php
// config/services.php
'whatsapp' => [
    'driver'  => env('WA_DRIVER', 'fonnte'), // 'fonnte' atau 'waha'
    'url'     => env('WA_API_URL', 'https://api.fonnte.com/send'),
    'token'   => env('WA_API_TOKEN'),
    'session' => env('WA_SESSION', 'default'),
],
```

### Step 4: Struktur File Utama

```text
app/
├── Console/Commands/
│   └── RunTukangNagih.php               # Command cron job penagih WhatsApp otomatis
├── Livewire/
│   ├── Admin/
│   │   └── UserManager.php              # Khusus Admin: buat akun Host/Admin, reset password, toggle aktif
│   ├── Bills/
│   │   ├── CreateBillForm.php           # Admin & Host: form input struk, menu, & centang partisipan
│   │   └── BillDetailManager.php        # Admin & Host: detail bill, QR Code, wa.me, & verifikasi lunas
│   └── Public/
│       └── BillPortal.php               # Publik: Name Gate + Rincian Tagihan Teman
├── Models/
│   ├── User.php                         # Role ('admin' / 'host') & relasi bills
│   ├── Bill.php
│   ├── BillItem.php
│   └── Participant.php                  # Mutator normalisasi nomor WA (08 -> 628)
├── Notifications/
│   ├── Channels/
│   │   └── WhatsAppChannel.php          # Custom channel pengiriman pesan ke Fonnte / WAHA
│   └── TagihanReminderNotification.php  # Template pesan nagih bertingkat (H+1, H+2, H+3+)
├── Policies/
│   └── BillPolicy.php                   # Memastikan Host/Admin hanya mengelola patungan miliknya
└── Services/
    └── SplitBillCalculator.php          # Class khusus hitung pembagian & pajak proporsional
```

### Step 5: Implementasi Logika Inti

#### 1. Proteksi Manajemen Akun Khusus Admin (`app/Livewire/Admin/UserManager.php`)

```php
namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class UserManager extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'host';

    public function mount()
    {
        Gate::authorize('manage-users');
    }

    public function createUser()
    {
        Gate::authorize('manage-users');

        $this->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role'     => ['required', 'in:admin,host'],
        ]);

        User::create([
            'name'      => $this->name,
            'email'     => $this->email,
            'password'  => Hash::make($this->password),
            'role'      => $this->role,
            'is_active' => true,
        ]);

        $this->reset(['name', 'email', 'password']);
        $this->role = 'host';
        session()->flash('success', 'Akun berhasil dibuat dan siap digunakan!');
    }
}
```

#### 2. Isolasi Kepemilikan Patungan (`app/Policies/BillPolicy.php`)

```php
namespace App\Policies;

use App\Models\Bill;
use App\Models\User;

class BillPolicy
{
    public function view(User $user, Bill $bill): bool
    {
        return $user->is_active && $bill->user_id === $user->id;
    }

    public function update(User $user, Bill $bill): bool
    {
        return $user->is_active && $bill->user_id === $user->id;
    }

    public function delete(User $user, Bill $bill): bool
    {
        return $user->is_active && $bill->user_id === $user->id;
    }
}
```

#### 3. Normalisasi Nomor WA di Model (`app/Models/Participant.php`)

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Participant extends Model
{
    protected $fillable = [
        'bill_id',
        'name',
        'whatsapp_number',
        'status',
        'reminder_count',
        'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'last_reminded_at' => 'datetime',
        ];
    }

    protected function whatsappNumber(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (blank($value)) {
                    return null;
                }

                $clean = preg_replace('/[^0-9]/', '', $value);

                if (str_starts_with($clean, '0')) {
                    return '62' . substr($clean, 1);
                }

                if (str_starts_with($clean, '8')) {
                    return '62' . $clean;
                }

                return $clean;
            }
        );
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }
}
```

#### 4. Validasi Ketat Gerbang Nama (`app/Livewire/Public/BillPortal.php`)

```php
public string $inputName = '';

public function verifyName()
{
    $this->validate([
        'inputName' => ['required', 'string', 'max:30', 'alpha:ascii'],
    ], [
        'inputName.alpha' => 'Nama cuma boleh diisi huruf doang, tanpa spasi, angka, atau simbol.',
    ]);

    $normalized = strtolower($this->inputName);

    $participant = $this->bill->participants()
        ->where('name', $normalized)
        ->first();

    if (! $participant) {
        $this->addError('inputName', 'Nama lu gak ada di daftar patungan ini.');
        return;
    }

    session()->put("unlocked_bill_{$this->bill->uuid}", $participant->id);
    $this->activeParticipant = $participant;
}
```

#### 5. Logika Hitung Proporsional (`app/Services/SplitBillCalculator.php`)

```php
namespace App\Services;

use App\Models\Bill;
use App\Models\Participant;

class SplitBillCalculator
{
    public function calculateForParticipant(Bill $bill, Participant $participant): array
    {
        $bill->loadMissing('items.participants');

        $totalAllItems = $bill->items->sum('price');
        $userSubtotal = 0;
        $userItems = [];

        foreach ($bill->items as $item) {
            $eatersCount = $item->participants->count();

            if ($eatersCount > 0 && $item->participants->contains('id', $participant->id)) {
                $splitPrice = $item->price / $eatersCount;
                $userSubtotal += $splitPrice;

                $userItems[] = [
                    'name' => $item->name,
                    'original_price' => $item->price,
                    'shared_with' => $eatersCount,
                    'user_price' => round($splitPrice),
                ];
            }
        }

        $netExtraCost = ($bill->tax_amount + $bill->service_amount) - $bill->discount_amount;
        $ratio = $totalAllItems > 0 ? ($userSubtotal / $totalAllItems) : 0;
        $userExtraCost = $netExtraCost * $ratio;
        $grandTotal = round($userSubtotal + $userExtraCost);

        return [
            'items' => $userItems,
            'subtotal' => round($userSubtotal),
            'extra_cost' => round($userExtraCost),
            'grand_total' => $grandTotal,
        ];
    }
}
```

#### 6. Custom Notification Channel WhatsApp (`app/Notifications/Channels/WhatsAppChannel.php`)

```php
namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (blank($notifiable->whatsapp_number) || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);
        $driver  = config('services.whatsapp.driver');
        $url     = config('services.whatsapp.url');
        $token   = config('services.whatsapp.token');

        if ($driver === 'waha') {
            $response = Http::withHeaders([
                'X-Api-Key' => $token,
            ])->post($url, [
                'session' => config('services.whatsapp.session'),
                'chatId'  => $notifiable->whatsapp_number . '@c.us',
                'text'    => $message,
            ]);
        } else {
            // Default: Fonnte
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post($url, [
                'target'  => $notifiable->whatsapp_number,
                'message' => $message,
            ]);
        }

        if ($response->failed()) {
            Log::error('Gagal mengirim WA Tukang Nagih', [
                'participant_id' => $notifiable->id,
                'response'       => $response->body(),
            ]);
        }
    }
}
```

#### 7. Template Pesan Nagih Bertingkat (`app/Notifications/TagihanReminderNotification.php`)

```php
namespace App\Notifications;

use App\Models\Bill;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TagihanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Bill $bill,
        public float $grandTotal
    ) {}

    public function via(object $notifiable): array
    {
        return filled($notifiable->whatsapp_number) ? [WhatsAppChannel::class] : [];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $nama    = ucfirst($notifiable->name);
        $acara   = $this->bill->title;
        $nominal = 'Rp ' . number_format($this->grandTotal, 0, ',', '.');
        $link    = route('public.bill', ['uuid' => $this->bill->uuid]);
        $ke      = $notifiable->reminder_count + 1;

        $pesan = match (true) {
            $ke === 1 => "Halo *{$nama}*, sekadar ngingetin patungan *{$acara}* sebesar *{$nominal}* ya. 🙏",
            $ke === 2 => "Info saldo aman *{$nama}*? 👀 Struk *{$acara}* sebesar *{$nominal}* masih nungguin nih.",
            default   => "Woi *{$nama}*, udah telat {$ke} hari nih patungan *{$acara}* (*{$nominal}*). Yuk segera dilunasin! 🔥",
        };

        return "{$pesan}\n\n"
             . "Cek rincian menu & nomor rekening/QRIS di sini:\n"
             . "{$link}\n\n"
             . "_(Pesan otomatis dari Tukang Nagih)_";
    }
}
```

#### 8. Command & Scheduler "Tukang Nagih" (`app/Console/Commands/RunTukangNagih.php` & `routes/console.php`)

```php
// app/Console/Commands/RunTukangNagih.php
namespace App\Console\Commands;

use App\Models\Participant;
use App\Notifications\TagihanReminderNotification;
use App\Services\SplitBillCalculator;
use Illuminate\Console\Command;

class RunTukangNagih extends Command
{
    protected $signature = 'bill:nagih';
    protected $description = 'Kirim pengingat WhatsApp otomatis untuk tagihan yang melewati tenggat';

    public function handle(SplitBillCalculator $calculator): int
    {
        $targets = Participant::with('bill.items.participants')
            ->where('status', 'unpaid')
            ->whereNotNull('whatsapp_number')
            ->whereHas('bill', function ($query) {
                $query->where('is_nagih_active', true)
                      ->where('due_at', '<', now());
            })
            ->where(function ($query) {
                $query->whereNull('last_reminded_at')
                      ->orWhere('last_reminded_at', '<=', now()->subHours(24));
            })
            ->get();

        foreach ($targets as $index => $participant) {
            $calculation = $calculator->calculateForParticipant($participant->bill, $participant);

            if ($calculation['grand_total'] <= 0) {
                continue;
            }

            // Jeda 5 detik per pesan di Queue agar tidak dianggap spam oleh WhatsApp
            $participant->notify(
                (new TagihanReminderNotification($participant->bill, $calculation['grand_total']))
                    ->delay(now()->addSeconds($index * 5))
            );

            $participant->update([
                'reminder_count'   => $participant->reminder_count + 1,
                'last_reminded_at' => now(),
            ]);
        }

        $this->info("Berhasil menjadwalkan {$targets->count()} pesan penagihan WhatsApp.");

        return self::SUCCESS;
    }
}
```

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('bill:nagih')->hourly();
```

### Step 6: Checklist Urutan Pengerjaan (Milestone)

> **Aturan:** setiap milestone yang menyentuh UI (2, 3, 4, 5) wajib mengikuti **Section 5**. Selesaikan **Section 0** lebih dulu.

- [ ] **Milestone 1 (Database, Model, & RBAC):** Buat migration penambahan `role` & `is_active` di tabel `users`, 4 file migration patungan (`bills`, `bill_items`, `participants`, `bill_item_participant`), relasi Model, `BillPolicy`, `Gate::define('manage-users')`, nonaktifkan registrasi publik, dan buat `DatabaseSeeder` untuk akun Admin.
- [ ] **Milestone 2 (Manajemen User — Khusus Admin):** Buat halaman & komponen Livewire `Admin/UserManager` untuk membuat akun baru (`Host` / `Admin`), reset password, serta menonaktifkan akun Host yang sudah selesai.
- [ ] **Milestone 3 (Manajemen Patungan — Admin & Host):** Buat halaman input acara + form dinamis Livewire `Bills/CreateBillForm` untuk tambah item, input nomor WA teman, dan centang partisipan.
- [ ] **Milestone 4 (Public Name Gate & QR):** Buat route `/s/{uuid}`, render QR Code di halaman detail bill, dan bangun komponen `BillPortal` dengan validasi `alpha:ascii` + kalkulasi `SplitBillCalculator`.
- [ ] **Milestone 5 (Konfirmasi, `wa.me`, & Verifikasi):** Tambahkan form input nomor WA opsional & tombol *"Konfirmasi Sudah Bayar"* di sisi teman, serta tombol *"Nagih Manual via WA (`wa.me`)"* dan *"Tandai Lunas"* di dashboard Host/Admin.
- [ ] **Milestone 6 (Tukang Nagih WhatsApp):** Buat `WhatsAppChannel`, `TagihanReminderNotification`, command `bill:nagih`, dan uji coba pengiriman via Fonnte / WAHA.
- [ ] **Milestone 7 (Frontend Pass "Buku Utang"):** Restyle total view Breeze (login, layout, nav), terapkan token & mood tagihan (Section 5.3-5.4) di `BillPortal`, dashboard, form, dan halaman detail; screenshot 390px & 1280px via Playwright MCP, catat hasil review di `docs/DESIGN.md`.

---

## 5. Frontend Direction (WAJIB NYELENEH, DILARANG TAMPILAN GENERIK AI)

Ini project seru-seruan. Tampilan harus punya karakter dan bikin orang senyum waktu kena tagih. Kalau hasil akhirnya bisa ditukar dengan template SaaS mana pun, berarti gagal.

### 5.1 Aturan Utama

- Breeze **hanya** dipakai untuk logic auth. Semua view bawaan Breeze (layout guest/app, form login, navigation, dropdown) **di-restyle total**. Tidak boleh ada sisa tampilan default Breeze/Tailwind.
- Semua warna, font, dan spacing lewat token di satu tempat (`resources/css/app.css` dengan `@theme` jika Tailwind 4, atau `tailwind.config.js` jika 3.4). Dilarang menyebar hex acak di Blade.
- Mobile first. Teman buka link dari grup WhatsApp di HP; desktop itu bonus.
- Tidak ada dark mode di v1. Ini kertas, bukan layar.

### 5.2 Konsep: "Buku Utang"

Seluruh aplikasi terasa seperti **buku tulis bergaris tempat catatan utang ditulis pakai bolpoin**, lengkap dengan stabilo dan cap. Tukang Nagih punya **temperamen**, dan tampilan halaman ikut berubah mengikuti seberapa telat tagihannya.

Satu hal yang harus paling diingat orang: **halaman tagihan berubah watak** (5.4). Sisanya dibuat tenang dan disiplin supaya hal itu menonjol.

### 5.3 Token Desain

**Warna** (pakai persis ini; tambahan warna harus lolos review di `docs/DESIGN.md`):

| Nama | Hex | Peran |
| :--- | :--- | :--- |
| Kertas Buku | `#EEF3F8` | Latar halaman (putih kebiruan ala buku tulis, bukan krem) |
| Garis Biru | `#A9C4E8` | Garis buku, hanya sebagai penanda baris item |
| Margin Merah | `#C42B33` | Garis margin kiri, tinta saat mood tegas, coretan |
| Tinta Bolpoin | `#1A2DB5` | Warna teks utama dan tombol (teks di sini biru, bukan hitam) |
| Stabilo | `#FFE94A` | Penanda total akhir dan satu hal yang paling penting di layar |
| Cap Lunas | `#17805A` | Hanya untuk cap `LUNAS` dan status paid |

**Tipografi** (dua keluarga, jelas berbeda; di-host sendiri via `@fontsource`, tanpa CDN):

- **Gaegu** (tulisan tangan): nama teman, nominal, anotasi, sapaan.
- **Atkinson Hyperlegible**: label form, error, tombol, teks panjang. Fungsinya keterbacaan.
- Skala tipe: nominal total sangat besar dan miring sedikit seperti ditulis tangan; teks baca 16px minimum; panjang baris di bawah 70 karakter.
- Boleh ganti font jika saat review ternyata terlihat generik, tapi alasan dan penggantinya dicatat di `docs/DESIGN.md`.

**Layout:**

- Satu kolom, rata kiri, dengan garis **margin merah vertikal** di kiri sebagai tulang punggung layout. Isi mulai dari kanan margin.
- Item menu = **baris buku bergaris**, bukan kartu. Nominal rata kanan, ditulis tangan.
- Sudut tidak seragam: elemen boleh sedikit miring (maks 2 derajat) dan tidak simetris, tapi tidak boleh mengganggu keterbacaan.
- Tombol berupa tulisan bergaris bawah ala bolpoin atau kotak digambar tangan (SVG border tidak rata), bukan pill dengan shadow.

```text
Halaman tagihan teman (390px):

 |  Halo Gusdur,                       <- Gaegu, besar
 |  nih tagihan lo segini:
 |
 |  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~  (garis buku)
 |  Suki Paket A (bagi 3)        20.000
 |  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
 |  Es Teh                        8.000
 |  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
 |  Pajak + service (proporsional) 3.400
 |
 |     [ Rp 31.400 ]                   <- stabilo, miring
 |
 |  Transfer ke: BCA 123xxx a.n. Budi
 |  [ QRIS ]
 |
 |  Mau diingetin lewat WA? ______
 |
 |  _Udah transfer? Konfirmasi di sini_
 ^
 margin merah
```

**Motion** (sengaja sedikit):

- Satu-satunya animasi yang dipicu halaman sendiri: **tinta mood** (5.4) muncul saat halaman pertama dibuka, sekali saja.
- Animasi yang menjawab aksi pengguna boleh: saat menekan **Konfirmasi Sudah Bayar**, cap bertuliskan `LUNAS?` mendarat miring di halaman (status baru `pending_verification`). Saat Host menandai lunas, cap `LUNAS` hijau menggantikannya.
- Wajib menghormati `prefers-reduced-motion`: tanpa animasi, cap langsung muncul di posisinya.

### 5.4 Watak Tagihan (Mood)

Mood dihitung di sisi PHP supaya Blade cukup memasang kelas `mood-{nama}` pada elemen pembungkus halaman.

```php
// app/Models/Participant.php
public function mood(): string
{
    if ($this->status === 'paid') {
        return 'lunas';
    }

    if ($this->status === 'pending_verification') {
        return 'dicek';
    }

    if ($this->bill->due_at->isFuture()) {
        return 'santai';
    }

    // Selaras dengan urutan pengingat WA: ke-1 ramah, ke-2 nyindir, ke-3+ tegas
    return match ((int) $this->bill->due_at->diffInDays(now())) {
        0       => 'ramah',
        1       => 'nyindir',
        default => 'tegas',
    };
}
```

| Mood | Kondisi | Tampilan | Contoh copy sapaan |
| :--- | :--- | :--- | :--- |
| `santai` | Belum lewat tenggat | Tinta biru rapi, tulisan lurus | "Halo Gusdur, nih tagihan lo segini:" |
| `ramah` | Lewat tenggat < 1 hari | Sama, ditambah coretan bintang kecil di pojok | "Gusdur, sekadar ngingetin ya. Santai aja, tapi jangan lupa." |
| `nyindir` | Lewat tenggat 1 hari | Tulisan miring lebih banyak, ada tanda panah ke nominal, beberapa kata dicoret | "Saldo aman, Gusdur? Struknya masih nungguin." |
| `tegas` | Lewat tenggat 2 hari atau lebih | Tinta berganti Margin Merah, tulisan lebih tebal dan rapat, nominal dilingkari berkali-kali, cap `BELUM LUNAS` miring | "Woi Gusdur. Udah telat. Lunasin." |
| `dicek` | `pending_verification` | Tinta tenang, cap `LUNAS?` | "Oke, nunggu yang nalangin ngecek." |
| `lunas` | `paid` | Tinta Cap Lunas hijau, cap `LUNAS` besar | "Beres. Makasih, Gusdur." |

Efek tinta/coretan dibuat dengan **CSS + SVG inline** (filter turbulence untuk garis tidak rata, `stroke-dasharray` untuk coretan). Tidak boleh pakai gambar raster atau library animasi tambahan.

### 5.5 Layar Lain

- **Gerbang Nama:** halaman hampir kosong, satu pertanyaan *"Masukan nama lu:"* ditulis tangan, satu garis isian. Error muncul sebagai coretan merah di bawah garis, dengan teks yang menjelaskan masalahnya dan cara memperbaikinya.
- **Dashboard Host/Admin:** daftar patungan = **lembar-lembar buku** yang ditumpuk miring tipis, bukan grid kartu dan bukan tabel admin. Status tiap teman terbaca dari cap di barisnya.
- **Form buat patungan:** menu ditulis seperti baris nota; tombol tambah menu berupa baris kosong baru di bawah baris terakhir. Centang siapa makan apa = lingkaran yang diisi bolpoin.
- **Halaman detail + QR:** QR dicetak di atas "kertas nota" yang sedikit miring, siap difoto. Tombol **Nagih Manual via WA** dan **Tandai Lunas** selalu terlihat di baris tiap teman.
- **Kelola Akun (Admin):** daftar akun seperti buku tamu. Tidak perlu fitur dekoratif tambahan; cukup konsisten dengan sisa aplikasi.
- **Login:** menggantikan layout guest Breeze. Tidak ada logo dalam lingkaran, tidak ada kartu putih mengambang di tengah layar.

### 5.6 Dilarang Keras (Tanda Khas Output AI)

- Gradien ungu/indigo/biru-ke-ungu, blob gradien, glassmorphism, shadow lembut abu-abu seragam di semua elemen.
- Grid kartu identik dengan radius sama; "hero" dengan angka besar + label kecil + gradien.
- Latar krem dengan serif kontras tinggi + aksen terracotta; latar hitam pekat dengan satu aksen hijau neon.
- Font default: Inter, Roboto, Poppins, system-ui sebagai identitas visual.
- Label KAPITAL ber-spasi di atas tiap heading; teks bergaya `KATA — fragmen`; string meta dengan titik tengah (`A · B · C`); panah `→` di tiap tombol.
- Menandai satu kata di tengah judul dengan warna atau miring.
- Penomoran `01 / 02 / 03` pada konten yang bukan urutan.
- Ikon di dalam lingkaran berwarna sebagai pengisi, emoji sebagai ikon UI (emoji tetap boleh di pesan WA sesuai spec).
- Fade-and-slide-up di tiap section, hover transition di tiap kartu, skeleton shimmer dekoratif.
- Salam generik: "Welcome back 👋", "Something went wrong", "Oops!", "Get started".
- Dashboard dengan sidebar + deretan stat card + grafik tak berguna.

### 5.7 Aturan Copy

- Bahasa santai (lu/gue) konsisten dengan spec, tapi **jelas dulu, lucu kemudian**. Pesan error wajib bilang apa yang salah dan cara memperbaikinya, tanpa minta maaf dan tanpa basa-basi.
- Satu aksi, satu nama di seluruh alur: tombol **Konfirmasi Sudah Bayar** menghasilkan notifikasi "Konfirmasi terkirim", bukan "Berhasil!".
- Teks tombol selalu kata kerja yang menjelaskan hasilnya ("Simpan & Buat Link/QR", "Tandai Lunas").
- Gunakan Sentence case. Tanpa label pengisi dan tanpa slogan.
- Teks kosong = ajakan bertindak ("Belum ada patungan. Buat yang pertama.").

### 5.8 Proses Kerja Frontend (Wajib, Berurutan)

1. **Rencana:** tulis `docs/DESIGN.md` berisi token (warna, tipografi), konsep layout (boleh wireframe ASCII), dan prinsip. Pakai Section 5.3 sebagai titik awal.
2. **Review terhadap brief:** periksa tiap bagian rencana terhadap Section 5.6. Jika ada yang terasa seperti template, revisi dan catat alasannya di `docs/DESIGN.md`.
3. **Bangun** per komponen, dimulai dari halaman tagihan teman (Section 5.4), baru yang lain.
4. **Critique dengan Playwright MCP:** screenshot setiap layar di **390px dan 1280px**, periksa terhadap 5.6, lalu hapus satu dekorasi yang tidak menambah fungsi sebelum selesai.
5. **Batas mutu** (tanpa perlu diumumkan di UI): responsif sampai 360px, fokus keyboard terlihat jelas, kontras teks memenuhi WCAG AA, `prefers-reduced-motion` dihormati, tidak ada scroll horizontal.

### 5.9 Hal Teknis yang Wajib Diperhatikan

- Komponen Livewire tetap memakai markup yang semantik (`<label>`, `<button>`, `<table>` untuk data tabular, bukan `div` semua).
- Efek tinta dan cap memakai SVG inline atau CSS, jangan menambah dependency JS.
- Pastikan selector CSS tidak saling menimpa (hindari `.section` vs elemen; atur spacing lewat token, bukan margin acak).
- Font di-host lokal lewat `@fontsource` (`npm install @fontsource/gaegu @fontsource/atkinson-hyperlegible`), supaya halaman tetap render di VPS tanpa akses CDN.

---

## 6. Catatan Implementasi (Deviasi dari Spec di Atas)

Kode di repo ini mengikuti spec dengan penyimpangan berikut. Semuanya disengaja.

1. **Tanpa Laravel Breeze.** Auth cuma butuh login/logout, dan seluruh view Breeze akan di-restyle total
   (Section 5.1). Login ditulis sendiri sebagai komponen Livewire `Auth\Login` (route `/masuk`),
   lengkap dengan rate limit dan penolakan akun nonaktif. Route registrasi memang tidak pernah ada.
2. **Database MySQL**, bukan SQLite. `due_at` memakai `dateTime` (bukan `timestamp`) agar bebas batas 2038 di MySQL.
3. **Livewire dipin `^3.5`** supaya sesuai spec dan konvensi layout `components.layouts.*`.
4. **Bug urutan pengingat diperbaiki.** Di spec, `reminder_count` dinaikkan oleh command sebelum job
   antrean berjalan, sehingga `toWhatsApp()` yang membaca `reminder_count + 1` akan menghasilkan nada
   satu tingkat terlalu tinggi (pengingat pertama terkirim bergaya "nyindir"). Sekarang urutan
   pengingat dihitung saat dispatch dan dikirim lewat constructor notifikasi.
5. **Password minimal 8 karakter** (spec: 6).
6. **Pesan error nama tidak terdaftar** memakai versi PRD: "Nama lu gak terdaftar di patungan ini.
   Cek typo atau tanya yang nalangin."
7. **Tambahan di luar spec:** edit patungan, tombol nyalakan/matikan Tukang Nagih per patungan,
   rate limit tebak-nama di Gerbang Nama, dan preview tagihan per orang langsung di form.
8. **Nama teman wajib `alpha:ascii` juga saat Host mengisi form**, karena teman mengetik nama itu di gerbang.

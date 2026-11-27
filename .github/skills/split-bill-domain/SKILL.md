---
name: split-bill-domain
description: Aturan bisnis app Tukang Nagih (split bill). Baca sebelum menyentuh kalkulasi tagihan, validasi nama partisipan, normalisasi nomor WhatsApp, kepemilikan patungan, atau pesan penagihan.
---

# Aturan domain Tukang Nagih

- **Kalkulasi** ada di `App\Services\SplitBillCalculator`. Menu sharing dibagi rata antar yang makan.
  Pajak + service - diskon dibagi **proporsional** terhadap subtotal tiap orang, bukan dibagi rata.
  Setiap perubahan pada kalkulator wajib disertai test di `tests/Unit/SplitBillCalculatorTest.php`.
- **Nama partisipan:** disimpan huruf kecil, hanya `a-z` (`alpha:ascii`), unik per patungan,
  dicocokkan case-insensitive di Gerbang Nama.
- **Nomor WhatsApp:** dinormalisasi lewat mutator `Participant::whatsappNumber` menjadi `628xxxxxxxxxx`.
  Jangan menormalisasi di komponen atau controller.
- **Isolasi data:** Host/Admin hanya mengelola `bills.user_id = auth()->id()`. Selalu lewat `BillPolicy`
  (`$this->authorize(...)`). Jangan query `Bill::find()` mentah di sisi dashboard.
- **Halaman publik** tidak pernah mempercayai state client: partisipan yang "terbuka" dibaca dari session
  dan diverifikasi ulang dari DB (lihat `BillPortal::participant()`).
- **Pesan nagih** disusun di `App\Services\PesanTagihan` (dipakai oleh notifikasi otomatis dan tombol wa.me).
  Nomor urut pengingat (`ke`) dihitung saat dispatch, bukan saat job berjalan.
- **Mood halaman tagihan** dihitung di `Participant::mood()` dan harus selaras dengan tingkat pesan WA.

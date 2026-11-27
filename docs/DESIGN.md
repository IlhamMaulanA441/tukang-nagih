# DESIGN.md: "Buku Utang"

Rencana desain + hasil review terhadap PROJECT_SPEC Section 5.

## Subjek

Aplikasi split bill buat temen-temen. Pemakai utamanya: teman yang buka link dari grup WhatsApp di HP
(harus nyaman dibaca sambil ditagih), dan Host yang nalangin. Tugas utama halaman publik: bikin orang
paham tagihannya dan bayar, dengan nada yang ikut menekan pelan-pelan.

## Konsep

Buku tulis tempat utang dicatat pakai bolpoin. Halaman tagihan berubah watak mengikuti telatnya bayar
(santai, ramah, nyindir, tegas, dicek, lunas). Itu satu-satunya hal yang dibuat mencolok. Sisanya tenang.

## Token

| Nama | Hex | Peran |
| :--- | :--- | :--- |
| Kertas Buku | #EEF3F8 | latar |
| Garis Biru | #A9C4E8 | garis baris item |
| Margin Merah | #C42B33 | margin kiri, tinta saat tegas, coretan, error |
| Tinta Bolpoin | #1A2DB5 | teks utama dan tombol |
| Stabilo | #FFE94A | total akhir, satu hal terpenting per layar |
| Cap Lunas | #17805A | cap dan tinta saat lunas |

Tipografi: Gaegu (tulisan tangan: nama, nominal, anotasi) dan Atkinson Hyperlegible (label, error, teks baca).

## Layout

Satu kolom rata kiri, garis margin merah ganda sebagai tulang punggung. Item = baris bergaris, bukan kartu.
Daftar patungan = lembar miring tipis dengan bayangan keras satu warna (bukan bayangan lembut abu-abu).

## Review terhadap daftar dilarang (5.6)

- Palet: bukan krem + terracotta, bukan hitam + neon. Teks utama sengaja biru bolpoin, bukan near-black.
- Tidak ada grid kartu seragam: dashboard memakai lembar dengan kemiringan berbeda-beda.
- Tidak ada eyebrow KAPITAL, tidak ada `A · B · C`, tidak ada panah `→` di tombol.
- Huruf kapital hanya dipakai di cap (LUNAS, BELUM LUNAS), karena memang begitu bentuk cap.
- Gerak: tinta sapaan masuk sekali saat halaman terbuka; cap mendarat hanya sebagai jawaban aksi
  (Konfirmasi Sudah Bayar). `prefers-reduced-motion` mematikan keduanya.
- Dark mode tidak ada di v1.

## Perubahan hasil review

- Warna error memakai Margin Merah yang sama dengan mood tegas, supaya palet tidak bertambah.
- Tombol memakai radius tidak simetris + filter SVG (`#goyang`) alih-alih pill ber-shadow.
- Aksi sekunder dibuat `link-tulis` (garis bawah bergelombang), bukan tombol kedua, supaya satu layar
  hanya punya satu tombol utama.

## Belum diverifikasi visual

Kode ini ditulis tanpa bisa menjalankan browser. Efek filter SVG (goyang, bintik cap) dan keseimbangan
ukuran Gaegu di 360px perlu dicek langsung dengan Playwright MCP (screenshot 390px dan 1280px),
lalu catat penyesuaiannya di sini.

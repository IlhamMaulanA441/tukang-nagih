---
name: frontend-nyeleneh
description: Arahan visual "Buku Utang" untuk app Tukang Nagih. Baca sebelum menyentuh view Blade, CSS, atau komponen Livewire apa pun yang tampil ke pengguna.
---

# Frontend nyeleneh: "Buku Utang"

Project seru-seruan. Tampilan harus punya karakter, bukan template SaaS. Detail lengkap ada di
`PROJECT_SPEC.md` Section 5 dan `docs/DESIGN.md`. Ringkasnya:

- Konsep: buku tulis bergaris, tinta bolpoin biru, stabilo, cap. Margin merah di kiri.
- Token: Kertas `#EEF3F8`, Garis `#A9C4E8`, Margin `#C42B33`, Bolpoin `#1A2DB5`, Stabilo `#FFE94A`,
  Cap `#17805A`. Gaegu (tulisan tangan) + Atkinson Hyperlegible (baca). Semua lewat token di `resources/css/app.css`.
- Halaman tagihan berubah watak (`mood-santai|ramah|nyindir|tegas|dicek|lunas`). Jangan hitung mood di Blade.
- Item menu = baris buku, bukan kartu. Tombol = kotak digambar tangan, bukan pill ber-shadow.
- Dilarang: gradien ungu/indigo, glassmorphism, grid kartu seragam, krem + terracotta, hitam + neon,
  Inter/Roboto/Poppins, eyebrow KAPITAL, `A · B · C`, panah `→` di tombol, fade-up di tiap section,
  ikon-dalam-lingkaran, salam generik ("Welcome back", "Oops").
- Copy: lu/gue santai, tapi jelas dulu. Error bilang apa yang salah dan cara memperbaikinya.
- Wajib: mobile first, fokus keyboard terlihat, `prefers-reduced-motion`, kontras AA.
- Setelah membangun layar, screenshot 390px dan 1280px lewat Playwright MCP dan kritik hasilnya.

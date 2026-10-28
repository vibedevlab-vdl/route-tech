# MASTER PROMPT FINAL — ROUTETECH
## Professional Visual Equipment Routing, 2D Diagram & 3D Workspace

**Versi:** 1.0 — Final / terintegrasi  
**Desain UI/UX terpilih:** 01 — Modern Dark (RouteTech)  
**Jenis produk:** Aplikasi web interaktif, bukan landing page atau prototipe statis  
**Bahasa instruksi:** Indonesia  
**Nama produk sementara:** **RouteTech** (dapat diganti melalui konfigurasi tanpa mengubah sistem)

> **PENTING — REFERENSI VISUAL:** Gunakan gambar **`route_tech_dark_reference_crop.png`** yang saya unggah bersama prompt ini sebagai *single source of truth* untuk tampilan dashboard. Targetkan kemiripan visual setinggi mungkin pada komposisi, proporsi, warna, tipografi, spacing, ikon, kartu, efek cahaya, dan penempatan ilustrasi. Jangan sekadar terinspirasi secara umum: periksa setiap elemen gambar secara sistematis dan bandingkan dengan hasil implementasi. Gambar ini adalah **referensi dashboard**, sedangkan halaman lain harus mengikuti bahasa desain yang sama.

![Referensi dashboard RouteTech — Pilihan 01 Modern Dark](route_tech_dark_reference_crop.png)

---

# A. MISI PRODUK DAN BATASAN UTAMA

## A1. Tujuan utama

Bangun **RouteTech**, platform web profesional untuk **merancang, memvisualisasikan, menghubungkan, memeriksa, menyimpan, dan mendokumentasikan** susunan peralatan teknis beserta koneksi port dan kabel. Pengguna dapat memulai dari **ruangan, meja, kursi, perangkat utama, hingga dongle, adapter, converter, splitter, konektor dan kabel terkecil**. Pengalaman harus memadukan editor visual mirip aplikasi desain, node-based technical diagram, dan 3D room/equipment planner dalam satu proyek yang sama.

Platform diperuntukkan bagi orang awam maupun teknisi: livestreaming, soundman, AV, studio podcast, broadcasting, multicamera, audio profesional, workstation komputer, IT/networking, ruang meeting, auditorium, event, panggung, rumah ibadah, production control room, dan instalasi multimedia.

**Prinsip wajib:**

1. **Function-first, visual-accurate:** situs tidak boleh menjadi sekadar gambar 3D atau dashboard dummy. Semua fitur inti harus interaktif dan menyimpan data nyata.
2. **Satu sumber data proyek:** routing logis 2D dan layout fisik 3D membaca entitas perangkat dan koneksi yang sama, meskipun posisi graf 2D dan koordinat fisik 3D berbeda.
3. **Detail sampai level port:** perangkat kecil, kabel, adaptor, power, dan port merupakan entitas kelas satu dalam aplikasi, bukan dekorasi.
4. **Spesifikasi terpercaya:** jangan mengarang ukuran, port, standar USB/HDMI, kompatibilitas, daya, resolusi, atau dukungan protokol. Data tidak diketahui diberi label **Unknown/Perlu verifikasi**.
5. **Transparansi simulasi:** editor ini alat perencanaan, bukan klaim otomatis telah menguji perangkat fisik. Bedakan validasi berbasis data dari hasil uji nyata.
6. **Konsistensi visual:** dashboard referensi Pilihan 01 menentukan semua token visual dan pola antarmuka aplikasi.
7. **Skalabilitas:** rancang domain model, UI komponen, dan API agar perangkat/kategori baru dapat ditambahkan tanpa mengubah kode editor.

## A2. Output implementasi yang diminta

Buat aplikasi web yang dapat dijalankan, bukan hanya wireframe atau roadmap. Sertakan frontend, backend yang diperlukan, autentikasi, database persistent, asset storage, skema data, API yang terhubung, data awal yang dapat diedit, validasi, pengujian, dokumentasi instalasi, serta contoh proyek yang dapat dibuka dan diubah. Jika platform pembangunan memiliki batasan, **bangun MVP fungsional terbaik sekarang** dan dokumentasikan fitur lanjutan yang belum tersedia; **jangan menandai fitur belum ada sebagai sudah selesai**.

---

# B. PENGGUNA, ROLE, DAN USE CASE

## B1. Pengguna utama

- **Pemula/pengguna umum:** menyusun setup PC, kamera, livestream, podcast dan memahami apa yang harus disambungkan.
- **Operator livestream/broadcast:** membuat diagram kamera → switcher → capture → PC; jalur microphone → mixer → interface → streaming.
- **Sound engineer/soundman:** audio input/output, stagebox, amplifier, speaker aktif/pasif, monitor, jaringan audio, dan distribusi daya.
- **Teknisi AV/instalasi:** layout ruangan, penempatan perangkat, port mapping, cable schedule, dan dokumentasi pemasangan.
- **Teknisi jaringan/IT:** PC, docking, router, switch, access point, patch panel, PoE, dan koneksi data.
- **Tim produksi:** mempersiapkan BOM, material, template, revisi, dan serah-terima desain.

## B2. Role dan hak akses

- **Visitor/public:** melihat landing/pengenalan fitur dan, jika disediakan, contoh proyek publik dalam mode baca saja. Tidak dapat membaca proyek privat atau memodifikasi katalog global.
- **Registered user:** membuat/mengubah/menghapus proyek milik sendiri, mengelola perangkat custom dan aset pribadi, mengekspor dokumen, serta mengatur akun.
- **Project collaborator (opsional lanjutan):** akses berdasarkan undangan dengan permission viewer/editor.
- **Administrator:** mengelola katalog global, kategori, spesifikasi, port template, aset 2D/3D, user, template proyek, laporan upload, pengaturan website, dan audit log.

Autentikasi dapat menggunakan email/password atau passwordless dan Google OAuth jika dikonfigurasi. Pastikan proteksi data pengguna diterapkan **di backend**, bukan sekadar menyembunyikan tombol UI. Seluruh proses dasar dapat digunakan gratis sesuai keputusan produk saat ini; jangan menambahkan paywall secara sepihak.

---

# C. INFORMATION ARCHITECTURE / HALAMAN

Menu utama **harus dalam urutan sesuai gambar referensi**:

1. **Dashboard** — overview, CTA, feature cards, Popular Equipment, recent projects.
2. **Projects** — membuat, mencari, mengelompokkan, menduplikasi, membuka, dan menghapus proyek.
3. **Equipment Library** — perangkat besar, micro devices, kabel, adapter, converter, kategori, spesifikasi, custom entries.
4. **Routing Designer** — editor koneksi 2D interaktif berbasis port.
5. **3D Workspace** — editor posisi fisik perangkat dan ruangan.
6. **Bill of Materials** — equipment schedule, cable schedule, perhitungan kuantitas, kebutuhan instalasi.
7. **Export & Document** — PDF, PNG/SVG, CSV/XLSX, file proyek terstruktur.
8. **Settings** — tema, akun, profil, preferensi workspace, shortcut, bahasa jika didukung.

Halaman tambahan yang mengikuti UI seragam: **Project Detail/Setup Wizard**, **Equipment Detail**, **My Custom Devices**, **Templates**, **Import Project**, **Notifications**, **Help**, serta area terproteksi **Admin/CMS**.

---

# D. UI/UX — WAJIB AKURAT DENGAN PILIHAN 01 MODERN DARK

## D1. Aturan visual fidelity

Lihat gambar `route_tech_dark_reference_crop.png` sebelum membuat layout. Prioritaskan urutan: **(1) komposisi global, (2) ukuran/posisi, (3) warna dan pencahayaan, (4) tipografi, (5) aset, (6) detail mikro/interaksi**. Jangan mengganti konsep dengan light dashboard, sidebar putih, glassmorphism dominan, card terlalu membulat, garis neon berlebihan, atau ilustrasi kartun. Dashboard referensi adalah aplikasi berlatarkan midnight navy, sidebar fixed di kiri, search toolbar di atas, hero **“Design Your Perfect Setup”** dengan render studio di kanan, empat fitur warna gelap di bawahnya, kemudian **Popular Equipment** dengan enam produk sejajar.

**Catatan:** Referensi merupakan visual mockup; teks dan jumlah item bukan bukti data aktual. Klaim “1000+ devices” hanya ditampilkan bila jumlah perangkat katalog memang mencapai itu; jika belum, tampilkan “Browse equipment & accessories”.

## D2. Desain layout desktop dan proporsi

Target breakpoint utama: **1440×900** atau **1536×960**, lalu adaptasi proporsional; jangan mengunci CSS sehingga rusak di ukuran lain.

- App shell full-height dengan garis batas halus pada pinggir container bila sesuai gambar.
- **Fixed left sidebar**: ±230–260 px atau kira-kira 20–22% lebar pada referensi crop, disesuaikan lebar viewport.
- **Main area**: sisa lebar layar, fleksibel, dark canvas; padding horizontal sekitar **28–36 px** pada desktop.
- **Topbar**: tinggi ±68–78 px; pencarian panjang dari kiri area utama dan ikon tindakan di kanan.
- **Hero**: teks di kiri sekitar 42–47% dan ilustrasi studio di kanan sekitar 53–58%, secara visual tanpa pemisah kaku; tinggi sekitar **360–405 px** sesuai responsivitas.
- **Empat feature cards**: grid 4 kolom dengan gap ±18–22 px, ukuran dan tinggi sejajar.
- **Popular Equipment**: header section berisi judul kiri dan “View All →” kanan; satu row ±6 item pada desktop lebar.
- Seluruh elemen konten mengikuti grid tepi kiri/kanan yang sama dan memiliki whitespace terkendali.
- Pertahankan area gelap di kiri gambar hero agar heading mudah dibaca.

Sisi bawah layar boleh scroll: jangan mengecilkan elemen secara berlebihan hanya demi membuat seluruh dashboard muat dalam satu viewport.

## D3. Palet warna dan design tokens

HEX di bawah merupakan **target implementasi aproksimatif** berdasarkan karakter referensi; lakukan penyesuaian kecil setelah pembandingan screenshot.

| Token | HEX | Penggunaan |
|---|---|---|
| `--app-bg` | `#07101F` | seluruh background aplikasi |
| `--sidebar-bg` | `#0E1728` | sidebar permanen |
| `--content-bg` | `#081426` | main content dan canvas gelap |
| `--card-bg` | `#182840` | card, product tile |
| `--surface-elevated` | `#20324D` | input/overlay/hover |
| `--nav-active` | `#294D9A` | menu aktif berbentuk rounded filled card |
| `--primary` | `#4F46F5` | tombol primary |
| `--primary-hover` | `#6366F1` | hover tombol |
| `--accent-cyan` | `#22D3EE` | routing/data/aksen visual |
| `--accent-violet` | `#A855F7` | pencahayaan/gradient terkendali |
| `--text-primary` | `#F8FAFC` | judul/label utama |
| `--text-secondary` | `#A8B5CA` | deskripsi |
| `--text-muted` | `#7889A3` | metadata |
| `--border-subtle` | `#293950` | border halus |
| `--success` | `#34D399` | sambungan valid |
| `--warning` | `#FBBF24` | peringatan |
| `--error` | `#FB7185` | kesalahan |

Gunakan gradient **deep navy → indigo → violet** terutama di hero dan aksen brand, tidak pada seluruh panel. Shadow halus, radius sekitar **10–16 px** untuk card, **9–12 px** untuk tombol dan input, border 1 px bersaturasi rendah. Jaga keterbacaan dan target kontras WCAG AA untuk teks dan kontrol interaktif.

## D4. Typography

Gunakan **Inter** atau **Geist** sebagai sans-serif utama, plus font monospace untuk ID/port/kabel/koordinat jika relevan. Sistem ukuran adaptif:

- Hero H1: **42–52 px**, 700–800, line-height 1.05–1.15, sedikit negative letter-spacing.
- Page title: **26–32 px**, weight 700.
- Section title: **20–24 px**, weight 650–700.
- Feature card title: **16–18 px**, weight 600–700.
- Body: **14–16 px**, line-height 1.45–1.65.
- Sidebar: **13–15 px**, weight 500.
- Product name: **13–15 px**, weight 600.
- Metadata: **12–13 px**.

Gunakan `clamp()` agar heading hero tidak meledak pada layar kecil. Pertahankan heading tepat **dua baris** pada desktop ketika ruang memungkinkan: “Design Your” / “Perfect Setup”.

## D5. Sidebar—sangat dekat dengan referensi

- Background deep navy sedikit berbeda dari main content; garis batas tipis sisi kanan.
- Pojok kiri atas: ikon brand berbentuk segitiga/play-like routing mark dengan gradien **cyan/electric blue → violet**; teks **RouteTech** tebal putih, sejajar horizontal.
- Daftar navigasi memakai outline icon putih/abu dengan ukuran ±18–21 px, label 13–15 px, tinggi klik nyaman.
- **Dashboard active**: blok rounded penuh berwarna medium electric/navy blue (`--nav-active`), ikon dan teks putih; jangan hanya pakai garis vertikal.
- Item nonaktif transparan, hover naik kecerahannya secara halus.
- Antarmuka sidebar dapat collapse ke icon-only di desktop, tooltips muncul saat collapsed.
- Pada mobile, sidebar menjadi drawer yang accessible.

## D6. Topbar

- Pencarian horizontal panjang di kiri atas area utama dengan icon search, placeholder persis: **“Search equipment, cable, or category...”**
- Search field berupa rounded dark blue surface ±42–46 px tinggi, kontras lembut, fokus punya focus ring jelas.
- Kanan topbar: help/support icon, notification bell dengan badge merah bila ada notifikasi, dan avatar bulat blue-grey berinisial/foto pengguna.
- Pilihan global search mencakup perangkat, kabel, adapter, converter, proyek dan template; autosuggest, keyboard **Ctrl/Cmd+K**, shortcut ke item.
- Jangan menambah breadcrumbs atau kontrol terlalu banyak di header dashboard sehingga mengurangi kemiripan.

## D7. Hero—visual paling penting

**Konten teks wajib di hero:**

**H1:**

> Design Your  
> Perfect Setup

**Description:**

> Plan, route, and visualize all your AV, streaming, audio, and IT equipment in 2D or 3D.

**Dua tombol sejajar:**

- **“+ New Project”** sebagai button indigo/blue-purple dengan tulisan putih, height ±44–48 px.
- **“Browse Library”** sebagai secondary dark slate button dengan tulisan putih dan border halus, height identik.

**Hero 3D illustration:** tempatkan render realistis setup studio AV/livestream **melebur ke sebelah kanan hero**, bukan image card yang terpisah. Wajib mengusahakan komposisi berikut sesuai gambar:

- Meja kayu warna hangat yang melebar dari tengah ke kanan, perspektif three-quarter.
- Setup satu atau dua monitor besar berisi antarmuka video/streaming yang tidak meniru UI merek secara tidak sah.
- Keyboard, mouse, desktop tower dan beberapa perangkat kecil di meja.
- Kursi operator gelap di depan meja.
- Kamera/monitor kecil pada tripod di sisi kiri area studio.
- Dua lighting studio pada stand yang terlihat ke arah atas/kiri dan kanan.
- Speaker/monitor audio gelap di sisi kanan.
- Latar ruangan gelap; glow violet/pink di dinding kanan, cyan/blue di sekitar monitor; pencahayaan studio lembut dan bayangan realistis.
- Sisi kiri gambar secara natural gelap/gradient overlay sehingga teks tetap kontras.
- Tidak ada orang dan tidak ada tampilan website lain dalam gambar.

Gunakan satu gambar hero teroptimasi atau hasil render internal jika tersedia; jika model 3D berat, gambar statis hero adalah solusi yang diperbolehkan **hanya untuk hero**. Jangan mengubah hero menjadi scene WebGL mahal tanpa alasan. Semua perangkat 3D *yang dapat diedit* berada pada halaman 3D Workspace yang terpisah.

## D8. Empat feature cards

Urutan grid harus persis:

1. **2D Routing Diagram** — ikon schematic ungu/biru, latar dark indigo, deskripsi **“Create connection diagrams”**.
2. **3D Workspace** — ikon cube/physical layout cyan/tosca, latar dark teal, deskripsi **“Design physical layouts”**.
3. **Equipment Library** — ikon peralatan oranye/amber, latar muted dark warm slate, deskripsi **“Browse devices & accessories”** (atau jumlah riil bila terverifikasi).
4. **Bill of Materials** — ikon daftar merah/coral, latar dark slate, deskripsi **“Generate equipment lists”**.

- Semua card rounded **12–16 px**, padding **20–24 px**, shadow lembut, ikon kecil di kiri atas, title dan caption di bawahnya.
- Kontras antar-card ringan; jangan ganti menjadi empat kartu putih.
- Card clickable dengan keyboard support, hover border/brightness/elevation ±200 ms, menavigasi ke fitur yang berfungsi.

## D9. Popular Equipment

Section tepat di bawah feature cards. Header kiri **“Popular Equipment”**, link kanan **“View All →”**. Tampilan row pertama pada desktop terdiri dari kira-kira **6 product tiles** dengan gambar utama besar di card slate biru gelap dan nama/jenis di bawahnya.

Contoh item referensi (gunakan sebagai contoh, bukan klaim spek terverifikasi):

1. Sony A7 IV — Camera.
2. ATEM Mini Pro — Video Switcher.
3. HDMI Capture Card.
4. USB-C Hub — Adapter.
5. Shure SM7B — Microphone.
6. Yamaha MG10XU — Audio Mixer.

Prioritaskan gambar produk realistis, three-quarter angle, studio lighting, isolasi background yang bersih. Gambar punya rasio dan visual weight seimbang: perangkat kecil tetap tampak jelas; tidak boleh stretched atau cropped ekstrem. Card harus clickable untuk membuka detail perangkat. Nama dan status stok/ketersediaan **jangan dibuat palsu**. Gunakan aset berlisensi/berhak pakai; bila tidak tersedia, pakai ilustrasi generik yang jelas berlabel.

Di Equipment Library lengkap, tambahkan tab/kategori mikro seperti capture card USB, splitter, kabel, converter, USB hub, coupler, dll, tanpa memaksakan semuanya muncul di row pertama dashboard.

## D10. Konsistensi komponen dan animasi

- Komponen UI yang dipakai ulang: `AppShell`, `Sidebar`, `Topbar`, `GlobalSearch`, `HeroBanner`, `PrimaryButton`, `FeatureCard`, `EquipmentCard`, `DeviceInspector`, `ProjectCard`, `Modal`, `Toast`, `Tabs`, `Form`, `CanvasToolbar`.
- Hover button/sidebar: ±150–200 ms; card: ±200–250 ms; modal: ±180–250 ms; expand/collapse: ±200–300 ms.
- Gunakan subtle shadow, fokus jelas, status disabled, error, success, loading skeleton, tooltip, empty state, toast, dialog konfirmasi, dan autosave indicator.
- Patuhi `prefers-reduced-motion`; jangan membuat efek berkedip/animasi dekoratif terus-menerus.
- Gunakan spacing scale 4/8/12/16/20/24/32/40 px. Semua section mengikuti alignment tepi yang konsisten.

## D11. Responsivitas

- **Desktop ≥1280 px:** sidebar penuh, hero split, 4 feature cards per baris, hingga 6 equipment cards per baris.
- **Tablet 768–1279 px:** sidebar dapat collapse, 2 feature cards per baris, 3–4 equipment cards per baris; hero tetap seimbang.
- **Mobile <768 px:** sidebar drawer, hero stack tanpa teks tertutup gambar, tombol dapat stack, feature card 1–2 kolom, equipment tiles 2 kolom/horizontal scroll. Dashboard dan view-only proyek harus nyaman; fitur editing teknis kompleks boleh disederhanakan jika ada batasan viewport/performa, tampilkan penjelasan yang jujur.

## D12. Validasi kesamaan visual

Ambil screenshot dashboard hasil implementasi pada resolusi yang sebanding dengan gambar acuan. Bandingkan layout/warna/ukuran dan perbaiki hingga mendekati referensi. Fokus pada **bounding box sidebar, posisi search/topbar, ukuran H1, proporsi render studio, CTA, empat feature cards, dan enam product tiles**. Jangan mengklaim *pixel perfect* tanpa membandingkan screenshot dan mengukur selisih. Gunakan `object-fit` dan penempatan art-direction untuk hero dengan benar, jangan sekadar melepas image penuh lalu menutupi heading.

---

# E. DASHBOARD DAN ALUR PRODUK

## E1. Dashboard yang berfungsi

- **New Project** membuka wizard; user mengisi nama, kategori, template, ukuran ruangan jika perlu, satuan, dan memilih mode awal.
- **Browse Library** menuju katalog dengan filter aktif.
- Keempat feature cards membuka modul yang benar.
- **Popular Equipment** membuka detail, preview port, lalu dapat **Add to Project**.
- Dashboard menampilkan recent projects di section lanjutan jika tersedia, tanpa merusak kesamaan fold pertama.
- Notifikasi, avatar, dan pencarian benar-benar tersambung data/aplikasi.

## E2. Onboarding dan user journey

1. Pengguna membuka dashboard dan memahami empat fungsi utama.
2. Membuat proyek baru dari nol atau template (misalnya Studio Livestreaming, Podcast, Event Audio, PC Workstation, Meeting Room, Network Rack).
3. Menentukan ruang kerja dan satuan ukuran bila ingin menggunakan planner fisik.
4. Menambahkan perangkat utama dan perangkat mikro dari Equipment Library.
5. Meletakkan node di canvas 2D dan/atau benda di ruang 3D.
6. Memilih port dan menambah kabel/adapter yang menghubungkan peralatan.
7. Meninjau kompatibilitas, koneksi terbuka, jalur sinyal, dan kebutuhan daya.
8. Membuka inspector untuk menyunting spesifikasi atau mencatat informasi yang belum diketahui.
9. Mengakses BOM, cable list, dan dokumentasi.
10. Menyimpan otomatis dan mengekspor hasil atau membuka kembali proyek berikutnya.

---

# F. EQUIPMENT LIBRARY — PERANGKAT BESAR HINGGA TERKECIL

## F1. Katalog terstruktur dan dinamis

Semua item memiliki kategori/subkategori, tag, pencarian, filter, thumbnail 2D, gambar/asset 3D opsional, dimensi, spesifikasi, daftar port, protokol, manual/tautan sumber jika ada, revisi, dan status verifikasi. Administrator dapat menambah/mengubah katalog global; pengguna dapat memiliki perangkat kustom tanpa memodifikasi master global.

**Kategori utama:**

- **Computer & Workstation:** desktop PC, laptop, mini PC, server, monitor, keyboard, mouse, docking, external GPU, storage, rackmount PC, capture PCIe, monitor arm.
- **Camera & Video:** DSLR/mirrorless, camcorder, webcam, PTZ, CCTV terkait AV, tripod, camera monitor, video switcher, scaler, encoder, recorder, multiview, teleprompter, HDMI/SDI devices.
- **Audio & Sound:** mic dinamis/kondensor/wireless, mixer analog/digital, audio interface, DI box, amp, speaker aktif/pasif, subwoofer, headphone, stagebox, processor, equalizer, patchbay, intercom.
- **Networking:** router, switch, access point, patch panel, firewall, SFP, fiber media converter, PoE device, NAS, network rack, NDI-capable device jika terverifikasi.
- **Lighting & Power:** studio light, LED panel, DMX controller, lighting console, power distributor, UPS, PDU, surge protector, power adapter.
- **Furniture & Infrastructure:** meja, kursi, rack, podium, TV stand, mounting arm, camera stand, tripod, bracket, cable tray, room walls, stage, rack shelf.
- **Cables, Micro Devices & Accessories:** seluruh subkategori rinci pada F2–F5.

## F2. Micro capture card, video devices, splitter/switcher

Daftar awal minimal mencakup:

- HDMI to USB-A capture card, HDMI to USB-C capture card, USB 3.x capture device, UVC video dongle, dual-HDMI capture, PCIe capture card, SDI capture dongle.
- HDMI splitter 1×2/1×4/1×8, HDMI switch 2×1/3×1/4×1, HDMI matrix, HDMI audio extractor/embedder, EDID emulator, dummy plug, HDMI repeater, HDMI extender TX/RX.
- HDMI↔SDI converter **sesuai arah aktual**, SDI distribution amplifier, SDI/HDMI scaler, mini video encoder/decoder, fiber AV converter.
- USB video interface, UVC/UAC compatible device berdasarkan spesifikasi yang terverifikasi.

**Wajib membedakan fungsi:** splitter mendistribusikan satu input ke banyak output; switch memilih satu dari beberapa input; matrix memiliki routing NxM; converter mengubah format antarmuka/sinyal; adapter pasif tidak otomatis mengonversi protokol; capture card mengubah video input menjadi stream data yang dikenali host. Perbedaan ini harus tercermin dalam port graph dan validasi.

## F3. USB, adapter, dongle dan perangkat mikro lain

- USB 2.0/3.x hub, USB-C hub, powered USB hub, USB-C docking station, Thunderbolt/USB4 dock (jika spek valid), USB KVM, USB sharing switch, USB extender aktif, USB isolator.
- USB-A ↔ USB-C, USB-C ↔ HDMI, USB-C ↔ DisplayPort, USB ↔ Ethernet, USB ↔ serial, USB audio adapter, OTG adapter, USB-C PD adapter, card reader, SD/microSD, SSD enclosure.
- XLR splitter, Y-cable/adapter, audio isolator, XLR gender changer, 3.5 mm/6.35 mm adapter, RCA/TRS/TS adapter, mini audio interface, headphone amplifier, phantom power unit, small DI box.
- RJ45 coupler, Keystone, PoE injector/splitter/extender, mini switch, SFP transceiver, fiber coupler, power strip, IEC adapter, DC barrel splitter, USB-C charger/PD trigger (data terverifikasi), mini UPS.
- HDMI coupler, HDMI female-female adapter, camera dummy battery, camera power adapter, hot/cold shoe, quick-release, clamp, cable organizer, cable tie, hook-and-loop strap, patch panel accessories.

Tidak ada batas keras hanya daftar di atas: katalog harus extensible.

## F4. Kabel dan jenis konektor

Minimal mendukung pendaftaran dan inspeksi kabel:

- **Video:** HDMI (Standard/Mini/Micro sesuai terminologi konektor), DisplayPort/MiniDP, DVI, VGA, SDI/BNC.
- **USB/Data:** USB-A, USB-B, Mini USB, Micro USB, USB-C, dan koneksi campuran; bedakan *bentuk konektor* dari *versi/protokol/bandwidth dan dukungan power*.
- **Audio:** XLR (male/female), TRS/TS 6.35 mm, TRS/TRRS 3.5 mm sesuai wiring, RCA, SpeakON, TOSLINK, MIDI/DIN.
- **Network:** RJ45/Cat5e/Cat6/Cat6A/jenis lain yang tervalidasi, fiber optic dengan jenis ujung/transceiver sesuai data, patch cable.
- **Power:** IEC C13/C14, IEC C5/C6, DC barrel dengan polaritas dan spesifikasi, PowerCON sesuai tipe, kabel daya AC, kabel DC dan USB PD.
- **Other:** BNC adapter, serial/RS-232, control cabling, custom cable assembly.

Setiap `CableSpec` dan `CableInstance` harus menyimpan: nama/type, konektor end-A & end-B, jenis sinyal/protokol yang didukung, panjang nominal/manual, panjang estimasi fisik opsional, batas standar yang terverifikasi, arah jika relevan, rating daya/arus, shielding, identitas/warna/label, peran di proyek, port asal/tujuan, dan catatan.

Jangan mencampur **cable specification** dengan **cable instance**: satu jenis kabel dapat dipakai sebagai beberapa item fisik yang berbeda di satu proyek.

## F5. Detail perangkat dan inspector

Klik perangkat menampilkan inspector berisi:

- Nama item, icon/image, kategori, model/merek dan SKU (jika ada).
- Fungsi singkat dan deskripsi teknis.
- Dimensi **W×D×H**, berat, dan unit.
- Tegangan/daya yang diperlukan jika diketahui.
- Daftar port dan arah I/O, format sinyal/protokol, versi standar bila terverifikasi, kapasitas/limit.
- Posisi port pada model perangkat jika ada.
- Sumber referensi/manufaktur, status **Verified / User supplied / Unknown**.
- Koneksi aktif, daftar kabel, pemeriksaan peringatan.
- Tombol Add to Project, Edit (sesuai permission), Duplicate, Open Port View, Preview 2D/3D.

Jika detail tidak tersedia, biarkan kosong atau tandai `Unknown`; jangan menebak nilai untuk menyenangkan tampilan.

---

# G. 2D ROUTING DESIGNER — EDITOR INTERAKTIF UTAMA

## G1. Tampilan halaman dan layout

Warisi seluruh token Modern Dark dari dashboard. Layout utama:

- **Top editor toolbar:** nama proyek, status Saved/Saving/Error, undo/redo, select/move/connect tools, mode 2D/3D, zoom, fit, grid/snap, share jika ada, export.
- **Left asset sidebar:** search, tabs Main Equipment/Micro Devices/Cables/Adapters/Converters/Splitters & Switchers/Connectors/Furniture/Custom; draggable cards.
- **Center canvas:** dark navy infinite canvas dengan subtle dot-grid; nodes dapat digeser/seleksi/group; port handles kontekstual; connection lines sesuai kategori.
- **Right inspector:** equipment detail, port selection, connection inspector, compatibility dan fields editable.
- **Bottom utility panel:** connections, cable schedule, warnings, layers, signal tracing, logs teknis relevan.

Panel dapat di-resize, collapse, dipindah fokus dengan keyboard, dan memiliki empty states.

## G2. Interaksi wajib

- Drag-and-drop dari katalog ke canvas.
- Panning, zooming dengan mouse/trackpad, mini-map, fit-to-content, reset view, select/multi-select.
- Node move, snap-to-grid, group, align, distribute, duplicate, copy/paste, lock/unlock, hide/show.
- Port-based drag-connection: pengguna menarik dari port asal ke port tujuan; bukan dari tengah card secara generik.
- Connect mode dapat menawarkan pemilihan cable/adapter; mendukung **insert device into connection**.
- Kabel sebagai objek dengan ID: dapat di-select untuk inspector, label, edit, reroute, delete.
- Undo/redo untuk perubahan lokal dan data, autosave debounced, recover dari error.
- Context menu, shortcuts, port tooltip, label, notes, annotation, optional swimlane/zones.
- Connection lines menggunakan elbow/curved route sebagai mode visual; pergeseran node memperbarui jalur visual tanpa menghapus koneksi.
- Filter/highlight menurut sinyal: **Video / Audio / Data / Control / Power**; kemampuan menampilkan semua atau sebagian.
- Logical signal tracing sumber→tujuan, cari port belum terhubung, deteksi loop yang relevan sesuai tipe jaringan.

## G3. Port dan signal semantics

Perangkat memiliki port instance dengan `direction`, `connectorType`, `signalTypes`, `protocols`, `capabilities`, status, dan ownership. Cable/connection menghubungkan dua port yang valid; untuk perangkat aktif, signal path internal diwakili oleh rule/port mapping internal bila definisi tersedia. Jangan asumsikan semua input otomatis menuju seluruh output.

Kategorikan hasil pemeriksaan:

- **Valid (green):** data port/kabel/protokol cukup dan rules menyatakan kompatibel.
- **Warning (amber):** potensi masalah atau batas yang perlu diverifikasi.
- **Incompatible (red):** aturan terverifikasi menunjukkan konflik.
- **Unknown (grey):** informasi kurang; jangan melaporkan Valid.

Contoh: USB-C memiliki bentuk konektor yang sama tetapi tidak menjamin DisplayPort Alt Mode, video-out, USB4, maupun PD sesuai spesifikasi. HDMI↔USB tidak boleh dihubungkan sebagai kabel pasif jika aliran membutuhkan **capture/converter**. Kabel power memerlukan pemeriksaan tegangan/arus/polaritas dan tidak dapat divalidasi hanya karena connector fit. Port USB host/device dan power source/sink harus dibedakan bila datanya tersedia.

---

# H. 3D WORKSPACE — PHYSICAL EQUIPMENT & ROOM PLANNER

## H1. Tampilan dan interaksi

Buat editor 3D sebagai aplikasi tersendiri dalam shell yang sama: top toolbar, asset sidebar kiri, large center WebGL 3D viewport, inspector kanan, bottom mode/measurement controls.

- Buat ruangan: panjang, lebar, tinggi, unit mm/cm/m, lantai/dinding jika digunakan.
- Tambah meja, kursi, rak, TV stand, tripod, camera rig, lighting, PC/laptop, kamera, audio mixer, speaker, splitter, capture card USB dan perangkat mikro.
- Transform controls: select, move, rotate, scale terbatas sesuai kategori, snapping, axis constraint, undo/redo, lock.
- Camera controls: orbit, pan, zoom, top, front, left/right, isometric, perspective, focus on selected item.
- Ubah skala ukuran atau dimension override dan tandai apakah ukurannya asli atau estimasi.
- Drag objek antar posisi di meja/di rak/di lantai; atur parent hierarchy dan z-order fisik.
- Pilihan shading/quality (performance/quality); shadow realistis namun efisien.
- Sembunyikan objek/atap/dinding untuk melihat instalasi; highlight kabel tertentu.

## H2. Level tampilan

- **Room Level:** gambaran tata letak ruangan, meja, rack, lighting, panggung dan zona.
- **Equipment Level:** penempatan perangkat utama dan komponen kecil, ukuran/posisi/rotasi.
- **Port & Cable Level:** port dekat, konektor, dongle, jalur kabel, label koneksi, titik cabang, cable management.

Perangkat yang sangat kecil dapat memiliki selectable proxy/expanded detail view tanpa menipu skala fisik scene utama. Dalam mode schematic 2D, simbol boleh lebih besar dari ukuran nyata untuk keterbacaan.

## H3. Asset 2D/3D dan fallback

Idealnya perangkat memiliki: 2D icon, 2D technical schematic, isometric preview, 3D simplified model, dan realistic 3D model jika tersedia. Dukung upload PNG/WebP/SVG yang aman, model GLB/glTF (atau format kompatibel setelah validasi), thumbnail, asset metadata dan versioning. Gunakan model generik dengan silhouette serta ukuran placeholder bila asset nyata tidak tersedia. **Jangan menampilkan benda dengan model fisik pasti atau port placement pasti jika informasinya belum tersedia.**

## H4. Kabel 3D

- Tampilkan cable route sebagai visual path/polyline/spline yang melewati titik routing nyata bila pengguna memberi waypoint.
- Koneksi visual berawal/berakhir pada anchor port yang tersedia; jika anchor tidak diketahui, tampilkan sambungan perkiraan dan labeli sebagai perkiraan.
- Panjang kabel yang diperkirakan berdasarkan *rute fisik* dan waypoint + slack allowance opsional; bedakan dari jarak lurus perangkat.
- Pilihan cable tray, under-desk routing, rack pathway, bundled routes, visible/hidden cables.
- Simpan nama dan ID kabel sehingga klik pada kabel 3D membuka cable inspector yang sama dengan 2D.

## H5. Sinkronisasi 2D–3D

**Sumber kebenaran adalah satu Project graph:** `DeviceInstance`, `PortInstance`, `CableInstance`, `Connection`. Simpan posisi 2D dan 3D sebagai metadata terpisah: `nodePosition2D` vs `physicalTransform3D`. Menambahkan/menghapus device atau connection memengaruhi kedua representasi; memindahkan node 2D **tidak otomatis** mengubah penempatan fisik 3D. Penghapusan memiliki dialog konfirmasi jika memutus banyak koneksi. Status koneksi/BOM/inspector tersinkron dengan perubahan data proyek.

---

# I. CABLE MANAGEMENT, VALIDASI, DAN DOKUMENTASI

## I1. Cable Inspector

Klik kabel dari 2D/3D untuk melihat ID, label, tipe, rating/protokol, connector end-A/end-B, port/device sumber, port/device tujuan, panjang nominal/manual, estimasi rute bila tersedia, warna jalur, catatan, dan validation status. Semua bisa diedit berdasarkan permission.

## I2. Connection Matrix dan signal flow

Buat tabel interaktif: Device A, Port A, Cable ID/Type/Length, Device B, Port B, Signal/Protocol, Status, Notes. Sediakan filter berdasarkan kategori, area, status, serta ekspor.

Signal tracing menandai urutan secara logis, misalnya:

- Camera HDMI OUT → HDMI cable → Capture Card HDMI IN → Capture Card USB output → USB host PC → streaming software **(software endpoint hanya sebagai catatan/virtual endpoint yang diberi label)**.
- Camera A/B → HDMI inputs switcher → HDMI/USB output sesuai spesifikasi → capture/host.
- Microphone XLR → audio mixer input → mixer output/audio interface → komputer.
- Laptop HDMI → HDMI splitter input → output A/B → display A/B.
- Laptop USB-C → dock → Ethernet network adapter → switch → router.

Jangan otomatis mengklaim fungsi output atau jalur protokol pada perangkat tertentu tanpa data katalog.

## I3. Rule-based compatibility

Minimal cek connector mating, I/O direction, signal/protocol support, internal conversion requirement, USB host/device topology, daya/tegangan/arus/polaritas, dukungan resolusi/refresh rate atau bandwidth jika data ada, kategori kabel, kebutuhan power supply, dan batas panjang kabel standar yang tersedia. Mesin aturan harus dapat diperluas dan setiap pesan warning menyebut **alasan** dan **informasi mana yang belum diketahui**.

Contoh pemberitahuan: “Konektor USB-C cocok secara fisik, tetapi dukungan video Alt Mode laptop belum diketahui”; “Output HDMI kamera tidak dapat langsung diterima oleh port USB komputer tanpa capture/converter yang sesuai”; “Tegangan DC perangkat belum tersedia: periksa spesifikasi sebelum pemasangan”.

**Keselamatan:** fitur ini membantu perencanaan, bukan pengesahan keselamatan kelistrikan/rigging. Hindari instruksi yang menyatakan pengkabelan listrik bertegangan tinggi pasti aman; untuk desain listrik kompleks, cantumkan kebutuhan pemeriksaan profesional.

## I4. Bill of Materials (BOM)

BOM otomatis dari **device/cable/accessory instances** yang benar-benar terpakai dalam proyek; gunakan agregasi menurut tipe bila diperlukan. Kolom minimum: ID, item, brand/model, kategori, qty, unit, spesifikasi, lokasi, harga opsional dari input user, subtotal opsional, status verifikasi, catatan. Jangan mengarang harga atau merek.

Dokumen turunan: Equipment List, Cable Schedule, Port Mapping, Connection Matrix, Signal Flow Diagram, 2D Layout, 3D Scene Snapshot, Room Measurement Notes, Power Notes, Installation Notes, material estimate.

## I5. Export

- **PDF:** laporan proyek dengan cover, ringkasan, equipment list, cable list, port map, diagram, notes dan timestamp.
- **PNG/SVG:** diagram 2D untuk presentasi/dokumentasi.
- **PNG/JPG:** snapshot viewport 3D jika memungkinkan.
- **CSV/XLSX:** BOM, kabel, connection matrix.
- **JSON/project package:** struktur proyek dengan skema dan versi data untuk backup/import.

Ekspor harus menggunakan data aktual dan menghasilkan file valid, bukan sekadar tombol yang menampilkan toast palsu. Jika suatu format belum didukung di MVP, tampilkan sebagai unavailable/coming later secara jujur.

---

# J. PROJECTS, TEMPLATE, AUTOSAVE, HISTORY

- Project CRUD: create, open, rename, duplicate, archive/delete dengan konfirmasi, search, sort, filter kategori.
- Project metadata: id, owner, judul, kategori, deskripsi, createdAt/updatedAt, revision, satuan, ruangan/zones, diagram graph, posisi 2D, scene 3D, asset references, validation state, notes.
- **Autosave** dengan status Saving/Saved/Failed; local undo stack dan retry bila terjadi network error. Jangan kehilangan perubahan karena navigasi.
- Templates: Livestream Studio, Podcast 2 Mic, Multicamera Event, Church/Auditorium AV, Live Sound, Editing Workstation, Network Rack, Meeting Room; setiap template dapat diedit tanpa mengubah template asli.
- Import proyek harus memvalidasi skema, ID, dan referensi asset. Hindari menimpa proyek pengguna tanpa persetujuan.
- Version history/restoration adalah fitur lanjutan bila belum tersedia; arsitektur schema perlu memungkinkan revisi tersimpan.
- Opsional collaboration dengan invitation dan viewer/editor permissions pada fase selanjutnya.

---

# K. CMS/ADMIN DAN PENGELOLAAN KONTEN

Buat admin panel yang memiliki desain Modern Dark yang sama, tetapi jelas dibedakan oleh permission. **Tidak perlu menggunakan layout yang sama persis dengan homepage selama design tokens konsisten.**

Minimum modul admin:

1. **Dashboard statistik:** total pengguna, proyek, perangkat, kabel, asset, template, item perlu verifikasi, dan aktivitas yang diizinkan.
2. **Equipment Catalog CMS:** CRUD perangkat, kategori, subkategori, tag, brand/model, spesifikasi, port definitions, file foto/model 3D, status verifikasi.
3. **Micro Devices & Cables CMS:** jenis konektor, kabel, standar/protokol, adapter/converter, rules dan catatan teknis.
4. **Port Template Editor:** menambah port I/O, tipe, label, parameter teknis dan posisi anchor port pada asset yang sesuai.
5. **3D/2D Asset Manager:** upload, preview, replace, attribution, rights/license metadata, version, hide/unpublish, file limits.
6. **Project Template CMS:** membuat, publikasi, revisi dan arsip template awal.
7. **User Management:** cari/lihat status user, ubah role secara aman, suspend/restore sesuai kebijakan, tidak membaca proyek privat tanpa kewenangan yang sah.
8. **Site Content/Settings:** brand name/logo, hero copy, home section, featured equipment, default settings, bahasa dan instruksi bantuan.
9. **Quality Queue:** entri tidak lengkap, `Unknown`, laporan keliru, aturan kompatibilitas yang perlu review.
10. **Audit Log:** siapa mengubah apa/kapan, termasuk kategori dan spesifikasi perangkat global.

Admin harus mampu mengontrol isi katalog secara dinamis tanpa perlu memodifikasi source code untuk setiap perangkat baru. Terapkan schema validation, RBAC, confirmation untuk aksi berisiko, safe file upload, pagination, dan audit log.

---

# L. MODEL DATA DAN ARSITEKTUR TEKNIS

## L1. Entitas domain minimum

Rancang skema yang menampung setidaknya:

- `User`, `Session`, `Role`, `ProjectAccess`.
- `Project`, `ProjectRevision`, `ProjectSettings`, `Room`, `Zone`, `PhysicalSurface`.
- `EquipmentCategory`, `DeviceDefinition`, `DeviceAsset`, `DeviceInstance`.
- `PortDefinition`, `PortInstance`, `PortCapability`, `InternalPortRoute` (jika ada).
- `ConnectorType`, `ProtocolDefinition`, `CableSpec`, `CableInstance`.
- `Connection`, `SignalRoute`, `CompatibilityRule`, `ValidationResult`.
- `NodeLayout2D`, `PhysicalTransform3D`, `PortAnchor3D`, `CableWaypoint3D`.
- `ProjectTemplate`, `ExportJob/ExportRecord`, `CustomComponent`, `AdminAuditLog`.

**Pemisahan penting:** katalog adalah **definition**; objek yang ditambahkan ke proyek adalah **instance** sehingga satu tipe microphone dapat memiliki 8 instance dengan label dan posisi berbeda. Port **definition** menjadi port **instance** per perangkat di dalam proyek. Kabel adalah benda fisik dengan end-to-end assignment. Buat stable IDs; jangan mengidentifikasi node hanya dari nama atau posisi di canvas.

## L2. Stack yang direkomendasikan

Gunakan pilihan stack modern yang kompatibel, misalnya:

- **Next.js + React + TypeScript** untuk frontend/app routing.
- **Tailwind CSS** + komponen accessible (Radix/shadcn/ui atau setara) + CSS tokens.
- **React Flow / XYFlow** atau graph editor matang untuk 2D routing.
- **Three.js + React Three Fiber + Drei** atau solusi setara untuk 3D workspace.
- **Zustand** atau state-management pilihan yang mendukung undo/redo dan state editor.
- **Node.js backend** via Next route handlers atau service modular sesuai kebutuhan.
- **PostgreSQL** + ORM seperti Prisma/Drizzle untuk persistence.
- **Auth.js/NextAuth atau provider tepercaya** untuk email/Google login.
- **Object storage S3-compatible** untuk thumbnails, 3D model, dan exports.
- **Zod/server validation** atau setara untuk request dan import.

Library dapat disesuaikan dengan environment, tetapi hindari terlalu banyak dependency yang redundan. Type safety harus melintasi UI, API dan domain. Jangan memaksakan WebGL untuk seluruh aplikasi; gunakan hanya pada viewport 3D.

## L3. Kinerja dan ketahanan

- Lazy loading editor/3D assets, compress model/texture, optimize image dimensions, instancing bila perlu.
- Virtualize atau paging daftar katalog besar; caching search.
- Graph updates efisien, tidak re-render semua node untuk setiap perubahan kecil.
- Debounced autosave dan optimistic UI dengan rollback/error handling.
- Loading/error/empty/offline states yang jelas; tidak membiarkan data hilang diam-diam.
- Database indexes untuk project owner, category, query dan connection lookups.
- File upload size/type checking; SVG sanitization; model validation; akses object storage aman.
- Tes viewport desktop utama dan uji beban proyek dengan puluhan perangkat, banyak kabel dan asset kecil.

## L4. Keamanan dan aksesibilitas

- Backend authorization di setiap route, object ownership, RBAC server-side.
- HTTPS, session handling aman, rate limiting login/search/import sesuai kebutuhan.
- SQL injection/XSS/CSRF protections sesuai arsitektur.
- Jangan mengekspos secret API, credential atau internal storage links.
- Patuhi semantics, accessible names, tab/focus order, keyboard operation untuk UI utama, kontras WCAG AA.
- Gunakan tooltip bukan satu-satunya cara memahami status; status koneksi juga tampil melalui label/ikon, bukan warna saja.

---

# M. WORKING DEMOS / PROYEK CONTOH

Seed data harus memungkinkan proyek contoh **benar-benar dapat dibuka, diedit, dan diekspor**, bukan static screenshot.

### Demo 1 — USB Capture Livestream

Camera HDMI OUT → HDMI cable → HDMI-IN USB Capture Card → output USB pada capture card (built-in plug atau kabel tergantung model) → host PC USB port. Tambahkan streaming software hanya sebagai aplikasi/virtual endpoint jika dimodelkan secara eksplisit. Sediakan inspector HDMI cable, capture card, port types, serta catatan kebutuhan UVC/USB bandwidth jika didukung data.

### Demo 2 — Dual Monitor via HDMI Splitter

Laptop HDMI OUT → HDMI cable → 1×2 HDMI splitter HDMI IN → HDMI cable A/B → Monitor A/B. Tampilkan power input splitter jika model memerlukannya. Catatan: mirroring/distribution bukan multi-display independent extended desktop kecuali perangkat dan teknologi mendukung.

### Demo 3 — Podcast Audio

Microphone XLR → XLR cable → audio mixer input → USB audio interface/output sesuai spesifikasi → computer; headphone monitoring melalui jalur yang valid. Sertakan stand, meja, dua mic dan cable labels pada 3D scene.

### Demo 4 — Hybrid AV Studio

2 kamera, video switcher, USB/HDMI capture, audio mixer, mic, PC, lighting, dua monitor, speaker, USB hub, meja, tripod, dan kabel. Tampilkan 2D graph dan 3D room scene sinkron.

### Demo 5 — Network & PoE

Computer/dock → Ethernet switch → router; IP camera/AP melalui PoE switch/injector bila spek sesuai. Hindari simulasi performa jaringan atau klaim konsumsi daya yang tidak disertai data.

---

# N. PRIORITAS PENGEMBANGAN — URUTAN KERJA WAJIB

**Fase 1 — Functional foundation:** Setup proyek dan arsitektur, dashboard Modern Dark setia referensi, autentikasi, Project CRUD, database, equipment library, basic admin CRUD, upload thumbnail.

**Fase 2 — 2D routing end-to-end:** node editor, port I/O, kabel/adapter/komponen mikro, inspectors, connection validation basic, undo/redo, autosave, import/export JSON, satu demo lengkap.

**Fase 3 — Physical 3D:** room planner, asset library generik + GLB, object placement, transforms, camera controls, sync instance graph, 3D labels dan basic cable paths.

**Fase 4 — Documentation:** BOM, cable list, port mapping, signal trace, PDF/PNG/SVG/CSV/XLSX export, template projects.

**Fase 5 — Pro features:** advanced rules, more realistic device models, cable tray/route estimation, revision comparison, collaboration, advanced simulations bila didukung data dan model perhitungan yang valid.

Walau pengembangan bertahap, setiap fase harus punya alur lengkap yang dapat diuji. Hindari implementasi banyak halaman setengah jadi. Jangan menyerahkan hanya hero+sidebar kemudian mengklaim seluruh aplikasi selesai.

---

# O. ACCEPTANCE CRITERIA — DEFINITION OF DONE

Pekerjaan inti dianggap siap bila seluruh item berikut terbukti melalui uji manual atau otomatis:

### UI fidelity dan navigasi

- [ ] Dashboard pada desktop sangat mendekati gambar referensi: sidebar, logo, active Dashboard, search bar, icon kanan, hero split, CTA, empat feature cards, Popular Equipment enam item.
- [ ] Warna dan typography konsisten pada dashboard, library, projects, routing editor, 3D editor, admin.
- [ ] Desain desktop/tabel/mobile tidak overflow dan elemen tetap bisa diakses.
- [ ] Semua CTA, sidebar links, search, avatar, kartu fitur, product cards melakukan aksi nyata.

### Data, katalog, dan keamanan

- [ ] User bisa login, membuat proyek, logout, kemudian login lagi dan menemukan proyek yang disimpan.
- [ ] User A tidak dapat membuka/mengubah proyek privat user B melalui request langsung.
- [ ] Admin bisa membuat kategori/perangkat, mendefinisikan port, mengganti asset, kemudian perangkat tersebut muncul di katalog.
- [ ] Perangkat kecil (USB capture, HDMI splitter, USB hub, adapter, USB cable) dapat ditambah sebagai objek dengan port.
- [ ] Tidak ada spesifikasi tidak diketahui yang otomatis ditampilkan sebagai fakta.

### Routing 2D dan 3D

- [ ] Device dapat di-drag ke canvas, dipindah, dipilih, diduplikasi, dan dihapus dengan keadaan koneksi yang konsisten.
- [ ] Pengguna bisa memilih port sumber dan tujuan, menambahkan kabel instance, dan mengubah kabel lewat inspector.
- [ ] Kamera → capture card → PC dapat direpresentasikan dengan benar.
- [ ] Sambungan yang jelas salah menunjukkan alasan ketidakcocokan, dan data yang tak lengkap ditandai Unknown.
- [ ] Proyek dapat dibuka di 3D Workspace dengan instance perangkat yang sama.
- [ ] Memindah node 2D tidak mengubah koordinat fisik 3D; perubahan device/koneksi disinkronkan.
- [ ] Scene 3D mendukung move/rotate/zoom/orbit dan penyimpanan posisi.
- [ ] Kabel bisa ditelusuri lewat 2D graph atau inspector, dan 3D path muncul bila anchor/path tersedia.

### BOM, ekspor, dan kualitas

- [ ] BOM menghitung daftar dan jumlah perangkat/kabel yang sesungguhnya dipakai.
- [ ] Menghapus satu kabel memperbarui connection matrix dan BOM setelah update data.
- [ ] Autosave menunjukkan status benar dan data tidak hilang setelah reload.
- [ ] Export menghasilkan file yang dapat dibuka dan sesuai data proyek.
- [ ] Console bebas error yang memblokir use case utama; test kritis berjalan.
- [ ] Dokumentasi setup, skema database, environment variables, dan cara menjalankan aplikasi disertakan.

---

# P. INSTRUKSI AKHIR UNTUK AI WEBSITE BUILDER / CODING AGENT

**Laksanakan pembangunan produk, bukan hanya menjelaskan rencana.** Gunakan prompt ini sebagai master specification untuk seluruh sistem. Jangan menghapus fitur dari bagian A–O tanpa alasan teknis yang dijelaskan. Bangun kode modular dengan reusable components, database persistent, integrasi editor, validasi, dan cara menjalankan lokal/deploy.

Sebelum mengakhiri pekerjaan:

1. Buka file gambar referensi dan periksa ulang visual dashboard.
2. Bandingkan screenshot hasil dengan acuan pada viewport serupa; koreksi komposisi besar lebih dulu.
3. Uji perjalanan pengguna mulai daftar/login → project → drag perangkat → hubungkan capture card/kabel → editor 3D → autosave → BOM → export.
4. Verifikasi tombol dan menu bukan placeholder yang menyesatkan.
5. Periksa akses/keamanan role user dan admin.
6. Tunjukkan aplikasi yang berjalan, ringkas modul selesai, batasan riil, hasil test, dan langkah berikutnya yang relevan.

**Hasil yang ditargetkan:** website **RouteTech** dengan dashboard **Pilihan 01 Modern Dark** yang sangat mendekati referensi visual, disertai **2D Routing Designer + 3D Workspace terintegrasi**, katalog **main equipment dan micro equipment lengkap**, port-level cable routing, compatibility status yang bisa dijelaskan, Bill of Materials otomatis, project management, export dokumentasi, serta CMS/admin dinamis yang bekerja nyata.

**Jangan mengganti UI yang sudah dipilih. Jangan mengorbankan fungsionalitas demi screenshot. Jangan mengklaim fitur selesai kalau belum bisa digunakan.**

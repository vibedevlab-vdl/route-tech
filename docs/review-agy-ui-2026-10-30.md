# Agy CLI integration review (read only)

Berikut adalah hasil review teknis **READ ONLY** atas integrasi CSS (`pages-polish.css`, `design-system.css`, `refinements.css`, `editors.css`) dan skrip panel/editor (`workspace-panels.js`, `editor2d.js`, `workspace.js`, `pages.js`). Ditemukan 6 temuan konkret berbasis kode, diurutkan dari risiko tertinggi:

---

### 1. [RISIKO TINGGI] Presedensi Operator Logika di `editor2d.js` Memblokir Penekanan Tombol via Tombol Enter pada Seluruh Root Editor
* **Lokasi Kode:** [`assets/js/editor2d.js#L327-L333`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/js/editor2d.js#L327-L333)
* **Potongan Kode:**
  ```javascript
  if (event.key === 'Enter' || event.code === 'Space' && event.target.closest('.rt-port,.rt-device-select,.rt-cable')) {
    event.preventDefault();
    const port = event.target.closest('[data-port]'), node = event.target.closest('[data-node]'), cable = event.target.closest('.rt-cable[data-cable]');
    if (port) { ... }
    else if (node) setSelection({ type: 'device', id: node.dataset.node });
    else if (cable) setSelection({ type: 'cable', id: cable.dataset.cable });
  }
  ```
* **Mekanisme Kegagalan:**
  Operator logika `&&` memiliki presedensi lebih tinggi daripada `||`. Ekspresi di atas dievaluasi oleh JavaScript runtime sebagai:
  `(event.key === 'Enter') || (event.code === 'Space' && event.target.closest(...))`
* **Dampak:**
  Jika pengguna menavigasikan fokus keyboard (Tab) ke tombol kontrol editor di dalam `root`—misalnya tombol zoom in/out/fit/snap pada `.rt-canvas-controls button` atau tombol filter sinyal `.rt-legend-btn`—lalu menekan tombol `Enter`, kondisi `event.key === 'Enter'` bernilai `true` dan langsung memanggil `event.preventDefault()`. Karena `port`, `node`, dan `cable` bernilai `null`, aktivasi default tombol oleh browser dibatalkan sepenuhnya. Tombol-tombol kontrol kanvas menjadi tidak merespons tombol `Enter`.

---

### 2. [RISIKO TINGGI] Konflik Scope `@media print`: Seluruh Halaman Dokumen/BOM Tercetak Kosong Akibat `display: none !important` Global di `refinements.css` & `editors.css`
* **Lokasi Kode:**
  * [`assets/css/refinements.css#L267`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/refinements.css#L267)
  * [`assets/css/editors.css#L120`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/editors.css#L120)
  * [`assets/css/pages-polish.css#L1780-L1827`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/pages-polish.css#L1780-L1827)
* **Potongan Kode:**
  * `refinements.css`:
    ```css
    @media print {
      body>.sidebar,body>.app-body,body>.skip-link,body>.sidebar-scrim,.toast-stack{display:none!important}
      dialog.modal[open]{display:block!important; ...}
    }
    ```
  * `editors.css`:
    ```css
    @media print {
      body * { visibility: hidden !important; }
      .modal, .modal * { visibility: visible !important; }
    }
    ```
* **Mekanisme Kegagalan:**
  Pada [`index.php#L35`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/index.php#L35), seluruh konten halaman reguler (termasuk `<main>` di `views/bom.php`, `views/exports.php`, dsb.) dibungkus di dalam `<div class="app-body">`. `refinements.css` secara mutlak menyembunyikan kontainer induk `body > .app-body` dengan `display: none !important` dengan asumsi cetak hanya berlaku untuk modal quotation/label.
* **Dampak:**
  Gaya cetak tabel BOM yang didefinisikan pada `pages-polish.css` (`body[data-page="bom"] .document-panel, table, th, td`) menjadi dead code. Jika pengguna menekan shortcut print browser (`Cmd/Ctrl + P`) langsung dari halaman Bill of Materials, browser merender halaman kosong (blank page).

---

### 3. [RISIKO TINGGI] `workspace-panels.js` Menyembunyikan Kanvas Saat Seleksi Node Aktif di Viewport Mobile/Tablet (≤1000px)
* **Lokasi Kode:**
  * [`assets/js/workspace-panels.js#L7-L20`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/js/workspace-panels.js#L7-L20)
  * [`assets/js/workspace.js#L39, L42, L193`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/js/workspace.js#L39)
* **Potongan Kode:**
  * `workspace.js`:
    ```javascript
    function setSelected(selection){selected=selection;editor?.select?.(selection);renderInspector();if(selection)panels.show('inspector',{scroll:true});}
    function addDevice(id){ ... setSelected({type:'device',id:device.id}); ... }
    ```
  * `workspace-panels.js`:
    ```javascript
    for(const [key,panel] of Object.entries(panels)){
      const hide=compact.matches&&key!==active;
      panel.hidden=hide;
    }
    ```
* **Mekanisme Kegagalan:**
  Pada viewport `max-width: 1000px`, hanya 1 panel yang diperbolehkan tampil (`hide = compact.matches && key !== active`). Saat pengguna berada di panel Equipment dan mengetuk salah satu perangkat (`addDevice`), fungsi `setSelected` langsung dipanggil dan memicu `panels.show('inspector', {scroll: true})`.
* **Dampak:**
  1. Kanvas (`#canvas-panel`) seketika diberi atribut `hidden=true` (menjadi `display: none !important`), sehingga pengguna tidak dapat melihat di mana perangkat baru diletakkan atau bentuk diagramnya tanpa harus mengetuk tab "Canvas" secara manual.
  2. Jika event `rt:catalog` terpicu, `onSelect` mengikat langsung ke `setSelected`, sehingga setiap ketukan pada node kanvas mobile seketika menghilangkan kanvas dan melempar pengguna ke Inspector.
  3. Saat perangkat dihapus dari Inspector (`selected = null`), state `active` tetap tertahan di `'inspector'` dan menampilkan state kosong, tanpa mengembalikan tampilan ke kanvas.

---

### 4. [RISIKO MENENGAH-TINGGI] Viewport 320px/390px: Overflow Horizontal pada Topbar & Penjepitan Input Pencarian Menjadi <20px
* **Lokasi Kode:**
  * [`assets/css/design-system.css#L72, L251-L255`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/design-system.css#L72)
  * [`assets/css/refinements.css#L220`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/refinements.css#L220)
  * [`index.php#L17-L34`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/index.php#L17-L34)
* **Mekanisme Kegagalan:**
  1. Pada viewport lebar 320px: padding `.topbar` (24px) + tombol menu hamburger (40px) + gap header (16px) + kontainer `.top-actions` (Help 40px + Bell 40px + Divider 5px + Avatar 40px + gap 18px = 143px) mengonsumsi ruang tetap sebesar 223px.
  2. Ruang horizontal yang tersisa untuk `.global-search` hanya sekitar 97px. Di dalam search box, ikon search (18px), padding (20px), dan shortcut `<kbd id="search-shortcut">⌘ K</kbd>` (~32px) tidak disembunyikan pada layar sempit, menyisakan lebar field teks input kurang dari 20px dan memotong placeholder teks secara kasar.
  3. Ketika dialog pencarian terbuka, deklarasi `.search-results { min-width: 320px; }` di `refinements.css:220` meluap keluar dari batas kanan viewport sebesar ~50–80px karena posisi offset `.global-search`, memicu layout shift dan scrollbar horizontal pada window.

---

### 5. [RISIKO MENENGAH] Konflik Spesifisitas & Dualitas Token antara `pages-polish.css` dan `design-system.css`
* **Lokasi Kode:**
  * [`index.php#L10`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/index.php#L10)
  * [`assets/css/pages-polish.css#L248-L250, L261-L266`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/pages-polish.css#L248-L250)
  * [`assets/css/design-system.css#L10-L15, L25-L28`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/design-system.css#L10-L15)
* **Mekanisme Kegagalan:**
  `design-system.css` dimuat **setelah** `pages-polish.css`. Namun, `pages-polish.css` menggunakan selektor berspesifisitas tinggi `:is(body[data-page="..."]) .button` (spesifisitas `0, 2, 1`), sedangkan `design-system.css` menggunakan selektor kelas standar `.button` (spesifisitas `0, 1, 0`).
* **Dampak:**
  * Terjadi fragmentasi UI antara 7 halaman scoped (`projects`, `library`, `bom`, `exports`, `settings`, `admin`, `help`) versus 3 halaman un-scoped (`dashboard`, `routing`, `workspace`).
  * Kontrol pada 7 halaman menggunakan tinggi 42px, `border-radius: 8px`, dan fokus outline cyan (`#22D3EE`). Sebaliknya, pada Dashboard dan Editor kanvas, tombol menggunakan tinggi 44px, `border-radius: 10px`, dan fokus outline indigo (`#A5B4FC`).
  * Modal global (`#app-dialog.modal`) yang berada di level root `body` mewarisi radius tombol dan warna fokus yang berbeda-beda bergantung pada halaman asal tempat dialog dibuka.

---

### 6. [RISIKO MENENGAH-RENDAH] Viewport 320px/390px: `.field-row.triple` Memaksa Grid 3-Kolom pada Layar Sempit di Panel Inspector
* **Lokasi Kode:**
  * [`assets/css/design-system.css#L329, L331`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/css/design-system.css#L329)
  * [`assets/js/workspace.js#L49, L61`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/assets/js/workspace.js#L49)
* **Potongan Kode:**
  * `design-system.css`:
    ```css
    @media (max-width:600px) {
      .field-row.triple { grid-template-columns:repeat(3,minmax(0,1fr)); }
      .field :is(input,select,textarea),.inspector-content .field :is(input,select,textarea) { font-size:16px; }
    }
    ```
* **Mekanisme Kegagalan:**
  Pada breakpoint mobile (≤600px), deklarasi `.modal .field-row:not(.triple)` di-collapse menjadi 1 kolom, namun `.field-row.triple` (yang digunakan untuk koordinat `X, Y, Z` dan dimensi room `Width, Depth, Height`) dipaksa tetap `repeat(3, minmax(0, 1fr))`. Bersamaan dengan itu, baris 331 membesarkan ukuran font input menjadi `16px` (untuk mencegah iOS auto-zoom).
* **Dampak:**
  Pada layar 320px–390px, setelah dikurangi padding panel Inspector (14px kiri & kanan) dan grid gap, lebar efektif tiap kolom input angka hanya ~75–88px. Angka floating-point bertanda negatif (misalnya `-12.50` m) terpotong secara visual di dalam field input atau memicu overflow internal.

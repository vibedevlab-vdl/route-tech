<section class="hero" aria-labelledby="hero-title"><div class="hero-glow"></div><img class="hero-art" src="assets/images/studio-hero.png" alt="A realistically rendered livestream studio with cameras, lighting, monitors and an equipment desk" fetchpriority="high"><div class="hero-copy"><span class="eyebrow"><span></span>PLAN. CONNECT. CREATE.</span><h1 id="hero-title">Design Your<br>Perfect Setup</h1><p>Plan, route, and visualize all your AV, streaming,<br class="desktop-break"> audio, and IT equipment in 2D or 3D.</p><div class="hero-buttons"><button class="button primary large" data-action="new-project"><?= icon('plus') ?>New Project</button><a href="?page=library" class="button secondary large">Browse Library</a></div></div></section>
<section class="feature-grid" aria-label="Workspace tools"><?php $features=[['routing','route','violet','2D Routing Diagram','Create connection diagrams'],['workspace','box','teal','3D Workspace','Design physical layouts'],['library','library','amber','Equipment Library','Browse devices & accessories'],['bom','list','coral','Bill of Materials','Generate equipment lists']]; foreach($features as [$target,$symbol,$tone,$title,$description]): ?><a href="?page=<?= $target ?>" class="feature-card <?= $tone ?>"><span class="feature-icon"><?= icon($symbol) ?></span><h2><?= h($title) ?></h2><p><?= h($description) ?></p><?= icon('arrow','feature-arrow') ?></a><?php endforeach; ?></section>

<section class="dashboard-section" id="guide-section" aria-labelledby="guide-heading">
  <div class="section-heading">
    <div>
      <span class="eyebrow small">PANDUAN PENGGUNAAN DASAR</span>
      <h2 id="guide-heading">Cara Menggunakan RouteTech</h2>
    </div>
    <a class="text-link" href="?page=help">Pusat Bantuan <?= icon('arrow') ?></a>
  </div>
  <p class="section-desc" style="max-width:760px;margin-bottom:12px;color:var(--text-secondary);font-size:13px;line-height:1.6;">
    Platform RouteTech dirancang untuk sound engineer, broadcast director, teknisi sistem AV, dan konsultan IT dalam merencanakan alur kabel dan tata ruang studio secara presisi dari konsep awal hingga siap instalasi.
  </p>
  <div class="guide-steps-grid">
    <div class="guide-step-card">
      <div class="guide-step-top">
        <span class="guide-step-badge">1</span>
        <span class="guide-step-icon"><?= icon('folder') ?></span>
      </div>
      <h3>Mulai Proyek Baru</h3>
      <p>Buat kanvas proyek kosong atau pilih dari 5 template studio siap pakai (Broadcast Livestream, Podcast 4-Host, House of Worship, Conference Room, Enterprise Rack).</p>
    </div>
    <div class="guide-step-card">
      <div class="guide-step-top">
        <span class="guide-step-badge">2</span>
        <span class="guide-step-icon"><?= icon('route') ?></span>
      </div>
      <h3>Rancang Skematik 2D</h3>
      <p>Tarik perangkat dari pustaka 68 model komersial nyata. Hubungkan port I/O dengan kabel berkode sinyal Video, Audio, Data, Power, atau Multicore Snake Trunk.</p>
    </div>
    <div class="guide-step-card">
      <div class="guide-step-top">
        <span class="guide-step-badge">3</span>
        <span class="guide-step-icon"><?= icon('box') ?></span>
      </div>
      <h3>Tata Ruang Fisik 3D</h3>
      <p>Atur posisi kamera, meja studio, monitor, dan rak dalam ruang 3D metrik. Panjang tarikan kabel fisik dihitung otomatis dengan faktor toleransi slack 15%.</p>
    </div>
    <div class="guide-step-card">
      <div class="guide-step-top">
        <span class="guide-step-badge">4</span>
        <span class="guide-step-icon"><?= icon('zap') ?></span>
      </div>
      <h3>Simulasi Sinyal & AI</h3>
      <p>Aktifkan simulasi aliran pulsa sinyal dan uji toleransi kabel putus (failover). Jalankan AI Studio Assistant untuk audit daya, phantom power (+48V), dan sinyal HDMI.</p>
    </div>
    <div class="guide-step-card">
      <div class="guide-step-top">
        <span class="guide-step-badge">5</span>
        <span class="guide-step-icon"><?= icon('export') ?></span>
      </div>
      <h3>RAB, Label & Ekspor CAD</h3>
      <p>Susun elevasi rak 19" (Watt & BTU), cetak label barcode/QR kabel industri, checksheet flight case, dan ekspor CAD DXF, PDF, Excel BOM, serta Proposal RAB resmi.</p>
    </div>
  </div>
</section>

<section class="dashboard-section"><div class="section-heading"><h2>Popular Equipment</h2><a class="text-link" href="?page=library">View All <?= icon('arrow') ?></a></div><div id="popular-equipment" class="equipment-grid popular-grid" aria-live="polite"><?php for($i=0;$i<8;$i++): ?><div class="skeleton product-skeleton"></div><?php endfor; ?></div><p class="section-footnote">Generic planning models · Verify specifications against your actual equipment.</p></section>
<section class="dashboard-section recent-section"><div class="section-heading"><div><span class="eyebrow small">PICK UP WHERE YOU LEFT OFF</span><h2>Recent Projects</h2></div><a class="text-link" href="?page=projects">All Projects <?= icon('arrow') ?></a></div><div id="recent-projects" class="project-grid"></div></section>

<section class="dashboard-section about-section" id="about-section" aria-labelledby="about-heading">
  <div class="section-heading">
    <div>
      <span class="eyebrow small">TENTANG & PENGEMBANG RESMI</span>
      <h2 id="about-heading">Tentang RouteTech & Vibe Dev Lab</h2>
    </div>
  </div>
  <div class="about-dev-grid">
    <div class="about-card">
      <span class="eyebrow small" style="color:var(--accent-cyan)">TUJUAN & KEUNGGULAN PLATFORM</span>
      <h3>Standar Baru Perancangan Studio & Rekayasa AV</h3>
      <p>
        RouteTech dibangun untuk mengeliminasi kendala umum di dunia broadcast dan audio-visual: skematik perkabelan yang terpisah dari tata ruang fisik, panjang kabel yang sering meleset saat instalasi lapangan, serta estimasi biaya pengadaan (BOM & RAB) yang memakan waktu lama.
      </p>
      <p>
        Melalui integrasi <strong>diagram skematik 2D</strong>, <strong>tata ruang 3D metrik</strong>, dan <strong>otomasi Bill of Materials</strong>, RouteTech memastikan setiap port, kabel sinyal, beban daya listrik Watt, dan disipasi panas BTU terhitung akurat sebelum pekerjaan fisik dimulai.
      </p>
      <div class="about-features-list">
        <div class="about-feature-item"><?= icon('check') ?> 68+ Alat Merek Komersial</div>
        <div class="about-feature-item"><?= icon('check') ?> Dual 2D/3D Engine Terisolasi</div>
        <div class="about-feature-item"><?= icon('check') ?> Simulasi Aliran & Failover Kabel</div>
        <div class="about-feature-item"><?= icon('check') ?> Elevasi Rak 19" (Watt & BTU)</div>
        <div class="about-feature-item"><?= icon('check') ?> Cetak Label Kabel Barcode / QR</div>
        <div class="about-feature-item"><?= icon('check') ?> Ekspor Vektor AutoCAD DXF</div>
        <div class="about-feature-item"><?= icon('check') ?> Estimasi Biaya & Proposal RAB</div>
        <div class="about-feature-item"><?= icon('check') ?> 100% Native PHP & Offline Ready</div>
      </div>
    </div>

    <div class="dev-lab-card">
      <div class="dev-lab-header">
        <div class="dev-lab-logo">VDL</div>
        <div class="dev-lab-titles">
          <strong>Vibe Dev Lab</strong>
          <small>Creator & Engineering Lab</small>
        </div>
      </div>
      <p>
        Platform RouteTech dirancang dan dibangun oleh <strong>Vibe Dev Lab</strong> — laboratorium inovasi rekayasa perangkat lunak yang berfokus pada solusi teknologi studio AV modern, otomasi workflow produksi siaran, dan integrasi sistem pintar.
      </p>
      <div class="dev-contact-box">
        <span class="dev-contact-label">Informasi Kontak & Layanan Pengembang</span>
        <div class="dev-phone-highlight">
          <?= icon('phone') ?> <span>082375429293</span>
        </div>
        <div class="dev-contact-actions">
          <a href="https://wa.me/6282375429293?text=Halo%20Vibe%20Dev%20Lab,%20saya%20tertarik%20dengan%20platform%20RouteTech" target="_blank" rel="noopener" class="button primary whatsapp-btn">
            <?= icon('zap') ?> WhatsApp Kami
          </a>
          <a href="tel:082375429293" class="button secondary">
            <?= icon('phone') ?> Hubungi 082375429293
          </a>
        </div>
        <div class="dev-badge-status">
          <span class="status-dot"></span>
          <span>Tersedia untuk Custom Studio, Fitur Khusus & Konsultasi AV</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="start-banner"><span class="feature-icon teal"><?= icon('spark') ?></span><div><h3>A great setup starts with a clear plan.</h3><p>Explore ready-to-edit studio, podcast, and network templates.</p></div><a class="button secondary" href="?page=projects#templates">Explore Templates <?= icon('arrow') ?></a></section>
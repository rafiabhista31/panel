<?php
$pageTitle = "Eastpanel — Solusi Digital untuk Bisnis Anda";
$whatsapp = "6281234567890";

$paketHosting = [
  ['label' => 'LITE', 'nama' => 'Hosting Lite', 'ket' => 'Untuk pemula yang baru mulai.',
   'harga' => 'Rp 15.000', 'populer' => false,
   'fitur' => ['1 GB Disk SSD', '1 vCore Shared CPU', '3 GB Nvme Storage', '5 Database Mysql', '2 Maria DB + Web Terminal']],
  ['label' => 'STARTER', 'nama' => 'Hosting Basic', 'ket' => 'Untuk website pribadi.',
   'harga' => 'Rp 24.999', 'populer' => false,
   'fitur' => ['2 vCore Shared CPU', '2 GB shared RAM', '10 GB Nvme storage', '10 Database Mysql', '3 Add on Domain Limit', '10 Subdomain Limit', 'Akses Terminal SSH', 'Free Auto Lets Encrypt SSL']],
  ['label' => 'GROWTH', 'nama' => 'Hosting Pro', 'ket' => 'Untuk UMKM dan toko online.',
   'harga' => 'Rp 49.999', 'populer' => true,
   'fitur' => ['3vCore Shared CPU', '6 GB Shared RAM', '20 GB Nvme Storage', 'Unlimited Database Mysql', '5 Add on Domain Limit', 'Unlimited Subdomain', 'Akses Terminal SSH', 'Support Node.JS Runtime', ' Free Auto Lets Encrypt SSL']],
  ['label' => 'BUSINESS', 'nama' => 'Hosting Business', 'ket' => 'Untuk banyak website.',
   'harga' => 'Rp 99.999', 'populer' => false,
   'fitur' => ['4vCore Shared CPU', '8 GB Shared RAM', '35 GB Nvme Storage', 'Unlimited Database Mysql', '8 Add on Domain Limit', 'Unlimited Subdomain', 'Akses Terminal SSH', 'Support Node.JS Runtime', 'Support Golang Runtime', ' Free Auto Lets Encrypt SSL', '']],
];

$paketVps = [
  ['label' => 'STARTER', 'nama' => 'VPS Basic', 'ket' => 'Untuk website kecil dan belajar.',
   'harga' => 'Rp 19.999', 'populer' => false,
   'fitur' => ['1 vCPU', '1 GB RAM', '20 GB SSD', 'Akses root penuh']],
  ['label' => 'GROWTH', 'nama' => 'VPS Pro', 'ket' => 'Untuk toko online dan aplikasi.',
   'harga' => 'Rp 44.999', 'populer' => true,
   'fitur' => ['2 vCPU', '4 GB RAM', '60 GB SSD', 'Akses root penuh']],
  ['label' => 'BUSINESS', 'nama' => 'VPS Business', 'ket' => 'Untuk trafik dan beban lebih tinggi.',
   'harga' => 'Rp 119.999', 'populer' => false,
   'fitur' => ['4 vCPU', '8 GB RAM', '120 GB SSD', 'Akses root penuh']],
];

require __DIR__ . "/includes/header.php";
?>
<main>
  <!-- HERO -->
  <section class="hero" id="beranda">
    <div class="container hero-grid">
      <div class="hero-copy">
        <span class="eyebrow"><span class="pulse"></span> SOLUSI DIGITAL UNTUK BISNIS</span>
        <h1>Bangun kehadiran digital yang <span>lebih kuat.</span></h1>
        <p class="hero-desc">Kelola kebutuhan digital bisnis Anda dengan solusi yang praktis, andal, dan mudah digunakan bersama Eastpanel.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="#layanan">Jelajahi Layanan <span>↗</span></a>
          <a class="btn btn-ghost" href="#tentang">Kenali Eastpanel</a>
        </div>
        <div class="hero-note"><span class="check">✓</span> Solusi fleksibel &nbsp; <span class="check">✓</span> Dukungan profesional</div>
      </div>

      <div class="hero-visual">
        <div class="visual-glow"></div>
        <div class="dashboard-card">
          <div class="mock-top">
            <div class="dots"><i></i><i></i><i></i></div>
            <span>eastpanel / overview</span>
            <span class="mock-status">● Online</span>
          </div>
          <div class="mock-body">
            <div class="mock-sidebar"><b>EP.</b><span class="active"></span><span></span><span></span><span></span></div>
            <div class="mock-content">
              <small>OVERVIEW</small>
              <h3>Selamat datang</h3>
              <p>Ringkasan layanan Anda</p>
              <div class="mock-stats">
                <div><small>STATUS</small><b>Aktif</b><em>● Berjalan normal</em></div>
                <div><small>LAYANAN</small><b>03</b><em>Terdaftar</em></div>
              </div>
              <div class="mock-chart">
                <div class="chart-head"><b>Aktivitas</b><small>7 hari terakhir</small></div>
                <div class="bars">
                  <i style="height:35%"></i><i style="height:52%"></i><i style="height:43%"></i>
                  <i style="height:78%"></i><i style="height:60%"></i><i style="height:92%"></i>
                  <i style="height:72%"></i><i style="height:100%"></i><i style="height:82%"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="float-card">
          <span class="float-icon">✦</span>
          <div><b>Simple &amp; efficient</b><small>Kelola lebih mudah</small></div>
        </div>
        <div class="hero-orbit orbit-one"></div>
        <div class="hero-orbit orbit-two"></div>
      </div>
    </div>

    <div class="container hero-bottom">
      <span>DIRANCANG UNTUK KEBUTUHAN DIGITAL ANDA</span>
      <div><b>Praktis</b><b>Terintegrasi</b><b>Fleksibel</b><b>Modern</b></div>
    </div>
  </section>

  <!-- TENTANG -->
  <section class="section intro" id="tentang">
    <div class="container intro-grid">
      <div>
        <span class="eyebrow">TENTANG EASTPANEL</span>
        <h2>Teknologi yang memudahkan <span>setiap langkah.</span></h2>
      </div>
      <div>
        <p>Eastpanel hadir untuk membantu kebutuhan digital Anda melalui layanan yang dirancang agar mudah dipahami dan digunakan. Fokus kami adalah menghadirkan pengalaman yang efisien, nyaman, dan dapat berkembang mengikuti kebutuhan Anda.</p>
        <a class="text-link" href="#kontak">Kenali solusi kami <span>→</span></a>
      </div>
    </div>
  </section>

  <!-- LAYANAN -->
  <section class="section services" id="layanan">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">APA YANG KAMI TAWARKAN</span>
          <h2>Solusi untuk kebutuhan <span>digital Anda.</span></h2>
        </div>
        <p>Pilih layanan yang sesuai dengan kebutuhan dan rencana pengembangan bisnis Anda.</p>
      </div>
      <div class="service-grid">
        <article class="service-card">
          <div class="service-icon">⌘</div>
          <span class="card-index">01 / SOLUSI</span>
          <h3>Manajemen Website</h3>
          <p>Kelola kebutuhan website dalam satu alur yang lebih praktis dan terorganisir.</p>
          <a href="#kontak">Pelajari lebih lanjut ↗</a>
        </article>
        <article class="service-card featured">
          <div class="service-icon">◎</div>
          <span class="card-index">02 / INFRASTRUKTUR</span>
          <h3>VPS &amp; Hosting</h3>
          <p>Dukung kehadiran online dengan layanan VPS dan hosting yang mudah dikelola.</p>
          <a href="#hosting">Lihat paket hosting ↗</a>
        </article>
        <article class="service-card">
          <div class="service-icon">◈</div>
          <span class="card-index">03 / PENGELOLAAN</span>
          <h3>Tools Digital</h3>
          <p>Berbagai kebutuhan pengelolaan digital untuk mendukung aktivitas Anda.</p>
          <a href="#kontak">Pelajari lebih lanjut ↗</a>
        </article>
      </div>
      <p class="disclaimer">*Daftar layanan di atas merupakan contoh konten awal dan dapat disesuaikan dengan layanan Eastpanel yang sebenarnya.</p>
    </div>
  </section>

  <!-- KEUNGGULAN -->
  <section class="section why">
    <div class="container why-grid">
      <div class="why-copy">
        <span class="eyebrow">KENAPA EASTPANEL</span>
        <h2>Lebih sederhana. <span>Lebih terarah.</span></h2>
        <p>Kami percaya solusi digital yang baik seharusnya membantu pekerjaan, bukan membuatnya semakin rumit.</p>
        <a class="btn btn-primary" href="#kontak">Diskusikan Kebutuhan Anda ↗</a>
      </div>
      <div class="benefits">
        <div class="benefit"><span>01</span><div><h3>Mudah digunakan</h3><p>Pengalaman yang dirancang agar mudah dipahami.</p></div><b>↗</b></div>
        <div class="benefit"><span>02</span><div><h3>Fleksibel</h3><p>Dapat menyesuaikan kebutuhan yang terus berkembang.</p></div><b>↗</b></div>
        <div class="benefit"><span>03</span><div><h3>Terpusat</h3><p>Pengelolaan kebutuhan digital menjadi lebih terorganisir.</p></div><b>↗</b></div>
        <div class="benefit"><span>04</span><div><h3>Siap berkembang</h3><p>Solusi yang mendukung langkah digital berikutnya.</p></div><b>↗</b></div>
      </div>
    </div>
  </section>

  <!-- PAKET SHARED HOSTING -->
  <section class="section pricing" id="hosting">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">PAKET SHARED HOSTING</span>
          <h2>Pilih hosting yang <span>tepat.</span></h2>
        </div>
        <p>Pilih spesifikasi sesuai kebutuhan website Anda.</p>
      </div>
      <div class="price-grid">
        <?php foreach ($paketHosting as $p): ?>
          <?php $pesan = rawurlencode("Halo Eastpanel, saya tertarik dengan paket {$p['nama']}."); ?>
          <article class="price-card <?= $p['populer'] ? 'popular' : '' ?>">
            <?php if ($p['populer']): ?>
              <span class="popular-tag">REKOMENDASI</span>
            <?php endif; ?>
            <span class="plan"><?= htmlspecialchars($p['label']) ?></span>
            <h3><?= htmlspecialchars($p['nama']) ?></h3>
            <p><?= htmlspecialchars($p['ket']) ?></p>
            <div class="price">
              <?= htmlspecialchars($p['harga']) ?>
              <?php if (str_starts_with($p['harga'], 'Rp')): ?>
                <small>/ bulan</small>
              <?php endif; ?>
            </div>
            <a class="btn <?= $p['populer'] ? 'btn-primary' : 'btn-outline' ?>"
               href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $pesan ?>"
               target="_blank" rel="noopener">Pesan Sekarang</a>
            <ul>
              <?php foreach ($p['fitur'] as $f): ?>
                <li><?= htmlspecialchars($f) ?></li>
              <?php endforeach; ?>
            </ul>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- PAKET VPS -->
  <section class="section pricing" id="harga">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">PAKET VPS</span>
          <h2>Pilih VPS yang <span>tepat.</span></h2>
        </div>
        <p>Pilih spesifikasi sesuai kebutuhan website atau aplikasi Anda.</p>
      </div>
      <div class="price-grid">
        <?php foreach ($paketVps as $p): ?>
          <?php $pesan = rawurlencode("Halo Eastpanel, saya tertarik dengan paket {$p['nama']}."); ?>
          <article class="price-card <?= $p['populer'] ? 'popular' : '' ?>">
            <?php if ($p['populer']): ?>
              <span class="popular-tag">REKOMENDASI</span>
            <?php endif; ?>
            <span class="plan"><?= htmlspecialchars($p['label']) ?></span>
            <h3><?= htmlspecialchars($p['nama']) ?></h3>
            <p><?= htmlspecialchars($p['ket']) ?></p>
            <div class="price">
              <?= htmlspecialchars($p['harga']) ?>
              <?php if (str_starts_with($p['harga'], 'Rp')): ?>
                <small>/ bulan</small>
              <?php endif; ?>
            </div>
            <a class="btn <?= $p['populer'] ? 'btn-primary' : 'btn-outline' ?>"
               href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $pesan ?>"
               target="_blank" rel="noopener">Pesan Sekarang</a>
            <ul>
              <?php foreach ($p['fitur'] as $f): ?>
                <li><?= htmlspecialchars($f) ?></li>
              <?php endforeach; ?>
            </ul>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section class="section faq" id="faq">
    <div class="container faq-grid">
      <div>
        <span class="eyebrow">FAQ</span>
        <h2>Punya pertanyaan?</h2>
        <p>Temukan jawaban dari beberapa pertanyaan umum tentang Eastpanel.</p>
      </div>
      <div class="faq-list">
        <details><summary>Apa itu Eastpanel?<span>+</span></summary><p>Eastpanel adalah platform/layanan digital. Silakan sesuaikan deskripsi ini dengan fungsi dan layanan bisnis Anda.</p></details>
        <details><summary>Bagaimana cara mendapatkan layanan?<span>+</span></summary><p>Hubungi tim Eastpanel melalui WhatsApp atau kanal kontak yang tersedia untuk berkonsultasi.</p></details>
        <details><summary>Apakah tersedia paket khusus?<span>+</span></summary><p>Anda dapat menghubungi kami untuk mendiskusikan kebutuhan dan opsi layanan yang sesuai.</p></details>
      </div>
    </div>
  </section>

  <!-- KONTAK -->
  <section class="cta" id="kontak">
    <div class="container cta-inner">
      <span class="eyebrow">MULAI LANGKAH DIGITAL ANDA</span>
      <h2>Siap mengembangkan<br><span>bisnis bersama Eastpanel?</span></h2>
      <p>Ceritakan kebutuhan Anda. Kami siap membantu menemukan solusi yang tepat.</p>
      <a class="btn btn-light" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=Halo%20Eastpanel%2C%20saya%20ingin%20bertanya%20tentang%20layanan." target="_blank" rel="noopener">Hubungi Kami via WhatsApp ↗</a>
    </div>
  </section>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>
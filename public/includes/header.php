<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Eastpanel menyediakan solusi digital yang praktis, fleksibel, dan mudah digunakan.">
  <title><?= htmlspecialchars($pageTitle ?? "Eastpanel") ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime('assets/css/style.css') ?>">
</head>
<body>

<header class="site-header">
  <div class="container nav-wrap">

    <a href="index.php" class="brand" aria-label="Eastpanel - Beranda">
      <img src="assets/images/logo-eastpanel.png" alt="Eastpanel" class="brand-logo">
    </a>

    <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false">☰</button>

    <nav class="main-nav">
      <a href="#beranda">Beranda</a>
      <a href="#tentang">Tentang</a>
      <a href="#layanan">Layanan</a>
      <a href="#harga">Paket</a>
      <a href="#faq">FAQ</a>
    </nav>

    <a class="nav-cta" href="#kontak">Hubungi Kami <span>↗</span></a>

  </div>
</header>

<script>
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');

  function setMenu(open) {
    nav.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open);
  }

  toggle.addEventListener('click', () => setMenu(!nav.classList.contains('open')));
  nav.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setMenu(false)));
</script>
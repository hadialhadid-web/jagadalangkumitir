<?php require __DIR__.'/config.php'; $s=settings();
$ua=$_SERVER['HTTP_USER_AGENT']??'';
if(!preg_match('/bot|crawl|spider|preview/i',$ua)){
  $ref=(string)parse_url($_SERVER['HTTP_REFERER']??'',PHP_URL_HOST);
  db()->prepare('INSERT INTO visits VALUES(?,?,?,?)')->execute([date('Y-m-d'),hash('sha256',$s['salt'].date('Y-m-d').($_SERVER['REMOTE_ADDR']??'').$ua),preg_match('/mobile|android|iphone/i',$ua)?'HP':'Komputer',$ref?:'Langsung']);
} ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=htmlspecialchars($s['name'])?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&amp;family=Figtree:wght@400;600&amp;display=swap">
<link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>">
</head>
<body>
<header><b id="brand">Toko Delivery</b><input id="q" type="search" placeholder="Cari produk" aria-label="Cari produk"></header>
<main>
<?php if(!empty($s['banner'])): ?>
<section class="banner"><img src="<?=htmlspecialchars($s['banner'])?>" alt="Banner <?=htmlspecialchars($s['name'])?>"><h1 class="sr"><?=htmlspecialchars($s['name'])?></h1></section>
<span id="status">Memuat jam buka</span>
<?php else: ?>
<section class="hero"><span id="status">Memuat jam buka</span><h1>Belanja dari rumah, pesan lewat WhatsApp</h1><button id="shop">Lihat produk</button></section>
<?php endif ?>
<nav class="chips" id="chips"></nav>
<div class="grid" id="grid"></div>
</main>
<div class="fab"><div id="fabMenu"><button id="bWa">Chat WhatsApp</button><button id="bTop" class="alt">Ke atas</button></div><button id="bCart">Keranjang (<span id="count">0</span>)</button><button id="bMore" aria-label="Menu cepat">+</button></div>
<div id="toast" role="status"></div>
<dialog id="dlg" data-lenis-prevent="true"><button class="alt" id="x">Tutup</button><div id="body"></div></dialog>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@11.11.13/dist/motion.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="assets/app.js?v=<?=filemtime(__DIR__.'/assets/app.js')?>"></script>
</body>
</html>

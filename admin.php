<?php
require __DIR__.'/config.php';
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function run($sql,$a=[]){$st=db()->prepare($sql);$st->execute($a);return $st;}
$_SESSION['csrf']=$_SESSION['csrf']??bin2hex(random_bytes(16));
$s=settings();$msg='';$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post&&!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')) exit('Sesi berakhir, muat ulang halaman.');
$do=$_POST['do']??'';
if($do==='login'){
  $pw=$_POST['password']??'';
  if(empty($s['password'])){
    if(strlen($pw)<8) $msg='Kata sandi minimal 8 karakter';
    else{run("INSERT INTO settings VALUES('password',?)",[password_hash($pw,PASSWORD_DEFAULT)]);$_SESSION['admin']=1;}
  }elseif(password_verify($pw,$s['password'])){session_regenerate_id(true);$_SESSION['admin']=1;}
  else{sleep(2);$msg='Kata sandi salah';}
  $s=settings();
}
$in=!empty($_SESSION['admin']);
if($in&&$post){
  if($do==='logout'){session_destroy();header('Location: admin.php');exit;}
  if($do==='status') run('UPDATE orders SET status=? WHERE id=?',[$_POST['status'],$_POST['id']]);
  if($do==='delete') run('DELETE FROM products WHERE id=?',[$_POST['id']]);
  if($do==='product'){
    $img=trim($_POST['img']);$u=$_FILES['foto']??null;
    if($u&&$u['error']===0&&$u['size']<2000000){
      $info=getimagesize($u['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']??'']??null;
      if($ext){$f='uploads/'.bin2hex(random_bytes(8)).'.'.$ext;if(move_uploaded_file($u['tmp_name'],__DIR__.'/'.$f))$img=$f;}
    }
    $a=[trim($_POST['name']),trim($_POST['cat']),max(0,(int)$_POST['price']),$img,trim($_POST['vars']),trim($_POST['deskripsi']??'')];
    if($_POST['id']) run('UPDATE products SET name=?,cat=?,price=?,img=?,vars=?,deskripsi=? WHERE id=?',array_merge($a,[$_POST['id']]));
    else run('INSERT INTO products(name,cat,price,img,vars,deskripsi) VALUES(?,?,?,?,?,?)',$a);
    $msg='Produk tersimpan';
  }
  if($do==='settings'){
    $err='';$u=$_FILES['banner']??null;
    if(!empty($_POST['hapus_banner'])) run("UPDATE settings SET v='' WHERE k='banner'");
    elseif($u&&$u['error']!==4){
      $info=$u['error']===0&&$u['size']<=2000000?getimagesize($u['tmp_name']):false;
      $ext=$info?(['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']]??null):null;
      $f=$ext?'uploads/banner-'.bin2hex(random_bytes(6)).'.'.$ext:'';
      if($f&&move_uploaded_file($u['tmp_name'],__DIR__.'/'.$f)) run("UPDATE settings SET v=? WHERE k='banner'",[$f]);
      else $err='. Banner gagal: gunakan JPG, PNG, atau WEBP maksimal 2 MB';
    }foreach(['name','wa','open','close','off','lat','lng','min','km','bank','qris','email'] as $k) run('UPDATE settings SET v=? WHERE k=?',[trim($_POST[$k]??''),$k]);$s=settings();$msg='Pengaturan tersimpan'.$err;}
}
$tab=$_GET['tab']??'orders';
if($in&&isset($_GET['pdf'])){
  require __DIR__.'/pdf.php';$t=$s['name']."\nDibuat ".date('d-m-Y H:i')."\n\n";
  if($_GET['pdf']==='visitors'){
    $r=stats();$t.="LAPORAN PENGUNJUNG\n";
    foreach($r['sum'] as $k=>$v)$t.="$k: {$v['u']} pengunjung, {$v['v']} tampilan\n";
    $t.="Pesanan 30 hari: {$r['orders']}\n";
    foreach(['daily'=>'Pengunjung per hari','device'=>'Perangkat (30 hari)','ref'=>'Sumber (30 hari)'] as $k=>$l){$t.="\n$l\n";foreach($r[$k] as $x)$t.="{$x['k']}: {$x['n']}\n";}
    pdf_download('laporan-pengunjung.pdf',$t);
  }
  $st=$_GET['pdf']==='orders'?run('SELECT * FROM orders ORDER BY waktu DESC'):run('SELECT * FROM orders WHERE id=?',[$_GET['pdf']]);
  foreach($st as $o)$t.=order_text($o)."\n";
  pdf_download($_GET['pdf']==='orders'?'laporan-pesanan.pdf':'pesanan.pdf',$t);
}
function hid($do,$id=''){return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']??'').'"><input type="hidden" name="do" value="'.$do.'"><input type="hidden" name="id" value="'.e($id).'">';}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin</title><link rel="stylesheet" href="assets/style.css"></head><body><main>
<h1>Admin <?=e($s['name'])?></h1><p><?=e($msg)?></p>
<?php if(!$in): ?>
<form method="post"><?=hid('login')?><label><?=empty($s['password'])?'Buat kata sandi admin (minimal 8 karakter)':'Kata sandi'?><input type="password" name="password" required></label><button>Masuk</button></form>
<?php else: ?>
<nav class="chips"><a href="?tab=orders">Pesanan</a><a href="?tab=visitors">Pengunjung</a><a href="?tab=products">Produk</a><a href="?tab=settings">Pengaturan</a><a href="index.php">Lihat toko</a><form method="post"><?=hid('logout')?><button class="alt">Keluar</button></form></nav>
<?php if($tab==='products'):
  $rows=db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
  array_unshift($rows,['id'=>'','name'=>'','cat'=>'','price'=>'','img'=>'','vars'=>'','deskripsi'=>'']);
  foreach($rows as $p): ?>
<details class="card"><summary><?=$p['id']?e($p['name']).' · '.rp($p['price']):'Tambah produk'?></summary>
<form method="post" enctype="multipart/form-data"><?=hid('product',$p['id'])?>
<?php foreach(['name'=>'Nama','cat'=>'Kategori','price'=>'Harga','img'=>'Emoji atau URL gambar','vars'=>'Varian (Nama:tambahan harga, dipisah koma)'] as $k=>$l): ?><label><?=$l?><input name="<?=$k?>" value="<?=e($p[$k])?>"<?=in_array($k,['name','cat','price'])?' required':''?>></label><?php endforeach ?>
<label>Deskripsi produk<textarea name="deskripsi" rows="4"><?=e($p['deskripsi'])?></textarea></label>
<label>Unggah foto (maks 2 MB)<input type="file" name="foto" accept="image/*"></label><button>Simpan produk</button></form>
<?php if($p['id']): ?><form method="post"><?=hid('delete',$p['id'])?><button class="alt">Hapus produk</button></form><?php endif ?></details>
<?php endforeach; elseif($tab==='settings'): ?>
<form method="post" enctype="multipart/form-data"><?=hid('settings')?>
<?php if(!empty($s['banner'])): ?><img src="<?=e($s['banner'])?>" alt="Banner sekarang" style="max-width:100%;max-height:160px"><label><input type="checkbox" name="hapus_banner" value="1" style="width:auto"> Hapus banner</label><?php endif ?>
<label>Banner header (disarankan 1200 x 450 px, maks 2 MB)<input type="file" name="banner" accept="image/jpeg,image/png,image/webp"></label>
<?php foreach(['name'=>'Nama toko','wa'=>'Nomor WA (62...)','open'=>'Jam buka','close'=>'Jam tutup','off'=>'Hari libur (2027-01-01, ...)','lat'=>'Latitude toko','lng'=>'Longitude toko','min'=>'Ongkir minimum','km'=>'Ongkir per km','bank'=>'Rekening bank','qris'=>'Info atau link QRIS','email'=>'Email penerima pesanan'] as $k=>$l): ?><label><?=$l?><textarea name="<?=$k?>" rows="<?=$k==='bank'?3:1?>"><?=e($s[$k])?></textarea></label><?php endforeach ?><button>Simpan pengaturan</button></form>
<?php elseif($tab==='visitors'): require __DIR__.'/pdf.php'; $r=stats(); $max=max(array_merge([1],array_column($r['daily'],'n'))); ?>
<p><a href="?pdf=visitors">Download PDF pengunjung</a></p>
<div class="grid"><?php foreach($r['sum'] as $k=>$v): ?><div class="card"><?=$k?><h2><?=(int)$v['u']?></h2>pengunjung, <?=(int)$v['v']?> tampilan</div><?php endforeach ?><div class="card">30 hari<h2><?=(int)$r['orders']?></h2>pesanan</div></div>
<h3>Pengunjung 14 hari terakhir</h3><?php foreach($r['daily'] as $x): ?><div><?=e($x['k'])?> · <?=(int)$x['n']?><div class="bar" style="width:<?=round($x['n']/$max*100)?>%"></div></div><?php endforeach ?>
<?php foreach(['device'=>'Perangkat','ref'=>'Sumber kunjungan'] as $k=>$l): ?><h3><?=$l?> (30 hari)</h3><?php foreach($r[$k] as $x): ?><div class="row"><span><?=e($x['k'])?></span><b><?=(int)$x['n']?></b></div><?php endforeach; endforeach ?>
<?php else: echo '<p><a href="?pdf=orders">Download PDF semua pesanan</a></p>'; $rows=db()->query('SELECT * FROM orders ORDER BY waktu DESC LIMIT 200')->fetchAll(); if(!$rows) echo '<p>Belum ada pesanan.</p>'; foreach($rows as $o): ?>
<div class="card"><a href="?pdf=<?=urlencode($o['id'])?>" style="float:right">PDF</a><b><?=e($o['id'])?> · <?=e($o['nama'])?></b><p class="pre"><?=e($o['waktu']."\n".$o['hp']."\n".$o['jenis']." ".$o['alamat']."\n".$o['lokasi']."\n".$o['items']."\nTotal ".rp($o['total'])." · ".$o['bayar'])?></p>
<form method="post"><?=hid('status',$o['id'])?><select name="status" onchange="this.form.submit()"><?php foreach(['Baru','Dibayar','Diproses','Selesai','Batal'] as $x) echo '<option'.($x===$o['status']?' selected':'').'>'.$x.'</option>'; ?></select></form></div>
<?php endforeach; endif; endif ?>
</main></body></html>

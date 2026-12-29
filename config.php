<?php
date_default_timezone_set('Asia/Jakarta');
function db(){
  static $d; if($d) return $d;
  $d=new PDO('sqlite:'.__DIR__.'/data/toko.db',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $d->exec('CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY,v TEXT);
  CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY,name TEXT,cat TEXT,price INTEGER,img TEXT,vars TEXT);
  CREATE TABLE IF NOT EXISTS orders(id TEXT PRIMARY KEY,waktu TEXT,nama TEXT,hp TEXT,jenis TEXT,alamat TEXT,lokasi TEXT,items TEXT,total INTEGER,bayar TEXT,status TEXT);
  CREATE TABLE IF NOT EXISTS visits(day TEXT,visitor TEXT,device TEXT,ref TEXT)');
  if(!$d->query("SELECT 1 FROM settings WHERE k='name'")->fetch()){
    foreach(['name'=>'Toko Delivery','wa'=>'6281210257764','open'=>'08:00','close'=>'20:00','off'=>'','lat'=>'-7.70155','lng'=>'110.368524','min'=>'9000','km'=>'2500','bank'=>'Isi rekening di menu Pengaturan','qris'=>''] as $k=>$v) $d->prepare('INSERT INTO settings VALUES(?,?)')->execute([$k,$v]);
    foreach([['Beras 5 kg','Sembako',75000,'🍚',''],['Minyak goreng','Sembako',18000,'🛢️','1 L:0, 2 L:17000'],['Kopi bubuk','Minuman',15000,'☕',''],['Keripik singkong','Camilan',12000,'🍠','Original:0, Balado:1000']] as $p) $d->prepare('INSERT INTO products(name,cat,price,img,vars) VALUES(?,?,?,?,?)')->execute($p);
  }
  $d->exec("INSERT OR IGNORE INTO settings VALUES('email','hadi.alhadid@gmail.com');INSERT OR IGNORE INTO settings VALUES('salt',lower(hex(randomblob(16))));UPDATE settings SET v='6281210257764' WHERE k='wa' AND v='62895343019273'");
  $d->exec("INSERT OR IGNORE INTO settings VALUES('banner','')");
  if(!in_array('deskripsi',array_column($d->query('PRAGMA table_info(products)')->fetchAll(),'name'))) $d->exec("ALTER TABLE products ADD COLUMN deskripsi TEXT DEFAULT ''");
  return $d;
}
function settings(){return db()->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);}
function is_open($s){$t=date('H:i');return strpos($s['off'],date('Y-m-d'))===false&&$t>=$s['open']&&$t<$s['close'];}
function rp($n){return 'Rp'.number_format($n,0,',','.');}

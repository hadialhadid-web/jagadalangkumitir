<?php
require __DIR__.'/config.php';
header('Content-Type: application/json; charset=utf-8');
function fail($m){http_response_code(400);exit(json_encode(['error'=>$m]));}
$s=settings();
if($_SERVER['REQUEST_METHOD']!=='POST'){
  $pub=$s;unset($pub['bank'],$pub['qris'],$pub['password'],$pub['email'],$pub['salt']);
  exit(json_encode(['set'=>$pub,'open'=>is_open($s),'products'=>db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll()]));
}
$q=json_decode(file_get_contents('php://input'),true);
if(!is_array($q)||empty($q['cart'])||!is_array($q['cart'])) fail('Keranjang kosong');
if(!is_open($s)) fail('Toko sedang tutup');
function f($q,$k){return mb_substr(trim((string)($q[$k]??'')),0,300);}
$nama=f($q,'nama');$hp=f($q,'hp');$alamat=f($q,'alamat');
$jenis=f($q,'jenis')==='Takeaway'?'Takeaway':'Delivery';
$bayar=in_array(f($q,'bayar'),['Transfer bank','QRIS','COD'],true)?f($q,'bayar'):'COD';
if($nama===''||$hp===''||($jenis==='Delivery'&&$alamat==='')) fail('Lengkapi nama, nomor HP, dan alamat');
// Harga selalu dihitung ulang dari database
$st=db()->prepare('SELECT * FROM products WHERE id=?');$items=[];$total=0;
foreach(array_slice($q['cart'],0,50) as $c){
  $st->execute([(int)($c['id']??0)]);$p=$st->fetch();if(!$p) fail('Ada produk yang sudah tidak tersedia');
  $n=max(1,min(999,(int)($c['q']??1)));$price=$p['price'];$label='';
  if($p['vars']!==''){
    $found=false;
    foreach(explode(',',$p['vars']) as $v){$a=explode(':',$v);if(trim($a[0])===($c['v']??'')){$price+=(int)($a[1]??0);$label=' ('.trim($a[0]).')';$found=true;break;}}
    if(!$found) fail('Varian tidak tersedia');
  }
  $total+=$price*$n;$items[]=$n.'x '.$p['name'].$label.' = '.rp($price*$n);
}
$ship=0;$lokasi='';
if($jenis==='Delivery'&&is_numeric($q['lat']??null)&&is_numeric($q['lng']??null)){
  $a=deg2rad($q['lat']);$b=deg2rad($s['lat']);
  $h=pow(sin(($a-$b)/2),2)+cos($a)*cos($b)*pow(sin(deg2rad($q['lng']-$s['lng'])/2),2);
  $ship=(int)max($s['min'],ceil(12742*asin(sqrt($h))*$s['km']/500)*500);
  $lokasi='https://maps.google.com/?q='.(float)$q['lat'].','.(float)$q['lng'];
}
$total+=$ship;$id='INV'.date('ymdHis').random_int(100,999);$list=implode("\n",$items);
db()->prepare('INSERT INTO orders VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([$id,date('Y-m-d H:i'),$nama,$hp,$jenis,$alamat,$lokasi,$list,$total,$bayar,'Baru']);
$pay=$bayar==='COD'?'Siapkan uang tunai.':($bayar==='QRIS'?($s['qris']?:'Minta kode QRIS ke admin.'):$s['bank']);
$m="*Pesanan $id*\nNama: $nama\nHP: $hp\n$jenis".($alamat?": $alamat":'').($lokasi?"\nLokasi: $lokasi":'')."\n\n$list".($ship?"\nOngkir: ".rp($ship):($jenis==='Delivery'?"\nOngkir: dikonfirmasi admin":''))."\n*Total: ".rp($total)."*\n\nBayar: $bayar\n$pay";
if(filter_var($s['email'],FILTER_VALIDATE_EMAIL)){
  $host=preg_replace('/[^a-z0-9.-]/i','',$_SERVER['SERVER_NAME']??'localhost');
  if(!@mail($s['email'],"Pesanan baru $id",$m,"From: toko@$host\r\nContent-Type: text/plain; charset=UTF-8")) error_log("Email pesanan $id gagal dikirim");
}
echo json_encode(['url'=>'https://wa.me/'.$s['wa'].'?text='.rawurlencode($m)]);

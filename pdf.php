<?php
// Pembuat PDF teks sederhana, tanpa pustaka tambahan
function pdf_download($file,$text){
  $lines=[];
  foreach(explode("\n",$text) as $l){$l=(string)@iconv('UTF-8','windows-1252//TRANSLIT//IGNORE',$l);foreach(explode("\n",wordwrap($l,85,"\n",true)) as $w)$lines[]=strtr($w,['\\'=>'\\\\','('=>'\\(',')'=>'\\)',"\r"=>'']);}
  $pages=array_chunk($lines,52);$o=[1=>'<</Type/Catalog/Pages 2 0 R>>',3=>'<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>'];$kids='';$n=4;
  foreach($pages as $p){$c="BT /F1 11 Tf 14 TL 50 792 Td\n";foreach($p as $l)$c.="($l) Tj T*\n";$c.='ET';
    $o[$n]='<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 3 0 R>>>>/Contents '.($n+1).' 0 R>>';
    $o[$n+1]='<</Length '.strlen($c).">>\nstream\n$c\nendstream";$kids.="$n 0 R ";$n+=2;}
  $o[2]="<</Type/Pages/Kids[$kids]/Count ".count($pages).'>>';ksort($o);
  $out="%PDF-1.4\n";$x=[];foreach($o as $i=>$b){$x[]=strlen($out);$out.="$i 0 obj\n$b\nendobj\n";}
  $at=strlen($out);$out.="xref\n0 $n\n0000000000 65535 f \n";foreach($x as $p)$out.=sprintf("%010d 00000 n \n",$p);
  $out.="trailer\n<</Size $n/Root 1 0 R>>\nstartxref\n$at\n%%EOF";
  header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.$file.'"');header('Content-Length: '.strlen($out));echo $out;exit;
}
function order_text($o){return $o['id'].'  ['.$o['status']."]\n".$o['waktu']."\n".$o['nama'].' / '.$o['hp']."\n".$o['jenis'].' '.$o['alamat']."\n".$o['lokasi']."\n".$o['items']."\nTotal: ".rp($o['total']).' - '.$o['bayar']."\n";}
function stats(){
  $q=function($days){$st=db()->prepare('SELECT COUNT(DISTINCT visitor) u,COUNT(*) v FROM visits WHERE day>=?');$st->execute([date('Y-m-d',strtotime('-'.($days-1).' days'))]);return $st->fetch();};
  $top=function($col){return db()->query("SELECT $col k,COUNT(*) n FROM visits WHERE day>=date('now','-30 days') GROUP BY $col ORDER BY n DESC LIMIT 8")->fetchAll();};
  return ['sum'=>['Hari ini'=>$q(1),'7 hari'=>$q(7),'30 hari'=>$q(30)],'daily'=>db()->query('SELECT day k,COUNT(DISTINCT visitor) n FROM visits GROUP BY day ORDER BY day DESC LIMIT 14')->fetchAll(),'device'=>$top('device'),'ref'=>$top('ref'),
    'orders'=>db()->query("SELECT COUNT(*) FROM orders WHERE status!='Batal' AND waktu>=date('now','-30 days')")->fetchColumn()];
}

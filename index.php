<?php require __DIR__.'/lib.php';
$p=$_GET['p']??'home';
$_SESSION['cart']??=[]; $_SESSION['orders']??=[];
const AKTIF="t.status='aktif'";

function keranjang() {
  $rows=[]; $sub=0; $toko=null;
  foreach($_SESSION['cart'] as $id=>$qty) {
    $r=one("SELECT p.* FROM produk p JOIN toko t ON t.id=p.toko_id WHERE p.id=? AND p.hapus=0 AND p.tersedia=1 AND ".AKTIF,[$id]);
    if(!$r){ unset($_SESSION['cart'][$id]); continue; }
    $r['qty']=$qty; $rows[]=$r; $sub+=$r['harga']*$qty;
    $toko??=one('SELECT * FROM toko WHERE id=?',[$r['toko_id']]);
  }
  return [$rows,$sub,$toko];
}
function kartuProduk($r) {
  $habis=!$r['tersedia']||!$r['buka'];
  echo '<div class="card prod'.($habis?' off':'').'">'.gambar($r['foto'],KATEGORI[$r['kategori']][1]??'🛍️').'<div class="body"><strong>'.e($r['nama']).'</strong>'
   .'<a class="muted" href="index.php?p=toko&id='.$r['toko_id'].'">'.e($r['toko']).'</a><div class="row"><b class="price">'.rp($r['harga']).'</b>';
  if($habis) echo '<span class="muted">'.($r['buka']?'Habis':'Tutup').'</span>';
  else echo '<form method="post" action="index.php?p=tambah">'.tok().'<input type="hidden" name="id" value="'.$r['id'].'"><button class="add" aria-label="Tambah '.e($r['nama']).'">+</button></form>';
  echo '</div></div></div>';
}

if($p==='tambah' && isPost()) {
  $r=one("SELECT p.*,t.buka FROM produk p JOIN toko t ON t.id=p.toko_id WHERE p.id=? AND p.hapus=0 AND p.tersedia=1 AND ".AKTIF,[(int)in('id')]);
  if($r && $r['buka']) {
    [$rows,,$toko]=keranjang();
    if($toko && $toko['id']!=$r['toko_id']) { $_SESSION['cart']=[]; flash('Keranjang diganti: satu pesanan hanya untuk satu toko.'); }
    else flash($r['nama'].' masuk keranjang.');
    $_SESSION['cart'][$r['id']]=min(99,($_SESSION['cart'][$r['id']]??0)+1);
  } else flash('Maaf, produk sedang tidak tersedia.');
  $back=parse_url($_SERVER['HTTP_REFERER']??'',PHP_URL_QUERY);
  go('index.php'.($back?'?'.$back:''));
}
if($p==='ubah' && isPost()) {
  $id=(int)in('id'); $d=in('d')==='1'?1:-1;
  if(isset($_SESSION['cart'][$id])) { $n=min(99,$_SESSION['cart'][$id]+$d); if($n<1) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id]=$n; }
  go('index.php?p=keranjang');
}
if($p==='pesan' && isPost()) {
  [$rows,$sub,$toko]=keranjang();
  $f=['nama'=>in('nama',60),'hp'=>hp(in('hp',20)),'kecamatan'=>in('kecamatan',30),'alamat'=>in('alamat',300),'catatan'=>in('catatan',300),'metode'=>in('metode',10)];
  [$f['lat'],$f['lng']]=titik();
  $_SESSION['pembeli']=$f;
  if(!$rows) go('index.php?p=keranjang');
  if(!$toko['buka']) { flash('Toko sedang tutup.'); go('index.php?p=keranjang'); }
  if($f['lat']===''||$f['nama']===''||!preg_match('/^0\d{8,13}$/',$f['hp'])||!in_array($f['kecamatan'],KECAMATAN)||$f['alamat']===''||!isset(BAYAR[$f['metode']])||($f['metode']==='transfer'&&!$toko['rekening']&&!$toko['qris'])) { flash('Lengkapi data dan titik lokasi. Nomor HP diawali 08.'); go('index.php?p=keranjang'); }
  $kode=strtoupper(bin2hex(random_bytes(6)));
  db()->beginTransaction();
  q('INSERT INTO pesanan(kode,toko_id,nama,hp,kecamatan,alamat,catatan,metode,subtotal,ongkir,total,dibuat,lat,lng) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [$kode,$toko['id'],$f['nama'],$f['hp'],$f['kecamatan'],$f['alamat'],$f['catatan'],$f['metode'],$sub,$toko['ongkir'],$sub+$toko['ongkir'],date('Y-m-d H:i'),$f['lat'],$f['lng']]);
  $pid=db()->lastInsertId();
  foreach($rows as $r) q('INSERT INTO item(pesanan_id,nama,harga,qty) VALUES(?,?,?,?)',[$pid,$r['nama'],$r['harga'],$r['qty']]);
  db()->commit();
  $_SESSION['cart']=[]; array_unshift($_SESSION['orders'],$kode);
  go('index.php?p=status&k='.$kode);
}
if($p==='bukti' && isPost()) {
  $o=one("SELECT * FROM pesanan WHERE kode=? AND metode='transfer' AND lunas=0 AND status!='batal'",[in('k',20)]);
  if($o && ($n=upload('bukti',true))) { q('UPDATE pesanan SET bukti=? WHERE id=?',[$n,$o['id']]); flash('Bukti terkirim. Toko akan memeriksanya.'); }
  go('index.php?p=status&k='.urlencode(in('k',20)));
}

if($p==='keranjang') {
  [$rows,$sub,$toko]=keranjang(); atas('Keranjang');
  if(!$rows) echo '<div class="empty">🛒<p>Keranjang masih kosong.</p><a class="btn" href="index.php">Cari jajanan</a></div>';
  else {
    echo '<h2>Keranjang</h2><p class="muted">'.e($toko['nama']).'</p>';
    foreach($rows as $r) { echo '<div class="card line"><div><strong>'.e($r['nama']).'</strong><b class="price">'.rp($r['harga']*$r['qty']).'</b></div><div class="qty">';
      foreach([['-1','−'],[null,$r['qty']],['1','+']] as $b) echo $b[0]===null?'<span>'.$b[1].'</span>':'<form method="post" action="index.php?p=ubah">'.tok().'<input type="hidden" name="id" value="'.$r['id'].'"><input type="hidden" name="d" value="'.$b[0].'"><button>'.$b[1].'</button></form>';
      echo '</div></div>'; }
    $b=$_SESSION['pembeli']??[]; $tf=$toko['rekening']||$toko['qris'];
    echo '<form class="card form" method="post" action="index.php?p=pesan">'.tok().'<h3>Antar ke mana?</h3>
    <label>Nama<input name="nama" required maxlength="60" value="'.e($b['nama']??'').'"></label>
    <label>Nomor HP / WhatsApp<input name="hp" type="tel" required placeholder="08…" value="'.e($b['hp']??'').'"></label>
    <label>Kecamatan<select name="kecamatan">'.opsiKec($b['kecamatan']??'').'</select></label>
    <label>Alamat lengkap<textarea name="alamat" required placeholder="Jalan, nomor rumah, patokan">'.e($b['alamat']??'').'</textarea></label>'.peta($b['lat']??'',$b['lng']??'',true).'
    <label>Catatan<input name="catatan" placeholder="Misal: tidak pedas"></label>
    <h3>Pembayaran</h3><label class="radio"><input type="radio" name="metode" value="cod" checked> '.BAYAR['cod'].'</label>'
    .($tf?'<label class="radio"><input type="radio" name="metode" value="transfer"> '.BAYAR['transfer'].'</label>':'').'
    <div class="sum"><span>Subtotal</span><span>'.rp($sub).'</span><span>Ongkir</span><span>'.rp($toko['ongkir']).'</span><b>Total</b><b>'.rp($sub+$toko['ongkir']).'</b></div>
    <button class="btn full">Pesan sekarang</button></form>';
  }
} elseif($p==='status') {
  $o=one('SELECT * FROM pesanan WHERE kode=?',[$_GET['k']??'']);
  atas('Status pesanan','pesanan');
  if(!$o) echo '<div class="empty">Pesanan tidak ditemukan.</div>';
  else {
    $t=one('SELECT * FROM toko WHERE id=?',[$o['toko_id']]);
    echo '<h2>'.STATUS[$o['status']].'</h2><p class="muted">Kode '.e($o['kode']).' · '.e($t['nama']).'. Simpan alamat halaman ini untuk mengecek lagi.</p>';
    if($o['status']!=='batal') { echo '<ol class="steps">'; $i=array_search($o['status'],array_keys(STATUS)); foreach(array_slice(array_values(STATUS),0,4) as $n=>$s) echo '<li class="'.($n<=$i?'done':'').'">'.$s.'</li>'; echo '</ol>'; }
    if($o['metode']==='transfer' && $o['status']!=='batal') {
      echo '<div class="card form"><h3>Pembayaran '.rp($o['total']).'</h3>';
      if($o['lunas']) echo '<p>✅ Pembayaran sudah diterima toko.</p>';
      else {
        if($t['rekening']) echo '<p>Transfer ke:<br><strong>'.nl2br(e($t['rekening'])).'</strong></p>';
        if($t['qris']) echo '<img class="qris" src="uploads/'.e($t['qris']).'" alt="QRIS toko">';
        if($o['bukti']) echo '<p>⏳ Bukti sudah dikirim, menunggu dicek. Bisa diganti di bawah.</p>';
        echo '<form method="post" enctype="multipart/form-data" action="index.php?p=bukti">'.tok().'<input type="hidden" name="k" value="'.e($o['kode']).'"><label>Foto bukti bayar<input type="file" name="bukti" accept="image/*" required></label><button class="btn full">Kirim bukti</button></form>';
      }
      echo '</div>';
    }
    echo '<div class="card form">'; foreach(all('SELECT * FROM item WHERE pesanan_id=?',[$o['id']]) as $it) echo '<div class="row"><span>'.$it['qty'].'× '.e($it['nama']).'</span><span>'.rp($it['harga']*$it['qty']).'</span></div>';
    echo '<div class="row"><span>Ongkir</span><span>'.rp($o['ongkir']).'</span></div><div class="row"><b>Total</b><b>'.rp($o['total']).'</b></div><p class="muted">'.e(BAYAR[$o['metode']]).'<br>'.e($o['alamat']).', '.e($o['kecamatan']).'</p></div>';
    echo '<a class="btn alt full" href="'.e(wa($t['wa'])).'?text='.rawurlencode('Halo, saya mau tanya pesanan '.$o['kode']).'">💬 Hubungi toko</a>';
  }
} elseif($p==='pesanan') {
  atas('Pesanan saya','pesanan'); echo '<h2>Pesanan saya</h2>';
  if(!$_SESSION['orders']) echo '<div class="empty">🧾<p>Belum ada pesanan.</p></div>';
  foreach($_SESSION['orders'] as $k) if($o=one('SELECT o.*,t.nama toko FROM pesanan o JOIN toko t ON t.id=o.toko_id WHERE kode=?',[$k])) echo '<a class="card line" href="index.php?p=status&k='.e($k).'"><div><strong>'.e($o['toko']).'</strong><span class="muted">'.e($o['dibuat']).' · '.STATUS[$o['status']].'</span></div><b class="price">'.rp($o['total']).'</b></a>';
} elseif($p==='toko') {
  $t=one("SELECT * FROM toko t WHERE id=? AND ".AKTIF,[(int)($_GET['id']??0)]);
  atas($t['nama']??'Toko');
  if(!$t) echo '<div class="empty">Toko tidak ditemukan.</div>';
  else {
    echo gambar($t['foto'],'🏪','cover').'<h2>'.e($t['nama']).'</h2><p class="muted">📍 '.e($t['alamat']).', '.e($t['kecamatan']).' · Ongkir '.rp($t['ongkir']).' · '.($t['buka']?'🟢 Buka':'🔴 Tutup').'</p>'.(gmaps($t)?'<a class="btn alt" target="_blank" rel="noopener" href="'.e(gmaps($t)).'">🗺️ Lihat di Google Maps</a>':'').'<p>'.e($t['deskripsi']).'</p><div class="grid">';
    foreach(all('SELECT p.*,? toko,? buka FROM produk p WHERE toko_id=? AND hapus=0 ORDER BY tersedia DESC,id DESC',[$t['nama'],$t['buka'],$t['id']]) as $r) kartuProduk($r);
    echo '</div>';
  }
} else {
  $cari=is_string($_GET['q']??null)?trim($_GET['q']):''; $kat=is_string($_GET['kat']??null)?$_GET['kat']:''; $kec=is_string($_GET['kec']??null)?$_GET['kec']:'';
  atas('Beranda','home');
  echo '<section class="hero"><h1>Lapar atau stok habis?</h1><p>Belanja dari penjual Kota Kendari</p><form><input name="q" value="'.e($cari).'" placeholder="🔍 Cari sinonggi, beras, es…"><select name="kec" onchange="this.form.submit()"><option value="">Semua kecamatan</option>'.opsiKec($kec).'</select></form></section><div class="cats">';
  foreach(['' =>['Semua','✨']]+KATEGORI as $k=>$v) echo '<a class="'.($k===$kat?'on':'').'" href="index.php?'.e(http_build_query(array_filter(['kat'=>$k,'kec'=>$kec]))).'"><i>'.$v[1].'</i>'.$v[0].'</a>';
  echo '</div>';
  $w=[AKTIF,'p.hapus=0']; $a=[];
  if($cari!==''){ $w[]='(p.nama LIKE ? OR t.nama LIKE ?)'; array_push($a,"%$cari%","%$cari%"); }
  if($kat!==''){ $w[]='p.kategori=?'; $a[]=$kat; }
  if($kec!==''){ $w[]='t.kecamatan=?'; $a[]=$kec; }
  if($cari===''&&$kat==='') {
    $toko=all("SELECT * FROM toko t WHERE ".AKTIF.($kec!==''?' AND kecamatan=?':'').' ORDER BY buka DESC,id DESC LIMIT 12',$kec!==''?[$kec]:[]);
    if($toko){ echo '<h3>Toko di sekitarmu</h3><div class="scroll">'; foreach($toko as $t) echo '<a class="card shop" href="index.php?p=toko&id='.$t['id'].'">'.gambar($t['foto'],KATEGORI[$t['kategori']][1]??'🏪').'<strong>'.e($t['nama']).'</strong><span class="muted">'.e($t['kecamatan']).($t['buka']?'':' · Tutup').'</span></a>'; echo '</div>'; }
  }
  $list=all('SELECT p.*,t.nama toko,t.buka FROM produk p JOIN toko t ON t.id=p.toko_id WHERE '.implode(' AND ',$w).' ORDER BY t.buka DESC,p.tersedia DESC,p.id DESC LIMIT 60',$a);
  echo '<h3>'.($cari!==''?'Hasil pencarian':($kat!==''?e(KATEGORI[$kat][0]??''):'Pilihan untukmu')).'</h3>';
  if(!$list) echo '<div class="empty">🔍<p>Belum ada produk di sini.</p></div>';
  else { echo '<div class="grid">'; foreach($list as $r) kartuProduk($r); echo '</div>'; }
}
bawah();

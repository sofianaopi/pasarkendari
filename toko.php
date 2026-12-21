<?php require __DIR__.'/lib.php';
$p=$_GET['p']??''; $u=user();

if(isPost()) {
  $aksi=in('aksi',20);
  if($aksi==='daftar') {
    $h=hp(in('hp',20)); $pw=(string)($_POST['pass']??'');
    if(!preg_match('/^0\d{8,13}$/',$h)||strlen($pw)<8||in('nama',60)==='') flash('Isi nama, nomor HP (08…), dan kata sandi minimal 8 huruf.');
    elseif(one('SELECT 1 x FROM users WHERE hp=?',[$h])) flash('Nomor sudah terdaftar, silakan masuk.');
    else { q("INSERT INTO users(hp,nama,pass,role) VALUES(?,?,?,'penjual')",[$h,in('nama',60),password_hash($pw,PASSWORD_DEFAULT)]); session_regenerate_id(true); $_SESSION['uid']=db()->lastInsertId(); }
    go('toko.php');
  }
  if($aksi==='masuk') {
    $x=one('SELECT * FROM users WHERE hp=?',[hp(in('hp',20))]);
    if($x && $x['kunci']>time()) flash('Terlalu banyak percobaan. Coba lagi 15 menit lagi.');
    elseif($x && password_verify((string)($_POST['pass']??''),$x['pass'])) { q('UPDATE users SET gagal=0 WHERE id=?',[$x['id']]); session_regenerate_id(true); $_SESSION['uid']=$x['id']; go($x['role']==='admin'?'admin.php':'toko.php'); }
    else { if($x){ $g=$x['gagal']+1; q('UPDATE users SET gagal=?,kunci=? WHERE id=?',[$g>=5?0:$g,$g>=5?time()+900:0,$x['id']]); } flash('Nomor HP atau kata sandi salah.'); }
    go('toko.php');
  }
  if($aksi==='keluar') { unset($_SESSION['uid']); session_regenerate_id(true); go('toko.php'); }
  if(!$u) go('toko.php');
  $t=one('SELECT * FROM toko WHERE user_id=?',[$u['id']]);
  if($aksi==='profil') {
    $v=[in('nama',60),in('deskripsi',300),isset(KATEGORI[in('kategori')])?in('kategori'):'lainnya',in_array(in('kecamatan'),KECAMATAN)?in('kecamatan'):KECAMATAN[0],in('alamat',200),hp(in('wa',20)),angka('ongkir'),in('rekening',200)];
    if($v[0]===''||$v[4]===''||!preg_match('/^0\d{8,13}$/',$v[5])) { flash('Nama toko, alamat, dan nomor WhatsApp wajib diisi.'); go('toko.php?p=profil'); }
    [$la,$lo]=titik();
    $foto=upload('foto')??($t['foto']??''); $qris=upload('qris')??($t['qris']??'');
    if($t) q('UPDATE toko SET nama=?,deskripsi=?,kategori=?,kecamatan=?,alamat=?,wa=?,ongkir=?,rekening=?,foto=?,qris=? WHERE id=?',[...$v,$foto,$qris,$t['id']]);
    else q('INSERT INTO toko(nama,deskripsi,kategori,kecamatan,alamat,wa,ongkir,rekening,foto,qris,user_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[...$v,$foto,$qris,$u['id']]);
    q('UPDATE toko SET lat=?,lng=? WHERE user_id=?',[$la,$lo,$u['id']]);
    if(empty($_SESSION['flash'])) flash('Data toko disimpan.'); go('toko.php');
  }
  if(!$t) go('toko.php');
  if($aksi==='buka') { q('UPDATE toko SET buka=1-buka WHERE id=?',[$t['id']]); go('toko.php'); }
  if($aksi==='produk') {
    $id=(int)in('id'); $old=$id?one('SELECT * FROM produk WHERE id=? AND toko_id=?',[$id,$t['id']]):null;
    $v=[in('nama',80),in('deskripsi',300),isset(KATEGORI[in('kategori')])?in('kategori'):'lainnya',angka('harga')];
    if($v[0]===''||$v[3]<1) { flash('Isi nama dan harga produk.'); go('toko.php?p=produk'); }
    $foto=upload('foto')??($old['foto']??'');
    if($old) q('UPDATE produk SET nama=?,deskripsi=?,kategori=?,harga=?,foto=? WHERE id=?',[...$v,$foto,$id]);
    else q('INSERT INTO produk(nama,deskripsi,kategori,harga,foto,toko_id) VALUES(?,?,?,?,?,?)',[...$v,$foto,$t['id']]);
    if(empty($_SESSION['flash'])) flash('Produk disimpan.'); go('toko.php?p=produk');
  }
  if($aksi==='stok') { q('UPDATE produk SET tersedia=1-tersedia WHERE id=? AND toko_id=?',[(int)in('id'),$t['id']]); go('toko.php?p=produk'); }
  if($aksi==='hapus') { q('UPDATE produk SET hapus=1 WHERE id=? AND toko_id=?',[(int)in('id'),$t['id']]); go('toko.php?p=produk'); }
  $o=one('SELECT * FROM pesanan WHERE id=? AND toko_id=?',[(int)in('id'),$t['id']]);
  if($o && $aksi==='status') {
    $boleh=['baru'=>['diproses','batal'],'diproses'=>['diantar','batal'],'diantar'=>['selesai']];
    $s=in('status');
    if(in_array($s,$boleh[$o['status']]??[])) q('UPDATE pesanan SET status=?,lunas=? WHERE id=?',[$s,($s==='selesai'&&$o['metode']==='cod')?1:$o['lunas'],$o['id']]);
  }
  if($o && $aksi==='lunas') q('UPDATE pesanan SET lunas=1 WHERE id=?',[$o['id']]);
  go('toko.php');
}

$t=$u?one('SELECT * FROM toko WHERE user_id=?',[$u['id']]):null;

/* Bukti bayar hanya bisa dibuka toko pemilik pesanan */
if($p==='bukti') {
  $o=$t?one('SELECT * FROM pesanan WHERE id=? AND toko_id=?',[(int)($_GET['id']??0),$t['id']]):null;
  if(!$o||!$o['bukti']) { http_response_code(404); exit; }
  header('Content-Type: image/jpeg'); header('X-Content-Type-Options: nosniff'); readfile(__DIR__.'/data/'.basename($o['bukti'])); exit;
}
function tombol($aksi,$label,$extra=[],$cls='btn') {
  $h='<form method="post">'.tok().'<input type="hidden" name="aksi" value="'.$aksi.'">';
  foreach($extra as $k=>$v) $h.='<input type="hidden" name="'.$k.'" value="'.e($v).'">';
  return $h.'<button class="'.$cls.'">'.$label.'</button></form>';
}

atas('Jualan','toko');
if(!$u) {
  echo '<section class="hero"><h1>Jualan di PasarKendari</h1><p>Buka toko online-mu, terima pesanan dari HP.</p></section>
  <form class="card form" method="post">'.tok().'<input type="hidden" name="aksi" value="masuk"><h3>Masuk</h3><label>Nomor HP<input name="hp" type="tel" required></label><label>Kata sandi<input name="pass" type="password" required></label><button class="btn full">Masuk</button></form>
  <form class="card form" method="post">'.tok().'<input type="hidden" name="aksi" value="daftar"><h3>Daftar penjual baru</h3><label>Nama pemilik<input name="nama" required></label><label>Nomor HP<input name="hp" type="tel" required></label><label>Kata sandi (min. 8)<input name="pass" type="password" minlength="8" required></label><button class="btn alt full">Daftar</button></form>';
} elseif($u['role']==='admin') {
  echo '<a class="btn full" href="admin.php">Buka halaman admin</a>'.tombol('keluar','Keluar',[],'btn alt full');
} elseif(!$t || $p==='profil') {
  $v=$t??['nama'=>'','deskripsi'=>'','kategori'=>'makanan','kecamatan'=>'','alamat'=>'','wa'=>$u['hp'],'ongkir'=>5000,'rekening'=>''];
  echo '<form class="card form" method="post" enctype="multipart/form-data">'.tok().'<input type="hidden" name="aksi" value="profil"><h3>'.($t?'Ubah data toko':'Lengkapi data toko').'</h3>
  <label>Nama toko<input name="nama" required value="'.e($v['nama']).'"></label><label>Deskripsi<textarea name="deskripsi">'.e($v['deskripsi']).'</textarea></label>
  <label>Kategori<select name="kategori">'.opsi(KATEGORI,$v['kategori']).'</select></label><label>Kecamatan<select name="kecamatan">'.opsiKec($v['kecamatan']).'</select></label>
  <label>Alamat<input name="alamat" required value="'.e($v['alamat']).'"></label>'.peta($v['lat']??'',$v['lng']??'').'
  <label>Nomor WhatsApp<input name="wa" type="tel" required value="'.e($v['wa']).'"></label>
  <label>Ongkir (Rp)<input name="ongkir" inputmode="numeric" value="'.e($v['ongkir']).'"></label><label>Rekening untuk transfer (bank, nomor, atas nama)<textarea name="rekening" placeholder="Kosongkan jika hanya COD">'.e($v['rekening']).'</textarea></label>
  <label>Foto QRIS (opsional)<input type="file" name="qris" accept="image/*"></label><label>Foto toko (opsional)<input type="file" name="foto" accept="image/*"></label><button class="btn full">Simpan</button></form>';
} else {
  echo '<h2>'.e($t['nama']).'</h2>';
  if($t['status']!=='aktif') echo '<div class="flash">'.($t['status']==='menunggu'?'Toko menunggu persetujuan admin. Kamu sudah bisa mengisi produk.':'Toko sedang dinonaktifkan admin.').'</div>';
  echo '<div class="tabs"><a class="'.($p===''?'on':'').'" href="toko.php">Pesanan</a><a class="'.($p==='produk'?'on':'').'" href="toko.php?p=produk">Produk</a><a href="toko.php?p=profil">Data toko</a></div>';
  if($p==='produk') {
    $ed=isset($_GET['id'])?one('SELECT * FROM produk WHERE id=? AND toko_id=? AND hapus=0',[(int)$_GET['id'],$t['id']]):null;
    echo '<form class="card form" method="post" enctype="multipart/form-data" action="toko.php">'.tok().'<input type="hidden" name="aksi" value="produk"><input type="hidden" name="id" value="'.(int)($ed['id']??0).'"><h3>'.($ed?'Ubah produk':'Tambah produk').'</h3>
    <label>Nama<input name="nama" required value="'.e($ed['nama']??'').'"></label><label>Harga (Rp)<input name="harga" inputmode="numeric" required value="'.e($ed['harga']??'').'"></label><label>Kategori<select name="kategori">'.opsi(KATEGORI,$ed['kategori']??$t['kategori']).'</select></label><label>Keterangan<input name="deskripsi" value="'.e($ed['deskripsi']??'').'"></label><label>Foto<input type="file" name="foto" accept="image/*"></label><button class="btn full">Simpan produk</button></form>';
    foreach(all('SELECT * FROM produk WHERE toko_id=? AND hapus=0 ORDER BY id DESC',[$t['id']]) as $r)
      echo '<div class="card form"><div class="row"><strong>'.e($r['nama']).'</strong><b class="price">'.rp($r['harga']).'</b></div><div class="acts"><a class="btn alt" href="toko.php?p=produk&id='.$r['id'].'">Ubah</a>'.tombol('stok',$r['tersedia']?'Tandai habis':'Tersedia lagi',['id'=>$r['id']],'btn alt').tombol('hapus','Hapus',['id'=>$r['id']],'btn alt').'</div></div>';
  } else {
    echo tombol('buka',$t['buka']?'🟢 Toko buka — ketuk untuk tutup':'🔴 Toko tutup — ketuk untuk buka',[],'btn alt full');
    $list=all("SELECT * FROM pesanan WHERE toko_id=? ORDER BY status IN('selesai','batal'),id DESC LIMIT 50",[$t['id']]);
    if(!$list) echo '<div class="empty">🧾<p>Belum ada pesanan masuk.</p></div>';
    foreach($list as $o) {
      echo '<div class="card form"><div class="row"><strong>'.e($o['nama']).'</strong><span class="tag">'.STATUS[$o['status']].'</span></div><p class="muted">'.e($o['dibuat']).' · '.e($o['alamat']).', '.e($o['kecamatan']).'</p>';
      foreach(all('SELECT * FROM item WHERE pesanan_id=?',[$o['id']]) as $i) echo '<div>'.$i['qty'].'× '.e($i['nama']).'</div>';
      if($o['catatan']) echo '<p>📝 '.e($o['catatan']).'</p>';
      if(gmaps($o)) echo '<a class="btn alt full" target="_blank" rel="noopener" href="'.e(gmaps($o)).'">🗺️ Arah ke pembeli (Google Maps)</a>';
      echo '<div class="row"><b>'.rp($o['total']).'</b><span>'.($o['lunas']?'✅ Lunas':e(BAYAR[$o['metode']])).'</span></div><div class="acts"><a class="btn alt" href="'.e(wa($o['hp'])).'">WhatsApp</a>';
      if($o['bukti']) echo '<a class="btn alt" href="toko.php?p=bukti&id='.$o['id'].'">Lihat bukti</a>';
      if($o['metode']==='transfer'&&!$o['lunas']&&$o['status']!=='batal') echo tombol('lunas','Uang sudah masuk',['id'=>$o['id']]);
      $next=['baru'=>['diproses','Terima'],'diproses'=>['diantar','Antar'],'diantar'=>['selesai','Selesai']][$o['status']]??null;
      if($next) echo tombol('status',$next[1],['id'=>$o['id'],'status'=>$next[0]]);
      if(in_array($o['status'],['baru','diproses'])) echo tombol('status','Batalkan',['id'=>$o['id'],'status'=>'batal'],'btn alt');
      echo '</div></div>';
    }
    echo '<p class="muted">Muat ulang halaman untuk melihat pesanan baru.</p>';
  }
  echo tombol('keluar','Keluar',[],'btn alt full');
}
bawah();

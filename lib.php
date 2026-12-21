<?php
date_default_timezone_set('Asia/Makassar');
ini_set('display_errors', '0');
session_set_cookie_params(['lifetime'=>60*60*24*30,'httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();

const KATEGORI = ['makanan'=>['Makanan','🍛'],'minuman'=>['Minuman','🥤'],'jajanan'=>['Kue & Jajanan','🍩'],'sembako'=>['Sembako','🍚'],'segar'=>['Sayur & Ikan','🐟'],'harian'=>['Kebutuhan Harian','🧴'],'lainnya'=>['Lainnya','🛍️']];
const KECAMATAN = ['Abeli','Baruga','Kadia','Kambu','Kendari','Kendari Barat','Mandonga','Nambo','Poasia','Puuwatu','Wua-Wua'];
const STATUS = ['baru'=>'Menunggu toko','diproses'=>'Sedang disiapkan','diantar'=>'Sedang diantar','selesai'=>'Selesai','batal'=>'Dibatalkan'];
const BAYAR = ['cod'=>'Bayar di tempat (COD)','transfer'=>'Transfer / QRIS'];

function db() {
  static $p;
  if ($p) return $p;
  $p = new PDO('sqlite:'.__DIR__.'/data/pasar.sqlite');
  $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $p->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  $p->exec('PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON');
  $p->exec("
  CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, hp TEXT UNIQUE, nama TEXT, pass TEXT, role TEXT, gagal INTEGER DEFAULT 0, kunci INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS toko(id INTEGER PRIMARY KEY, user_id INTEGER, nama TEXT, deskripsi TEXT, kategori TEXT, kecamatan TEXT, alamat TEXT, wa TEXT, ongkir INTEGER DEFAULT 0, rekening TEXT DEFAULT '', qris TEXT DEFAULT '', foto TEXT DEFAULT '', buka INTEGER DEFAULT 1, status TEXT DEFAULT 'menunggu', contoh INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS produk(id INTEGER PRIMARY KEY, toko_id INTEGER, nama TEXT, deskripsi TEXT, kategori TEXT, harga INTEGER, foto TEXT DEFAULT '', tersedia INTEGER DEFAULT 1, hapus INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS pesanan(id INTEGER PRIMARY KEY, kode TEXT UNIQUE, toko_id INTEGER, nama TEXT, hp TEXT, kecamatan TEXT, alamat TEXT, catatan TEXT, metode TEXT, subtotal INTEGER, ongkir INTEGER, total INTEGER, status TEXT DEFAULT 'baru', bukti TEXT DEFAULT '', lunas INTEGER DEFAULT 0, dibuat TEXT);
  CREATE TABLE IF NOT EXISTS item(id INTEGER PRIMARY KEY, pesanan_id INTEGER, nama TEXT, harga INTEGER, qty INTEGER);
  ");
  foreach(['toko','pesanan'] as $tb) if(!in_array('lat',array_column($p->query("PRAGMA table_info($tb)")->fetchAll(),'name'))) { $p->exec("ALTER TABLE $tb ADD lat TEXT DEFAULT ''"); $p->exec("ALTER TABLE $tb ADD lng TEXT DEFAULT ''"); }
  return $p;
}
function q($sql, $a=[]) { $s=db()->prepare($sql); $s->execute($a); return $s; }
function one($sql,$a=[]) { return q($sql,$a)->fetch() ?: null; }
function all($sql,$a=[]) { return q($sql,$a)->fetchAll(); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n) { return 'Rp'.number_format((int)$n,0,',','.'); }
function go($u) { header('Location: '.$u); exit; }
function flash($m=null) { if ($m!==null) { $_SESSION['flash']=$m; return; } $f=$_SESSION['flash']??''; unset($_SESSION['flash']); return $f; }
function csrf() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function tok() { return '<input type="hidden" name="csrf" value="'.csrf().'">'; }
function isPost() {
  if ($_SERVER['REQUEST_METHOD']!=='POST') return false;
  if (!hash_equals(csrf(), (string)($_POST['csrf']??''))) { http_response_code(400); exit('Sesi berakhir atau file terlalu besar. Kembali lalu muat ulang halaman.'); }
  return true;
}
function in($k,$max=200) { $v=$_POST[$k]??''; return is_string($v) ? mb_substr(trim($v),0,$max) : ''; }
function angka($k) { return min(100000000, (int)preg_replace('/\D/','',in($k,20))); }
function hp($s) { $s=preg_replace('/\D/','',$s); if (str_starts_with($s,'62')) $s='0'.substr($s,2); return $s; }
function wa($s) { return 'https://wa.me/62'.substr(hp($s),1); }
function user() { return isset($_SESSION['uid']) ? one('SELECT * FROM users WHERE id=?',[$_SESSION['uid']]) : null; }

/* Foto diperkecil dan ditulis ulang sebagai JPEG, jadi file berbahaya tertolak */
function upload($field, $private=false) {
  $f=$_FILES[$field]??null;
  if (!$f || $f['error']===UPLOAD_ERR_NO_FILE) return null;
  $info = $f['error']===0 && $f['size']<=5*1024*1024 ? @getimagesize($f['tmp_name']) : false;
  if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]) || $info[0]*$info[1]>30000000) { flash('Foto harus JPG/PNG/WEBP, maksimal 5 MB.'); return null; }
  $src=@imagecreatefromstring(file_get_contents($f['tmp_name']));
  if (!$src) { flash('Foto tidak bisa dibaca.'); return null; }
  if ($info[2]===IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $o=@exif_read_data($f['tmp_name'])['Orientation']??1; $deg=[3=>180,6=>-90,8=>90][$o]??0;
    if ($deg) $src=imagerotate($src,$deg,0);
  }
  $w=imagesx($src); $h=imagesy($src); $r=min(1,1000/max($w,$h));
  $dst=imagecreatetruecolor((int)($w*$r),(int)($h*$r));
  imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
  imagecopyresampled($dst,$src,0,0,0,0,(int)($w*$r),(int)($h*$r),$w,$h);
  $name=bin2hex(random_bytes(12)).'.jpg';
  imagejpeg($dst, __DIR__.($private?'/data/':'/uploads/').$name, 82);
  return $name;
}
function gambar($foto,$emoji,$cls='') {
  return $foto ? '<img class="pic '.$cls.'" src="uploads/'.e($foto).'" alt="" loading="lazy">' : '<div class="pic ph '.$cls.'">'.$emoji.'</div>';
}
function opsi($list,$sel='') { $h=''; foreach($list as $k=>$v){ $h.='<option value="'.e($k).'"'.($k==$sel?' selected':'').'>'.e(is_array($v)?$v[0]:$v).'</option>'; } return $h; }
function opsiKec($sel='') { return opsi(array_combine(KECAMATAN,KECAMATAN),$sel); }

function titik() { $a=in('lat',20); $o=in('lng',20); return is_numeric($a)&&is_numeric($o)&&abs($a)<=90&&abs($o)<=180 ? [$a,$o] : ['','']; }
function gmaps($r) { return !empty($r['lat']) ? 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($r['lat'].','.$r['lng']) : ''; }
function peta($lat='',$lng='',$wajib=false) {
  return '<div class="petabox"'.($wajib?' data-wajib="1"':'').'><b>Titik lokasi</b><button type="button" class="btn alt full gps">📍 Lokasi saya sekarang</button><div class="peta"></div><p class="muted petainfo">Atau ketuk peta untuk menaruh titik.</p><input type="hidden" name="lat" value="'.e($lat).'"><input type="hidden" name="lng" value="'.e($lng).'"></div>';
}
function atas($judul,$aktif='') {
  $n=array_sum($_SESSION['cart']??[]); $f=flash(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($judul)?> · PasarKendari</title><meta name="theme-color" content="#ff5a1f">
<link rel="manifest" href="manifest.json"><link rel="icon" href="icon.png"><link rel="apple-touch-icon" href="icon.png"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><link rel="stylesheet" href="style.css"></head><body>
<header><a class="logo" href="index.php">🛵 Pasar<b>Kendari</b></a><a class="cartbtn" href="index.php?p=keranjang">🛒<?= $n?'<span>'.$n.'</span>':'' ?></a></header>
<main><?php if($f) echo '<div class="flash">'.e($f).'</div>';
  $GLOBALS['aktif']=$aktif;
}
function bawah() { $a=$GLOBALS['aktif']??''; ?>
</main><nav><?php foreach(['home'=>['index.php','🏠','Beranda'],'pesanan'=>['index.php?p=pesanan','🧾','Pesanan'],'toko'=>['toko.php','🏪','Jualan']] as $k=>$m) echo '<a class="'.($a===$k?'on':'').'" href="'.$m[0].'"><i>'.$m[1].'</i>'.$m[2].'</a>'; ?></nav><script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script src="peta.js"></script><script>initPeta()</script></body></html>
<?php }

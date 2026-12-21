<?php require __DIR__.'/lib.php';
if(one("SELECT 1 x FROM users WHERE role='admin'")) { http_response_code(403); exit('Pemasangan sudah selesai. Buka index.php'); }
if(isPost()) {
  $h=hp(in('hp',20)); $pw=(string)($_POST['pass']??'');
  if(!preg_match('/^0\d{8,13}$/',$h)||strlen($pw)<8) { flash('Nomor HP (08…) dan kata sandi minimal 8 huruf.'); go('setup.php'); }
  q("INSERT INTO users(hp,nama,pass,role) VALUES(?,'Admin',?,'admin')",[$h,password_hash($pw,PASSWORD_DEFAULT)]);
  if(!empty($_POST['contoh'])) {
    $data=[['Dapur Contoh Mandonga','makanan','Mandonga',[['Nasi kuning ikan',15000],['Sinonggi ikan kuah kuning',25000],['Ayam geprek',18000,],['Es teh manis',5000,'minuman']]],
      ['Warung Contoh Kadia','sembako','Kadia',[['Beras 5 kg',75000],['Telur 1 rak',58000],['Minyak goreng 1 L',20000],['Gula pasir 1 kg',18000]]],
      ['Kue Contoh Poasia','jajanan','Poasia',[['Bagea sagu',20000],['Donat isi 6',30000],['Pisang ijo',12000]]]];
    foreach($data as [$n,$k,$kc,$ps]) {
      q("INSERT INTO toko(user_id,nama,deskripsi,kategori,kecamatan,alamat,wa,ongkir,status,buka,contoh) VALUES(0,?,'Toko contoh, bukan penjual sungguhan.',?,?,'Alamat contoh','080000000000',5000,'aktif',1,1)",[$n,$k,$kc]);
      $id=db()->lastInsertId();
      foreach($ps as $x) q("INSERT INTO produk(toko_id,nama,deskripsi,kategori,harga) VALUES(?,?,'',?,?)",[$id,$x[0],$x[2]??$k,$x[1]]);
    }
  }
  flash('Pemasangan selesai. Silakan masuk sebagai admin.'); go('toko.php');
}
atas('Pemasangan');
echo '<form class="card form" method="post">'.tok().'<h3>Buat akun admin</h3><label>Nomor HP<input name="hp" type="tel" required></label><label>Kata sandi (min. 8)<input name="pass" type="password" minlength="8" required></label><label class="radio"><input type="checkbox" name="contoh" value="1" checked> Isi data contoh</label><button class="btn full">Pasang</button></form>';
bawah();

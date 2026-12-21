<?php require __DIR__.'/lib.php';
$u=user(); if(!$u||$u['role']!=='admin') go('toko.php');
if(isPost()) {
  if(in('aksi')==='contoh') {
    foreach(all('SELECT id FROM toko WHERE contoh=1') as $t) q('UPDATE produk SET hapus=1 WHERE toko_id=?',[$t['id']]);
    q("UPDATE toko SET status='nonaktif' WHERE contoh=1"); flash('Data contoh disembunyikan.');
  } else q('UPDATE toko SET status=? WHERE id=?',[in('aksi')==='aktif'?'aktif':'nonaktif',(int)in('id')]);
  go('admin.php');
}
atas('Admin');
$s=one("SELECT (SELECT COUNT(*) FROM toko WHERE status='aktif') toko,(SELECT COUNT(*) FROM pesanan) pesanan,(SELECT COALESCE(SUM(total),0) FROM pesanan WHERE status='selesai') nilai");
echo '<h2>Admin</h2><div class="card form"><div class="row"><span>Toko aktif</span><b>'.$s['toko'].'</b></div><div class="row"><span>Total pesanan</span><b>'.$s['pesanan'].'</b></div><div class="row"><span>Nilai pesanan selesai</span><b>'.rp($s['nilai']).'</b></div></div>';
foreach(all("SELECT t.*,u.nama pemilik FROM toko t LEFT JOIN users u ON u.id=t.user_id ORDER BY status='menunggu' DESC,id DESC") as $t) {
  $aksi=$t['status']==='aktif'?'nonaktif':'aktif';
  echo '<div class="card form"><div class="row"><strong>'.e($t['nama']).($t['contoh']?' (contoh)':'').'</strong><span class="tag">'.e($t['status']).'</span></div><p class="muted">'.e($t['pemilik']??'-').' · '.e($t['wa']).' · '.e($t['alamat']).', '.e($t['kecamatan']).'</p><form method="post">'.tok().'<input type="hidden" name="id" value="'.$t['id'].'"><input type="hidden" name="aksi" value="'.$aksi.'"><button class="btn'.($aksi==='aktif'?'':' alt').'">'.($aksi==='aktif'?'Setujui':'Nonaktifkan').'</button></form></div>';
}
if(one("SELECT 1 x FROM toko WHERE contoh=1 AND status='aktif'")) echo '<form method="post">'.tok().'<input type="hidden" name="aksi" value="contoh"><button class="btn alt full">Sembunyikan semua data contoh</button></form>';
echo '<form method="post" action="toko.php">'.tok().'<input type="hidden" name="aksi" value="keluar"><button class="btn alt full">Keluar</button></form>';
bawah();

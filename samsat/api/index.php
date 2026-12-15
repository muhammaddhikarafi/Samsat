<?php
date_default_timezone_set('Asia/Jakarta');
require __DIR__ . '/koneksi.php';

// ---------- Login (cookie bertanda tangan, aman untuk serverless) ----------
$lokal = !getenv('DB_HOST');
$ADMIN_USER = getenv('ADMIN_USER') ?: ($lokal ? 'admin' : '');
$ADMIN_PASS = getenv('ADMIN_PASS') ?: ($lokal ? 'admin123' : '');
$SECRET     = getenv('APP_SECRET') ?: ($lokal ? 'rahasia-lokal' : '');
if (!$ADMIN_USER || !$ADMIN_PASS || !$SECRET) exit('Isi ADMIN_USER, ADMIN_PASS, dan APP_SECRET di Environment Variables.');

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function sign($d) { global $SECRET; return hash_hmac('sha256', $d, $SECRET); }
function q($sql, $p = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($p) $st->bind_param(str_repeat('s', count($p)), ...$p);
    $st->execute();
    $r = $st->get_result();
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
function captcha() {
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $kode = '';
    for ($i = 0; $i < 4; $i++) $kode .= $huruf[random_int(0, 31)];
    $exp = time() + 600;
    $token = $exp . '.' . sign($kode . '|' . $exp);
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="52"><rect width="150" height="52" fill="#f3f4f6"/>';
    for ($i = 0; $i < 5; $i++) $svg .= '<line x1="' . random_int(0, 150) . '" y1="' . random_int(0, 52) . '" x2="' . random_int(0, 150) . '" y2="' . random_int(0, 52) . '" stroke="#9ca3af" stroke-width="1"/>';
    foreach (str_split($kode) as $i => $c) {
        $warna = ['#7f1d1d', '#1e3a8a', '#14532d', '#581c87'][random_int(0, 3)];
        $svg .= '<text x="' . (16 + $i * 31) . '" y="' . random_int(34, 40) . '" font-size="30" font-weight="bold" font-family="Arial,sans-serif" fill="' . $warna . '" transform="rotate(' . random_int(-18, 18) . ' ' . (22 + $i * 31) . ' 28)">' . $c . '</text>';
    }
    return [$token, 'data:image/svg+xml;base64,' . base64_encode($svg . '</svg>')];
}
function cekCaptcha($input, $token) {
    [$exp, $h] = array_pad(explode('.', $token), 2, '');
    return $exp > time() && $h !== '' && hash_equals(sign(strtoupper(trim($input)) . '|' . $exp), $h);
}
function pergi($qs) { header('Location: ?' . $qs); exit; }

[$exp, $sig] = array_pad(explode('.', $_COOKIE['sesi'] ?? ''), 2, '');
$masuk = $exp > time() && hash_equals(sign($exp), $sig);
$csrf = sign('csrf' . $exp);
$page = $_GET['p'] ?? 'dashboard';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$pesan = '';
$opsiCookie = ['httponly' => true, 'samesite' => 'Lax', 'secure' => !$lokal, 'path' => '/'];

if (!$masuk) {
    if ($post && hash_equals($ADMIN_USER, $_POST['user'] ?? '') && hash_equals($ADMIN_PASS, $_POST['pass'] ?? '')) {
        $x = time() + 7200;
        setcookie('sesi', $x . '.' . sign((string) $x), $opsiCookie);
        pergi('p=dashboard');
    }
    $pesan = $post ? 'Username atau password salah.' : '';
}

// ---------- Definisi tabel: [label, tipe, sumber pilihan] ----------
$jenis = 'SELECT id_jenis, nama_jenis FROM jenis_kendaraan ORDER BY 1';
$T = [
 'wajib_pajak' => ['Wajib Pajak', 'id_wp', ['nik'=>['NIK','text'], 'nama'=>['Nama','text'], 'alamat'=>['Alamat','text'], 'no_hp'=>['No. HP','text']]],
 'kendaraan' => ['Kendaraan', 'id_kendaraan', ['no_polisi'=>['No. Polisi','text'], 'no_rangka'=>['No. Rangka (17 karakter)','text'], 'id_wp'=>['Pemilik','select','SELECT id_wp, nama FROM wajib_pajak ORDER BY nama'], 'id_jenis'=>['Jenis','select',$jenis], 'merek'=>['Merek','text'], 'tahun_buat'=>['Tahun Buat','number']]],
 'jenis_kendaraan' => ['Jenis Kendaraan', 'id_jenis', ['nama_jenis'=>['Nama Jenis','text'], 'golongan'=>['Golongan','enum',['R2','R4']]]],
 'tarif' => ['Tarif', 'id_tarif', ['id_jenis'=>['Jenis','select',$jenis], 'pkb'=>['PKB','number'], 'swdkllj'=>['SWDKLLJ','number'], 'denda_swdkllj'=>['Denda SWDKLLJ','number']]],
 'petugas' => ['Petugas', 'id_petugas', ['nip'=>['NIP','text'], 'nama_petugas'=>['Nama','text'], 'loket'=>['Loket','text']]],
 'penetapan_pajak' => ['Penetapan Pajak', 'id_penetapan', ['id_kendaraan'=>['Kendaraan','select','SELECT id_kendaraan, no_polisi FROM kendaraan ORDER BY 2'], 'tahun_pajak'=>['Tahun Pajak','number'], 'jatuh_tempo'=>['Jatuh Tempo','date']]],
 'pembayaran' => ['Pembayaran', 'id_pembayaran', ['id_penetapan'=>['Tagihan','select',"SELECT p.id_penetapan, CONCAT(k.no_polisi,' - ',p.tahun_pajak) FROM penetapan_pajak p JOIN kendaraan k USING(id_kendaraan) ORDER BY 2"], 'id_petugas'=>['Petugas','select','SELECT id_petugas, nama_petugas FROM petugas ORDER BY 2'], 'tanggal_bayar'=>['Tanggal Bayar','date'], 'metode'=>['Metode','enum',['Tunai','Transfer','QRIS']], 'no_referensi'=>['No. Referensi (QRIS/Transfer)','text']]],
];

// ---------- Simpan / hapus ----------
if ($masuk && $post && hash_equals($csrf, $_POST['csrf'] ?? '')) {
    if (isset($_POST['keluar'])) { setcookie('sesi', '', ['expires'=>1] + $opsiCookie); pergi('p=dashboard'); }
    if (isset($T[$page])) {
        [, $pk, $kolom] = $T[$page];
        try {
            if (isset($_POST['hapus'])) {
                q("DELETE FROM $page WHERE $pk=?", [$_POST['hapus']]);
            } else {
                $d = [];
                foreach ($kolom as $k => $_) $d[$k] = trim($_POST[$k] ?? '');
                if (in_array('', array_diff_key($d, ['no_hp'=>1, 'no_referensi'=>1]), true)) throw new Exception('Semua kolom wajib diisi.');
                if ($page === 'pembayaran') {
                    // Aturan bisnis: non-tunai wajib punya nomor referensi
                    if ($d['metode'] === 'Tunai') $d['no_referensi'] = null;
                    elseif ($d['no_referensi'] === '') throw new Exception('Pembayaran QRIS/Transfer wajib diisi nomor referensi.');
                }
                $id = $_POST['id'] ?? '';
                if ($page === 'penetapan_pajak') {
                    // Pokok pajak diambil dari tarif sesuai jenis kendaraan
                    $t = q('SELECT t.pkb, t.swdkllj FROM tarif t JOIN kendaraan k USING(id_jenis) WHERE k.id_kendaraan=?', [$d['id_kendaraan']]);
                    if (!$t) throw new Exception('Tarif untuk jenis kendaraan ini belum ada.');
                    $d += ['pokok_pkb'=>$t[0]['pkb'], 'pokok_swdkllj'=>$t[0]['swdkllj']];
                }
                if ($page === 'pembayaran') {
                    // Denda: 2% x PKB per bulan telat (maks. 24) + denda SWDKLLJ
                    $t = q('SELECT p.*, t.denda_swdkllj, TIMESTAMPDIFF(MONTH,p.jatuh_tempo,?)+1 AS bulan FROM penetapan_pajak p JOIN kendaraan k USING(id_kendaraan) JOIN tarif t USING(id_jenis) WHERE p.id_penetapan=?', [$d['tanggal_bayar'], $d['id_penetapan']]);
                    if (!$t) throw new Exception('Tagihan atau tarif tidak ditemukan.');
                    $t = $t[0];
                    $telat = $d['tanggal_bayar'] > $t['jatuh_tempo'];
                    $d['pokok'] = $t['pokok_pkb'] + $t['pokok_swdkllj'];
                    $d['denda'] = $telat ? $t['pokok_pkb'] * 0.02 * min($t['bulan'], 24) + $t['denda_swdkllj'] : 0;
                }
                $cols = array_keys($d);
                if ($id === '') q("INSERT INTO $page (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
                else q("UPDATE $page SET " . implode('=?,', $cols) . "=? WHERE $pk=?", [...array_values($d), $id]);
            }
            pergi("p=$page&ok=1");
        } catch (mysqli_sql_exception $ex) {
            $pesan = match ($ex->getCode()) {
                1062 => 'Data sudah ada (duplikat).',
                1451 => 'Tidak bisa dihapus karena masih dipakai data lain.',
                default => 'Gagal menyimpan. Periksa kembali isian.',
            };
        } catch (Exception $ex) { $pesan = $ex->getMessage(); }
    }
}
if (isset($_GET['ok'])) $pesan = 'Berhasil.';

// ---------- Cetak bukti pembayaran (halaman mandiri) ----------
if ($masuk && $page === 'cetak') {
    $r = q("SELECT b.*, p.tahun_pajak, p.jatuh_tempo, k.no_polisi, k.no_rangka, k.merek, j.nama_jenis, w.nama, w.nik, g.nama_petugas, g.loket
            FROM pembayaran b JOIN penetapan_pajak p USING(id_penetapan) JOIN kendaraan k USING(id_kendaraan) JOIN jenis_kendaraan j USING(id_jenis)
            JOIN wajib_pajak w USING(id_wp) JOIN petugas g USING(id_petugas) WHERE b.id_pembayaran=?", [$_GET['id'] ?? 0])[0] ?? null;
    if (!$r) exit('Data tidak ditemukan.');
    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $baris = ['No. Bukti'=>sprintf('PJK-%06d', $r['id_pembayaran']), 'Tanggal Bayar'=>$r['tanggal_bayar'], 'Wajib Pajak'=>$r['nama'] . ' (NIK ' . $r['nik'] . ')',
        'Kendaraan'=>$r['no_polisi'] . ' - ' . $r['merek'] . ' (' . $r['nama_jenis'] . ')', 'No. Rangka'=>$r['no_rangka'], 'Tahun Pajak'=>$r['tahun_pajak'] . ' (jatuh tempo ' . $r['jatuh_tempo'] . ')',
        'Metode'=>$r['metode'] . ($r['no_referensi'] ? ' / ' . $r['no_referensi'] : ''), 'Petugas'=>$r['nama_petugas'] . ' - ' . $r['loket'],
        'Pokok (PKB + SWDKLLJ)'=>$rp($r['pokok']), 'Denda'=>$rp($r['denda']), 'TOTAL BAYAR'=>$rp($r['total_bayar'])];
    echo '<!doctype html><meta charset="utf-8"><title>Bukti Pembayaran</title><style>body{font:15px "Segoe UI",sans-serif;max-width:560px;margin:30px auto;padding:0 16px}h2{margin:0}small{color:#6b7280}table{width:100%;border-collapse:collapse;margin:18px 0}td{padding:8px 4px;border-bottom:1px solid #ddd;vertical-align:top}td:first-child{width:40%;color:#555}tr:last-child td{font-weight:800;font-size:17px}button{padding:10px 18px;border:0;border-radius:8px;background:#155dfc;color:#fff;font-weight:700;cursor:pointer}@media print{button{display:none}}</style>'
       . '<h2>Bukti Pembayaran Pajak Kendaraan</h2><small>Tanda Bukti Pelunasan Kewajiban Pembayaran PKB,SWDKLLJ, Dan Pengesahan STNK Tahunan</small><table>';
    foreach ($baris as $k => $v) echo '<tr><td>' . e($k) . '</td><td>' . e($v) . '</td></tr>';
    echo '</table><button onclick="window.print()">Cetak</button>';
    exit;
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SIVAKTA</title>
<link rel="icon" type="img/Logo-icon.png" href="img/Logo-icon.png">
<style>
*{box-sizing:border-box}body{margin:0;font:15px "Segoe UI",system-ui,sans-serif;background:#f8f9fb;color:#111827}
aside{position:fixed;inset:0 auto 0 0;width:250px;background:#fff;border-right:1px solid #e5e7eb;display:flex;flex-direction:column;overflow-y:auto}
.merek{padding:22px 24px;border-bottom:1px solid #e5e7eb;font-size:20px;font-weight:800}.merek small{display:block;font-size:12px;font-weight:400;color:#6b7280}
.menu{padding:12px 0;flex:1}.menu a{display:flex;align-items:center;gap:14px;padding:8px 20px;border-left:4px solid transparent;color:#374151;text-decoration:none;font-weight:600}
.menu i{font-style:normal;width:38px;height:38px;border-radius:10px;background:#f3f4f6;display:grid;place-items:center}
.menu a:hover{background:#f9fafb}.menu a.on{background:#eff6ff;border-left-color:#155dfc;color:#155dfc}.menu a.on i{background:#dbeafe}
aside form{padding:16px}aside button{width:100%}
main{margin-left:250px;padding:36px}.isiMain{max-width:1100px;margin:auto}h1{margin:0 0 4px;font-size:30px}.sub{margin:0 0 24px;color:#4b5563}
.box{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:26px;margin-bottom:18px;box-shadow:0 1px 4px #0000000d;overflow-x:auto}.box h3{margin-top:0}
.isi{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;align-items:end}
label{font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em}
input,select{width:100%;margin-top:6px;padding:12px 14px;border:1px solid #e5e7eb;border-radius:10px;background:#f9fafb;font:400 15px "Segoe UI",system-ui,sans-serif}
button{padding:12px 20px;border:0;border-radius:10px;background:#155dfc;color:#fff;font:inherit;font-weight:700;cursor:pointer}button.merah{background:#dc2626;padding:6px 12px}
table{border-collapse:collapse;width:100%}th{font-size:12px;text-transform:uppercase;color:#6b7280}th,td{padding:11px 10px;border-bottom:1px solid #f1f2f4;text-align:left;white-space:nowrap}td a{display:inline-block;background:#155dfc;color:#fff;text-decoration:none;font-weight:700;padding:6px 12px;border-radius:10px;margin-right:8px}
td a.cetak{background:#10b981}
.kartu{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}.kartu b{font-size:25px;display:block;margin-top:6px}
.login{max-width:420px;margin:0 auto;padding:120px 24px 32px;position:relative}
.garis{position:absolute;top:0;right:0;width:300px;max-width:80%}
.logo{display:block;width:290px;margin:0 auto 12px}.nama{text-align:center;font-weight:800;color:#0f346c;font-size:19px;margin-bottom:36px}.nama small{display:block;font-size:12px;font-weight:400;color:#6b7280}
.login h1{color:#0f346c}.login input{margin:0 0 14px;padding:17px 18px;background:#fff;border-color:#767b83;border-radius:8px}
.sandi{position:relative}.sandi input{padding-right:56px}.sandi button{position:absolute;right:6px;top:7px;background:none;color:#4b5563;padding:8px 12px}
.sandi input::-ms-reveal,.sandi input::-ms-clear{display:none}
.login .masuk{width:100%;margin-top:8px;padding:16px;background:#0047ab}.salah{color:#b91c1c}
.merek{display:flex;align-items:center;gap:12px;padding:18px 20px;font-size:17px;line-height:1.2}.logomini{width:46px;flex:none}
main{background:linear-gradient(180deg,#eef3ff 0,#f8f9fb 260px)}h1{color:#0f346c}
.stat{position:relative;color:#fff;border-radius:16px;padding:20px 22px;font-weight:600;overflow:hidden;box-shadow:0 6px 16px #0000001f}
.stat b{display:block;font-size:22px;margin-top:8px;white-space:nowrap}.stat span{position:absolute;right:12px;bottom:8px;font-size:34px;opacity:.3}
.biru{background:linear-gradient(135deg,#155dfc,#0a3fb8)}.ungu{background:linear-gradient(135deg,#8b5cf6,#5b21b6)}.hijau{background:linear-gradient(135deg,#10b981,#047857)}.oranye{background:linear-gradient(135deg,#f59e0b,#c2410c)}
.dua{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;margin-top:18px}.dua .box{margin:0}
.bar{display:grid;grid-template-columns:44px 1fr 120px;gap:10px;align-items:center;margin:12px 0}.bar div{background:#eef2f7;border-radius:99px;height:14px}.bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#155dfc,#60a5fa)}.bar em{font-style:normal;font-size:13px;text-align:right}
small{color:#6b7280}tr:hover td{background:#f8fafc}
.cap{display:flex;gap:12px;align-items:center;margin-top:6px}.cap img{height:52px;border:1px solid #e5e7eb;border-radius:10px}.cap input{margin:0;flex:1;text-transform:uppercase}
.segar{display:grid;place-items:center;width:52px;height:52px;border-radius:10px;background:#f3f4f6;font-size:22px;text-decoration:none;color:#374151}
.atas,.tirai,.bawah{display:none}
@media(max-width:760px){
.atas{display:flex;align-items:center;gap:12px;position:fixed;top:0;left:0;right:0;height:60px;padding:0 14px;background:#fff;box-shadow:0 1px 6px #0000001a;z-index:30}
.atas button{width:auto;padding:8px 12px;background:#f3f4f6;color:#111827;font-size:22px;line-height:1}
.atas img{width:40px;height:40px;flex:none}
.atas b{font-size:15px;color:#0f346c;line-height:1.15}.atas small{display:block;font-size:11px;font-weight:400;color:#6b7280}
aside{top:60px;bottom:64px;width:280px;transform:translateX(-105%);transition:transform .25s;z-index:25;box-shadow:4px 0 16px #0003}
body.buka aside{transform:none}
.merek{display:none}
.tirai{position:fixed;inset:60px 0 64px 0;background:#0008;backdrop-filter:blur(2px);z-index:20}body.buka .tirai{display:block}
.bawah{display:flex;position:fixed;left:0;right:0;bottom:0;height:64px;background:#fff;border-top:1px solid #e5e7eb;z-index:30}
.bawah a{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;font-size:11px;font-weight:600;color:#6b7280;text-decoration:none;border-top:3px solid transparent}
.bawah a span{font-size:20px;line-height:1}.bawah a.on{color:#155dfc;background:#eff6ff;border-top-color:#155dfc}
main{margin:0;padding:76px 16px 80px}h1{font-size:24px}.box{padding:16px;border-radius:12px}
.dua{grid-template-columns:1fr}.cap input{flex:1 1 100%}.cap{flex-wrap:wrap}
.login{padding-top:90px}
}
</style></head><body<?= $masuk ? '' : ' style="background:#fff"' ?>>
<?php if (!$masuk): ?>
<div class="login">
<svg class="garis" viewBox="0 0 300 130" fill="none" stroke="#9ca3af" stroke-width=".6"><?php for ($i=0;$i<9;$i++): ?><path d="M<?= $i*9 ?> 0 C <?= 70+$i*3 ?> <?= 150-$i*9 ?>, 170 <?= 110-$i*9 ?>, 300 <?= 70-$i*8 ?>"/><?php endfor ?></svg>
<img class="logo" src="img/logo_1.png" alt="Logo">
<div class="nama">SIM Pajak Kendaraan<small>Sistem Informasi Pajak Kendaraan</small></div>
<h1>Selamat Datang 👋</h1><p class="sub">Silakan masuk menggunakan akun superadmin Anda</p>
<?php if ($pesan): ?><p class="salah"><?= e($pesan) ?></p><?php endif ?>
<form method="post"><input name="user" placeholder="Masukkan Username" aria-label="Username" required>
<div class="sandi"><input id="pass" name="pass" type="password" placeholder="Masukkan Kata Sandi" aria-label="Kata sandi" required>
<button type="button" aria-label="Tampilkan kata sandi" onclick="var p=document.getElementById('pass');p.type=p.type==='password'?'text':'password'">👁</button></div>
<button class="masuk">Masuk</button></form></div>
<?php else: ?>
<?php
$ikon = ['dashboard'=>'🏠','info'=>'🚗','wajib_pajak'=>'👤','kendaraan'=>'🚙','jenis_kendaraan'=>'🏷️','tarif'=>'💲','petugas'=>'🧑‍💼','penetapan_pajak'=>'🧾','pembayaran'=>'💳','laporan'=>'📊'];
$menu = ['dashboard'=>'Beranda','info'=>'Info PKB'] + array_map(fn($v) => $v[0], $T) + ['laporan'=>'Laporan'];
$aktif = isset($menu[$page]) ? $page : 'dashboard';
?>
<header class="atas"><button type="button" aria-label="Menu" onclick="document.body.classList.toggle('buka')">&#9776;</button>
<img src="img/logo-icon.png" alt="SIVAKTA">
<b>SIVAKTA<small>Sistem Informasi Pajak Kendaraan</small></b></header>
<div class="tirai" onclick="document.body.classList.remove('buka')"></div>
<nav class="bawah"><?php foreach (['dashboard'=>'Beranda','info'=>'Info PKB','kendaraan'=>'Kendaraan','pembayaran'=>'Bayar','laporan'=>'Laporan'] as $n => $v): ?><a href="?p=<?= $n ?>" class="<?= $aktif===$n?'on':'' ?>"><span><?= $ikon[$n] ?></span><?= $v ?></a><?php endforeach ?></nav>
<aside><div class="merek"><img class="logomini" src="img/logo-icon.png" alt="SIVAKTA">
<path d="M28 68v-10l9-3 9-13h28l11 13 8 3v10z" fill="#fff"/><circle cx="43" cy="70" r="8" fill="#fbbf24"/><circle cx="78" cy="70" r="8" fill="#fbbf24"/></svg>
<div>SIVAKTA<small>Sistem Informasi Pajak Kendaraan</small></div></div>
<div class="menu"><?php foreach ($menu as $n => $v): ?><a href="?p=<?= $n ?>" class="<?= $aktif===$n?'on':'' ?>"><i><?= $ikon[$n] ?></i><?= $v ?></a><?php endforeach ?></div>
<form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button name="keluar">Keluar</button></form></aside>
<main><div class="isiMain">
<h1><?= $aktif==='info' ? 'Info Pajak Kendaraan Bermotor' : $menu[$aktif] ?></h1>
<p class="sub"><?= ['dashboard'=>'Ringkasan data pajak kendaraan','info'=>'Cek status pajak kendaraan Anda (PKB) secara online','laporan'=>'Laporan Data tunggakan dan kepemilikan kendaraan'][$aktif] ?? 'Kelola data ' . strtolower($menu[$aktif]) ?></p>
<?php if ($pesan): ?><div class="box"><?= e($pesan) ?></div><?php endif ?>
    <?php if ($page === 'info'):
    $nopol = strtoupper(trim($_POST['nopol'] ?? ''));
    $rangka = strtoupper(trim($_POST['rangka'] ?? ''));
    $hasil = []; $err = '';
    if ($post && $nopol !== '') {
        if (!hash_equals($csrf, $_POST['csrf'] ?? '') || !cekCaptcha($_POST['captcha'] ?? '', $_POST['ctoken'] ?? '')) $err = 'Kode captcha salah atau kedaluwarsa. Coba lagi.';
        elseif (!preg_match('/^[A-Z0-9]{5}$/', $rangka)) $err = 'No. rangka diisi 5 karakter terakhir.';
        else {
            $hasil = q("SELECT w.nama, k.merek, j.nama_jenis, p.tahun_pajak, p.jatuh_tempo, p.pokok_pkb + p.pokok_swdkllj AS pokok,
                COALESCE(b.denda, IF(CURDATE() > p.jatuh_tempo, p.pokok_pkb * 0.02 * LEAST(TIMESTAMPDIFF(MONTH,p.jatuh_tempo,CURDATE())+1,24) + t.denda_swdkllj, 0)) AS denda,
                b.id_pembayaran FROM kendaraan k JOIN wajib_pajak w USING(id_wp) JOIN jenis_kendaraan j USING(id_jenis) JOIN tarif t USING(id_jenis)
                JOIN penetapan_pajak p USING(id_kendaraan) LEFT JOIN pembayaran b USING(id_penetapan) WHERE k.no_polisi=? AND RIGHT(k.no_rangka,5)=? ORDER BY p.tahun_pajak DESC", [$nopol, $rangka]);
            if (!$hasil) $err = 'Data tidak ditemukan. Periksa nomor polisi dan 5 karakter terakhir no. rangka.';
        }
    }
    [$ctoken, $cgambar] = captcha();
    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'); ?>
<div class="box"><form method="post" action="?p=info">
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="ctoken" value="<?= $ctoken ?>">
<div class="isi">
<label>Nomor Polisi<input name="nopol" placeholder="L 1004 AB" value="<?= e($nopol) ?>" required></label>
<label>No. Rangka (5 karakter terakhir)<input name="rangka" placeholder="00004" maxlength="5" value="<?= e($rangka) ?>" required></label>
</div>
<label style="display:block;margin-top:20px">Verifikasi Keamanan</label>
<div class="cap"><img src="<?= $cgambar ?>" alt="Kode captcha"><a class="segar" href="?p=info" title="Muat ulang kode">&#x21bb;</a>
<input name="captcha" placeholder="KODE CAPTCHA" autocomplete="off" maxlength="4" required></div>
<button style="margin-top:20px">🔍 Cari Data</button></form></div>
<?php if ($err): ?><div class="box"><?= e($err) ?></div><?php endif ?>
<?php if ($hasil): ?><div class="box"><h3><?= e($nopol) ?> &middot; <?= e($hasil[0]['merek']) ?> (<?= e($hasil[0]['nama_jenis']) ?>)</h3><p>Pemilik: <?= e($hasil[0]['nama']) ?></p>
<table><tr><th>Tahun</th><th>Jatuh Tempo</th><th>Pokok</th><th>Denda</th><th>Total</th><th>Status</th></tr>
<?php foreach ($hasil as $h): ?><tr><td><?= $h['tahun_pajak'] ?></td><td><?= $h['jatuh_tempo'] ?></td><td><?= $rp($h['pokok']) ?></td><td><?= $rp($h['denda']) ?></td><td><?= $rp($h['pokok'] + $h['denda']) ?></td><td><?= $h['id_pembayaran'] ? '✅ Lunas' : '⚠️ Belum Bayar' ?></td></tr><?php endforeach ?>
</table></div><?php endif ?>
<?php elseif ($page === 'laporan'):
    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $tunggak = q("SELECT k.no_polisi, w.nama, COUNT(*) AS jumlah_tagihan, MIN(p.jatuh_tempo) AS tunggakan_terlama,
        SUM(p.pokok_pkb + p.pokok_swdkllj) AS total_pokok,
        SUM(p.pokok_pkb * 0.02 * LEAST(TIMESTAMPDIFF(MONTH, p.jatuh_tempo, CURDATE()) + 1, 24) + t.denda_swdkllj) AS akumulasi_denda
        FROM penetapan_pajak p JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan JOIN wajib_pajak w ON w.id_wp = k.id_wp JOIN tarif t ON t.id_jenis = k.id_jenis
        LEFT JOIN pembayaran b ON b.id_penetapan = p.id_penetapan
        WHERE b.id_pembayaran IS NULL AND p.jatuh_tempo < CURDATE()
        GROUP BY k.id_kendaraan, k.no_polisi, w.nama
        HAVING MIN(p.jatuh_tempo) < DATE_SUB(CURDATE(), INTERVAL 1 YEAR) ORDER BY akumulasi_denda DESC");
    $banyak = q("SELECT w.nama, COUNT(*) AS jumlah_kendaraan, GROUP_CONCAT(k.no_polisi ORDER BY k.no_polisi SEPARATOR ', ') AS daftar
        FROM wajib_pajak w JOIN kendaraan k ON k.id_wp = w.id_wp GROUP BY w.id_wp, w.nama HAVING COUNT(*) > 2"); ?>
<div class="box"><h3>Kendaraan menunggak lebih dari 1 tahun</h3>
<table><tr><th>No. Polisi</th><th>Pemilik</th><th>Tagihan</th><th>Tunggakan Terlama</th><th>Total Pokok</th><th>Akumulasi Denda</th></tr>
<?php foreach ($tunggak as $r): ?><tr><td><?= e($r['no_polisi']) ?></td><td><?= e($r['nama']) ?></td><td><?= $r['jumlah_tagihan'] ?></td><td><?= $r['tunggakan_terlama'] ?></td><td><?= $rp($r['total_pokok']) ?></td><td><?= $rp($r['akumulasi_denda']) ?></td></tr><?php endforeach ?>
<?php if (!$tunggak): ?><tr><td colspan="6">Tidak ada data.</td></tr><?php endif ?></table>
<small>Denda dihitung 2% x PKB per bulan telat (maks. 24 bulan) + denda SWDKLLJ.</small></div>
<div class="box"><h3>Wajib pajak dengan lebih dari 2 kendaraan</h3>
<table><tr><th>Nama</th><th>Jumlah</th><th>Nomor Polisi</th></tr>
<?php foreach ($banyak as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= $r['jumlah_kendaraan'] ?></td><td><?= e($r['daftar']) ?></td></tr><?php endforeach ?>
<?php if (!$banyak): ?><tr><td colspan="3">Tidak ada data.</td></tr><?php endif ?></table></div>
<?php elseif (!isset($T[$page])):
    $s = q('SELECT (SELECT COUNT(*) FROM wajib_pajak) wp, (SELECT COUNT(*) FROM kendaraan) kd, (SELECT COALESCE(SUM(total_bayar),0) FROM pembayaran) terima, (SELECT COUNT(*) FROM penetapan_pajak WHERE id_penetapan NOT IN (SELECT id_penetapan FROM pembayaran)) belum')[0];
    $thn = q('SELECT YEAR(tanggal_bayar) t, SUM(total_bayar) n FROM pembayaran GROUP BY 1 ORDER BY 1');
    $maks = max(array_merge([1], array_map(fn($r) => (float) $r['n'], $thn)));
    $akhir = q('SELECT b.tanggal_bayar, k.no_polisi, w.nama, b.total_bayar FROM pembayaran b JOIN penetapan_pajak p USING(id_penetapan) JOIN kendaraan k USING(id_kendaraan) JOIN wajib_pajak w USING(id_wp) ORDER BY b.tanggal_bayar DESC, b.id_pembayaran DESC LIMIT 5');
    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'); ?>
<div class="kartu">
<div class="stat biru"><span>👤</span>Wajib Pajak<b><?= $s['wp'] ?></b></div>
<div class="stat ungu"><span>🚗</span>Kendaraan<b><?= $s['kd'] ?></b></div>
<div class="stat hijau"><span>💰</span>Total Penerimaan<b><?= $rp($s['terima']) ?></b></div>
<div class="stat oranye"><span>⚠️</span>Tagihan Belum Dibayar<b><?= $s['belum'] ?></b></div>
</div>
<div class="dua">
<div class="box"><h3>Penerimaan per Tahun</h3>
<?php foreach ($thn as $r): ?><div class="bar"><span><?= $r['t'] ?></span><div><i style="width:<?= max(3, round($r['n'] / $maks * 100)) ?>%"></i></div><em><?= $rp($r['n']) ?></em></div><?php endforeach ?></div>
<div class="box"><h3>Pembayaran Terakhir</h3><table>
<?php foreach ($akhir as $r): ?><tr><td><?= e($r['no_polisi']) ?><br><small><?= e($r['nama']) ?></small></td><td style="text-align:right"><?= $rp($r['total_bayar']) ?><br><small><?= e($r['tanggal_bayar']) ?></small></td></tr><?php endforeach ?></table></div>
</div>
<?php else:
    [$judul, $pk, $kolom] = $T[$page];
    $edit = isset($_GET['edit']) ? (q("SELECT * FROM $page WHERE $pk=?", [$_GET['edit']])[0] ?? []) : [];
    $opsi = [];
    foreach ($kolom as $k => $c) {
        if ($c[1] === 'select') { $opsi[$k] = []; foreach (q($c[2]) as $r) { [$a, $b] = array_values($r); $opsi[$k][$a] = $b; } }
        if ($c[1] === 'enum') $opsi[$k] = array_combine($c[2], $c[2]);
    } ?>
<div class="box"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> <?= $judul ?></h3>
<form method="post" class="isi"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= e($edit[$pk] ?? '') ?>">
<?php foreach ($kolom as $k => $c): $v = $_POST[$k] ?? $edit[$k] ?? ''; ?>
<label><?= $c[0] ?>
<?php if (isset($opsi[$k])): ?><select name="<?= $k ?>" required><option value="">- pilih -</option>
<?php foreach ($opsi[$k] as $a => $b): ?><option value="<?= e($a) ?>" <?= (string)$a===(string)$v?'selected':'' ?>><?= e($b) ?></option><?php endforeach ?></select>
<?php else: ?><input name="<?= $k ?>" type="<?= $c[1] ?>" value="<?= e($v) ?>" <?= in_array($k, ['no_hp','no_referensi']) ? '' : 'required' ?>><?php endif ?>
</label>
<?php endforeach ?>
<button>Simpan</button></form></div>
<?php
    $rows = q("SELECT * FROM $page ORDER BY $pk DESC");
    $label = array_map(fn($c) => $c[0], $kolom) + ['pokok_pkb'=>'Pokok PKB', 'pokok_swdkllj'=>'Pokok SWDKLLJ', 'pokok'=>'Pokok', 'denda'=>'Denda', 'total_bayar'=>'Total Bayar']; ?>
<div class="box"><table><tr><?php foreach (array_keys($rows[0] ?? []) as $k): ?><th><?= e($label[$k] ?? 'ID') ?></th><?php endforeach ?><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?><tr>
<?php foreach ($r as $k => $v): ?><td><?= e($opsi[$k][$v] ?? $v) ?></td><?php endforeach ?>
    <td><a href="?p=<?= $page ?>&edit=<?= $r[$pk] ?>">Ubah</a><?php if ($page === 'pembayaran'): ?><a class="cetak" href="?p=cetak&id=<?= $r[$pk] ?>" target="_blank">Cetak</a><?php endif ?>
<form method="post" style="display:inline" onsubmit="return confirm('Hapus data ini?')"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="merah" name="hapus" value="<?= $r[$pk] ?>">Hapus</button></form></td>
</tr><?php endforeach ?></table></div>
<?php endif ?>
</div></main>
<?php endif ?>
</body></html>
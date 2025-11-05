<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// === KONFIG DB (samakan!) ===
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db   = 'KritikSaran';   // <- nama database kamu

// Boleh nyalakan saat debug
error_reporting(E_ALL); ini_set('display_errors','1');

$mysqli = @new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_error) {
  http_response_code(500);
  echo json_encode(['status'=>'err','error'=>'Koneksi DB gagal: '.$mysqli->connect_error]);
  exit;
}
$mysqli->set_charset('utf8mb4');

// Ambil data
$nama   = trim($_POST['nama']   ?? '');
$email  = trim($_POST['email']  ?? '');
$subjek = trim($_POST['subjek'] ?? '');
$pesan  = trim($_POST['pesan']  ?? '');
$rating = trim($_POST['rating'] ?? '');
$sumber = 'about-us';

// Validasi
$err=[];
if (mb_strlen($nama) < 2) $err[]='Nama minimal 2 karakter.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[]='Email tidak valid.';
if (mb_strlen($subjek) < 3) $err[]='Subjek minimal 3 karakter.';
if (mb_strlen($pesan) < 10) $err[]='Pesan minimal 10 karakter.';
if ($rating !== '' && !in_array($rating, ['1','2','3','4','5'], true)) $err[]='Rating tidak valid.';
if ($err) { http_response_code(422); echo json_encode(['status'=>'err','error'=>implode(' ', $err)]); exit; }

// Cek tabel ada (case-sensitive di Linux)
$tbl = 'KritiknSaran';  // <- nama tabel kamu
$check = $mysqli->query("SHOW TABLES LIKE '{$mysqli->real_escape_string($tbl)}'");
if (!$check || $check->num_rows === 0) {
  http_response_code(500);
  echo json_encode(['status'=>'err','error'=>"Tabel '{$tbl}' tidak ditemukan (cek huruf besar-kecil)."]);
  exit;
}

// Insert
$stmt = $mysqli->prepare("
  INSERT INTO {$tbl} (nama, email, subjek, pesan, rating, sumber, ip_address, user_agent)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['status'=>'err','error'=>'Prepare gagal: '.$mysqli->error]);
  exit;
}
$ip  = $_SERVER['REMOTE_ADDR'] ?? '';
$ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$rating_int = ($rating === '') ? null : (int)$rating;

if (!$stmt->bind_param('ssssisss', $nama, $email, $subjek, $pesan, $rating_int, $sumber, $ip, $ua)) {
  http_response_code(500);
  echo json_encode(['status'=>'err','error'=>'Bind gagal: '.$stmt->error]);
  exit;
}

if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['status'=>'err','error'=>'Execute gagal: '.$stmt->error]);
  exit;
}

echo json_encode(['status'=>'ok']);

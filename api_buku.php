<?php
/**
 * Endpoint JSON untuk e-catalog (live search + filter kategori).
 * Parameter GET: q, kategori, hal, per, tersedia
 */
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!pengguna()) {
    http_response_code(401);
    echo json_encode(['galat' => 'Belum masuk.']);
    exit;
}

$q         = trim((string) ($_GET['q'] ?? ''));
$kategori  = (int) ($_GET['kategori'] ?? 0);
$hal       = max(1, (int) ($_GET['hal'] ?? 1));
$per       = min(50, max(1, (int) ($_GET['per'] ?? BUKU_PER_MUAT)));
$tersedia  = !empty($_GET['tersedia']);

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.isbn LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($kategori > 0) {
    $where[] = 'b.kategori_id = :kategori';
    $params[':kategori'] = $kategori;
}
if ($tersedia) {
    $where[] = 'b.stok_tersedia > 0';
}
$w = implode(' AND ', $where);

try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM buku b WHERE $w");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $offset = ($hal - 1) * $per;
    $st = $pdo->prepare(
        "SELECT b.id, b.judul, b.penulis, b.penerbit, b.tahun, b.isbn, b.deskripsi,
                b.stok_total, b.stok_tersedia,
                k.nama_kategori, k.kode_rak, k.warna
         FROM buku b
         INNER JOIN kategori k ON k.id = b.kategori_id
         WHERE $w
         ORDER BY b.judul ASC
         LIMIT " . (int) $per . ' OFFSET ' . (int) $offset
    );
    $st->execute($params);
    $data = array_map(static function (array $r): array {
        $r['id'] = (int) $r['id'];
        $r['tahun'] = $r['tahun'] !== null ? (int) $r['tahun'] : null;
        $r['stok_total'] = (int) $r['stok_total'];
        $r['stok_tersedia'] = (int) $r['stok_tersedia'];
        return $r;
    }, $st->fetchAll());

    echo json_encode([
        'data'     => $data,
        'total'    => $total,
        'halaman'  => $hal,
        'ada_lagi' => ($offset + count($data)) < $total,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('api_buku: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['galat' => 'Katalog gagal dimuat.']);
}

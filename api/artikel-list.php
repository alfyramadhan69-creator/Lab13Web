<?php
require_once __DIR__ . '/../class/Database.php';
ob_start('ob_gzhandler');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

try {
    $db = new Database();

    $keyword = trim($_GET['q'] ?? '');
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    $perPage = 10;

    // Perbaikan 1: %, _ dan \ dicari sebagai teks biasa
    $like = '%' . strtr($keyword, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';

    $total = $db->countArticles($like);
    $totalPages = (int) ceil($total / $perPage);

    // Perbaikan 2: halaman dibatasi antara 1 dan halaman terakhir
    $page = ($page && $page > 0) ? $page : 1;
    $page = min($page, max(1, $totalPages));
    $offset = ($page - 1) * $perPage;

    $items = $db->searchArticles($like, $perPage, $offset);

    echo json_encode([
        'success' => true,
        'data' => $items,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan saat mengambil data.'
    ]);
}
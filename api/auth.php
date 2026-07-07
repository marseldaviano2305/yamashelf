<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? '';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($action) {

    // ── REGISTER ──────────────────────────────────────────────
    case 'register':
        $wajib = ['nama_lengkap','email','password','no_whatsapp','prodi','angkatan'];
        foreach ($wajib as $k) {
            if (empty($body[$k])) {
                http_response_code(422);
                echo json_encode(['error' => "Field '$k' wajib diisi."]);
                exit;
            }
        }
        if (!filter_var($body['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['error' => 'Format email tidak valid.']);
            exit;
        }
        // Khusus untuk mahasiswa Universitas Yatsi Madani — wajib email kampus.
        if (!preg_match('/@uym\.ac\.id$/i', $body['email'])) {
            http_response_code(422);
            echo json_encode(['error' => 'Pendaftaran hanya untuk email kampus (@uym.ac.id).']);
            exit;
        }
        if (strlen($body['password']) < 8) {
            http_response_code(422);
            echo json_encode(['error' => 'Kata sandi minimal 8 karakter.']);
            exit;
        }
        $hasil = register_mahasiswa($body);
        if ($hasil['success']) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => $hasil['message']]);
        } else {
            http_response_code(409);
            echo json_encode(['error' => $hasil['message']]);
        }
        break;

    // ── LOGIN ─────────────────────────────────────────────────
    case 'login':
        if (empty($body['email']) || empty($body['password'])) {
            http_response_code(422);
            echo json_encode(['error' => 'Email dan kata sandi wajib diisi.']);
            exit;
        }
        $hasil = login_mahasiswa($body['email'], $body['password']);
        http_response_code($hasil['success'] ? 200 : 401);
        echo json_encode($hasil);
        break;

    // ── LOGOUT ────────────────────────────────────────────────
    case 'logout':
        $token = ambil_token_dari_header();
        if ($token) logout($token);
        echo json_encode(['success' => true, 'message' => 'Berhasil keluar.']);
        break;

    // ── LUPA PASSWORD: kirim email token ──────────────────────
    case 'lupa_password':
        if (empty($body['email'])) {
            http_response_code(422);
            echo json_encode(['error' => 'Email wajib diisi.']);
            exit;
        }
        $hasil = kirim_reset_password($body['email']);
        echo json_encode(['success' => true, 'message' => $hasil['message']]);
        break;

    // ── RESET PASSWORD: ganti password dengan token ────────────
    case 'reset_password':
        if (empty($body['token']) || empty($body['password_baru'])) {
            http_response_code(422);
            echo json_encode(['error' => 'Token dan kata sandi baru wajib diisi.']);
            exit;
        }
        if (strlen($body['password_baru']) < 8) {
            http_response_code(422);
            echo json_encode(['error' => 'Kata sandi minimal 8 karakter.']);
            exit;
        }
        $hasil = proses_reset_password($body['token'], $body['password_baru']);
        if ($hasil['success']) {
            echo json_encode(['success' => true, 'message' => $hasil['message']]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => $hasil['message']]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Action tidak dikenali.']);
}

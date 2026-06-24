<?php
// api.php – Backend sederhana Crave Bakery
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

$host = 'localhost';
$db   = 'crave_bakery';
$user = 'root';      // user MySQL (default XAMPP: root)
$pass = '';          // password MySQL (default XAMPP: kosong)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['error' => 'Koneksi DB gagal: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// === LOGIN ===
if($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND aktif = 1");
    // Catatan: kolom 'aktif' opsional, hapus jika tidak ada
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($user && password_verify($password, $user['password'])) {
        echo json_encode(['success' => true, 'nama' => $user['nama'], 'role' => $user['role']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Username atau password salah']);
    }
    exit;
}

// === AMBIL PRODUK ===
if($action === 'get_products') {
    $stmt = $pdo->query("SELECT * FROM products WHERE aktif = 1 ORDER BY nama");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// === SIMPAN TRANSAKSI ===
if($action === 'save_transaction') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO transactions 
            (no_transaksi, user_id, subtotal, diskon_pct, diskon_rp, pajak, total, dibayar, kembalian, catatan)
            VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $data['no_transaksi'], $data['user_id'], $data['subtotal'],
            $data['diskon_pct'], $data['diskon_rp'], $data['pajak'],
            $data['total'], $data['dibayar'], $data['kembalian'], $data['catatan']
        ]);
        $trxId = $pdo->lastInsertId();
        
        $stmtItem = $pdo->prepare("INSERT INTO transaction_items 
            (transaction_id, product_id, nama_produk, harga, qty, subtotal)
            VALUES (?,?,?,?,?,?)");
        foreach($data['items'] as $item) {
            $stmtItem->execute([
                $trxId, $item['id'], $item['nama'], 
                $item['harga'], $item['qty'], $item['harga'] * $item['qty']
            ]);
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'transaction_id' => $trxId]);
    } catch(Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['error' => 'Action tidak dikenal']);
?>
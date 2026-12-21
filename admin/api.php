<?php
/**
 * Admin AJAX API Endpoints
 * Protected by admin session
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$pdo = getDBConnection();
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'update_status':
        $id = intval($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $allowed = ['new', 'in_progress', 'replied', 'archived'];
        
        if ($id <= 0 || !in_array($status, $allowed)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE inquiries SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
        echo json_encode(['status' => 'success', 'message' => 'Status updated successfully']);
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = :id");
        $stmt->execute([':id' => $id]);
        echo json_encode(['status' => 'success', 'message' => 'Inquiry deleted successfully']);
        break;

    case 'get_inquiry':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM inquiries WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            // Auto mark as in_progress if still new
            if ($row['status'] === 'new') {
                $upd = $pdo->prepare("UPDATE inquiries SET status = 'in_progress' WHERE id = :id");
                $upd->execute([':id' => $id]);
                $row['status'] = 'in_progress';
            }
            echo json_encode(['status' => 'success', 'data' => $row]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Inquiry not found']);
        }
        break;

    case 'export_csv':
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="radinfotec_inquiries_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        // Add UTF-8 BOM for Excel
        fputs($output, "\xEF\xBB\xBF");
        
        fputcsv($output, ['ID', 'Date', 'Full Name', 'Email', 'Country Code', 'Phone', 'Service', 'Status', 'IP Address', 'Message']);
        
        $stmt = $pdo->query("SELECT id, created_at, full_name, email, country_code, phone, service, status, ip_address, message FROM inquiries ORDER BY id DESC");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
        break;
}
?>
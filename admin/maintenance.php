<?php
require_once '../sercet/config.php';

// Simple authentication for maintenance operations
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Unauthorized access');
}

setSecurityHeaders();

// Handle maintenance actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    $result = ['success' => false, 'message' => ''];
    
    switch ($action) {
        case 'backup':
            $backup_dir = DATA_DIR . '/backups';
            if (!file_exists($backup_dir)) {
                mkdir($backup_dir, 0755, true);
            }
            
            $backup_file = $backup_dir . '/backup_' . date('Y-m-d_H-i-s') . '.json';
            $visitors = readJsonFile(VISITORS_FILE);
            
            if (writeJsonFile($backup_file, $visitors)) {
                $result['success'] = true;
                $result['message'] = "Backup created successfully";
            } else {
                $result['message'] = "Failed to create backup";
            }
            break;
            
        case 'cleanup':
            $days = (int)($_POST['days'] ?? 365);
            if (cleanOldData($days)) {
                $result['success'] = true;
                $result['message'] = "Old data cleaned successfully";
            } else {
                $result['message'] = "Failed to clean old data";
            }
            break;
            
        case 'export':
            $visitors = readJsonFile(VISITORS_FILE);
            $csv_content = "IP Address,User Agent,Visit Time,Page Visited,Referrer\n";
            
            foreach ($visitors as $visitor) {
                // Decrypt sensitive data for export
                $ip_address = '';
                $user_agent = '';
                $referrer = '';
                
                // Handle both encrypted and legacy formats
                if (isset($visitor['ip_encrypted'])) {
                    $ip_address = decryptData($visitor['ip_encrypted']) ?: 'Encrypted';
                } elseif (isset($visitor['ip_address'])) {
                    $ip_address = $visitor['ip_address'];
                }
                
                if (isset($visitor['user_agent_encrypted'])) {
                    $user_agent = decryptData($visitor['user_agent_encrypted']) ?: 'Encrypted';
                } elseif (isset($visitor['user_agent'])) {
                    $user_agent = $visitor['user_agent'];
                }
                
                if (isset($visitor['referrer_encrypted']) && !empty($visitor['referrer_encrypted'])) {
                    $referrer = decryptData($visitor['referrer_encrypted']) ?: 'Encrypted';
                } elseif (isset($visitor['referrer'])) {
                    $referrer = $visitor['referrer'] ?? '';
                }
                
                $csv_content .= sprintf(
                    "\"%s\",\"%s\",\"%s\",\"%s\",\"%s\"\n",
                    $ip_address,
                    $user_agent,
                    $visitor['visit_time'],
                    $visitor['page_visited'],
                    $referrer
                );
            }
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="visitors_export_' . date('Y-m-d') . '.csv"');
            echo $csv_content;
            exit();
    }
    
    echo json_encode($result);
    exit();
}

// Get current statistics
initNoSQLStorage();
$stats = getVisitorStats();
$visitors = readJsonFile(VISITORS_FILE);
$file_size = file_exists(VISITORS_FILE) ? filesize(VISITORS_FILE) : 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صيانة النظام - NoSQL Analytics</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "IBM Plex Sans Arabic", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">صيانة النظام</h1>
                <p class="text-gray-600 mt-2">إدارة بيانات الزوار - NoSQL Storage</p>
            </div>
            <a href="dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
                العودة للوحة التحكم
            </a>
        </div>
    </div>

    <!-- System Information -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">حجم البيانات</h3>
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($file_size / 1024, 2); ?> KB</p>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">إجمالي السجلات</h3>
            <p class="text-2xl font-bold text-green-600"><?php echo number_format(count($visitors)); ?></p>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">النوع</h3>
            <p class="text-2xl font-bold text-purple-600">NoSQL JSON</p>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">حالة التشفير</h3>
            <p class="text-2xl font-bold text-emerald-600">🔒 مُشفر</p>
        </div>
    </div>

    <!-- Maintenance Actions -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">عمليات الصيانة</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <form method="POST">
                <input type="hidden" name="action" value="backup">
                <button type="submit" class="w-full bg-green-600 text-white px-4 py-3 rounded hover:bg-green-700 transition">
                    إنشاء نسخة احتياطية
                </button>
            </form>
            
            <form method="POST">
                <input type="hidden" name="action" value="export">
                <button type="submit" class="w-full bg-blue-600 text-white px-4 py-3 rounded hover:bg-blue-700 transition">
                    تصدير CSV
                </button>
            </form>
            
            <form method="POST">
                <input type="hidden" name="action" value="cleanup">
                <input type="hidden" name="days" value="365">
                <button type="submit" class="w-full bg-orange-600 text-white px-4 py-3 rounded hover:bg-orange-700 transition">
                    تنظيف البيانات القديمة
                </button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
<?php
session_start();
require_once '../sercet/config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Set security headers
setSecurityHeaders();

// Get 404 errors
$error_file = dirname(__DIR__) . '/data/404_errors.json';
$errors = [];
$total_errors = 0;

if (file_exists($error_file)) {
    $content = file_get_contents($error_file);
    $all_errors = json_decode($content, true) ?: [];
    $total_errors = count($all_errors);
    
    // Get recent errors (last 50)
    $errors = array_slice(array_reverse($all_errors), 0, 50);
}

// Handle clear errors action
if (isset($_POST['clear_errors']) && $_POST['clear_errors'] === 'confirm') {
    if (file_exists($error_file)) {
        unlink($error_file);
    }
    header('Location: 404-errors.php?cleared=1');
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير أخطاء 404 - لوحة التحكم</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'IBM Plex Sans Arabic', sans-serif; }
    </style>
</head>
<body class="bg-gray-50" dir="rtl">
    <div class="min-h-screen">
        
        <!-- Header -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center gap-4">
                        <h1 class="text-xl font-semibold text-gray-900">تقرير أخطاء 404</h1>
                        <span class="bg-red-100 text-red-800 text-sm px-2 py-1 rounded-full">
                            <?= $total_errors ?> خطأ مسجل
                        </span>
                    </div>
                    
                    <div class="flex gap-3">
                        <a href="dashboard.php" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">
                            العودة للوحة التحكم
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            
            <?php if (isset($_GET['cleared'])): ?>
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <p class="text-green-800">✅ تم مسح سجل الأخطاء بنجاح</p>
            </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-lg bg-red-100 text-red-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 15.5c-.77.833.192 2.5 1.732 2.5z"></path>
                            </svg>
                        </div>
                        <div class="mr-4">
                            <p class="text-2xl font-bold text-gray-900"><?= $total_errors ?></p>
                            <p class="text-gray-600 text-sm">إجمالي الأخطاء</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-lg bg-orange-100 text-orange-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="mr-4">
                            <p class="text-2xl font-bold text-gray-900"><?= count($errors) ?></p>
                            <p class="text-gray-600 text-sm">الأخطاء الحديثة</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-lg bg-blue-100 text-blue-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="mr-4">
                            <p class="text-2xl font-bold text-gray-900">50</p>
                            <p class="text-gray-600 text-sm">عرض الأحدث</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">إجراءات سريعة</h2>
                    
                    <form method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من مسح جميع سجلات الأخطاء؟')">
                        <button type="submit" name="clear_errors" value="confirm"
                                class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-red-700 transition-colors">
                            مسح جميع الأخطاء
                        </button>
                    </form>
                </div>
            </div>

            <!-- Errors Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">الأخطاء الأخيرة (آخر 50 خطأ)</h2>
                </div>
                
                <?php if (empty($errors)): ?>
                <div class="p-8 text-center">
                    <div class="text-gray-400 mb-4">
                        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <p class="text-gray-600">لا توجد أخطاء مسجلة</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ والوقت</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الرابط المطلوب</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المصدر</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">عنوان IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($errors as $error): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($error['date'] ?? date('Y-m-d H:i:s', $error['timestamp'])) ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <code class="bg-red-50 text-red-700 px-2 py-1 rounded text-xs">
                                        <?= htmlspecialchars($error['requested_url']) ?>
                                    </code>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php if (!empty($error['referrer'])): ?>
                                        <span class="text-blue-600 hover:text-blue-800">
                                            <?= htmlspecialchars(parse_url($error['referrer'], PHP_URL_HOST) ?: $error['referrer']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">مباشر</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($error['ip_address']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
        </main>
    </div>
</body>
</html>
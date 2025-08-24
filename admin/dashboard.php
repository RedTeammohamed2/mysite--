<?php
session_start();
require_once '../sercet/config.php';

// Secure authentication with random password
$admin_username = ADMIN_USERNAME;
$admin_password = ADMIN_PASSWORD; // Strong random password set in config.php

// Basic brute force protection
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt'] = 0;
}

// Reset attempts after 15 minutes
if (time() - $_SESSION['last_attempt'] > 900) {
    $_SESSION['login_attempts'] = 0;
}

// Handle login
if (isset($_POST['login'])) {
    // Check if too many failed attempts
    if ($_SESSION['login_attempts'] >= 5) {
        $error = 'تم حظر الحساب مؤقتاً. حاول مرة أخرى بعد 15 دقيقة.';
    } else if ($_POST['username'] === $admin_username && $_POST['password'] === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['login_attempts'] = 0; // Reset attempts on successful login
        header('Location: dashboard.php');
        exit();
    } else {
        $_SESSION['login_attempts']++;
        $_SESSION['last_attempt'] = time();
        $error = 'بيانات الدخول غير صحيحة. المحاولة ' . $_SESSION['login_attempts'] . ' من 5';
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: dashboard.php');
    exit();
}

// Security headers
setSecurityHeaders();

// Check if user is logged in
$is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

if ($is_logged_in) {
    try {
        // Initialize NoSQL storage
        initNoSQLStorage();
        
        // Get statistics using NoSQL functions
        $stats = getVisitorStats();
        $total_visitors = $stats['total_visitors'];
        $today_visitors = $stats['today_visitors'];
        $week_visitors = $stats['week_visitors'];
        $month_visitors = $stats['month_visitors'];
        
        // Get recent visitors (last 10)
        $recent_visitors = getRecentVisitors(10);
        
        // Get daily statistics for the last 7 days
        $daily_stats = getDailyStats(7);
        
    } catch (Exception $e) {
        $error = 'خطأ في قراءة البيانات';
        error_log("NoSQL error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - إحصائيات الزوار</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "IBM Plex Sans Arabic", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<?php if (!$is_logged_in): ?>
    <!-- Login Form -->
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-gray-900">لوحة التحكم</h1>
                <p class="text-gray-600 mt-2">إحصائيات زوار الموقع</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">اسم المستخدم</label>
                    <input type="text" name="username" id="username" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور</label>
                    <input type="password" name="password" id="password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <button type="submit" name="login" 
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition duration-200">
                    دخول
                </button>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- Dashboard -->
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">لوحة التحكم</h1>
                    <p class="text-gray-600 mt-2">إحصائيات زوار موقع Stockeaseloop</p>
                </div>
                <div class="flex gap-4">
                    <a href="404-errors.php" class="bg-yellow-600 text-white px-4 py-2 rounded-md hover:bg-yellow-700 transition">
                        أخطاء 404
                    </a>
                    <a href="../public/home.html" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 transition">
                        عرض الموقع
                    </a>
                    <a href="?logout=1" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 transition">
                        تسجيل خروج
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white p-6 rounded-lg shadow-md">
                <div class="text-center">
                    <h3 class="text-lg font-semibold mb-2">إجمالي الزوار</h3>
                    <p class="text-3xl font-bold"><?php echo number_format($total_visitors ?? 0); ?></p>
                </div>
            </div>
            
            <div class="bg-gradient-to-r from-green-500 to-green-600 text-white p-6 rounded-lg shadow-md">
                <div class="text-center">
                    <h3 class="text-lg font-semibold mb-2">زوار اليوم</h3>
                    <p class="text-3xl font-bold"><?php echo number_format($today_visitors ?? 0); ?></p>
                </div>
            </div>
            
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6 rounded-lg shadow-md">
                <div class="text-center">
                    <h3 class="text-lg font-semibold mb-2">زوار الأسبوع</h3>
                    <p class="text-3xl font-bold"><?php echo number_format($week_visitors ?? 0); ?></p>
                </div>
            </div>
            
            <div class="bg-gradient-to-r from-orange-500 to-orange-600 text-white p-6 rounded-lg shadow-md">
                <div class="text-center">
                    <h3 class="text-lg font-semibold mb-2">زوار الشهر</h3>
                    <p class="text-3xl font-bold"><?php echo number_format($month_visitors ?? 0); ?></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Visitors -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">آخر الزوار</h2>
                <?php if (!empty($recent_visitors)): ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_visitors as $visitor): ?>
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                <div>
                                    <span class="font-medium text-gray-900">IP: <?php echo htmlspecialchars($visitor['ip_address']); ?></span>
                                </div>
                                <div class="text-sm text-gray-600">
                                    <?php echo htmlspecialchars($visitor['visit_time']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">لا توجد زيارات حتى الآن</p>
                <?php endif; ?>
            </div>

            <!-- Daily Statistics -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">إحصائيات يومية (آخر 7 أيام)</h2>
                <?php if (!empty($daily_stats)): ?>
                    <div class="space-y-3">
                        <?php foreach ($daily_stats as $stat): ?>
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                <span class="font-medium text-gray-900"><?php echo $stat['visit_date']; ?></span>
                                <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold">
                                    <?php echo number_format($stat['count']); ?> زائر
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">لا توجد إحصائيات متاحة</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 text-center text-gray-600">
            <p>لوحة تحكم Stockeaseloop - تم التحديث: <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
    </div>
<?php endif; ?>

</body>
</html>
<?php
session_start();
require_once '../sercet/config.php';

// Set security headers
setSecurityHeaders();

// Log the 404 error for analytics
function log404Error($requested_url, $referrer = '', $user_agent = '') {
    try {
        $error_data = [
            'timestamp' => time(),
            'requested_url' => $requested_url,
            'referrer' => $referrer,
            'user_agent' => $user_agent,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'date' => date('Y-m-d H:i:s')
        ];
        
        $error_file = dirname(__DIR__) . '/data/404_errors.json';
        
        // Read existing errors
        $errors = [];
        if (file_exists($error_file)) {
            $content = file_get_contents($error_file);
            $errors = json_decode($content, true) ?: [];
        }
        
        // Add new error
        $errors[] = $error_data;
        
        // Keep only last 1000 errors to prevent file bloat
        if (count($errors) > 1000) {
            $errors = array_slice($errors, -1000);
        }
        
        // Save errors
        file_put_contents($error_file, json_encode($errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
    } catch (Exception $e) {
        error_log("Error logging 404: " . $e->getMessage());
    }
}

// Get request information
$requested_url = $_SERVER['REQUEST_URI'] ?? '/';
$referrer = $_SERVER['HTTP_REFERER'] ?? '';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Smart URL correction for common typos
$url_corrections = [
    '/public/hoe.html' => '/public/home.html',
    '/hoe.html' => '/public/home.html',
    '/home' => '/public/home.html',
    '/index' => '/',
    '/admin' => '/admin/dashboard.php'
];

// Check if this is a correctable typo
if (isset($url_corrections[$requested_url])) {
    $correct_url = $url_corrections[$requested_url];
    
    // Log the correction
    error_log("URL corrected: $requested_url -> $correct_url");
    
    // Redirect to the correct URL
    header("HTTP/1.1 301 Moved Permanently");
    header("Location: $correct_url");
    exit();
}

// Log the 404 error
log404Error($requested_url, $referrer, $user_agent);

// Set 404 status
http_response_code(404);

// Check if this is an API request or regular page request
$is_api_request = (
    strpos($requested_url, '/api/') !== false ||
    strpos($requested_url, '.json') !== false ||
    isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
);

if ($is_api_request) {
    // Return JSON error for API requests
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => 'Not Found',
        'message' => 'الصفحة أو الموردالمطلوب غير موجود',
        'status_code' => 404,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// For regular page requests, include the beautiful HTML 404 page directly
// This ensures it works even if redirects don't work properly
$error_404_file = __DIR__ . '/404.html';

if (file_exists($error_404_file)) {
    // Read and display the 404 page content
    $content = file_get_contents($error_404_file);
    
    // Add some dynamic information about the missing page
    $requested_page = htmlspecialchars($requested_url);
    $error_info = "<script>console.log('صفحة غير موجودة: $requested_page');</script>";
    $content = str_replace('</body>', $error_info . '</body>', $content);
    
    echo $content;
} else {
    // Fallback if 404.html is missing
    echo '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الصفحة غير موجودة - 404</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
        .error-container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
        h1 { color: #e74c3c; font-size: 72px; margin: 0; }
        h2 { color: #2c3e50; margin: 20px 0; }
        p { color: #7f8c8d; line-height: 1.6; }
        .btn { display: inline-block; background: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 10px; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="error-container">
        <h1>404</h1>
        <h2>عذراً، الصفحة غير موجودة</h2>
        <p>الصفحة التي تبحث عنها قد تكون محذوفة أو منقولة أو غير متاحة حالياً.</p>
        <p>الصفحة المطلوبة: <code>' . htmlspecialchars($requested_url) . '</code></p>
        <a href="/public/home.html" class="btn">العودة للصفحة الرئيسية</a>
        <a href="https://wa.me/+201067593832" class="btn">تواصل معنا</a>
    </div>
</body>
</html>';
}
exit();
?>
<?php
require_once '../sercet/config.php';

// Set security headers
setSecurityHeaders();
header('Content-Type: application/json; charset=utf-8');

// Simple authentication check
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

try {
    // Initialize NoSQL storage
    initNoSQLStorage();
    
    $stats = [];
    
    // Get visitor statistics
    $visitor_stats = getVisitorStats();
    $stats['total_visitors'] = $visitor_stats['total_visitors'];
    $stats['today_visitors'] = $visitor_stats['today_visitors'];
    $stats['week_visitors'] = $visitor_stats['week_visitors'];
    $stats['month_visitors'] = $visitor_stats['month_visitors'];
    
    // Get hourly stats for today
    $visitors = readJsonFile(VISITORS_FILE);
    $today_start = strtotime('today');
    $hourly_stats = array_fill(0, 24, 0);
    
    foreach ($visitors as $visitor) {
        if ($visitor['timestamp'] >= $today_start) {
            $hour = (int)date('H', $visitor['timestamp']);
            $hourly_stats[$hour]++;
        }
    }
    
    // Format hourly data
    $stats['hourly_today'] = [];
    for ($i = 0; $i < 24; $i++) {
        $stats['hourly_today'][] = [
            'hour' => sprintf('%02d', $i),
            'count' => $hourly_stats[$i]
        ];
    }
    
    // Get daily stats for last 30 days
    $stats['daily_stats'] = getDailyStats(30);
    
    // Get top referrers
    $referrer_counts = [];
    foreach ($visitors as $visitor) {
        $referrer = '';
        
        // Handle both encrypted and legacy formats
        if (isset($visitor['referrer_encrypted']) && !empty($visitor['referrer_encrypted'])) {
            $referrer = decryptData($visitor['referrer_encrypted']);
        } elseif (isset($visitor['referrer']) && !empty($visitor['referrer'])) {
            $referrer = $visitor['referrer'];
        }
        
        if (!empty($referrer) && $referrer !== '') {
            $referrer_counts[$referrer] = ($referrer_counts[$referrer] ?? 0) + 1;
        }
    }
    
    // Sort and limit referrers
    arsort($referrer_counts);
    $stats['top_referrers'] = [];
    $count = 0;
    foreach ($referrer_counts as $referrer => $visits) {
        if ($count >= 10) break;
        $stats['top_referrers'][] = [
            'referrer' => $referrer,
            'count' => $visits
        ];
        $count++;
    }
    
    $stats['success'] = true;
    $stats['timestamp'] = date('Y-m-d H:i:s');
    
    echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Data processing error',
        'success' => false,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    error_log("API NoSQL error: " . $e->getMessage());
}
?>
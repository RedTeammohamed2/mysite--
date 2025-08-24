<?php
session_start();
require_once 'sercet/config.php';

// Security headers
setSecurityHeaders();

try {
    // Initialize NoSQL storage
    initNoSQLStorage();
    
    // Migrate any legacy data to encrypted format
    migrateLegacyData();
    
    // Get visitor information
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    
    // Clean and validate IP address
    $ip_address = filter_var($ip_address, FILTER_VALIDATE_IP) ? $ip_address : 'unknown';
    
    // Check if this IP has visited recently (to avoid counting page refreshes)
    if (!hasRecentVisit($ip_address, VISIT_COOLDOWN_HOURS)) {
        // Add new visitor record
        addVisitorRecord($ip_address, $user_agent, $referrer);
    }
    
} catch (Exception $e) {
    // Log error but don't expose to user
    error_log("Visitor tracking error: " . $e->getMessage());
}

// Redirect to public/home.html after tracking
header('Location: public/home.html');
exit();
?>
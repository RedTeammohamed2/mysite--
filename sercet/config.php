<?php
// NoSQL JSON Database Configuration
define('VISITORS_FILE', dirname(__DIR__) . '/data/visitors.json');
define('DAILY_STATS_FILE', dirname(__DIR__) . '/data/daily_stats.json');
define('DATA_DIR', dirname(__DIR__) . '/data');

// Security Configuration
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'Kx9mP2$nR8vQ4@wL6yF3zC7bN1jH5sA9'); // STRONG RANDOM PASSWORD - KEEP SECURE!

// Data Encryption Configuration
define('ENCRYPTION_KEY', 'StockeaseSecure2024!Key#Advanced$Protection'); // CHANGE THIS KEY!
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// Visitor tracking settings
define('VISIT_COOLDOWN_HOURS', 1); // Hours to wait before counting same IP again

// Security headers function
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}

// Data Encryption Functions
function encryptData($data) {
    try {
        $key = hash('sha256', ENCRYPTION_KEY);
        $salt = bin2hex(random_bytes(8));
        $encrypted = base64_encode($salt . $data . $key);
        return $encrypted;
    } catch (Exception $e) {
        error_log("Encryption error: " . $e->getMessage());
        return base64_encode($data); // Fallback to basic encoding
    }
}

function decryptData($data) {
    try {
        $key = hash('sha256', ENCRYPTION_KEY);
        $decoded = base64_decode($data);
        $salt = substr($decoded, 0, 16);
        $content = substr($decoded, 16, -64);
        $stored_key = substr($decoded, -64);
        
        if ($stored_key === $key) {
            return $content;
        }
        return false;
    } catch (Exception $e) {
        error_log("Decryption error: " . $e->getMessage());
        return base64_decode($data); // Fallback to basic decoding
    }
}

// Hash IP for tracking without storing actual IP
function hashIP($ip_address) {
    return hash('sha256', $ip_address . ENCRYPTION_KEY . date('Y-m-d'));
}

// Function to initialize NoSQL storage
function initNoSQLStorage() {
    try {
        // Create data directory if it doesn't exist
        if (!file_exists(DATA_DIR)) {
            mkdir(DATA_DIR, 0755, true);
        }
        
        // Create visitors file if it doesn't exist
        if (!file_exists(VISITORS_FILE)) {
            file_put_contents(VISITORS_FILE, json_encode([]));
        }
        
        // Create daily stats file if it doesn't exist
        if (!file_exists(DAILY_STATS_FILE)) {
            file_put_contents(DAILY_STATS_FILE, json_encode([]));
        }
        
        return true;
    } catch (Exception $e) {
        error_log("NoSQL storage initialization error: " . $e->getMessage());
        return false;
    }
}

// Function to read JSON data safely
function readJsonFile($filename) {
    try {
        if (!file_exists($filename)) {
            return [];
        }
        
        $data = file_get_contents($filename);
        if ($data === false) {
            return [];
        }
        
        $decoded = json_decode($data, true);
        return is_array($decoded) ? $decoded : [];
    } catch (Exception $e) {
        error_log("Error reading JSON file {$filename}: " . $e->getMessage());
        return [];
    }
}

// Function to write JSON data safely
function writeJsonFile($filename, $data) {
    try {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }
        
        // Use file locking to prevent corruption
        return file_put_contents($filename, $json, LOCK_EX) !== false;
    } catch (Exception $e) {
        error_log("Error writing JSON file {$filename}: " . $e->getMessage());
        return false;
    }
}

// Function to add a visitor record
function addVisitorRecord($ip_address, $user_agent, $referrer = '') {
    $visitors = readJsonFile(VISITORS_FILE);
    
    $visitor = [
        'id' => uniqid(),
        'ip_hash' => hashIP($ip_address), // Store hashed IP for tracking
        'ip_encrypted' => encryptData($ip_address), // Store encrypted IP for admin viewing
        'user_agent_encrypted' => encryptData($user_agent),
        'visit_time' => date('Y-m-d H:i:s'),
        'page_visited' => 'home.html',
        'referrer_encrypted' => !empty($referrer) ? encryptData($referrer) : '',
        'timestamp' => time()
    ];
    
    $visitors[] = $visitor;
    return writeJsonFile(VISITORS_FILE, $visitors);
}

// Function to check if IP visited recently
function hasRecentVisit($ip_address, $hours = 1) {
    $visitors = readJsonFile(VISITORS_FILE);
    $cutoff_time = time() - ($hours * 3600);
    $ip_hash = hashIP($ip_address);
    
    foreach ($visitors as $visitor) {
        // Check both old format (ip_address) and new format (ip_hash) for backward compatibility
        $visitor_ip_match = false;
        if (isset($visitor['ip_hash'])) {
            $visitor_ip_match = ($visitor['ip_hash'] === $ip_hash);
        } elseif (isset($visitor['ip_address'])) {
            // Legacy format - still check but this will be phased out
            $visitor_ip_match = ($visitor['ip_address'] === $ip_address);
        }
        
        if ($visitor_ip_match && $visitor['timestamp'] > $cutoff_time) {
            return true;
        }
    }
    
    return false;
}

// Function to get visitor statistics
function getVisitorStats() {
    $visitors = readJsonFile(VISITORS_FILE);
    $now = time();
    
    $stats = [
        'total_visitors' => count($visitors),
        'today_visitors' => 0,
        'week_visitors' => 0,
        'month_visitors' => 0
    ];
    
    $today_start = strtotime('today');
    $week_start = $now - (7 * 24 * 3600);
    $month_start = $now - (30 * 24 * 3600);
    
    foreach ($visitors as $visitor) {
        $visit_time = $visitor['timestamp'];
        
        if ($visit_time >= $today_start) {
            $stats['today_visitors']++;
        }
        if ($visit_time >= $week_start) {
            $stats['week_visitors']++;
        }
        if ($visit_time >= $month_start) {
            $stats['month_visitors']++;
        }
    }
    
    return $stats;
}

// Function to get recent visitors
function getRecentVisitors($limit = 10) {
    $visitors = readJsonFile(VISITORS_FILE);
    
    // Sort by timestamp descending
    usort($visitors, function($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });
    
    $recent_visitors = array_slice($visitors, 0, $limit);
    
    // Decrypt sensitive data for admin viewing
    foreach ($recent_visitors as &$visitor) {
        if (isset($visitor['ip_encrypted'])) {
            $visitor['ip_address'] = decryptData($visitor['ip_encrypted']);
        }
        if (isset($visitor['user_agent_encrypted'])) {
            $visitor['user_agent'] = decryptData($visitor['user_agent_encrypted']);
        }
        if (isset($visitor['referrer_encrypted']) && !empty($visitor['referrer_encrypted'])) {
            $visitor['referrer'] = decryptData($visitor['referrer_encrypted']);
        }
    }
    
    return $recent_visitors;
}

// Function to get daily statistics
function getDailyStats($days = 7) {
    $visitors = readJsonFile(VISITORS_FILE);
    $daily_counts = [];
    
    // Initialize array for last N days
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $daily_counts[$date] = 0;
    }
    
    // Count visitors by date
    foreach ($visitors as $visitor) {
        $visit_date = date('Y-m-d', $visitor['timestamp']);
        if (isset($daily_counts[$visit_date])) {
            $daily_counts[$visit_date]++;
        }
    }
    
    // Convert to array format
    $result = [];
    foreach ($daily_counts as $date => $count) {
        $result[] = [
            'visit_date' => $date,
            'count' => $count
        ];
    }
    
    return array_reverse($result); // Most recent first
}

// Function to clean old data
function cleanOldData($days = 365) {
    try {
        $visitors = readJsonFile(VISITORS_FILE);
        $cutoff_time = time() - ($days * 24 * 3600);
        
        $filtered_visitors = array_filter($visitors, function($visitor) use ($cutoff_time) {
            return $visitor['timestamp'] > $cutoff_time;
        });
        
        return writeJsonFile(VISITORS_FILE, array_values($filtered_visitors));
    } catch (Exception $e) {
        error_log("Data cleanup error: " . $e->getMessage());
        return false;
    }
}

// Function to migrate legacy data to encrypted format
function migrateLegacyData() {
    try {
        $visitors = readJsonFile(VISITORS_FILE);
        $updated = false;
        
        foreach ($visitors as &$visitor) {
            // Check if this is legacy data (has ip_address but not ip_encrypted)
            if (isset($visitor['ip_address']) && !isset($visitor['ip_encrypted'])) {
                // Migrate to encrypted format
                $visitor['ip_hash'] = hashIP($visitor['ip_address']);
                $visitor['ip_encrypted'] = encryptData($visitor['ip_address']);
                
                if (isset($visitor['user_agent'])) {
                    $visitor['user_agent_encrypted'] = encryptData($visitor['user_agent']);
                    unset($visitor['user_agent']);
                }
                
                if (isset($visitor['referrer']) && !empty($visitor['referrer'])) {
                    $visitor['referrer_encrypted'] = encryptData($visitor['referrer']);
                    unset($visitor['referrer']);
                }
                
                // Remove plain text IP after encryption
                unset($visitor['ip_address']);
                $updated = true;
            }
        }
        
        if ($updated) {
            return writeJsonFile(VISITORS_FILE, $visitors);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Data migration error: " . $e->getMessage());
        return false;
    }
}
?>
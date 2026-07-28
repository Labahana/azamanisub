<?php
/**
 * Rate Limiter Class
 *
 * Implements a simple file-based rate limiting mechanism.
 * Throttles requests based on IP address.
 */
class RateLimiter {
    private $storageDir;
    private $limit;
    private $window;

    public function __construct($limit = 60, $window = 60) {
        $this->limit = $limit; // Max requests
        $this->window = $window; // Time window in seconds
        $this->storageDir = __DIR__ . '/../storage/rate_limit/';
        
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }

    public function check($ip) {
        // Periodic cleanup: 1% chance per call, delete files older than 5 min
        if (mt_rand(1, 100) === 1) {
            $this->cleanup();
        }

        $file = $this->storageDir . md5($ip) . '.json';
        $currentTime = time();
        $data = ['start_time' => $currentTime, 'count' => 0];

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            
            // Reset if window has passed
            if ($currentTime - $data['start_time'] > $this->window) {
                $data = ['start_time' => $currentTime, 'count' => 0];
            }
        }

        if ($data['count'] >= $this->limit) {
            return false; // Limit exceeded
        }

        $data['count']++;
        file_put_contents($file, json_encode($data));
        return true;
    }

    private function cleanup() {
        $files = glob($this->storageDir . '*.json');
        if (!$files) return;
        $now = time();
        foreach ($files as $f) {
            if ($now - filemtime($f) > 300) { // Older than 5 minutes
                @unlink($f);
            }
        }
    }
}

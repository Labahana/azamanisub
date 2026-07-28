<?php
// optimize_images.php
// A script to convert all images in public_html/assets/images to WebP

$directory = __DIR__ . '/assets/images';

if (!is_dir($directory)) {
    die("Directory not found: $directory\n");
}

function convertToWebP($sourcePath) {
    $info = getimagesize($sourcePath);
    if (!$info) return false;

    $mime = $info['mime'];
    $image = null;

    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $image = imagecreatefrompng($sourcePath);
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
        // JFIF is often detected as JPEG
        default:
            // Check extension for jfif as backup
            if (pathinfo($sourcePath, PATHINFO_EXTENSION) === 'jfif') {
                 $image = imagecreatefromjpeg($sourcePath);
            } else {
                return false;
            }
    }

    if (!$image) return false;

    $destinationPath = preg_replace('/\.(jpg|jpeg|png|jfif)$/i', '.webp', $sourcePath);
    
    // Save as WebP with 80% quality
    $result = imagewebp($image, $destinationPath, 80);
    // imagedestroy($image); // Not needed in PHP 8.0+

    if ($result) {
        echo "Converted: " . basename($sourcePath) . " -> " . basename($destinationPath) . "\n";
        return true;
    } else {
        echo "Failed: " . basename($sourcePath) . "\n";
        return false;
    }
}

function scanDirectory($dir) {
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $path = $dir . '/' . $file;
        
        if (is_dir($path)) {
            scanDirectory($path);
        } else {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'jfif'])) {
                // Check if webp already exists to avoid re-converting
                $webpPath = preg_replace('/\.(jpg|jpeg|png|jfif)$/i', '.webp', $path);
                if (!file_exists($webpPath)) {
                    convertToWebP($path);
                } else {
                    echo "Skipped (Already WebP): " . $file . "\n";
                }
            }
        }
    }
}

echo "Starting Image Optimization...\n";
scanDirectory($directory);
echo "Done.\n";

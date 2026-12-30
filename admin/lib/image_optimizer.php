<?php
/**
 * Automatic WebP Image Optimizer & Converter (No WordPress / No Composer)
 *
 * - Validates genuine image bytes (getimagesize + finfo)
 * - Auto-rotates JPEG EXIF orientation
 * - Caps dimensions to maxDim (default 1600px) preserving aspect ratio
 * - Preserves transparency on PNG / WebP
 * - Converts to .webp via GD (imagewebp) or Imagick fallback
 * - Gracefully preserves original format if neither GD-WebP nor Imagick is enabled
 */

function hayatt_webp_supported(): array {
    $gd = extension_loaded('gd') && function_exists('imagewebp');
    $im = class_exists('Imagick');
    if ($im) {
        try {
            $fmts = Imagick::queryFormats('WEBP');
            $im = !empty($fmts);
        } catch (Throwable $e) {
            $im = false;
        }
    }
    return [
        'supported' => ($gd || $im),
        'driver'    => $gd ? 'GD' : ($im ? 'Imagick' : 'None'),
    ];
}

function hayatt_fix_jpeg_exif($img, string $filePath) {
    if (!function_exists('exif_read_data')) return $img;
    $exif = @exif_read_data($filePath);
    $ori = (int)($exif['Orientation'] ?? 0);
    if ($ori === 3) return imagerotate($img, 180, 0);
    if ($ori === 6) return imagerotate($img, -90, 0);
    if ($ori === 8) return imagerotate($img, 90, 0);
    return $img;
}

/**
 * Returns:
 * [
 *   'ok' => bool,
 *   'error' => string,
 *   'file_name' => string,
 *   'converted' => bool,
 *   'driver' => string,
 *   'orig_bytes' => int,
 *   'new_bytes' => int,
 *   'width' => int,
 *   'height' => int,
 * ]
 */
function hayatt_save_as_webp(string $tmpFile, string $destDir, string $baseName, int $maxDim = 1600, int $quality = 82): array {
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $origBytes = is_file($tmpFile) ? (int)filesize($tmpFile) : 0;
    if ($origBytes <= 0) {
        return ['ok' => false, 'error' => 'Uploaded file is empty.'];
    }
    if ($origBytes > 8 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image must be smaller than 8 MB.'];
    }

    $imgInfo = @getimagesize($tmpFile);
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? finfo_file($finfo, $tmpFile) : ($imgInfo['mime'] ?? '');
    if ($finfo) finfo_close($finfo);

    if (!$imgInfo || !isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Invalid image. Only genuine JPG, PNG, or WebP files are allowed.'];
    }

    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $safeBase = preg_replace('/[^a-z0-9\-_]+/i', '-', trim($baseName));
    $safeBase = trim($safeBase, '-_');
    if ($safeBase === '') $safeBase = 'img-' . time();

    $cap = hayatt_webp_supported();
    $origW = (int)$imgInfo[0];
    $origH = (int)$imgInfo[1];
    $newW = $origW;
    $newH = $origH;
    if ($origW > $maxDim || $origH > $maxDim) {
        if ($origW >= $origH) {
            $newW = $maxDim;
            $newH = max(1, (int)round($origH * ($maxDim / $origW)));
        } else {
            $newH = $maxDim;
            $newW = max(1, (int)round($origW * ($maxDim / $origH)));
        }
    }

    // Path 1: GD + imagewebp
    if ($cap['driver'] === 'GD') {
        $src = null;
        if ($mime === 'image/jpeg') $src = @imagecreatefromjpeg($tmpFile);
        elseif ($mime === 'image/png') $src = @imagecreatefrompng($tmpFile);
        elseif ($mime === 'image/webp') $src = @imagecreatefromwebp($tmpFile);

        if ($src) {
            if ($mime === 'image/jpeg') {
                $src = hayatt_fix_jpeg_exif($src, $tmpFile);
                $origW = imagesx($src);
                $origH = imagesy($src);
                $newW = $origW;
                $newH = $origH;
                if ($origW > $maxDim || $origH > $maxDim) {
                    if ($origW >= $origH) {
                        $newW = $maxDim;
                        $newH = max(1, (int)round($origH * ($maxDim / $origW)));
                    } else {
                        $newH = $maxDim;
                        $newW = max(1, (int)round($origW * ($maxDim / $origH)));
                    }
                }
            }
            if (function_exists('imagepalettetotruecolor')) {
                @imagepalettetotruecolor($src);
            }
            $dst = imagecreatetruecolor($newW, $newH);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefill($dst, 0, 0, $transparent);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

            $fileName = $safeBase . '.webp';
            $destPath = rtrim($destDir, '/\\') . '/' . $fileName;
            $saved = @imagewebp($dst, $destPath, $quality);
            imagedestroy($src);
            imagedestroy($dst);

            if ($saved && is_file($destPath)) {
                return [
                    'ok'         => true,
                    'error'      => '',
                    'file_name'  => $fileName,
                    'converted'  => true,
                    'driver'     => 'GD',
                    'orig_bytes' => $origBytes,
                    'new_bytes'  => (int)filesize($destPath),
                    'width'      => $newW,
                    'height'     => $newH,
                ];
            }
        }
    }

    // Path 2: Imagick fallback
    if ($cap['driver'] === 'Imagick') {
        try {
            $im = new Imagick($tmpFile);
            if (method_exists($im, 'autoOrient')) $im->autoOrient();
            if ($im->getImageWidth() > $maxDim || $im->getImageHeight() > $maxDim) {
                $im->resizeImage($maxDim, $maxDim, Imagick::FILTER_LANCZOS, 1, true);
            }
            $im->setImageFormat('webp');
            $im->setImageCompressionQuality($quality);
            $im->stripImage();
            $fileName = $safeBase . '.webp';
            $destPath = rtrim($destDir, '/\\') . '/' . $fileName;
            $im->writeImage($destPath);
            $w = $im->getImageWidth();
            $h = $im->getImageHeight();
            $im->clear();
            $im->destroy();

            if (is_file($destPath)) {
                return [
                    'ok'         => true,
                    'error'      => '',
                    'file_name'  => $fileName,
                    'converted'  => true,
                    'driver'     => 'Imagick',
                    'orig_bytes' => $origBytes,
                    'new_bytes'  => (int)filesize($destPath),
                    'width'      => $w,
                    'height'     => $h,
                ];
            }
        } catch (Throwable $e) {
            // Fall through to safe original-format save
        }
    }

    // Path 3: Safe fallback if server PHP lacks WebP encoder (keeps upload working!)
    $ext = $allowedMimes[$mime];
    $fileName = $safeBase . '.' . $ext;
    $destPath = rtrim($destDir, '/\\') . '/' . $fileName;
    if (is_uploaded_file($tmpFile)) {
        $moved = move_uploaded_file($tmpFile, $destPath);
    } else {
        $moved = copy($tmpFile, $destPath);
    }
    if (!$moved) {
        return ['ok' => false, 'error' => 'Could not save uploaded image. Check folder permissions.'];
    }
    return [
        'ok'         => true,
        'error'      => '',
        'file_name'  => $fileName,
        'converted'  => ($ext === 'webp'),
        'driver'     => 'Fallback (enable PHP GD WebP)',
        'orig_bytes' => $origBytes,
        'new_bytes'  => (int)filesize($destPath),
        'width'      => $origW,
        'height'     => $origH,
    ];
}

/**
 * Replaces every reference to $oldRelPath (e.g. assets/images/2026/07/foo.jpg)
 * with $newRelPath (e.g. assets/images/2026/07/foo.webp) across HTML pages and storage/blogs.json.
 */
function hayatt_update_image_references(string $siteRoot, string $oldRelPath, string $newRelPath): int {
    if ($oldRelPath === $newRelPath) return 0;
    $updated = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($siteRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $path = str_replace('\\', '/', $f->getPathname());
        if (strpos($path, '/.git/') !== false) continue;
        $ext = strtolower($f->getExtension());
        if ($ext !== 'html' && basename($path) !== 'blogs.json') continue;
        $content = file_get_contents($path);
        if (strpos($content, $oldRelPath) !== false) {
            file_put_contents($path, str_replace($oldRelPath, $newRelPath, $content), LOCK_EX);
            $updated++;
        }
    }
    return $updated;
}

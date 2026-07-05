<?php
class SimpleImage {
    private $image;
    private $width;
    private $height;

    public function fromFile($filePath) {
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException("File not found: $filePath");
        }

        $info = getimagesize($filePath);
        if ($info === false) {
            throw new InvalidArgumentException("Invalid image file: $filePath");
        }

        $mime = $info['mime'];
        switch ($mime) {
            case 'image/jpeg':
                $img = imagecreatefromjpeg($filePath);
                break;
            case 'image/png':
                $img = imagecreatefrompng($filePath);
                break;
            case 'image/gif':
                $img = imagecreatefromgif($filePath);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $img = imagecreatefromwebp($filePath);
                } else {
                    throw new RuntimeException('WEBP support not available in GD');
                }
                break;
            default:
                throw new InvalidArgumentException("Unsupported image type: $mime");
        }

        $this->image = $img;
        $this->width = imagesx($img);
        $this->height = imagesy($img);
        return $this;
    }

    /**
     * Create a thumbnail of exact size by center-cropping and resizing.
     */
    public function thumbnail($targetW, $targetH) {
        $srcW = $this->width;
        $srcH = $this->height;

        // Calculate aspect ratios
        $srcRatio = $srcW / $srcH;
        $targetRatio = $targetW / $targetH;

        if ($srcRatio > $targetRatio) {
            // source is wider => crop width
            $newH = $srcH;
            $newW = (int)($srcH * $targetRatio);
            $srcX = (int)(($srcW - $newW) / 2);
            $srcY = 0;
        } else {
            // source is taller => crop height
            $newW = $srcW;
            $newH = (int)($srcW / $targetRatio);
            $srcX = 0;
            $srcY = (int)(($srcH - $newH) / 2);
        }

        $dst = imagecreatetruecolor($targetW, $targetH);
        // Preserve PNG transparency
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        imagecopyresampled($dst, $this->image, 0, 0, $srcX, $srcY, $targetW, $targetH, $newW, $newH);

        imagedestroy($this->image);
        $this->image = $dst;
        $this->width = $targetW;
        $this->height = $targetH;

        return $this;
    }

    /**
     * Save to file; $format example: 'image/jpeg'
     */
    public function toFile($path, $format = 'image/jpeg', $quality = 85) {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        switch ($format) {
            case 'image/jpeg':
            case 'image/jpg':
                $ok = imagejpeg($this->image, $path, $quality);
                break;
            case 'image/png':
                // quality 0 (no compression) to 9
                $pngQuality = (int)round((9 * (100 - $quality)) / 100);
                $ok = imagepng($this->image, $path, $pngQuality);
                break;
            case 'image/gif':
                $ok = imagegif($this->image, $path);
                break;
            case 'image/webp':
                if (function_exists('imagewebp')) {
                    $ok = imagewebp($this->image, $path, $quality);
                } else {
                    throw new RuntimeException('WEBP support not available in GD');
                }
                break;
            default:
                throw new InvalidArgumentException('Unsupported output format: ' . $format);
        }

        if (!$ok) {
            throw new RuntimeException('Failed to write image to ' . $path);
        }
        return $this;
    }

    public function __destruct() {
        if (is_resource($this->image) || (PHP_VERSION_ID >= 80000 ? ($this->image instanceof \GdImage) : false)) {
            imagedestroy($this->image);
        }
    }
}

?>

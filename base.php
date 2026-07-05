<?php
/**
 * ============================================================================
 * BASE CONFIGURATION & CORE UTILITY FUNCTIONS
 * ============================================================================
 * Central configuration file for the TAR UMT Cafeteria System
 * Contains all core functions used throughout the application:
 * - HTTP request/response helpers
 * - Form input utilities
 * - Session & authentication
 * - Database functions
 * - Image handling
 * - Email configuration
 * ============================================================================
 */

// ============================================================================
// PHP SESSION & SECURITY CONFIGURATION
// ============================================================================
date_default_timezone_set('Asia/Kuala_Lumpur');
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => isset($_SERVER['HTTPS']),
    'cookie_samesite' => 'Strict',
]);

// ============================================================================
// General Page Functions
// ============================================================================
function is_get() {
    return $_SERVER['REQUEST_METHOD'] == 'GET';
}

function is_post() {
    return $_SERVER['REQUEST_METHOD'] == 'POST';
}

function get($key, $default = null) {
    $value = $_GET[$key] ?? $default;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

function post($key, $default = null) {
    $value = $_POST[$key] ?? $default;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}


function req($key, $default = null) {
    $value = $_REQUEST[$key] ?? $default;
    return is_array($value) ? array_map('trim', $value) : ($value !== null ? trim($value) : $default);
}

function redirect($url = null) {
    $url ??= $_SERVER['REQUEST_URI'];
    header("Location: $url");
    exit();
}

function temp($key, $value = null) {
    if ($value !== null) {
        $_SESSION["temp_$key"] = $value;
    } else {
        $value = $_SESSION["temp_$key"] ?? null;
        unset($_SESSION["temp_$key"]);
        return $value;
    }
}

// ============================================================================
// Validation Functions
// ============================================================================
function is_email($value) {
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

// ============================================================================
// HTML Helpers
// ============================================================================
function encode($value) {
    return htmlentities($value);
}
function html_hidden($key, $value = '', $attr = '') {
    $value = encode($value);
    echo "<input type='hidden' id='$key' name='$key' value='$value' $attr>";
}

function html_select($key, $items, $default = '', $attr = '') {
    $value = encode($default);
    echo "<select id='$key' name='$key' $attr>";
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'selected' : '';
        echo "<option value='$id' $state>$text</option>";
    }
    echo '</select>';
}

function html_text($key, $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='text' id='$key' name='$key' value='$value' $attr>";
}

function html_password($key, $attr = '') {
    $id = $key;
    if (preg_match('/id=(["\'])([^"\']+)\1/', $attr, $matches)) {
        $id = $matches[2];
        $attr = preg_replace('/id=(["\'])[^"\']+\1/', '', $attr);
    }
    echo "<div class='password-field-wrapper' data-field-id='$id'>";
    echo "<input type='password' id='$id' name='$key' value='' class='password-field' $attr>";
    echo "<button type='button' class='password-toggle-btn' tabindex='-1' aria-label='Toggle password visibility'>";
    echo "<i class='fa-solid fa-eye'></i>";
    echo "</button>";
    echo "</div>";
}

// ============================================================================
// Error Handlings
// ============================================================================
$_err = [];

function err($key) {
    global $_err;
    if ($_err[$key] ?? false) {
        echo "<span class='err'>" . htmlentities($_err[$key]) . "</span>";
    } else {
        echo '<span></span>';
    }
}

// ============================================================================
// Security
// ============================================================================
$_user = $_SESSION['users'] ?? null;

function login($user, $url = '/') {
    $_SESSION['users'] = $user;
    redirect($url);
}

function logout($url = '/') {
    unset($_SESSION['users']);
    redirect($url);
}

function auth(...$roles) {
    global $_user;
    if ($_user) {
        if (!$roles || in_array($_user->role, $roles)) {
            return;
        }
    }
    redirect('/user/login.php');
}

// ============================================================================
// Database Setups and Functions
// ============================================================================
function build_pdo_dsn_from_url($url) {
    $parsed = parse_url($url);
    if (!$parsed || empty($parsed['host'])) {
        return null;
    }

    $scheme = $parsed['scheme'] ?? '';
    if (!in_array($scheme, ['postgres', 'postgresql'], true)) {
        return null;
    }

    $host = $parsed['host'];
    $port = $parsed['port'] ?? 5432;
    $dbname = ltrim($parsed['path'] ?? '', '/');
    $query = [];
    parse_str($parsed['query'] ?? '', $query);

    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    if (!empty($query['sslmode'])) {
        $dsn .= ';sslmode=' . $query['sslmode'];
    }

    return $dsn;
}

try {
    $dbDsn = getenv('DB_DSN') ?: getenv('DATABASE_URL') ?: '';

    if (!empty($dbDsn) && str_contains($dbDsn, '://')) {
        $dbDsn = build_pdo_dsn_from_url($dbDsn) ?: $dbDsn;
    }

    if (empty($dbDsn)) {
        $dbDsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'postgres'
        );
    }

    $dbUser = getenv('DB_USERNAME') ?: getenv('DB_USER') ?: 'postgres';
    $dbPass = getenv('DB_PASSWORD') ?: getenv('DB_PASS') ?: '';

    $_db = new PDO(
        $dbDsn,
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Optional test
    // echo "Connected to Supabase successfully!";

} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}


function is_unique($value, $table, $field) {
    global $_db;
    // Normalize table name to lowercase and quote it for SQL identifiers
    $t = strtolower($table);
    $t = '"' . trim($t, '"') . '"';
    $stm = $_db->prepare("SELECT COUNT(*) FROM $t WHERE $field = ?");
    $stm->execute([$value]);
    return $stm->fetchColumn() == 0;
}

function is_exists($value, $table, $field) {
    global $_db;
    $t = strtolower($table);
    $t = '"' . trim($t, '"') . '"';
    $stm = $_db->prepare("SELECT COUNT(*) FROM $t WHERE $field = ?");
    $stm->execute([$value]);
    return $stm->fetchColumn() > 0;
}

// ============================================================================
// SHOPPING CART MANAGEMENT
// ============================================================================

/**
 * Retrieve shopping cart from database for current user
 * @return array Associative array of [product_id => quantity]
 */
function get_cart() {
    global $_db, $_user;
    
    // If not logged in, use session-based cart
    if (!$_user) {
        return $_SESSION['cart'] ?? [];
    }
    
    // For logged-in users, fetch cart from database
    $stm = $_db->prepare('SELECT product_id, quantity FROM cart WHERE user_id = ?');
    $stm->execute([$_user->user_id]);
    $rows = $stm->fetchAll();
    
    $cart = [];
    foreach ($rows as $row) {
        $cart[$row->product_id] = $row->quantity;
    }
    return $cart;
}

/**
 * Save shopping cart to database for current user
 * @param array $cart Associative array of [product_id => quantity]
 */
function set_cart($cart = []) {
    global $_db, $_user;
    
    // If not logged in, use session-based cart
    if (!$_user) {
        $_SESSION['cart'] = $cart;
        return;
    }
    
    // For logged-in users, clear existing cart first
    $_db->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$_user->user_id]);
    
    // Insert all cart items
    if (!empty($cart)) {
        $stm = $_db->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
        foreach ($cart as $product_id => $quantity) {
            if ($quantity > 0) {
                $stm->execute([$_user->user_id, $product_id, $quantity]);
            }
        }
    }
}

/**
 * Update product quantity in cart or remove if quantity is invalid
 * Valid quantities: 0-10 units
 * @param string $id Product ID to update
 * @param int $unit Desired quantity (0-10 removes item if invalid)
 */
function update_cart($id, $unit) {
    $cart = get_cart();

    if ($unit <= 0) {
        unset($cart[$id]);
    } else if ($unit <= 10 && is_exists($id, 'Product', 'product_id')) {
        $cart[$id] = $unit;
        ksort($cart);
    } else {
        unset($cart[$id]);
    }

    set_cart($cart);
}

// ============================================================================
// Image Uploading
// ============================================================================
function save_photo($f, $folder, $width = 200, $height = 200) {
    // Create folder if not exist
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $photo = uniqid() . '.jpg';
    require_once __DIR__ . '/lib/SimpleImage.php';

    try {
        $img = new SimpleImage();
        $img->fromFile($f->tmp_name)
            ->thumbnail($width, $height)
            ->toFile("$folder/$photo", 'image/jpeg');

        return $photo;
    } catch (RuntimeException $ex) {
        // Fallbacks for WEBP or other unsupported formats
        // 1) Try Imagick if available
        if (class_exists('Imagick')) {
            try {
                $tmp = tempnam(sys_get_temp_dir(), 'img_') . '.jpg';
                $im = new Imagick($f->tmp_name);
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality(85);
                $im->writeImage($tmp);

                $img = new SimpleImage();
                $img->fromFile($tmp)
                    ->thumbnail($width, $height)
                    ->toFile("$folder/$photo", 'image/jpeg');

                @unlink($tmp);
                return $photo;
            } catch (Exception $e) {
                @unlink($tmp);
                // fall through to next fallback
            }
        }

        // 2) Try imagecreatefromstring fallback (if GD supports the format via string)
        try {
            $data = file_get_contents($f->tmp_name);
            $gd = @imagecreatefromstring($data);
            if ($gd !== false) {
                $tmp = tempnam(sys_get_temp_dir(), 'img_') . '.jpg';
                imagejpeg($gd, $tmp, 85);
                imagedestroy($gd);

                $img = new SimpleImage();
                $img->fromFile($tmp)
                    ->thumbnail($width, $height)
                    ->toFile("$folder/$photo", 'image/jpeg');

                @unlink($tmp);
                return $photo;
            }
        } catch (Exception $e) {
            // ignore and proceed to final failure
        }

        // If we reach here, we cannot process the image on this server
        error_log('save_photo: unable to process uploaded image — ' . $ex->getMessage());
        return null;
    }
}

// ============================================================================
// Global Constants and Variables
// ============================================================================
$_units = array_combine(range(0, 10), range(0, 10));

function get_mail() {
    require_once __DIR__ . '/vendor/autoload.php';

    $m = new PHPMailer\PHPMailer\PHPMailer(true);
    $m->isSMTP();
    $m->SMTPAuth = true;
    $m->Host = 'smtp.gmail.com';
    $m->Port = 587;
    $m->Username = 'irvintan123456@gmail.com';
    // $m->Username = 'AACS3173@gmail.com';
    // $m->Password = 'npsg gzfd pnio aylm';  
    $m->Password = 'upay jevm iime yhxy';
    $m->CharSet = 'utf-8';
    $m->setFrom($m->Username, '😺 Admin');
    $m->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // TLS encryption

    return $m;
}



// ============================================================================
function base($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

    // Ensure no duplicate `/user/` in the path
    if (strpos($path, 'user/') === 0) {
        $path = ltrim($path, '/');
    }

    return $protocol . '://' . $host . $basePath . '/' . ltrim($path, '/');
}
?>

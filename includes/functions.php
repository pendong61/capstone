<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $file = dirname(__DIR__) . '/' . $clean;
    $stamp = is_file($file) ? filemtime($file) : 0;

    return url($clean) . '?v=' . $stamp;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_value(string $key, $default = '')
{
    return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default;
}

function get_value(string $key, $default = '')
{
    return isset($_GET[$key]) ? (is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key]) : $default;
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) && $_POST[$key] !== '' ? (int) $_POST[$key] : $default;
}

function get_int(string $key, int $default = 0): int
{
    return isset($_GET[$key]) && $_GET[$key] !== '' ? (int) $_GET[$key] : $default;
}

function post_checkbox(string $key): int
{
    return isset($_POST[$key]) && $_POST[$key] !== '' ? 1 : 0;
}

function null_if_blank($value)
{
    if ($value === null) {
        return null;
    }
    $value = is_string($value) ? trim($value) : $value;
    return $value === '' ? null : $value;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Security token mismatch. The request was blocked, please try again.');
        redirect('pages/dashboard.php');
    }
}

function calculate_age(?string $birthdate, ?string $reference = null): int
{
    if (empty($birthdate)) {
        return 0;
    }
    try {
        $birth = new DateTime($birthdate);
        $now = new DateTime($reference ?: 'today');
        if ($birth > $now) {
            return 0;
        }
        return (int) $birth->diff($now)->y;
    } catch (Exception $exception) {
        return 0;
    }
}

function format_date(?string $date, string $format = 'F j, Y'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    try {
        return (new DateTime($date))->format($format);
    } catch (Exception $exception) {
        return '-';
    }
}

function format_money($amount): string
{
    return 'PHP ' . number_format((float) $amount, 2);
}

function format_number($number): string
{
    return number_format((float) $number);
}

function percentage($part, $total, int $decimals = 1): float
{
    $total = (float) $total;
    if ($total <= 0) {
        return 0.0;
    }
    return round(((float) $part / $total) * 100, $decimals);
}

function resident_full_name(array $resident): string
{
    $parts = [
        $resident['first_name'] ?? '',
        $resident['middle_name'] ?? '',
        $resident['last_name'] ?? '',
        $resident['suffix'] ?? '',
    ];
    $parts = array_filter(array_map('trim', $parts), static fn($item) => $item !== '');
    return implode(' ', $parts);
}

function resident_listing_name(array $resident): string
{
    $name = trim(($resident['last_name'] ?? '') . ', ' . ($resident['first_name'] ?? ''));
    if (!empty($resident['middle_name'])) {
        $name .= ' ' . strtoupper(substr($resident['middle_name'], 0, 1)) . '.';
    }
    if (!empty($resident['suffix'])) {
        $name .= ' ' . $resident['suffix'];
    }
    return $name;
}

function branding_images(): array
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $directory = APP_ROOT . '/assets/img';
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $images = [];

    if (is_dir($directory)) {
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . '/' . $entry;
            if (!is_file($path)) {
                continue;
            }
            $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($extension, $allowed, true)) {
                continue;
            }
            $images[] = [
                'name'  => $entry,
                'lower' => strtolower($entry),
                'size'  => (int) @filesize($path),
            ];
        }
    }

    $cache = $images;
    return $cache;
}

function branding_url(string $name): string
{
    return url('assets/img/' . rawurlencode($name));
}

function barangay_logo_url(): string
{
    $images = branding_images();

    foreach ($images as $image) {
        if (strpos($image['lower'], 'barangay-logo') === 0) {
            return branding_url($image['name']);
        }
    }

    foreach ($images as $image) {
        if (strpos($image['lower'], 'logo') !== false || strpos($image['lower'], 'seal') !== false) {
            return branding_url($image['name']);
        }
    }

    return '';
}

function barangay_background_url(): string
{
    $images = branding_images();

    foreach ($images as $image) {
        if (strpos($image['lower'], 'barangay-bg') === 0) {
            return branding_url($image['name']);
        }
    }

    foreach ($images as $image) {
        foreach (['background', 'bg', 'cover', 'banner', 'photo'] as $hint) {
            if (strpos($image['lower'], $hint) !== false) {
                return branding_url($image['name']);
            }
        }
    }

    $logo = barangay_logo_url();
    $largest = null;

    foreach ($images as $image) {
        if ($logo !== '' && branding_url($image['name']) === $logo) {
            continue;
        }
        if ($largest === null || $image['size'] > $largest['size']) {
            $largest = $image;
        }
    }

    return $largest === null ? '' : branding_url($largest['name']);
}

function resident_photo_url(?string $photo): string
{
    if (empty($photo)) {
        return '';
    }
    return url(PHOTO_UPLOAD_PATH . rawurlencode($photo));
}

function avatar_html(array $person, string $extraClass = ''): string
{
    $sexClass = ($person['sex'] ?? 'Male') === 'Male' ? 'male' : 'female';
    $classes = trim('person-avatar ' . $sexClass . ' ' . $extraClass);
    $photo = resident_photo_url($person['photo'] ?? null);

    $label = isset($person['first_name']) ? resident_full_name($person) : ($person['name'] ?? 'Resident');

    if ($photo !== '') {
        return '<span class="' . e($classes) . ' has-photo"><img src="' . e($photo) . '" alt="' . e($label) . '"></span>';
    }

    $initials = isset($person['first_name'])
        ? name_initials($person)
        : strtoupper(substr(trim($label), 0, 2));

    return '<span class="' . e($classes) . '">' . e($initials) . '</span>';
}

function name_initials(array $resident): string
{
    $first = strtoupper(substr(trim($resident['first_name'] ?? 'X'), 0, 1));
    $last = strtoupper(substr(trim($resident['last_name'] ?? 'X'), 0, 1));
    return $first . $last;
}

function age_group_label(int $age): string
{
    foreach (AGE_GROUPS as $group) {
        if ($age >= $group['min'] && $age <= $group['max']) {
            return $group['label'];
        }
    }
    return 'Unclassified';
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Active' => 'badge-soft-success',
        'Deceased' => 'badge-soft-danger',
        'Transferred' => 'badge-soft-warning',
        'Disabled' => 'badge-soft-danger',
        default => 'badge-soft-muted',
    };
}

function employment_badge_class(string $status): string
{
    return match ($status) {
        'Employed' => 'badge-soft-success',
        'Studying' => 'badge-soft-info',
        'Unemployed' => 'badge-soft-danger',
        'Retired' => 'badge-soft-warning',
        default => 'badge-soft-muted',
    };
}

function build_query_string(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        }
    }
    return http_build_query($params);
}

function active_menu(string $keyword): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    return strpos($script, $keyword) !== false ? 'active' : '';
}

function generate_household_number(PDO $pdo): string
{
    $year = date('Y');
    $statement = $pdo->prepare("SELECT household_number FROM households WHERE household_number LIKE :pattern ORDER BY household_number DESC LIMIT 1");
    $statement->execute([':pattern' => 'HH-' . $year . '-%']);
    $last = $statement->fetchColumn();
    $sequence = 1;
    if ($last) {
        $segments = explode('-', $last);
        $sequence = (int) end($segments) + 1;
    }
    return sprintf('HH-%s-%04d', $year, $sequence);
}

function relationship_degree_label(int $degree): string
{
    return match (true) {
        $degree < 0 => 'Not Related',
        $degree <= 1 => 'Immediate Family',
        $degree === 2 => 'Second Degree',
        $degree === 3 => 'Third Degree',
        default => 'Extended Family',
    };
}

function search_words(string $keyword): array
{
    $clean = str_replace(['.', ',', ';', '-'], ' ', $keyword);
    $words = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY);

    if ($words === false || empty($words)) {
        $fallback = trim($keyword);
        return $fallback === '' ? [] : [$fallback];
    }

    return array_slice($words, 0, 6);
}

function search_pattern(string $word): string
{
    return mb_strlen($word) === 1 ? '% ' . $word . '%' : '%' . $word . '%';
}

function text_preview(string $text, int $length = 120): string
{
    $clean = trim(preg_replace('/\s+/u', ' ', $text));

    if (mb_strlen($clean) <= $length) {
        return $clean;
    }

    return mb_substr($clean, 0, $length - 1) . '…';
}

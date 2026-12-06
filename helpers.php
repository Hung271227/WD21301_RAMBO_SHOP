
<?php

// ===== HÀM DÙNG CHUNG =====

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function money($n)
{
    return number_format((float)$n, 0, ',', '.') . 'đ';
}

function dmy($d)
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

function dmyhi($d)
{
    return $d ? date('d/m/Y H:i', strtotime($d)) : '';
}

// Ảnh sản phẩm: có thể là URL đầy đủ hoặc tên file trong thư mục uploads/
function img($v)
{
    if (!$v) return 'https://placehold.co/600x600/f6f3f2/be000c?text=RAMBO';

    if (preg_match('#^https?://#i', $v)) return $v;

    return 'uploads/' . rawurlencode($v);
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Chỉ cho phép quay lại URL nội bộ
function redirect_back($default = 'index.php')
{
    $b = $_POST['back'] ?? $_GET['back'] ?? '';

    if ($b !== '' && preg_match('#^(index|admin)\.php(\?[A-Za-z0-9_=&%.+\[\]\-]*)?$#', $b)) {
        redirect($b);
    }

    redirect($default);
}

function back_field()
{
    $uri = basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

    return '<input type="hidden" name="back" value="' . e($uri) . '">';
}

// Flash message
function flash($type, $msg)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function get_flash()
{
    $f = $_SESSION['flash'] ?? [];

    unset($_SESSION['flash']);

    return $f;
}

// CSRF
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check()
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);

    if (!$ok) {
        http_response_code(419);
        die('Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }
}

// Người dùng hiện tại
function current_user()
{
    return $_SESSION['user'] ?? null;
}

function is_logged()
{
    return !empty($_SESSION['user']);
}

function is_admin()
{
    return is_logged() && $_SESSION['user']['VaiTro'] === 'admin';
}

function require_login()
{
    if (!is_logged()) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');

        redirect('index.php?page=login&next=' . urlencode(basename($_SERVER['SCRIPT_NAME']) . '?' . ($_SERVER['QUERY_STRING'] ?? '')));
    }
}

// Trạng thái đơn hàng
const ORDER_STATUSES = [
    'Chờ xác nhận',
    'Đã xác nhận',
    'Đang giao',
    'Hoàn thành',
    'Đã hủy'
];

function status_class($s)
{
    switch ($s) {
        case 'Chờ xác nhận':
            return 'bg-amber-100 text-amber-800';

        case 'Đã xác nhận':
            return 'bg-blue-100 text-blue-800';

        case 'Đang giao':
            return 'bg-indigo-100 text-indigo-800';

        case 'Hoàn thành':
            return 'bg-green-100 text-green-800';

        case 'Đã hủy':
            return 'bg-red-100 text-red-800';
    }

    return 'bg-slate-100 text-slate-700';
}

function status_badge($s)
{
    return '<span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold ' . status_class($s) . '">' . e($s) . '</span>';
}

const PAY_METHODS = [
    'COD' => 'Thanh toán khi nhận hàng (COD)',
    'Chuyển khoản' => 'Chuyển khoản ngân hàng (VietQR)',
    'MoMo' => 'Ví MoMo',
    'VNPAY' => 'VNPAY-QR',
    'Thẻ' => 'Thẻ tín dụng / ghi nợ',
];

function discount_percent($p)
{
    return ($p['GiaGoc'] > $p['Gia']) ? (int)round(($p['GiaGoc'] - $p['Gia']) * 100 / $p['GiaGoc']) : 0;
}

function stars($avg, $size = 'text-sm')
{
    $h = '';

    for ($i = 1; $i <= 5; $i++) {
        $icon = $avg >= $i ? 'star' : ($avg >= $i - 0.5 ? 'star_half' : 'star');
        $style = ($avg >= $i - 0.5) ? 'FILL' : '';

        $h .= '<span class="material-symbols-outlined ' . $size . ' ' . ($avg >= $i - 0.5 ? 'material-symbols-fill text-amber-400' : 'text-slate-300') . '">' . $icon . '</span>';
    }

    return $h;
}

function page_url($page, $params = [])
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page], $params));
}

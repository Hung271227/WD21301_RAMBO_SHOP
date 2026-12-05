
<?php
// ===== FRONT CONTROLLER - PHÍA KHÁCH HÀNG =====

// Khởi tạo session
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Bảng định tuyến: ?page=xxx => [Controller, phương thức]
$routes = [
    // Trang chủ và sản phẩm
    'home' => ['Home', 'home'],
    'product' => ['Home', 'product'],
    'productdetail' => ['Home', 'productdetail'],
    'promotion' => ['Home', 'promotion'],
    'newarrival' => ['Home', 'newarrival'],
    'about' => ['Home', 'about'],
    'comment_add' => ['Home', 'comment_add'],

    // Giỏ hàng
    'cart' => ['Cart', 'cart'],
    'cart_add' => ['Cart', 'cart_add'],
    'cart_update' => ['Cart', 'cart_update'],
    'cart_remove' => ['Cart', 'cart_remove'],
    'cart_clear' => ['Cart', 'cart_clear'],
    'cart_coupon' => ['Cart', 'cart_coupon'],
    'checkout' => ['Cart', 'checkout'],
    'thankyou' => ['Cart', 'thankyou'],

    // Danh sách yêu thích
    'wishlist' => ['Cart', 'wishlist'],
    'wishlist_toggle' => ['Cart', 'wishlist_toggle'],

    // Đăng nhập và đăng ký
    'login' => ['Auth', 'login'],
    'register' => ['Auth', 'register'],
    'logout' => ['Auth', 'logout'],

    // Tài khoản và đơn hàng
    'account' => ['Account', 'account'],
    'history' => ['Account', 'history'],
    'orderdetail' => ['Account', 'orderdetail'],
    'order_cancel' => ['Account', 'order_cancel'],
];

// Lấy trang từ URL
$page = $_GET['page'] ?? 'home';

// Kiểm tra trang có tồn tại trong bảng định tuyến không
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'home';
}

// Lấy tên Controller và phương thức
[$name, $method] = $routes[$page];

// Gọi Controller tương ứng
require_once 'App/Controller/' . $name . 'Controller.php';

// Khởi tạo Controller và thực thi phương thức
$class = $name . 'Controller';
(new $class())->$method();

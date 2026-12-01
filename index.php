
<?php
session_start();

/* =====================================
   1. CLASS PRODUCT
===================================== */
class Product {
    protected $id, $name, $category, $price, $stock, $image, $description;

    public function __construct($id, $name, $category, $price, $stock, $image, $description) {
        $this->id = $id;
        $this->name = $name;
        $this->category = $category;
        $this->price = $price;
        $this->stock = $stock;
        $this->image = $image;
        $this->description = $description;
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getCategory() { return $this->category; }
    public function getPrice() { return $this->price; }
    public function getStock() { return $this->stock; }
    public function getImage() { return $this->image; }
    public function getDescription() { return $this->description; }
}

/* =====================================
   2. CLASS SKINCARE
===================================== */
class Skincare extends Product {
    public function getPriceRupiah() {
        return "Rp" . number_format($this->price, 0, ',', '.');
    }
}

/* =====================================
   3. CLASS CART
===================================== */
class Cart {
    private $items = [];

    public function addProduct($id, $quantity = 1) {
        $this->items[$id] = ($this->items[$id] ?? 0) + $quantity;
    }

    public function getItems() {
        return $this->items;
    }

    public function getTotal($products) {
        $total = 0;
        foreach ($this->items as $id => $quantity) {
            if (isset($products[$id])) {
                $total += $products[$id]['price'] * $quantity;
            }
        }
        return $total;
    }

    public function getTotalItems() {
        return array_sum($this->items);
    }
}

/* =====================================
   4. CLASS ORDER
===================================== */
class Order {
    private $data;

    public function __construct($customer, $payment, $items, $total) {
        $this->data = [
            'order_id' => 'BIEL-' . strtoupper(substr(md5(uniqid()), 0, 7)),
            'name' => $customer['name'],
            'email' => $customer['email'],
            'phone' => $customer['phone'],
            'address' => $customer['address'],
            'payment' => $payment,
            'items' => $items,
            'total' => $total,
            'date' => date('d-m-Y H:i')
        ];
    }

    public function getData() {
        return $this->data;
    }
}

/* =====================================
   5. DATA AWAL
===================================== */
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        1 => [
            'id'=>1,
            'name'=>'COSRX Low pH Good Morning Gel Cleanser',
            'category'=>'Facial Wash',
            'price'=>95000,
            'stock'=>15,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=COSRX',
            'description'=>'Pembersih wajah dengan formula low pH yang membantu membersihkan wajah tanpa membuat kulit terasa kering.'
        ],
        2 => [
            'id'=>2,
            'name'=>'Skintific 5X Ceramide Toner',
            'category'=>'Toner',
            'price'=>89000,
            'stock'=>12,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=SKINTIFIC',
            'description'=>'Toner yang membantu menjaga kelembapan dan merawat skin barrier.'
        ],
        3 => [
            'id'=>3,
            'name'=>'The Originote Hyalucera Serum',
            'category'=>'Serum',
            'price'=>42000,
            'stock'=>20,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=ORIGINOTE',
            'description'=>'Serum untuk membantu menjaga kelembapan kulit.'
        ],
        4 => [
            'id'=>4,
            'name'=>'Wardah Moisturizer',
            'category'=>'Moisturizer',
            'price'=>65000,
            'stock'=>10,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=WARDAH',
            'description'=>'Pelembap wajah untuk membantu menjaga kulit tetap lembap.'
        ],
        5 => [
            'id'=>5,
            'name'=>'Azarine Hydrasoothe Sunscreen Gel',
            'category'=>'Sunscreen',
            'price'=>55000,
            'stock'=>18,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=AZARINE',
            'description'=>'Sunscreen berbentuk gel untuk membantu melindungi kulit dari paparan sinar matahari.'
        ],
        6 => [
            'id'=>6,
            'name'=>'Emina Face Mask',
            'category'=>'Masker Wajah',
            'price'=>25000,
            'stock'=>14,
            'image'=>'https://placehold.co/500x500/f9dce7/a94f73?text=EMINA',
            'description'=>'Masker wajah untuk perawatan kulit agar terasa lebih segar.'
        ]
    ];
}

if (!isset($_SESSION['users'])) $_SESSION['users'] = [];
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['orders'])) $_SESSION['orders'] = [];
if (!isset($_SESSION['customer'])) $_SESSION['customer'] = null;

/* =====================================
   6. FUNGSI BANTUAN
===================================== */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($number) {
    return 'Rp' . number_format($number, 0, ',', '.');
}

function go($page = 'home') {
    header("Location: index.php?page=" . urlencode($page));
    exit;
}

/* =====================================
   7. MEMBUAT OBJECT PRODUK
===================================== */
$products = [];

foreach ($_SESSION['products'] as $id => $data) {
    $products[$id] = new Skincare(
        $data['id'],
        $data['name'],
        $data['category'],
        $data['price'],
        $data['stock'],
        $data['image'],
        $data['description']
    );
}

$cart = new Cart();

foreach ($_SESSION['cart'] as $id => $quantity) {
    $cart->addProduct($id, $quantity);
}

$page = $_GET['page'] ?? 'home';

// Home untuk admin diarahkan ke Dashboard Penjual.
if (!empty($_SESSION['is_admin']) && $page === 'home') {
    $page = 'admin';
}

/* =====================================
   8. PROSES FORM
===================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // REGISTRASI PELANGGAN
    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $_SESSION['message'] = 'Lengkapi data dengan benar. Password minimal 6 karakter.';
            go('register');
        }

        if (isset($_SESSION['users'][$email])) {
            $_SESSION['message'] = 'Email sudah terdaftar. Silakan login.';
            go('register');
        }

        $_SESSION['users'][$email] = [
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => '',
            'address' => ''
        ];

        $_SESSION['customer'] = $_SESSION['users'][$email];
        $_SESSION['message'] = 'Registrasi berhasil. Selamat datang!';
        go('home');
    }

    // LOGIN BERSAMA (ADMIN DAN PELANGGAN)
    if ($action === 'customer_login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        // Periksa akun admin terlebih dahulu.
        if ($email === 'admin@gmail.com' && $password === 'admin123') {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            $_SESSION['customer'] = null;
            $_SESSION['message'] = 'Login admin berhasil. Selamat datang!';
            go('admin');
        }

        // Jika bukan admin, periksa akun pelanggan yang sudah terdaftar.
        if (isset($_SESSION['users'][$email]) &&
            password_verify($password, $_SESSION['users'][$email]['password'])) {
            session_regenerate_id(true);
            $_SESSION['customer'] = $_SESSION['users'][$email];
            unset($_SESSION['is_admin']);
            $_SESSION['message'] = 'Login berhasil. Selamat berbelanja!';
            go('home');
        }

        $_SESSION['message'] = 'Email atau password salah. Silakan periksa kembali.';
        go('login');
    }

    // LOGOUT PELANGGAN
    if ($action === 'customer_logout') {
        $_SESSION['customer'] = null;
        $_SESSION['cart'] = [];
        $_SESSION['message'] = 'Kamu berhasil logout.';
        go('home');
    }



    // LOGOUT ADMIN
    if ($action === 'admin_logout') {
        unset($_SESSION['is_admin']);
        go('home');
    }

    // TAMBAH KE KERANJANG
    if ($action === 'add_cart') {
        $id = (int)($_POST['id'] ?? 0);
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        if (isset($_SESSION['products'][$id])) {
            $current = $_SESSION['cart'][$id] ?? 0;
            $stock = $_SESSION['products'][$id]['stock'];

            if ($current + $quantity <= $stock) {
                $_SESSION['cart'][$id] = $current + $quantity;
                $_SESSION['message'] = 'Produk berhasil ditambahkan ke keranjang!';
            } else {
                $_SESSION['message'] = 'Jumlah melebihi stok yang tersedia.';
            }
        }
        go('home');
    }

    // HAPUS KERANJANG
    if ($action === 'remove_cart') {
        $id = (int)$_POST['id'];
        unset($_SESSION['cart'][$id]);
        $_SESSION['message'] = 'Produk dihapus dari keranjang.';
        go('cart');
    }

    // UPDATE KERANJANG
    if ($action === 'update_cart') {
        foreach ($_POST['quantity'] as $id => $quantity) {
            $id = (int)$id;
            $quantity = (int)$quantity;

            if (!isset($_SESSION['products'][$id])) continue;

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$id]);
            } elseif ($quantity <= $_SESSION['products'][$id]['stock']) {
                $_SESSION['cart'][$id] = $quantity;
            } else {
                $_SESSION['message'] = 'Jumlah melebihi stok produk.';
            }
        }
        go('cart');
    }

    // CHECKOUT
    if ($action === 'checkout') {
        if (empty($_SESSION['customer'])) {
            $_SESSION['message'] = 'Silakan login terlebih dahulu untuk checkout.';
            go('login');
        }

        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $payment = $_POST['payment'] ?? '';

        $validPayments = ['Transfer Bank', 'COD', 'E-Wallet'];

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $phone === '' || $address === '' || !in_array($payment, $validPayments, true)) {
            $_SESSION['message'] = 'Lengkapi data checkout dengan benar.';
            go('checkout');
        }

        if (empty($_SESSION['cart'])) {
            $_SESSION['message'] = 'Keranjang masih kosong.';
            go('cart');
        }

        $total = 0;
        $orderItems = [];
        $valid = true;

        foreach ($_SESSION['cart'] as $id => $quantity) {
            if (!isset($_SESSION['products'][$id]) ||
                $quantity > $_SESSION['products'][$id]['stock']) {
                $valid = false;
                break;
            }

            $product = $_SESSION['products'][$id];
            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;

            $orderItems[] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal
            ];
        }

        if (!$valid) {
            $_SESSION['message'] = 'Stok tidak mencukupi. Periksa keranjang.';
            go('cart');
        }

        foreach ($_SESSION['cart'] as $id => $quantity) {
            $_SESSION['products'][$id]['stock'] -= $quantity;
        }

        $customer = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address
        ];

        $order = new Order($customer, $payment, $orderItems, $total);
        $_SESSION['orders'][] = $order->getData();

        // Simpan data profil pelanggan
        $_SESSION['users'][$_SESSION['customer']['email']]['name'] = $name;
        $_SESSION['users'][$_SESSION['customer']['email']]['phone'] = $phone;
        $_SESSION['users'][$_SESSION['customer']['email']]['address'] = $address;

        $_SESSION['customer'] = array_merge($_SESSION['customer'], $customer);

        $_SESSION['cart'] = [];
        $_SESSION['message'] = 'Pesanan berhasil dibuat. Terima kasih sudah berbelanja!';
        go('orders');
    }

    // UPDATE PROFIL
    if ($action === 'update_profile' && !empty($_SESSION['customer'])) {
        $email = $_SESSION['customer']['email'];

        $_SESSION['users'][$email]['name'] = trim($_POST['name']);
        $_SESSION['users'][$email]['phone'] = trim($_POST['phone']);
        $_SESSION['users'][$email]['address'] = trim($_POST['address']);

        $_SESSION['customer'] = $_SESSION['users'][$email];
        $_SESSION['message'] = 'Profil berhasil diperbarui.';
        go('profile');
    }

    // TAMBAH PRODUK ADMIN
    if ($action === 'add_product' && !empty($_SESSION['is_admin'])) {
        $name = trim($_POST['name']);
        $category = trim($_POST['category']);
        $price = (int)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $image = trim($_POST['image']);
        $description = trim($_POST['description']);

        if ($name === '' || $category === '' || $price <= 0 || $stock < 0) {
            $_SESSION['message'] = 'Data produk tidak valid.';
            go('admin');
        }

        $id = empty($_SESSION['products']) ? 1 : max(array_keys($_SESSION['products'])) + 1;

        $_SESSION['products'][$id] = [
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'stock' => $stock,
            'image' => $image ?: 'https://placehold.co/500x500/f9dce7/a94f73?text=SKINCARE',
            'description' => $description
        ];

        $_SESSION['message'] = 'Produk berhasil ditambahkan.';
        go('admin');
    }

    // EDIT PRODUK ADMIN
    if ($action === 'edit_product' && !empty($_SESSION['is_admin'])) {
        $id = (int)$_POST['id'];

        if (isset($_SESSION['products'][$id])) {
            $name = trim($_POST['name']);
            $category = trim($_POST['category']);
            $price = (int)$_POST['price'];
            $stock = (int)$_POST['stock'];
            $image = trim($_POST['image']);
            $description = trim($_POST['description']);

            if ($name === '' || $category === '' || $price <= 0 || $stock < 0) {
                $_SESSION['message'] = 'Data produk tidak valid.';
                go('edit&id=' . $id);
            }

            $_SESSION['products'][$id] = [
                'id' => $id,
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'stock' => $stock,
                'image' => $image ?: 'https://placehold.co/500x500/f9dce7/a94f73?text=SKINCARE',
                'description' => $description
            ];

            $_SESSION['message'] = 'Produk berhasil diperbarui.';
        }
        go('admin');
    }

    // HAPUS PRODUK ADMIN
    if ($action === 'delete_product' && !empty($_SESSION['is_admin'])) {
        $id = (int)$_POST['id'];
        unset($_SESSION['products'][$id]);
        unset($_SESSION['cart'][$id]);

        $_SESSION['message'] = 'Produk berhasil dihapus.';
        go('admin');
    }
}

/* =====================================
   9. DATA HALAMAN
===================================== */
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$categories = [];
foreach ($_SESSION['products'] as $product) {
    if (!in_array($product['category'], $categories)) {
        $categories[] = $product['category'];
    }
}

$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Biel's Beauty Store</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff8fa;
    color: #684653;
}

a {
    text-decoration: none;
    color: inherit;
}

.navbar {
    background: white;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    box-shadow: 0 2px 12px rgba(169,79,115,.08);
}

.logo {
    color: #a94f73;
    font-size: 23px;
    font-weight: bold;
}

.nav-links {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
    align-items: center;
}

.nav-links a {
    font-size: 14px;
    font-weight: bold;
}

.nav-links a:hover {
    color: #d78ba7;
}

.login-link {
    background: #d78ba7;
    color: white !important;
    padding: 10px 18px;
    border-radius: 8px;
}

.container {
    width: 86%;
    max-width: 1200px;
    margin: 35px auto;
}

.hero {
    background: #f9dce7;
    border-radius: 18px;
    padding: 55px 40px;
    margin-bottom: 35px;
}

.hero h1 {
    color: #a94f73;
    font-size: 36px;
    margin-bottom: 13px;
}

.hero p {
    line-height: 1.7;
    max-width: 550px;
    margin-bottom: 20px;
}

.btn {
    display: inline-block;
    background: #d78ba7;
    color: white;
    padding: 11px 18px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
}

.btn:hover {
    background: #bd6f8d;
}

.btn-light {
    background: #f8e6ed;
    color: #a94f73;
}

.btn-danger {
    background: #c65d75;
}

.btn-small {
    padding: 8px 12px;
    font-size: 12px;
}

.section-title {
    color: #a94f73;
    font-size: 25px;
    margin-bottom: 20px;
}

.search-area {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #e8c7d3;
    border-radius: 8px;
    background: white;
    color: #684653;
    font-size: 14px;
    margin-top: 7px;
}

.search-area input {
    flex: 1;
    min-width: 180px;
}

.search-area select {
    width: 190px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 22px;
}

.product-card {
    background: white;
    border: 1px solid #f2dce5;
    border-radius: 13px;
    overflow: hidden;
    transition: .2s;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(169,79,115,.12);
}

.product-card img {
    width: 100%;
    height: 210px;
    object-fit: cover;
    background: #f9dce7;
}

.product-info {
    padding: 17px;
}

.product-info h3 {
    font-size: 15px;
    margin: 8px 0;
    min-height: 36px;
}

.category {
    color: #bd7892;
    font-size: 12px;
}

.price {
    color: #a94f73;
    font-weight: bold;
    margin: 10px 0;
}

.stock {
    font-size: 12px;
    margin-bottom: 12px;
}

.product-actions {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.product-actions form {
    flex: 1;
}

.product-actions button {
    width: 100%;
}

.panel {
    background: white;
    border: 1px solid #f2dce5;
    border-radius: 13px;
    padding: 25px;
    margin-bottom: 22px;
}

.login-panel {
    width: 100%;
    max-width: 620px;
    margin: 0 auto 22px;
    padding: 32px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    font-size: 14px;
    font-weight: bold;
}

.message {
    background: #f9dce7;
    color: #a94f73;
    border-radius: 8px;
    padding: 13px 17px;
    margin-bottom: 20px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #f2dce5;
    text-align: left;
    font-size: 14px;
}

th {
    background: #f9dce7;
    color: #a94f73;
}

.detail {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 35px;
    align-items: start;
}

.detail img {
    width: 100%;
    border-radius: 15px;
    background: #f9dce7;
}

.detail h1 {
    color: #a94f73;
    margin: 10px 0;
}

.detail p {
    line-height: 1.8;
    margin: 15px 0;
}

.detail-price {
    font-size: 25px;
    color: #a94f73;
    font-weight: bold;
    margin: 20px 0;
}

.summary {
    background: #fff1f5;
    padding: 18px;
    border-radius: 10px;
    margin-top: 20px;
}

.summary h3 {
    color: #a94f73;
    margin-bottom: 12px;
}

.empty {
    background: white;
    padding: 30px;
    border-radius: 12px;
    text-align: center;
}

.footer {
    background: #f9dce7;
    text-align: center;
    padding: 25px;
    margin-top: 55px;
    color: #a94f73;
    font-size: 13px;
}

.admin-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

/* DASHBOARD PENJUAL */
.seller-dashboard {
    background: #fff8fa;
    min-height: 70vh;
    padding: 8px 0 25px;
}
.seller-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
    margin-bottom: 28px;
}
.seller-top h1 {
    color: #b34f78;
    font-size: 32px;
    margin-bottom: 8px;
}
.seller-top p, .seller-stat span, .seller-menu-card p {
    color: #987783;
}
.seller-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 22px;
    margin-bottom: 34px;
}
.seller-stat {
    background: #fff;
    border: 1px solid #f3d9e3;
    border-radius: 18px;
    padding: 27px 30px;
    min-height: 138px;
    box-shadow: 0 5px 16px rgba(169,79,115,.035);
}
.seller-stat span {
    display: block;
    font-size: 16px;
    margin-bottom: 15px;
}
.seller-stat strong {
    display: block;
    color: #b34f78;
    font-size: 30px;
}
.seller-section {
    background: #fff;
    border: 1px solid #f3d9e3;
    border-radius: 18px;
    padding: 28px 30px;
    margin-bottom: 30px;
    box-shadow: 0 5px 16px rgba(169,79,115,.025);
}
.seller-section h2 {
    color: #b34f78;
    font-size: 25px;
    margin-bottom: 24px;
}
.seller-menu-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
}
.seller-menu-card {
    display: block;
    background: #fff0f5;
    border: 1px solid #f3d9e3;
    border-radius: 14px;
    padding: 23px 24px;
    min-height: 112px;
    transition: .2s;
}
.seller-menu-card:hover {
    transform: translateY(-3px);
    background: #ffe8f0;
}
.seller-menu-card h3 {
    color: #b34f78;
    font-size: 19px;
    margin-bottom: 7px;
}
.seller-menu-card p {
    font-size: 14px;
    line-height: 1.5;
}
.seller-empty {
    min-height: 115px;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #987783;
    font-size: 18px;
    text-align: center;
}
.seller-section .section-title {
    margin-bottom: 20px;
}
@media(max-width:1000px) {
    .seller-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .seller-menu-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media(max-width:650px) {
    .seller-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .seller-stat { padding: 19px; min-height: 110px; }
    .seller-stat strong { font-size: 24px; }
    .seller-section { padding: 21px 17px; }
    .seller-menu-grid { grid-template-columns: 1fr; }
    .seller-top h1 { font-size: 27px; }
}

@media(max-width:700px) {
    .navbar {
        padding: 17px 5%;
    }


    .nav-links {
        gap: 12px;
    }

    .container {
        width: 92%;
    }

    .login-panel {
        padding: 24px 20px;
    }

    .hero {
        padding: 35px 22px;
    }

    .hero h1 {
        font-size: 27px;
    }

    .detail {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- NAVBAR ADMIN DAN PELANGGAN -->
<?php if (!empty($_SESSION['is_admin'])): ?>
<nav class="navbar">
    <a href="index.php?page=admin" class="logo">Biel's Beauty Store</a>
    <div class="nav-links">
        <a href="index.php?page=admin">Home</a>
        <a href="index.php?page=admin#kelola-produk">Kelola Produk</a>
        <a href="index.php?page=admin#data-pesanan">Data Pesanan</a>
        <form method="POST" style="display:inline; margin:0;">
            <input type="hidden" name="action" value="admin_logout">
            <button type="submit" class="btn btn-danger btn-small">Logout</button>
        </form>
    </div>
</nav>
<?php else: ?>
<nav class="navbar">
    <a href="index.php" class="logo">Biel's Beauty Store</a>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="index.php#produk">Produk</a>
        <a href="index.php?page=cart">Keranjang (<?= array_sum($_SESSION['cart']) ?>)</a>
        <?php if (!empty($_SESSION['customer'])): ?>
            <a href="index.php?page=profile" class="login-link"><?= e($_SESSION['customer']['name']) ?></a>
            <form method="POST" style="display:inline; margin:0;">
                <input type="hidden" name="action" value="customer_logout">
                <button type="submit" class="btn btn-danger btn-small">Logout</button>
            </form>
        <?php else: ?>
            <a href="index.php?page=login" class="login-link">Login</a>
        <?php endif; ?>
    </div>
</nav>
<?php endif; ?>

<main class="container">

<?php if ($message): ?>
    <div class="message"><?= e($message) ?></div>
<?php endif; ?>


<!-- HOME -->
<?php if ($page === 'home'): ?>

<section class="hero">
    <h1>Welcome to Biel's Beauty Store!</h1>
    <p>
        Temukan berbagai produk skincare pilihan untuk menemani
        perawatan kulitmu. Belanja skincare favoritmu dengan mudah
        hanya di Biel's Beauty Store.
    </p>
    <a href="#produk" class="btn">Belanja Sekarang</a>
</section>

<h2 class="section-title" id="produk">Our Skincare Collection</h2>

<form method="GET" class="search-area">
    <input type="hidden" name="page" value="home">

    <input type="text" name="search"
        placeholder="Cari nama produk..."
        value="<?= e($search) ?>">

    <select name="category">
        <option value="">Semua Kategori</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= e($category) ?>"
                <?= $categoryFilter === $category ? 'selected' : '' ?>>
                <?= e($category) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button class="btn">Cari Produk</button>
    <a href="index.php" class="btn btn-light">Reset</a>
</form>

<div class="product-grid">
<?php
$found = false;

foreach ($products as $id => $product):
    $data = $_SESSION['products'][$id];

    $matchSearch = $search === '' ||
        stripos($data['name'], $search) !== false ||
        stripos($data['category'], $search) !== false;

    $matchCategory = $categoryFilter === '' ||
        $data['category'] === $categoryFilter;

    if (!$matchSearch || !$matchCategory) continue;

    $found = true;
?>
    <div class="product-card">
        <a href="index.php?page=detail&id=<?= $id ?>">
            <img src="<?= e($product->getImage()) ?>"
                alt="<?= e($product->getName()) ?>">
        </a>

        <div class="product-info">
            <span class="category"><?= e($product->getCategory()) ?></span>
            <h3><?= e($product->getName()) ?></h3>
            <div class="price"><?= e($product->getPriceRupiah()) ?></div>
            <div class="stock">Stok: <?= $product->getStock() ?></div>

            <div class="product-actions">
                <a href="index.php?page=detail&id=<?= $id ?>"
                    class="btn btn-light btn-small">Detail</a>

                <form method="POST">
                    <input type="hidden" name="action" value="add_cart">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn btn-small"
                        <?= $product->getStock() <= 0 ? 'disabled' : '' ?>>
                        <?= $product->getStock() <= 0 ? 'Habis' : '+ Keranjang' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$found): ?>
    <div class="empty">Produk tidak ditemukan.</div>
<?php endif; ?>
</div>


<!-- DETAIL PRODUK -->
<?php elseif ($page === 'detail'): ?>

<?php
$id = (int)($_GET['id'] ?? 0);
$data = $_SESSION['products'][$id] ?? null;
?>

<?php if ($data): ?>
<div class="panel detail">
    <img src="<?= e($data['image']) ?>" alt="<?= e($data['name']) ?>">

    <div>
        <span class="category"><?= e($data['category']) ?></span>
        <h1><?= e($data['name']) ?></h1>
        <div class="detail-price"><?= rupiah($data['price']) ?></div>
        <p><?= e($data['description']) ?></p>
        <p><b>Stok tersedia:</b> <?= $data['stock'] ?></p>

        <?php if ($data['stock'] > 0): ?>
        <form method="POST">
            <input type="hidden" name="action" value="add_cart">
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group">
                <label>Jumlah pembelian</label>
                <input type="number" name="quantity"
                    value="1" min="1" max="<?= $data['stock'] ?>" required>
            </div>

            <button class="btn">Tambah ke Keranjang</button>
        </form>
        <?php else: ?>
            <p>Produk sedang habis.</p>
        <?php endif; ?>

        <br><br>
        <a href="index.php" class="btn btn-light">Kembali Belanja</a>
    </div>
</div>
<?php else: ?>
    <div class="empty">Produk tidak ditemukan.</div>
<?php endif; ?>


<!-- KERANJANG -->
<?php elseif ($page === 'cart'): ?>

<h2 class="section-title">Keranjang Belanja</h2>

<?php if (empty($_SESSION['cart'])): ?>
    <div class="empty">
        <p>Keranjang belanjamu masih kosong.</p>
        <br>
        <a href="index.php" class="btn">Mulai Belanja</a>
    </div>
<?php else: ?>

<div class="panel">
<form method="POST">
    <input type="hidden" name="action" value="update_cart">

    <div class="table-wrap">
    <table>
        <tr>
            <th>Produk</th>
            <th>Harga</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($_SESSION['cart'] as $id => $quantity):
            if (!isset($_SESSION['products'][$id])) continue;
            $product = $_SESSION['products'][$id];
        ?>
        <tr>
            <td><?= e($product['name']) ?></td>
            <td><?= rupiah($product['price']) ?></td>
            <td>
                <input type="number"
                    name="quantity[<?= $id ?>]"
                    value="<?= $quantity ?>"
                    min="0"
                    max="<?= $product['stock'] ?>"
                    style="width:85px">
            </td>
            <td><?= rupiah($product['price'] * $quantity) ?></td>
            <td>
                <button type="submit" form="remove<?= $id ?>"
                    class="btn btn-danger btn-small">Hapus</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>

    <br>
    <button class="btn">Perbarui Keranjang</button>
</form>

<?php foreach ($_SESSION['cart'] as $id => $quantity): ?>
<form method="POST" id="remove<?= $id ?>">
    <input type="hidden" name="action" value="remove_cart">
    <input type="hidden" name="id" value="<?= $id ?>">
</form>
<?php endforeach; ?>

<div class="summary">
    <h3>Total Belanja</h3>
    <h2><?= rupiah($cart->getTotal($_SESSION['products'])) ?></h2>
    <br>
    <a href="index.php?page=checkout" class="btn">Lanjut Checkout</a>
    <a href="index.php" class="btn btn-light">Tambah Belanja</a>
</div>
</div>
<?php endif; ?>


<!-- CHECKOUT -->
<?php elseif ($page === 'checkout'): ?>

<h2 class="section-title">Checkout</h2>

<?php if (empty($_SESSION['customer'])): ?>
    <div class="empty">
        Kamu harus login terlebih dahulu sebelum checkout.
        <br><br>
        <a href="index.php?page=login" class="btn">Login Sekarang</a>
    </div>

<?php elseif (empty($_SESSION['cart'])): ?>
    <div class="empty">
        Keranjang masih kosong.
        <br><br>
        <a href="index.php" class="btn">Belanja Sekarang</a>
    </div>

<?php else: ?>
<div class="panel">
<form method="POST">
    <input type="hidden" name="action" value="checkout">

    <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="name"
            value="<?= e($_SESSION['customer']['name']) ?>" required>
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email"
            value="<?= e($_SESSION['customer']['email']) ?>" required>
    </div>

    <div class="form-group">
        <label>Nomor Telepon</label>
        <input type="text" name="phone"
            value="<?= e($_SESSION['customer']['phone']) ?>" required>
    </div>

    <div class="form-group">
        <label>Alamat Pengiriman</label>
        <textarea name="address" rows="3" required><?= e($_SESSION['customer']['address']) ?></textarea>
    </div>

    <div class="form-group">
        <label>Metode Pembayaran</label>
        <select name="payment" required>
            <option value="">Pilih Pembayaran</option>
            <option value="Transfer Bank">Transfer Bank</option>
            <option value="COD">COD (Bayar di Tempat)</option>
            <option value="E-Wallet">E-Wallet</option>
        </select>
    </div>

    <div class="summary">
        <h3>Ringkasan Belanja</h3>
        <?php foreach ($_SESSION['cart'] as $id => $quantity):
            if (!isset($_SESSION['products'][$id])) continue;
            $product = $_SESSION['products'][$id];
        ?>
            <p><?= e($product['name']) ?> × <?= $quantity ?>
                = <?= rupiah($product['price'] * $quantity) ?></p>
        <?php endforeach; ?>

        <br>
        <h3>Total: <?= rupiah($cart->getTotal($_SESSION['products'])) ?></h3>
    </div>

    <br>
    <button class="btn">Buat Pesanan</button>
</form>
</div>
<?php endif; ?>


<!-- RIWAYAT PESANAN -->
<?php elseif ($page === 'orders'): ?>

<h2 class="section-title">Riwayat Pesanan</h2>

<?php if (empty($_SESSION['customer'])): ?>
    <div class="empty">
        Silakan login untuk melihat riwayat pesanan.
        <br><br>
        <a href="index.php?page=login" class="btn">Login</a>
    </div>
<?php else: ?>

<?php
$myOrders = array_filter($_SESSION['orders'], function($order) {
    return $order['email'] === $_SESSION['customer']['email'];
});
?>

<?php if (empty($myOrders)): ?>
    <div class="empty">Belum ada pesanan.</div>
<?php else: ?>

<?php foreach (array_reverse($myOrders) as $order): ?>
<div class="panel">
    <h3 style="color:#a94f73">
        Pesanan <?= e($order['order_id']) ?>
    </h3>
    <p>Tanggal: <?= e($order['date']) ?></p>
    <p>Nama: <?= e($order['name']) ?></p>
    <p>Pembayaran: <?= e($order['payment']) ?></p>

    <br>
    <b>Detail Produk:</b>
    <?php foreach ($order['items'] as $item): ?>
        <p>
            <?= e($item['name']) ?> (<?= $item['quantity'] ?> × <?= rupiah($item['price']) ?>)
            = <?= rupiah($item['subtotal']) ?>
        </p>
    <?php endforeach; ?>

    <div class="summary">
        <h3>Total Pembayaran: <?= rupiah($order['total']) ?></h3>
        <p>Status: Pesanan berhasil dibuat</p>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>


<!-- PROFIL PELANGGAN -->
<?php elseif ($page === 'profile'): ?>

<?php if (empty($_SESSION['customer'])): ?>
    <div class="empty">
        Silakan login terlebih dahulu.
        <br><br>
        <a href="index.php?page=login" class="btn">Login</a>
    </div>
<?php else: ?>

<h2 class="section-title">Akun Saya</h2>

<div class="panel">
<form method="POST">
    <input type="hidden" name="action" value="update_profile">

    <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="name"
            value="<?= e($_SESSION['customer']['name']) ?>" required>
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="email" value="<?= e($_SESSION['customer']['email']) ?>" disabled>
    </div>

    <div class="form-group">
        <label>Nomor Telepon</label>
        <input type="text" name="phone"
            value="<?= e($_SESSION['customer']['phone']) ?>" required>
    </div>

    <div class="form-group">
        <label>Alamat</label>
        <textarea name="address" rows="3" required><?= e($_SESSION['customer']['address']) ?></textarea>
    </div>

    <button class="btn">Simpan Profil</button>
</form>

<br>
<a href="index.php?page=orders" class="btn btn-light">Riwayat Pesanan</a>

<form method="POST" style="margin-top:15px">
    <input type="hidden" name="action" value="customer_logout">
    <button class="btn btn-danger">Logout</button>
</form>
</div>

<?php endif; ?>


<!-- LOGIN PELANGGAN -->
<?php elseif ($page === 'login'): ?>

<?php if (!empty($_SESSION['customer'])): ?>

<div class="panel">
    <h2 class="section-title">Halo, <?= e($_SESSION['customer']['name']) ?>!</h2>
    <p>Kamu sudah login sebagai pelanggan.</p>
    <br>
    <a href="index.php?page=profile" class="btn">Akun Saya</a>
    <a href="index.php?page=orders" class="btn btn-light">Riwayat Pesanan</a>

    <form method="POST" style="margin-top:15px">
        <input type="hidden" name="action" value="customer_logout">
        <button class="btn btn-danger">Logout</button>
    </form>
</div>

<?php else: ?>

<h2 class="section-title">Login</h2>

<div class="panel login-panel">
    <form method="POST">
        <input type="hidden" name="action" value="customer_login">

        <div class="form-group">
            <label>Email / Username</label>
            <input type="text" name="email" placeholder="Masukkan email atau username admin" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>
        </div>

        <button class="btn">Login</button>
    </form>

    <div class="summary">
        <h3>Akun Admin untuk Mencoba</h3>
        <p>Email: admin@gmail.com</p>
        <p>Password: admin123</p>
    </div>

    <p style="margin-top:20px">
        Belum punya akun?
        <a href="index.php?page=register" style="color:#a94f73;font-weight:bold">
            Daftar sekarang
        </a>
    </p>
</div>

<?php endif; ?>


<!-- REGISTRASI -->
<?php elseif ($page === 'register'): ?>

<h2 class="section-title">Daftar Akun Pelanggan</h2>

<div class="panel login-panel">
    <form method="POST">
        <input type="hidden" name="action" value="register">

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="name" placeholder="Nama lengkap" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="Email aktif" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
                placeholder="Minimal 6 karakter" minlength="6" required>
        </div>

        <button class="btn">Daftar</button>
    </form>

    <p style="margin-top:20px">
        Sudah punya akun?
        <a href="index.php?page=login" style="color:#a94f73;font-weight:bold">
            Login
        </a>
    </p>
</div>


<!-- LOGIN ADMIN MENGGUNAKAN HALAMAN LOGIN YANG SAMA -->
<?php elseif ($page === 'admin-login'): ?>
<?php go('login'); ?>


<!-- DASHBOARD ADMIN -->
<?php elseif ($page === 'admin'): ?>

<?php if (empty($_SESSION['is_admin'])): ?>

<div class="empty">
    <h3>Akses Ditolak</h3>
    <p>Silakan login sebagai admin terlebih dahulu.</p>
    <br>
    <a href="index.php?page=admin-login" class="btn">Login Admin</a>
</div>

<?php else: ?>

<div class="seller-dashboard">
    <?php
    $totalStock = array_sum(array_column($_SESSION['products'], 'stock'));
    $totalSales = array_sum(array_column($_SESSION['orders'], 'total'));
    $lowStockCount = 0;
    foreach ($_SESSION['products'] as $productData) {
        if ($productData['stock'] <= 5) $lowStockCount++;
    }
    $recentOrders = array_slice(array_reverse($_SESSION['orders']), 0, 5);
    ?>

    <div class="seller-top">
        <div>
            <h1>Dashboard Penjual</h1>
            <p>Selamat datang di panel pengelolaan Biel's Beauty Store.</p>
        </div>
        <a href="#catat-pesanan" class="btn">+ Tambah</a>
    </div>

    <div class="seller-stats">
        <div class="seller-stat">
            <span>Total Produk</span>
            <strong><?= count($_SESSION['products']) ?></strong>
        </div>
        <div class="seller-stat">
            <span>Total Stok Tersedia</span>
            <strong><?= $totalStock ?></strong>
        </div>
        <div class="seller-stat">
            <span>Total Pesanan</span>
            <strong><?= count($_SESSION['orders']) ?></strong>
        </div>
        <div class="seller-stat">
            <span>Total Penjualan</span>
            <strong><?= rupiah($totalSales) ?></strong>
        </div>
        <div class="seller-stat">
            <span>Produk Stok Menipis</span>
            <strong><?= $lowStockCount ?></strong>
        </div>
    </div>

    <section class="seller-section">
        <h2>Menu Pengelolaan Toko</h2>
        <div class="seller-menu-grid">
            <a class="seller-menu-card" href="#kelola-produk">
                <h3>Kelola Produk</h3>
                <p>Tambah, edit, dan hapus produk skincare</p>
            </a>
            <a class="seller-menu-card" href="#kelola-produk">
                <h3>Kelola Stok</h3>
                <p>Periksa dan tambah persediaan produk</p>
            </a>
            <a class="seller-menu-card" href="#data-pesanan">
                <h3>Data Pesanan</h3>
                <p>Lihat transaksi dan ubah status pesanan</p>
            </a>
            <a class="seller-menu-card" href="#catat-pesanan">
                <h3>Catat Pesanan</h3>
                <p>Masukkan pesanan pelanggan ke sistem</p>
            </a>
        </div>
    </section>

    <section class="seller-section" id="data-pesanan">
        <h2>Pesanan Terbaru</h2>
        <?php if (empty($recentOrders)): ?>
            <div class="seller-empty">Belum ada pesanan yang dicatat.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Nama Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Pembayaran</th>
                        <th>Total</th>
                    </tr>
                    <?php foreach ($recentOrders as $recentOrder): ?>
                    <tr>
                        <td><?= e($recentOrder['order_id']) ?></td>
                        <td><?= e($recentOrder['name']) ?></td>
                        <td><?= e($recentOrder['date']) ?></td>
                        <td><?= e($recentOrder['payment']) ?></td>
                        <td><?= rupiah($recentOrder['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="admin-heading" id="catat-pesanan">
    <h2 class="section-title">Pengelolaan Produk dan Pesanan</h2>
</div>

<div class="panel">
    <h2 class="section-title">Tambah Produk</h2>

    <form method="POST">
        <input type="hidden" name="action" value="add_product">

        <div class="form-group">
            <label>Nama Produk</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>Kategori</label>
            <input type="text" name="category" required>
        </div>

        <div class="form-group">
            <label>Harga</label>
            <input type="number" name="price" min="1" required>
        </div>

        <div class="form-group">
            <label>Stok</label>
            <input type="number" name="stock" min="0" required>
        </div>

        <div class="form-group">
            <label>Link Gambar Produk</label>
            <input type="url" name="image" placeholder="https://...">
        </div>

        <div class="form-group">
            <label>Deskripsi Produk</label>
            <textarea name="description" rows="3"></textarea>
        </div>

        <button class="btn">Tambah Produk</button>
    </form>
</div>

<div class="panel" id="kelola-produk">
    <h2 class="section-title">Kelola Produk</h2>

    <div class="table-wrap">
    <table>
        <tr>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($_SESSION['products'] as $id => $product): ?>
        <tr>
            <td><?= e($product['name']) ?></td>
            <td><?= e($product['category']) ?></td>
            <td><?= rupiah($product['price']) ?></td>
            <td><?= $product['stock'] ?></td>
            <td>
                <a href="index.php?page=edit&id=<?= $id ?>"
                    class="btn btn-small">Edit</a>

                <form method="POST" style="display:inline"
                    onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-danger btn-small">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<div class="panel">
    <h2 class="section-title">Data Pesanan Pelanggan</h2>

    <?php if (empty($_SESSION['orders'])): ?>
        Belum ada pesanan pelanggan.
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <tr>
            <th>ID Pesanan</th>
            <th>Nama Pelanggan</th>
            <th>Tanggal</th>
            <th>Pembayaran</th>
            <th>Total</th>
        </tr>

        <?php foreach (array_reverse($_SESSION['orders']) as $order): ?>
        <tr>
            <td><?= e($order['order_id']) ?></td>
            <td><?= e($order['name']) ?></td>
            <td><?= e($order['date']) ?></td>
            <td><?= e($order['payment']) ?></td>
            <td><?= rupiah($order['total']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>


<!-- EDIT PRODUK -->
<?php elseif ($page === 'edit'): ?>

<?php
$id = (int)($_GET['id'] ?? 0);
$product = $_SESSION['products'][$id] ?? null;
?>

<?php if (empty($_SESSION['is_admin'])): ?>
    <div class="empty">Silakan login sebagai admin.</div>

<?php elseif ($product): ?>

<h2 class="section-title">Edit Produk</h2>

<div class="panel">
<form method="POST">
    <input type="hidden" name="action" value="edit_product">
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="form-group">
        <label>Nama Produk</label>
        <input type="text" name="name"
            value="<?= e($product['name']) ?>" required>
    </div>

    <div class="form-group">
        <label>Kategori</label>
        <input type="text" name="category"
            value="<?= e($product['category']) ?>" required>
    </div>

    <div class="form-group">
        <label>Harga</label>
        <input type="number" name="price"
            value="<?= $product['price'] ?>" min="1" required>
    </div>

    <div class="form-group">
        <label>Stok</label>
        <input type="number" name="stock"
            value="<?= $product['stock'] ?>" min="0" required>
    </div>

    <div class="form-group">
        <label>Link Gambar</label>
        <input type="url" name="image"
            value="<?= e($product['image']) ?>">
    </div>

    <div class="form-group">
        <label>Deskripsi</label>
        <textarea name="description" rows="3"><?= e($product['description']) ?></textarea>
    </div>

    <button class="btn">Simpan Perubahan</button>
    <a href="index.php?page=admin" class="btn btn-light">Batal</a>
</form>
</div>

<?php else: ?>
    <div class="empty">Produk tidak ditemukan.</div>
<?php endif; ?>


<?php else: ?>

<div class="empty">
    <h2>Halaman tidak ditemukan</h2>
    <br>
    <a href="index.php" class="btn">Kembali ke Home</a>
</div>

<?php endif; ?>

</main>

<footer class="footer">
    <h3>Biel's Beauty Store</h3>
    <p>Find Your Beauty, Find Your Confidence.</p>
    <p>&copy; <?= date('Y') ?> Biel's Beauty Store. All Rights Reserved.</p>
</footer>

</body>
</html>
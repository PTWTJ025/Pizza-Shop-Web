<?php
/**
 * Navbar Component
 * ใช้ Tailwind CSS + JWT Authentication
 * 
 * @param string $currentPage - หน้าที่กำลังใช้งาน (owner, customer, profile, etc.)
 * @param bool $showSearch - แสดง search form หรือไม่
 * @param int $orderCount - จำนวนรายการในตะกร้า (สำหรับ customer)
 */

// ตรวจสอบ JWT Token
require_once __DIR__ . '/../config/auth_middleware.php';
$user = currentUser();
$isLoggedIn = ($user !== null);

$currentPage = $currentPage ?? 'index';
$showSearch = $showSearch ?? false;
$orderCount = $orderCount ?? 0;
$profileImage = '../img/customer.png'; // default image
?>

<nav class="shadow-lg sticky top-0 z-50" style="background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);">
    <div class="container mx-auto px-4">
        <div class="flex items-center justify-between h-16 sm:h-20">
            <!-- Logo -->
            <a href="<?php echo ($isLoggedIn && $user->type === 'owner') ? 'owner_dashboard.php' : 'index.php'; ?>" class="flex items-center space-x-2 sm:space-x-3 hover:opacity-80 transition-opacity flex-shrink-0">
                <img src="../img/pizza-hand.png" alt="Logo" class="h-12 w-12 sm:h-16 sm:w-16 object-contain drop-shadow-lg">
                <span class="text-xl sm:text-2xl md:text-3xl font-bold text-white text-shadow">Pizza<span style="color: #FA8112;">_Black</span></span>
            </a>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-3 flex-1 justify-end">
                <!-- Search Form (สำหรับทุกคน) -->
                <?php if ($isLoggedIn): ?>
                <?php 
                // กำหนด action ตามประเภท user
                $searchAction = ($user->type === 'owner') ? 'owner.php' : 'index.php';
                ?>
                <form action="<?php echo $searchAction; ?>" method="get" class="max-w-md mr-4">
                    <div class="relative">
                        <input 
                            type="text" 
                            name="query" 
                            placeholder="ค้นหา..." 
                            value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>"
                            class="w-full pl-4 pr-8 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                            style="--tw-ring-color: #FA8112;"
                        >
                        <button type="submit" class="absolute right-3 top-[55%] transform -translate-y-1/2 text-gray-400 hover:text-orange-500 transition-colors">
                            <span class="inline-block w-5 h-5"></span>
                            <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('magnifyingGlass', 'outline', 'w-5 h-5');</script>
                        </button>
                    </div>
                </form>
                <?php endif; ?>
                
                <?php if ($isLoggedIn): ?>
                    <!-- User Name -->
                    <a href="<?php echo (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../pages/profile.php' : 'profile.php'; ?>" class="flex items-center space-x-2 group">
                        <span class="text-white font-medium"><?php echo htmlspecialchars($user->name); ?></span>
                    </a>

                    <!-- Shopping Cart (สำหรับ customer) -->
                    <?php if ($user->type === 'customer'): ?>
                    <a href="cart_shopping.php" class="relative group">
                        <div class="p-2 rounded-lg transition-all">
                            <span class="inline-block w-7 h-7 text-orange-500"></span>
                            <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('shoppingCart', 'outline', 'w-7 h-7');</script>
                            <?php if ($orderCount > 0): ?>
                            <span class="absolute -top-0 left-6 bg-gradient-to-r from-orange-500 to-orange-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center shadow-lg">
                                <?php echo $orderCount; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endif; ?>

                    <!-- Settings Icon -->
                    <button onclick="openSettings(event)" class="p-2 rounded-lg transition-all">
                        <span class="inline-block w-7 h-7 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cog', 'outline', 'w-7 h-7');</script>
                    </button>
                <?php else: ?>
                    <!-- Login/Register Buttons for Guest -->
                    <a href="login.php" class="px-4 py-2 rounded-lg text-white font-bold transition-all hover:opacity-90 flex items-center space-x-2" style="background: linear-gradient(135deg, #FA8112 0%, #FFB84D 100%);">
                        <span>เข้าสู่ระบบ</span>
                    </a>
                    <a href="register.php" class="px-4 py-2 rounded-lg text-white font-bold border-2 transition-all" style="border-color: #FA8112;">
                        <span>สมัครสมาชิก</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button -->
            <div class="flex md:hidden items-center space-x-2">
                <?php if ($isLoggedIn && $user->type === 'customer'): ?>
                <!-- Shopping Cart (Mobile) -->
                <a href="cart_shopping.php" class="relative">
                    <span class="inline-block w-6 h-6 text-orange-500"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('shoppingCart', 'outline', 'w-6 h-6');</script>
                    <?php if ($orderCount > 0): ?>
                    <span class="absolute -top-1 -right-1 bg-orange-500 text-white text-xs font-bold rounded-full h-4 w-4 flex items-center justify-center">
                        <?php echo $orderCount; ?>
                    </span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                
                <button onclick="toggleMobileMenu()" class="p-2 text-orange-500">
                    <span id="hamburgerIcon" class="inline-block w-6 h-6"></span>
                    <script>document.getElementById('hamburgerIcon').innerHTML = HeroIcons.get('bars3', 'outline', 'w-6 h-6');</script>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobileMenu" class="hidden md:hidden border-t border-gray-800 py-4">
            <?php if ($isLoggedIn): ?>
                <div class="space-y-2">
                    <a href="<?php echo (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../pages/profile.php' : 'profile.php'; ?>" class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-800 transition-colors">
                        <span class="inline-block w-5 h-5 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('user', 'outline', 'w-5 h-5');</script>
                        <span class="text-white"><?php echo htmlspecialchars($user->name); ?></span>
                    </a>
                    <a href="<?php echo ($user->type === 'owner') ? 'owner_dashboard.php' : 'index.php'; ?>" class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-800 transition-colors">
                        <span class="inline-block w-5 h-5 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('home', 'outline', 'w-5 h-5');</script>
                        <span class="text-white">หน้าหลัก</span>
                    </a>
                    <a href="<?php echo ($user->type === 'owner') ? 'owner.php' : 'order_list.php'; ?>" class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-800 transition-colors">
                        <span class="inline-block w-5 h-5 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('receipt', 'outline', 'w-5 h-5');</script>
                        <span class="text-white">รายการคำสั่งซื้อ</span>
                    </a>
                    <a href="../api/logout.php" class="flex items-center space-x-3 p-3 rounded-lg hover:bg-red-900 transition-colors bg-red-950">
                        <span class="inline-block w-5 h-5 text-red-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('arrowRightOnRectangle', 'outline', 'w-5 h-5');</script>
                        <span class="text-red-400">ออกจากระบบ</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-2">
                    <a href="login.php" class="block p-3 rounded-lg text-center text-white font-bold transition-all" style="background: linear-gradient(135deg, #FA8112 0%, #FFB84D 100%);">
                        เข้าสู่ระบบ
                    </a>
                    <a href="register.php" class="block p-3 rounded-lg text-center text-white font-bold border-2 transition-all" style="border-color: #FA8112;">
                        สมัครสมาชิก
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if ($isLoggedIn): ?>
<!-- Settings Side Panel -->
<div id="settingsPanel" class="fixed top-0 right-0 h-full w-80 shadow-2xl transform translate-x-full transition-transform duration-300 ease-in-out z-50" style="background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);">
    <div class="h-full flex flex-col border-l border-gray-800">
        <!-- Header -->
        <div class="flex justify-between items-center p-6 border-b border-gray-800">
            <h2 class="text-2xl font-bold text-white">เมนูตั้งค่า</h2>
            <button onclick="closeSettings()" class="text-gray-400 hover:text-orange-500 transition-colors text-xl">
                <span class="inline-block w-6 h-6"></span>
                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('xMark', 'outline', 'w-6 h-6');</script>
            </button>
        </div>
        
        <!-- Menu Items -->
        <div class="flex-1 overflow-y-auto p-6">
            <ul class="space-y-3">
                <li>
                    <a href="<?php echo ($user->type === 'owner') ? 'owner_dashboard.php' : 'index.php'; ?>" 
                       class="flex items-center space-x-3 p-4 rounded-lg transition-all border border-transparent hover:border-orange-500 hover:bg-gray-900 group">
                        <span class="inline-block w-6 h-6 text-orange-500 group-hover:scale-110 transition-transform"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('home', 'outline', 'w-6 h-6');</script>
                        <span class="font-medium text-white pt-0.5">หน้าหลัก</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../pages/profile.php' : 'profile.php'; ?>" 
                       class="flex items-center space-x-3 p-4 rounded-lg transition-all border border-transparent hover:border-orange-500 hover:bg-gray-900 group">
                        <span class="inline-block w-6 h-6 text-orange-500 group-hover:scale-110 transition-transform"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('user', 'outline', 'w-6 h-6');</script>
                        <span class="font-medium text-white pt-0.5">ข้อมูลส่วนตัว</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo ($user->type === 'owner') ? 'owner.php' : 'order_list.php'; ?>" 
                       class="flex items-center space-x-3 p-4 rounded-lg transition-all border border-transparent hover:border-orange-500 hover:bg-gray-900 group">
                        <span class="inline-block w-6 h-6 text-orange-500 group-hover:scale-110 transition-transform"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('receipt', 'outline', 'w-6 h-6');</script>
                        <span class="font-medium text-white pt-0.5">รายการคำสั่งซื้อ</span>
                    </a>
                </li>
                <li>
                    <a href="../api/logout.php" 
                       class="flex items-center space-x-3 p-4 rounded-lg transition-all hover:bg-red-900 border border-transparent hover:border-red-500 group bg-red-950">
                        <span class="inline-block w-6 h-6 text-red-500 group-hover:scale-110 transition-transform"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('arrowRightOnRectangle', 'outline', 'w-6 h-6');</script>
                        <span class="font-medium text-red-400 pt-0.5">ออกจากระบบ</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Overlay (optional - จะโปร่งใสและไม่บังเนื้อหา) -->
<div id="settingsOverlay" class="hidden fixed inset-0 z-40" onclick="closeSettings()"></div>

<script>
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const icon = document.getElementById('hamburgerIcon');
    
    if (menu.classList.contains('hidden')) {
        menu.classList.remove('hidden');
        icon.innerHTML = HeroIcons.get('xMark', 'outline', 'w-6 h-6');
    } else {
        menu.classList.add('hidden');
        icon.innerHTML = HeroIcons.get('bars3', 'outline', 'w-6 h-6');
    }
}

function openSettings(event) {
    event.preventDefault();
    const panel = document.getElementById('settingsPanel');
    const overlay = document.getElementById('settingsOverlay');
    
    // เปิด panel
    panel.classList.remove('translate-x-full');
    overlay.classList.remove('hidden');
}

function closeSettings() {
    const panel = document.getElementById('settingsPanel');
    const overlay = document.getElementById('settingsOverlay');
    
    // ปิด panel
    panel.classList.add('translate-x-full');
    overlay.classList.add('hidden');
}

// ปิดเมื่อกด ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeSettings();
    }
});
</script>
<?php endif; ?>
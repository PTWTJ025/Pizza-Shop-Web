<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ตรวจสอบว่า login หรือไม่ (optional - ไม่บังคับ)
$user = currentUser();
$isLoggedIn = ($user !== null);

if (isset($_GET['query'])) {
    $query = addslashes($_GET['query']); // ป้องกัน SQL Injection
    // ค้นหาจากชื่อหรือคำอธิบาย และเรียงลำดับให้สินค้าหมด stock ไปอยู่ท้ายสุด
    $food_sql = "SELECT * FROM food WHERE (name LIKE '%" . $query . "%' OR description LIKE '%" . $query . "%') ORDER BY CASE WHEN stock <= 0 THEN 1 ELSE 0 END, fid";
} else {
    // เรียงลำดับให้สินค้าหมด stock ไปอยู่ท้ายสุด
    $food_sql = "SELECT * FROM food ORDER BY CASE WHEN stock <= 0 THEN 1 ELSE 0 END, fid";
}

$result = $conn->query($food_sql);

// เก็บข้อมูลไว้ใน array ก่อน (เพราะ num_rows จะ fetch ข้อมูลหมด)
$pizzas = [];
while ($row = $result->fetch_assoc()) {
    $pizzas[] = $row;
}
$hasProducts = count($pizzas) > 0;

// ดึงรูปพิซซ่า 3 อันแบบสุ่มสำหรับ slider (เฉพาะที่มี stock)
$slider_sql = "SELECT * FROM food WHERE stock > 0 ORDER BY RANDOM() LIMIT 3";
$slider_result = $conn->query($slider_sql);
$slider_images = [];
while ($slider_row = $slider_result->fetch_assoc()) {
    $slider_images[] = $slider_row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Super Delicious Pizza';
    include('../components/main-component.php'); 
    ?>
    <link rel="stylesheet" href="../css/index.css">
</head>
<body class="bg-dark-pattern">
    <?php 
    $orderCount = 0; // Guest mode - no cart
    include('../components/navbar.php'); 
    ?>

    <!-- Hero Banner -->
    <section class="container mx-auto px-4 py-4 sm:py-8">
        <div class="relative overflow-hidden rounded-lg h-[250px] sm:h-[350px] md:h-[450px] lg:h-[500px]">
            <div class="slider-container flex transition-transform duration-500 ease-in-out h-full absolute inset-0">
                <?php foreach ($slider_images as $index => $pizza): ?>
                <div class="slide w-full flex-shrink-0 h-full relative">
                    <?php if ($isLoggedIn && $user->type === 'customer'): ?>
                        <a href="show.php?fid=<?php echo $pizza['fid']; ?>&name=<?php echo urlencode($pizza['name']); ?>" class="block w-full h-full">
                    <?php else: ?>
                        <a href="login.php" class="block w-full h-full">
                    <?php endif; ?>
                        <img src="<?php echo htmlspecialchars($pizza['picture']); ?>" 
                             alt="<?php echo htmlspecialchars($pizza['name']); ?>" 
                             class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-70"></div>
                        <div class="hero-content absolute bottom-4 sm:bottom-8 left-4 sm:left-8 right-4 sm:right-8">
                            <h2 class="hero-title text-xl sm:text-3xl md:text-4xl font-bold text-white mb-1 sm:mb-2"><?php echo htmlspecialchars($pizza['name']); ?></h2>
                            <p class="hero-description text-sm sm:text-base md:text-lg text-gray-200 mb-2 sm:mb-4 line-clamp-2">สั่งเลย! รสชาติเลิศ พิซซ่าสุดพิเศษที่คุณต้องลอง</p>
                            <span class="text-white text-lg sm:text-xl md:text-2xl font-bold">฿<?php echo number_format($pizza['price'], 0); ?></span>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Slider Dots -->
            <div class="absolute bottom-2 sm:bottom-4 left-1/2 transform -translate-x-1/2 flex space-x-2 z-10">
                <?php foreach ($slider_images as $index => $pizza): ?>
                <span class="slider-dot w-2 h-2 sm:w-3 sm:h-3 rounded-full cursor-pointer transition-all <?php echo $index === 0 ? 'bg-orange-500' : 'bg-gray-400'; ?>"></span>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Menu Section -->
    <div class="container mx-auto index-container py-4 sm:py-8 px-4">
        <div class="text-center mb-6 sm:mb-8">
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-bold text-white mb-2">
                OUR <span style="color: #FF8C00;">MENU</span>
            </h2>
            <p class="text-sm sm:text-base text-gray-400">เลือกพิซซ่าที่คุณชอบ</p>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
            <?php
            if ($hasProducts) {
                foreach ($pizzas as $row) {
                    $stock = isset($row['stock']) ? intval($row['stock']) : 999;
                    $is_out_of_stock = ($stock <= 0);
            ?>
                <div class="pizza-card bg-gray-900 rounded-lg overflow-hidden border border-gray-800 hover:border-orange-500 transition-all <?php echo $is_out_of_stock ? 'opacity-60' : ''; ?>">
                    <div class="relative overflow-hidden group">
                        <img src='<?php echo htmlspecialchars($row["picture"]); ?>' 
                             alt='<?php echo htmlspecialchars($row["name"]); ?>' 
                             class="w-full h-48 sm:h-56 object-cover group-hover:scale-110 transition-transform duration-300">
                        <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-60"></div>
                        <?php if ($is_out_of_stock): ?>
                        <div class="absolute inset-0 bg-black bg-opacity-70 flex items-center justify-center">
                            <span class="text-white text-xl font-bold">สินค้าหมด</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-3 sm:p-4">
                        <h3 class="text-base sm:text-lg font-bold text-white mb-1 sm:mb-2 line-clamp-1"><?php echo htmlspecialchars($row["name"]); ?></h3>
                        <p class="text-xs sm:text-sm text-gray-400 mb-3 sm:mb-4 line-clamp-2"><?php echo htmlspecialchars($row["description"] ?? ''); ?></p>
                        <div class="flex items-center justify-between">
                            <span class="text-lg sm:text-xl font-bold text-orange-500">฿<?php echo number_format($row["price"], 0); ?></span>
                            <?php if ($is_out_of_stock): ?>
                                <span class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg bg-gray-700 text-gray-400 text-sm font-medium cursor-not-allowed">
                                    หมดแล้ว
                                </span>
                            <?php elseif ($isLoggedIn && $user->type === 'customer'): ?>
                                <!-- Customer login แล้ว - ไปหน้า show.php -->
                                <a href="show.php?fid=<?php echo $row['fid']; ?>&name=<?php echo urlencode($row['name']); ?>" 
                                   class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white text-sm font-medium flex items-center gap-1 sm:gap-2 transition-colors">
                                    <span class="inline-block w-4 h-4"></span>
                                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-4 h-4');</script>
                                    <span class="hidden sm:inline">เลือก</span>
                                </a>
                            <?php else: ?>
                                <!-- Guest - ไปหน้า login -->
                                <a href="login.php" class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white text-sm font-medium flex items-center gap-1 sm:gap-2 transition-colors">
                                    <span class="inline-block w-4 h-4"></span>
                                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-4 h-4');</script>
                                    <span class="hidden sm:inline">เลือก</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php
                }
            } else {
                echo '<div class="col-span-full text-center py-12"><p class="text-gray-500 text-xl">ไม่พบรายการพิซซ่าในฐานข้อมูล</p></div>';
            }
            ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="border-t border-gray-800 mt-8 sm:mt-16 py-6 sm:py-8" style="background-color: #0a0a0a;">
        <div class="container mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm sm:text-base">© 2023 <span class="text-orange-500 font-bold">Pizza_Black</span>. All rights reserved.</p>
            <p class="text-gray-600 text-xs sm:text-sm mt-2">Free Home Delivery</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sliderContainer = document.querySelector('.slider-container');
            const slides = document.querySelectorAll('.slide');
            const sliderDots = document.querySelectorAll('.slider-dot');

            let slideIndex = 0;
            let autoSlideInterval;

            function showSlides(index) {
                if (index >= slides.length) {
                    slideIndex = 0;
                } else if (index < 0) {
                    slideIndex = slides.length - 1;
                } else {
                    slideIndex = index;
                }
                
                // แต่ละ slide กว้าง 100%
                const translateValue = -slideIndex * 100;
                sliderContainer.style.transform = `translateX(${translateValue}%)`;
                
                sliderDots.forEach((dot, i) => {
                    if (i === slideIndex) {
                        dot.classList.remove('bg-gray-400');
                        dot.classList.add('bg-orange-500');
                    } else {
                        dot.classList.remove('bg-orange-500');
                        dot.classList.add('bg-gray-400');
                    }
                });
            }

            function autoSlide() {
                slideIndex++;
                if (slideIndex >= slides.length) {
                    slideIndex = 0;
                }
                showSlides(slideIndex);
            }
            
            // เริ่มเลื่อนอัตโนมัติหลังจากโหลดเสร็จ
            setTimeout(() => {
                autoSlideInterval = setInterval(autoSlide, 4000);
            }, 500);

            // คลิก dot เพื่อเปลี่ยนสไลด์
            sliderDots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    clearInterval(autoSlideInterval);
                    showSlides(index);
                    autoSlideInterval = setInterval(autoSlide, 4000);
                });
            });
        });
    </script>
</body>
</html>

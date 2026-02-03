<!DOCTYPE html>
<html lang="th">

<head>
    <?php
    session_start();
    $pageTitle = 'Pizza_Black - Login';
    include('../components/main-component.php');
    ?>
    <link rel="stylesheet" href="../css/auth.css">
</head>

<body class="pizza-pattern min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md mx-auto px-4 sm:px-6 lg:px-8 animate-fade-in-up">
        <!-- Logo Section -->
        <div class="text-center mb-6 sm:mb-8">
            <div class="inline-block p-3 sm:p-4 rounded-full mb-3 sm:mb-4" style="background: rgba(255, 140, 0, 0.1);">
                <img src="../img/pizza-hand.png" alt="Pizza Black" class="w-16 h-16 sm:w-20 sm:h-20 lg:w-24 lg:h-24 drop-shadow-2xl">
            </div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-2 text-shadow">Pizza<span style="color: #FF8C00;">_Black</span></h1>
            <p class="text-sm sm:text-base text-gray-400">ร้านพิซซ่าคุณภาพ รสชาติเลิศ</p>
        </div>

        <!-- Login Card -->
        <div class="glass-effect rounded-lg shadow-2xl overflow-hidden">
            <div class="p-6 sm:p-8 lg:p-10">
                <h2 class="text-xl sm:text-2xl font-bold text-white mb-4 sm:mb-6 text-center">
                    เข้าสู่ระบบ
                </h2>

                <!-- Login Form -->
                <form id="loginForm" method="POST" action="../api/login_db.php">
                    <!-- Success Message -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="bg-green-900 bg-opacity-50 border-l-4 border-green-500 text-green-200 px-3 sm:px-4 py-2 sm:py-3 rounded mb-4 sm:mb-6 flex items-center text-sm sm:text-base animate-slide-in">
                            <span class="inline-block w-5 h-5 mr-2 sm:mr-3 flex-shrink-0"></span>
                            <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('checkCircle', 'solid', 'w-5 h-5');</script>
                            <span><?php echo htmlspecialchars($_SESSION['success']); ?></span>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <!-- Error Message Container -->
                    <div id="errorMessage" class="hidden bg-red-900 bg-opacity-50 border-l-4 border-red-500 text-red-200 px-3 sm:px-4 py-2 sm:py-3 rounded mb-4 sm:mb-6 flex items-center text-sm sm:text-base">
                        <span class="inline-block w-5 h-5 mr-2 sm:mr-3 flex-shrink-0"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('exclamationCircle', 'solid', 'w-5 h-5');</script>
                        <span id="errorText"></span>
                    </div>

                    <div class="relative mb-4 sm:mb-6">
                        <input
                            type="email"
                            name="email"
                            placeholder=" "
                            required
                            class="w-full px-4 py-3 pl-11 bg-gray-900 border-2 border-gray-700 rounded-xl text-white text-base placeholder-transparent focus:outline-none focus:border-orange-500 transition-all">
                        <label class="floating-label">อีเมล</label>
                        <span class="inline-block w-5 h-5 text-gray-400 absolute left-3.5 top-1/2 transform -translate-y-1/2"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('envelope', 'outline', 'w-5 h-5');</script>
                    </div>

                    <div class="relative mb-4 sm:mb-6">
                        <input
                            type="password"
                            name="password"
                            id="loginPassword"
                            placeholder=" "
                            required
                            class="w-full px-4 py-3 pl-11 pr-11 bg-gray-900 border-2 border-gray-700 rounded-xl text-white text-base placeholder-transparent focus:outline-none focus:border-orange-500 transition-all">
                        <label class="floating-label">รหัสผ่าน</label>
                        <span class="inline-block w-5 h-5 text-gray-400 absolute left-3.5 top-1/2 transform -translate-y-1/2"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('lockClosed', 'outline', 'w-5 h-5');</script>
                        <button type="button" onclick="togglePassword('loginPassword', this)" class="absolute right-3.5 top-[60%] transform -translate-y-1/2 text-gray-400 hover:text-orange-500 transition-colors">
                            <span class="inline-block w-5 h-5" id="eyeIcon"></span>
                            <script>document.getElementById('eyeIcon').innerHTML = HeroIcons.get('eye', 'outline', 'w-5 h-5');</script>
                        </button>
                    </div>

                    <button
                        type="submit"
                        name="owner"
                        class="w-full py-3 rounded-xl text-white font-bold text-lg btn-orange transition-all hover:transform hover:-translate-y-1">เข้าสู่ระบบ
                    </button>
                </form>

                <!-- Register Link -->
                <div class="mt-4 sm:mt-6 text-center">
                    <p class="text-sm sm:text-base text-gray-400">
                        ยังไม่มีบัญชี ?
                        <a href="register.php" class="text-orange-500 hover:text-orange-400 font-bold transition-colors">
                            สมัครสมาชิก
                        </a>
                    </p>
                </div>

                <!-- Back to Home -->
                <div class="mt-3 sm:mt-4 text-center">
                    <a href="index.php" class="text-gray-500 hover:text-gray-300 transition-colors inline-flex items-center text-xs sm:text-sm">
                        <span>กลับหน้าแรก</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const iconSpan = button.querySelector('span');

            if (input.type === 'password') {
                input.type = 'text';
                iconSpan.innerHTML = HeroIcons.get('eyeSlash', 'outline', 'w-5 h-5');
            } else {
                input.type = 'password';
                iconSpan.innerHTML = HeroIcons.get('eye', 'outline', 'w-5 h-5');
            }
        }

        // จับ form submit event (รอให้ HTML โหลดเสร็จก่อน)
        document.addEventListener('DOMContentLoaded', function() {
            const errorMessage = document.getElementById('errorMessage');
            const errorText = document.getElementById('errorText');

            document.getElementById('loginForm').addEventListener('submit', async function(e) {
                e.preventDefault(); // ป้องกันไม่ให้ form submit แบบปกติ

                // ซ่อน error message
                errorMessage.classList.add('hidden');

                // ดึงข้อมูลจาก form
                const formData = new FormData(this);

                try {
                    // ส่ง request ไปที่ API
                    const response = await fetch('../api/login_db.php', {
                        method: 'POST',
                        body: formData
                    });

                    // แปลง response เป็น JSON
                    const data = await response.json();

                    // ตรวจสอบผลลัพธ์
                    if (data.success) {
                        // Login สำเร็จ
                        // Redirect ตาม user type
                        if (data.user.type === 'owner') {
                            window.location.href = 'owner.php';
                        } else if (data.user.type === 'customer') {
                            window.location.href = 'index.php';  // Customer ไปหน้า index
                        }
                    } else {
                        // Login ไม่สำเร็จ - แสดง error
                        errorText.textContent = data.message;
                        errorMessage.classList.remove('hidden');
                    }
                } catch (error) {
                    // เกิด error
                    errorText.textContent = 'เกิดข้อผิดพลาด: ' + error.message;
                    errorMessage.classList.remove('hidden');
                }
            });
        });
    </script>
</body>

</html>

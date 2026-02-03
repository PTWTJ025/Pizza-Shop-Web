<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ถ้า login แล้วให้ redirect ไปหน้าที่เหมาะสม
$user = AuthMiddleware::check();
if ($user) {
    if ($user->type === 'owner') {
        header("Location: owner.php");
    } else {
        header("Location: index.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Register';
    include('../components/main-component.php'); 
    ?>
    <link rel="stylesheet" href="../css/auth.css">
</head>

<body class="pizza-pattern min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md animate-fade-in-up">
        <!-- Logo Section -->
        <div class="text-center mb-8">
            <div class="inline-block p-4 rounded-full mb-4" style="background: rgba(255, 140, 0, 0.1);">
                <img src="../img/pizza-hand.png" alt="Pizza Black" class="w-20 h-20 drop-shadow-2xl">
            </div>
            <h1 class="text-3xl font-bold text-white mb-2 text-shadow">Pizza<span style="color: #FF8C00;">_Black</span></h1>
            <p class="text-gray-400">สมัครสมาชิกเพื่อสั่งพิซซ่า</p>
        </div>

        <!-- Register Card -->
        <div class="glass-effect rounded-lg shadow-2xl overflow-hidden">
            <div class="p-8">
                <h2 class="text-2xl font-bold text-white mb-6 text-center">
                    สมัครสมาชิก
                </h2>

                <!-- Error Messages -->
                <div id="errorMessage" class="hidden bg-red-900 bg-opacity-50 border-l-4 border-red-500 text-red-200 px-4 py-3 rounded mb-6 flex items-center animate-slide-in">
                    <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    </svg>
                    <span id="errorText"></span>
                </div>

                <!-- Success Messages -->
                <div id="successMessage" class="hidden bg-green-900 bg-opacity-50 border-l-4 border-green-500 text-green-200 px-4 py-3 rounded mb-6 flex items-center animate-slide-in">
                    <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span id="successText"></span>
                </div>

                <!-- Register Form -->
                <form action="../api/register_db.php" method="post" class="space-y-4">
                    <!-- Name -->
                    <div class="relative input-group">
                        <input 
                            type="text" 
                            name="name" 
                            placeholder=" "
                            required
                            class="w-full px-4 py-3 pl-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all"
                        >
                        <label class="floating-label">ชื่อ-นามสกุล</label>
                        <svg class="input-icon absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>

                    <!-- Email -->
                    <div class="relative input-group">
                        <input 
                            type="email" 
                            name="email" 
                            placeholder=" "
                            required
                            class="w-full px-4 py-3 pl-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all"
                        >
                        <label class="floating-label">อีเมล</label>
                        <svg class="input-icon absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                    </div>

                    <!-- Phone -->
                    <div class="relative input-group">
                        <input 
                            type="tel" 
                            name="phone" 
                            placeholder=" "
                            required
                            pattern="[0-9]{10}"
                            class="w-full px-4 py-3 pl-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all"
                        >
                        <label class="floating-label">เบอร์โทรศัพท์ (10 หลัก)</label>
                        <svg class="input-icon absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                    </div>

                    <!-- Address -->
<div class="relative input-group">
    <textarea 
        name="address" 
        placeholder=" "
        required
        class="w-full px-4 py-3 pl-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all resize-none overflow-hidden"
        style="height: 48px; min-height: 48px;"
    ></textarea>
    <label class="floating-label">ที่อยู่</label>
    <svg class="input-icon absolute left-4 top-3.5 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
    </svg>
</div>

                    
                    <!-- Password -->
                    <div class="relative input-group">
                        <input 
                            type="password" 
                            name="password" 
                            id="registerPassword"
                            placeholder=" "
                            required
                            minlength="6"
                            class="w-full px-4 py-3 pl-12 pr-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all"
                        >
                        <label class="floating-label">รหัสผ่าน (อย่างน้อย 6 ตัว)</label>
                        <svg class="input-icon absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        <button type="button" onclick="togglePassword('registerPassword', this)" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-orange-500 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Confirm Password -->
                    <div class="relative input-group">
                        <input 
                            type="password" 
                            name="confirm_password" 
                            id="confirmPassword"
                            placeholder=" "
                            required
                            minlength="6"
                            class="w-full px-4 py-3 pl-12 pr-12 border-2 border-gray-700 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-orange-500 transition-all"
                        >
                        <label class="floating-label">ยืนยันรหัสผ่าน</label>
                        <svg class="input-icon absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <button type="button" onclick="togglePassword('confirmPassword', this)" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-orange-500 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <button 
                        type="submit" 
                        name="register"
                        class="w-full py-3 rounded-xl text-white font-bold text-lg btn-orange mt-6"
                    >
                        สมัครสมาชิก
                    </button>
                </form>

                <!-- Login Link -->
                <div class="mt-6 text-center">
                    <p class="text-gray-400">
                        มีบัญชีอยู่แล้ว ? 
                        <a href="login.php" class="text-orange-500 hover:text-orange-400 font-bold transition-colors">
                            เข้าสู่ระบบ
                        </a>
                    </p>
                </div>
                <!-- Back to Home -->
                <div class="mt-4 text-center">
                    <a href="index.php" class="text-gray-500 hover:text-gray-300 transition-colors inline-flex items-center text-sm">
                        <!-- <i class="fas fa-arrow-left mr-2"></i> -->
                        <span>กลับหน้าแรก</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const svg = button.querySelector('svg');
            
            if (input.type === 'password') {
                input.type = 'text';
                svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>';
            } else {
                input.type = 'password';
                svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>';
            }
        }

        // Validate password match
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.querySelector('textarea[name="address"]');
    
    function autoResize() {
        this.style.height = '48px';
        this.style.height = Math.max(48, this.scrollHeight) + 'px';
    }
    
    textarea.addEventListener('input', autoResize);
});


    </script>
</body>
</html>

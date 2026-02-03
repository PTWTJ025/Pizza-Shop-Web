<!-- Custom Popup Component -->
<div id="customPopup" class="fixed inset-0 hidden items-center justify-center backdrop-blur-sm">
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all scale-95 opacity-0" id="popupContent">
        <!-- Popup Header -->
        <div class="p-6 border-b border-gray-700">
            <div class="flex items-center gap-3">
                <div id="popupIcon" class="w-12 h-12 rounded-full flex items-center justify-center">
                    <!-- Icon will be inserted here -->
                </div>
                <h3 id="popupTitle" class="text-xl font-bold text-white"></h3>
            </div>
        </div>

        <!-- Popup Body -->
        <div class="p-6">
            <p id="popupMessage" class="text-gray-300 text-base leading-relaxed"></p>
        </div>

        <!-- Popup Footer -->
        <div id="popupFooter" class="p-6 border-t border-gray-700 flex gap-3">
            <!-- Buttons will be inserted here -->
        </div>
    </div>
</div>

<style>
    #customPopup.show {
        display: flex !important;
    }
    
    #customPopup.show #popupContent {
        animation: popupSlideIn 0.3s ease-out forwards;
    }
    
    @keyframes popupSlideIn {
        from {
            transform: scale(0.9) translateY(-20px);
            opacity: 0;
        }
        to {
            transform: scale(1) translateY(0);
            opacity: 1;
        }
    }
    
    #customPopup.hide #popupContent {
        animation: popupSlideOut 0.2s ease-in forwards;
    }
    
    @keyframes popupSlideOut {
        from {
            transform: scale(1) translateY(0);
            opacity: 1;
        }
        to {
            transform: scale(0.9) translateY(-20px);
            opacity: 0;
        }
    }
</style>

<script>
// Custom Popup Functions
const CustomPopup = {
    // Alert Popup
    alert: function(message, title = 'แจ้งเตือน', type = 'info') {
        return new Promise((resolve) => {
            this.show({
                title: title,
                message: message,
                type: type,
                buttons: [
                    {
                        text: 'ตกลง',
                        class: 'flex-1 px-6 py-3 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-medium transition-all',
                        onClick: () => {
                            this.hide();
                            resolve(true);
                        }
                    }
                ]
            });
        });
    },

    // Confirm Popup
    confirm: function(message, title = 'ยืนยัน', confirmText = 'ตกลง', cancelText = 'ยกเลิก') {
        return new Promise((resolve) => {
            this.show({
                title: title,
                message: message,
                type: 'warning',
                buttons: [
                    {
                        text: cancelText,
                        class: 'flex-1 px-6 py-3 rounded-lg bg-gray-700 hover:bg-gray-600 text-white font-medium transition-all',
                        onClick: () => {
                            this.hide();
                            resolve(false);
                        }
                    },
                    {
                        text: confirmText,
                        class: 'flex-1 px-6 py-3 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-medium transition-all',
                        onClick: () => {
                            this.hide();
                            resolve(true);
                        }
                    }
                ]
            });
        });
    },

    // Success Popup
    success: function(message, title = 'สำเร็จ') {
        return this.alert(message, title, 'success');
    },

    // Error Popup
    error: function(message, title = 'ข้อผิดพลาด') {
        return this.alert(message, title, 'error');
    },

    // Warning Popup
    warning: function(message, title = 'คำเตือน') {
        return this.alert(message, title, 'warning');
    },

    // Show Popup
    show: function(config) {
        const popup = document.getElementById('customPopup');
        const title = document.getElementById('popupTitle');
        const message = document.getElementById('popupMessage');
        const icon = document.getElementById('popupIcon');
        const footer = document.getElementById('popupFooter');

        // Set title and message
        title.textContent = config.title;
        message.textContent = config.message;

        // Set icon based on type
        const icons = {
            success: { icon: 'checkCircle', color: 'bg-green-500' },
            error: { icon: 'xCircle', color: 'bg-red-500' },
            warning: { icon: 'exclamationTriangle', color: 'bg-yellow-500' },
            info: { icon: 'informationCircle', color: 'bg-blue-500' }
        };

        const iconConfig = icons[config.type] || icons.info;
        icon.className = `w-12 h-12 rounded-full flex items-center justify-center ${iconConfig.color}`;
        icon.innerHTML = HeroIcons.get(iconConfig.icon, 'solid', 'w-7 h-7 text-white');

        // Set buttons
        footer.innerHTML = '';
        config.buttons.forEach(button => {
            const btn = document.createElement('button');
            btn.textContent = button.text;
            btn.className = button.class;
            btn.onclick = button.onClick;
            footer.appendChild(btn);
        });

        // Show popup
        popup.classList.remove('hide');
        popup.classList.add('show');
    },

    // Hide Popup
    hide: function() {
        const popup = document.getElementById('customPopup');
        popup.classList.add('hide');
        
        setTimeout(() => {
            popup.classList.remove('show', 'hide');
        }, 200);
    }
};

// Close popup when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const popup = document.getElementById('customPopup');
    if (popup) {
        popup.addEventListener('click', function(e) {
            if (e.target === popup) {
                CustomPopup.hide();
            }
        });
    }
});

// Override default alert and confirm (optional)
// window.alert = (msg) => CustomPopup.alert(msg);
// window.confirm = (msg) => CustomPopup.confirm(msg);
</script>

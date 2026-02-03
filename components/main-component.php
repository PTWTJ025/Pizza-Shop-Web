<?php
/**
 * Main Component
 * โหลด CSS, JavaScript, Fonts และ Meta Tags ที่จำเป็นทั้งหมด
 * ใช้ใน <head> tag ของทุกหน้า
 */
$pageTitle = $pageTitle ?? 'Pizza_Black';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($pageTitle); ?></title>
<link rel="icon" href="../img/settings_icon.png">

<!-- Google Fonts - IBM Plex Sans Thai & Poppins -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@100;200;300;400;500;600;700&family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

<!-- Heroicons (via JavaScript) -->
<?php include_once __DIR__ . '/heroicons.php'; ?>

<!-- Global Theme CSS -->
<link rel="stylesheet" href="../css/global-theme.css">

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    'pizza-orange': '#FA8112',
                    'pizza-orange-light': '#FFB84D',
                    'pizza-dark': '#2a2d2e',
                    'pizza-black': '#0a0a0a',
                }
            }
        }
    }
</script>


<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

// ดึงข้อมูล owner
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

// นับจำนวนออเดอร์
$status = "ยังไม่สั่งซื้อ";
$result_orders = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . intval($uid) . ' AND status = \'' . addslashes($status) . '\'');
$order_count = 0;
while ($result_orders->fetch_assoc()) {
    $order_count++;
}

// ดึงข้อมูลพิซซ่าที่จะแก้ไข
if(isset($_POST['fid'])){
    $fid = intval($_POST['fid']);
    $result = $conn->query('SELECT * FROM food WHERE fid = ' . $fid);
    $fid_row = $result->fetch_assoc();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Pizza_Black</title>
    <meta charset="UTF-8">
    <link rel="icon" href="img/settings_icon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" type="text/css" href="style_profile.css">
</head>

<body>
    <nav id="topNav" class="navbar nav">
        <div class="container">
            <a  href="owner_pizza.php" class="navbar-brand">
                <img src="img/pizza-hand.png" alt="Logo" class="navbar-logo">Pizza_Black
            </a>

            <ul class="navbar-nav">
                <!-- User Profile Image Placeholder -->
                <li class="nav-link">
                    <a href="profile.php" class="icon-link">
                        <div class="profile-image">
                            <img src="<?php echo !empty($uid_row['url']) ? $uid_row['url'] : '../img/customer.png'; ?>" alt="User Profile Image" class="rounded-image" id="profile-image">
                        </div>
                    </a>
                </li>

                <!-- Settings Icon -->
                <li class="nav-link">
                    <a href="#" onclick="openSettings(event)">
                        <img src="img/setting1.png" alt="Settings Icon" class="setting-icon">
                    </a>
                </li>

                <!-- Shopping Cart Icon -->
                <?php if ($uid_row['type'] === 'customer') { ?>
                    <li class="nav-link">
                        <a href="cart_shopping.php">
                            <span class="item-count"><?php echo $order_count ?></span>
                            <img src="img/basket-icon.png" alt="Cart Icon" class="icon1">
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </nav>

    <div class="ct-main-menu">
        <div class="ct-menu">
            <form action="../admin/edit_pizza_check.php" method="post">
                <div class="ct-menu-info">
                    <h2>แก้ไขพิซซ่า</h2>

                    
                    <div class="ct-input">
                        <label for="name">Name</label>
                        <input type="text" name="name" value="<?php echo $fid_row['name'] ?>">
                    </div>
                    <div class="ct-input">
                        <label for="name">Url Picture</label>
                        <input type="text" name="picture" value="<?php echo $fid_row['picture'] ?>">
                    </div>
                    <div class="ct-input">
                        <label for="name">Detail</label>
                        <input type="text" name="detail" value="<?php echo $fid_row['detail'] ?>">
                    </div>
                    <div class="ct-input">
                        <label for="name">Price</label>
                        <input type="text" name="price" value="<?php echo $fid_row['price'] ?>">
                    </div>
                    <input type="hidden" name="fid" value="<?php echo $fid_row['fid'] ?>">
                </div>
                <div class="ct-menu-btn">
                    <button>บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    <div id="settingsPopup" class="popup">
        <div class="popup-content">
            <h2>เมนูตั้งค่า</h2>
            <ul>
                <li><a href="<?php echo ($uid_row['type'] === 'customer') ? 'customer.php' : 'owner.php'; ?>">
                        <img src="img/home.png" alt="หน้าหลัก" class="menu-icon"> หน้าหลัก
                    </a></li>
                <li><a href="profile.php"><img src="img/profile.png" alt="ข้อมูลส่วนตัว" class="menu-icon"> ข้อมูลส่วนตัว</a></li>
                <li><a href="<?php echo ($uid_row['type'] === 'customer') ? 'order_list.php' : 'owner.php'; ?>">
                        <img src="img/delivery.png" alt="รายการคำสั่งซื้อ" class="menu-icon"> รายการคำสั่งซื้อ</a></li>
                <li><a href="login.php"><img src="img/logout.png" alt="ออกจากระบบ" class="menu-icon"> ออกจากระบบ</a></li>
            </ul>
        </div>
    </div>

</body>

<script>
   


    function openSettings(event) {
        const settingsPopup = document.getElementById('settingsPopup');
        settingsPopup.style.display = 'block';

        // คลิกที่ป๊อปอัพอื่นๆ เพื่อปิดป๊อปอัพ
        settingsPopup.addEventListener('click', function(event) {
            if (event.target === settingsPopup) {
                settingsPopup.style.display = 'none';
            }
        });

        event.preventDefault(); // ป้องกันการเลื่อนขึ้นไปด้านบน
    }
</script>

</html>

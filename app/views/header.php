<header class="header">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Earth Grocer</title>
        <link rel="stylesheet" href="public/css/header.css">
        <link rel="stylesheet" href="public/css/snow-theme.css">
        <link rel="icon" href="favicon.ico" type="image/x-icon">
    </head>
    <div class="utility-bar">
🚚 Guaranteed Delivery • 🕒 Order by 2 PM for Same-Day Dispatch • 🌱 Explore Our New Organic Section    </div>
    <!-- Main Header -->
    <div class="header-main">
        <!-- Logo -->
        <div class="logo">
            <a href="index.php"><img src="public/images/logo.png" alt="Earth Grocer" class="navlogo" style="width:100px; height:100px;"></a>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php?controller=product&action=shop">Products</a></li>
                <li><a href="index.php?controller=brand&action=shop">Brands</a></li>
                <li><a href="index.php?controller=home&action=about_us">About Us</a></li>
            </ul>
        </nav>
        <!-- Search Bar (Centered) -->
        <form class="search-form" action="index.php" method="get" autocomplete="off">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="shop">
            <input type="text" name="search" class="search-input" placeholder="🔍 Search products..." aria-label="Search products">
            <div class="search-dropdown" aria-live="polite"></div>
        </form>

        <!-- Icons: Account & Cart -->
        <div class="header-icons">
            <!-- Account Dropdown (Pure CSS) -->
            <div class="dropdown account-dropdown">
                <div class="icon-btn account-icon">👤</div>
                <div class="dropdown-menu">
                    <?php if (isset($_SESSION['member_id'])) { ?>
                        <a href="index.php?controller=profile&action=view">Profile</a>
                        <a href="index.php?controller=auth&action=logout">Logout</a>
                    <?php } else { ?>
                        <a href=" index.php?controller=auth&action=login">Login</a>
                    <?php } ?>
                </div>
            </div>

            <!-- Cart -->
            <a href="index.php?controller=cart&action=list" class="icon-btn cart-icon" title="Cart">
                🛒
                <span class="cart-badge"></span>
            </a>
        </div>
    </div>

</header>

<!-- Fixed Snow Theme Toggle at Bottom Right -->
<div class="snow-theme-fixed">
    <button class="theme-toggle-btn" title="Toggle Snow Theme">
        <span class="theme-toggle-icon">☀️</span>
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        getCartCount();
    });

    async function getCartCount() {
        try {
            const res = await fetch('index.php?controller=cart&action=item_count', {
                method: 'GET'
            })
            if (res.ok) {
                const data = await res.json();
                if (data.success === false) {
                    return;
                }
                document.querySelector('.cart-badge').textContent = data.count ? data.count : '0';
                document.querySelector('.cart-badge').style.display = 'block';
            }

        } catch (err) {
            console.error('Error: ' + err);
        }
    }
</script>
<script src="public/js/search-suggest.js"></script>
<script src="public/js/snow-theme.js"></script>
<script src="public/js/showAlert.js"></script>
<?php
require_once __DIR__ . '/../../helpers/Icons.php';

$adminUsername = $_SESSION['admin_username'] ?? 'Staff';
$adminRole = $_SESSION['admin_role'] ?? 'Staff';
?>

<link rel="stylesheet" href="/earth_grocer/public/css/sidebar.css">

<div class="sidebar-container">
    <aside id="sidebar">
        <div class="sidebar-header">
            <span class="sidebar-user">
                <?= Icons::get('user-circle') ?> Hi, <?= htmlspecialchars($adminUsername) ?>
            </span>
            <button id="toggle-btn" class="toggle-button"><?= Icons::get('bars') ?></button>
        </div>
        <div class="sidebar-content">
            <ul class="menu">
                <!-- Dashboard -->
                <li>
                    <a href="index.php?controller=dashboard&action=index" class="menu-link">
                        <?= Icons::get('tachometer-alt') ?> Dashboard
                    </a>
                </li>

                 <!-- Brand -->
                 <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('images') ?> Brand
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=brand&action=brand_add" class="menu-link">Add Brand</a></li>
                        <li><a href="index.php?controller=brand&action=brand_list" class="menu-link">View Brand</a></li>
                    </ul>
                </li>
                
                 <!-- category -->
                 <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('tags') ?> Category
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=category&action=category_add" class="menu-link">Add Category</a></li>
                        <li><a href="index.php?controller=category&action=category_list" class="menu-link">View Category</a></li>
                    </ul>
                </li>
                
                
                <!-- Product -->
                <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('box') ?> Product
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=product&action=new" class="menu-link" target="_blank">Add Product</a></li>
                        <li><a href="index.php?controller=product&action=list" class="menu-link">View Product</a></li>
                    </ul>
                </li>
                
                <!-- Promotion -->
                <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('percent') ?> Promotion
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=promotion&action=new" class="menu-link">Add Promotion</a></li>
                        <li><a href="index.php?controller=promotion&action=list" class="menu-link">View Promotion</a></li>
                    </ul>
                </li>
                
                <!-- Order -->
                <li>
                    <a href="index.php?controller=order&action=cms_order_list" class="menu-link submenu-toggle">
                        <?= Icons::get('shopping-cart') ?> Order
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=order&action=cms_create_order" class="menu-link">Add Order</a></li>
                        <li><a href="index.php?controller=order&action=cms_order_list" class="menu-link">View Order</a></li>
                    </ul>
                </li>
                
                <!-- Member -->
                <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('users') ?> Member
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=member&action=customer_add" class="menu-link">Add Member</a></li>
                        <li><a href="index.php?controller=member&action=customer_list" class="menu-link">View Member</a></li>
                    </ul>
                </li>
                
                <!-- Membership -->
                <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('crown') ?> Membership
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=membershipLevel&action=level_add" class="menu-link">Add Level</a></li>
                        <li><a href="index.php?controller=membershipLevel&action=level_list" class="menu-link">View Levels</a></li>
                    </ul>
                </li>
                
                <!-- Staff -->
                <li>
                    <a href="#" class="menu-link submenu-toggle">
                        <?= Icons::get('user-tie') ?> Staff
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=admin&action=admin_create" class="menu-link">Add Staff</a></li>
                        <li><a href="index.php?controller=admin&action=admin_list" class="menu-link">View Staff</a></li>
                    </ul>
                </li>
                
                <!-- Rating -->
                <li>
                    <a href="index.php?controller=rating&action=rating_list" class="menu-link submenu-toggle">
                        <?= Icons::get('star') ?> Rating
                    </a>
                    <ul class="submenu">
                        <li><a href="index.php?controller=rating&action=rating_list" class="menu-link">View Rating</a></li>
                    </ul>
                </li>
                
                <!-- Divider -->
                <li class="menu-divider"></li>
                
                <!-- Staff Profile -->
                <li>
                    <a href="index.php?controller=admin&action=admin_profile" class="menu-link">
                        <?= Icons::get('address-card') ?> Staff Profile
                    </a>
                </li>
                
                <!-- Logout -->
                <li>
                    <a href="index.php?controller=auth&action=cms_logout" class="menu-link">
                        <?= Icons::get('sign-out-alt') ?> Logout
                    </a>
                </li>
            </ul>
        </div>
    </aside>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/earth_grocer/public/js/sidebar.js"></script>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header('Location: index.php?controller=auth&action=login');
    exit();
}

require_once __DIR__ . '/../helpers/HtmlHelper.php';
$user = $userData ?? null;
$membership = $membershipData ?? null;

if (!$user) {
    session_destroy();
    header('Location: index.php?controller=auth&action=login');
    exit();
}

// Get active tab from URL parameter
$activeTab = $_GET['tab'] ?? 'profile';
$validTabs = ['profile', 'orders', 'wallet', 'shipping', 'membership', 'wishlist'];
if (!in_array($activeTab, $validTabs)) {
    $activeTab = 'profile';
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Earth Grocer</title>
    <link rel="stylesheet" href="public/css/profile.css">
    <link rel="stylesheet" href="public/css/order_details.css">
    <link rel="stylesheet" href="public/css/checkout.css">
    <script src="public/js/order.js"></script>
    <script src="public/js/handlePayment.js"></script>
    <!-- Stripe.js -->
    <script src="https://js.stripe.com/v3/"></script>
    <?php if ($membership): ?>
    <style>
        .membership-icon-blink {
            animation: blink 5s steps(1, end) infinite;
        }

        @keyframes blink {
            0%, 60% { content: url('<?= $membership['image_open'] ?: 'public/images/member/membership_level/' . strtolower($membership['level_name']) . '_open.png' ?>'); }
            60.1%, 100% { content: url('<?= $membership['image_closed'] ?: 'public/images/member/membership_level/' . strtolower($membership['level_name']) . '_closed.png' ?>'); }
        }
    </style>
    <?php endif; ?>
    <script src="public/js/addToCart.js"></script>
    <script src="public/js/profile.js"></script>
    <script src="public/js/wallet.js"></script>
    <!-- Inline critical functions for tab navigation -->
    <script>
    const parseWishlistResponse = async (response) => {
        const contentType = response.headers.get('content-type') || '';
        const text = await response.text();
        const trimmed = (text || '').trim();
        const looksJson = contentType.includes('application/json') || trimmed.startsWith('{') || trimmed.startsWith('[');

        const tryParse = (payload) => {
            try {
                return JSON.parse(payload);
            } catch (_err) {
                return null;
            }
        };

        if (looksJson) {
            let parsed = tryParse(trimmed);
            if (!parsed) {
                const firstBrace = trimmed.indexOf('{');
                const lastBrace = trimmed.lastIndexOf('}');
                if (firstBrace !== -1 && lastBrace !== -1 && lastBrace > firstBrace) {
                    parsed = tryParse(trimmed.slice(firstBrace, lastBrace + 1));
                }
            }
            if (parsed) return parsed;
            console.error('Wishlist JSON parse error', trimmed);
            return { success: false, message: 'Invalid JSON response', raw: trimmed };
        }

        return { success: response.ok, message: trimmed || 'Unexpected response' };
    };

    async function removeFromWishlist(wishlistId, productId) {
        const message = 'Are you sure you want to remove this item from your wishlist?';
        if (typeof window.showConfirm === 'function') {
            const ok = await window.showConfirm(message);
            if (!ok) return;
        } else {
            if (!confirm(message)) return;
        }

        fetch('index.php?controller=wishlist&action=remove', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'wishlist_id=' + wishlistId + '&product_id=' + productId
        })
        .then(parseWishlistResponse)
        .then(data => {
            if (data.success) {
                if (typeof window.showAlert === 'function') {
                    window.showAlert('Removed from wishlist', 'success');
                }
                // Remove the card from DOM with animation
                const card = document.querySelector(`.wishlist-card[data-wishlist-id="${wishlistId}"]`);
                if (card) {
                    card.style.transition = 'all 0.3s';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        card.remove();
                        // Update count
                        const countEl = document.querySelector('.wishlist-count');
                        if (countEl) {
                            countEl.textContent = data.count + ' item(s)';
                        }
                        // Show empty state if no items left
                        if (data.count === 0) {
                            const grid = document.querySelector('.wishlist-grid');
                            if (grid) {
                                grid.innerHTML = `
                                    <div class="empty-state" style="text-align: center; padding: 40px 20px; grid-column: 1 / -1;">
                                        <p style="font-size: 48px; margin-bottom: 10px;">♡</p>
                                        <p style="color: #666; margin-bottom: 20px;">Your wishlist is empty</p>
                                        <a href="index.php?controller=product&action=shop" class="btn-add" style="display: inline-block; padding: 12px 24px; text-decoration: none;">
                                            BROWSE PRODUCTS
                                        </a>
                                    </div>
                                `;
                            }
                        }
                    }, 300);
                }
            } else {
                if (typeof window.showAlert === 'function') {
                    window.showAlert(data.message || 'Failed to remove item from wishlist', 'error');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (typeof window.showAlert === 'function') {
                window.showAlert('An error occurred. Please try again.', 'error');
            }
        });
    }
    </script>
</head>

<body>
    <?php include __DIR__ . '/header.php' ?>
    <div class="profile-container">
        <!-- Header -->
        <div class="profile-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <h1>MY PROFILE</h1>
            </div>
            <div class="header-actions">
                <a href="index.php" class="btn-secondary">← BACK TO SHOP</a>
            </div>
        </div>

        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Profile Picture Section -->
            <div class="profile-picture-section" style="position: relative;">
                <div class="profile-picture" id="profile-pic">
                    <?php if ($user['profile_picture']): ?>
                        <img src="<?= htmlspecialchars($user['profile_picture']) ?>?v=<?= time() ?>"
                            alt="Profile Picture">
                    <?php else: ?>
                        <div class="default-avatar">
                            <span><?= strtoupper(substr($user['name'], 0, 1)) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($membership): ?>
                    <div id="membership-display" style="display: none; position: absolute; top: 25px; left: 50%; transform: translateX(-50%); text-align: center;">
                        <div class="membership-card">
                            <div class="membership-card-info">
                                <img class="membership-icon-blink" id="membership-icon"
                                    src="<?= $membership['image_open'] ?: 'public/images/member/membership_level/' . strtolower($membership['level_name']) . '_open.png' ?>"
                                    alt="" style="width: 180px; height: auto; display: block; margin: 0 auto;">
                                <div class="membership-divider"></div>
                                <div class="membership-title">
                                    <?= strtoupper($membership['level_name']) ?>
                                </div>
                            </div>
                        </div>
                        <button onclick="showCertificateModal()" class="btn-add" style="padding: 10px 25px; margin-top: 15px;">
                            VIEW CERTIFICATE
                        </button>
                    </div>
                <?php endif; ?>
                <div style="position: relative; display: inline-block;">
                    <button id="btn-change-photo" class="btn-change-photo" onclick="togglePhotoMenu()">
                        CHANGE PHOTO
                    </button>
                    <div id="photo-menu" style="display: none; position: absolute; top: 100%; left: 50%; transform: translateX(-50%); margin-top: 5px; background: white; border: 2px solid #4CAF50; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 1000; min-width: 180px;">
                        <button onclick="triggerFileUpload()" style="width: 100%; padding: 12px 20px; border: none; background: none; text-align: left; cursor: pointer; font-weight: 500; transition: background 0.2s;" onmouseover="this.style.background='#f5f5f5'" onmouseout="this.style.background='none'">Upload Photo</button>
                        <button onclick="showWebcamModal(); hidePhotoMenu();" style="width: 100%; padding: 12px 20px; border: none; background: none; text-align: left; cursor: pointer; font-weight: 500; transition: background 0.2s; border-top: 1px solid #eee;" onmouseover="this.style.background='#f5f5f5'" onmouseout="this.style.background='none'">Take Selfie</button>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="profile-tabs">
                <div class="tab-nav">
                    <button class="tab-btn <?= $activeTab === 'profile' ? 'active' : '' ?>" onclick="showTab('profile')">PROFILE</button>
                    <button class="tab-btn <?= $activeTab === 'orders' ? 'active' : '' ?>" onclick="showTab('orders')">ORDER HISTORY</button>
                    <button class="tab-btn <?= $activeTab === 'wallet' ? 'active' : '' ?>" onclick="showTab('wallet')">WALLET</button>
                    <button class="tab-btn <?= $activeTab === 'shipping' ? 'active' : '' ?>" onclick="showTab('shipping')">SHIPPING ADDRESS</button>
                    <button class="tab-btn <?= $activeTab === 'membership' ? 'active' : '' ?>" onclick="showTab('membership')">MEMBERSHIP</button>
                    <button class="tab-btn <?= $activeTab === 'wishlist' ? 'active' : '' ?>" onclick="showTab('wishlist')">WISHLIST</button>
                </div>

                <!-- Flash Alert - Visible across all tabs -->
                <?php flash_alert() ?>

                <!-- Profile Tab -->
                <div id="profile-tab" class="tab-content <?= $activeTab === 'profile' ? 'active' : '' ?>">
                    <?php form_open('index.php?controller=profile&action=update', 'POST', 'id="profile-form" enctype="multipart/form-data"') ?>
                        <input type="file" id="profile-upload" name="profile_picture" accept="image/*"
                            style="display: none;">
                        <div class="info-section">
                            <h2>PERSONAL INFORMATION</h2>

                            <?php form_input('text', 'name', 'FULL NAME', $user['name'], 'id="name" required') ?>

                            <div class="input-group">
                                <label for="email">EMAIL ADDRESS</label>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <input type="email" id="email" name="email"
                                        value="<?= htmlspecialchars($user['email']) ?>" readonly style="flex: 1;">
                                    <button type="button" class="btn btn-secondary" onclick="showChangeEmailModal()" style="white-space: nowrap;">Change Email</button>
                                </div>
                            </div>

                            <div class="input-group">
                                <label for="phone">PHONE NUMBER</label>
                                <?php
                                $phoneNumber = $user['phone_number'] ?? '';
                                $countryCode = '+60';
                                $phoneOnly = $phoneNumber;
                                $countryCodeOptions = ['+60' => '🇲🇾 +60', '+65' => '🇸🇬 +65', '+62' => '🇮🇩 +62', '+63' => '🇵🇭 +63', '+66' => '🇹🇭 +66', '+84' => '🇻🇳 +84', '+95' => '🇲🇲 +95', '+673' => '🇧🇳 +673', '+855' => '🇰🇭 +855', '+856' => '🇱🇦 +856', '+81' => '🇯🇵 +81', '+82' => '🇰🇷 +82', '+86' => '🇨🇳 +86', '+852' => '🇭🇰 +852', '+853' => '🇲🇴 +853', '+886' => '🇹🇼 +886', '+91' => '🇮🇳 +91', '+92' => '🇵🇰 +92', '+977' => '🇳🇵 +977', '+94' => '🇱🇰 +94', '+880' => '🇧🇩 +880', '+960' => '🇲🇻 +960', '+975' => '🇧🇹 +975', '+98' => '🇮🇷 +98', '+964' => '🇮🇶 +964', '+962' => '🇯🇴 +962', '+961' => '🇱🇧 +961', '+965' => '🇰🇼 +965', '+966' => '🇸🇦 +966', '+971' => '🇦🇪 +971', '+974' => '🇶🇦 +974', '+968' => '🇴🇲 +968', '+973' => '🇧🇭 +973', '+972' => '🇮🇱 +972'];
                                foreach ($countryCodeOptions as $code => $label) {
                                    if (strpos($phoneNumber, $code) === 0) {
                                        $countryCode = $code;
                                        $phoneOnly = substr($phoneNumber, strlen($code));
                                        break;
                                    }
                                }
                                ?>
                                <style>
                                    .phone-flex-container .error-message {
                                        width: 100%;
                                        flex-basis: 100%;
                                    }
                                </style>
                                <div class="phone-flex-container" style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <?php form_select('country_code', '', $countryCodeOptions, $countryCode, 'id="profile-country-code" style="width: 100px; padding: 10px; border: 2px solid var(--primary); border-radius: 8px; background-color: var(--secondary);" wrapper="false"') ?>
                                    <?php form_input('tel', 'phone_number', '', $phoneOnly, 'id="profile-phone-number" placeholder="123456789" pattern="[0-9]{9,12}" title="Phone number must be between 9-12 digits" style="flex: 1; min-width: 200px; padding: 10px; border: 2px solid var(--primary); border-radius: 8px; background-color: var(--secondary);" required wrapper="false"') ?>
                                </div>
                            </div>

                            <div class="input-row">
                                <?php 
                                // Calculate min and max dates for 18-100 years old
                                $maxDate = date('Y-m-d', strtotime('-18 years')); // Must be at least 18 years old
                                $minDate = date('Y-m-d', strtotime('-100 years')); // Cannot be older than 100 years
                                ?>
                                <?php form_input('date', 'date_of_birth', 'DATE OF BIRTH', $user['date_of_birth'] ?? '', 'id="dob" min="' . $minDate . '" max="' . $maxDate . '"') ?>
                                <?php form_select('gender', 'GENDER', ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'], $user['gender'] ?? '', 'id="gender" placeholder="Select Gender"') ?>
                            </div>

                            <button type="submit" class="btn-save">
                                <p>SAVE CHANGES</p>
                            </button>
                        </div>
                    <?php form_close() ?>

                    <div class="info-section" style="margin-top: 30px;">
                        <h2>CHANGE PASSWORD</h2>
                        <?php form_open('index.php?controller=profile&action=change-password') ?>
                            <?php form_input('password', 'current_password', 'CURRENT PASSWORD', '', 'id="current-password" required') ?>
                            
                            <?php form_input('password', 'new_password', 'NEW PASSWORD', '', 'id="new-password" minlength="6" required') ?>
                            <small style="margin-top: -10px; margin-bottom: 13px; display: block;">Password must be at least 6 characters long</small>
                            <?php form_error('new_password') ?>

                            <?php form_input('password', 'confirm_password', 'CONFIRM NEW PASSWORD', '', 'id="confirm-password" required') ?>

                            <button type="submit" class="btn-save">
                                <p>UPDATE PASSWORD</p>
                            </button>
                        <?php form_close() ?>
                    </div>

                    <div class="info-section">
                        <h2>SECURITY TIPS</h2>
                        <div class="security-tips">
                            <div class="tip-item">
                                <span>- Use a strong password with letters, numbers, and symbols</span>
                            </div>
                            <div class="tip-item">
                                <span>- Change your password regularly</span>
                            </div>
                            <div class="tip-item">
                                <span>- Don't share your password with anyone</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Membership Tab -->
                <div id="membership-tab" class="tab-content <?= $activeTab === 'membership' ? 'active' : '' ?>">
                    <?php if ($membership):
                        require_once 'app/models/MembershipModel.php';
                        $membershipModel = new MembershipModel();
                        $allLevels = $membershipModel->getAllLevels();
                        $currentSpent = $membership['total_spent_to_date'];
                        $nextLevelSpend = $membership['next_level_spend'];
                        $progress = $nextLevelSpend ? min(100, ($currentSpent / $nextLevelSpend) * 100) : 100;
                        ?>
                        <div class="info-section">
                            <h2>CURRENT MEMBERSHIP LEVEL</h2>
                            
                            <?php 
                            // Display membership status banner
                            $statusColor = '#4CAF50';
                            $statusText = 'Active';
                            $statusIcon = '✓';
                            
                            if (isset($membership['membership_status'])) {
                                if ($membership['membership_status'] === 'expired') {
                                    $statusColor = '#f44336';
                                    $statusText = 'Expired';
                                    $statusIcon = '⚠';
                                } elseif ($membership['membership_status'] === 'expiring_soon') {
                                    $statusColor = '#ff9800';
                                    $statusText = 'Expiring Soon';
                                    $statusIcon = '⏰';
                                }
                            }
                            ?>
                            
                            <div style="background: <?= $statusColor ?>; color: white; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <span style="font-size: 18px; font-weight: bold;"><?= $statusIcon ?> Membership Status: <?= $statusText ?></span>
                                    <?php if (isset($membership['membership_expiry_date'])): ?>
                                        <div style="font-size: 12px; margin-top: 5px;">
                                            <?php if ($membership['membership_status'] === 'expired'): ?>
                                                Expired on: <?= date('F d, Y', strtotime($membership['membership_expiry_date'])) ?>
                                            <?php else: ?>
                                                Expires on: <?= date('F d, Y', strtotime($membership['membership_expiry_date'])) ?>
                                                <?php if (isset($membership['days_until_expiry']) && $membership['days_until_expiry'] > 0): ?>
                                                    (<?= $membership['days_until_expiry'] ?> days remaining)
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($membership['membership_status'] === 'expired' || $membership['membership_status'] === 'expiring_soon'): ?>
                                    <a href="index.php?controller=member&action=renew_membership" 
                                       style="background: white; color: <?= $statusColor ?>; padding: 8px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; border: 2px solid white;">
                                        Renew Now
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                                <div style="width: 60px; height: 60px; overflow: hidden;">
                                    <img src="<?= $membership['image_open'] ?: 'public/images/member/membership_level/' . strtolower($membership['level_name']) . '_open.png' ?>"
                                        alt="<?= $membership['level_name'] ?>"
                                        style="width:60px; height: 55px; display: block;">
                                </div>
                                <div style="flex: 1;">
                                    <h3 style="margin: 0; color: #4CAF50;"><?= $membership['level_name'] ?></h3>
                                    <p style="margin: 5px 0; color: #666;"><?= htmlspecialchars($membership['benefits']) ?>
                                    </p>
                                </div>
                            </div>

                            <?php if ($nextLevelSpend): ?>
                                <div style="margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Progress to <?= $membership['next_level_name'] ?></span>
                                        <span>RM <?= number_format($currentSpent, 2) ?> / RM
                                            <?= number_format($nextLevelSpend, 2) ?></span>
                                    </div>
                                    <div
                                        style="width: 100%; height: 20px; background: #e0e0e0; border-radius: 10px; overflow: hidden;">
                                        <div
                                            style="width: <?= $progress ?>%; height: 100%; background: linear-gradient(90deg, #4CAF50, #8BC34A); transition: width 0.3s;">
                                        </div>
                                    </div>
                                    <p style="margin: 10px 0 0 0; font-size: 13px; color: #666;">Spend RM
                                        <?= number_format($nextLevelSpend - $currentSpent, 2) ?> more to reach
                                        <?= $membership['next_level_name'] ?> level
                                    </p>
                                </div>
                            <?php else: ?>
                                <p style="color: #4CAF50; font-weight: bold;">🎉 You've reached the highest level!</p>
                            <?php endif; ?>
                        </div>

                        <div class="info-section">
                            <h2>ALL MEMBERSHIP LEVELS</h2>
                            <div
                                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                <?php foreach ($allLevels as $level): ?>
                                    <div
                                        style="border: 2px solid <?= $level['level_id'] == $membership['current_level_id'] ? '#4CAF50' : '#ddd' ?>; border-radius: 8px; padding: 15px; text-align: center; <?= $level['level_id'] == $membership['current_level_id'] ? 'background: #f1f8f4;' : '' ?>">
                                        <div style="width: 40px; height: 40px; overflow: hidden; margin: 0 auto 10px;">
                                            <img src="<?= $level['image_open'] ?: 'public/images/member/membership_level/' . strtolower($level['level_name']) . '_open.png' ?>"
                                                alt="<?= $level['level_name'] ?>"
                                                style="width: 40px; height: 40px; display: block;">
                                        </div>
                                        <div style="margin: 10px 0; padding: 8px 12px; background: <?= $level['level_id'] == $membership['current_level_id'] ? 'linear-gradient(135deg, #4CAF50, #66BB6A)' : 'linear-gradient(135deg, #e0e0e0, #f5f5f5)' ?>; border-radius: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                            <h4 style="margin: 0; color: <?= $level['level_id'] == $membership['current_level_id'] ? '#fff' : '#333' ?>; font-family: 'Georgia', serif; font-size: 16px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                                <?= $level['level_name'] ?>
                                            </h4>
                                        </div>
                                        <p style="font-size: 12px; color: #666; margin: 5px 0;">Min Spend: RM
                                            <?= number_format($level['min_spend'], 2) ?>
                                        </p>
                                        <p style="font-size: 12px; color: #666; margin: 5px 0; font-style: italic;">
                                            <?= htmlspecialchars($level['benefits']) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Shipping Address Tab -->
                <div id="shipping-tab" class="tab-content <?= $activeTab === 'shipping' ? 'active' : '' ?>">
                    <div class="info-section">
                        <div class="section-header">
                            <h2>SHIPPING ADDRESSES</h2>
                            <button class="btn-add" onclick="showAddressModal()">+ ADD NEW ADDRESS</button>
                        </div>

                        <div class="address-list">
                            <?php if (empty($shippingAddresses ?? [])): ?>
                                <div class="empty-state">
                                    <p>No shipping addresses found. Add your first address to get started.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($shippingAddresses as $address): ?>
                                    <div class="address-card <?= $address['is_default'] ? 'default' : '' ?>">
                                        <div class="address-header">
                                            <div class="address-name"><?= htmlspecialchars($address['recipient_name']) ?></div>
                                            <?php if ($address['is_default']): ?>
                                                <span class="default-badge">DEFAULT</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="address-details">
                                            <p><?= htmlspecialchars($address['phone']) ?></p>
                                            <p><?= htmlspecialchars($address['address_line1']) ?></p>
                                            <?php if ($address['address_line2']): ?>
                                                <p><?= htmlspecialchars($address['address_line2']) ?></p>
                                            <?php endif; ?>
                                            <p><?= htmlspecialchars($address['city']) ?>,
                                                <?= htmlspecialchars($address['state']) ?>
                                                <?= htmlspecialchars($address['postal_code']) ?>
                                            </p>
                                            <p><?= htmlspecialchars($address['country']) ?></p>
                                        </div>
                                        <div class="address-actions">
                                            <button class="btn-edit"
                                                onclick='editAddress(<?= json_encode($address, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>EDIT</button>
                                            <?php if (!$address['is_default']): ?>
                                                <form method="POST" action="index.php?controller=profile&action=shipping" style="display: inline;">
                                                    <input type="hidden" name="action" value="set-default">
                                                    <input type="hidden" name="address_id" value="<?= $address['address_id'] ?>">
                                                    <button type="submit" class="btn-default">SET DEFAULT</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="index.php?controller=profile&action=shipping" style="display: inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this address?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="address_id" value="<?= $address['address_id'] ?>">
                                                <button type="submit" class="btn-delete">DELETE</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Order History Tab -->
                <div id="orders-tab" class="tab-content <?= $activeTab === 'orders' ? 'active' : '' ?>">
                    <?php
                        include __DIR__ . '/order_history.php'; 
                    ?>
                </div>

                <!-- Wallet Tab -->
                <div id="wallet-tab" class="tab-content <?= $activeTab === 'wallet' ? 'active' : '' ?>">
                    <div class="info-section">
                        <h2>MY WALLET</h2>
                        <div class="wallet-balance-card">
                            <div class="wallet-card-content">
                                <div style="font-size: 16px; opacity: 0.9;">Current Balance</div>
                                <div style="font-size: 48px; font-weight: bold; margin: 10px 0;">RM <?= number_format($walletData['wallet']['balance'] ?? 0, 2) ?></div>
                                
                                <div style="margin-top: 20px;">
                                    <div style="display: flex; gap: 15px; max-width: 400px;">
                                        <button onclick="showStripePaymentModal()" style="flex: 1; padding: 15px 24px; background: white; color: #4CAF50; border: 2px solid #4CAF50; border-radius: 8px; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                                             TOP UP WALLET
                                        </button>
                                        <button onclick="showWithdrawalModal()" style="flex: 1; padding: 15px 24px; background: white; color: #f44336; border: 2px solid #f44336; border-radius: 8px; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                                             WITHDRAW FUNDS
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h3>Transaction History</h3>
                        <?php if (empty($walletData['transactions'])): ?>
                            <p style="color: #666; font-style: italic;">No transactions yet.</p>
                        <?php else: ?>
                            <div class="transaction-list" style="margin-top: 15px;">
                                <?php foreach ($walletData['transactions'] as $t): ?>
                                    <div class="transaction-item" style="display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #eee;">
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div style="width: 40px; height: 40px; border-radius: 50%; background: <?= in_array($t['transaction_type'], ['topup', 'refund', 'cashback']) ? '#e8f5e9' : '#ffebee' ?>; display: flex; align-items: center; justify-content: center; color: <?= in_array($t['transaction_type'], ['topup', 'refund', 'cashback']) ? '#4CAF50' : '#f44336' ?>; font-size: 20px;">
                                                <?= $t['transaction_type'] == 'topup' ? '+' : ($t['transaction_type'] == 'purchase' ? '-' : ($t['transaction_type'] == 'refund' ? '↩' : '$')) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: bold; text-transform: capitalize;"><?= $t['transaction_type'] ?></div>
                                                <div style="font-size: 12px; color: #888;"><?= date('d M Y, h:i A', strtotime($t['created_at'])) ?></div>
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <div style="font-weight: bold; color: <?= in_array($t['transaction_type'], ['topup', 'refund', 'cashback']) ? '#4CAF50' : '#f44336' ?>">
                                                <?= in_array($t['transaction_type'], ['topup', 'refund', 'cashback']) ? '+' : '-' ?> RM <?= number_format($t['amount'], 2) ?>
                                            </div>
                                            <?php if ($t['description']): ?>
                                                <div style="font-size: 12px; color: #888;"><?= htmlspecialchars($t['description']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Wishlist Tab -->
                <div id="wishlist-tab" class="tab-content <?= $activeTab === 'wishlist' ? 'active' : '' ?>">
                    <div class="info-section">
                        <div class="section-header">
                            <h2>MY WISHLIST</h2>
                            <span class="wishlist-count"><?= $wishlistData['count'] ?? 0 ?> item(s)</span>
                        </div>

                        <?php                  
                        // Ensure asset paths consistently include the public directory
                        $assetBase = '/earth_grocer/public/';
                        $resolveImage = function ($imgUrl) use ($assetBase) {
                            if (empty($imgUrl)) {
                                return $assetBase . 'images/logo.png';
                            }
                            if (preg_match('#^https?://#i', $imgUrl)) {
                                return $imgUrl;
                            }
                            $cleanPath = ltrim($imgUrl, '/');
                            $cleanPath = preg_replace('#^public/#', '', $cleanPath);
                            return rtrim($assetBase, '/') . '/' . $cleanPath;
                        };
                        ?>

                        <?php if (empty($wishlistData['items'])): ?>
                            <div class="empty-state" style="text-align: center; padding: 40px 20px;">
                                <p style="font-size: 48px; margin-bottom: 10px;">♡</p>
                                <p style="color: #666; margin-bottom: 20px;">Your wishlist is empty</p>
                                <a href="index.php?controller=product&action=shop" class="btn-add" style="display: inline-block; padding: 12px 24px; text-decoration: none;">
                                    BROWSE PRODUCTS
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="wishlist-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; margin-top: 16px;">
                                <?php foreach ($wishlistData['items'] as $item): ?>
                                    <?php
                                    $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($item['product_id']);
                                    $imgSrc = $resolveImage($item['image_url'] ?? '');
                                    $priceWhenAdded = (float)$item['price_when_added'];
                                    $originalPrice = (float)($item['product_price'] ?? 0);
                                    $promoBadge = (string)($item['promo_badge'] ?? '');
                                    $discountedPrice = (float)($item['discounted_price'] ?? $originalPrice);

                                    $currentEffectivePrice = $originalPrice;
                                    if ($promoBadge !== '' && $discountedPrice > 0 && $discountedPrice < $originalPrice) {
                                        $currentEffectivePrice = $discountedPrice;
                                    }
                                    // Recompute change based on the effective current price (discounted if promo)
                                    if ($priceWhenAdded > 0) {
                                        $percentageChange = round((($currentEffectivePrice - $priceWhenAdded) / $priceWhenAdded) * 100, 1);
                                    } else {
                                        $percentageChange = 0;
                                    }
                                    ?>
                                    <div class="wishlist-card" style="background: white; border: 2px solid #e0e0e0; border-radius: 12px; overflow: hidden; transition: all 0.3s; position: relative; display: flex; flex-direction: column; height: 100%;" data-wishlist-id="<?= $item['wishlist_id'] ?>" data-product-id="<?= $item['product_id'] ?>">
                                        <?php if ($promoBadge !== '' && $discountedPrice > 0 && $discountedPrice < $originalPrice): ?>
                                            <span style="position: absolute; top: 10px; left: 10px; background: #FF5E5B; color: #fff; padding: 5px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; z-index: 10; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                                                <?= htmlspecialchars($promoBadge) ?>
                                            </span>
                                        <?php endif; ?>

                                        <!-- Remove from wishlist button -->
                                        <button type="button" class="remove-wishlist-btn" onclick="removeFromWishlist(<?= $item['wishlist_id'] ?>, <?= $item['product_id'] ?>)" style="position: absolute; top: 10px; right: 10px; width: 30px; height: 30px; border-radius: 50%; border: none; background: rgba(255,255,255,0.9); color: #f44336; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10; box-shadow: 0 2px 5px rgba(0,0,0,0.1);" title="Remove from wishlist">
                                            ✕
                                        </button>

                                        <!-- Product Image -->
                                        <a href="<?= htmlspecialchars($detailUrl) ?>" style="display: block;">
                                            <div style="aspect-ratio: 3 / 2; overflow: hidden; background: #f5f5f5;">
                                                <img src="<?= htmlspecialchars($imgSrc) ?>" 
                                                     alt="<?= htmlspecialchars($item['product_name']) ?>"
                                                     style="width: 100%; height: 100%; object-fit: cover;"
                                                     onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                            </div>
                                        </a>

                                        <!-- Product Info -->
                                        <div style="padding: 12px; display: flex; flex-direction: column; flex: 1;">
                                            <span style="font-size: 11px; color: #888; text-transform: uppercase;"><?= htmlspecialchars($item['brand_name'] ?? '') ?></span>
                                            <h3 style="margin: 4px 0 8px 0; font-size: 14px; font-weight: 600; line-height: 1.25; min-height: 2.5em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                <a href="<?= htmlspecialchars($detailUrl) ?>" style="color: #333; text-decoration: none;">
                                                    <?= htmlspecialchars($item['product_name']) ?>
                                                </a>
                                            </h3>

                                            <!-- Price Comparison -->
                                            <div style="background: #f9f9f9; border-radius: 8px; padding: 10px; margin-bottom: 12px;">
                                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                                    <span style="font-size: 12px; color: #666;">Price when added:</span>
                                                    <span style="font-size: 14px; color: #888;">RM <?= number_format($priceWhenAdded, 2) ?></span>
                                                </div>
                                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                                                    <span style="font-size: 12px; color: #666;">Current price:</span>
                                                    <?php if ($promoBadge !== '' && $discountedPrice > 0 && $discountedPrice < $originalPrice): ?>
                                                        <span style="display: inline-flex; align-items: baseline; gap: 8px; white-space: nowrap;">
                                                            <span style="font-size: 16px; font-weight: 800; color: #FF5E5B;">RM <?= number_format($discountedPrice, 2) ?></span>
                                                          
                                                        </span>
                                                    <?php else: ?>
                                                        <span style="font-size: 16px; font-weight: 800; color: #4CAF50; white-space: nowrap;">RM <?= number_format($originalPrice, 2) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                              
                                            </div>

                                            <!-- Add to Cart Button -->
                                            <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($item['product_id']) ?>" style="width: 100%; padding: 10px 12px; background: #FF5E5B; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; transition: background 0.3s; font-size: 13px;">
                                                Add to Cart
                                            </button>

                                            <!-- Added date -->
                                            <p style="text-align: center; margin-top: 10px; font-size: 10.5px; color: #999;">
                                                Added on <?= date('d M Y', strtotime($item['created_at'])) ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Webcam Modal -->
    <div id="webcam-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Take Selfie</h3>
                <span class="close" onclick="hideWebcamModal()">&times;</span>
            </div>
            <div style="padding: 20px; text-align: center;">
                <video id="webcam" autoplay playsinline style="width: 100%; max-width: 500px; border-radius: 8px; background: #000;"></video>
                <canvas id="canvas" style="display: none;"></canvas>
                <div id="captured-image" style="display: none;">
                    <img id="photo" style="width: 100%; max-width: 500px; border-radius: 8px;">
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
                    <button id="capture-btn" onclick="capturePhoto()" style="padding: 12px 24px; background: #4CAF50; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">Capture</button>
                    <button id="retake-btn" onclick="retakePhoto()" style="display: none; padding: 12px 24px; background: #ff9800; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">Retake</button>
                    <button id="use-photo-btn" onclick="usePhoto()" style="display: none; padding: 12px 24px; background: #2196F3; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">Use Photo</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Address Modal -->
    <div id="address-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-title">ADD NEW ADDRESS</h3>
                <span class="close" onclick="hideAddressModal()">&times;</span>
            </div>
            <form id="address-form" method="POST" action="index.php?controller=profile&action=shipping">
                <input type="hidden" id="address-action" name="action" value="create">
                <input type="hidden" id="address-id" name="address_id" value="">

                <?php form_input('text', 'recipient_name', 'RECIPIENT NAME *', '', 'pattern="[A-Za-z\s]+" title="Only alphabets and spaces allowed" required') ?>

                <div class="input-group">
                    <label for="modal_phone_number">PHONE NUMBER *</label>
                    <div style="display: flex; gap: 5px;">
                        <?php
                        $countryCodeOptions = ['+60' => '🇲🇾 +60', '+65' => '🇸🇬 +65', '+62' => '🇮🇩 +62', '+63' => '🇵🇭 +63', '+66' => '🇹🇭 +66', '+84' => '🇻🇳 +84', '+95' => '🇲🇲 +95', '+673' => '🇧🇳 +673', '+855' => '🇰🇭 +855', '+856' => '🇱🇦 +856', '+81' => '🇯🇵 +81', '+82' => '🇰🇷 +82', '+86' => '🇨🇳 +86', '+852' => '🇭🇰 +852', '+853' => '🇲🇴 +853', '+886' => '🇹🇼 +886', '+91' => '🇮🇳 +91', '+92' => '🇵🇰 +92', '+977' => '🇳🇵 +977', '+94' => '🇱🇰 +94', '+880' => '🇧🇩 +880', '+960' => '🇲🇻 +960', '+975' => '🇧🇹 +975', '+98' => '🇮🇷 +98', '+964' => '🇮🇶 +964', '+962' => '🇯🇴 +962', '+961' => '🇱🇧 +961', '+965' => '🇰🇼 +965', '+966' => '🇸🇦 +966', '+971' => '🇦🇪 +971', '+974' => '🇶🇦 +974', '+968' => '🇴🇲 +968', '+973' => '🇧🇭 +973', '+972' => '🇮🇱 +972'];
                        ?>
                        <select id="modal_country_code" name="country_code" style="width: 100px; padding: 10px; border: 2px solid var(--primary); border-radius: 8px; background-color: var(--secondary);">
                            <?php foreach ($countryCodeOptions as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $value === '+60' ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="tel" id="modal_phone_number" name="phone_number" placeholder="123456789" pattern="[0-9]{9,12}" title="Phone number must be between 9-12 digits" style="flex: 1; padding: 10px; border: 2px solid var(--primary); border-radius: 8px; background-color: var(--secondary);" required>
                    </div>
                </div>

                <?php form_input('text', 'address_line_1', 'ADDRESS LINE 1 *', '', 'required') ?>
                <?php form_input('text', 'address_line_2', 'ADDRESS LINE 2', '', '') ?>

                <div class="input-row">
                    <?php form_input('text', 'city', 'CITY *', '', 'pattern="[A-Za-z\s]+" title="Only alphabets and spaces allowed" required') ?>
                    <?php form_input('text', 'postal_code', 'POSTAL CODE *', '', 'pattern="[0-9]+" title="Only numbers allowed" required') ?>
                </div>
                <div class="input-row">
                    <div class="input-group">
                        <label for="state">STATE *</label>
                        <select id="state" name="state" required>
                            <option value="">Select State</option>
                            <option value="Johor">Johor</option>
                            <option value="Kedah">Kedah</option>
                            <option value="Kelantan">Kelantan</option>
                            <option value="Kuala Lumpur">Kuala Lumpur</option>
                            <option value="Labuan">Labuan</option>
                            <option value="Melaka">Melaka</option>
                            <option value="Negeri Sembilan">Negeri Sembilan</option>
                            <option value="Pahang">Pahang</option>
                            <option value="Penang">Penang</option>
                            <option value="Perak">Perak</option>
                            <option value="Perlis">Perlis</option>
                            <option value="Putrajaya">Putrajaya</option>
                            <option value="Sabah">Sabah</option>
                            <option value="Sarawak">Sarawak</option>
                            <option value="Selangor">Selangor</option>
                            <option value="Terengganu">Terengganu</option>
                        </select>
                    </div>
                    <?php
                    $countryOptions = [
                        'Malaysia' => 'Malaysia', 'Singapore' => 'Singapore', 'Indonesia' => 'Indonesia', 'Philippines' => 'Philippines', 'Thailand' => 'Thailand', 'Vietnam' => 'Vietnam', 'Myanmar' => 'Myanmar', 'Brunei' => 'Brunei', 'Cambodia' => 'Cambodia', 'Laos' => 'Laos',
                        'Japan' => 'Japan', 'South Korea' => 'South Korea', 'China' => 'China', 'Hong Kong' => 'Hong Kong', 'Macau' => 'Macau', 'Taiwan' => 'Taiwan',
                        'India' => 'India', 'Pakistan' => 'Pakistan', 'Nepal' => 'Nepal', 'Sri Lanka' => 'Sri Lanka', 'Bangladesh' => 'Bangladesh', 'Maldives' => 'Maldives', 'Bhutan' => 'Bhutan',
                        'Iran' => 'Iran', 'Iraq' => 'Iraq', 'Jordan' => 'Jordan', 'Lebanon' => 'Lebanon', 'Kuwait' => 'Kuwait', 'Saudi Arabia' => 'Saudi Arabia', 'United Arab Emirates' => 'United Arab Emirates', 'Qatar' => 'Qatar', 'Oman' => 'Oman', 'Bahrain' => 'Bahrain', 'Israel' => 'Israel'
                    ];
                    ?>
                    <?php form_select('country', 'COUNTRY *', $countryOptions, 'Malaysia', 'required') ?>
                </div>



                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" id="is-default" name="is_default">
                        Set as default address
                    </label>
                </div>

                <div class="modal-actions" style="display: flex; gap: 15px;">
                    <button type="button" class="btn-cancel" onclick="hideAddressModal()" style="flex: 1; padding: 15px 20px; font-size: 14px; text-align: center; text-transform: uppercase;">CANCEL</button>
                    <button type="submit" class="btn-save" style="flex: 1; padding: 15px 20px; font-size: 14px; text-align: center; text-transform: uppercase; margin-top: 0;">SAVE ADDRESS</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stripe Payment Modal -->
    <div id="stripe-payment-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Top Up Wallet</h3>
                <span class="close" onclick="hideStripePaymentModal()">&times;</span>
            </div>
            <div style="padding: 20px;">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Amount (RM)</label>
                    <input type="number" id="topup-amount-input" min="10" max="1000" step="0.01" value="0" 
                           style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 18px; font-weight: bold;"
                           oninput="updateTopupDisplay()">
                    
                    <!-- Validation message -->
                    <div id="topup-validation-message" style="margin-top: 8px; font-size: 14px; min-height: 20px;"></div>
                    
                    <div style="margin-top: 10px;">
                        <p style="font-size: 12px; color: #666; margin-bottom: 8px;">Quick amounts:</p>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <button type="button" onclick="addTopupAmount(10)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 10</button>
                            <button type="button" onclick="addTopupAmount(20)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 20</button>
                            <button type="button" onclick="addTopupAmount(50)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 50</button>
                            <button type="button" onclick="addTopupAmount(100)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 100</button>
                            <button type="button" onclick="setTopupAmount(0)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">Clear</button>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Card Details</label>
                    <div id="card-element" style="padding: 12px; border: 2px solid #ddd; border-radius: 8px; background: white;"></div>
                    <div id="card-errors" style="color: #f44336; margin-top: 8px; font-size: 14px;"></div>
                </div>

                <button id="submit-payment" style="width: 100%; padding: 15px; background: #4CAF50; color: white; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: background 0.3s;">
                    <span id="button-text">Pay Now</span>
                    <span id="button-spinner" style="display: none;">Processing...</span>
                </button>

                <p style="text-align: center; margin-top: 15px; font-size: 12px; color: #999;">
                    Your payment is secure and encrypted
                </p>
            </div>
        </div>
    </div>

    <!-- Withdrawal Modal -->
    <div id="withdrawal-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Withdraw Funds</h3>
                <span class="close" onclick="hideWithdrawalModal()">&times;</span>
            </div>
            <form method="POST" action="index.php?controller=profile&action=wallet" style="padding: 20px;">
                <input type="hidden" name="action" value="withdraw">
                <input type="hidden" id="withdrawal-amount-input" name="amount" value="">
                <input type="hidden" id="current-balance" value="<?= $walletData['wallet']['balance'] ?? 0 ?>">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Amount (RM)</label>
                    <input type="number" id="withdraw-amount-input-field" min="10" max="1000" step="0.01" value="0" 
                           style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 18px; font-weight: bold;"
                           oninput="updateWithdrawDisplay()">
                    
                    <!-- Validation message -->
                    <div id="withdraw-validation-message" style="margin-top: 8px; font-size: 14px; min-height: 20px;"></div>
                    
                    <div style="margin-top: 10px;">
                        <p style="font-size: 12px; color: #666; margin-bottom: 8px;">Quick amounts:</p>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <button type="button" onclick="addWithdrawAmount(10)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 10</button>
                            <button type="button" onclick="addWithdrawAmount(20)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 20</button>
                            <button type="button" onclick="addWithdrawAmount(50)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 50</button>
                            <button type="button" onclick="addWithdrawAmount(100)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 100</button>
                            <button type="button" onclick="setWithdrawAmount(0)" style="padding: 8px 16px; background: #e0e0e0; color: #666; border: 1px solid #999; border-radius: 6px; cursor: pointer; font-size: 13px;">Clear</button>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Bank / Payment Method *</label>
                    <select name="bank_name" required style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px;">
                        <option value="">Select Bank</option>
                        <optgroup label="E-Wallet">
                            <option value="DuitNow">DuitNow</option>
                            <option value="Touch 'n Go eWallet">Touch 'n Go eWallet</option>
                            <option value="GrabPay">GrabPay</option>
                            <option value="Boost">Boost</option>
                        </optgroup>
                        <optgroup label="Malaysian Banks">
                            <option value="Maybank">Maybank</option>
                            <option value="CIMB Bank">CIMB Bank</option>
                            <option value="Public Bank">Public Bank</option>
                            <option value="RHB Bank">RHB Bank</option>
                            <option value="Hong Leong Bank">Hong Leong Bank</option>
                            <option value="AmBank">AmBank</option>
                            <option value="Bank Islam">Bank Islam</option>
                            <option value="Bank Rakyat">Bank Rakyat</option>
                            <option value="OCBC Bank">OCBC Bank</option>
                            <option value="HSBC Bank">HSBC Bank</option>
                            <option value="Standard Chartered">Standard Chartered</option>
                            <option value="UOB Bank">UOB Bank</option>
                            <option value="Affin Bank">Affin Bank</option>
                            <option value="Alliance Bank">Alliance Bank</option>
                            <option value="Bank Muamalat">Bank Muamalat</option>
                        </optgroup>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Account Number</label>
                    <input type="text" id="account-number-input" name="account_number" required placeholder="e.g., 1234567890" 
                           pattern="[0-9]*" inputmode="numeric"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                           style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px;">
                </div>

                <button type="submit" style="width: 100%; padding: 15px; background: #f44336; color: white; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: background 0.3s;">
                    Confirm Withdrawal
                </button>

                <p style="text-align: center; margin-top: 15px; font-size: 12px; color: #999;">
                    Please ensure your account details are correct
                </p>
            </form>
        </div>
    </div>

    <!-- Certificate Modal -->
    <div id="certificate-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; overflow-y: auto;">
        <div style="min-height: 100%; display: flex; align-items: center; justify-content: center; padding: 20px;">
            <div style="background: white; border-radius: 15px; max-width: 800px; width: 100%; position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                <button onclick="closeCertificateModal()" style="position: absolute; top: 15px; right: 15px; width: 35px; height: 35px; border: none; background: #f44336; color: white; border-radius: 50%; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10;">
                    ×
                </button>
                
                <div id="certificate-content" style="padding: 20px;">
                    <?php if ($membership): ?>
                    <?php
                    // Generate QR code
                    require_once __DIR__ . '/../helpers/QRHelper.php';
                    $memberData = [
                        'member_id' => $_SESSION['user_data']['member_id'],
                        'name' => $_SESSION['user_data']['name'],
                        'level_name' => $membership['level_name']
                    ];
                    $qrCodeBase64 = QRHelper::generateMemberQR($memberData, true);
                    
                    // Get level color
                    $levelColors = [
                        'Seed' => '#8B4513',
                        'Sprout' => '#32CD32',
                        'Bloom' => '#FFD700',
                        'Harvest' => '#FF8C00'
                    ];
                    $levelColor = $levelColors[$membership['level_name']] ?? '#4CAF50';
                    $issueDate = date('F d, Y');
                    ?>
                    
                    <div style="border: 8px double <?= $levelColor ?>; padding: 40px; text-align: center; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); border-radius: 10px;">
                        <div style="font-size: 32px; font-weight: bold; color: <?= $levelColor ?>; margin-bottom: 10px; text-transform: uppercase;">
                            🌿 EARTH GROCER 🌿
                        </div>
                        <div style="font-size: 18px; color: #333; margin-bottom: 30px;">
                            Organic & Natural Products
                        </div>
                        
                        <div style="font-size: 24px; font-weight: bold; color: #333; margin: 20px 0; text-transform: uppercase;">
                            MEMBERSHIP CERTIFICATE
                        </div>
                        
                        <p style="font-size: 14px; color: #555; margin: 15px 0;">This certificate is proudly presented to</p>
                        
                        <div style="font-size: 28px; font-weight: bold; color: <?= $levelColor ?>; margin: 20px 0; border-bottom: 2px solid <?= $levelColor ?>; display: inline-block; padding-bottom: 5px;">
                            <?= htmlspecialchars($_SESSION['user_data']['name']) ?>
                        </div>
                        
                        <p style="font-size: 14px; color: #555; margin: 15px 0;">
                            Member ID: <strong><?= htmlspecialchars($_SESSION['user_data']['member_id']) ?></strong><br>
                            Issue Date: <strong><?= $issueDate ?></strong>
                        </p>
                        
                        <div style="font-size: 20px; font-weight: bold; color: white; background: <?= $levelColor ?>; padding: 10px 30px; border-radius: 25px; display: inline-block; margin: 15px 0;">
                            <?= htmlspecialchars($membership['level_name']) ?> MEMBER
                        </div>
                        
                        <div style="background: white; border: 2px solid <?= $levelColor ?>; border-radius: 8px; padding: 20px; margin: 20px auto; max-width: 500px; text-align: left;">
                            <p style="margin: 0 0 10px 0; font-weight: bold; color: <?= $levelColor ?>;">Membership Benefits:</p>
                            <ul style="margin: 0; padding-left: 20px; line-height: 1.8;">
                                <li><?= htmlspecialchars($membership['benefits']) ?></li>
                            </ul>
                        </div>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <p style="font-size: 12px; color: #666; margin-bottom: 10px;">Scan to verify membership</p>
                            <div style="background: white; border: 3px solid <?= $levelColor ?>; border-radius: 10px; padding: 15px; display: inline-block;">
                                <img src="<?= $qrCodeBase64 ?>" alt="Membership QR Code" style="width: 150px; height: 150px; display: block;">
                            </div>
                        </div>
                        
                        <div style="margin-top: 30px; font-size: 12px; color: #666;">
                            <p style="margin: 5px 0;">This certificate is valid as long as the membership is active.</p>
                            <p style="margin: 5px 0;">Thank you for being a valued member of Earth Grocer!</p>
                            <p style="margin: 5px 0; font-style: italic; color: #999;">Generated on <?= $issueDate ?></p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div style="padding: 40px; text-align: center;">
                        <p style="font-size: 18px; color: #999;">No membership found. Please contact support.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Email Modal -->
    <div id="change-email-modal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 30px; border-radius: 12px; max-width: 450px; width: 90%; position: relative;">
            <button type="button" onclick="hideChangeEmailModal()" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
            
            <h3 style="margin-bottom: 20px; color: #333;">Change Email Address</h3>
            
            <!-- Error/Success Message Area -->
            <div id="email-change-message" style="display: none; padding: 12px; border-radius: 8px; margin-bottom: 15px;"></div>
            
            <form id="change-email-form">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label for="current_email">Current Email</label>
                    <input type="email" id="current_email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: #f5f5f5;">
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label for="new_email">New Email Address</label>
                    <input type="email" id="new_email" name="new_email" required placeholder="Enter new email address">
                    <div id="email-error" style="color: #f44336; font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <div class="input-group" style="margin-bottom: 20px;">
                    <label for="password_confirm">Password (to confirm)</label>
                    <input type="password" id="password_confirm" name="password" required placeholder="Enter your password">
                    <div id="password-error" style="color: #f44336; font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <p style="font-size: 13px; color: #666; margin-bottom: 20px;">
                    <strong>Note:</strong> A verification link will be sent to your new email address. 
                    Your email will only be updated after you click the verification link.
                </p>
                
                <div style="display: flex; gap: 10px;">
                    <button type="button" onclick="hideChangeEmailModal()" class="btn btn-secondary" style="flex: 1;">Cancel</button>
                    <button type="submit" id="submit-email-change" class="btn btn-primary" style="flex: 1;">Send Verification</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showChangeEmailModal() {
            document.getElementById('change-email-modal').style.display = 'flex';
            document.getElementById('new_email').value = '';
            document.getElementById('password_confirm').value = '';
            document.getElementById('email-error').textContent = '';
            document.getElementById('password-error').textContent = '';
            hideEmailChangeMessage();
        }
        
        function hideChangeEmailModal() {
            document.getElementById('change-email-modal').style.display = 'none';
        }
        
        function showEmailChangeMessage(message, isError) {
            const msgDiv = document.getElementById('email-change-message');
            msgDiv.style.display = 'block';
            msgDiv.textContent = message;
            msgDiv.style.background = isError ? '#ffebee' : '#e8f5e9';
            msgDiv.style.color = isError ? '#c62828' : '#2e7d32';
            msgDiv.style.border = isError ? '1px solid #ef9a9a' : '1px solid #a5d6a7';
            
            // Auto-hide error messages after 5 seconds
            if (isError) {
                setTimeout(() => {
                    hideEmailChangeMessage();
                    // Also clear field-specific errors
                    document.getElementById('email-error').textContent = '';
                    document.getElementById('password-error').textContent = '';
                }, 5000);
            }
        }
        
        function hideEmailChangeMessage() {
            document.getElementById('email-change-message').style.display = 'none';
        }
        
        // Validate new email is not same as current
        document.getElementById('new_email').addEventListener('input', function() {
            const currentEmail = '<?= htmlspecialchars($user['email']) ?>';
            const newEmail = this.value.trim().toLowerCase();
            const errorDiv = document.getElementById('email-error');
            
            if (newEmail === currentEmail.toLowerCase()) {
                errorDiv.textContent = 'New email cannot be the same as your current email';
                this.setCustomValidity('New email cannot be the same as your current email');
            } else {
                errorDiv.textContent = '';
                this.setCustomValidity('');
            }
        });
        
        // Handle form submission via AJAX
        document.getElementById('change-email-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Clear previous errors
            document.getElementById('email-error').textContent = '';
            document.getElementById('password-error').textContent = '';
            hideEmailChangeMessage();
            
            const submitBtn = document.getElementById('submit-email-change');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Sending...';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            formData.append('ajax', '1');
            
            try {
                const response = await fetch('index.php?controller=profile&action=change-email', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showEmailChangeMessage(data.message, false);
                    // Disable form after success
                    document.getElementById('new_email').disabled = true;
                    document.getElementById('password_confirm').disabled = true;
                    submitBtn.style.display = 'none';
                    
                    // Close modal after 3 seconds and reload
                    setTimeout(() => {
                        hideChangeEmailModal();
                        window.location.reload();
                    }, 3000);
                } else {
                    showEmailChangeMessage(data.message, true);
                    
                    // Show field-specific errors
                    if (data.errors) {
                        if (data.errors.new_email) {
                            document.getElementById('email-error').textContent = data.errors.new_email;
                        }
                        if (data.errors.password) {
                            document.getElementById('password-error').textContent = data.errors.password;
                        }
                    }
                }
            } catch (error) {
                showEmailChangeMessage('An error occurred. Please try again.', true);
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });
        
        // Close modal when clicking outside
        document.getElementById('change-email-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideChangeEmailModal();
            }
        });
    </script>

    <?php include __DIR__ . '/footer.php' ?>
</body>

</html>
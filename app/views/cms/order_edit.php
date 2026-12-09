<?php

$oldInput = $_SESSION['old_input'] ?? [];
$errors   = $_SESSION['errors'] ?? [];

$statusFlow = [
    'Pending'         => ['next' => 'Processing',      'btnText' => 'Start Processing', 'icon' => 'fa-cogs'], 
    'Processing'      => ['next' => 'Shipped',         'btnText' => 'Ship Order ',      'icon' => 'fa-shipping-fast'],
    'Shipped'         => ['next' => 'Out Of Delivery', 'btnText' => 'Out Of Delivery',  'icon' => 'fa-truck'],
    'Out Of Delivery' => ['next' => 'Delivered',       'btnText' => 'Confirm Delivery', 'icon' => 'fa-box-open'],
    'Delivered'       => ['next' => null,              'btnText' => 'Mark Completed',   'icon' => 'fa-check-circle'],
    'Completed'       => ['next' => null,              'btnText' => 'Order Finished',   'icon' => 'fa-flag-checkered'],
    'Cancelled'       => ['next' => null,              'btnText' => 'Order Cancelled',  'icon' => 'fa-times']
];

$lockedStatuses = ['Shipped', 'Out Of Delivery', 'Delivered', 'Completed', 'Cancelled'];
$currentStatus = $order->order_status;
$isDetailsLocked = in_array($currentStatus, $lockedStatuses);
$nextStep = $statusFlow[$currentStatus] ?? null;

$allStatuses = ['Pending', 'Processing', 'Shipped', 'Out Of Delivery', 'Delivered', 'Completed'];
$currentIndex = array_search($currentStatus, $allStatuses);
$progressWidth = ($currentIndex !== false) ? ($currentIndex / (count($allStatuses) - 1)) * 100 : 0;

ob_start(); 
?>
<style>
    .stepper-card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); margin-bottom: 25px; }
    .stepper-wrapper { position: relative; display: flex; justify-content: space-between; margin-bottom: 20px; }
    .progress-bg { position: absolute; top: 15px; left: 0; width: 100%; height: 4px; background: #e0e0e0; z-index: 1; }
    .progress-bar { position: absolute; top: 15px; left: 0; height: 4px; background: #4caf50; z-index: 2; transition: width 0.3s; }
    .step-item { position: relative; z-index: 3; text-align: center; width: 100px; }
    .step-circle { width: 34px; height: 34px; background: #e0e0e0; border-radius: 50%; margin: 0 auto 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; border: 3px solid white; }
    .step-item.active .step-circle { background: #4caf50; transform: scale(1.1); box-shadow: 0 0 0 3px #c8e6c9; }
    .step-item.completed .step-circle { background: #4caf50; }
    .step-label { font-size: 0.85em; color: #999; font-weight: 600; }
    .step-item.active .step-label { color: #333; }
    .step-date { display: block; font-size: 0.75em; color: #888; margin-top: 4px; font-family: 'Courier New', monospace; }
    .grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
    @media (max-width: 900px) { .grid-2 { grid-template-columns: 1fr; } }
    .info-box { background: white; padding: 10px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05); height: 100%; box-sizing: border-box; }
    .action-card { background: white; border-left: 5px solid #2196f3; border-radius: 8px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; }
    .btn-next-step { background: #2196f3; color: white; border: none; padding: 12px 25px; border-radius: 6px; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 8px; }
    .btn-next-step:hover { background: #1976d2; transform: translateY(-2px); }
    .btn-disabled { background: #ccc; cursor: not-allowed; }
    .items-table { width: 100%; margin-top: 10px; border-collapse: collapse; }
    .items-table th { color: #888; font-weight: 600; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; text-align: left; }
    .items-table td { padding: 12px 0; border-bottom: 1px solid #f9f9f9; vertical-align: middle; }
    .product-cell { display: flex; align-items: center; gap: 12px; }
    .img-thumb-box { width: 40px; height: 40px; background: #f0f0f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #ccc; }
    .sum-val { text-align: right; font-weight: 600; color: #333; }
    .big-total { font-size: 1.2em; color: #2196f3; font-weight: 800; }
    .text-danger { color: #dc3545; font-size: 0.875em; margin-top: 5px; display: block; }
</style>

<div class="stepper-card">
    <div class="stepper-wrapper">
        <div class="progress-bg"></div>
        <div class="progress-bar" style="width: <?= $progressWidth ?>%;"></div>
        <?php
        $steps = ['Pending', 'Processing', 'Shipped', 'Out Of Delivery', 'Delivered', 'Completed'];
        $historyLog = $order->historyLog ?? [];
        
        foreach ($steps as $index => $step):
            $stepIndex = array_search($step, $steps);
            $currIndex = array_search($currentStatus, $steps);

            $statusClass = '';
            if ($stepIndex < $currIndex) $statusClass = 'completed';
            elseif ($stepIndex == $currIndex) $statusClass = 'active';

            $displayTime = '';
            foreach ($historyLog as $logStatus => $logTime) {
                if ($logStatus === $step) {
                    $displayTime = date('d M H:i', strtotime($logTime));
                    break; 
                }
            }
            if ($step == 'Pending' && empty($displayTime)) {
                $displayTime = date('d M H:i', strtotime($order->created_at));
            }
        ?>
            <div class="step-item <?= $statusClass ?>">
                <div class="step-circle"><?= ($statusClass == 'completed') ? '<i class="fa fa-check"></i>' : ($index + 1) ?></div>
                <div class="step-label">
                    <?= $step ?>
                    <?php if ($displayTime): ?><span class="step-date"><?= $displayTime ?></span><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php $stepperHtml = ob_get_clean(); ?>


<?php 
ob_start(); 
?>
<?php if ($currentStatus == 'Cancelled'): ?>
    <div class="alert alert-error" style="text-align: center;">⛔ This order has been Cancelled.</div>
<?php elseif ($currentStatus == 'Completed'): ?>
    <div class="alert alert-success" style="text-align: center;">🎉 This order is Completed.</div>
    <?php elseif ($currentStatus == 'Pending'): ?>
    <div class="action-card" style="border-left-color: #ff9800; background-color: #fffaf0;">
        <div class="action-info">
            <h3 style="margin:0;">Status: <span style="color:#ff9800">Pending Payment</span></h3>
            <p style="margin:5px 0 0 0; color:#666;">Waiting for the <strong>Customer</strong> to complete payment on the frontend.</p>
        </div>
        <div class="action-right">
            <span style="color: #888; font-size: 0.9em; font-style: italic;">Manual processing disabled</span>
        </div>
    </div>
<?php elseif ($currentStatus == 'Delivered'): ?>
    <div class="action-card" style="border-left-color: #4caf50;">
        <div class="action-info">
            <h3 style="margin:0;">Status: <span style="color:#4caf50">Delivered</span></h3>
            <p style="margin:5px 0 0 0; color:#666;">Waiting for the <strong>Guest</strong> to mark this as Completed.</p>
        </div>
    </div>
<?php elseif ($nextStep !== null): ?> 
    <div class="action-card">
        <div class="action-info">
            <h3 style="margin:0;">Current: <span style="color:#2196f3"><?= $currentStatus ?></span></h3>
            <p style="margin:5px 0 0 0; color:#666;">Next: <strong><?= $nextStep['btnText'] ?></strong></p>
        </div>
        <div class="action-right" style="display: flex; gap: 15px; align-items: flex-end;">
            <input type="hidden" name="order_status" value="<?= $currentStatus ?>">
            
            <div style="display:flex; flex-direction:column;">
                <label style="font-size:0.8em; font-weight:bold; color:#555; margin-bottom:4px;">Tracking Code</label>
                <input type="text" name="tracking_code" 
                    value="<?= htmlspecialchars($order->tracking_code ?? '') ?>" 
                    style="padding:10px; border:2px solid #ddd; border-radius:6px; width:200px; background-color: #f9f9f9;"
                    readonly> 
            </div>
            
            <button type="submit" name="order_status" value="<?= $nextStep['next'] ?>" class="btn-next-step">
                <?= $nextStep['btnText'] ?> <i class="fa <?= $nextStep['icon'] ?>"></i>
            </button>
        </div>
    </div>
<?php endif; ?>
<?php $actionCardHtml = ob_get_clean(); ?>


<?php 
ob_start(); 
$itemsSubtotal = 0;
?>
<div class="info-header" style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; font-weight: bold; color: #444; display: flex; justify-content: space-between;">
    <span>📦 Order Summary</span>
    <span class="badge-payment" style="background: #eee; font-size: 0.8em; padding: 4px 10px; border-radius: 20px;"><?= htmlspecialchars($order->payment_method ?? 'Online') ?></span>
</div>
<table class="items-table">
    <thead>
        <tr>
            <th style="width:50%">Product</th>
            <th style="width:15%; text-align:center;">Qty</th>
            <th style="width:35%; text-align:right;">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($order->items as $item): 
            $unit_price = $item->unit_price ??0;
            $discountedPrice = $item->discounted_price ??0;
            $effectivePrice = ($discountedPrice > 0) ? $discountedPrice : $unit_price; 
            $lineTotal = $effectivePrice * $item->quantity;
            $itemsSubtotal += $lineTotal;
        ?>
        <tr>
            <td>
                <div class="product-cell">
                    <div class="img-thumb-box">
                        <?php 
                            $rawUrl = $item->image_url ?? '';
                            if (!empty($rawUrl)) {
                                $imageUrl = '../public/' . $rawUrl;
                            } else {
                                $imageUrl = '../public/images/default.png';
                            }
                        ?>
                        <img src="<?= htmlspecialchars($imageUrl) ?>" 
                        alt="<?= htmlspecialchars($item->product_name ?? 'Product') ?>" 
                        style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;"
                        onerror="this.src='public/images/default.png'">
                    </div>
                    <div>
                        <div style="font-weight:600; color:#333;"><?= htmlspecialchars($item->product_name) ?></div>
                        <div style="font-size:0.85em; color:#888;">
                            <?php if ($discountedPrice > 0): ?>
                                <span style="color: black; font-weight: bold;">RM <?= number_format($effectivePrice, 2) ?></span>
                            <?php else: ?>
                                RM <?= number_format($effectivePrice, 2) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </td>
            <td style="text-align:center;">x<?= $item->quantity ?></td>
            <td style="text-align:right; font-weight:600;">RM <?= number_format($lineTotal, 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <?php if (!empty($order->remarks)): ?>
        <tr>
            <td colspan="3" style="padding: 10px 0;">
                <div style="background: #f9f9f9; border-left: 3px solid #ddd; padding: 8px 12px; font-size: 0.85em; color: #666; font-style: italic;">
                    <i class="fa fa-comment-dots" style="margin-right: 5px; color: #999;"></i>
                    <strong>Remarks:</strong> <?= htmlspecialchars($order->remarks) ?>
                </div>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <td colspan="2" style="text-align:right; padding-right:15px; color:#666;">Subtotal</td>
            <td class="sum-val">RM <?= number_format($itemsSubtotal, 2) ?></td>
        </tr>   
        <tr>
            <td colspan="2" style="text-align:right; padding-right:15px; color:#666;">SST (6%)</td>
            <td class="sum-val">RM <?= number_format(floatval($order->sst_amount ?? 0), 2) ?></td>
        </tr>

        <tr>
            <td colspan="2" style="text-align:right; padding-right:15px; color:#666;">Shipping Fee</td>
            <td class="sum-val">RM <?= number_format(floatval($order->shipping_fee ?? 0), 2) ?></td>
        </tr>
        <?php if (!empty($order->promotion_value) && $order->promotion_value > 0): ?>
        <tr>
            <td colspan="2" style="text-align:right; padding-right:15px; color:#d32f2f;">Discount</td>
            <td class="sum-val" style="color:#d32f2f;">- RM <?= number_format($order->promotion_value, 2) ?></td>
        </tr>
        <?php endif; ?>
        <tr class="grand-total-row">
            <td colspan="2" style="text-align:right; padding-right:15px; color:#666; font-weight:bold;">Grand Total</td>
            <td class="sum-val big-total">RM <?= number_format($order->total_amount, 2) ?></td>
        </tr>
    </tfoot>
</table>
<?php $itemsTableHtml = ob_get_clean(); ?>


<?php
$submitText = $isDetailsLocked ? null : 'Save Customer Info';

$formConfig = [

    'title'       => 'Manage Order ' . htmlspecialchars($order->order_id),
    'action'      => 'index.php?controller=order&action=cms_update_order',
    'back_url'    => 'index.php?controller=order&action=cms_order_list',
    'submit_text' => $submitText, 
    
    'hidden_fields' => [
        'order_id' => $order->order_id
    ],

    'scripts' => [
        'receiver_name' => 'letters',       
        'receiver_phone' => 'numbers' 
    ],

    'fields' => [
        [
            'type' => 'custom',
            'html' => $stepperHtml
        ],
        [
            'type' => 'custom',
            'html' => $actionCardHtml
        ],
        [
            'type' => 'custom',
            'html' => "
            <div class='grid-2'>
                <div class='info-box'>
                    {$itemsTableHtml}
                </div>
                
                <div class='info-box' style='border: 2px solid " . ($isDetailsLocked ? '#e0e0e0' : '#4299e1') . ";'>
                     <div class='info-header'>
                        <span>" . ($isDetailsLocked ? '🔒 Customer Info (Locked)' : '✏️ Edit Customer Info') . "</span>
                     </div>
            "
        ],
        [
            'type'     => 'text',
            'name'     => 'receiver_name',
            'label'    => 'Receiver Name*',
            'value'    => $oldInput['receiver_name'] ?? $order->receiver_name,
            'attr'     => $isDetailsLocked ? 'readonly style="background:#f7f7f7;"' : ''
        ],
        [       
            'type'     => 'phone',
            'name'     => 'receiver_phone',
            'label'    => 'Phone Number*',
            'value'    => $oldInput['receiver_phone'] ?? $order->receiver_phone,
            'selected_code' => $order->country_code ?? '+60',
            'attr'     => 'pattern="[0-9]{9,12}"' . ($isDetailsLocked ? 'readonly style="background:#f7f7f7;"' : '')
        ],
        [
            'type'     => 'textarea',
            'name'     => 'receiver_address',
            'label'    => 'Shipping Address',
            'value'    => $oldInput['receiver_address'] ?? $order->receiver_address,
            'attr'     => 'rows="3" ' . ($isDetailsLocked ? 'readonly style="background:#f7f7f7;"' : '')
        ],
        [
            'type' => 'custom',
            'html' => "</div> </div> "
        ]
    ]
];

if ($isDetailsLocked) { 
    echo '<style>

        button[type="submit"]:not(.btn-next-step) { 
            display: none !important; 
        }
    </style>';
}
include __DIR__ . '/general_form.php';
?>

<div class="order-details-container timeline-view-container">
    <div class="timeline-header">
        <button class="modal-back-btn" onclick="showOrderDetails(<?= $orderData->order_id ?>)">← BACK</button>
        <?php if (!empty($orderData->tracking_code)): ?>
            <h2 class="timeline-title" style="margin:0; font-size: 18px;">
                TRK: <?= htmlspecialchars($orderData->tracking_code) ?>
            </h2>
        <?php endif; ?>
    </div>  

    <?php if (($orderData->order_status ?? '') === 'Cancelled'): ?>
        <div class="info-section" style="text-align: center; border-color: #FF5E5B;">
            <p style="font-size: 40px; margin: 0;">✖</p>
            <h3 style="text-transform: uppercase;">Order Cancelled</h3>
            <p>Processed at: <?= date('Y-m-d H:i', strtotime($historyLog['Cancelled'] ?? $orderData->created_at)) ?></p>
        </div>
    <?php else: ?>
        <div class="timeline-steps">
            <?php 
            $statusReached = false; 
            foreach ($timelineSteps as $key => $step): 
                if ($key === ($orderData->order_status ?? '')) {
                    $statusClass = 'current';
                    $statusReached = true; 
                } elseif (!$statusReached) {
                    $statusClass = 'completed'; 
                } else {
                    $statusClass = 'Pending'; 
                }
            ?>
                <div class="timeline-step <?= $statusClass ?>">
                    <div class="timeline-time-col">
                        <?php if ($statusClass != 'Pending' && !empty($step['date'])): ?>
                            <div class="t-date"><?= $step['date'] ?></div>
                            <div class="t-time"><?= $step['time'] ?></div>
                        <?php else: ?>
                            <div class="t-date">-- --</div>
                        <?php endif; ?>
                    </div>

                    <div class="timeline-marker-col">
                        <div class="timeline-icon"></div>
                        <div class="timeline-line"></div>
                    </div>

                    <div class="timeline-content">
                        <p class="step-label"><?= htmlspecialchars($step['label']) ?></p>
                        <p class="step-desc"><?= htmlspecialchars($step['desc']) ?></p>

                        <?php if ($key === 'Pending' && ($orderData->order_status ?? '') === 'Pending'): ?>
                            <div class="pending-note">
                                <strong>ACTION REQUIRED:</strong> This order is awaiting payment. 
                                <br>Please complete the transaction to begin processing.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php

$trackingStatus = (string) ($trackingStatus ?? "");
$trackingStages = orderTrackingStages();
$trackingIndex = orderStageIndex($trackingStatus);
$trackingCancelled = in_array(
    $trackingStatus,
    ["dibatalkan", "ditolak"],
    true
);

?>

<div class="card tracking-card">

    <div class="tracking-head">
        <div>
            <span class="eyebrow">ORDER TRACKING</span>
            <h2>Perkembangan Pesanan</h2>
        </div>

        <span class="status <?= htmlspecialchars(orderStatusTone($trackingStatus), ENT_QUOTES, "UTF-8") ?>">
            <?= htmlspecialchars(orderStatusLabel($trackingStatus), ENT_QUOTES, "UTF-8") ?>
        </span>
    </div>

    <ol class="tracking-timeline">

        <?php $trackingStep = 0; ?>

        <?php foreach ($trackingStages as $trackingStage): ?>

            <?php
            if ($trackingCancelled || $trackingIndex < 0) {
                $trackingState = "upcoming";
            } elseif ($trackingStep < $trackingIndex) {
                $trackingState = "done";
            } elseif ($trackingStep === $trackingIndex) {
                $trackingState = "current";
            } else {
                $trackingState = "upcoming";
            }

            $trackingStep++;
            ?>

            <li class="tracking-step <?= $trackingState ?>">
                <span class="tracking-marker">
                    <?= $trackingState === "done"
                        ? "✓"
                        : (int) $trackingStep ?>
                </span>

                <div class="tracking-body">
                    <strong>
                        <?= htmlspecialchars($trackingStage[0], ENT_QUOTES, "UTF-8") ?>
                    </strong>
                    <span>
                        <?= htmlspecialchars($trackingStage[1], ENT_QUOTES, "UTF-8") ?>
                    </span>
                </div>
            </li>

        <?php endforeach; ?>

    </ol>

    <?php if ($trackingCancelled): ?>

        <div class="alert error">
            Pesanan ini dibatalkan.
        </div>

    <?php endif; ?>

    <p class="tracking-note">
        Status diperbarui otomatis setelah pembayaran, kemudian
        diperbarui penjual saat pesanan diproses, diantar, dan selesai.
    </p>

</div>

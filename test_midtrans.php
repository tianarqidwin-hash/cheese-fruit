
<?php

require_once __DIR__ . "/config/midtrans.php";

echo "<h2>Midtrans Cheese Suit</h2>";

if (class_exists(\Midtrans\Snap::class)) {
    echo "<p>Library Midtrans berhasil dimuat.</p>";
} else {
    echo "<p>Library Midtrans belum tersedia.</p>";
}

if (
    !empty(\Midtrans\Config::$serverKey) &&
    \Midtrans\Config::$serverKey !==
        "ISI_SERVER_KEY_SANDBOX"
) {
    echo "<p>Server Key sudah dikonfigurasi.</p>";
} else {
    echo "<p>Server Key belum diisi.</p>";
}

echo "<p>Mode: SANDBOX</p>";

<?php
function roomPricingMeta(array $room): array {
    $cycle = $room['billing_cycle'] ?? 'monthly';
    if (!in_array($cycle, ['monthly', 'daily', 'both'], true)) {
        $cycle = 'monthly';
    }

    $monthly = isset($room['price_monthly']) ? (float)$room['price_monthly'] : (float)($room['price'] ?? 0);
    $daily = isset($room['price_daily']) ? (float)$room['price_daily'] : 0.0;

    if ($cycle === 'daily') {
        return [
            'primary_value' => $daily > 0 ? $daily : $monthly,
            'primary_suffix' => '/ day',
            'secondary' => null,
            'cycle' => 'daily',
        ];
    }

    if ($cycle === 'both') {
        $primary = $monthly > 0 ? $monthly : $daily;
        $secondary = $daily > 0 ? ('Daily: Rs ' . number_format($daily)) : null;
        return [
            'primary_value' => $primary,
            'primary_suffix' => '/ month',
            'secondary' => $secondary,
            'cycle' => 'both',
        ];
    }

    return [
        'primary_value' => $monthly,
        'primary_suffix' => '/ month',
        'secondary' => null,
        'cycle' => 'monthly',
    ];
}

function roomPricingText(array $room): string {
    $meta = roomPricingMeta($room);
    $text = 'Rs ' . number_format((float)$meta['primary_value']) . ' ' . $meta['primary_suffix'];
    if (!empty($meta['secondary'])) {
        $text .= ' | ' . $meta['secondary'];
    }
    return $text;
}
?>

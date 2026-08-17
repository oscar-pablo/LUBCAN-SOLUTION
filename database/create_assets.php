<?php
/**
 * Create crisp SVG visuals for sample products and banners
 */

$dirs = [
    __DIR__ . '/../assets/images/products',
    __DIR__ . '/../assets/images/categories',
    __DIR__ . '/../assets/images/banners',
    __DIR__ . '/../uploads/products',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Visual generator for product SVG mockups
function generateProductSvg($title, $brand, $badge, $color1, $color2, $iconType = 'laptop') {
    $titleEsc = htmlspecialchars($title);
    $brandEsc = htmlspecialchars($brand);
    $badgeEsc = htmlspecialchars($badge);
    
    // Select icon path
    if ($iconType === 'laptop') {
        $icon = '<path d="M40 180 L280 180 L250 80 L70 80 Z" fill="#334155" stroke="#64748b" stroke-width="4"/><path d="M20 180 L300 180 L290 200 L30 200 Z" fill="#1e293b"/><rect x="80" y="90" width="160" height="80" fill="#0f172a" rx="4"/><circle cx="160" cy="130" r="14" fill="#38bdf8" opacity="0.8"/>';
    } elseif ($iconType === 'chip') {
        $icon = '<rect x="90" y="70" width="140" height="140" fill="#1e293b" rx="12" stroke="#3b82f6" stroke-width="4"/><path d="M120 100 H200 V180 H120 Z" fill="#0f172a"/><circle cx="160" cy="140" r="18" fill="#10b981"/><path d="M60 100 H90 M60 130 H90 M60 160 H90 M230 100 H260 M230 130 H260 M230 160 H260 M110 40 V70 M140 40 V70 M170 40 V70 M200 40 V70 M110 210 V240 M140 210 V240 M170 210 V240 M200 210 V240" stroke="#94a3b8" stroke-width="4" stroke-linecap="round"/>';
    } elseif ($iconType === 'charger') {
        $icon = '<rect x="100" y="90" width="120" height="100" fill="#1e293b" rx="14" stroke="#f59e0b" stroke-width="4"/><rect x="120" y="40" width="20" height="50" fill="#94a3b8" rx="4"/><rect x="180" y="40" width="20" height="50" fill="#94a3b8" rx="4"/><rect x="140" y="150" width="40" height="16" fill="#f97316" rx="4"/><circle cx="160" cy="115" r="10" fill="#22c55e"/>';
    } elseif ($iconType === 'mouse') {
        $icon = '<rect x="110" y="60" width="100" height="160" rx="50" fill="#1e293b" stroke="#6366f1" stroke-width="4"/><path d="M160 60 V120" stroke="#64748b" stroke-width="4"/><rect x="152" y="80" width="16" height="30" rx="8" fill="#a855f7"/>';
    } else {
        $icon = '<rect x="60" y="70" width="200" height="140" rx="8" fill="#0f172a" stroke="#0ea5e9" stroke-width="4"/><line x1="160" y1="210" x2="160" y2="240" stroke="#64748b" stroke-width="8"/><rect x="110" y="240" width="100" height="10" rx="4" fill="#334155"/>';
    }

    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 320" width="100%" height="100%">
  <defs>
    <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$color1}"/>
      <stop offset="100%" stop-color="{$color2}"/>
    </linearGradient>
    <linearGradient id="cardGrad" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#ffffff" stop-opacity="0.08"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0.02"/>
    </linearGradient>
  </defs>
  <rect width="400" height="320" fill="url(#bgGrad)"/>
  <rect x="20" y="20" width="360" height="280" rx="16" fill="url(#cardGrad)" stroke="#ffffff" stroke-opacity="0.1" stroke-width="1.5"/>
  <g transform="translate(40, 10)">
    {$icon}
  </g>
  <rect x="35" y="35" width="85" height="24" rx="6" fill="#f97316" opacity="0.95"/>
  <text x="77" y="51" fill="#ffffff" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="11" font-weight="700" text-anchor="middle">{$badgeEsc}</text>
  <text x="365" y="52" fill="#94a3b8" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="13" font-weight="700" text-anchor="end">{$brandEsc}</text>
  <text x="200" y="280" fill="#f8fafc" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="13" font-weight="600" text-anchor="middle">{$titleEsc}</text>
</svg>
SVG;
}

$products = [
    'hp-840-g7.jpg' => ['HP EliteBook 840 G7', 'HP', 'Core i7 | 16GB', '#0b132b', '#1c2541', 'laptop'],
    'dell-7490.jpg' => ['Dell Latitude 7490 Touch', 'DELL', 'Core i5 | 8GB', '#111827', '#1f2937', 'laptop'],
    'thinkpad-t14.jpg' => ['Lenovo ThinkPad T14', 'LENOVO', 'Ryzen 5 | 16GB', '#18181b', '#27272a', 'laptop'],
    'macbook-air-m1.jpg' => ['Apple MacBook Air M1', 'APPLE', 'M1 Silicon | 8GB', '#0f172a', '#334155', 'laptop'],
    'asus-tuf-f15.jpg' => ['ASUS TUF Gaming F15 RTX', 'ASUS', 'RTX 3050 | 144Hz', '#1e1b4b', '#312e81', 'laptop'],
    'samsung-980-ssd.jpg' => ['Samsung 980 Pro 1TB NVMe', 'SAMSUNG', '7,000 MB/s Read', '#042f2e', '#115e59', 'chip'],
    'crucial-ram-16gb.jpg' => ['Crucial 16GB DDR4 3200MHz', 'CRUCIAL', 'DDR4 High-Speed', '#0f172a', '#1e293b', 'chip'],
    'gan-65w-charger.jpg' => ['65W GaN Type-C Fast Charger', 'BASEUS', 'Dual Port 65W', '#1c1917', '#292524', 'charger'],
    'laptop-screen-14.jpg' => ['14.0" FHD IPS Replacement Screen', 'BOE / LG', 'Grade A+ Zero Pixel', '#022c22', '#064e3b', 'screen'],
    'logitech-mx3s.jpg' => ['Logitech MX Master 3S', 'LOGITECH', 'Quiet Click | 8K DPI', '#172554', '#1e40af', 'mouse'],
];

foreach ($products as $filename => $data) {
    $svg = generateProductSvg($data[0], $data[1], $data[2], $data[3], $data[4], $data[5]);
    file_put_contents(__DIR__ . '/../assets/images/products/' . $filename, $svg);
}

echo "Created " . count($products) . " visual product assets.\n";

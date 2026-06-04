<?php
header('Content-Type: image/svg+xml');

$text = $_GET['text'] ?? '?';
$size = max(20, min(400, (int)($_GET['size'] ?? 80)));

$palette = [
  'Procesadores' => ['bg' => '#2563eb', 'fg' => '#ffffff'],
  'Procesador'   => ['bg' => '#2563eb', 'fg' => '#ffffff'],
  'Memorias'     => ['bg' => '#10b981', 'fg' => '#ffffff'],
  'Memoria'      => ['bg' => '#10b981', 'fg' => '#ffffff'],
  'Almacenamiento' => ['bg' => '#8b5cf6', 'fg' => '#ffffff'],
  'Tarjetas Gráficas' => ['bg' => '#f59e0b', 'fg' => '#ffffff'],
  'Tarjeta Gráfica'   => ['bg' => '#f59e0b', 'fg' => '#ffffff'],
  'Fuentes'      => ['bg' => '#ef4444', 'fg' => '#ffffff'],
  'Fuente'       => ['bg' => '#ef4444', 'fg' => '#ffffff'],
  'Gabinetes'    => ['bg' => '#06b6d4', 'fg' => '#ffffff'],
  'Gabinete'     => ['bg' => '#06b6d4', 'fg' => '#ffffff'],
];

$cat = $_GET['cat'] ?? '';
$colors = $palette[$cat] ?? ['bg' => '#64748b', 'fg' => '#ffffff'];

if (!empty($_GET['bg'])) {
  $colors['bg'] = '#' . ltrim($_GET['bg'], '#');
}

$words = preg_split('/[\s\-]+/', $text, 3);
$initials = '';
foreach ($words as $w) {
  if (!empty($w)) $initials .= mb_strtoupper(mb_substr($w, 0, 1));
}
$initials = mb_substr($initials, 0, 3);

$r = $size / 2;
$fontSize = max(10, $size * 0.38);
$pad = $size * 0.08;

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$size}" height="{$size}" viewBox="0 0 {$size} {$size}">
  <rect width="{$size}" height="{$size}" rx="{$pad}" fill="{$colors['bg']}"/>
  <text x="{$r}" y="{$r}" text-anchor="middle" dominant-baseline="central"
        font-family="system-ui, -apple-system, sans-serif" font-weight="600"
        font-size="{$fontSize}" fill="{$colors['fg']}">{$initials}</text>
</svg>
SVG;

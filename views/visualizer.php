<?php
$pdo = db();
$module = $pdo->query('SELECT * FROM modules WHERE status<>"Inactivo" ORDER BY id DESC LIMIT 1')->fetch();
$st = $module ? $pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?') : null;
$items = []; if($module) { $st->execute([$module['id']]); $items = $st->fetchAll(); }
$total = 0; foreach($items as $c) $total += (float)$c['price_base'];
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Vista gráfica del producto</h2><div class="muted">Simulación visual tipo 3D del módulo seleccionado.</div></div><a class="btn primary" href="?page=quotes&module_id=<?= (int)($module['id'] ?? 0) ?>">Continuar a cotización</a></div>
  <div class="grid two">
    <div class="pc"><div class="tower"><div class="fans"><div class="fan"></div><div class="fan"></div><div class="fan"></div></div><div class="glass"></div><div class="lights"></div></div></div>
    <div class="card" style="box-shadow:none"><h3><?= e($module['name'] ?? 'Sin módulo') ?></h3><p class="muted"><?= e($module['description'] ?? 'No hay módulos activos.') ?></p><div class="chips"><?php foreach($items as $c): ?><div class="chip"><span><?= e($c['name']) ?></span><small><?= e($c['category']) ?></small></div><?php endforeach; ?></div><div style="height:1px;background:#eef2f7;margin:16px 0"></div><div class="card" style="background:linear-gradient(135deg,#eff6ff,#f5f3ff)"><strong>Precio total estimado:</strong> <?= money($total) ?><div class="small muted" style="margin-top:6px">Para una vista 3D real puedes integrar Three.js y un modelo GLB/GLTF.</div></div></div>
  </div>
</div>
<?php page_wrap('Vista gráfica','Visualización', ob_get_clean()); exit;

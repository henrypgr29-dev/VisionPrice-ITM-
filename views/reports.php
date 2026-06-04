<?php
$pdo = db();
$quotes = (int)$pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
$sales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn();
$avg = (float)$pdo->query('SELECT COALESCE(AVG(total),0) FROM quotes')->fetchColumn();
$mods = $pdo->query('SELECT m.name, COUNT(*) total FROM quotes q LEFT JOIN modules m ON m.id=q.module_id GROUP BY q.module_id ORDER BY total DESC LIMIT 5')->fetchAll();
$status = $pdo->query('SELECT status, COUNT(*) total FROM quotes GROUP BY status')->fetchAll();
$latest = $pdo->query('SELECT q.quote_code,q.customer_name,q.total,q.status,q.created_at,m.name module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 8')->fetchAll();
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Reportes</h2><div class="muted">Consulta y analiza la información del sistema.</div></div><button class="btn outline">Exportar</button></div>
  <div class="grid cards"><div class="card"><div class="muted">Cotizaciones generadas</div><div class="value"><?= $quotes ?></div></div><div class="card"><div class="muted">Ventas confirmadas</div><div class="value"><?= money($sales) ?></div></div><div class="card"><div class="muted">Ticket promedio</div><div class="value"><?= money($avg) ?></div></div><div class="card"><div class="muted">Módulos más cotizados</div><div class="value"><?= count($mods) ?></div></div></div>
  <div class="grid two" style="margin-top:16px"><div class="card" style="box-shadow:none"><h3>Cotizaciones por estado</h3><div class="list"><?php foreach($status as $s): ?><div class="item"><span><?= e($s['status']) ?></span><strong><?= (int)$s['total'] ?></strong></div><?php endforeach; ?></div></div><div class="card" style="box-shadow:none"><h3>Módulos más cotizados</h3><div class="list"><?php foreach($mods as $m): ?><div class="item"><span><?= e($m['name'] ?? 'Sin módulo') ?></span><strong><?= (int)$m['total'] ?></strong></div><?php endforeach; ?></div></div></div>
  <div class="card" style="box-shadow:none;margin-top:16px"><h3>Últimas cotizaciones</h3><div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Módulo</th><th>Total</th><th>Estado</th><th>Fecha</th></tr></thead><tbody><?php foreach($latest as $r): ?><tr><td><?= e($r['quote_code']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['module_name'] ?? '-') ?></td><td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= e(substr($r['created_at'],0,16)) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</div>
<?php page_wrap('Reportes','Análisis', ob_get_clean()); exit;

<?php
$pdo = db();
$modules = (int)$pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn();
$components = (int)$pdo->query('SELECT COUNT(*) FROM components')->fetchColumn();
$quotes = (int)$pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
$sales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn();
$recent = $pdo->query('SELECT q.*, m.name AS module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 5')->fetchAll();
ob_start(); ?>
<div class="grid cards">
  <div class="card"><div class="kpi"><div><div class="muted">Módulos totales</div><div class="value"><?= $modules ?></div></div><div class="badge">◫</div></div></div>
  <div class="card"><div class="kpi"><div><div class="muted">Componentes totales</div><div class="value"><?= $components ?></div></div><div class="badge">▣</div></div></div>
  <div class="card"><div class="kpi"><div><div class="muted">Cotizaciones</div><div class="value"><?= $quotes ?></div></div><div class="badge">✎</div></div></div>
  <div class="card"><div class="kpi"><div><div class="muted">Ventas aprobadas</div><div class="value"><?= money($sales) ?></div></div><div class="badge">$</div></div></div>
</div>
<div class="grid two" style="margin-top:16px">
  <div class="card"><div class="section"><h3>Cotizaciones recientes</h3><a class="pill" href="?page=quotes">Ver todas</a></div><div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Módulo</th><th>Total</th><th>Estado</th></tr></thead><tbody>
  <?php foreach($recent as $r): ?><tr><td><?= e($r['quote_code']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['module_name'] ?? '-') ?></td><td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card"><div class="section"><h3>Accesos rápidos</h3></div><div class="list"><a class="item" href="?page=components"><span>Nuevo componente</span><span>+</span></a><a class="item" href="?page=modules"><span>Nuevo módulo</span><span>+</span></a><a class="item" href="?page=quotes"><span>Nueva cotización</span><span>+</span></a></div><div class="section" style="margin-top:16px"><h3>Correo</h3></div><div class="muted small">Modo: <strong><?= e(cfg('mail_mode')) ?></strong>. Revisa <code>storage/mail.log</code> en local.</div></div>
</div>
<?php page_wrap('Dashboard','Resumen general', ob_get_clean()); exit;

<?php
$pdo = db();
$modulesList = $pdo->query('SELECT * FROM modules WHERE status<>"Inactivo" ORDER BY name')->fetchAll();
$moduleId = (int)($_GET['module_id'] ?? ($modulesList[0]['id'] ?? 0));
$st = $pdo->prepare('SELECT * FROM modules WHERE id=?'); $st->execute([$moduleId]); $module = $st->fetch() ?: null;
$st = $pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?'); $st->execute([$moduleId]); $items = $st->fetchAll();
$total = 0; foreach($items as $c) $total += (float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others'];
$quotesList = $pdo->query('SELECT q.*, m.name AS module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 10')->fetchAll();
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Cotizador</h2><div class="muted">Crea una nueva cotización de componentes y módulos.</div></div><span class="pill">Total <?= money($total) ?></span></div>
  <div class="grid three">
    <div class="field"><label>Módulo</label><form method="get"><input type="hidden" name="page" value="quotes"><select name="module_id" onchange="this.form.submit()"><?php foreach($modulesList as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $moduleId === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select></form></div>
    <div class="field"><label>Estado</label><div class="card" style="padding:12px"><?= status_badge($module['status'] ?? 'Borrador') ?></div></div>
    <div class="field"><label>Total estimado</label><div class="card" style="padding:12px"><strong><?= money($total) ?></strong></div></div>
  </div>
  <div class="grid two" style="margin-top:16px">
    <div class="card" style="box-shadow:none"><h3>Resumen de cotización</h3><div class="list"><div class="item"><span>Componentes</span><strong><?= count($items) ?></strong></div><div class="item"><span>Costo total</span><strong><?= money($total) ?></strong></div></div><div style="height:1px;background:#eef2f7;margin:16px 0"></div>
    <form method="post"><input type="hidden" name="action" value="save_quote"><?= csrf_field() ?><input type="hidden" name="module_id" value="<?= (int)$moduleId ?>"><div class="form-grid"><div class="field"><label>Cliente</label><input name="customer_name" required></div><div class="field"><label>Correo</label><input type="email" name="customer_email"></div><div class="field" style="grid-column:1/-1"><label>Notas</label><textarea name="notes"></textarea></div><div class="field"><label>Estado</label><select name="status"><option>Borrador</option><option>Enviada</option><option>Aprobada</option><option>Rechazada</option></select></div></div><button class="btn primary">Guardar cotización</button></form></div>
    <div class="card" style="box-shadow:none"><h3>Componentes del módulo</h3><div class="chips"><?php foreach($items as $c): ?><div class="chip"><span><?= e($c['name']) ?></span><strong><?= money((float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others']) ?></strong></div><?php endforeach; ?></div></div>
  </div>
</div>
<div class="card" style="margin-top:16px"><h3>Cotizaciones recientes</h3><div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Módulo</th><th>Total</th><th>Estado</th></tr></thead><tbody><?php foreach($quotesList as $q): ?><tr><td><?= e($q['quote_code']) ?></td><td><?= e($q['customer_name']) ?></td><td><?= e($q['module_name'] ?? '-') ?></td><td><?= money($q['total']) ?></td><td><?= status_badge($q['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_wrap('Cotizador','Cotizaciones', ob_get_clean()); exit;

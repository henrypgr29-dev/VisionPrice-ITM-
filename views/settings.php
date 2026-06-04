<?php
$pdo = db();
$settings = $pdo->query('SELECT * FROM settings ORDER BY setting_name')->fetchAll();
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Configuración</h2><div class="muted">Preferencias y parámetros del sistema.</div></div></div>
  <div class="grid two">
    <div class="card" style="box-shadow:none"><h3>Preferencias generales</h3><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save_setting"><div class="field"><label>Nombre de la clave</label><input name="setting_name" value="system_name"></div><div class="field"><label>Valor</label><input name="setting_value" value="<?= e(cfg('app_name')) ?>"></div><div class="field"><label>Clave 2</label><input name="setting_name" value="logo_url"></div><div class="field"><label>Valor</label><input name="setting_value" placeholder="URL del logo"></div><div class="field" style="grid-column:1/-1"><button class="btn primary">Guardar</button></div></form></div>
    <div class="card" style="box-shadow:none"><h3>Configuraciones guardadas</h3><div class="table-wrap"><table><thead><tr><th>Clave</th><th>Valor</th><th>Actualizado</th></tr></thead><tbody><?php foreach($settings as $s): ?><tr><td><?= e($s['setting_name']) ?></td><td><?= e($s['setting_value']) ?></td><td><?= e($s['updated_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
</div>
<?php page_wrap('Configuración','Ajustes', ob_get_clean()); exit;

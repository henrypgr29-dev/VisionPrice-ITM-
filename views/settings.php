<?php
$pdo = db();
$settings = $pdo->query('SELECT * FROM settings ORDER BY setting_name')->fetchAll();
ob_start(); ?>

<div class="page-header">
  <h2>Configuración</h2>
  <p>Preferencias y parámetros del sistema.</p>
</div>

<div class="grid two">
  <div class="card">
    <h3>Nueva configuración</h3>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_setting">
      <div class="field">
        <label>Nombre de la clave</label>
        <input name="setting_name" required placeholder="Ej: site_title, logo_url">
      </div>
      <div class="field">
        <label>Valor</label>
        <input name="setting_value" required placeholder="Valor de la configuración">
      </div>
      <div class="field" style="grid-column:1/-1">
        <button class="btn primary">Guardar</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h3>Configuraciones guardadas</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Clave</th>
            <th>Valor</th>
            <th>Actualizado</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($settings as $s): ?>
          <tr>
            <td style="font-weight:600"><?= e($s['setting_name']) ?></td>
            <td><?= e($s['setting_value']) ?></td>
            <td style="color:var(--muted); font-size:13px"><?= e($s['updated_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php page_wrap('Configuración','Ajustes', ob_get_clean()); exit;

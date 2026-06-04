<?php
$pdo = db();
$rows = $pdo->query('SELECT * FROM components ORDER BY id DESC')->fetchAll();
$totalGeneral = 0;
foreach($rows as $r) $totalGeneral += (float)$r['price_base'] + (float)$r['labor'] + (float)$r['installation'] + (float)$r['others'];

$totalLabor = (float)$pdo->query('SELECT COALESCE(SUM(labor),0) FROM components')->fetchColumn();
$totalInstall = (float)$pdo->query('SELECT COALESCE(SUM(installation),0) FROM components')->fetchColumn();
$totalOthers = (float)$pdo->query('SELECT COALESCE(SUM(others),0) FROM components')->fetchColumn();
$totalMargin = (float)$pdo->query('SELECT COALESCE(SUM(margin),0) FROM components')->fetchColumn();

ob_start(); ?>

<style>
  .price-input { width: 90px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; outline: none; background: var(--panel); transition: .2s; text-align: right }
  .price-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(29,78,216,.12) }
  .price-name { font-weight: 600; font-size: 14px; color: var(--text); margin-bottom: 2px }
  .price-cat { font-size: 12px; color: var(--muted) }
  .price-img { width: 40px; height: 40px; object-fit: contain; border-radius: 8px; border: 1px solid var(--border); padding: 3px; background: #f8fafc; flex-shrink: 0 }
  .price-row { display: flex; align-items: center; gap: 10px }

  .save-inline { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; background: var(--primary); color: #fff; border: none; cursor: pointer; transition: .2s; white-space: nowrap }
  .save-inline:hover { background: #1e40af }

  .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px }
  .stat-card { display: flex; align-items: center; gap: 14px; border: 1px solid var(--border); border-radius: 14px; padding: 16px; background: var(--panel) }
  .stat-card .icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; font-size: 20px; font-weight: 700 }
  .stat-card .info .label { font-size: 11px; color: var(--muted); margin-bottom: 2px }
  .stat-card .info .val { font-size: 18px; font-weight: 800; color: var(--text) }

  .inline-form { display: flex; gap: 6px; align-items: center }
</style>

<div class="page-header">
  <h2>Gestión de precios</h2>
  <p>Administra los costos y precios de cada componente del sistema.</p>
</div>

<div class="grid two" style="grid-template-columns: 1.6fr 1fr; align-items: start;">
  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th style="width: 60px;">Img</th>
          <th>Componente</th>
          <th style="text-align:right;">Precio base</th>
          <th style="text-align:right;">Margen</th>
          <th style="text-align:right;">M. obra</th>
          <th style="text-align:right;">Instal.</th>
          <th style="text-align:right;">Otros</th>
          <th style="width: 80px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r): ?>
        <tr>
          <td>
            <img src="<?= e($r['image_url'] ?: placeholder_img($r['name'], $r['category'], 60)) ?>" class="price-img" alt="">
          </td>
          <td>
            <div class="price-name"><?= e($r['name']) ?></div>
            <div class="price-cat"><?= e($r['category']) ?></div>
          </td>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_price">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <td><input class="price-input" name="price_base" type="number" step="0.01" value="<?= e($r['price_base']) ?>"></td>
            <td><input class="price-input" name="margin" type="number" step="0.01" value="<?= e($r['margin']) ?>"></td>
            <td><input class="price-input" name="labor" type="number" step="0.01" value="<?= e($r['labor']) ?>"></td>
            <td><input class="price-input" name="installation" type="number" step="0.01" value="<?= e($r['installation']) ?>"></td>
            <td><input class="price-input" name="others" type="number" step="0.01" value="<?= e($r['others']) ?>"></td>
            <td><button class="save-inline">Guardar</button></td>
          </form>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($rows)): ?>
        <tr><td colspan="8" style="text-align:center; padding:32px; color:var(--muted);">No hay componentes registrados</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div>
    <div class="card" style="margin-bottom: 16px;">
      <h3 style="font-size: 15px; margin: 0 0 14px 0;">Resumen de costos</h3>
      <div class="stat-grid">
        <div class="stat-card">
          <div class="icon bg-blue">$</div>
          <div class="info">
            <div class="label">Precio total general</div>
            <div class="val"><?= money($totalGeneral) ?></div>
          </div>
        </div>
        <div class="stat-card">
          <div class="icon bg-green">%</div>
          <div class="info">
            <div class="label">Margen total</div>
            <div class="val"><?= money($totalMargin) ?></div>
          </div>
        </div>
        <div class="stat-card">
          <div class="icon bg-purple">&#9881;</div>
          <div class="info">
            <div class="label">Mano de obra total</div>
            <div class="val"><?= money($totalLabor) ?></div>
          </div>
        </div>
        <div class="stat-card">
          <div class="icon bg-yellow">&#9432;</div>
          <div class="info">
            <div class="label">Instalación + Otros</div>
            <div class="val"><?= money($totalInstall + $totalOthers) ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <h3 style="font-size: 15px; margin: 0 0 10px 0;">Totales por componente</h3>
      <div class="list">
        <?php
        $top = $pdo->query('SELECT name, price_base, labor, installation, others FROM components ORDER BY (price_base + labor + installation + others) DESC LIMIT 5')->fetchAll();
        foreach($top as $c):
          $sub = (float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others'];
        ?>
        <div class="item">
          <span style="font-size:13px;"><?= e($c['name']) ?></span>
          <strong style="font-size:14px;"><?= money($sub) ?></strong>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php page_wrap('Precios','Gestión de precios', ob_get_clean()); exit; ?>

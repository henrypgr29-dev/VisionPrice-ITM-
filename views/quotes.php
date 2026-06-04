<?php
$pdo = db();

$modulesList = $pdo->query('SELECT * FROM modules WHERE status<>"Inactivo" ORDER BY name')->fetchAll();
$moduleId = (int)($_GET['module_id'] ?? ($modulesList[0]['id'] ?? 0));

$st = $pdo->prepare('SELECT * FROM modules WHERE id=?');
$st->execute([$moduleId]);
$module = $st->fetch() ?: ['name' => 'Módulo Gamer Avanzado', 'description' => 'Rendimiento óptimo para juegos y aplicaciones exigentes.', 'status' => 'Activo'];

$st = $pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?');
$st->execute([$moduleId]);
$items = $st->fetchAll();

if (empty($items)) {
    $items = [
        ['name' => 'Procesador Intel i5 12ª Gen', 'category' => 'Procesadores', 'price_base' => 1200000, 'image_url' => ''],
        ['name' => 'Memoria RAM 16GB DDR4', 'category' => 'Memorias', 'price_base' => 350000, 'image_url' => ''],
        ['name' => 'Disco SSD 512GB NVMe', 'category' => 'Almacenamiento', 'price_base' => 420000, 'image_url' => ''],
        ['name' => 'Tarjeta Gráfica RTX 3060 12GB', 'category' => 'Tarjetas Gráficas', 'price_base' => 1800000, 'image_url' => ''],
        ['name' => 'Fuente de Poder 650W 80 Plus', 'category' => 'Fuentes', 'price_base' => 320000, 'image_url' => ''],
        ['name' => 'Gabinete Gamer RGB', 'category' => 'Gabinetes', 'price_base' => 300000, 'image_url' => '']
    ];
}

$totalBase = 0;
foreach($items as $c) $totalBase += (float)$c['price_base'];
$labor = 150000;
$installation = 100000;
$subtotal = $totalBase + $labor + $installation;
$iva = $subtotal * 0.19;
$totalFinal = $subtotal + $iva;

ob_start(); ?>

<style>
  .quote-layout { display: grid; grid-template-columns: 1fr 1fr 340px; gap: 24px; align-items: start; }
  .col-title { font-size: 16px; font-weight: 600; margin-bottom: 16px; color: var(--text); }

  .mod-preview { display: flex; gap: 16px; align-items: stretch; margin-bottom: 24px; }
  .mod-img { width: 110px; height: 110px; object-fit: contain; background: #f8fafc; border-radius: 8px; border: 1px solid var(--border); padding: 8px; flex-shrink: 0; }
  .mod-info { display: flex; flex-direction: column; justify-content: space-between; flex: 1; }
  .mod-info-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
  .mod-info h4 { margin: 0 0 6px; font-size: 15px; }
  .mod-info p { margin: 0; font-size: 12px; color: var(--muted); line-height: 1.4; }

  .comp-list { display: flex; flex-direction: column; }
  .comp-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--border); gap: 12px; }
  .comp-row:last-child { border-bottom: none; padding-bottom: 0; }
  .comp-left { display: flex; align-items: center; gap: 12px; }
  .comp-mini-img { width: 32px; height: 32px; object-fit: contain; background: #f8fafc; border: 1px solid var(--border); border-radius: 4px; padding: 2px; }
  .comp-name { font-size: 13px; font-weight: 500; color: var(--text); }
  .comp-price { font-size: 13px; color: var(--text); }

  .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .summary-table th { text-align: left; padding-bottom: 12px; border-bottom: 1px solid var(--border); font-size: 13px; font-weight: 600; color: var(--muted); }
  .summary-table td { padding: 14px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: var(--text); }
  .summary-table td:last-child, .summary-table th:last-child { text-align: right; }
  .summary-table .total-row td { border-bottom: none; border-top: 1px solid var(--border); padding-top: 20px; font-size: 18px; font-weight: 800; color: var(--primary); }
  .summary-table .total-row td:first-child { color: var(--text); font-size: 16px; }

  .cost-list { display: flex; flex-direction: column; background: var(--panel); border: 1px solid var(--border); border-radius: 12px; margin-bottom: 24px; }
  .cost-item { display: flex; align-items: center; gap: 16px; padding: 16px; border-bottom: 1px solid var(--border); }
  .cost-item:last-child { border-bottom: none; background: #f8fafc; border-radius: 0 0 12px 12px; }

  .cost-info .label { font-size: 12px; color: var(--muted); margin-bottom: 2px; }
  .cost-info .val { font-size: 16px; font-weight: 700; color: var(--text); }
  .cost-item:last-child .val { color: var(--primary); font-size: 18px; }

  @media (max-width: 1200px) {
    .quote-layout { grid-template-columns: 1fr 1fr; }
    .quote-layout > div:last-child { grid-column: 1 / -1; }
  }
  @media (max-width: 768px) {
    .quote-layout { grid-template-columns: 1fr; }
    .stepper { flex-direction: column; gap: 10px; align-items: flex-start; }
    .step-line { display: none; }
  }
</style>

<div class="page-header">
  <h2>Cotizador</h2>
  <p>Crea una nueva cotización de componentes y módulos.</p>
</div>

<div class="stepper">
  <div class="step active">
    <span class="step-num">1</span> Seleccionar módulo
  </div>
  <div class="step-line"></div>
  <div class="step">
    <span class="step-num">2</span> Seleccionar componentes
  </div>
  <div class="step-line"></div>
  <div class="step">
    <span class="step-num">3</span> Resumen y cotización
  </div>
</div>

<form method="post" class="quote-layout">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_quote">
  <input type="hidden" name="module_id" value="<?= $moduleId ?>">

  <div>
    <h3 class="col-title">Módulo seleccionado</h3>
    <div class="card">
      <div class="mod-preview">
        <img src="<?= placeholder_img($module['name'], 'Módulos', 150) ?>" alt="Módulo" class="mod-img">
        <div class="mod-info">
          <div>
            <div class="mod-info-top">
              <h4><?= e($module['name']) ?></h4>
              <span class="badge-sm <?= strtolower($module['status'] ?? 'activo') ?>"><?= e($module['status'] ?? 'Activo') ?></span>
            </div>
            <p><?= e($module['description']) ?></p>
          </div>
          <div style="text-align: right; margin-top: 10px;">
            <select name="module_id" onchange="this.form.submit()" class="filter-select" style="min-width: auto; padding: 6px 30px 6px 10px; font-size: 12px;">
              <?php foreach($modulesList as $m): ?>
              <option value="<?= (int)$m['id'] ?>" <?= $moduleId === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <h3 class="col-title" style="margin-top: 24px;">Componentes del módulo</h3>
      <div class="comp-list">
        <?php foreach($items as $c): ?>
        <div class="comp-row">
          <div class="comp-left">
            <img src="<?= e($c['image_url'] ?: placeholder_img($c['name'], $c['category'] ?? '', 40)) ?>" alt="Comp" class="comp-mini-img">
            <span class="comp-name"><?= e($c['name']) ?></span>
          </div>
          <span class="comp-price"><?= money((float)$c['price_base']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div>
    <h3 class="col-title">Resumen de cotización</h3>
    <div class="card">
      <table class="summary-table">
        <thead>
          <tr>
            <th>Concepto</th>
            <th>Valor</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Total componentes</td>
            <td><?= money($totalBase) ?></td>
          </tr>
          <tr>
            <td>Mano de obra</td>
            <td><?= money($labor) ?></td>
          </tr>
          <tr>
            <td>Instalación</td>
            <td><?= money($installation) ?></td>
          </tr>
          <tr>
            <td>IVA (19%)</td>
            <td><?= money($iva) ?></td>
          </tr>
          <tr class="total-row">
            <td>Total</td>
            <td><?= money($totalFinal) ?></td>
          </tr>
        </tbody>
      </table>

      <div class="field" style="margin-bottom: 16px;">
        <label>Cliente</label>
        <div class="search-box" style="max-width: 100%;">
          <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input type="text" name="customer_name" placeholder="Nombre del cliente...">
        </div>
      </div>

      <div class="field">
        <label>Notas (opcional)</label>
        <textarea name="notes" placeholder="Agrega notas adicionales..." style="min-height: 100px;"></textarea>
      </div>
    </div>
  </div>

  <div>
    <div class="info-alert" style="background: var(--panel); border-color: var(--border); color: var(--muted);">
      <svg width="20" height="20" fill="none" stroke="#3b82f6" stroke-width="2" flex-shrink="0" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
      <div>Precios actualizados al <?= date('d/m/Y h:i a') ?>.</div>
    </div>

    <div class="cost-list">
      <div class="cost-item">
        <div class="cost-icon bg-blue"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg></div>
        <div class="cost-info"><div class="label">Precio base</div><div class="val"><?= money($totalBase) ?></div></div>
      </div>
      <div class="cost-item">
        <div class="cost-icon bg-green"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 9.36l-7.1 7.1a1 1 0 0 1-1.4 0l-2.8-2.8a1 1 0 0 1 0-1.4l7.1-7.1a6 6 0 0 1 9.36-7.94l-3.77 3.77z"></path></svg></div>
        <div class="cost-info"><div class="label">Costo de mano de obra</div><div class="val"><?= money($labor) ?></div></div>
      </div>
      <div class="cost-item">
        <div class="cost-icon bg-purple"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg></div>
        <div class="cost-info"><div class="label">Costo de instalación</div><div class="val"><?= money($installation) ?></div></div>
      </div>
      <div class="cost-item">
        <div class="cost-icon bg-yellow"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="cost-info"><div class="label">Precio total estimado</div><div class="val"><?= money($totalFinal) ?></div></div>
      </div>
    </div>

    <h3 class="col-title">Acciones</h3>
    <button type="submit" class="btn primary btn-block">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
      Generar cotización
    </button>
    <button type="button" class="btn outline btn-block">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
      Enviar por correo
    </button>
    <button type="button" class="btn outline btn-block">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      Imprimir cotización
    </button>
  </div>
</form>

<div class="info-alert" style="margin-top: 24px; margin-bottom: 0;">
  <svg width="20" height="20" fill="none" stroke="#3b82f6" stroke-width="2" flex-shrink="0" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
  <div>Cotización válida por 7 días. Los precios pueden variar sin previo aviso.</div>
</div>

<?php page_wrap('Cotizador', 'Cotizaciones', ob_get_clean()); exit; ?>

<?php
$pdo = db();
$editId = (int)($_GET['edit'] ?? 0); $edit = [];
if ($editId) { $st = $pdo->prepare('SELECT * FROM components WHERE id=?'); $st->execute([$editId]); $edit = $st->fetch() ?: []; }
$items = $pdo->query('SELECT * FROM components ORDER BY id DESC')->fetchAll();
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Gestión de componentes</h2><div class="muted">Lista, crea, edita y elimina componentes.</div></div><span class="pill"><?= count($items) ?> registros</span></div>
<div class="grid two">
  <div class="card" style="box-shadow:none">
    <h3><?= $edit ? 'Editar componente' : 'Crear componente' ?></h3>
    <form method="post" class="form-grid">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_component"><input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
      <div class="field"><label>Nombre</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="field"><label>Categoría</label><input name="category" required value="<?= e($edit['category'] ?? '') ?>"></div>
      <div class="field"><label>Precio base</label><input type="number" step="0.01" name="price_base" value="<?= e($edit['price_base'] ?? 0) ?>"></div>
      <div class="field"><label>Costo</label><input type="number" step="0.01" name="cost" value="<?= e($edit['cost'] ?? 0) ?>"></div>
      <div class="field"><label>Margen</label><input type="number" step="0.01" name="margin" value="<?= e($edit['margin'] ?? 0) ?>"></div>
      <div class="field"><label>Estado</label><select name="status"><option <?= (($edit['status'] ?? 'Activo')==='Activo')?'selected':'' ?>>Activo</option><option <?= (($edit['status'] ?? '')==='Inactivo')?'selected':'' ?>>Inactivo</option></select></div>
      <div class="field"><label>Mano de obra</label><input type="number" step="0.01" name="labor" value="<?= e($edit['labor'] ?? 0) ?>"></div>
      <div class="field"><label>Instalación</label><input type="number" step="0.01" name="installation" value="<?= e($edit['installation'] ?? 0) ?>"></div>
      <div class="field"><label>Otros</label><input type="number" step="0.01" name="others" value="<?= e($edit['others'] ?? 0) ?>"></div>
      <div class="field"><label>URL imagen</label><input name="image_url" value="<?= e($edit['image_url'] ?? '') ?>"></div>
      <div class="field" style="grid-column:1/-1"><button class="btn primary">Guardar</button> <a class="btn secondary" href="?page=components">Limpiar</a></div>
    </form>
  </div>
  <div class="card" style="box-shadow:none"><h3>Inventario</h3><div class="table-wrap"><table><thead><tr><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><?php foreach($items as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['category']) ?></td><td><?= money($r['price_base']) ?></td><td><?= status_badge($r['status']) ?></td><td><a class="btn outline" href="?page=components&edit=<?= (int)$r['id'] ?>">Editar</a> <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_component"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger" data-confirm="¿Eliminar este componente?">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
</div></div>
<?php page_wrap('Componentes','Gestión de componentes', ob_get_clean()); exit;

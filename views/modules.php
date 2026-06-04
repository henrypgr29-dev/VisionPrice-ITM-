<?php
$pdo = db();
$componentsList = $pdo->query('SELECT * FROM components WHERE status="Activo" ORDER BY name')->fetchAll();
$modulesList = $pdo->query('SELECT * FROM modules ORDER BY id DESC')->fetchAll();
$editId = (int)($_GET['edit'] ?? 0); $edit = []; $editItems = [];
if ($editId) { $st = $pdo->prepare('SELECT * FROM modules WHERE id=?'); $st->execute([$editId]); $edit = $st->fetch() ?: []; $st = $pdo->prepare('SELECT component_id FROM module_items WHERE module_id=?'); $st->execute([$editId]); $editItems = array_column($st->fetchAll(),'component_id'); }
ob_start(); ?>
<div class="card"><div class="section"><div><h2>Gestión de módulos</h2><div class="muted">Crea combinaciones de componentes para cotizar soluciones completas.</div></div><span class="pill"><?= count($modulesList) ?> módulos</span></div>
<div class="grid two">
  <div class="card" style="box-shadow:none">
    <h3><?= $edit ? 'Editar módulo' : 'Crear módulo' ?></h3>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_module"><input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field"><label>Nombre</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
        <div class="field"><label>Estado</label><select name="status"><option <?= (($edit['status'] ?? 'Activo')==='Activo')?'selected':'' ?>>Activo</option><option <?= (($edit['status'] ?? '')==='Borrador')?'selected':'' ?>>Borrador</option><option <?= (($edit['status'] ?? '')==='Inactivo')?'selected':'' ?>>Inactivo</option></select></div>
        <div class="field" style="grid-column:1/-1"><label>Descripción</label><textarea name="description" required><?= e($edit['description'] ?? '') ?></textarea></div>
        <div class="field" style="grid-column:1/-1"><label>Componentes incluidos</label><div class="chips"><?php foreach($componentsList as $c): ?><label class="chip"><span><input type="checkbox" name="component_ids[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'],$editItems,true)?'checked':'' ?>> <?= e($c['name']) ?></span><small><?= e($c['category']) ?></small></label><?php endforeach; ?></div></div>
      </div>
      <div class="row" style="margin-top:14px"><button class="btn primary">Guardar</button><a class="btn secondary" href="?page=modules">Limpiar</a></div>
    </form>
  </div>
  <div class="card" style="box-shadow:none"><h3>Lista de módulos</h3><div class="list"><?php foreach($modulesList as $m): ?><div class="item"><div><strong><?= e($m['name']) ?></strong><div class="muted small"><?= e($m['description']) ?></div></div><div class="row"><?= status_badge($m['status']) ?> <a class="btn outline" href="?page=modules&edit=<?= (int)$m['id'] ?>">Editar</a><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_module"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn danger" data-confirm="¿Eliminar este módulo?">Eliminar</button></form></div></div><?php endforeach; ?></div></div>
</div></div>
<?php page_wrap('Módulos','Gestión de módulos', ob_get_clean()); exit;

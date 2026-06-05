<?php
$pdo = db();

/*echo '<pre>';
echo 'METHOD: ';
print_r($_SERVER['REQUEST_METHOD']);

echo "\n\nPOST:";
print_r($_POST);
echo '</pre>';
exit;*/

$allComponents = $pdo
    ->query(
        'SELECT id,name,category
         FROM components
         ORDER BY name'
    )
    ->fetchAll();

if (
    ($_POST['action'] ?? '')
    === 'save_module'
) {

    /*echo '<pre>';
    print_r($_POST);
    echo '</pre>';
    exit;*/

    $id =
        (int)($_POST['id'] ?? 0);

    $name =
        trim($_POST['name'] ?? '');

    $description =
        trim($_POST['description'] ?? '');

    $status =
        trim($_POST['status'] ?? 'Activo');

    if ($id > 0) {

        $st = $pdo->prepare(
          'UPDATE modules
          SET
          name=?,
          description=?,
          status=?
          WHERE id=?'
        );

        $st->execute([
            $name,
            $description,
            $status,
            $id
        ]);

    } else {

        $st = $pdo->prepare(
          'INSERT INTO modules
          (
              name,
              description,
              status
          )
          VALUES
          (
              ?,?,?
          )'
      );

        $st->execute([
            $name,
            $description,
            $status
        ]);

        $id =
            $pdo->lastInsertId();
    }

    $pdo->prepare(
        'DELETE FROM module_items
         WHERE module_id=?'
    )->execute([$id]);

    foreach(
        ($_POST['components'] ?? [])
        as $componentId
    ){

        $qty =
            max(
                1,
                (int)(
                    $_POST['quantity'][$componentId]
                    ?? 1
                )
            );

        $pdo->prepare(
            'INSERT INTO module_items
            (
                module_id,
                component_id,
                quantity
            )
            VALUES
            (
                ?,?,?
            )'
        )->execute([
            $id,
            $componentId,
            $qty
        ]);
    }

    header(
        'Location: ?page=modules&view='.$id
    );

    exit;
}
// Lógica de eliminación
if (($_POST['action'] ?? '') === 'delete_module' && !empty($_POST['id'])) {
    $st = $pdo->prepare('DELETE FROM modules WHERE id=?');
    $st->execute([(int)$_POST['id']]);
    header('Location: ?page=modules');
    exit;
}

// Obtener lista de módulos
$totalModules = (int)$pdo->query(
    'SELECT COUNT(*) FROM modules'
)->fetchColumn();

$page = max(
    1,
    (int)($_GET['p'] ?? 1)
);

$perPage = 6;

$offset =
    ($page - 1) * $perPage;

$totalPages = ceil(
    $totalModules / $perPage
);

$st = $pdo->prepare(
    'SELECT *
     FROM modules
     ORDER BY id DESC
     LIMIT :limit
     OFFSET :offset'
);

$st->bindValue(
    ':limit',
    $perPage,
    PDO::PARAM_INT
);

$st->bindValue(
    ':offset',
    $offset,
    PDO::PARAM_INT
);

$st->execute();

$modulesList =
    $st->fetchAll();

// Determinar el módulo activo (seleccionado para ver detalles)
// Si no hay id en la URL (?page=modules&view=ID), seleccionamos el primero por defecto
$activeId = (int)($_GET['view'] ?? ($modulesList[0]['id'] ?? 0));
$activeModule = null;
foreach ($modulesList as $m) {
    if ($m['id'] == $activeId) {
        $activeModule = $m;
        break;
    }
}

// Obtener los componentes del módulo activo
/*echo '<pre>';
echo 'ACTIVE ID = '.$activeId;
echo '</pre>';
echo '<pre>';
print_r($activeModule);
echo '</pre>';*/
$activeComponents = [];

if ($activeModule) {

    $st = $pdo->prepare('
        SELECT
            c.*,
            COALESCE(mi.quantity,1) AS quantity
        FROM components c
        INNER JOIN module_items mi
            ON c.id = mi.component_id
        WHERE mi.module_id = ?
        ORDER BY c.name
    ');

    $st->execute([$activeId]);

    $activeComponents = $st->fetchAll(PDO::FETCH_ASSOC);

    /*echo '<pre>';
    print_r($activeComponents);
    echo '</pre>';*/
}

$modulesJson = [];

foreach ($modulesList as $module) {

    $st = $pdo->prepare("
        SELECT component_id, quantity
        FROM module_items
        WHERE module_id = ?
    ");

    $st->execute([$module['id']]);

    $components = $st->fetchAll(PDO::FETCH_ASSOC);

    $modulesJson[$module['id']] = [
        'id' => $module['id'],
        'name' => $module['name'],
        'description' => $module['description'],
        'status' => $module['status'],
        'components' => $components
    ];
}

ob_start(); ?>

<style>
  .module-layout { display: grid; grid-template-columns: 360px 1fr; gap: 20px; align-items: start; }
  
  .list-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 4px 12px rgba(15,23,42,0.02); }
  .list-header { padding: 16px 20px; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 15px; }
  .list-body { display: flex; flex-direction: column; padding: 12px; gap: 8px; max-height: 700px; overflow-y: auto; }
  
  .module-item { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; border: 1px solid transparent; text-decoration: none; color: inherit; transition: 0.2s; }
  .module-item:hover { background: #f8fafc; }
  .module-item.active { background: #eff6ff; border-color: #bfdbfe; }
  
  .item-img { width: 48px; height: 48px; object-fit: contain; background: #fff; border: 1px solid var(--border); border-radius: 4px; flex-shrink: 0; padding: 4px; }
  .item-content { flex: 1; min-width: 0; }
  .item-title { font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .item-desc { font-size: 11px; color: var(--muted); line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .item-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; flex-shrink: 0; }

  .detail-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 24px; box-shadow: 0 4px 12px rgba(15,23,42,0.02); }
  .detail-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
  .detail-title-group { display: flex; align-items: center; gap: 12px; }
  .detail-title { font-size: 20px; font-weight: 700; margin: 0; }
  .detail-actions { display: flex; gap: 10px; }

  .detail-body { display: flex; gap: 32px; margin-bottom: 32px; }
  .detail-main { flex: 1; }
  .detail-image-box { width: 220px; flex-shrink: 0; display: grid; place-items: center; }
  .detail-image-box img { max-width: 100%; height: auto; border-radius: 8px; }

  .detail-section-title { font-size: 14px; font-weight: 600; margin: 0 0 10px 0; }
  .detail-desc { font-size: 13px; color: var(--muted); line-height: 1.5; margin-bottom: 24px; }

  .detail-table { width: 100%; border-collapse: collapse; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; border-style: hidden; box-shadow: 0 0 0 1px var(--border); }
  .detail-table th, .detail-table td { padding: 10px 14px; font-size: 12px; text-align: left; border-bottom: 1px solid var(--border); }
  .detail-table th { background: #f8fafc; font-weight: 600; color: var(--muted); }
  .detail-table tr:last-child td { border-bottom: none; }

  .cost-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; padding-top: 24px; border-top: 1px solid var(--border); }
  .cost-card { display: flex; align-items: center; gap: 12px; border: 1px solid var(--border); border-radius: 8px; padding: 12px; }

  .cost-info .label { font-size: 11px; color: var(--muted); margin-bottom: 2px; }
  .cost-info .val { font-size: 16px; font-weight: 700; color: var(--text); }

  .detail-footer { margin-top: 24px; padding-top: 16px; display: flex; gap: 24px; font-size: 11px; color: var(--muted); border-top: 1px solid #f1f5f9; align-items: center; }
  .detail-footer span { display: flex; align-items: center; gap: 6px; }

  @media (max-width: 1024px) {
      .module-layout { grid-template-columns: 1fr; }
      .cost-grid { grid-template-columns: repeat(2, 1fr); }
      .detail-body { flex-direction: column-reverse; }
      .detail-image-box { width: 100%; max-width: 300px; margin: 0 auto; }
  }
</style>

<div class="page-header">
  <h2>Gestión de módulos</h2>
  <p>Administra los módulos y sus configuraciones.</p>
</div>

<div class="action-bar">
  <div class="filters-left">
    <div class="search-box">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="text" id="searchModule" placeholder="Buscar módulo...">
    </div>
    <select class="filter-select" id="statusFilter">
      <option>Todos los estados</option>
      <option>Activo</option>
      <option>Inactivo</option>
    </select>
  </div>
  <button
    type="button"
    class="btn primary"
    onclick="openModuleModal()"
>
    <svg width="16" height="16"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        style="margin-right:6px;"
        viewBox="0 0 24 24">

        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>

    </svg>

    Nuevo módulo
  </button>
</div>

<div class="module-layout">
  <div class="list-card">
    <div class="list-header">Módulos</div>
    <div class="list-body">
      <?php foreach($modulesList as $m): 
          $isActiveItem = $m['id'] == $activeId;
          $statusLower = strtolower($m['status'] ?? 'activo');
      ?>
      <a href="?page=modules&view=<?= $m['id'] ?>" class="module-item <?= $isActiveItem ? 'active' : '' ?>">
      <img
          src="<?= placeholder_img($m['name'], 'Módulos', 60) ?>"
          class="item-img"
          alt="IMG"
      >
        <div class="item-content">
          <div class="item-title"><?= e($m['name']) ?></div>
          <div class="item-desc"><?= e($m['description']) ?></div>
        </div>
        <div class="item-actions">
          <span
              class="badge-sm <?= $statusLower ?> module-status"
          >
              <?= e($m['status'] ?? 'Activo') ?>
          </span>
          <svg width="16" height="16" fill="none" stroke="#94a3b8" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    
    <div class="pagination-bar">

      <div class="pagination-info">

          <?php
          $start = $offset + 1;

          $end = min(
              $offset + count($modulesList),
              $totalModules
          );
          ?>

          Mostrando <?= $start ?>
          a <?= $end ?>
          de <?= $totalModules ?>
          módulos

      </div>

      <div class="page-numbers">

          <?php for($i = 1; $i <= $totalPages; $i++): ?>

              <a
                  href="?page=modules&p=<?= $i ?>"
                  class="page-btn <?= $i == $page ? 'active' : '' ?>"
              >
                  <?= $i ?>
              </a>

          <?php endfor; ?>

      </div>

  </div>
  </div>

  <?php if ($activeModule): 
      $statusLower = strtolower($activeModule['status'] ?? 'activo');
      
      // Simulación de costos para efectos de diseño (Ajusta con tus campos reales)
      $precioBase = 2450000; 
      $costoManoObra = 150000;
      $costoInstalacion = 100000;
      $precioTotal = $precioBase + $costoManoObra + $costoInstalacion;
  ?>
  <div class="detail-card">
    <div class="detail-header">
      <div class="detail-title-group">
        <h3 class="detail-title"><?= e($activeModule['name']) ?></h3>
        <span class="badge-sm <?= $statusLower ?>" style="padding: 4px 10px; font-size:11px;"><?= e($activeModule['status'] ?? 'Activo') ?></span>
      </div>
      <div class="detail-actions">
        <button
            type="button"
            class="btn primary"
            style="padding:8px 14px; font-size:13px;"
            onclick="editModule(<?= $activeModule['id'] ?>)"
        >
            <svg width="14" height="14"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
            Editar
        </button>
        <form method="post" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_module">
          <input type="hidden" name="id" value="<?= $activeModule['id'] ?>">
          <button type="submit" class="btn danger" data-confirm="¿Eliminar este módulo?" style="padding:8px 14px; font-size:13px;">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg> Eliminar
          </button>
        </form>
      </div>
    </div>

    <div class="detail-body">
      <div class="detail-main">
        <h4 class="detail-section-title">Descripción</h4>
        <p class="detail-desc"><?= nl2br(e($activeModule['description'])) ?></p>

        <h4 class="detail-section-title">Componentes incluidos (<?= count($activeComponents) ?>)</h4>
        <table class="detail-table">
          <thead>
            <tr>
              <th>Componente</th>
              <th>Categoría</th>
              <th style="text-align:center;">Cantidad</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($activeComponents as $comp): ?>
            <tr>
              <td style="font-weight:500;"><?= e($comp['name']) ?></td>
              <td style="color:var(--muted);"><?= e($comp['category'] ?? 'N/A') ?></td>
              <td style="text-align:center;"><?= (int)$comp['quantity'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($activeComponents)): ?>
            <tr><td colspan="3" style="text-align:center; color:var(--muted); padding:20px;">No hay componentes asignados</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      
      <div class="detail-image-box">
        <img
          src="<?= placeholder_img($activeModule['name'], 'Módulos', 250) ?>"
          alt="Módulo">
      </div>
    </div>

    <div class="cost-grid">
      <div class="cost-card">
        <div class="cost-icon bg-blue"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg></div>
        <div class="cost-info"><div class="label">Precio base</div><div class="val"><?= money($precioBase) ?></div></div>
      </div>
      <div class="cost-card">
        <div class="cost-icon bg-green"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 9.36l-7.1 7.1a1 1 0 0 1-1.4 0l-2.8-2.8a1 1 0 0 1 0-1.4l7.1-7.1a6 6 0 0 1 9.36-7.94l-3.77 3.77z"></path></svg></div>
        <div class="cost-info"><div class="label">Costo de mano de obra</div><div class="val"><?= money($costoManoObra) ?></div></div>
      </div>
      <div class="cost-card">
        <div class="cost-icon bg-purple"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg></div>
        <div class="cost-info"><div class="label">Costo de instalación</div><div class="val"><?= money($costoInstalacion) ?></div></div>
      </div>
      <div class="cost-card">
        <div class="cost-icon bg-yellow"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="cost-info"><div class="label">Precio total estimado</div><div class="val"><?= money($precioTotal) ?></div></div>
      </div>
    </div>

    <div class="detail-footer">
      <span><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg> Fecha de creación: <?= date('d/m/Y h:i a', strtotime($activeModule['created_at'] ?? 'now')) ?></span>
      <span><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg> Creado por: Administrador</span>
    </div>
  </div>
  <?php else: ?>
  <div class="detail-card" style="display:grid; place-items:center; color:var(--muted);">
    Selecciona un módulo de la lista para ver sus detalles.
  </div>
  <?php endif; ?>
</div>

<div id="moduleModal" class="modal">

    <div class="modal-content">

        <div class="modal-header">

            <h3 id="moduleModalTitle">
                Nuevo módulo
            </h3>

            <button
                type="button"
                onclick="closeModuleModal()"
            >
                ✕
            </button>

        </div>

        <form method="post">

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="action"
                value="save_module"
            >

            <input
                type="hidden"
                name="id"
                value="0"
            >

            <!-- Nombre -->
            <div class="field">

                <label>Nombre</label>

                <input
                    type="text"
                    name="name"
                    required
                >

            </div>

            <!-- Descripción -->
            <div class="field">

                <label>Descripción</label>

                <textarea
                    name="description"
                    rows="4"
                ></textarea>

            </div>

            <!-- Estado -->
            <div class="field">

                <label>Estado</label>

                <select name="status">

                    <option value="Activo">
                        Activo
                    </option>

                    <option value="Inactivo">
                        Inactivo
                    </option>

                </select>

            </div>

            <hr style="margin:20px 0">

            <!-- Componentes -->
            <div class="field">

                <h4>Componentes incluidos</h4>

                <div
                    style="
                        max-height:300px;
                        overflow:auto;
                        border:1px solid #ddd;
                        padding:12px;
                        border-radius:8px;
                    "
                >

                    <?php foreach($allComponents as $c): ?>

                        <div
                            style="
                                display:flex;
                                align-items:center;
                                gap:10px;
                                margin-bottom:8px;
                            "
                        >

                            <input
                                type="checkbox"
                                name="components[]"
                                value="<?= $c['id'] ?>"
                                class="module-component"
                            >

                            <span style="flex:1">

                                <?= e($c['name']) ?>

                                <?php if(!empty($c['category'])): ?>

                                    <small>
                                        (<?= e($c['category']) ?>)
                                    </small>

                                <?php endif; ?>

                            </span>

                            <input
                                type="number"
                                min="1"
                                value="1"
                                name="quantity[<?= $c['id'] ?>]"
                                style="width:70px"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <div style="margin-top:20px;">

                <button
                    type="submit"
                    class="btn primary"
                >
                    Guardar módulo
                </button>

            </div>

        </form>

    </div>

</div>

<script>

document
    .getElementById('searchModule')
    .addEventListener('keyup', function(){

        let filtro =
            this.value.toLowerCase();

        let modulos =
            document.querySelectorAll('.module-item');

        modulos.forEach(function(modulo){

            let texto =
                modulo.innerText.toLowerCase();

            if(texto.includes(filtro)){
                modulo.style.display = '';
            }else{
                modulo.style.display = 'none';
            }

        });

});

document
    .getElementById('statusFilter')
    .addEventListener('change', filtrarModulos);

function filtrarModulos(){

    let estado =
        document.getElementById('statusFilter').value;

    let modulos =
        document.querySelectorAll('.module-item');

    modulos.forEach(modulo => {

        let estadoModulo =
            modulo.querySelector('.module-status')
            .textContent
            .trim();

        let mostrar = true;

        if(
            estado !== 'Todos los estados'
            &&
            estadoModulo !== estado
        ){
            mostrar = false;
        }

        modulo.style.display =
            mostrar ? '' : 'none';

    });


    
}

function openModuleModal(){

    document.getElementById(
        'moduleModal'
    ).style.display = 'flex';

    document.getElementById(
        'moduleModalTitle'
    ).innerText =
        'Nuevo módulo';

    document.querySelector(
        '#moduleModal input[name="id"]'
    ).value = 0;

    document.querySelector(
        '#moduleModal input[name="name"]'
    ).value = '';

    document.querySelector(
        '#moduleModal textarea[name="description"]'
    ).value = '';

    document.querySelector(
        '#moduleModal select[name="status"]'
    ).value = 'Activo';
}

function closeModuleModal(){

    document.getElementById(
        'moduleModal'
    ).style.display = 'none';
}

const modulesData =
<?= json_encode($modulesJson) ?>;

function editModule(id){

    const module = modulesData[id];

    if(!module){
        return;
    }

    openModuleModal();

    document.querySelector(
        '#moduleModal input[name="id"]'
    ).value = module.id;

    document.querySelector(
        '#moduleModal input[name="name"]'
    ).value = module.name;

    document.querySelector(
        '#moduleModal textarea[name="description"]'
    ).value = module.description;

    document.querySelector(
        '#moduleModal select[name="status"]'
    ).value = module.status;

    document
        .querySelectorAll(
            '#moduleModal .module-component'
        )
        .forEach(cb => {

            cb.checked = false;

        });

    module.components.forEach(comp => {

        const checkbox =
            document.querySelector(
                '#moduleModal input[name="components[]"][value="' +
                comp.component_id +
                '"]'
            );

        if(checkbox){
            checkbox.checked = true;
        }

        const qty =
            document.querySelector(
                '#moduleModal input[name="quantity[' +
                comp.component_id +
                ']"]'
            );

        if(qty){
            qty.value = comp.quantity;
        }

    });

    document.getElementById(
        'moduleModalTitle'
    ).innerText =
        'Editar módulo';
}

</script>

<?php page_wrap('Módulos','Gestión de módulos', ob_get_clean()); exit; ?>
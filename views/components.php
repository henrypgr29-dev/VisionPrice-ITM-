<?php
$pdo = db();

$edit = null;

if (!empty($_GET['edit'])) {

    $st = $pdo->prepare('SELECT * FROM components WHERE id=?');
    $st->execute([(int)$_GET['edit']]);

    $edit = $st->fetch();
}

if (!empty($_GET['toggle'])) {

    $id = (int)$_GET['toggle'];

    $st = $pdo->prepare(
        "UPDATE components
         SET status =
             CASE
                 WHEN status='Activo'
                 THEN 'Inactivo'
                 ELSE 'Activo'
             END
         WHERE id=?"
    );

    $st->execute([$id]);

    header('Location: ?page=components');
    exit;
}

// Lógica de eliminación (manteniendo tu funcionalidad intacta si viene por POST)
if (($_POST['action'] ?? '') === 'delete_component' && !empty($_POST['id'])) {
    $st = $pdo->prepare('DELETE FROM components WHERE id=?');
    $st->execute([(int)$_POST['id']]);
    header('Location: ?page=components');
    exit;
}

// Obtener componentes (simulando paginación para el diseño)
$totalComponents = (int)$pdo->query(
    'SELECT COUNT(*) FROM components'
)->fetchColumn();

$page = max(1, (int)($_GET['p'] ?? 1));

$perPage = 6;

$offset = ($page - 1) * $perPage;

$totalPages = ceil($totalComponents / $perPage);

$st = $pdo->prepare(
    'SELECT *
     FROM components
     ORDER BY id DESC
     LIMIT :limit OFFSET :offset'
);

$st->bindValue(':limit', $perPage, PDO::PARAM_INT);
$st->bindValue(':offset', $offset, PDO::PARAM_INT);

$st->execute();

$items = $st->fetchAll();

ob_start(); ?>

<style>
  .comp-img { width: 44px; height: 44px; object-fit: contain; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 4px; }
  .comp-name { font-weight: 600; color: var(--text); font-size: 14px; margin-bottom: 2px; }
  .comp-cat { font-size: 12px; color: var(--muted); }
  .comp-price { font-size: 14px; color: var(--text); }
</style>

<div class="page-header">
  <h2>Gestión de componentes</h2>
  <p>Administra los componentes disponibles en el sistema.</p>
</div>

<div class="filters-bar">
  <div class="filters-left">
    <div class="search-box">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="text" id="searchComponent" placeholder="Buscar componente...">
    </div>
    <select class="filter-select" id="categoryFilter">
    <option value="">Todas las categorías</option>
    </select>

    <select class="filter-select" id="statusFilter">
        <option value="">Todos los estados</option>
        <option value="Activo">Activo</option>
        <option value="Inactivo">Inactivo</option>
    </select>
  </div>
  <button type="button" class="btn primary" onclick="openComponentModal()">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;" viewBox="0 0 24 24">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
    </svg>
    Nuevo componente
</button>
</div>

<div class="table-container">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th style="width: 70px;">Imagen</th>
          <th>Nombre</th>
          <th>Categoría</th>
          <th>Precio base</th>
          <th>Estado</th>
          <th style="width: 100px;">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($items as $r): 
            $isActive = ($r['status'] ?? 'Activo') === 'Activo';
        ?>
        <tr>
          <td>
            <img src="<?= e($r['image_url'] ?: placeholder_img($r['name'], $r['category'], 80)) ?>" class="comp-img" alt="Imagen">
          </td>
          <td>
            <div class="comp-name"><?= e($r['name']) ?></div>
            <div class="comp-cat"><?= e($r['category']) ?></div>
          </td>
          <td style="font-size:14px; color:var(--text);"><?= e($r['category']) ?></td>
          <td class="comp-price"><?= money($r['price_base'] ?? 0) ?></td>
          <td>
            <div class="status-wrapper">
              <button
                  type="button"
                  class="toggle <?= $isActive ? 'active' : '' ?>"
                  onclick="toggleComponentStatus(<?= (int)$r['id'] ?>)"
              ></button>
              <span class="badge-light <?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Activo' : 'Inactivo' ?></span>
            </div>
          </td>
          <td>
            <div class="actions">
              <button
                  type="button"
                  class="icon-btn edit"
                  title="Editar"
                  onclick='editComponent(
                  <?= (int)$r["id"] ?>,
                  <?= json_encode($r["name"]) ?>,
                  <?= json_encode($r["category"]) ?>,
                  <?= (float)$r["price_base"] ?>,
                  <?= (float)$r["cost"] ?>,
                  <?= (float)$r["margin"] ?>,
                  <?= (float)$r["labor"] ?>,
                  <?= (float)$r["installation"] ?>,
                  <?= (float)$r["others"] ?>,
                  <?= json_encode($r["status"]) ?>,
                  <?= json_encode($r["image_url"]) ?>
                  )'>

                  <svg width="18" height="18"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      viewBox="0 0 24 24">

                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>

                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>

                  </svg>

              </button>

              <form method="post" style="display:inline; margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_component">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="icon-btn delete" data-confirm="¿Eliminar este componente?" title="Eliminar">
                  <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  
  <div class="pagination-bar">

    <div class="pagination-info">

        <?php
        $start = $offset + 1;

        $end = min(
            $offset + count($items),
            $totalComponents
        );
        ?>

        Mostrando <?= $start ?>
        a <?= $end ?>
        de <?= $totalComponents ?>
        componentes

    </div>

    <div class="page-numbers">

        <?php for($i = 1; $i <= $totalPages; $i++): ?>

            <a
                href="?page=components&p=<?= $i ?>"
                class="page-btn <?= $i == $page ? 'active' : '' ?>"
            >
                <?= $i ?>
            </a>

        <?php endfor; ?>

    </div>

</div>

    <div class="page-numbers">
      <?php for($i = 1; $i <= $totalPages; $i++): ?>
          <a
              href="?page=components&p=<?= $i ?>"
              class="page-btn <?= $i == $page ? 'active' : '' ?>"
          >
              <?= $i ?>
          </a>
      <?php endfor; ?>
    </div>
  </div>
</div>

<div id="componentModal" class="modal">
    <div class="modal-content">

        <div class="modal-header">
            <h3 id="componentModalTitle">Nuevo componente</h3>
            <button type="button" onclick="closeComponentModal()">✕</button>
        </div>

        <form method="post">

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="save_component">
            <input type="hidden" name="id" value="0">
            <div class="field">
                <label>Nombre</label>
                <input type="text" name="name" required>
            </div>

            <div class="field">
                <label>Categoría</label>
                <input type="text" name="category" required>
            </div>

            <div class="field">
                <label>Precio base</label>
                <input type="number" step="0.01" name="price_base" value="0">
            </div>

            <div class="field">
                <label>Costo</label>
                <input type="number" step="0.01" name="cost" value="0">
            </div>

            <div class="field">
                <label>Margen</label>
                <input type="number" step="0.01" name="margin" value="0">
            </div>

            <div class="field">
                <label>Mano de obra</label>
                <input type="number" step="0.01" name="labor" value="0">
            </div>

            <div class="field">
                <label>Instalación</label>
                <input type="number" step="0.01" name="installation" value="0">
            </div>

            <div class="field">
                <label>Otros costos</label>
                <input type="number" step="0.01" name="others" value="0">
            </div>

            <div class="field">
                <label>Estado</label>
                <select name="status">
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>

            <div class="field">
                <label>URL Imagen</label>
                <input type="text" name="image_url">
            </div>

            <div style="margin-top:20px;">
                <button type="submit" class="btn primary">
                    Guardar componente
                </button>
            </div>

        </form>

    </div>
</div>

<script>

function openComponentModal(){

    document.getElementById('componentModal').style.display='flex';

    document.getElementById('componentModalTitle').innerText =
        'Nuevo componente';

    document.querySelector('#componentModal input[name="id"]').value = 0;

    document.querySelector('#componentModal input[name="name"]').value = '';

    document.querySelector('#componentModal input[name="category"]').value = '';

    document.querySelector('#componentModal input[name="price_base"]').value = 0;

    document.querySelector('#componentModal input[name="cost"]').value = 0;

    document.querySelector('#componentModal input[name="margin"]').value = 0;

    document.querySelector('#componentModal input[name="labor"]').value = 0;

    document.querySelector('#componentModal input[name="installation"]').value = 0;

    document.querySelector('#componentModal input[name="others"]').value = 0;

    document.querySelector('#componentModal select[name="status"]').value = 'Activo';

    document.querySelector('#componentModal input[name="image_url"]').value = '';
}

function editComponent(
    id,
    name,
    category,
    price_base,
    cost,
    margin,
    labor,
    installation,
    others,
    status,
    image_url
){

    document.getElementById('componentModal').style.display = 'flex';

    document.getElementById('componentModalTitle').innerText =
        'Editar componente';

    document.querySelector('#componentModal input[name="id"]').value = id;

    document.querySelector('#componentModal input[name="name"]').value = name;

    document.querySelector('#componentModal input[name="category"]').value = category;

    document.querySelector('#componentModal input[name="price_base"]').value = price_base;

    document.querySelector('#componentModal input[name="cost"]').value = cost;

    document.querySelector('#componentModal input[name="margin"]').value = margin;

    document.querySelector('#componentModal input[name="labor"]').value = labor;

    document.querySelector('#componentModal input[name="installation"]').value = installation;

    document.querySelector('#componentModal input[name="others"]').value = others;

    document.querySelector('#componentModal select[name="status"]').value = status;

    document.querySelector('#componentModal input[name="image_url"]').value = image_url;
}

function closeComponentModal(){
    document.getElementById('componentModal').style.display='none';
}

function toggleComponentStatus(id){

    if(!confirm('¿Cambiar estado del componente?')){
        return;
    }

    window.location =
        '?page=components&toggle=' + id;
}

window.onclick = function(event){

    const modal = document.getElementById('componentModal');

    if(event.target === modal){
        closeComponentModal();
    }

}

document.getElementById('searchComponent').addEventListener('keyup', function(){

    let filtro = this.value.toLowerCase();

    let filas = document.querySelectorAll('tbody tr');

    filas.forEach(function(fila){

        let texto = fila.innerText.toLowerCase();

        if(texto.includes(filtro)){
            fila.style.display = '';
        }else{
            fila.style.display = 'none';
        }

    });

});

const categorias = new Set();

document.querySelectorAll('.comp-cat').forEach(el => {
    categorias.add(el.textContent.trim());
});

const categoryFilter = document.getElementById('categoryFilter');

categorias.forEach(cat => {

    const option = document.createElement('option');

    option.value = cat;
    option.textContent = cat;

    categoryFilter.appendChild(option);

});

function filtrarComponentes(){

    const categoria =
        document.getElementById('categoryFilter').value;

    const estado =
        document.getElementById('statusFilter').value;

    const filas =
        document.querySelectorAll('tbody tr');

    filas.forEach(fila => {

        const categoriaFila =
            fila.querySelector('.comp-cat').textContent.trim();

        const estadoFila =
            fila.querySelector('.badge-light').textContent.trim();

        let mostrar = true;

        if(categoria && categoriaFila !== categoria){
            mostrar = false;
        }

        if(estado && estadoFila !== estado){
            mostrar = false;
        }

        fila.style.display = mostrar ? '' : 'none';

    });

}

document
    .getElementById('categoryFilter')
    .addEventListener('change', filtrarComponentes);

document
    .getElementById('statusFilter')
    .addEventListener('change', filtrarComponentes);

</script>

<?php 
// Asegúrate de que tu page_wrap renderice el ob_get_clean() correctamente.
// Ya no pasamos un título redundante si la función lo permite, o ajustamos según tu layout.
page_wrap('Componentes', '', ob_get_clean()); 
exit; 
?>
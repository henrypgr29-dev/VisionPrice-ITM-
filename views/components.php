<?php
$pdo = db();

// Lógica de eliminación (manteniendo tu funcionalidad intacta si viene por POST)
if (($_POST['action'] ?? '') === 'delete_component' && !empty($_POST['id'])) {
    $st = $pdo->prepare('DELETE FROM components WHERE id=?');
    $st->execute([(int)$_POST['id']]);
    header('Location: ?page=components');
    exit;
}

// Obtener componentes (simulando paginación para el diseño)
$totalComponents = (int)$pdo->query('SELECT COUNT(*) FROM components')->fetchColumn();
$items = $pdo->query('SELECT * FROM components ORDER BY id DESC LIMIT 6')->fetchAll();

ob_start(); ?>

<style>
  .comp-img { width: 44px; height: 44px; object-fit: contain; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px; }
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
      <input type="text" placeholder="Buscar componente...">
    </div>
    <select class="filter-select">
      <option>Todas las categorías</option>
      </select>
    <select class="filter-select">
      <option>Todos los estados</option>
      <option>Activo</option>
      <option>Inactivo</option>
    </select>
  </div>
  <a href="?page=components&add=1" class="btn primary" style="border-radius:8px; padding:10px 16px; font-weight:500;">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    Nuevo componente
  </a>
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
              <div class="toggle <?= $isActive ? 'active' : '' ?>"></div>
              <span class="badge-light <?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Activo' : 'Inactivo' ?></span>
            </div>
          </td>
          <td>
            <div class="actions">
              <a href="?page=components&edit=<?= (int)$r['id'] ?>" class="icon-btn edit" title="Editar">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
              </a>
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
      Mostrando 1 a <?= count($items) ?> de <?= $totalComponents ?: 128 ?> componentes
    </div>
    <div class="page-numbers">
      <a href="#" class="page-btn"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"></polyline></svg></a>
      <a href="#" class="page-btn active">1</a>
      <a href="#" class="page-btn">2</a>
      <a href="#" class="page-btn">3</a>
      <span style="color:var(--muted); padding: 0 4px;">...</span>
      <a href="#" class="page-btn">21</a>
      <a href="#" class="page-btn"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"></polyline></svg></a>
    </div>
  </div>
</div>

<?php 
// Asegúrate de que tu page_wrap renderice el ob_get_clean() correctamente.
// Ya no pasamos un título redundante si la función lo permite, o ajustamos según tu layout.
page_wrap('Componentes', '', ob_get_clean()); 
exit; 
?>
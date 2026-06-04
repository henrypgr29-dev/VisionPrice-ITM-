<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
$config = require __DIR__ . '/config.php';

function cfg($k) { global $config; return $config[$k] ?? null; }
function base_url($path='') { return rtrim(cfg('base_url'),'/') . '/' . ltrim($path,'/'); }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '$' . number_format((float)$n,0,',','.'); }
function flash_set($t,$m) { $_SESSION['flash'] = ['type'=>$t,'msg'=>$m]; }
function flash() { if (!empty($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; } return null; }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function csrf_verify() { if ($_SERVER['REQUEST_METHOD']==='POST' && (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? ''))) die('CSRF inválido'); }
function is_login() { return !empty($_SESSION['user']); }
function require_login() { if (!is_login()) { header('Location: '.base_url('index.php?page=login')); exit; } }
function role_ok($roles) { require_login(); if (!in_array($_SESSION['user']['role'], $roles, true)) { http_response_code(403); die('No autorizado'); } }
function status_badge($s) {
  $class = ['Activo'=>'active','Inactivo'=>'inactive','Borrador'=>'pending','Enviada'=>'done','Aprobada'=>'active','Rechazada'=>'inactive'][$s] ?? 'pending';
  return '<span class="status '.$class.'">'.e($s).'</span>';
}
function db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $dsn = 'mysql:host=' . cfg('db_host') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
  $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $pdo->exec('SET NAMES utf8mb4');
  return $pdo;
}
function send_mail_local($to,$subject,$message) {
  if (cfg('mail_mode') === 'php_mail') return @mail($to,$subject,$message,"From: ".cfg('mail_from_name')." <".cfg('mail_from').">\r\nContent-Type: text/plain; charset=UTF-8\r\n");
  $dir = __DIR__ . '/storage'; if (!is_dir($dir)) @mkdir($dir,0777,true);
  file_put_contents($dir.'/mail.log', "----\nTO: $to\nSUBJECT: $subject\n\n$message\n", FILE_APPEND);
  return true;
}
function redirect($p) { header('Location: '.base_url($p)); exit; }

$pdo = db();
csrf_verify();

$action = $_POST['action'] ?? '';
if ($action === 'login') {
  $st = $pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1'); $st->execute([trim($_POST['email'] ?? '')]); $u = $st->fetch();
  if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
    $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
    $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
    flash_set('success','Bienvenido, '.$u['name'].'.'); redirect('index.php?page=dashboard');
  }
  flash_set('error','Correo o contraseña incorrectos.'); redirect('index.php?page=login');
}
if ($action === 'register') {
  $name=trim($_POST['name'] ?? ''); $email=trim($_POST['email'] ?? ''); $p=$_POST['password'] ?? ''; $c=$_POST['confirm'] ?? '';
  if ($p!==$c) { flash_set('error','Las contraseñas no coinciden.'); redirect('index.php?page=register'); }
  if (strlen($p) < 8) { flash_set('error','La contraseña debe tener al menos 8 caracteres.'); redirect('index.php?page=register'); }
  $st=$pdo->prepare('SELECT id FROM users WHERE email=?'); $st->execute([$email]);
  if ($st->fetch()) { flash_set('error','Ya existe una cuenta con ese correo.'); redirect('index.php?page=register'); }
  $pdo->prepare('INSERT INTO users(name,email,password,role,status,created_at) VALUES (?,?,?,?,?,NOW())')
      ->execute([$name,$email,password_hash($p,PASSWORD_DEFAULT),'Vendedor','Activo']);
  flash_set('success','Cuenta creada correctamente.'); redirect('index.php?page=login');
}
if ($action === 'forgot') {
  $email=trim($_POST['email'] ?? '');
  $st=$pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1'); $st->execute([$email]); $u=$st->fetch();
  if ($u) {
    $token=bin2hex(random_bytes(24)); $hash=hash('sha256',$token); $expires=date('Y-m-d H:i:s', time()+3600);
    $pdo->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at,created_at) VALUES (?,?,?,NOW())')->execute([$u['id'],$hash,$expires]);
    $link=base_url('index.php?page=reset&token='.urlencode($token));
    send_mail_local($u['email'],'Recuperación de contraseña - '.cfg('app_name'), "Hola {$u['name']},\n\nAbre este enlace antes de 1 hora:\n$link");
    flash_set('success','Se envió un enlace de recuperación.');
  } else {
    flash_set('info','Si el correo existe, recibirás un enlace.');
  }
  redirect('index.php?page=forgot');
}
if ($action === 'reset') {
  $token=$_POST['token'] ?? '';
  $hash=hash('sha256',$token);
  $st=$pdo->prepare('SELECT pr.* FROM password_resets pr WHERE pr.token_hash=? AND pr.used_at IS NULL AND pr.expires_at > NOW() ORDER BY pr.id DESC LIMIT 1');
  $st->execute([$hash]); $r=$st->fetch();
  if (!$r) { flash_set('error','Token inválido o expirado.'); redirect('index.php?page=forgot'); }
  if (($_POST['password'] ?? '') !== ($_POST['confirm'] ?? '')) { flash_set('error','Las contraseñas no coinciden.'); redirect('index.php?page=reset&token='.urlencode($token)); }
  $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['password'],PASSWORD_DEFAULT), $r['user_id']]);
  $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=?')->execute([$r['id']]);
  flash_set('success','Contraseña actualizada.'); redirect('index.php?page=login');
}
if ($action === 'logout') { session_destroy(); session_start(); flash_set('success','Sesión cerrada.'); redirect('index.php?page=login'); }

if ($action === 'save_component') {
  require_login();
  $id=(int)($_POST['id'] ?? 0);
  $data=[trim($_POST['name'] ?? ''), trim($_POST['category'] ?? ''), (float)($_POST['price_base'] ?? 0), (float)($_POST['cost'] ?? 0), (float)($_POST['margin'] ?? 0), (float)($_POST['labor'] ?? 0), (float)($_POST['installation'] ?? 0), (float)($_POST['others'] ?? 0), trim($_POST['status'] ?? 'Activo'), trim($_POST['image_url'] ?? '')];
  if ($id) {
    $pdo->prepare('UPDATE components SET name=?,category=?,price_base=?,cost=?,margin=?,labor=?,installation=?,others=?,status=?,image_url=? WHERE id=?')->execute([...$data,$id]);
    flash_set('success','Componente actualizado.');
  } else {
    $pdo->prepare('INSERT INTO components(name,category,price_base,cost,margin,labor,installation,others,status,image_url,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())')->execute($data);
    flash_set('success','Componente creado.');
  }
  redirect('index.php?page=components');
}
if ($action === 'delete_component') {
  require_login(); $pdo->prepare('DELETE FROM components WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]); flash_set('success','Componente eliminado.'); redirect('index.php?page=components');
}
if ($action === 'save_module') {
  require_login();
  $id=(int)($_POST['id'] ?? 0); $name=trim($_POST['name'] ?? ''); $desc=trim($_POST['description'] ?? ''); $status=trim($_POST['status'] ?? 'Activo'); $items=$_POST['component_ids'] ?? [];
  if ($id) {
    $pdo->prepare('UPDATE modules SET name=?,description=?,status=? WHERE id=?')->execute([$name,$desc,$status,$id]);
    $pdo->prepare('DELETE FROM module_items WHERE module_id=?')->execute([$id]);
    $mid=$id;
    flash_set('success','Módulo actualizado.');
  } else {
    $pdo->prepare('INSERT INTO modules(name,description,status,created_at) VALUES (?,?,?,NOW())')->execute([$name,$desc,$status]);
    $mid=(int)$pdo->lastInsertId(); flash_set('success','Módulo creado.');
  }
  $ins=$pdo->prepare('INSERT INTO module_items(module_id,component_id,quantity) VALUES (?,?,1)');
  foreach($items as $cid) $ins->execute([$mid,(int)$cid]);
  redirect('index.php?page=modules');
}
if ($action === 'delete_module') {
  require_login(); $id=(int)($_POST['id'] ?? 0); $pdo->prepare('DELETE FROM module_items WHERE module_id=?')->execute([$id]); $pdo->prepare('DELETE FROM modules WHERE id=?')->execute([$id]); flash_set('success','Módulo eliminado.'); redirect('index.php?page=modules');
}
if ($action === 'save_price') {
  require_login(); $pdo->prepare('UPDATE components SET price_base=?, margin=?, labor=?, installation=?, others=? WHERE id=?')->execute([(float)$_POST['price_base'],(float)$_POST['margin'],(float)$_POST['labor'],(float)$_POST['installation'],(float)$_POST['others'],(int)$_POST['id']]); flash_set('success','Precios actualizados.'); redirect('index.php?page=pricing');
}
if ($action === 'save_quote') {
  require_login();
  $moduleId=(int)($_POST['module_id'] ?? 0); $customer=trim($_POST['customer_name'] ?? ''); $email=trim($_POST['customer_email'] ?? ''); $notes=trim($_POST['notes'] ?? ''); $status=trim($_POST['status'] ?? 'Borrador');
  $st=$pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?'); $st->execute([$moduleId]); $items=$st->fetchAll();
  $total=0; foreach($items as $c) $total += ((float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others']);
  $code='COT-'.str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM quotes')->fetchColumn()),4,'0',STR_PAD_LEFT);
  $pdo->prepare('INSERT INTO quotes(quote_code,module_id,customer_name,customer_email,notes,status,total,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())')
      ->execute([$code,$moduleId,$customer,$email,$notes,$status,$total,$_SESSION['user']['id']]);
  $qid=(int)$pdo->lastInsertId();
  $ins=$pdo->prepare('INSERT INTO quote_items(quote_id,component_id,quantity,unit_price,subtotal) VALUES (?,?,?,?,?)');
  foreach($items as $c) { $unit=((float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others']); $ins->execute([$qid,$c['id'],1,$unit,$unit]); }
  flash_set('success','Cotización guardada.'); redirect('index.php?page=quotes&module_id='.$moduleId);
}
if ($action === 'save_user') {
  role_ok(['Administrador']);
  $id=(int)($_POST['id'] ?? 0); $name=trim($_POST['name'] ?? ''); $email=trim($_POST['email'] ?? ''); $role=trim($_POST['role'] ?? 'Vendedor'); $status=trim($_POST['status'] ?? 'Activo');
  if ($id) {
    $pdo->prepare('UPDATE users SET name=?,email=?,role=?,status=? WHERE id=?')->execute([$name,$email,$role,$status,$id]); flash_set('success','Usuario actualizado.');
  } else {
    $password=password_hash($_POST['password'] ?? 'Password123', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users(name,email,password,role,status,created_at) VALUES (?,?,?,?,?,NOW())')->execute([$name,$email,$password,$role,$status]); flash_set('success','Usuario creado.');
  }
  redirect('index.php?page=users');
}
if ($action === 'delete_user') {
  role_ok(['Administrador']);
  $id=(int)($_POST['id'] ?? 0); if ($id === (int)$_SESSION['user']['id']) { flash_set('error','No puedes eliminar tu propio usuario.'); redirect('index.php?page=users'); }
  $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); flash_set('success','Usuario eliminado.'); redirect('index.php?page=users');
}
if ($action === 'save_setting') {
  require_login();
  $pdo->prepare('INSERT INTO settings(setting_name,setting_value,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), updated_at=NOW()')
      ->execute([trim($_POST['setting_name'] ?? ''), trim($_POST['setting_value'] ?? '')]);
  flash_set('success','Configuración guardada.'); redirect('index.php?page=settings');
}

$page=$_GET['page'] ?? (is_login() ? 'dashboard' : 'login');
if (!is_login() && !in_array($page, ['login','register','forgot','reset'], true)) redirect('index.php?page=login');
if (is_login() && in_array($page, ['login','register','forgot','reset'], true)) $page='dashboard';

function header_html($title, $subtitle='') {
  $flash = flash(); $u = $_SESSION['user'] ?? null; $page = $_GET['page'] ?? '';
  echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | '.e(cfg('app_name')).'</title><link rel="stylesheet" href="'.e(base_url('style.css')).'"></head><body>';
  if ($u) {
    echo '<div class="layout"><aside class="sidebar">';
    echo '<div class="brand"><div class="logo">VP</div><div><h1>VISION PRICE</h1><p>Sistema de visualización de componentes y precios</p></div></div>';
    echo '<nav class="nav">';
    $links = ['dashboard'=>'Inicio','components'=>'Componentes','modules'=>'Módulos','pricing'=>'Precios','quotes'=>'Cotizaciones','visualizer'=>'Vista gráfica','users'=>'Usuarios','reports'=>'Reportes','settings'=>'Configuración'];
    foreach ($links as $k=>$label) {
      $cls = ($page === $k) ? 'active' : '';
      echo '<a class="'.$cls.'" href="'.e(base_url('index.php?page='.$k)).'">'.$label.'</a>';
    }
    echo '</nav><div class="footer"><form method="post" action="'.e(base_url('index.php?page='.$page)).'">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="btn outline" style="width:100%">Cerrar sesión</button></form></div></aside><main class="main">';
    echo '<div class="topbar"><div><div class="small muted">Panel de administración</div><strong>'.e($subtitle ?: $title).'</strong></div><div class="row"><span class="pill">'.e($u['role']).'</span><span class="pill">'.e($u['name']).'</span></div></div>';
  }
  if ($flash) echo '<div class="flash '.e($flash['type']).'">'.e($flash['msg']).'</div>';
}
function footer_html($logged=true) { echo $logged ? '</main></div>' : ''; echo '<script src="'.e(base_url('app.js')).'"></script></body></html>'; }

if ($page === 'login') {
  header_html('Login');
  echo '<div class="login"><section class="login-left"><div class="content"><div class="logo">VP</div><h1>VISION PRICE</h1><p>Sistema de visualización de componentes y precios para administración, cotización y seguimiento de módulos.</p><div class="row" style="margin-top:18px"><span class="pill">PHP</span><span class="pill">MySQL</span><span class="pill">HTML/CSS</span></div></div></section><section class="login-right"><div class="auth"><h2>Iniciar sesión</h2><p>Ingresa tus credenciales para acceder al sistema.</p><form method="post"><input type="hidden" name="action" value="login">'.csrf_field().'<div class="field"><label>Correo electrónico</label><input type="email" name="email" required></div><div class="field"><label>Contraseña</label><input type="password" name="password" required></div><div class="row" style="justify-content:space-between;margin:8px 0 16px"><label class="small"><input type="checkbox"> Recordarme</label><a href="'.e(base_url('index.php?page=forgot')).'">¿Olvidaste tu contraseña?</a></div><button class="btn primary" style="width:100%">Iniciar sesión</button></form><div class="row" style="margin-top:12px"><a class="btn secondary" href="'.e(base_url('index.php?page=register')).'">Crear cuenta</a></div></div></section></div>';
  footer_html(false); exit;
}
if ($page === 'register') {
  header_html('Registro');
  echo '<div class="login"><section class="login-left"><div class="content"><div class="logo">VP</div><h1>Crear cuenta</h1><p>Registro para vendedores, soporte o usuarios autorizados del sistema.</p></div></section><section class="login-right"><div class="auth"><h2>Registro</h2><p>Crea una nueva cuenta para acceder al sistema.</p><form method="post"><input type="hidden" name="action" value="register">'.csrf_field().'<div class="field"><label>Nombre completo</label><input type="text" name="name" required></div><div class="field"><label>Correo electrónico</label><input type="email" name="email" required></div><div class="field"><label>Contraseña</label><input type="password" name="password" required></div><div class="field"><label>Confirmar contraseña</label><input type="password" name="confirm" required></div><button class="btn primary" style="width:100%">Crear cuenta</button></form><div class="row" style="margin-top:12px"><a class="btn outline" href="'.e(base_url('index.php?page=login')).'">Volver al login</a></div></div></section></div>';
  footer_html(false); exit;
}
if ($page === 'forgot') {
  header_html('Recuperar contraseña');
  echo '<div class="login"><section class="login-left"><div class="content"><div class="logo">VP</div><h1>Recuperar contraseña</h1><p>El enlace se envía por correo electrónico. En modo local se guarda en <code>storage/mail.log</code>.</p></div></section><section class="login-right"><div class="auth"><h2>¿Olvidaste tu contraseña?</h2><p>Escribe el correo de tu cuenta para recibir el enlace.</p><form method="post"><input type="hidden" name="action" value="forgot">'.csrf_field().'<div class="field"><label>Correo electrónico</label><input type="email" name="email" required></div><button class="btn primary" style="width:100%">Enviar enlace</button></form><div class="row" style="margin-top:12px"><a class="btn outline" href="'.e(base_url('index.php?page=login')).'">Volver al login</a></div></div></section></div>';
  footer_html(false); exit;
}
if ($page === 'reset') {
  $token = $_GET['token'] ?? '';
  header_html('Restablecer contraseña');
  echo '<div class="login"><section class="login-left"><div class="content"><div class="logo">VP</div><h1>Nueva contraseña</h1><p>Define una contraseña segura para volver a ingresar al sistema.</p></div></section><section class="login-right"><div class="auth"><h2>Restablecer contraseña</h2><form method="post"><input type="hidden" name="action" value="reset"><input type="hidden" name="token" value="'.e($token).'">'.csrf_field().'<div class="field"><label>Nueva contraseña</label><input type="password" name="password" required></div><div class="field"><label>Confirmar contraseña</label><input type="password" name="confirm" required></div><button class="btn primary" style="width:100%">Actualizar contraseña</button></form></div></section></div>';
  footer_html(false); exit;
}

require_login();

function page_wrap($title, $subtitle, $content) {
  header_html($title, $subtitle);
  echo $content;
  footer_html(true);
}

if ($page === 'dashboard') {
  $modules=(int)$GLOBALS['pdo']->query('SELECT COUNT(*) FROM modules')->fetchColumn();
  $components=(int)$GLOBALS['pdo']->query('SELECT COUNT(*) FROM components')->fetchColumn();
  $quotes=(int)$GLOBALS['pdo']->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
  $sales=(float)$GLOBALS['pdo']->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn();
  $recent=$GLOBALS['pdo']->query('SELECT q.*, m.name AS module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 5')->fetchAll();
  ob_start(); ?>
  <div class="grid cards">
    <div class="card"><div class="kpi"><div><div class="muted">Módulos totales</div><div class="value"><?= $modules ?></div></div><div class="badge">◫</div></div></div>
    <div class="card"><div class="kpi"><div><div class="muted">Componentes totales</div><div class="value"><?= $components ?></div></div><div class="badge">▣</div></div></div>
    <div class="card"><div class="kpi"><div><div class="muted">Cotizaciones</div><div class="value"><?= $quotes ?></div></div><div class="badge">✎</div></div></div>
    <div class="card"><div class="kpi"><div><div class="muted">Ventas aprobadas</div><div class="value"><?= money($sales) ?></div></div><div class="badge">$</div></div></div>
  </div>
  <div class="grid two" style="margin-top:16px">
    <div class="card"><div class="section"><h3>Cotizaciones recientes</h3><a class="pill" href="?page=quotes">Ver todas</a></div><div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Módulo</th><th>Total</th><th>Estado</th></tr></thead><tbody>
    <?php foreach($recent as $r): ?><tr><td><?= e($r['quote_code']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['module_name'] ?? '-') ?></td><td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="card"><div class="section"><h3>Accesos rápidos</h3></div><div class="list"><a class="item" href="?page=components"><span>Nuevo componente</span><span>+</span></a><a class="item" href="?page=modules"><span>Nuevo módulo</span><span>+</span></a><a class="item" href="?page=quotes"><span>Nueva cotización</span><span>+</span></a></div><div class="section" style="margin-top:16px"><h3>Correo</h3></div><div class="muted small">Modo: <strong><?= e(cfg('mail_mode')) ?></strong>. Revisa <code>storage/mail.log</code> en local.</div></div>
  </div>
  <?php page_wrap('Dashboard','Resumen general', ob_get_clean()); exit;
}
if ($page === 'components') {
  $editId=(int)($_GET['edit'] ?? 0); $edit=[]; if($editId){$st=$pdo->prepare('SELECT * FROM components WHERE id=?'); $st->execute([$editId]); $edit=$st->fetch() ?: [];}
  $items=$pdo->query('SELECT * FROM components ORDER BY id DESC')->fetchAll();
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
}
if ($page === 'modules') {
  $componentsList=$pdo->query('SELECT * FROM components WHERE status="Activo" ORDER BY name')->fetchAll();
  $modulesList=$pdo->query('SELECT * FROM modules ORDER BY id DESC')->fetchAll();
  $editId=(int)($_GET['edit'] ?? 0); $edit=[]; $editItems=[];
  if($editId){$st=$pdo->prepare('SELECT * FROM modules WHERE id=?');$st->execute([$editId]);$edit=$st->fetch() ?: []; $st=$pdo->prepare('SELECT component_id FROM module_items WHERE module_id=?');$st->execute([$editId]);$editItems=array_column($st->fetchAll(),'component_id');}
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
}
if ($page === 'pricing') {
  $rows=$pdo->query('SELECT * FROM components ORDER BY id DESC')->fetchAll();
  $sum=0; foreach($rows as $r) $sum += (float)$r['price_base'] + (float)$r['labor'] + (float)$r['installation'] + (float)$r['others'];
  ob_start(); ?>
  <div class="card"><div class="section"><div><h2>Gestión de precios</h2><div class="muted">Administra los costos y precios de componentes.</div></div><span class="pill">Total <?= money($sum) ?></span></div>
    <div class="grid two">
      <div class="card" style="box-shadow:none"><h3>Lista de componentes</h3><div class="table-wrap"><table><thead><tr><th>Componente</th><th>Precio</th><th>Margen</th><th>Mano de obra</th><th>Instalación</th><th>Otros</th><th>Guardar</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= money($r['price_base']) ?></td><td><?= money($r['margin']) ?></td><td><?= money($r['labor']) ?></td><td><?= money($r['installation']) ?></td><td><?= money($r['others']) ?></td><td><form method="post" class="row" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="action" value="save_price"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input style="width:100px" name="price_base" type="number" step="0.01" value="<?= e($r['price_base']) ?>"><input style="width:90px" name="margin" type="number" step="0.01" value="<?= e($r['margin']) ?>"><input style="width:90px" name="labor" type="number" step="0.01" value="<?= e($r['labor']) ?>"><input style="width:90px" name="installation" type="number" step="0.01" value="<?= e($r['installation']) ?>"><input style="width:90px" name="others" type="number" step="0.01" value="<?= e($r['others']) ?>"><button class="btn outline">Guardar</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
      <div class="card" style="box-shadow:none"><h3>Resumen de costos</h3><div class="list"><div class="item"><span>Precio total general</span><strong><?= money($sum) ?></strong></div><div class="item"><span>Mano de obra</span><strong><?= money((float)$pdo->query('SELECT COALESCE(SUM(labor),0) FROM components')->fetchColumn()) ?></strong></div><div class="item"><span>Instalación</span><strong><?= money((float)$pdo->query('SELECT COALESCE(SUM(installation),0) FROM components')->fetchColumn()) ?></strong></div><div class="item"><span>Otros costos</span><strong><?= money((float)$pdo->query('SELECT COALESCE(SUM(others),0) FROM components')->fetchColumn()) ?></strong></div></div></div>
    </div></div>
  <?php page_wrap('Precios','Gestión de precios', ob_get_clean()); exit;
}
if ($page === 'quotes') {
  $modulesList=$pdo->query('SELECT * FROM modules WHERE status<>"Inactivo" ORDER BY name')->fetchAll();
  $moduleId=(int)($_GET['module_id'] ?? ($modulesList[0]['id'] ?? 0));
  $st=$pdo->prepare('SELECT * FROM modules WHERE id=?'); $st->execute([$moduleId]); $module=$st->fetch() ?: null;
  $st=$pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?'); $st->execute([$moduleId]); $items=$st->fetchAll();
  $total=0; foreach($items as $c) $total += (float)$c['price_base'] + (float)$c['labor'] + (float)$c['installation'] + (float)$c['others'];
  $quotesList=$pdo->query('SELECT q.*, m.name AS module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 10')->fetchAll();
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
}
if ($page === 'visualizer') {
  $module=$pdo->query('SELECT * FROM modules WHERE status<>"Inactivo" ORDER BY id DESC LIMIT 1')->fetch();
  $st=$module ? $pdo->prepare('SELECT c.* FROM module_items mi JOIN components c ON c.id=mi.component_id WHERE mi.module_id=?') : null;
  $items=[]; if($module){$st->execute([$module['id']]); $items=$st->fetchAll();}
  $total=0; foreach($items as $c) $total += (float)$c['price_base'];
  ob_start(); ?>
  <div class="card"><div class="section"><div><h2>Vista gráfica del producto</h2><div class="muted">Simulación visual tipo 3D del módulo seleccionado.</div></div><a class="btn primary" href="?page=quotes&module_id=<?= (int)($module['id'] ?? 0) ?>">Continuar a cotización</a></div>
    <div class="grid two">
      <div class="pc"><div class="tower"><div class="fans"><div class="fan"></div><div class="fan"></div><div class="fan"></div></div><div class="glass"></div><div class="lights"></div></div></div>
      <div class="card" style="box-shadow:none"><h3><?= e($module['name'] ?? 'Sin módulo') ?></h3><p class="muted"><?= e($module['description'] ?? 'No hay módulos activos.') ?></p><div class="chips"><?php foreach($items as $c): ?><div class="chip"><span><?= e($c['name']) ?></span><small><?= e($c['category']) ?></small></div><?php endforeach; ?></div><div style="height:1px;background:#eef2f7;margin:16px 0"></div><div class="card" style="background:linear-gradient(135deg,#eff6ff,#f5f3ff)"><strong>Precio total estimado:</strong> <?= money($total) ?><div class="small muted" style="margin-top:6px">Para una vista 3D real puedes integrar Three.js y un modelo GLB/GLTF.</div></div></div>
    </div>
  </div>
  <?php page_wrap('Vista gráfica','Visualización', ob_get_clean()); exit;
}
if ($page === 'users') {
  role_ok(['Administrador']);
  $editId=(int)($_GET['edit'] ?? 0); $edit=[]; if($editId){$st=$pdo->prepare('SELECT * FROM users WHERE id=?');$st->execute([$editId]);$edit=$st->fetch() ?: [];}
  $users=$pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();
  ob_start(); ?>
  <div class="card"><div class="section"><div><h2>Gestión de usuarios</h2><div class="muted">Administra los usuarios del sistema y sus permisos.</div></div><span class="pill"><?= count($users) ?> usuarios</span></div>
    <div class="grid two">
      <div class="card" style="box-shadow:none"><h3><?= $edit ? 'Editar usuario' : 'Crear usuario' ?></h3><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save_user"><input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>"><div class="field"><label>Nombre</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div><div class="field"><label>Correo</label><input type="email" name="email" required value="<?= e($edit['email'] ?? '') ?>"></div><div class="field"><label>Rol</label><select name="role"><option <?= (($edit['role'] ?? 'Vendedor')==='Administrador')?'selected':'' ?>>Administrador</option><option <?= (($edit['role'] ?? 'Vendedor')==='Vendedor')?'selected':'' ?>>Vendedor</option><option <?= (($edit['role'] ?? 'Vendedor')==='Consultor')?'selected':'' ?>>Consultor</option><option <?= (($edit['role'] ?? 'Vendedor')==='Soporte')?'selected':'' ?>>Soporte</option></select></div><div class="field"><label>Estado</label><select name="status"><option <?= (($edit['status'] ?? 'Activo')==='Activo')?'selected':'' ?>>Activo</option><option <?= (($edit['status'] ?? '')==='Inactivo')?'selected':'' ?>>Inactivo</option></select></div><div class="field" style="grid-column:1/-1"><label>Contraseña temporal</label><input type="text" name="password" placeholder="Solo para nuevo usuario"></div><div class="field" style="grid-column:1/-1"><button class="btn primary">Guardar</button></div></form></div>
      <div class="card" style="box-shadow:none"><h3>Listado de usuarios</h3><div class="table-wrap"><table><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><?php foreach($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><span class="pill"><?= e($u['role']) ?></span></td><td><?= status_badge($u['status']) ?></td><td><a class="btn outline" href="?page=users&edit=<?= (int)$u['id'] ?>">Editar</a> <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn danger" data-confirm="¿Eliminar este usuario?">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
    </div></div>
  <?php page_wrap('Usuarios','Gestión de usuarios', ob_get_clean()); exit;
}
if ($page === 'reports') {
  $quotes=(int)$pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn(); $sales=(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn(); $avg=(float)$pdo->query('SELECT COALESCE(AVG(total),0) FROM quotes')->fetchColumn(); $mods=$pdo->query('SELECT m.name, COUNT(*) total FROM quotes q LEFT JOIN modules m ON m.id=q.module_id GROUP BY q.module_id ORDER BY total DESC LIMIT 5')->fetchAll(); $status=$pdo->query('SELECT status, COUNT(*) total FROM quotes GROUP BY status')->fetchAll(); $latest=$pdo->query('SELECT q.quote_code,q.customer_name,q.total,q.status,q.created_at,m.name module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 8')->fetchAll();
  ob_start(); ?>
  <div class="card"><div class="section"><div><h2>Reportes</h2><div class="muted">Consulta y analiza la información del sistema.</div></div><button class="btn outline">Exportar</button></div>
    <div class="grid cards"><div class="card"><div class="muted">Cotizaciones generadas</div><div class="value"><?= $quotes ?></div></div><div class="card"><div class="muted">Ventas confirmadas</div><div class="value"><?= money($sales) ?></div></div><div class="card"><div class="muted">Ticket promedio</div><div class="value"><?= money($avg) ?></div></div><div class="card"><div class="muted">Módulos más cotizados</div><div class="value"><?= count($mods) ?></div></div></div>
    <div class="grid two" style="margin-top:16px"><div class="card" style="box-shadow:none"><h3>Cotizaciones por estado</h3><div class="list"><?php foreach($status as $s): ?><div class="item"><span><?= e($s['status']) ?></span><strong><?= (int)$s['total'] ?></strong></div><?php endforeach; ?></div></div><div class="card" style="box-shadow:none"><h3>Módulos más cotizados</h3><div class="list"><?php foreach($mods as $m): ?><div class="item"><span><?= e($m['name'] ?? 'Sin módulo') ?></span><strong><?= (int)$m['total'] ?></strong></div><?php endforeach; ?></div></div></div>
    <div class="card" style="box-shadow:none;margin-top:16px"><h3>Últimas cotizaciones</h3><div class="table-wrap"><table><thead><tr><th>Código</th><th>Cliente</th><th>Módulo</th><th>Total</th><th>Estado</th><th>Fecha</th></tr></thead><tbody><?php foreach($latest as $r): ?><tr><td><?= e($r['quote_code']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['module_name'] ?? '-') ?></td><td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= e(substr($r['created_at'],0,16)) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
  <?php page_wrap('Reportes','Análisis', ob_get_clean()); exit;
}
if ($page === 'settings') {
  $settings=$pdo->query('SELECT * FROM settings ORDER BY setting_name')->fetchAll();
  ob_start(); ?>
  <div class="card"><div class="section"><div><h2>Configuración</h2><div class="muted">Preferencias y parámetros del sistema.</div></div></div>
    <div class="grid two">
      <div class="card" style="box-shadow:none"><h3>Preferencias generales</h3><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save_setting"><div class="field"><label>Nombre de la clave</label><input name="setting_name" value="system_name"></div><div class="field"><label>Valor</label><input name="setting_value" value="<?= e(cfg('app_name')) ?>"></div><div class="field"><label>Clave 2</label><input name="setting_name" value="logo_url"></div><div class="field"><label>Valor</label><input name="setting_value" placeholder="URL del logo"></div><div class="field" style="grid-column:1/-1"><button class="btn primary">Guardar</button></div></form></div>
      <div class="card" style="box-shadow:none"><h3>Configuraciones guardadas</h3><div class="table-wrap"><table><thead><tr><th>Clave</th><th>Valor</th><th>Actualizado</th></tr></thead><tbody><?php foreach($settings as $s): ?><tr><td><?= e($s['setting_name']) ?></td><td><?= e($s['setting_value']) ?></td><td><?= e($s['updated_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    </div>
  </div>
  <?php page_wrap('Configuración','Ajustes', ob_get_clean()); exit;
}

page_wrap('Dashboard','Resumen general','<div class="card">Página no encontrada</div>');

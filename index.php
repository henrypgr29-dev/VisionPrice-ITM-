<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once __DIR__ . '/helpers.php';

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
  $token=$_POST['token'] ?? ''; $hash=hash('sha256',$token);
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
    $pdo->prepare('DELETE FROM module_items WHERE module_id=?')->execute([$id]); $mid=$id;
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

$page = $_GET['page'] ?? (is_login() ? 'dashboard' : 'login');
if (!is_login() && !in_array($page, ['login','register','forgot','reset'], true)) redirect('index.php?page=login');
if (is_login() && in_array($page, ['login','register','forgot','reset'], true)) redirect('index.php?page=dashboard');

$allowed = ['login','register','forgot','reset','dashboard','components','modules','pricing','quotes','visualizer','users','reports','settings'];
if (!in_array($page, $allowed, true)) {
  page_wrap('Dashboard','Resumen general','<div class="card">Página no encontrada</div>');
  exit;
}

require __DIR__ . '/views/' . $page . '.php';

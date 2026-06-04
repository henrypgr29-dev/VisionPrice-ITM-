<?php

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

function header_html($title, $subtitle='') {
  $flash = flash(); $u = $_SESSION['user'] ?? null; $page = $_GET['page'] ?? '';
  echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | '.e(cfg('app_name')).'</title><link rel="stylesheet" href="'.e(base_url('style.css')).'"></head><body>';
  if ($u) {
    echo '<div class="layout"><aside class="sidebar">';
    echo '<div class="brand"><img src="'.e(base_url('logo.svg')).'" alt="VP" class="logo"><div><h1>VISION PRICE</h1><p>Sistema de visualización de componentes y precios</p></div></div>';
    echo '<nav class="nav">';
    $links = ['dashboard'=>'Inicio','components'=>'Componentes','modules'=>'Módulos','pricing'=>'Precios','quotes'=>'Cotizaciones','users'=>'Usuarios','reports'=>'Reportes','settings'=>'Configuración'];
    foreach ($links as $k=>$label) {
      $cls = ($page === $k) ? 'active' : '';
      echo '<a class="'.$cls.'" href="'.e(base_url('index.php?page='.$k)).'">'.$label.'</a>';
    }
    echo '</nav><div class="footer"><form method="post" action="'.e(base_url('index.php?page='.$page)).'">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="btn outline" style="width:100%">Cerrar sesión</button></form></div></aside><main class="main">';
    echo '<div class="topbar"><div><div class="small muted">Panel de administración</div><strong>'.e($subtitle ?: $title).'</strong></div><div style="display:flex;align-items:center;gap:12px"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--text)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="background:#eef2ff;border-radius:8px;padding:6px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><div><div style="font-size:14px;font-weight:600;line-height:1.2">'.e($u['name']).'</div><div style="font-size:12px;color:var(--muted)">'.e($u['role']).'</div></div></div></div>';
  }
  if ($flash) echo '<div class="flash '.e($flash['type']).'">'.e($flash['msg']).'</div>';
}

function footer_html($logged=true) { echo $logged ? '</main></div>' : ''; echo '<script src="'.e(base_url('app.js')).'"></script></body></html>'; }

function placeholder_img($text, $cat = '', $size = 80) {
  return base_url('img.php?text=' . urlencode($text) . '&cat=' . urlencode($cat) . '&size=' . (int)$size);
}

function page_wrap($title, $subtitle, $content) {
  header_html($title, $subtitle);
  echo $content;
  footer_html(true);
}

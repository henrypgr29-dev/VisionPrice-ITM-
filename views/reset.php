<?php
$token = $_GET['token'] ?? '';
header_html('Restablecer contraseña');
echo '<div class="login"><section class="login-left"><div class="content"><img src="'.e(base_url('logo.svg')).'" alt="VP" class="login-logo"><h1>Nueva contraseña</h1><p>Define una contraseña segura para volver a ingresar al sistema.</p></div></section><section class="login-right"><div class="auth"><h2>Restablecer contraseña</h2><form method="post"><input type="hidden" name="action" value="reset"><input type="hidden" name="token" value="'.e($token).'">'.csrf_field().'<div class="field"><label>Nueva contraseña</label><input type="password" name="password" required></div><div class="field"><label>Confirmar contraseña</label><input type="password" name="confirm" required></div><button class="btn primary" style="width:100%">Actualizar contraseña</button></form></div></section></div>';
footer_html(false);
exit;

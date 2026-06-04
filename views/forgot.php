<?php
header_html('Recuperar contraseña');
echo '<div class="login"><section class="login-left"><div class="content"><img src="'.e(base_url('logo.svg')).'" alt="VP" class="login-logo"><h1>Recuperar contraseña</h1><p>El enlace se envía por correo electrónico. En modo local se guarda en <code>storage/mail.log</code>.</p></div></section><section class="login-right"><div class="auth"><h2>¿Olvidaste tu contraseña?</h2><p>Escribe el correo de tu cuenta para recibir el enlace.</p><form method="post"><input type="hidden" name="action" value="forgot">'.csrf_field().'<div class="field"><label>Correo electrónico</label><input type="email" name="email" required></div><button class="btn primary" style="width:100%">Enviar enlace</button></form><div class="row" style="margin-top:12px"><a class="btn outline" href="'.e(base_url('index.php?page=login')).'">Volver al login</a></div></div></section></div>';
footer_html(false);
exit;

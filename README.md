# Vision Price

Sistema web en PHP + MySQL inspirado en la interfaz de la imagen.

## Incluye
- Login
- Registro
- Recuperación de contraseña por correo
- Dashboard
- Componentes
- Módulos
- Precios
- Cotizaciones
- Vista gráfica
- Usuarios
- Reportes
- Configuración

## Instalación
1. Crea la base de datos `vision_price`.
2. Importa `database.sql`.
3. Edita `config.php` con tus datos de MySQL y la URL local real.
4. Coloca los archivos en `htdocs/vision_price_app` o similar.
5. Abre `index.php`.

## Usuario inicial
- Correo: `admin@visionprice.com`
- Contraseña: `Admin123*`

## Recuperación por correo
En modo desarrollo, el enlace se guarda en `storage/mail.log`.  
Para producción debes configurar correo SMTP o `mail()` correctamente.

## Nota
La vista 3D es una simulación visual. Para una vista 3D real debes integrar Three.js y un modelo GLB/GLTF.

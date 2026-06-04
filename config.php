<?php
return [
  'app_name' => 'Vision Price',
  'base_url' => getenv('BASE_URL') ?: 'http://localhost/vision_price_app',
  'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
  'db_name' => getenv('DB_NAME') ?: 'vision_price',
  'db_user' => getenv('DB_USER') ?: 'root',
  'db_pass' => getenv('DB_PASS') ?: '',
  'mail_mode' => 'log',
  'mail_from' => 'no-reply@visionprice.local',
  'mail_from_name' => 'Vision Price',
];

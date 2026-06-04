SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS vision_price CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vision_price;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'Vendedor',
  status VARCHAR(20) NOT NULL DEFAULT 'Activo',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE components (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price_base DECIMAL(12,2) NOT NULL DEFAULT 0,
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  margin DECIMAL(12,2) NOT NULL DEFAULT 0,
  labor DECIMAL(12,2) NOT NULL DEFAULT 0,
  installation DECIMAL(12,2) NOT NULL DEFAULT 0,
  others DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'Activo',
  image_url TEXT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE modules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Activo',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE module_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NOT NULL,
  component_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quotes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quote_code VARCHAR(30) NOT NULL UNIQUE,
  module_id INT NULL,
  customer_name VARCHAR(150) NOT NULL,
  customer_email VARCHAR(180) NULL,
  notes TEXT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Borrador',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quote_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quote_id INT NOT NULL,
  component_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (quote_id) REFERENCES quotes(id) ON DELETE CASCADE,
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_name VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

INSERT INTO users (name,email,password,role,status,created_at) VALUES
('Administrador','admin@visionprice.com','$2y$12$28mBWnzO5lIHR8x5tYfg.eN3Pbtvy7uJSEUbmCQnk3cFs0RVC/i42','Administrador','Activo',NOW());

INSERT INTO components (name,category,price_base,cost,margin,labor,installation,others,status,created_at) VALUES
('Procesador Intel i5 12 Gen','Procesadores',1200000,950000,250000,150000,100000,0,'Activo',NOW()),
('Memoria RAM 16GB DDR4','Memorias',350000,270000,80000,100000,50000,0,'Activo',NOW()),
('Disco SSD 512GB NVMe','Almacenamiento',420000,350000,70000,100000,50000,0,'Activo',NOW()),
('Tarjeta Gráfica RTX 3060 12GB','Tarjetas Gráficas',1800000,1500000,300000,150000,100000,0,'Activo',NOW()),
('Fuente de Poder 650W 80 Plus','Fuentes',320000,250000,70000,70000,30000,0,'Activo',NOW()),
('Gabinete Gamer RGB','Gabinetes',280000,200000,80000,50000,25000,0,'Activo',NOW());

INSERT INTO modules (name,description,status,created_at) VALUES
('Módulo Oficina Estándar','Ideal para tareas de oficina, navegación web, gestión administrativa y aplicaciones ligeras.','Activo',NOW()),
('Módulo Gamer Avanzado','Rendimiento óptimo para juegos y aplicaciones exigentes.','Activo',NOW()),
('Módulo Servidor Básico','Capacidad de trabajo estable para servicios internos.','Borrador',NOW());

INSERT INTO module_items (module_id,component_id,quantity) VALUES
(1,1,1),(1,2,1),(1,3,1),(1,5,1),(1,6,1),
(2,1,1),(2,2,1),(2,3,1),(2,4,1),(2,5,1),(2,6,1);

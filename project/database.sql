-- Plataforma de Algoritmos Visuais
-- Script SQL para criação das tabelas

CREATE DATABASE IF NOT EXISTS visual_algorithms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE visual_algorithms;

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabela de algoritmos
CREATE TABLE IF NOT EXISTS algorithms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabela de nós dos algoritmos
CREATE TABLE IF NOT EXISTS algorithm_nodes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    algorithm_id INT NOT NULL,
    type ENUM('start','end','variable','operation','condition','loop','output','input') NOT NULL,
    label VARCHAR(200) NOT NULL,
    pos_x FLOAT NOT NULL DEFAULT 100,
    pos_y FLOAT NOT NULL DEFAULT 100,
    config_json TEXT,
    FOREIGN KEY (algorithm_id) REFERENCES algorithms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabela de conexões entre nós
CREATE TABLE IF NOT EXISTS algorithm_connections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    algorithm_id INT NOT NULL,
    from_node_id INT NOT NULL,
    to_node_id INT NOT NULL,
    condition_label VARCHAR(50),
    FOREIGN KEY (algorithm_id) REFERENCES algorithms(id) ON DELETE CASCADE,
    FOREIGN KEY (from_node_id) REFERENCES algorithm_nodes(id) ON DELETE CASCADE,
    FOREIGN KEY (to_node_id) REFERENCES algorithm_nodes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabela de versões
CREATE TABLE IF NOT EXISTS algorithm_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    algorithm_id INT NOT NULL,
    version_number INT NOT NULL,
    snapshot_json LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (algorithm_id) REFERENCES algorithms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

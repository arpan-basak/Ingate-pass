-- Author: Arpan Basak 
CREATE DATABASE IF NOT EXISTS factory_erp;
USE factory_erp;

CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_name VARCHAR(100) NOT NULL
);

CREATE TABLE gate_passes (
    pass_id VARCHAR(50) PRIMARY KEY,
    section_id INT,
    product_code VARCHAR(100),
    status ENUM('Pending', 'Completed') DEFAULT 'Pending',
    entry_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id)
);

CREATE TABLE documents (
    doc_id INT AUTO_INCREMENT PRIMARY KEY,
    pass_id VARCHAR(50),
    file_path VARCHAR(255),
    FOREIGN KEY (pass_id) REFERENCES gate_passes(pass_id)
);

CREATE TABLE master_inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT,
    product_code VARCHAR(100),
    quantity INT,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id),
    UNIQUE KEY unique_section_product (section_id, product_code)
);

-- Insert dummy sections
INSERT INTO sections (section_name) VALUES ('HCC'), ('Extrusion Foundry'), ('Cupping');
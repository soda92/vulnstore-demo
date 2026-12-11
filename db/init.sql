-- VulnStore demo seed data.
-- Everything here is fake. Passwords are plaintext on purpose.

CREATE DATABASE IF NOT EXISTS vulnstore;
USE vulnstore;

CREATE USER IF NOT EXISTS 'vuln'@'%' IDENTIFIED WITH mysql_native_password BY 'vulnpass';
GRANT ALL PRIVILEGES ON vulnstore.* TO 'vuln'@'%';
FLUSH PRIVILEGES;

DROP TABLE IF EXISTS users, products, addresses, orders, order_items, returns, cards, customers, sqli_one, sqli_two;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  role VARCHAR(32) NOT NULL DEFAULT 'customer'
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  cost DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL
);

CREATE TABLE addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(20),
  fname VARCHAR(100),
  lname VARCHAR(100),
  line1 VARCHAR(255),
  line2 VARCHAR(255),
  line3 VARCHAR(255),
  state VARCHAR(100),
  zipcode VARCHAR(20)
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  address_id INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  created_at DATETIME NOT NULL,
  user_agent TEXT
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT,
  name VARCHAR(255),
  cost DECIMAL(10,2)
);

CREATE TABLE returns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(255),
  reason INT,
  info TEXT,
  created_at DATETIME
);

CREATE TABLE cards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(32),
  number VARCHAR(32),
  expires VARCHAR(10),
  cvv VARCHAR(5)
);

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255),
  email VARCHAR(255),
  tel VARCHAR(32),
  ssn VARCHAR(16)
);

CREATE TABLE sqli_one (id INT, flag VARCHAR(255));
CREATE TABLE sqli_two (id INT, flag VARCHAR(255));

INSERT INTO users (id,email,password,name,role) VALUES
  (1,'admin@vulnstore.local','admin','Store Admin','admin'),
  (2,'ben@vulnstore.local','benpass','Ben Staff','staff'),
  (3,'adam@vulnstore.local','adampass','Adam Staff','staff'),
  (4,'alice@example.com','password123','Alice Customer','customer'),
  (5,'morgan@example.com','morgan123','Morgan Lee','customer'),
  (6,'bob@example.com','bob123','Bob Customer','customer');

INSERT INTO products (id,name,description,cost,image) VALUES
  (1,'Hoodie + Tee','Limited edition hoodie and tee bundle.',25.00,'hoodie.png'),
  (2,'Sticker Pack','Ten vinyl stickers.',15.00,'stickers.png'),
  (3,'Mug','Ceramic coffee mug.',12.00,'mug.png'),
  (4,'Cap','Adjustable cap.',18.00,'cap.png');

INSERT INTO addresses (id,user_id,title,fname,lname,line1,line2,line3,state,zipcode) VALUES
  (1,4,'Ms','Alice','Nguyen','1 Alice Street','','','California','90001'),
  (2,6,'Mr','Bob','Smith','2 Bob Street','','','Texas','73301'),
  (3,5,'Mr','Morgan','Lee','123 Example Street','','','Springfield','00000'),
  (4,5,'Mr','Morgan','Lee','456 Sample Road','','','Rivertown','11111');

INSERT INTO orders (id,user_id,address_id,total,created_at,user_agent) VALUES
  (1,4,1,25.00,'2021-01-10 10:00:00','Mozilla/5.0 (Alice)'),
  (2,6,2,15.00,'2021-02-01 12:00:00','Mozilla/5.0 (Bob)'),
  (3,5,3,25.00,'2024-01-01 00:00:00','Mozilla/5.0 (Morgan)'),
  (4,4,1,15.00,'2021-03-01 09:30:00','Mozilla/5.0 (Alice)');

INSERT INTO order_items (order_id,product_id,name,cost) VALUES
  (1,1,'Hoodie + Tee',25.00),
  (2,2,'Sticker Pack',15.00),
  (3,1,'Hoodie + Tee',25.00),
  (4,2,'Sticker Pack',15.00);

INSERT INTO cards (user_id,type,number,expires,cvv) VALUES
  (4,'Visa','4000000000000003','05/2027','123'),
  (5,'MasterCard','4000000000000002','01/2027','456'),
  (6,'Visa','4000000000000004','12/2027','789');

INSERT INTO customers (id,name,email,tel,ssn) VALUES
  (1,'Avery Stone','avery.stone@example.com','555-0101','222-33-4444'),
  (2,'Morgan Lee','morgan.lee@example.com','555-0102','111-22-3333'),
  (3,'Jordan Park','jordan.park@example.com','555-0103','333-44-5555');

INSERT INTO sqli_one (id,flag) VALUES (1,'FLAG{sqli_union_product}');
INSERT INTO sqli_two (id,flag) VALUES (1,'FLAG{sqli_blind_returns}');

CREATE DATABASE IF NOT EXISTS bmcc;
USE bmcc;

# 1. Student
CREATE TABLE Student (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('buyer','seller','both') NOT NULL
);

# 2. FoodItem
CREATE TABLE FoodItem (
    food_id      INT AUTO_INCREMENT PRIMARY KEY,
    seller_id    INT NOT NULL,
    food_name    VARCHAR(100) NOT NULL,
    quantity     INT NOT NULL,
    original_price DECIMAL(6,2) NOT NULL,
    price        DECIMAL(6,2) NOT NULL,
    expired_date DATE NOT NULL,
    pickup_location VARCHAR(120) NOT NULL DEFAULT 'Main Campus Cafeteria',
    pickup_time TIME NOT NULL,
    status       ENUM('available','sold_out') DEFAULT 'available',
    FOREIGN KEY (seller_id) REFERENCES Student(student_id)
);

# 3. NutritionInfo
CREATE TABLE NutritionInfo (
    nutrition_id  INT AUTO_INCREMENT PRIMARY KEY,
    food_id       INT NOT NULL,
    calories      DECIMAL(7,2) NULL,
    protein       DECIMAL(5,2) NULL,
    fat           DECIMAL(5,2) NULL,
    carbohydrates DECIMAL(5,2) NULL,
    fiber         DECIMAL(5,2) NULL,
    sugar         DECIMAL(5,2) NULL,
    sodium        DECIMAL(7,2) NULL,
    vitamin_a     DECIMAL(5,2) NULL,
    vitamin_c     DECIMAL(5,2) NULL,
    calcium       DECIMAL(5,2) NULL,
    iron          DECIMAL(5,2) NULL,
    FOREIGN KEY (food_id) REFERENCES FoodItem(food_id)
);

# 4. Tags
CREATE TABLE Tags (
    tag_id   INT AUTO_INCREMENT PRIMARY KEY,
    tag_name VARCHAR(50) NOT NULL UNIQUE
);

# 5. FoodItem_Tags
CREATE TABLE FoodItem_Tags (
    food_id INT NOT NULL,
    tag_id  INT NOT NULL,
    PRIMARY KEY (food_id, tag_id),
    FOREIGN KEY (food_id) REFERENCES FoodItem(food_id),
    FOREIGN KEY (tag_id)  REFERENCES Tags(tag_id)
);

# 6. Orders
CREATE TABLE Orders (
    order_id       INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id       INT NOT NULL,
    food_id        INT NOT NULL,
    order_quantity INT NOT NULL,
    total_price    DECIMAL(6,2) NOT NULL,
    order_date     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES Student(student_id),
    FOREIGN KEY (food_id)  REFERENCES FoodItem(food_id)
);

# Prefill Tags
INSERT INTO Tags (tag_name) VALUES
('Halal'),
('Vegan'),
('Vegetarian'),
('Gluten-Free'),
('Nut-Free'),
('Dairy-Free'),
('Spicy'),
('Organic');

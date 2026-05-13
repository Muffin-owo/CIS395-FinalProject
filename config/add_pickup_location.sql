USE bmcc;

ALTER TABLE FoodItem
ADD COLUMN pickup_location VARCHAR(120) NOT NULL DEFAULT 'Main Campus Cafeteria' AFTER expired_date,
ADD COLUMN pickup_time TIME NOT NULL DEFAULT '12:00:00' AFTER pickup_location;

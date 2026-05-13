USE bmcc;

ALTER TABLE FoodItem
ADD COLUMN original_price DECIMAL(6,2) NULL AFTER quantity;

-- Lubcan Technologies Seed Data
USE `lubcantech_db`;

-- 1. Insert Default Admin User (Password: admin123)
-- Hash generated for 'admin123'
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`) VALUES
(1, 'admin', 'admin@lubcantechnologies.com', '$2y$10$zSWSB2ZWSni6EMpD068D.OISEgISCIPWqiY6MGRGJQHrKamzU5QsC', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE `password_hash`=VALUES(`password_hash`);

-- 2. Insert Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `display_order`, `is_active`) VALUES
(1, 'Laptops & Ultrabooks', 'laptops-ultrabooks', 'Business, Student & High Performance Laptops', 'bi-laptop', 1, 1),
(2, 'Gaming Laptops & Rigs', 'gaming-laptops', 'High-end RTX & Dedicated GPU Powerhouses', 'bi-controller', 2, 1),
(3, 'Computer Accessories', 'accessories', 'Chargers, Docks, Bags, Keyboards & Mice', 'bi-mouse', 3, 1),
(4, 'Storage & RAM Upgrades', 'storage-ram', 'NVMe PCIe SSDs, SATA SSDs & RAM Modules', 'bi-device-hdd', 4, 1),
(5, 'Screens & Spare Parts', 'screens-spare-parts', 'Replacement LCD Screens, Batteries, Keyboards & Hinges', 'bi-tools', 5, 1),
(6, 'Monitors & Displays', 'monitors-displays', 'IPS, Curved & High Refresh Rate Monitors', 'bi-display', 6, 1)
ON DUPLICATE KEY UPDATE `name`=`name`;

-- 3. Insert Site Settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Lubcan Technologies'),
('site_tagline', 'Your #1 Tech Hub for Quality Laptops, Genuine Accessories & Expert Repairs'),
('contact_phone', '+254 712 345 678'),
('contact_phone_alt', '+254 798 765 432'),
('whatsapp_number', '+254712345678'),
('contact_email', 'sales@lubcantechnologies.com'),
('store_address', 'Shop #14, Ground Floor, Digital Tech Plaza, Kimathi Street, Nairobi, Kenya'),
('currency_symbol', 'KSh'),
('working_hours', 'Mon - Sat: 8:00 AM - 7:00 PM | Sun: 10:00 AM - 4:00 PM'),
('banner_announcement', '🚀 Special Wholesale Rates for Tech Resellers & Technicians! Fast 1-Hour Repair Diagnostics!'),
('repair_guarantee', '90 Days Warranty on all Hardware Repairs & Screen Replacements')
ON DUPLICATE KEY UPDATE `setting_value`=VALUES(`setting_value`);

-- 4. Insert Products with Multi-Tier Pricing (Buying, Wholesale, Selling) & Stock Counts
INSERT INTO `products` (`id`, `category_id`, `title`, `slug`, `brand`, `model`, `condition_type`, `specs`, `description`, `buying_price`, `wholesale_price`, `selling_price`, `original_price`, `stock_qty`, `min_stock_alert`, `main_image`, `is_featured`, `is_deal`, `warranty_period`) VALUES
(1, 1, 'HP EliteBook 840 G7 - Intel Core i7 10th Gen, 16GB RAM, 512GB NVMe SSD, 14" FHD IPS', 'hp-elitebook-840-g7-i7', 'HP', 'EliteBook 840 G7', 'Refurbished', 'Intel Core i7-10610U | 16GB DDR4 RAM | 512GB NVMe PCIe SSD | 14" FHD IPS Display (1920x1080) Anti-Glare | Backlit Keyboard | Fingerprint Reader | USB-C Thunderbolt | Slim Aluminum Chassis', 'Premium enterprise-grade business ultrabook. Lightweight aluminum body, blazing fast performance, crystal clear audio by Bang & Olufsen, and all-day battery life.', 34000.00, 39500.00, 45000.00, 52000.00, 7, 2, 'assets/images/products/hp-840-g7.jpg', 1, 1, '6 Months Warranty'),

(2, 1, 'Dell Latitude 7490 - Intel Core i5 8th Gen, 8GB RAM, 256GB SSD, 14" Touchscreen', 'dell-latitude-7490-i5', 'Dell', 'Latitude 7490', 'Refurbished', 'Intel Core i5-8350U Quad Core | 8GB DDR4 RAM | 256GB M.2 SSD | 14.0" Full HD IPS Touchscreen | Backlit Keyboard | HDMI, Type-C, USB 3.0 | HD Webcam | Long Life Battery', 'Durable, reliable and sleek workstation laptop. Ideal for office work, university coursework, coding, and remote business.', 22000.00, 26000.00, 29500.00, 35000.00, 3, 2, 'assets/images/products/dell-7490.jpg', 1, 0, '6 Months Warranty'),

(3, 1, 'Lenovo ThinkPad T14 Gen 1 - AMD Ryzen 5 Pro, 16GB RAM, 512GB SSD, 14" FHD', 'lenovo-thinkpad-t14-ryzen5', 'Lenovo', 'ThinkPad T14 Gen 1', 'Refurbished', 'AMD Ryzen 5 Pro 4650U (6 Cores / 12 Threads) | 16GB DDR4 RAM | 512GB Ultra-Fast NVMe SSD | 14" FHD IPS 300 nits | Legendary ThinkPad Ergonomic Keyboard | MIL-SPEC Tested Toughness', 'Military-grade durability paired with the unstoppable multi-tasking power of AMD 6-core Ryzen 5 Pro. Top choice for software developers and data analysts.', 36000.00, 42000.00, 48000.00, 56000.00, 2, 2, 'assets/images/products/thinkpad-t14.jpg', 1, 1, '6 Months Warranty'),

(4, 1, 'Apple MacBook Air M1 - 8GB Unified RAM, 256GB SSD, 13.3" Retina Display (Space Gray)', 'apple-macbook-air-m1', 'Apple', 'MacBook Air M1', 'Brand New', 'Apple M1 Chip 8-Core CPU / 7-Core GPU | 8GB Unified RAM | 256GB Ultra SSD | 13.3-inch Retina Display with True Tone | Magic Keyboard with Touch ID | Up to 18 Hours Battery Life', 'Incredible battery efficiency, silent fanless architecture, and blazing fast Apple Silicon performance. Complete with original box and 30W USB-C charger.', 72000.00, 81000.00, 89500.00, 98000.00, 4, 1, 'assets/images/products/macbook-air-m1.jpg', 1, 1, '1 Year Apple Warranty'),

(5, 2, 'ASUS TUF Gaming F15 - Intel Core i5 11th Gen, RTX 3050 4GB GPU, 16GB RAM, 512GB SSD, 144Hz', 'asus-tuf-gaming-f15-rtx3050', 'ASUS', 'TUF Gaming F15', 'Brand New', 'Intel Core i5-11400H 6-Core | NVIDIA GeForce RTX 3050 4GB GDDR6 | 16GB 3200MHz RAM | 512GB PCIe NVMe SSD | 15.6" 144Hz FHD IPS Display | RGB Backlit Keyboard | Dual Fans with Self-Cleaning Cooling', 'Dominate AAA gaming titles, video rendering in 4K Premiere Pro, 3D AutoCAD, and Blender modeling with dedicated RTX ray-tracing graphics.', 68000.00, 77000.00, 85000.00, 95000.00, 2, 1, 'assets/images/products/asus-tuf-f15.jpg', 1, 1, '1 Year Warranty'),

(6, 4, 'Samsung 980 Pro 1TB NVMe PCIe 4.0 M.2 Solid State Drive (7000MB/s)', 'samsung-980-pro-1tb-nvme', 'Samsung', '980 PRO 1TB', 'Brand New', '1TB Capacity | PCIe Gen 4.0 x4, NVMe 1.3c | Read speeds up to 7,000 MB/s, Write speeds up to 5,000 MB/s | Dynamic Thermal Guard | Compact M.2 2280 Form Factor', 'Boost your laptop or desktop boot time and gaming load speeds to the absolute maximum. Genuine Samsung with manufacturer serial check.', 8500.00, 10200.00, 12500.00, 15000.00, 14, 3, 'assets/images/products/samsung-980-ssd.jpg', 0, 0, '1 Year Warranty'),

(7, 4, 'Crucial 16GB DDR4 3200MHz SODIMM Laptop RAM Memory Module', 'crucial-16gb-ddr4-3200-laptop-ram', 'Crucial', '16GB DDR4-3200', 'Brand New', '16GB Capacity | DDR4-3200 PC4-25600 | Non-ECC Unbuffered SODIMM 260-Pin | 1.2V Low Voltage | Plug and Play Installation', 'Instantly eliminate lag when multitasking between dozens of Chrome tabs, heavy Excel spreadsheets, and programming IDEs.', 3200.00, 3900.00, 4800.00, 5800.00, 20, 5, 'assets/images/products/crucial-ram-16gb.jpg', 0, 0, 'Lifetime Warranty'),

(8, 3, 'Original 65W GaN USB-C Universal Fast Laptop Charger Power Adapter', '65w-gan-usbc-universal-laptop-charger', 'Baseus', 'GaN Pro 65W', 'Brand New', '65W Power Delivery 3.0 / Quick Charge 4+ | Dual USB-C + USB-A Ports | Smart Power Allocation | Compatible with HP, Dell, Lenovo, Apple, Asus, Acer Type-C Laptops & Phones', 'Compact, pocket-sized gallium nitride (GaN) fast charger. Charge your laptop and phone simultaneously safely without overheating.', 2100.00, 2600.00, 3500.00, 4200.00, 18, 4, 'assets/images/products/gan-65w-charger.jpg', 1, 0, '6 Months Warranty'),

(9, 5, 'Universal 14.0" Slim 30-Pin FHD IPS (1920x1080) Laptop Screen Replacement', 'universal-14-fhd-ips-30pin-laptop-screen', 'BOE / LG', '14.0 FHD Slim 30Pin', 'Brand New', '14.0 Inch Diagonal | FHD 1920x1080 Resolution | IPS Wide Viewing Angle | 30-Pin eDP Bottom Right Connector | Non-Touch Matte Anti-Glare Finish', 'High-quality grade-A+ zero-dead-pixel replacement screen for HP 840, Dell 7490, Lenovo T480/T490/T14, and Asus laptops. Free installation in shop!', 4200.00, 5200.00, 6800.00, 8500.00, 6, 2, 'assets/images/products/laptop-screen-14.jpg', 0, 0, '6 Months Warranty'),

(10, 3, 'Logitech MX Master 3S Wireless Bluetooth Ergonomic Performance Mouse', 'logitech-mx-master-3s-mouse', 'Logitech', 'MX Master 3S', 'Brand New', '8,000 DPI Any-Surface Tracking (Even Glass) | Quiet Clicks | MagSpeed Electromagnetic Scrolling (1000 lines/sec) | Bluetooth + Logi Bolt USB Receiver | USB-C Quick Recharge', 'The gold standard mouse for programmers, designers, video editors, and power users. Seamless cross-computer control.', 9500.00, 11500.00, 13800.00, 16000.00, 5, 2, 'assets/images/products/logitech-mx3s.jpg', 1, 1, '1 Year Warranty')
ON DUPLICATE KEY UPDATE `title`=`title`;

-- 5. Insert Sample Resellers (Wholesale Partners)
INSERT INTO `resellers` (`id`, `full_name`, `business_name`, `phone`, `email`, `id_number`, `address`, `credit_limit`, `notes`) VALUES
(1, 'Kelvin Mwangi', 'Nairobi PC Clinic & Tech Spares', '+254 722 111 222', 'kelvin@pcclinic.co.ke', 'ID29837461', 'Shop B4, Rahimtulla Trust Bldg, Nairobi CBD', 150000.00, 'Reliable technician partner. Takes screens and chargers in bulk.'),
(2, 'Sarah Chebet', 'Eldoret Digital Solutions', '+254 733 444 555', 'sarah@eldoretdigital.com', 'ID31456789', 'Uganda Road, Oginga Odinga Street, Eldoret', 100000.00, 'Sells laptops in North Rift region. Orders 2-3 laptops weekly.'),
(3, 'David Omondi', 'Kisumu Computer Hub', '+254 711 999 888', 'omondi@kisumuhub.ke', 'ID27891234', 'Mega Plaza, Ground Floor, Kisumu', 80000.00, 'Local reseller partner. Pays installments via M-Pesa.')
ON DUPLICATE KEY UPDATE `full_name`=`full_name`;

-- 6. Insert Sample Reseller Credit Orders ("Pay Later" Debts)
INSERT INTO `reseller_credit_orders` (`id`, `order_no`, `reseller_id`, `total_amount`, `paid_amount`, `balance_amount`, `status`, `due_date`, `notes`) VALUES
(1, 'LUB-CR-2026-001', 1, 44400.00, 20000.00, 24400.00, 'Partially Paid', DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), 'Took 4x 14.0 FHD Screens (5,200 ea = 20,800) + 4x 65W GaN Chargers (2,600 ea = 10,400) + 2x 16GB RAM (3,900 ea = 7,800) + 1x 1TB SSD (5,400). Paid 20k deposit.'),
(2, 'LUB-CR-2026-002', 2, 81500.00, 0.00, 81500.00, 'Pending', DATE_ADD(CURRENT_DATE, INTERVAL 14 DAY), 'Took 1x HP EliteBook 840 G7 (39,500) + 1x Lenovo ThinkPad T14 (42,000) for delivery to Eldoret client.')
ON DUPLICATE KEY UPDATE `order_no`=`order_no`;

-- 7. Insert Reseller Payments
INSERT INTO `reseller_payments` (`id`, `order_id`, `reseller_id`, `amount`, `payment_method`, `reference_no`, `notes`) VALUES
(1, 1, 1, 20000.00, 'M-Pesa', 'SJE8974512', 'Initial down payment upon collection of screens and chargers')
ON DUPLICATE KEY UPDATE `amount`=`amount`;

-- 8. Insert Sample Repair Tickets
INSERT INTO `repairs` (`id`, `ticket_no`, `customer_name`, `customer_phone`, `customer_email`, `device_type`, `device_brand`, `device_model`, `serial_no`, `issue_description`, `diagnostic_notes`, `estimated_cost`, `final_cost`, `advance_paid`, `status`, `technician_name`, `pickup_date`) VALUES
(1, 'LUB-REP-1001', 'Brian Kiprop', '+254 712 987 654', 'brian.k@gmail.com', 'Laptop', 'HP', 'Pavilion 15-eg', '5CD9823KL9', 'Cracked screen after accidental fall. Lines running vertically across LCD display.', 'Screen replacement needed. 15.6 FHD IPS 30pin matte LCD installed. Tested hinges and webcam working perfectly.', 7500.00, 7500.00, 3000.00, 'Ready for Pickup', 'Technician James', CURRENT_DATE),
(2, 'LUB-REP-1002', 'Grace Wanjiku', '+254 722 555 666', 'grace.w@outlook.com', 'MacBook / iMac', 'Apple', 'MacBook Pro A2289 (2020)', 'C02DK897MD6', 'Coffee liquid spill on keyboard. Laptop will not turn on and charger light blinks orange.', 'Ultrasonic motherboard cleaning performed. 2 shorted power rail capacitors replaced on board 820-01987. Logic board now booting.', 14000.00, 14000.00, 5000.00, 'In Progress', 'Lead Tech Alex', DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY)),
(3, 'LUB-REP-1003', 'Dennis Mutua', '+254 701 444 333', 'dennis.mutua@yahoo.com', 'Laptop', 'Dell', 'XPS 13 9360', '89JLKP2', 'Battery draining in under 30 minutes, swelling touchpad slightly.', 'Replaced battery with genuine 60Wh Dell 4-cell internal battery. Calibrated charge cycle. Running normal at 8+ hours runtime.', 6500.00, 6500.00, 6500.00, 'Delivered / Completed', 'Technician James', DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY)),
(4, 'LUB-REP-1004', 'Mary Akinyi', '+254 733 777 888', 'mary.akinyi@tech.co.ke', 'Laptop', 'Lenovo', 'IdeaPad 3', 'PF29KLM8', 'Extremely slow boot time (takes 10+ minutes). Freezing on Windows logo.', 'Mechanical HDD has bad sectors. Recommended upgrading to 512GB Kingston NVMe SSD + Clean install Windows 11 Pro + Data backup from old drive.', 5800.00, 5800.00, 2000.00, 'Diagnosing', 'Technician Peter', DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY))
ON DUPLICATE KEY UPDATE `ticket_no`=`ticket_no`;

-- 9. Insert Initial Retail Sales Record (To demonstrate Profit & Loss tracking)
INSERT INTO `sales_transactions` (`id`, `receipt_no`, `customer_type`, `customer_name`, `customer_phone`, `total_buying_cost`, `total_selling_amount`, `total_profit`, `payment_method`, `notes`) VALUES
(1, 'LUB-RCP-2026-001', 'Retail', 'Mercy Wangari', '+254 715 000 111', 22000.00, 29500.00, 7500.00, 'M-Pesa', 'Sold Dell Latitude 7490 i5 to walk-in customer with free laptop bag.')
ON DUPLICATE KEY UPDATE `receipt_no`=`receipt_no`;

INSERT INTO `sales_items` (`id`, `sale_id`, `product_id`, `product_title`, `quantity`, `unit_buying_price`, `unit_selling_price`, `subtotal_profit`, `subtotal_amount`) VALUES
(1, 1, 2, 'Dell Latitude 7490 - Intel Core i5 8th Gen, 8GB RAM, 256GB SSD', 1, 22000.00, 29500.00, 7500.00, 29500.00)
ON DUPLICATE KEY UPDATE `product_title`=`product_title`;

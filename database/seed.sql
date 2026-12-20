/* @author enoch.nartey */

-- PowerWatch sample data
-- Run after importing PowerWatch__final_database.sql

-- 1. Test users
INSERT INTO users (id, username, email, password_hash, role)
VALUES
(1, 'ama', 'demo@powerwatch.test', '$2y$10$d3yPSGUto2ekesmSAa2yYOzZxmBnf2zf3GCTfaq1EJghs9AnWZxcy', 'household_manager'),
(2, 'kofi', 'test2@powerwatch.test', '$2y$10$NAvoVNtDK08PY5889It0wuYNJzBydH.svIwB86YhRg9QViKcdurci', 'student');


-- 2. Electricity settings
INSERT INTO settings (
    user_id,
    tariff_per_kwh,
    monthly_budget,
    opening_credit,
    opening_credit_at,
    usual_topup_amount,
    usual_topup_days
)
VALUES
(1, 1.2000, 250.00, 36.00, '2026-10-31 18:00:00', 100.00, 14),
(2, 1.2000, 150.00, 20.00, '2026-11-20 18:00:00', 50.00, 10);


-- 3. Ama's cumulative meter readings
INSERT INTO readings (user_id, kwh, reading_date)
VALUES
(1, 18240, '2026-05-31'),
(1, 18358, '2026-06-30'),
(1, 18470, '2026-07-31'),
(1, 18591, '2026-08-31'),
(1, 18715, '2026-09-30'),
(1, 18744, '2026-10-07'),
(1, 18774, '2026-10-14'),
(1, 18803, '2026-10-21'),
(1, 18843, '2026-10-31'),
(1, 18865, '2026-11-04'),
(1, 18886, '2026-11-08'),
(1, 18908, '2026-11-12'),
(1, 18931, '2026-11-16'),
(1, 18949, '2026-11-19'),
(1, 18968, '2026-11-22'),
(1, 18988, '2026-11-25');


-- 4. Kofi's cumulative meter readings
INSERT INTO readings (user_id, kwh, reading_date)
VALUES
(2, 5200, '2026-11-20'),
(2, 5230, '2026-11-25');


-- 5. Ama's electricity top-ups
INSERT INTO topups (user_id, amount, topup_date, note)
VALUES
(1, 100.00, '2026-09-05', NULL),
(1, 60.00, '2026-09-21', NULL),
(1, 100.00, '2026-10-03', NULL),
(1, 60.00, '2026-10-18', NULL),
(1, 80.00, '2026-11-02', 'Bought from vendor'),
(1, 100.00, '2026-11-20', NULL);


-- 6. Ama's appliances (task 10.1). Estimates only: one meter cannot tell which
-- appliance used what. Fridge: 150 W x 24 h / 1000 = 3.6 kWh a day.
INSERT INTO appliances (user_id, name, category, rated_power_w, hours_per_day, quantity)
VALUES
(1, 'Fridge', 'cooling', 150, 24.0, 1),
(1, 'Ceiling fan', 'cooling', 75, 8.0, 3),
(1, 'LED bulb', 'lighting', 9, 5.0, 6);


-- 7. Two unpaired readers, so the demo can pair one (task 10.3).
-- user_id is NULL until somebody pairs them.
INSERT INTO devices (device_code, api_key_hash, user_id)
VALUES
('PW-4K7Q2M', NULL, NULL),
('PW-9T3B8X', NULL, NULL);


-- 8. Electricity-saving tips
INSERT INTO tips (title, body)
VALUES
('Switch off unused appliances', 'Turn off appliances and lights when they are not in use to reduce unnecessary electricity consumption.'),
('Use energy-efficient lighting', 'Replace traditional bulbs with energy-efficient LED bulbs to reduce electricity usage.'),
('Monitor your electricity usage', 'Record your meter readings regularly to understand your consumption patterns and manage your budget.');
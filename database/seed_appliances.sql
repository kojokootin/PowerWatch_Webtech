-- Optional classroom appliances. Apply after households.sql, on disposable demo databases.
INSERT INTO appliances (user_id, household_id, name, category, wattage, hours_per_day, quantity)
SELECT h.home_user_id, h.id, sample.name, sample.category, sample.watts, sample.hours_per_day, sample.quantity
FROM households h
JOIN users u ON u.id = h.home_user_id
CROSS JOIN (
    SELECT 'Fridge' AS name, 'cooling' AS category, 150 AS watts, 24 AS hours_per_day, 1 AS quantity
    UNION ALL SELECT 'Ceiling fan', 'cooling', 75, 8, 3
    UNION ALL SELECT 'LED bulb', 'lighting', 9, 5, 6
) sample
WHERE u.email = 'demo@powerwatch.test'
  AND NOT EXISTS (SELECT 1 FROM appliances a WHERE a.household_id = h.id AND a.name = sample.name);

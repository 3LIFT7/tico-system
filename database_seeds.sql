USE `tico_system`;

-- Ensure categories exist
INSERT INTO `categories` (`category_name`, `description`) 
SELECT * FROM (SELECT 'Slaughtering Equipment', 'Machinery for poultry slaughtering lines') AS tmp
WHERE NOT EXISTS (
    SELECT category_name FROM `categories` WHERE category_name = 'Slaughtering Equipment'
) LIMIT 1;

INSERT INTO `categories` (`category_name`, `description`) 
SELECT * FROM (SELECT 'Egg Production Equipment', 'Equipment for egg collection, grading, and packing') AS tmp
WHERE NOT EXISTS (
    SELECT category_name FROM `categories` WHERE category_name = 'Egg Production Equipment'
) LIMIT 1;

INSERT INTO `categories` (`category_name`, `description`) 
SELECT * FROM (SELECT 'Poultry Feeding Equipment', 'Automatic and manual feeding systems') AS tmp
WHERE NOT EXISTS (
    SELECT category_name FROM `categories` WHERE category_name = 'Poultry Feeding Equipment'
) LIMIT 1;

-- Insert Products
INSERT INTO `products` (`category_id`, `product_name`, `model`, `machine_type`, `capacity`, `power_requirement`, `material`, `dimensions`, `weight`, `voltage`, `origin_country`, `key_features`, `description`, `price`, `image`, `brochure`) VALUES

-- Product 1: Plucker
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Industrial Chicken Plucker Machine', 'CP-5000', 'Feather Removal Unit', '5000 birds/hour', '5.5 kW', '304 Stainless Steel', '2100 x 1400 x 1800 mm', '750 kg', '380V/50Hz 3-Phase', 'Turkey',
 'Durable stainless steel frame and structure\nHigh processing efficiency with minimal skin damage\nEasy access panels for maintenance and cleaning\nEnergy efficient IP66 waterproof motors\nSuitable for high-capacity commercial poultry processing plants',
 'The CP-5000 Industrial Chicken Plucker Machine is engineered to efficiently and gently remove feathers from poultry on high-speed slaughter lines. Using precisely positioned rubber fingers on rotating stainless steel discs, it ensures complete picking without damaging the bird. Ideal for commercial operations requiring high throughput and reliability.',
 12500.00, 'chicken-plucker.jpg', 'cp5000.pdf'),

-- Product 2: Scalder
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Continuous Poultry Scalder System', 'SC-800', 'Hot Water Scalder', '6000 birds/hour', '45 kW (Heating) + 3 kW (Agitation)', '304 Stainless Steel', '8000 x 1200 x 2000 mm', '1500 kg', '380V/50Hz 3-Phase', 'Netherlands',
 'Multi-pass design for optimal space utilization\nDirect steam injection for rapid heating\nHigh-power axial flow pumps for intense water agitation\nAutomated temperature control system (±0.5°C)\nFully insulated canopy to reduce energy loss',
 'Our Continuous Poultry Scalder System prepares poultry for the plucking stage by loosening feathers using highly agitated hot water. The precise temperature control ensures optimal follicle opening while preventing skin damage or cooking effect. Essential for any modern, automated slaughtering facility.',
 28000.00, 'scalder-machine.jpg', 'sc800.pdf'),

-- Product 3: Stunning Machine
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'High-Frequency Waterbath Stunner', 'WBS-200', 'Electrical Stunner', '12000 birds/hour', '2.5 kW', 'Stainless Steel / Polycarbonate', '3000 x 800 x 1600 mm', '350 kg', '220V/50Hz 1-Phase', 'Germany',
 'Adjustable height for different bird flock sizes\nHigh-frequency (up to 1500 Hz) control cabinet\nCompliance with humane slaughter regulations\nReduces blood spots and meat damage\nEasy to clean and sanitize',
 'The High-Frequency Waterbath Stunner delivers an effective and humane electrical stun prior to bleeding. By utilizing adjustable high-frequency currents, it maximizes meat quality by minimizing muscle spasms and broken bones, resulting in higher premium meat yields for your plant.',
 9500.00, 'stunning-machine.jpg', 'wbs200.pdf'),

-- Product 4: Evisceration
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Automated Poultry Eviscerator', 'EV-16', 'Rotary Evisceration Carousel', '8000 birds/hour', '3.0 kW', '304 Stainless Steel', '2500 x 2500 x 2800 mm', '1200 kg', '380V/50Hz 3-Phase', 'Italy',
 '16 high-precision extraction units\nDamage-free removal of viscera pack\nAutomatic high-pressure internal cleaning after each cycle\nSynchronized with overhead conveyor\nMinimizes intestinal breakage and cross-contamination',
 'The EV-16 Automated Eviscerator replaces manual labor by precisely extracting the complete viscera pack from broilers in a single, smooth operation. Its robust rotary design guarantees high hygiene standards and efficiency, drastically reducing contamination risks during the most critical processing stage.',
 45000.00, 'eviscerator.jpg', 'ev16.pdf'),

-- Product 5: Chilling Tank
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Screw-Type Chilling Tank', 'STC-10', 'Immersion Body Chiller', '4000 birds/hour', '15 kW', '304 Stainless Steel', '10000 x 1500 x 1800 mm', '2200 kg', '380V/50Hz 3-Phase', 'China',
 'Large-diameter internal screw for gentle bird transport\nIntegrated air blower system for superior heat exchange\nContinuous process reducing core temperatures rapidly\nReduces bacteria growth effectively\nWater overflow design to maintain hygiene levels',
 'The Screw-Type Chilling Tank rapidly lowers the carcass core temperature after evisceration. Using chilled water and vigorous air agitation, it ensures rapid cooling, maximizing shelf life and meat quality. Its length and screw speed can be customized to match your lines capacity and desired chilling time.',
 32000.00, 'chilling-tank.jpg', 'stc10.pdf'),

-- Product 6: Sorting
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'In-Line Weight Grading System', 'WS-8', 'Dynamic Checkweigher & Sorter', '10000 birds/hour', '1.5 kW', 'Stainless Steel / Food-grade Plastics', '5000 x 1000 x 1500 mm', '600 kg', '220V/50Hz 1-Phase', 'Denmark',
 'Accurate weighing up to ±5g\nUp to 8 sorting stations (drop-off points)\nReal-time production data and statistics dashboard\nEasy integration with packing lines\nWashdown capable IP69K display panel',
 'Our In-Line Weight Grading System accurately weighs and sorts whole birds based on programmable weight categories. It automates the batching process for retail packaging, ensuring you meet strict customer specifications while minimizing giveaway and maximizing profit margins.',
 24500.00, 'weight-grader.jpg', 'ws8.pdf'),

-- Product 7: Portioning
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Automatic Chicken Cut-up Machine', 'ACM-5', 'Circular Blade Portioner', '3000 birds/hour', '4.0 kW', '304 Stainless Steel', '3500 x 1200 x 2000 mm', '850 kg', '380V/50Hz 3-Phase', 'Spain',
 'Module modules for wings, legs, and breasts\nPrecise anatomical cuts maximizing yield\nHigh-speed rotating circular blades\nSafe operation with fully enclosed cutting zones\nAdjustable guides for different bird sizes',
 'The ACM-5 Cut-up Machine converts whole birds into highly profitable cuts like wings, drumsticks, thighs, and breast caps. Its modular design allows processors to easily adapt to changing market demands, delivering clean, precise cuts that appeal to retail and food service customers.',
 38000.00, 'cut-up-machine.jpg', 'acm5.pdf'),

-- Product 8: Conveyor
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Overhead Slaughtering Conveyor', 'OHC-T', 'T-Track Chain Conveyor', 'Variable', 'Depending on length', 'Galvanized Track / Nylon Trolleys', 'Custom Length', 'Variable', '380V/50Hz 3-Phase', 'Turkey',
 'Heavy-duty calibrated chain (8x24mm)\nLow-friction nylon trolley wheels\nStainless steel shackles customized for broilers\nVariable speed drive system\nLow maintenance requirements',
 'The backbone of any processing plant, our Overhead Conveyor System transports birds seamlessly through every stage from shackling to chilling. Built with premium materials to resist the harsh, wet environments of slaughterhouses, it guarantees smooth, uninterrupted production flow.',
 15000.00, 'overhead-conveyor.jpg', 'ohct.pdf'),

-- Product 9: Gizzard Harvester
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Automatic Gizzard Harvester', 'GH-200', 'Gizzard Defatter & Peeler', '6000 birds/hour', '3.5 kW', '304 Stainless Steel', '1800 x 900 x 1500 mm', '400 kg', '380V/50Hz 3-Phase', 'Netherlands',
 'Simultaneous opening, cleaning, and peeling\nHigh-yield recovery of edible giblets\nAggressive yet precise peeling rollers\nContinuous water flush to wash away fat and lining\nCompact footprint',
 'The Automatic Gizzard Harvester transforms a labor-intensive chore into an automated, profitable process. It cleanly slices the gizzard open, washes out the contents, and uses counter-rotating rollers to strip away the tough inner lining, producing clean, ready-to-sell gizzards with maximum yield.',
 18500.00, 'gizzard-harvester.jpg', 'gh200.pdf'),

-- Product 10: Packing
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Tray Vacuum Sealer Machine', 'VS-50', 'MAP (Modified Atmosphere) Sealer', '15 cycles/min', '6.0 kW', '304 Stainless Steel', '1200 x 1000 x 1600 mm', '450 kg', '380V/50Hz 3-Phase', 'Italy',
 'Extends product shelf-life dramatically\nInterchangeable molds for different tray sizes\nIntegrated gas vacuum and flush (MAP) system\nTouchscreen interface for programmable recipes\nHygienic design for easy washdown',
 'Ensure your premium poultry products stay fresh longer and look fantastic on supermarket shelves with the VS-50 Tray Vacuum Sealer. Utilizing Modified Atmosphere Packaging (MAP) technology, it removes oxygen and replaces it with a protective gas mix, preserving color, flavor, and safety.',
 22000.00, 'vacuum-sealer.jpg', 'vs50.pdf');

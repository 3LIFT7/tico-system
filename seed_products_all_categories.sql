-- =====================================================
-- TICO System - Product Seeder (4 per category)
-- Categories: Poultry Feeding Equipment (1),
--             Slaughtering Equipment (3),
--             Egg Production Equipment (4)
-- No image or brochure fields populated.
-- =====================================================

USE `tico_system`;

-- =====================================================
-- CATEGORY 1: Poultry Feeding Equipment
-- =====================================================

INSERT INTO `products` (
    `category_id`, `is_system`, `product_name`, `model`, `machine_type`,
    `throughput_rate`, `capacity`, `power_requirement`, `material`,
    `dimensions`, `weight`, `voltage`, `origin_country`,
    `key_features`, `description`,
    `price_type`, `price`, `shipping_price`, `is_featured`
) VALUES

-- PFE-1: Pan Feeding System
(
    1, 1,
    'Automatic Pan Feeding System',
    'PFS-3600',
    'Broiler Pan Feeder',
    NULL,
    '3,600 pans / house (scalable)',
    '1.5 kW',
    '304 Stainless Steel & Food-Grade HDPE',
    'Custom line length x 800 mm W x 500 mm H',
    'Variable (per house length)',
    '380V / 50Hz 3-Phase',
    'Netherlands',
    'Fully automatic time-based or sensor-triggered feed delivery\nAdjustable pan height via central crank system\nAnti-waste pan rim prevents feed spillage\nCorrosion-resistant stainless steel auger\nCompatible with all standard feed types (pellets, crumble, mash)',
    'The PFS-3600 Automatic Pan Feeding System delivers accurate, consistent feed distribution throughout an entire broiler house. Its robust stainless steel auger transports feed from a central bin to hundreds of pans simultaneously, reducing labor costs and improving feed conversion ratios. The adjustable pan height ensures birds at every growth stage have optimal access, while the anti-waste rim minimizes costly spillage.',
    'Fixed', 18500.00, 1200.00, 1
),

-- PFE-2: Tube Feeding System
(
    1, 1,
    'Tube Chain Feeding System',
    'TCS-2000',
    'Chain-Disc Feed Conveyor',
    NULL,
    '2,000 kg/hour feed throughput',
    '2.2 kW',
    'Galvanized Steel & UV-Stabilized PVC',
    'Custom length x 90 mm tube diameter',
    'Variable',
    '220V / 50Hz 1-Phase',
    'Germany',
    'Continuous loop chain-disc mechanism for uniform feed flow\nSelf-cleaning chain design reduces blockages\nAdjustable feed level sensors at each drop point\nSuitable for layer cages, broiler houses, and breeder farms\nLow noise operation below 55 dB',
    'The TCS-2000 Tube Chain Feeding System is an efficient, low-maintenance feed distribution solution designed for large-scale poultry operations. Feed is transported through a closed PVC tube by a continuous chain-disc mechanism, ensuring contamination-free delivery from the feed silo to every trough or pan in the house. Its modular design allows installation in straight lines, corners, and multiple tiers, making it ideal for cage systems.',
    'Fixed', 12800.00, 900.00, 0
),

-- PFE-3: Feed Silo & Auger System
(
    1, 1,
    'Feed Silo with Auger Transport System',
    'FSA-15',
    'Outdoor Feed Storage & Delivery Unit',
    NULL,
    '15,000 kg storage capacity',
    '3.0 kW',
    'Galvanized Steel (silo) / Stainless Steel (auger)',
    'Ø 2,400 mm x 6,500 mm H (silo) + custom auger',
    '1,800 kg (empty)',
    '380V / 50Hz 3-Phase',
    'Belgium',
    'Heavy-gauge galvanized steel construction for all-weather durability\n15-tonne capacity with sight glass level indicator\nFully enclosed screw auger prevents pest entry and spoilage\nAdjustable output rate via variable-speed drive\nManual inspection hatch and safety ladder included',
    'The FSA-15 Feed Silo and Auger Transport System provides reliable bulk feed storage and automated delivery directly to your in-house feeding lines. The large-capacity galvanized steel silo protects feed from moisture and pests, while the enclosed screw auger efficiently transfers feed to the poultry house at a controlled, adjustable rate. It is the essential starting point for any fully automated feeding operation.',
    'Fixed', 9500.00, 800.00, 0
),

-- PFE-4: Nipple Drinking System
(
    1, 1,
    'High-Pressure Nipple Drinker System',
    'NDS-360',
    'Closed Nipple Drinking Line',
    NULL,
    '360 nipples per line (up to 18,000 birds)',
    '0.75 kW (pressure regulator pump)',
    'Stainless Steel & Polypropylene',
    'Custom line length x 25 mm pipe diameter',
    'Variable',
    '220V / 50Hz 1-Phase',
    'Denmark',
    '360° drip-free nipple valves ensure zero water wastage\nPressure-regulated lines maintain consistent flow at all nipples\nIntegrated medication & vaccination dosing port\nHeight-adjustable suspension cables for bird growth stages\nCompatible with chlorination and acidification systems',
    'The NDS-360 High-Pressure Nipple Drinker System delivers clean, fresh water directly to your flock with zero contamination risk. Each precision-machined stainless steel nipple valve activates on the lightest touch, preventing dripping and wet litter. The fully closed pipeline protects water quality and the integrated dosing port allows seamless vaccination and medication delivery through the water supply, simplifying flock health management.',
    'Fixed', 7200.00, 600.00, 0
);

-- =====================================================
-- CATEGORY 3: Slaughtering Equipment
-- (4 additional, distinct products)
-- =====================================================

INSERT INTO `products` (
    `category_id`, `is_system`, `product_name`, `model`, `machine_type`,
    `throughput_rate`, `capacity`, `power_requirement`, `material`,
    `dimensions`, `weight`, `voltage`, `origin_country`,
    `key_features`, `description`,
    `price_type`, `price`, `shipping_price`, `is_featured`
) VALUES

-- SLE-1: Neck Cutter
(
    3, 1,
    'Automatic Neck Cutter & Bleeding Unit',
    'NBC-300',
    'Rotary Blade Neck Cutter',
    '12,000 birds/hour',
    '12,000 birds/hour',
    '1.5 kW',
    '304 Stainless Steel',
    '1,200 x 600 x 1,800 mm',
    '280 kg',
    '380V / 50Hz 3-Phase',
    'Germany',
    'Precise rotary blade for consistent cut depth and angle\nAdjustable guide rails for different bird sizes\nHalal and conventional slaughter compatible configuration\nBuilt-in backup manual blade station\nAll contact surfaces food-grade certified',
    'The NBC-300 Automatic Neck Cutter performs a clean, precise incision at exactly the right depth to guarantee full bleed-out after stunning. Designed to operate in both Halal and conventional modes, it features adjustable guide rails that automatically position the bird''s neck for a consistent cut regardless of flock size variation. The automated process eliminates human error and dramatically improves throughput consistency and meat quality.',
    'Fixed', 8200.00, 650.00, 0
),

-- SLE-2: Feet Cutter
(
    3, 1,
    'Automatic Hock Cutter (Feet Remover)',
    'HC-100',
    'Shear-Blade Hock Cutter',
    '10,000 birds/hour',
    '10,000 birds/hour',
    '1.1 kW',
    '304 Stainless Steel / Hardened Tool Steel Blades',
    '900 x 500 x 1,600 mm',
    '210 kg',
    '380V / 50Hz 3-Phase',
    'Netherlands',
    'Pneumatic shear blades for clean, single-action cuts\nAutomatic blade replacement indicator\nSyncs with overhead conveyor speed via PLC\nSelf-sharpening blade mechanism extends blade life by 40%\nSplash guard integrated for hygiene compliance',
    'The HC-100 Automatic Hock Cutter detaches feet cleanly at the hock joint without bone splintering, maximizing the value of harvested feet for export markets. The pneumatic shear mechanism delivers a powerful, precise cut synchronized to the conveyor speed, eliminating the need for manual adjustment. Its self-sharpening blade technology ensures consistent performance throughout entire production shifts.',
    'Fixed', 6500.00, 550.00, 0
),

-- SLE-3: Inside-Outside Bird Washer
(
    3, 1,
    'Inside-Outside Carcass Washer',
    'CW-6000',
    'High-Pressure Spray Washer',
    '6,000 birds/hour',
    '6,000 birds/hour',
    '7.5 kW',
    '316 Stainless Steel',
    '3,500 x 1,000 x 2,200 mm',
    '620 kg',
    '380V / 50Hz 3-Phase',
    'Denmark',
    'Simultaneous internal and external high-pressure spray wash\nOver 200 strategically positioned spray nozzles\nAdjustable water pressure from 3–8 bar\nRecirculation system reduces water consumption by 35%\nSanitizer injection port for chlorinated wash cycles',
    'The CW-6000 Inside-Outside Carcass Washer provides thorough decontamination of eviscerated birds before chilling. Over 200 high-pressure nozzles deliver simultaneous internal and external spray coverage, removing blood, bone fragments, and debris with maximum efficiency. The integrated recirculation and filtration system dramatically reduces water usage while maintaining the highest food safety standards required for export markets.',
    'Fixed', 14500.00, 950.00, 0
),

-- SLE-4: Paw Peeler (Feet Processing)
(
    3, 1,
    'Automatic Chicken Paw Peeler',
    'PP-4000',
    'Thermal Scalder & Peel Roller Unit',
    '4,000 paws/hour',
    '4,000 paws/hour',
    '4.0 kW',
    '304 Stainless Steel',
    '2,200 x 900 x 1,500 mm',
    '480 kg',
    '380V / 50Hz 3-Phase',
    'China',
    'Integrated hot-water scalding tank (60–70°C controlled)\nCounter-rotating rubber peeling rollers for outer skin removal\nConveyor speed adjustable to optimize peel quality\nHigh yield — clean paw grade suitable for export\nCompact design fits alongside any hock cutter station',
    'The PP-4000 Automatic Chicken Paw Peeler transforms raw harvested feet into premium export-grade paws. The process begins with a precisely temperature-controlled scalding tank that loosens the outer skin, followed by counter-rotating rubber rollers that strip it away cleanly without damaging the underlying tissue. Producing restaurant and export-ready chicken paws adds significant value to what would otherwise be a low-value by-product.',
    'Fixed', 11800.00, 800.00, 0
);

-- =====================================================
-- CATEGORY 4: Egg Production Equipment
-- =====================================================

INSERT INTO `products` (
    `category_id`, `is_system`, `product_name`, `model`, `machine_type`,
    `throughput_rate`, `capacity`, `power_requirement`, `material`,
    `dimensions`, `weight`, `voltage`, `origin_country`,
    `key_features`, `description`,
    `price_type`, `price`, `shipping_price`, `is_featured`
) VALUES

-- EPE-1: Egg Grader / Sorter
(
    4, 1,
    'High-Speed Egg Grader & Sorter',
    'EGS-15000',
    'In-Line Egg Grading Machine',
    '15,000 eggs/hour',
    '15,000 eggs/hour',
    '3.5 kW',
    '304 Stainless Steel & Food-Grade ABS',
    '4,500 x 1,200 x 1,600 mm',
    '780 kg',
    '220V / 50Hz 1-Phase',
    'Netherlands',
    'Grades up to 6 weight classes (S, M, L, XL, XXL, Jumbo) simultaneously\nIntegrated LED candling unit detects cracks and blood spots\nGentle roller conveyor reduces breakage to below 0.3%\nReal-time production data report exported via USB/LAN\nTouchscreen HMI with programmable weight-class thresholds',
    'The EGS-15000 High-Speed Egg Grader delivers the precision and throughput required by modern commercial egg producers. Eggs are transported on a gentle roller conveyor past an LED candling station that automatically rejects cracked, dirty, or internally defective eggs. The precision weighing module then sorts each egg into one of up to six programmable weight categories, ensuring every tray packed meets strict retail specifications and maximizing premium-grade yield.',
    'Fixed', 42000.00, 2500.00, 1
),

-- EPE-2: Egg Washing Machine
(
    4, 1,
    'Commercial Egg Washing & Drying Machine',
    'EWD-8000',
    'Rotary Brush Egg Washer',
    '8,000 eggs/hour',
    '8,000 eggs/hour',
    '5.5 kW',
    '304 Stainless Steel',
    '2,800 x 900 x 1,400 mm',
    '520 kg',
    '380V / 50Hz 3-Phase',
    'Germany',
    'Four-stage process: pre-rinse, wash, sanitize, and hot-air dry\nSoft rotating brushes clean shell without cuticle damage\nDetergent and sanitizer dosing pumps with digital flow control\nHot-air drying section eliminates surface moisture before packing\nNSF-approved wetted surface materials',
    'The EWD-8000 Commercial Egg Washing and Drying Machine brings eggs to supermarket-ready cleanliness in a continuous, four-stage process. Soft rotating nylon brushes gently scrub shells clean under a controlled warm-water spray, followed by a sanitizing rinse. A hot-air drying section then removes all surface moisture before packing, preventing mold growth and extending shelf life. The result is a consistently clean, dry, and safe egg that meets international export hygiene standards.',
    'Fixed', 23500.00, 1800.00, 0
),

-- EPE-3: Automatic Egg Collector
(
    4, 1,
    'Multi-Tier Automatic Egg Collection System',
    'AEC-5T',
    'Belt & Cross-Conveyor Collection System',
    '50,000 eggs/hour',
    '50,000 eggs/hour (5-tier house)',
    '4.0 kW',
    '304 Stainless Steel & PP Belts',
    'Custom house length x multi-tier',
    'Variable',
    '380V / 50Hz 3-Phase',
    'Belgium',
    'Simultaneous collection from up to 5 cage tiers\nGentle PVC-coated flat belts minimize egg cracking\nAutomatic cross-conveyor transfers eggs to central grading line\nSynchronized belt speeds prevent egg pileup and breakage\nEasy-access inspection panels on all belt sections',
    'The AEC-5T Multi-Tier Automatic Egg Collection System is the high-capacity backbone of commercial layer farm operations. Eggs laid across up to five tiers of battery cages are continuously transported on smooth PVC-coated belts toward a central cross-conveyor, which delivers the eggs gently to the packing and grading hall. By eliminating manual egg collection, the system dramatically reduces labor costs, breakage rates, and the risk of contamination from human handling.',
    'Fixed', 35000.00, 2200.00, 0
),

-- EPE-4: Egg Tray Packer
(
    4, 1,
    'Automatic Egg Tray Packing Machine',
    'ETP-60',
    'Rotary Egg Tray Packer',
    '60 trays/minute',
    '60 trays/min (30-egg trays)',
    '2.2 kW',
    '304 Stainless Steel & Food-Grade Plastics',
    '1,800 x 1,000 x 1,600 mm',
    '380 kg',
    '220V / 50Hz 1-Phase',
    'Italy',
    'Packs 30-egg or 36-egg trays at up to 60 cycles per minute\nGentle gripper-cup egg transfer eliminates breakage during packing\nAutomatic tray feeder and stacking unit\nCompatible with pulp, plastic, and foam trays\nSingle-operator control via touchscreen panel',
    'The ETP-60 Automatic Egg Tray Packing Machine is the final step in a fully automated egg production line. Eggs arriving from the grader are placed gently into trays by vacuum gripper cups that eliminate shell cracking during transfer. The integrated automatic tray feeder and stacker ensure continuous operation with minimal operator intervention. At 60 trays per minute, the ETP-60 provides the throughput needed to keep pace with high-capacity grading lines while maintaining exceptional packing quality.',
    'Fixed', 19800.00, 1400.00, 0
);

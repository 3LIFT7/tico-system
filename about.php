<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_path = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | TICO - Innovative Poultry Solutions</title>
    <meta name="description" content="Learn about TICO, empowering poultry farmers with reliable, innovative machinery designed for efficiency and optimal flock health.">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="about.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="about-body">

<?php 
$path_prefix = '';
include_once 'includes/header.php'; 
?>

    <!-- 2. Hero Section (Styled like system page-title) -->
    <section class="page-title">
        <div class="container">
            <h1>About Our Company</h1>
            <p>Empowering poultry farmers with reliable, innovative machinery designed for maximum efficiency and optimal flock health.</p>
        </div>
    </section>

    <!-- 3. Our Mission Section -->
    <section class="about-mission">
        <div class="container">
            <div class="mission-grid">
                <div class="mission-image">
                    <img src="images/about_mission.png" alt="Modern Automated Poultry Facility">
                </div>
                <div class="mission-content">
                    <h2>Our Mission</h2>
                    <p>At TICO, our mission is to transform the agricultural landscape by enhancing farm productivity through cutting-edge automation. We believe that technology should serve both the farmer and the livestock.</p>
                    <p>We prioritize animal welfare by implementing systems that ensure a stress-free environment for flock growth. Our focus remains on delivering durable agricultural solutions that stand the test of time, helping farmers achieve sustainable growth and profitability.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Our Core Values Section -->
    <section class="about-values">
        <div class="container">
            <div style="text-align: center; margin-bottom: 60px;">
                <h2 style="font-size: 2.5rem;">Our Core Values</h2>
            </div>
            <div class="values-grid">
                <!-- Durability -->
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h3>Durability</h3>
                    <p>Our machinery is built to withstand the rigorous demands of industrial farming, ensuring long-term reliability and minimal downtime for your operations.</p>
                </div>
                <!-- Innovation -->
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-microchip"></i>
                    </div>
                    <h3>Innovation</h3>
                    <p>We continuously integrate the latest technological advancements to provide smarter, data-driven solutions that keep you ahead in a competitive market.</p>
                </div>
                <!-- Efficiency -->
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-bolt-lightning"></i>
                    </div>
                    <h3>Efficiency</h3>
                    <p>Every piece of equipment is optimized to reduce waste and energy consumption, maximizing your output while minimizing operational costs.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Footer Section (Using system global footer) -->
<?php include_once 'includes/footer.php'; ?>


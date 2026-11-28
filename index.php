<?php session_start(); ?>
<?php
require_once 'config/database.php';

// ── Representative photo per category (real product images) ────────────────
function tc_rep_image(PDO $pdo, string $categoryName): ?string {
    $s = $pdo->prepare(
        "SELECT p.image FROM products p
         JOIN categories c ON p.category_id = c.category_id
         WHERE c.category_name = ? AND p.is_hidden = 0
           AND p.image IS NOT NULL AND p.image <> ''
         ORDER BY p.is_featured DESC, p.product_id DESC LIMIT 1"
    );
    $s->execute([$categoryName]);
    $img = $s->fetchColumn();
    return $img ? 'images/products/' . $img : null;
}

$catData = [
    'egg' => [
        'name'  => 'Egg Production Equipment',
        'icon'  => 'fa-egg',
        'line'  => 'Automated laying, collection, and grading systems built for consistent throughput.',
        'img'   => tc_rep_image($pdo, 'Egg Production Equipment'),
    ],
    'slaughter' => [
        'name'  => 'Slaughtering Equipment',
        'icon'  => 'fa-drumstick-bite',
        'line'  => 'Processing and slaughter lines engineered for hygiene, yield, and uptime.',
        'img'   => tc_rep_image($pdo, 'Slaughtering Equipment'),
    ],
    'feeding' => [
        'name'  => 'Poultry Feeding Equipment',
        'icon'  => 'fa-bowl-food',
        'line'  => 'Precise feeding and watering lines that cut waste and support flock health.',
        'img'   => tc_rep_image($pdo, 'Poultry Feeding Equipment'),
    ],
];
$fallbackImg = 'images/about_mission.png';

// ── Featured products ───────────────────────────────────────────────────────
$featStmt = $pdo->prepare(
    "SELECT p.*, c.category_name FROM products p
     JOIN categories c ON p.category_id = c.category_id
     WHERE p.is_featured = 1 AND p.is_hidden = 0 ORDER BY p.product_id DESC LIMIT 8"
);
$featStmt->execute();
$featuredProducts = $featStmt->fetchAll();

$path_prefix = '';
$page_css = 'assets/css/home.css';
include_once 'includes/header.php';
?>

<div class="tc-home">

    <!-- ===================== HERO ===================== -->
    <section class="tc-hero">
        <video class="tc-hero__video" autoplay muted loop playsinline>
            <source src="videos/Untitled design (1).mp4" type="video/mp4">
        </video>
        <div class="tc-hero__scrim"></div>

        <div class="tc-shell">
            <div class="tc-hero__inner">
                <span class="tc-hero__eyebrow">Poultry engineering since 2010</span>
                <h1>Advanced poultry equipment<br>for operations that <span class="tc-hi">scale</span>.</h1>
                <p class="tc-hero__sub">
                    High-performance, sustainable machinery for egg production, processing,
                    and feeding, built to run hard and last.
                </p>
                <div class="tc-hero__cta">
                    <a href="categories.php" class="tc-btn">
                        Browse Equipment <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== CATEGORY BENTO ===================== -->
    <section class="tc-sec tc-sec--paper2">
        <div class="tc-shell">
            <div class="tc-head" data-reveal>
                <h2>Built for every stage of poultry production</h2>
                <p>
                    From the laying house to the processing floor, TICO supplies the equipment
                    that keeps modern poultry operations running at scale.
                </p>
            </div>

            <div class="tc-bento">
                <?php
                $i = 0;
                foreach ($catData as $slug => $cat):
                    $img = $cat['img'] ?: $fallbackImg;
                    $lead = ($i === 0) ? ' tc-cat--lead' : '';
                ?>
                <a href="categories.php?category=<?= $slug ?>" class="tc-cat<?= $lead ?>" data-reveal style="--tc-delay: <?= $i * 90 ?>ms;">
                    <img class="tc-cat__img" src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($cat['name']) ?>">
                    <div class="tc-cat__veil"></div>
                    <div class="tc-cat__body">
                        <span class="tc-cat__icon"><i class="fa-solid <?= $cat['icon'] ?>"></i></span>
                        <h3 class="tc-cat__name"><?= htmlspecialchars($cat['name']) ?></h3>
                        <p class="tc-cat__line"><?= htmlspecialchars($cat['line']) ?></p>
                        <span class="tc-cat__go">View range <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </a>
                <?php $i++; endforeach; ?>
            </div>
        </div>
    </section>

    <?php if (!empty($featuredProducts)): ?>
    <!-- ===================== FEATURED GRID ===================== -->
    <section class="tc-sec tc-sec--paper">
        <div class="tc-shell">
            <div class="tc-feat__top" data-reveal>
                <div class="tc-head">
                    <span class="tc-eyebrow">Featured equipment</span>
                    <h2>Top picks for your operation</h2>
                </div>
            </div>

            <div class="tc-grid">
                <?php foreach ($featuredProducts as $idx => $fp):
                    $imgSrc   = !empty($fp['image']) ? 'images/products/' . htmlspecialchars($fp['image']) : 'images/default-product.jpg';
                    $isRFQ    = ($fp['price_type'] === 'RFQ_Only');
                    $hasPrice = !$isRFQ && $fp['price'] > 0;
                ?>
                <a href="product.php?id=<?= $fp['product_id'] ?>" class="tc-card" data-reveal style="--tc-delay: <?= ($idx % 4) * 70 ?>ms;">
                    <div class="tc-card__media">
                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($fp['product_name']) ?>">
                        <span class="tc-card__tag"><?= htmlspecialchars($fp['category_name']) ?></span>
                    </div>
                    <div class="tc-card__body">
                        <?php if ($fp['model']): ?>
                            <span class="tc-card__model"><?= htmlspecialchars($fp['model']) ?></span>
                        <?php endif; ?>
                        <h3 class="tc-card__title"><?= htmlspecialchars($fp['product_name']) ?></h3>
                        <div class="tc-card__foot">
                            <?php if ($isRFQ): ?>
                                <span class="tc-card__quote">Request quote</span>
                            <?php elseif ($hasPrice): ?>
                                <span class="tc-card__price">SDG <?= number_format($fp['price'], 0) ?></span>
                            <?php else: ?>
                                <span class="tc-card__ask">Price on request</span>
                            <?php endif; ?>
                            <span class="tc-card__view">View details</span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="tc-feat__more" data-reveal>
                <a href="categories.php" class="tc-btn-ghost is-onlight">
                    Browse Equipment <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ===================== SERVICE SPLIT ===================== -->
    <section class="tc-sec tc-sec--paper2" id="services">
        <div class="tc-shell">
            <div class="tc-split">
                <div class="tc-split__media" data-reveal>
                    <a href="services.php">
                        <img src="images/service_poultry_maintenance.png" alt="TICO field service engineer maintaining poultry equipment">
                    </a>
                </div>
                <div class="tc-split__text" data-reveal style="--tc-delay: 90ms;">
                    <h2>Service that keeps you running</h2>
                    <p>
                        Reliable equipment is only half the job. Our local specialists handle
                        installation, preventative maintenance, and rapid troubleshooting so
                        your lines stay productive.
                    </p>
                    <p>
                        With a presence across six continents, we pair global engineering depth
                        with responsive, on-the-ground support. Wherever you operate, expert
                        help is close by.
                    </p>
                    <a href="services.php" class="tc-btn-ghost is-onlight">
                        Explore Services <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>

<script>
    (function () {
        var els = document.querySelectorAll('.tc-home [data-reveal]');
        if (!('IntersectionObserver' in window) || !els.length) {
            els.forEach(function (el) { el.classList.add('is-in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.18, rootMargin: '0px 0px -8% 0px' });
        els.forEach(function (el) { io.observe(el); });
    })();
</script>

<?php include_once 'includes/footer.php'; ?>

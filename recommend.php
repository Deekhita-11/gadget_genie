<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$username = htmlspecialchars($_SESSION['username']);
$userId   = (int)$_SESSION['user_id'];

// Get form data
$purpose     = $_REQUEST['purpose'] ?? '';
$budget      = $_REQUEST['budget'] ?? '';
$performance = $_REQUEST['performance'] ?? 'basic';
$gaming      = $_REQUEST['gaming'] ?? 'no';
$battery     = $_REQUEST['battery'] ?? 'balanced';
$portability = $_REQUEST['portability'] ?? 'sometimes';
$storage     = $_REQUEST['storage'] ?? '512';

// ─── Laptop Database (MySQL) ──────────────────────────────────────────
require_once 'db.php';

// Save user preference (backend design skill)
$p_esc = mysqli_real_escape_string($conn, $purpose);
$b_esc = mysqli_real_escape_string($conn, $budget);
$perf_esc = mysqli_real_escape_string($conn, $performance);
mysqli_query($conn, "INSERT INTO preferences (user_id, category, purpose, budget, performance) VALUES ($userId, 'laptop', '$p_esc', '$b_esc', '$perf_esc')");

$laptops = [];
$res_laptops = mysqli_query($conn, "SELECT * FROM laptops WHERE budget_tier <= '$b_esc' OR budget_tier = '$b_esc' ORDER BY price_num ASC");
if (!$res_laptops) {
    $res_laptops = mysqli_query($conn, "SELECT * FROM laptops");
}
if ($res_laptops) {
    while ($row = mysqli_fetch_assoc($res_laptops)) {
        $row['tags'] = array_map('trim', explode(',', $row['tags']));
        $row['price_num'] = (int)$row['price_num'];
        $row['portable']  = (bool)$row['portable'];
        $laptops[] = $row;
    }
}

// ─── Scoring Algorithm ─────────────────────────────────────────────
function scoreLaptop($laptop, $purpose, $budget, $performance, $gaming, $battery, $portability, $storage) {
    $score = 0;

    // Budget check (most important — 30 pts)
    if ($laptop['budget_tier'] === $budget) {
        $score += 30;
    } else {
        $tiers = ['low' => 1, 'mid' => 2, 'high' => 3, 'premium' => 4];
        if (isset($tiers[$budget]) && isset($tiers[$laptop['budget_tier']])) {
            if ($tiers[$laptop['budget_tier']] > $tiers[$budget]) {
                $score -= 20;
            } else {
                $score += 10; // under budget — still reward
            }
        }
    }

    // Purpose match (25 pts)
    if (in_array($purpose, $laptop['tags'])) $score += 25;

    // Performance match (15 pts)
    if ($laptop['perf_tier'] === $performance) $score += 15;
    elseif ($performance === 'medium' && $laptop['perf_tier'] === 'high') $score += 10;
    elseif ($performance === 'basic'  && $laptop['perf_tier'] !== 'high') $score += 8;

    // Gaming match (15 pts)
    if ($laptop['gaming_tier'] === $gaming) $score += 15;
    elseif ($gaming === 'casual' && $laptop['gaming_tier'] === 'high') $score += 8;

    // Battery preference (10 pts)
    if ($battery === 'battery') {
        $hrs = intval($laptop['battery_life']);
        if ($hrs >= 10) $score += 10;
        elseif ($hrs >= 7) $score += 6;
    } elseif ($battery === 'performance') {
        if ($laptop['perf_tier'] === 'high') $score += 10;
    } else {
        $score += 5; // balanced
    }

    // Portability (10 pts)
    if ($portability === 'yes'  && $laptop['portable'])  $score += 10;
    elseif ($portability === 'no' && !$laptop['portable']) $score += 5;
    elseif ($portability === 'sometimes') $score += 3;

    // Storage parsing
    $storageVal = $laptop['storage_spec'];
    $parsedStorage = (strpos($storageVal, 'TB') !== false)
        ? intval(preg_replace('/[^0-9]/', '', $storageVal)) * 1024
        : intval(preg_replace('/[^0-9]/', '', $storageVal));
    if ($storage === '1tb' && $parsedStorage >= 1000) $score += 5;
    elseif ($storage === '512' && $parsedStorage >= 512) $score += 5;
    elseif ($storage === '256' && $parsedStorage >= 256) $score += 5;
    if ($parsedStorage >= 1000) $score += 5;
    elseif ($parsedStorage >= 512) $score += 3;

    // RAM parsing
    $ramStr    = $laptop['ram'];
    $parsedRam = intval(preg_replace('/[^0-9]/', '', $ramStr));
    if ($parsedRam > 8) $score += ($parsedRam - 8) * 1.5;
    if (strpos($ramStr, 'DDR5') !== false) $score += 5;

    return $score;
}

// ─── Generate Reasons ─────────────────────────────────────────────
function generateLaptopReasons($laptop, $purpose, $budget, $performance, $gaming, $battery, $portability, $storage) {
    $reasons = [];
    $tiers = ['low' => 1, 'mid' => 2, 'high' => 3, 'premium' => 4];

    // Budget
    if ($laptop['budget_tier'] === $budget) {
        $reasons[] = "Fits your budget perfectly";
    } elseif (isset($tiers[$budget]) && isset($tiers[$laptop['budget_tier']]) && $tiers[$laptop['budget_tier']] < $tiers[$budget]) {
        $reasons[] = "Under budget — great value";
    }

    // Purpose
    $purposeNames = ['coding' => 'Coding', 'gaming' => 'Gaming', 'editing' => 'Video Editing', 'student' => 'Student use', 'office' => 'Office work'];
    if (in_array($purpose, $laptop['tags'])) {
        $reasons[] = "Ideal for " . ($purposeNames[$purpose] ?? $purpose);
    }

    // Performance
    if ($laptop['perf_tier'] === 'high') $reasons[] = "High-performance CPU";
    elseif ($laptop['perf_tier'] === 'medium') $reasons[] = "Balanced performance";

    // Gaming
    if ($gaming !== 'no' && $laptop['gaming_tier'] !== 'no') $reasons[] = "Gaming-capable GPU";

    // Battery
    $hrs = intval($laptop['battery_life']);
    if ($hrs >= 15) $reasons[] = "Exceptional battery life (" . $hrs . " hrs)";
    elseif ($hrs >= 10) $reasons[] = "All-day battery (" . $hrs . " hrs)";
    elseif ($battery === 'performance' && $laptop['perf_tier'] === 'high') $reasons[] = "Prioritises performance over battery";

    // Portability
    if ($portability === 'yes' && $laptop['portable']) $reasons[] = "Lightweight & portable";

    // DDR5
    if (strpos($laptop['ram'], 'DDR5') !== false) $reasons[] = "Latest DDR5 RAM";

    // 1TB storage
    $parsedStorage = (strpos($laptop['storage_spec'], 'TB') !== false)
        ? intval(preg_replace('/[^0-9]/', '', $laptop['storage_spec'])) * 1024
        : intval(preg_replace('/[^0-9]/', '', $laptop['storage_spec']));
    if ($parsedStorage >= 1000) $reasons[] = "1 TB+ fast SSD storage";

    return array_slice($reasons, 0, 4); // max 4 reasons
}

// ─── Category Tag Helper ───────────────────────────────────────────
function getLaptopCategoryTag($laptop) {
    $tag = $laptop['category_tag'] ?? '';
    if ($tag) return $tag;
    // Fallback auto-detect
    if ($laptop['gaming_tier'] === 'high') return 'Best for Gaming';
    $hrs = intval($laptop['battery_life']);
    if ($hrs >= 15) return 'Best Battery';
    if ($laptop['perf_tier'] === 'high') return 'Top Performance';
    return 'Best Value';
}

function getCategoryTagIcon($tag) {
    $map = [
        'Best for Gaming' => '🔥',
        'Best Battery'    => '🔋',
        'Top Performance' => '⚡',
        'Best for Students' => '💼',
        'Best for Coding' => '💻',
        'Best for Editing' => '🎬',
        'Best for Office'  => '🏢',
        'Best Value'       => '💰',
    ];
    return $map[$tag] ?? '⭐';
}

// Score and sort
$scored = [];
foreach ($laptops as $laptop) {
    $laptop['score']   = scoreLaptop($laptop, $purpose, $budget, $performance, $gaming, $battery, $portability, $storage);
    $laptop['reasons'] = generateLaptopReasons($laptop, $purpose, $budget, $performance, $gaming, $battery, $portability, $storage);
    $scored[] = $laptop;
}
usort($scored, fn($a, $b) => $b['score'] - $a['score']);

// Take top 3
$topPicks = array_slice($scored, 0, 3);

// Format labels
$purposeLabels = [
    'coding'  => 'Coding / Programming',
    'gaming'  => 'Gaming',
    'editing' => 'Video Editing',
    'student' => 'Student Use',
    'office'  => 'Office Work',
];
$budgetLabels = [
    'low'     => 'Under ₹40,000',
    'mid'     => '₹40,000 – ₹70,000',
    'high'    => '₹70,000 – ₹1,00,000',
    'premium' => 'Above ₹1,00,000',
];
$rankMeta = [
    ['label' => 'Top Pick',     'icon' => 'fa-trophy', 'cls' => 'rank-gold'],
    ['label' => 'Runner Up',    'icon' => 'fa-medal',  'cls' => 'rank-silver'],
    ['label' => 'Great Choice', 'icon' => 'fa-star',   'cls' => 'rank-bronze'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laptop Recommendations - Gadget Genie</title>
    <meta name="description" content="AI-powered laptop recommendations tailored to your budget, use case, and preferences.">
    <link rel="stylesheet" href="theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        function toggleThemeCheckbox() {
            const isChecked = document.getElementById("theme-toggle-check").checked;
            const newTheme = isChecked ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            document.getElementById("toggleText").textContent = isChecked ? 'Light' : 'Dark';
        }
    </script>
</head>
<body>
    <!-- Loading Overlay (hidden by default) -->
    <div class="loading-overlay" id="loadingOverlay" style="display:none;">
        <div class="loading-box">
            <div class="spinner"></div>
            <p class="loading-text">Finding your perfect laptop...</p>
        </div>
    </div>

    <div class="nav-bar">
        <div class="nav-left">
            <span class="nav-pill" style="border:none; background:transparent;">Hello, <?php echo $username; ?></span>
            <label class="theme-switch-wrapper">
                <input type="checkbox" id="theme-toggle-check" onchange="toggleThemeCheckbox()">
                <div class="theme-switch">
                    <div class="glass-ring"></div>
                    <div class="slider-text" id="toggleText">Dark</div>
                    <div class="slider-thumb">
                        <svg class="icon-moon" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 9 9c0-.46-.04-.92-.1-1.36a5.389 5.389 0 0 1-4.4 2.26 5.403 5.403 0 0 1-3.14-9.8c-.44-.06-.9-.1-1.36-.1z"/></svg>
                        <svg class="icon-sun" viewBox="0 0 24 24"><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>
                    </div>
                </div>
            </label>
        </div>
        <div class="nav-right">
            <a href="index.php" class="nav-pill"><i class="fas fa-arrow-left" style="margin-right:8px;"></i> Dashboard</a>
            <a href="logout.php" class="nav-pill" style="border-color:var(--accent-color); color:var(--accent-color);">Logout</a>
        </div>
    </div>

    <!-- Page Header -->
    <div class="hero-wrapper" style="height:120px; margin-top:10px;">
        <div class="hero-title title-top" style="font-size: 7rem; top:0;">YOUR</div>
        <div class="hero-title title-bottom" style="font-size: 7rem; bottom:-20px;">PICKS</div>
    </div>

    <!-- Summary Pill -->
    <div class="recommend-summary">
        Showing top picks for <strong><?php echo $purposeLabels[$purpose] ?? $purpose; ?></strong>
        &nbsp;·&nbsp; Budget: <strong><?php echo $budgetLabels[$budget] ?? $budget; ?></strong>
    </div>

    <!-- Recommendation Cards -->
    <div class="recommend-grid">
        <?php
        $brandColors = [
            'Acer'    => '#83B81A',
            'HP'      => '#0096D6',
            'Lenovo'  => '#E2231A',
            'ASUS'    => '#00539B',
            'MSI'     => '#FF0000',
            'Dell'    => '#007DB8',
            'MacBook' => '#6e6e73',
            'Apple'   => '#6e6e73',
        ];
        $brandIcons = [
            'Acer'    => 'fa-laptop',
            'HP'      => 'fa-laptop',
            'Lenovo'  => 'fa-laptop',
            'ASUS'    => 'fa-laptop-code',
            'MSI'     => 'fa-gamepad',
            'Dell'    => 'fa-laptop',
            'MacBook' => 'fa-apple-alt',
            'Apple'   => 'fa-apple-alt',
        ];
        $scores = array_column($topPicks, 'score');
        $maxScore = empty($scores) ? 1 : (max($scores) ?: 1);

        $compareIds = implode(',', array_column($topPicks, 'id'));
        $compareScores = implode(',', array_map(function($p) use ($maxScore) { return round(($p['score'] / $maxScore) * 10, 1); }, $topPicks));
        $masterCompareUrl = "gadget_compare.php?cat=laptop&ids=$compareIds&scores=$compareScores";

        foreach ($topPicks as $i => $pick):
            $brand      = explode(' ', $pick['name'])[0];
            $color      = $brandColors[$brand] ?? '#ff2a5f';
            $icon       = $brandIcons[$brand] ?? 'fa-laptop';
            $rank       = $rankMeta[$i] ?? $rankMeta[2];
            $normScore  = round(($pick['score'] / $maxScore) * 100);
            $catTag     = getLaptopCategoryTag($pick);
            $catIcon    = getCategoryTagIcon($catTag);
            $amazonUrl  = 'https://www.amazon.in/s?k=' . urlencode($pick['name']);
            $flipkartUrl = 'https://www.flipkart.com/search?q=' . urlencode($pick['name']);
        ?>
        <div class="rc-card" id="laptop-card-<?php echo $i; ?>" style="--brand:<?php echo $color; ?>">

            <!-- Rank Strip -->
            <div class="rc-rank-strip">
                <span class="rc-rank-badge <?php echo $rank['cls']; ?>">
                    <i class="fas <?php echo $rank['icon']; ?>"></i>
                    <?php echo $rank['label']; ?>
                </span>
                <span class="rc-category-tag"><?php echo $catIcon . ' ' . $catTag; ?></span>
                <div class="rc-brand-icon"><i class="fas <?php echo $icon; ?>"></i></div>
            </div>

            <div class="rc-body">
                <!-- Title -->
                <div class="rc-title-block">
                    <h3 class="rc-name"><?php echo htmlspecialchars($pick['name']); ?></h3>
                    <span class="rc-brand-chip"><?php echo $brand; ?></span>
                </div>

                <!-- Price -->
                <div class="rc-price-row">
                    <span class="rc-price live-price-val" data-base-price="<?php echo $pick['price_num']; ?>"><?php echo $pick['price']; ?></span>
                    <span class="rc-live-dot"><span class="pulse-dot"></span>Live</span>
                </div>

                <!-- Specs -->
                <ul class="rc-specs">
                    <li><span class="rc-sl"><i class="fas fa-microchip"></i> CPU</span><span class="rc-sv"><?php echo $pick['processor']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-memory"></i> RAM</span><span class="rc-sv"><?php echo $pick['ram']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-hdd"></i> Storage</span><span class="rc-sv"><?php echo $pick['storage_spec']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-tv"></i> Display</span><span class="rc-sv"><?php echo $pick['display']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-gamepad"></i> GPU</span><span class="rc-sv"><?php echo $pick['gpu']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-bolt"></i> Battery</span><span class="rc-sv"><?php echo $pick['battery_life']; ?></span></li>
                </ul>

                <!-- Why Recommended -->
                <?php if (!empty($pick['reasons'])): ?>
                <div class="rc-reasons">
                    <div class="rc-reasons-label"><i class="fas fa-magic"></i> Why recommended</div>
                    <div class="rc-reason-pills">
                        <?php foreach ($pick['reasons'] as $reason): ?>
                        <span class="rc-reason-pill"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($reason); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Match -->
                <div class="rc-match">
                    <div class="rc-match-top">
                        <span class="rc-match-label"><i class="fas fa-check-circle" style="color:#00c864; margin-right:4px;"></i> Matches <?php echo $normScore; ?>% of your preferences</span>
                    </div>
                    <div class="rc-match-track">
                        <div class="rc-match-fill" style="width:<?php echo $normScore; ?>%"></div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="rc-actions">
                    <a href="<?php echo $masterCompareUrl; ?>" class="rc-btn rc-btn-compare" id="compare-laptop-<?php echo $i; ?>">
                        <i class="fas fa-chart-bar"></i> Compare All
                    </a>
                    <a href="<?php echo $amazonUrl; ?>" target="_blank" rel="noopener"
                       class="rc-btn rc-btn-amazon" id="amazon-laptop-<?php echo $i; ?>">
                        <i class="fab fa-amazon"></i> Amazon
                    </a>
                    <a href="<?php echo $flipkartUrl; ?>" target="_blank" rel="noopener"
                       class="rc-btn rc-btn-flipkart" id="flipkart-laptop-<?php echo $i; ?>">
                        <i class="fas fa-shopping-bag"></i> Flipkart
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Search Again -->
    <div style="margin: 50px 0 80px; text-align: center; z-index: 20; position: relative;">
        <a href="index.php#searchSection" class="btn-accent" style="display:inline-block; width:auto;">Search Again</a>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    const checkBox = document.getElementById("theme-toggle-check");
    if (savedTheme === 'light') {
        checkBox.checked = true;
        document.getElementById("toggleText").textContent = 'Light';
    } else {
        checkBox.checked = false;
        document.getElementById("toggleText").textContent = 'Dark';
    }

    // Animate rc-cards in on load
    document.querySelectorAll('.rc-card').forEach((card, i) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(40px) scale(0.95)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0) scale(1)';
        }, 200 + i * 200);
    });

    // Animate reason pills
    document.querySelectorAll('.rc-reason-pill').forEach((pill, i) => {
        pill.style.opacity = '0';
        pill.style.transform = 'translateX(-10px)';
        pill.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        setTimeout(() => {
            pill.style.opacity = '1';
            pill.style.transform = 'translateX(0)';
        }, 600 + i * 100);
    });
});
</script>

<script>
// Live price fluctuation
setInterval(() => {
    const prices = document.querySelectorAll('.live-price-val');
    if (prices.length === 0) return;
    const numToUpdate = Math.floor(Math.random() * 2) + 1;
    for (let i = 0; i < numToUpdate; i++) {
        const idx = Math.floor(Math.random() * prices.length);
        const el  = prices[idx];
        const basePrice = parseInt(el.getAttribute('data-base-price'));
        if (!basePrice || isNaN(basePrice)) continue;
        const delta    = Math.floor(Math.random() * 300) - 150;
        const newPrice = basePrice + delta;
        const formatted = '₹' + newPrice.toLocaleString('en-IN');
        el.innerText = formatted;
        el.style.transition = 'none';
        if (delta > 0) {
            el.style.color = '#ff4d4d';
            el.innerHTML += ' <i class="fas fa-caret-up" style="font-size:0.8em"></i>';
        } else if (delta < 0) {
            el.style.color = '#00c864';
            el.innerHTML += ' <i class="fas fa-caret-down" style="font-size:0.8em"></i>';
        }
        setTimeout(() => {
            el.style.transition = 'color 0.8s ease';
            el.style.color = 'var(--text-color)';
            el.innerHTML = formatted;
        }, 1500);
    }
}, 3500);
</script>
</body>
</html>

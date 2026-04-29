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
$performance = $_REQUEST['performance'] ?? 'medium';
$camera_pref = $_REQUEST['camera'] ?? 'medium';
$battery     = $_REQUEST['battery'] ?? 'normal';
$storage     = $_REQUEST['storage'] ?? '128';
$brand       = $_REQUEST['brand'] ?? 'any';

// ─── Phone Database (MySQL) ────────────────────────────────────────
require_once 'db.php';

// Save user preference
$p_esc    = mysqli_real_escape_string($conn, $purpose);
$b_esc    = mysqli_real_escape_string($conn, $budget);
$perf_esc = mysqli_real_escape_string($conn, $performance);
$br_esc   = mysqli_real_escape_string($conn, $brand);
mysqli_query($conn, "INSERT INTO preferences (user_id, category, purpose, budget, performance, brand) VALUES ($userId, 'phone', '$p_esc', '$b_esc', '$perf_esc', '$br_esc')");

$phones = [];
$res_phones = mysqli_query($conn, "SELECT * FROM phones");
if ($res_phones) {
    while ($row = mysqli_fetch_assoc($res_phones)) {
        $row['tags'] = array_map('trim', explode(',', $row['tags']));
        $phones[] = $row;
    }
}

// ─── Scoring Function ──────────────────────────────────────────────
function scorePhone($phone, $purpose, $budget, $performance, $camera_pref, $battery, $storage, $brand_pref) {
    $score = 0;

    // Budget check (30 pts)
    if ($phone['budget_tier'] === $budget) {
        $score += 30;
    } else {
        $tiers = ['low' => 1, 'mid' => 2, 'high' => 3, 'premium' => 4];
        if (isset($tiers[$budget]) && isset($tiers[$phone['budget_tier']])) {
            if ($tiers[$phone['budget_tier']] > $tiers[$budget]) {
                $score -= 20;
            } else {
                $score += 8; // under budget
            }
        }
    }

    // Purpose Match (20 pts)
    if (in_array($purpose, $phone['tags'])) $score += 20;

    // Brand Match (15 pts)
    if ($brand_pref !== 'any' && $phone['brand'] === $brand_pref) $score += 15;

    // Performance Match (10 pts)
    if ($phone['perf_tier'] === $performance) $score += 10;
    elseif ($performance === 'high' && $phone['perf_tier'] === 'medium') $score += 5;

    // Camera Match (10 pts)
    if ($phone['camera_tier'] === $camera_pref) $score += 10;
    elseif ($camera_pref === 'high' && $phone['camera_tier'] === 'medium') $score += 5;

    // Battery (10 pts)
    if ($phone['battery_tier'] === $battery) $score += 10;
    $parsedBattery = intval(preg_replace('/[^0-9]/', '', $phone['battery_spec']));
    if ($parsedBattery >= 5000 && $battery === 'long') $score += 5;

    // Storage bonus
    $parsedStorage = intval(preg_replace('/[^0-9]/', '', $phone['storage_spec']));
    if ($parsedStorage >= 256) $score += 3;

    // RAM bonus
    $parsedRam = intval(preg_replace('/[^0-9]/', '', $phone['ram']));
    if ($parsedRam > 6) $score += ($parsedRam - 6) * 1.5;

    return $score;
}

// ─── Generate Reasons ─────────────────────────────────────────────
function generatePhoneReasons($phone, $purpose, $budget, $performance, $camera_pref, $battery, $brand_pref) {
    $reasons = [];
    $tiers = ['low' => 1, 'mid' => 2, 'high' => 3, 'premium' => 4];

    // Budget
    if ($phone['budget_tier'] === $budget) {
        $reasons[] = "Fits your budget perfectly";
    } elseif (isset($tiers[$budget]) && isset($tiers[$phone['budget_tier']]) && $tiers[$phone['budget_tier']] < $tiers[$budget]) {
        $reasons[] = "Under budget — great value";
    }

    // Purpose
    $purposeNames = ['gaming' => 'Gaming', 'camera' => 'Photography', 'social' => 'Social Media', 'basic' => 'Basic use', 'allrounder' => 'All-round use'];
    if (in_array($purpose, $phone['tags'])) {
        $reasons[] = "Perfect for " . ($purposeNames[$purpose] ?? $purpose);
    }

    // Brand match
    if ($brand_pref !== 'any' && $phone['brand'] === $brand_pref) {
        $reasons[] = "Matches your preferred brand";
    }

    // Camera
    if ($phone['camera_tier'] === 'high') $reasons[] = "Top-tier camera system";
    elseif ($camera_pref === 'high' && $phone['camera_tier'] === 'medium') $reasons[] = "Good camera quality";

    // Battery
    $parsedBattery = intval(preg_replace('/[^0-9]/', '', $phone['battery_spec']));
    if ($parsedBattery >= 5000) $reasons[] = "Massive " . $parsedBattery . "mAh battery";
    elseif ($phone['battery_tier'] === 'long') $reasons[] = "Long-lasting battery";

    // Performance
    if ($phone['perf_tier'] === 'high') $reasons[] = "Flagship-class performance";
    elseif ($phone['perf_tier'] === 'medium' && $performance === 'medium') $reasons[] = "Smooth everyday performance";

    // Storage
    $parsedStorage = intval(preg_replace('/[^0-9]/', '', $phone['storage_spec']));
    if ($parsedStorage >= 256) $reasons[] = $parsedStorage . " GB fast storage";

    return array_slice($reasons, 0, 4);
}

// ─── Category Tag Helper ───────────────────────────────────────────
function getPhoneCategoryTag($phone) {
    $tag = $phone['category_tag'] ?? '';
    if ($tag) return $tag;
    if ($phone['camera_tier'] === 'high') return 'Best Camera';
    if ($phone['perf_tier'] === 'high') return 'Top Gaming';
    $parsedBattery = intval(preg_replace('/[^0-9]/', '', $phone['battery_spec']));
    if ($parsedBattery >= 5000) return 'Best Battery';
    return 'Best Value';
}

function getPhoneCategoryTagIcon($tag) {
    $map = [
        'Best Camera'      => '📷',
        'Top Gaming'       => '🎮',
        'Best Battery'     => '🔋',
        'Best All-rounder' => '⭐',
        'Top Performance'  => '⚡',
        'Best Value'       => '💰',
    ];
    return $map[$tag] ?? '⭐';
}

// Calculate scores
$scored = [];
foreach ($phones as $phone) {
    $phone['score']   = scorePhone($phone, $purpose, $budget, $performance, $camera_pref, $battery, $storage, $brand);
    $phone['reasons'] = generatePhoneReasons($phone, $purpose, $budget, $performance, $camera_pref, $battery, $brand);
    $scored[] = $phone;
}
usort($scored, fn($a, $b) => $b['score'] - $a['score']);
$topPicks = array_slice($scored, 0, 3);

$purposeLabels = [
    'gaming'     => 'Gaming',
    'camera'     => 'Photography',
    'social'     => 'Social Media',
    'basic'      => 'Basic Use',
    'allrounder' => 'All-rounder',
];
$budgetLabels = [
    'low'     => 'Under ₹15,000',
    'mid'     => '₹15,000 – ₹30,000',
    'high'    => '₹30,000 – ₹60,000',
    'premium' => 'Above ₹60,000',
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
    <title>Phone Recommendations - Gadget Genie</title>
    <meta name="description" content="AI-powered phone recommendations tailored to your budget and usage preference.">
    <link rel="stylesheet" href="theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay" style="display:none;">
        <div class="loading-box">
            <div class="spinner"></div>
            <p class="loading-text">Finding your perfect phone...</p>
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
        <div class="hero-title title-top" style="font-size: 7rem; top:0;">MOBILE</div>
        <div class="hero-title title-bottom" style="font-size: 7rem; bottom:-20px;">PICKS</div>
    </div>

    <!-- Summary Pill -->
    <div class="recommend-summary">
        Recommended Phones for <strong><?php echo $purposeLabels[$purpose] ?? $purpose; ?></strong>
        &nbsp;·&nbsp; Budget: <strong><?php echo $budgetLabels[$budget] ?? $budget; ?></strong>
    </div>

    <!-- Recommendation Cards -->
    <div class="recommend-grid">
        <?php
        $brandColors = [
            'Redmi'   => '#FF6900',
            'Samsung' => '#1428A0',
            'Realme'  => '#F5C900',
            'OnePlus' => '#F5010C',
            'Nothing' => '#222222',
            'Google'  => '#4285F4',
            'iPhone'  => '#6e6e73',
            'Apple'   => '#6e6e73',
            'Poco'    => '#FFD500',
        ];
        $brandIcons = [
            'Redmi'   => 'fa-mobile-alt',
            'Samsung' => 'fa-mobile-alt',
            'Realme'  => 'fa-mobile-alt',
            'OnePlus' => 'fa-mobile-alt',
            'Nothing' => 'fa-mobile-screen',
            'Google'  => 'fa-mobile-alt',
            'iPhone'  => 'fa-mobile-alt',
            'Apple'   => 'fa-mobile-alt',
            'Poco'    => 'fa-gamepad',
        ];
        $scores = array_column($topPicks, 'score');
        $maxScore = empty($scores) ? 1 : (max($scores) ?: 1);

        $compareIds = implode(',', array_column($topPicks, 'id'));
        $compareScores = implode(',', array_map(function($p) use ($maxScore) { return round(($p['score'] / $maxScore) * 10, 1); }, $topPicks));
        $masterCompareUrl = "gadget_compare.php?cat=phone&ids=$compareIds&scores=$compareScores";

        foreach ($topPicks as $i => $pick):
            $brand       = explode(' ', $pick['name'])[0];
            $color       = $brandColors[$brand] ?? '#ff2a5f';
            $icon        = $brandIcons[$brand] ?? 'fa-mobile-alt';
            $rank        = $rankMeta[$i] ?? $rankMeta[2];
            $normScore   = round(($pick['score'] / $maxScore) * 100);
            $phonePrice  = intval(preg_replace('/[^0-9]/', '', $pick['price']));
            $catTag      = getPhoneCategoryTag($pick);
            $catIcon     = getPhoneCategoryTagIcon($catTag);
            $amazonUrl   = 'https://www.amazon.in/s?k=' . urlencode($pick['name']);
            $flipkartUrl = 'https://www.flipkart.com/search?q=' . urlencode($pick['name']);
        ?>
        <div class="rc-card" id="phone-card-<?php echo $i; ?>" style="--brand:<?php echo $color; ?>">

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
                    <span class="rc-price live-price-val" data-base-price="<?php echo $phonePrice; ?>"><?php echo $pick['price']; ?></span>
                    <span class="rc-live-dot"><span class="pulse-dot"></span>Live</span>
                </div>

                <!-- Specs -->
                <ul class="rc-specs">
                    <li><span class="rc-sl"><i class="fas fa-microchip"></i> Chip</span><span class="rc-sv"><?php echo $pick['processor']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-memory"></i> RAM</span><span class="rc-sv"><?php echo $pick['ram']; ?> / <?php echo $pick['storage_spec']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-camera"></i> Camera</span><span class="rc-sv"><?php echo $pick['camera']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-tv"></i> Display</span><span class="rc-sv"><?php echo $pick['display']; ?></span></li>
                    <li><span class="rc-sl"><i class="fas fa-bolt"></i> Battery</span><span class="rc-sv"><?php echo $pick['battery_spec']; ?></span></li>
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
                    <a href="<?php echo $masterCompareUrl; ?>" class="rc-btn rc-btn-compare" id="compare-phone-<?php echo $i; ?>">
                        <i class="fas fa-chart-bar"></i> Compare All
                    </a>
                    <a href="<?php echo $amazonUrl; ?>" target="_blank" rel="noopener"
                       class="rc-btn rc-btn-amazon" id="amazon-phone-<?php echo $i; ?>">
                        <i class="fab fa-amazon"></i> Amazon
                    </a>
                    <a href="<?php echo $flipkartUrl; ?>" target="_blank" rel="noopener"
                       class="rc-btn rc-btn-flipkart" id="flipkart-phone-<?php echo $i; ?>">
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
    function toggleThemeCheckbox() {
        const isChecked = document.getElementById("theme-toggle-check").checked;
        const newTheme = isChecked ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        document.getElementById("toggleText").textContent = isChecked ? 'Light' : 'Dark';
    }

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

        // Animate rc-cards in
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
        const delta    = Math.floor(Math.random() * 200) - 100;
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

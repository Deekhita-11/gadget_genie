<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$username = htmlspecialchars($_SESSION['username']);

// Get product info from URL params
$productName = $_GET['name'] ?? 'Unknown Product';
$productPrice = $_GET['price'] ?? '0';
$category = $_GET['category'] ?? 'laptop';

// Clean the product name for display
$displayName = htmlspecialchars($productName);

// Parse numeric price
$priceNum = intval(preg_replace('/[^0-9]/', '', $productPrice));

// ─── Platform Definitions ──────────────────────────────────────────
// Direct search links only — no fake prices. Users see real prices on each store.
$platforms = [
    [
        'name' => 'Amazon.in',
        'icon' => 'fab fa-amazon',
        'color' => '#FF9900',
        'color_bg' => 'rgba(255, 153, 0, 0.1)',
        'search_url' => 'https://www.amazon.in/s?k=' . urlencode($productName),
        'perks' => ['Free delivery with Prime', 'Easy 30-day returns', 'No-cost EMI available'],
    ],
    [
        'name' => 'Flipkart',
        'icon' => 'fas fa-shopping-bag',
        'color' => '#2874F0',
        'color_bg' => 'rgba(40, 116, 240, 0.1)',
        'search_url' => 'https://www.flipkart.com/search?q=' . urlencode($productName),
        'perks' => ['SuperCoins rewards', 'Exchange offers available', 'No-cost EMI options'],
    ],
    [
        'name' => 'Croma',
        'icon' => 'fas fa-store',
        'color' => '#00B140',
        'color_bg' => 'rgba(0, 177, 64, 0.1)',
        'search_url' => 'https://www.croma.com/search/?text=' . urlencode($productName),
        'perks' => ['In-store pickup available', 'Extended warranty options', 'Expert advice & demos'],
    ],
    [
        'name' => 'Reliance Digital',
        'icon' => 'fas fa-bolt',
        'color' => '#E31E25',
        'color_bg' => 'rgba(227, 30, 37, 0.1)',
        'search_url' => 'https://www.google.com/search?q=' . urlencode($productName . ' site:reliancedigital.in'),
        'perks' => ['ResQ service support', 'Store demos available', 'Quick local delivery'],
    ],
];

// Category display
$categoryLabel = ($category === 'phone' || $category === 'mobile') ? 'Phone' : 'Laptop';
$categoryIcon = ($category === 'phone' || $category === 'mobile') ? 'fas fa-mobile-alt' : 'fas fa-laptop';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy <?php echo $displayName; ?> - Gadget Genie</title>
    <meta name="description" content="Compare prices for <?php echo $displayName; ?> across Amazon, Flipkart, Croma and Reliance Digital. Find the best deal!">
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
    <!-- Navigation Bar -->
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
            <a href="javascript:history.back()" class="nav-pill" id="back-btn"><i class="fas fa-arrow-left" style="margin-right:8px;"></i> Back to Results</a>
            <a href="index.php" class="nav-pill" id="dashboard-btn"><i class="fas fa-home" style="margin-right:8px;"></i> Dashboard</a>
            <a href="logout.php" class="nav-pill" id="logout-btn" style="border-color:var(--accent-color); color:var(--accent-color);">Logout</a>
        </div>
    </div>

    <!-- Page Header -->
    <div class="hero-wrapper" style="height:120px; margin-top:10px;">
        <div class="hero-title title-top" style="font-size: 7rem; top:0;">WHERE</div>
        <div class="hero-title title-bottom" style="font-size: 7rem; bottom:-20px;">TO BUY</div>
    </div>

    <!-- Product Info Card -->
    <div class="compare-product-header" id="product-header">
        <div class="product-header-icon" style="background: rgba(255, 42, 95, 0.1); color: var(--accent-color);">
            <i class="<?php echo $categoryIcon; ?>"></i>
        </div>
        <div class="product-header-info">
            <h2 id="product-name"><?php echo $displayName; ?></h2>
            <div class="product-header-meta">
                <span class="meta-chip"><i class="fas fa-tag"></i> <?php echo $categoryLabel; ?></span>
                <span class="meta-chip price-chip"><i class="fas fa-rupee-sign"></i> Approx. ₹<?php echo number_format($priceNum); ?></span>
            </div>
        </div>
    </div>

    <!-- Info Banner -->
    <div class="compare-sort-info" id="sort-info">
        <i class="fas fa-search-dollar"></i>
        <span>Click on any store below to <strong>check the live price</strong> and buy directly. Compare across stores to find the best deal!</span>
    </div>

    <!-- Platform Cards Grid -->
    <div class="compare-grid" id="compare-grid">
        <?php foreach ($platforms as $index => $platform): ?>
        <div class="compare-card" id="platform-<?php echo $index; ?>">
            <div class="compare-card-header">
                <div class="platform-icon" style="background: <?php echo $platform['color_bg']; ?>; color: <?php echo $platform['color']; ?>;">
                    <i class="<?php echo $platform['icon']; ?>"></i>
                </div>
                <h3 style="color: <?php echo $platform['color']; ?>;"><?php echo $platform['name']; ?></h3>
            </div>

            <ul class="platform-perks">
                <?php foreach ($platform['perks'] as $perk): ?>
                <li>
                    <i class="fas fa-check" style="color: <?php echo $platform['color']; ?>;"></i>
                    <?php echo $perk; ?>
                </li>
                <?php endforeach; ?>
            </ul>

            <a href="<?php echo $platform['search_url']; ?>" target="_blank" rel="noopener noreferrer" 
               class="visit-store-btn" id="visit-<?php echo strtolower(str_replace(['.', ' '], '', $platform['name'])); ?>"
               style="background: <?php echo $platform['color']; ?>;">
                Search on <?php echo $platform['name']; ?> <i class="fas fa-external-link-alt"></i>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tip -->
    <div class="compare-disclaimer" id="disclaimer">
        <i class="fas fa-lightbulb" style="color: #FFD700;"></i>
        <p><strong>Tip:</strong> Open all 4 stores in separate tabs to quickly compare the live prices and find the cheapest deal for your <?php echo strtolower($categoryLabel); ?>.</p>
    </div>

    <!-- Back / Search Again -->
    <div style="margin: 40px 0 80px; text-align: center; z-index: 20; position: relative; display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
        <a href="javascript:history.back()" class="btn-accent" id="back-results-btn" style="display:inline-block; width:auto; background: transparent; border: 2px solid var(--accent-color); color: var(--accent-color);">
            <i class="fas fa-arrow-left" style="margin-right:8px;"></i> Back to Results
        </a>
        <a href="index.php" class="btn-accent" id="search-again-btn" style="display:inline-block; width:auto;">
            <i class="fas fa-search" style="margin-right:8px;"></i> New Search
        </a>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Apply saved theme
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

    // Staggered card entrance animation
    document.querySelectorAll('.compare-card').forEach((card, i) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(40px) scale(0.95)';
        card.style.transition = 'opacity 0.6s cubic-bezier(0.4, 0, 0.2, 1), transform 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0) scale(1)';
        }, 200 + i * 120);
    });

    // Product header slide-in
    const header = document.querySelector('.compare-product-header');
    if (header) {
        header.style.opacity = '0';
        header.style.transform = 'translateX(-30px)';
        header.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        setTimeout(() => {
            header.style.opacity = '1';
            header.style.transform = 'translateX(0)';
        }, 100);
    }
});
</script>

</body>
</html>

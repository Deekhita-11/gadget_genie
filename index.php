<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$username = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gadget Genie</title>
    <link rel="stylesheet" href="theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay" style="display:none;">
        <div class="loading-box">
            <div class="spinner"></div>
            <p class="loading-text" id="loadingText">Finding your perfect gadget...</p>
        </div>
    </div>

    <div class="app-container">
        <aside class="sidebar" id="mainSidebar">
            <div class="sidebar-logo">
                <i class="fas fa-magic"></i>
                <span>Gadget Genie</span>
            </div>

            <!-- User Profile -->
            <div class="user-profile">
                <div class="user-avatar" id="userAvatarInitial"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
                <div class="user-profile-info">
                    <span class="user-profile-name"><?php echo $username; ?></span>
                    <span class="user-profile-role">Explorer</span>
                </div>
            </div>
            
            <nav class="nav-group">
                <a href="javascript:void(0)" class="nav-link active" id="nav-overview" onclick="switchPanel('overview', this)">
                    <i class="fas fa-chart-line"></i>
                    <span>Overview</span>
                </a>
                <a href="javascript:void(0)" class="nav-link" id="nav-laptop" onclick="switchPanel('laptop-finder', this)">
                    <i class="fas fa-laptop"></i>
                    <span>Laptop Finder</span>
                </a>
                <a href="javascript:void(0)" class="nav-link" id="nav-phone" onclick="switchPanel('phone-finder', this)">
                    <i class="fas fa-mobile-alt"></i>
                    <span>Phone Finder</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <button class="sidebar-collapse-btn" onclick="toggleSidebar()" id="collapseBtn">
                    <i class="fas fa-chevron-left"></i>
                    <span>Collapse</span>
                </button>
                <a href="logout.php" class="nav-link" style="color: var(--accent-color)">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-left">
                    <p style="font-size: 1.3rem; color: var(--text-primary); margin: 0;"><strong>Welcome back, <?php echo $username; ?>!</strong></p>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 4px 0 0 0; font-weight: 500;">Gadget Genie - Turning Wishes into Smart Choices</p>
                </div>
                
                <div class="header-right">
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
            </header>

            <!-- Overview Panel -->
            <section id="overview" class="view-panel active">
                <div class="hero-wrapper" style="height: 350px;">
                    <div class="hero-title title-top" style="font-size: 10rem;">GADGET</div>
                    <img src="hero_laptop.png" class="device-img img-laptop" alt="Floating Laptop">
                    <img src="hero_iphone.png" class="device-img img-mobile" alt="Floating Mobile">
                    <div class="hero-title title-bottom" style="font-size: 10rem;">GENIE</div>
                </div>

                <div class="dashboard">
                    <div class="card">
                        <div class="card-icon" style="background: rgba(255, 42, 95, 0.1); color: var(--accent-color);">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <h3>120+</h3>
                        <p>Gadgets Found</p>
                    </div>
                    <div class="card">
                        <div class="card-icon" style="background: rgba(0, 200, 255, 0.1); color: #00c8ff;">
                            <i class="fas fa-mobile-screen"></i>
                        </div>
                        <h3>50+</h3>
                        <p>Mobiles Searched</p>
                    </div>
                    <div class="card">
                        <div class="card-icon" style="background: rgba(0, 255, 128, 0.1); color: #00ff80;">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <h3>70+</h3>
                        <p>Laptops Logged</p>
                    </div>
                </div>

                <div class="auth-container" style="margin-top: 50px; text-align: center; max-width: 100%;">
                    <h3>Quick Search</h3>
                    <div class="search-wrapper" style="margin: 20px auto 0;">
                        <input type="text" id="search" placeholder="Search for 'laptop' or 'mobile'..." onkeypress="handleKeyPress(event)">
                        <button class="btn-accent" onclick="quickSearch()">Search</button>
                    </div>
                </div>
            </section>

            <!-- Laptop Finder Panel -->
            <section id="laptop-finder" class="view-panel">
                <div class="auth-container" style="max-width: 800px; margin: 0 auto;">
                    <h3 class="auth-title">Laptop Recommendation Wizard</h3>
                    <form action="recommend.php" method="GET">
                        <input type="hidden" name="category" value="laptop">

                        <fieldset class="form-fieldset">
                            <legend>Usage & Budget</legend>
                            <label>What will you use the laptop for?</label>
                            <select name="purpose" required>
                                <option value="">Select</option>
                                <option value="coding">Coding / Programming</option>
                                <option value="gaming">Gaming</option>
                                <option value="editing">Video Editing</option>
                                <option value="student">Student Use</option>
                                <option value="office">Office Work</option>
                            </select>

                            <label>What is your budget?</label>
                            <select name="budget" required>
                                <option value="">Select</option>
                                <option value="low">Under ₹40,000</option>
                                <option value="mid">₹40,000 – ₹70,000</option>
                                <option value="high">₹70,000 – ₹1,00,000</option>
                                <option value="premium">Above ₹1,00,000</option>
                            </select>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>Performance</legend>
                            <label>Performance requirement?</label>
                            <select name="performance">
                                <option value="basic">Basic</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>

                            <label>Do you want gaming?</label>
                            <select name="gaming">
                                <option value="no">No</option>
                                <option value="casual">Casual Gaming</option>
                                <option value="high">High-end Gaming</option>
                            </select>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>Preferences</legend>
                            <label>What matters more?</label>
                            <select name="battery">
                                <option value="battery">Long Battery</option>
                                <option value="performance">High Performance</option>
                                <option value="balanced">Balanced</option>
                            </select>

                            <label>Will you carry it daily?</label>
                            <select name="portability">
                                <option value="yes">Yes (Lightweight)</option>
                                <option value="sometimes">Sometimes</option>
                                <option value="no">No</option>
                            </select>

                            <label>Storage needed?</label>
                            <select name="storage">
                                <option value="256">256 GB</option>
                                <option value="512">512 GB</option>
                                <option value="1tb">1 TB+</option>
                            </select>
                        </fieldset>

                        <button type="submit" class="btn-accent" style="margin-top:20px;">Generate Recommendation</button>
                    </form>
                </div>
            </section>

            <!-- Phone Finder Panel -->
            <section id="phone-finder" class="view-panel">
                <div class="auth-container" style="max-width: 800px; margin: 0 auto;">
                    <h3 class="auth-title">Phone Recommendation Wizard</h3>
                    <form action="phone_recommend.php" method="GET">
                        <input type="hidden" name="category" value="mobile">

                        <fieldset class="form-fieldset">
                            <legend>Usage & Budget</legend>
                            <label>What will you use the phone for?</label>
                            <select name="purpose" required>
                                <option value="">Select</option>
                                <option value="gaming">Gaming</option>
                                <option value="camera">Photography</option>
                                <option value="social">Social Media</option>
                                <option value="basic">Basic Use</option>
                                <option value="allrounder">All-rounder</option>
                            </select>

                            <label>What is your budget?</label>
                            <select name="budget" required>
                                <option value="">Select</option>
                                <option value="low">Under ₹15,000</option>
                                <option value="mid">₹15,000 – ₹30,000</option>
                                <option value="high">₹30,000 – ₹60,000</option>
                                <option value="premium">Above ₹60,000</option>
                            </select>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>Performance & Camera</legend>
                            <label>Performance requirement?</label>
                            <select name="performance">
                                <option value="basic">Basic</option>
                                <option value="medium">Medium</option>
                                <option value="high">High (Gaming)</option>
                            </select>

                            <label>How important is camera?</label>
                            <select name="camera">
                                <option value="low">Not important</option>
                                <option value="medium">Good camera</option>
                                <option value="high">Best camera</option>
                            </select>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>Specs & Brand</legend>
                            <label>Battery preference?</label>
                            <select name="battery">
                                <option value="normal">Normal</option>
                                <option value="long">Long battery</option>
                            </select>

                            <label>Storage needed?</label>
                            <select name="storage">
                                <option value="64">64 GB</option>
                                <option value="128">128 GB</option>
                                <option value="256">256 GB+</option>
                            </select>

                            <label>Preferred brand?</label>
                            <select name="brand">
                                <option value="any">No preference</option>
                                <option value="apple">Apple</option>
                                <option value="samsung">Samsung</option>
                                <option value="oneplus">OnePlus</option>
                                <option value="xiaomi">Xiaomi</option>
                                <option value="realme">Realme</option>
                            </select>
                        </fieldset>

                        <button type="submit" class="btn-accent" style="margin-top:20px;">Generate Recommendation</button>
                    </form>
                </div>
            </section>
        </main>
    </div>

<script>
function switchPanel(panelId, element) {
    document.querySelectorAll('.view-panel').forEach(p => p.classList.remove('active'));
    document.getElementById(panelId).classList.add('active');
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
    if (element) element.classList.add('active');
    if (panelId === 'overview') {
        setTimeout(chromaKeyDevices, 100);
    }
}

function toggleSidebar() {
    const sidebar = document.getElementById('mainSidebar');
    const main    = document.querySelector('.main-content');
    const isCollapsed = sidebar.classList.toggle('collapsed');
    main.classList.toggle('sidebar-collapsed', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed ? '1' : '0');
}

function quickSearch() {
    let value = document.getElementById("search").value.toLowerCase().trim();
    if (value === "laptop") {
        switchPanel('laptop-finder', document.querySelectorAll('.nav-link')[1]);
    } else if (value === "mobile" || value === "phone") {
        switchPanel('phone-finder', document.querySelectorAll('.nav-link')[2]);
    } else {
        alert("Try searching 'laptop' or 'mobile'");
    }
}

function handleKeyPress(e) {
    if (e.key === 'Enter') quickSearch();
}

// Loading spinner on form submit
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', (e) => {
        const category = form.querySelector('input[name="category"]')?.value || 'gadget';
        const text = category === 'laptop' ? 'Finding your perfect laptop...' : 'Scanning phones for you...';
        document.getElementById('loadingText').textContent = text;
        document.getElementById('loadingOverlay').style.display = 'flex';
    });
});

function toggleThemeCheckbox() {
    const isChecked = document.getElementById("theme-toggle-check").checked;
    const newTheme = isChecked ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    document.getElementById("toggleText").textContent = isChecked ? 'Light' : 'Dark';
}

function chromaKeyDevices() {
    const imgs = document.querySelectorAll('.device-img');
    imgs.forEach(imgElement => {
        // Only process if not already processed (data URL check)
        if (imgElement.src.startsWith('data:')) return;
        
        const processImg = () => {
            const canvas = document.createElement("canvas");
            const ctx = canvas.getContext("2d", { willReadFrequently: true });
            canvas.width = imgElement.naturalWidth;
            canvas.height = imgElement.naturalHeight;
            ctx.drawImage(imgElement, 0, 0);
            let frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
            let data = frame.data;
            for (let i = 0; i < data.length; i += 4) {
                let r = data[i], g = data[i + 1], b = data[i + 2];
                let dist = Math.sqrt(Math.pow(255 - r, 2) + Math.pow(0 - g, 2) + Math.pow(255 - b, 2));
                if (dist < 150) data[i + 3] = (dist / 150) * 255;
            }
            ctx.putImageData(frame, 0, 0);
            imgElement.src = canvas.toDataURL("image/png");
        };
        
        if (imgElement.complete && imgElement.naturalHeight !== 0) {
            processImg();
        } else {
            imgElement.addEventListener('load', processImg, { once: true });
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    chromaKeyDevices();
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    const checkBox = document.getElementById("theme-toggle-check");
    if (savedTheme === 'light') {
        checkBox.checked = true;
        document.getElementById("toggleText").textContent = 'Light';
    }
    // Restore sidebar collapsed state
    if (localStorage.getItem('sidebarCollapsed') === '1') {
        document.getElementById('mainSidebar').classList.add('collapsed');
        document.querySelector('.main-content').classList.add('sidebar-collapsed');
    }
});
</script>
</body>
</html>
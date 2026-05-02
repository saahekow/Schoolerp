<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">

<div class="logo"><img src="../../assets/images/logo.png" alt="Sunshine International School logo"><span>Sunshine International School</span></div>

<a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Dashboard</a>
<a href="results.php" class="<?php echo ($current_page == 'results.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Results</a>
<a href="profile.php" class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user"></i> Profile</a>
<a href="change_password.php" class="<?php echo ($current_page == 'change_password.php') ? 'active' : ''; ?>"><i class="fas fa-key"></i> Change Password</a>

<a href="../../logout.php" class="logout">&#8617; Logout</a>

</div>

<div class="mobile-overlay" id="mobileOverlay"></div>

<script>
(function() {
    const sidebar = document.querySelector(".sidebar");
    const mobileOverlay = document.getElementById("mobileOverlay");

    function getMobileBtn() {
        return document.getElementById("mobileMenuBtn");
    }

    function closeMobileSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove("active");
        if (mobileOverlay) mobileOverlay.classList.remove("active");
    }

    if (mobileOverlay) {
        mobileOverlay.addEventListener("click", closeMobileSidebar);
    }

    function applySavedTheme() {
        const isDark = localStorage.getItem("theme") === "dark";
        if (isDark) {
            document.body.classList.add("dark-mode");
        }
        const themeToggle = document.getElementById("themeToggle");
        if (themeToggle) {
            themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        }
    }

    applySavedTheme();

    function ensureFavicon() {
        if (!document.head) return;

        let favicon = document.querySelector('link[rel="icon"]');

        if (!favicon) {
            favicon = document.createElement("link");
            favicon.rel = "icon";
            document.head.appendChild(favicon);
        }

        favicon.type = "image/png";
        favicon.href = "../../assets/images/logo.png";
    }

    ensureFavicon();

    document.addEventListener("click", function(event) {
        const target = event.target;
        const mobileBtn = getMobileBtn();
        if (!sidebar || !mobileBtn) return;
        if (!sidebar.contains(target) && !mobileBtn.contains(target)) {
            if (sidebar.classList.contains("active")) {
                closeMobileSidebar();
            }
        }
    });
})();
</script>

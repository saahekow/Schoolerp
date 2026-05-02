<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">

<div class="logo"><img src="../../assets/images/logo.png" alt="Sunshine International School logo"><span>Sunshine International School</span></div>

<a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Dashboard</a>
<a href="attendance.php" class="<?php echo ($current_page == 'attendance.php') ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Attendance</a>
<a href="results.php" class="<?php echo ($current_page == 'results.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Results</a>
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

    document.addEventListener("DOMContentLoaded", function() {
        const messages = document.querySelectorAll(".toast, .notice-box, .warning-box");

        messages.forEach(function(message, index) {
            const delay = message.classList.contains("toast") ? 4000 : 8000;

            window.setTimeout(function() {
                message.classList.add("message-hidden");

                window.setTimeout(function() {
                    message.style.display = "none";
                }, 400);
            }, delay + (index * 150));
        });
    });
})();
</script>

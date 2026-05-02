<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">

<div class="logo"><img src="../../assets/images/logo.png" alt="Sunshine International School logo"><span>Sunshine International School</span></div>



<a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Dashboard</a>
<a href="students.php" class="<?php echo ($current_page == 'students.php') ? 'active' : ''; ?>"><i class="fas fa-user-graduate"></i> Students</a>
<a href="teachers.php" class="<?php echo ($current_page == 'teachers.php') ? 'active' : ''; ?>"><i class="fas fa-chalkboard-teacher"></i> Teachers</a>
<a href="assign_teacher.php" class="<?php echo ($current_page == 'assign_teacher.php') ? 'active' : ''; ?>"><i class="fas fa-user-check"></i> Assign Teacher</a>
<a href="classes.php" class="<?php echo ($current_page == 'classes.php') ? 'active' : ''; ?>"><i class="fas fa-school"></i> Classes</a>
<a href="subjects.php" class="<?php echo ($current_page == 'subjects.php') ? 'active' : ''; ?>"><i class="fas fa-book"></i> Subjects</a>
<a href="exams.php" class="<?php echo ($current_page == 'exams.php') ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> Exams</a>
<a href="grading_scales.php" class="<?php echo ($current_page == 'grading_scales.php') ? 'active' : ''; ?>">
<i class="fas fa-chart-line"></i> Grading Scales
</a>
<a href="attendance_overview.php" class="<?php echo ($current_page == 'attendance_overview.php') ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Attendance</a>
<a href="teacher_scheduler.php" class="<?php echo ($current_page == 'teacher_scheduler.php') ? 'active' : ''; ?>"><i class="fas fa-calendar"></i> Teacher Scheduler</a>
<a href="academic_years.php" class="<?php echo ($current_page == 'academic_years.php') ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Academic Years</a>
<a href="results.php" class="<?php echo ($current_page == 'results.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Results</a>
<a href="generate_report_card.php" class="<?php echo ($current_page == 'generate_report_card.php') ? 'active' : ''; ?>"><i class="fas fa-file-pdf"></i> Report Cards</a>
<a href="bulk_report_cards.php" class="<?php echo ($current_page == 'bulk_report_cards.php') ? 'active' : ''; ?>"><i class="fas fa-copy"></i> Bulk Reports</a>
<a href="fee_setup.php" class="<?php echo ($current_page == 'fee_setup.php') ? 'active' : ''; ?>"><i class="fas fa-coins"></i> Fee Setup</a>
<a href="promotion_dashboard.php" class="<?php echo ($current_page == 'promotion_dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-arrow-up"></i> Promotion</a>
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
        } else {
            document.body.classList.remove("dark-mode");
        }
        setThemeIcon(isDark);
    }

    function setThemeIcon(isDark) {
        const themeToggle = document.getElementById("themeToggle");
        if (themeToggle) {
            themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        }
    }

    function toggleTheme() {
        const isDark = document.body.classList.toggle("dark-mode");
        localStorage.setItem("theme", isDark ? "dark" : "light");
        setThemeIcon(isDark);
    }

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

    applySavedTheme();
    ensureFavicon();

    document.addEventListener("click", function(event) {
        if (event.target.closest && event.target.closest("#themeToggle")) {
            event.preventDefault();
            toggleTheme();
        }
    });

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

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sunshine International School</title>

<link rel="stylesheet" href="assets/css/landing.css?v=<?php echo filemtime(__DIR__ . '/assets/css/landing.css'); ?>">
<link rel="icon" type="image/png" href="assets/images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>

<header class="hero">

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <img src="assets/images/logo.png" class="logo">

        <h1>Sunshine International School</h1>

        <p class="motto">
            Excellence • Discipline • Integrity
        </p>

        <p class="about">
            Sunshine International School provides world-class education 
            from KG1 to JHS3. We cultivate academic excellence, leadership, 
            and strong moral values in a nurturing and inspiring environment.
        </p>

        <form action="views/auth/login.php" method="get" class="hero-buttons">
            <button type="submit" id="portalBtn" class="btn-primary">Enter School Portal</button>
        </form>

    </div>

</header>

<section class="features">

    <div class="feature">
        <h3>Academic Excellence</h3>
        <p>Structured curriculum designed to prepare students for global opportunities.</p>
    </div>

    <div class="feature">
        <h3>Modern Learning</h3>
        <p>Technology-driven teaching with continuous assessment and monitoring.</p>
    </div>

    <div class="feature">
        <h3>Character Building</h3>
        <p>Instilling leadership, discipline, and integrity in every learner.</p>
    </div>

</section>

<footer>
    © <?php echo date("Y"); ?> Sunshine International School. All rights reserved.
</footer>

<script>
const portalBtn = document.getElementById("portalBtn");

if(portalBtn){
    const goToPortal = () => {
        window.location.assign("views/auth/login.php");
    };

    portalBtn.addEventListener("click", function(){
        goToPortal();
    });

    portalBtn.addEventListener("touchstart", function(e){
        e.preventDefault();
        goToPortal();
    }, { passive:false });

    portalBtn.addEventListener("touchend", function(e){
        e.preventDefault();
        goToPortal();
    }, { passive:false });
}
</script>

</body>
</html>

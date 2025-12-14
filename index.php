<?php include 'includes/header.php'; ?>

<div class="hero">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Find Your Dream Job with AI</h1>
            <p class="hero-subtitle">SmartJob uses Machine Learning to match you with the perfect opportunities based on your skills and experience</p>
            <div class="hero-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn btn-primary btn-lg">Go to Dashboard</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary btn-lg">Get Started</a>
                    <a href="login.php" class="btn btn-secondary btn-lg">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<section class="features">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h3>1. Create Profile</h3>
                <p>Sign up and add your skills, experience, and preferences</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <h3>2. ML Analysis</h3>
                <p>Our AI analyzes your profile and matches it with available jobs</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <h3>3. Get Recommendations</h3>
                <p>Receive personalized job recommendations ranked by match score</p>
            </div>
        </div>
    </div>
</section>

<section class="methodology">
    <div class="container">
        <h2 class="section-title">Built with Design Thinking</h2>
        <div class="methodology-grid">
            <div class="methodology-card">
                <h3><i class="fas fa-mountain"></i> Hills</h3>
                <p>Clear problem statements focusing on user needs and outcomes</p>
            </div>
            <div class="methodology-card">
                <h3><i class="fas fa-users"></i> Sponsor Users</h3>
                <p>Real personas guiding our development decisions</p>
            </div>
            <div class="methodology-card">
                <h3><i class="fas fa-comments"></i> Playbacks</h3>
                <p>Continuous validation through user journey mapping</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
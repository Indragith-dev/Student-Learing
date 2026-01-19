<nav class="student-nav">
    <div class="nav-container">
        <div class="nav-brand">
            <div class="nav-brand-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h2>Dance Academy</h2>
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
            <li><a href="my_progress.php"><i class="fas fa-chart-bar"></i> My Progress</a></li>
            <li><a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
            <li>
                <span class="user-info">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($_SESSION['student_name']); ?>
                </span>
            </li>
            <li><a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</nav>
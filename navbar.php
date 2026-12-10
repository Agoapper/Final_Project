<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">Internship Platform</a>
        <div class="d-flex align-items-center gap-2">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (is_school()): ?>
                    <a href="students.php" class="btn btn-outline-light btn-sm">Students</a>
                    <a href="notifications.php" class="btn btn-outline-light btn-sm">Notifications</a>
                <?php endif; ?>

                <?php if (is_student()): ?>
                    <a href="notifications.php" class="btn btn-outline-light btn-sm">My Notifications</a>
                <?php endif; ?>

                <span class="text-white small">
                    <?= htmlspecialchars($_SESSION['email']) ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($_SESSION['role']) ?></span>
                </span>
                <a href="../logout.php" class="btn btn-danger btn-sm">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
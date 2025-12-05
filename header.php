<?php
ob_start();
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wear On - <?php echo isset($pageTitle) ? $pageTitle : 'Home'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali" rel="stylesheet">
</head>
<body>
    <!-- Top Promo Bar -->
    <div class="bg-dark text-white p-2 position-relative">
        <div class="container d-flex justify-content-between align-items-center">
            <div></div>
            <small class="text-center flex-grow-1 d-none d-lg-block">Sign up and get 20% off to your first order.</small>
            <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-2" aria-label="Close"></button>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="navbar navbar-expand-lg bg-light border-bottom">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold fs-3 text-dark" href="index.php">WEAR ON</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="dtf.php">DTF</a></li>
                    <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="wholesale.php">Wholesale</a></li>
                    <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="customize.php">Customize</a></li>
                </ul>
                <form class="d-flex me-3" role="search">
                    <input class="form-control me-2 border-0 rounded-pill shadow-sm" type="search" placeholder="Search for products..." aria-label="Search">
                </form>
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link text-dark fs-5" href="cart.php"><i class="bi bi-bag"></i></a></li>
                    <li class="nav-item">
                        <div class="dropdown">
                            <a class="nav-link text-dark fs-5 dropdown-toggle" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <?php if (isset($_SESSION['user_phone'])): ?>
                                    <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                    <li><a class="dropdown-item" href="order-history.php">Order History</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="login.php">Login</a></li>
                                    <li><a class="dropdown-item" href="register.php">Register</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </li>
                    <?php if (!isset($_SESSION['user_phone'])): ?>
                    <li class="nav-item">
                        <a href="register.php" class="btn btn-dark rounded-pill ms-2">Sign Up</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</body>
</html>
<?php ob_end_flush(); ?>
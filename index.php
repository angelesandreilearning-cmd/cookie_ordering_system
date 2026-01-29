<?php
session_start();
include 'includes/db.php';

// Add to Cart logic
if (isset($_GET['add'])) {
    $product_id = intval($_GET['add']);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += 1;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }

    // Redirect to cart page
    header("Location: cart.php");
    exit();
}

// Get total cart count
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cookie Ordering System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Promo Banner - Zoomed Out */
        .promo-banner {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 8px;
        }

        /* Product Card Image */
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }

        .card-title { font-size: 1.2rem; font-weight: bold; }
        .card-text { font-size: 1rem; }

        /* Search Bar */
        .search-bar { max-width: 400px; margin: auto; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .promo-banner { max-height: 220px; }
            .card-img-top { height: 180px; }
        }
        @media (max-width: 576px) {
            .promo-banner { max-height: 180px; }
            .card-img-top { height: 150px; }
            .card-title { font-size: 1rem; }
            .card-text { font-size: 0.9rem; }
        }
    </style>
</head>
<body>
<div class="container mt-4">

    <!-- View Cart Button -->
    <div class="text-end mb-3">
        <a href="cart.php" class="btn btn-warning">
            🛒 View Cart (<?php echo $cart_count; ?>)
        </a>
    </div>

    <!-- Promo Banner -->
    <div class="mb-4 text-center">
        <img src="assets/images/promo.png" class="img-fluid promo-banner" alt="Promo Banner">
    </div>

    <!-- Search Bar -->
    <form method="GET" class="mb-4 search-bar">
        <input type="text" name="search" class="form-control" placeholder="Search cookies...">
    </form>

    <!-- Product Cards -->
    <div class="row">
        <?php
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $query = "SELECT * FROM products WHERE name LIKE '%$search%' AND status='available'";
        $result = mysqli_query($conn, $query);

        if(mysqli_num_rows($result) > 0) {
            while($row = mysqli_fetch_assoc($result)) {
        ?>
        <div class="col-lg-4 col-md-6 col-sm-12 mb-4">
            <div class="card h-100">
                <img src="assets/images/<?php echo $row['image']; ?>" class="card-img-top" alt="<?php echo $row['name']; ?>">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?php echo $row['name']; ?></h5>
                    <p class="card-text">₱<?php echo number_format($row['price'],2); ?></p>
                    <a href="index.php?add=<?php echo $row['product_id']; ?>" class="btn btn-primary mt-auto">Add to Cart</a>
                </div>
            </div>
        </div>
        <?php 
            }
        } else {
            echo "<p class='text-center'>No products found.</p>";
        }
        ?>
    </div>

</div>
</body>
</html>

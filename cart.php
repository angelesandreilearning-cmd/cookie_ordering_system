<?php
session_start();
include 'includes/db.php';

// Update quantity
if(isset($_POST['update'])) {
    foreach($_POST['qty'] as $product_id => $quantity) {
        if($quantity <= 0) {
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
    }
}

// Remove single item
if(isset($_GET['remove'])) {
    $remove_id = $_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
}

// Get total items in cart
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Cart</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2 class="mb-4">🛒 My Cart (<?php echo $cart_count; ?> items)</h2>

    <?php if(isset($_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
        <!-- FORM ONLY FOR UPDATING QUANTITY -->
        <form method="POST">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Cookie</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total = 0;
                    foreach($_SESSION['cart'] as $product_id => $qty):
                        $query = "SELECT * FROM products WHERE product_id = $product_id";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        $subtotal = $row['price'] * $qty;
                        $total += $subtotal;
                    ?>
                    <tr>
                        <td><?php echo $row['name']; ?></td>
                        <td>₱<?php echo number_format($row['price'],2); ?></td>
                        <td>
                            <input type="number" name="qty[<?php echo $product_id; ?>]" value="<?php echo $qty; ?>" class="form-control" min="0">
                        </td>
                        <td>₱<?php echo number_format($subtotal,2); ?></td>
                        <td>
                            <a href="cart.php?remove=<?php echo $product_id; ?>" class="btn btn-danger btn-sm">Remove</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td colspan="2"><strong>₱<?php echo number_format($total,2); ?></strong></td>
                    </tr>
                </tbody>
            </table>
            <div class="mb-3 d-flex flex-wrap gap-2">
                <!-- UPDATE CART BUTTON -->
                <button type="submit" name="update" class="btn btn-primary">Update Cart</button>
            </div>
        </form>

        <!-- CHECKOUT & CONTINUE SHOPPING (OUTSIDE FORM) -->
        <div class="mb-3 d-flex flex-wrap gap-2">
            <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
            <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
        </div>

    <?php else: ?>
        <p>Your cart is empty.</p>
        <a href="index.php" class="btn btn-primary">Go Shopping</a>
    <?php endif; ?>
</div>
</body>
</html>

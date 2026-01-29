<?php
session_start();
include 'includes/db.php';

// GCash QR image (admin can replace anytime)
$gcash_qr = "assets/images/gcash_qr.jpg";

// Redirect if cart is empty
if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit();
}

$message = "";

// Handle form submission
if(isset($_POST['place_order'])) {
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $payment_method = $_POST['payment_method'];
    $total = 0;

    // Calculate total
    foreach($_SESSION['cart'] as $product_id => $qty) {
        $query = "SELECT price FROM products WHERE product_id=$product_id";
        $result = mysqli_query($conn, $query);
        $row = mysqli_fetch_assoc($result);
        $total += $row['price'] * $qty;
    }

    // Handle GCash proof upload if selected
    $proof_image = NULL;
    if($payment_method == 'GCash' && isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] == 0) {
        $target_dir = "assets/images/gcash_proofs/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $proof_image = time() . "_" . basename($_FILES["proof_image"]["name"]);
        move_uploaded_file($_FILES["proof_image"]["tmp_name"], $target_dir . $proof_image);
    }

    // Insert into orders table
    $stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_name, phone, address, notes, payment_method, total, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    mysqli_stmt_bind_param($stmt, "sssssd", $customer_name, $phone, $address, $notes, $payment_method, $total);
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($conn);

    // Insert order items
    foreach($_SESSION['cart'] as $product_id => $qty) {
        $query = "SELECT price FROM products WHERE product_id=$product_id";
        $result = mysqli_query($conn, $query);
        $row = mysqli_fetch_assoc($result);
        $subtotal = $row['price'] * $qty;

        $stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, subtotal) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiid", $order_id, $product_id, $qty, $subtotal);
        mysqli_stmt_execute($stmt);
    }

    // Clear cart
    unset($_SESSION['cart']);

    $message = "✅ Order placed successfully! Your Order ID is #$order_id";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout - Cookie Ordering System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2 class="mb-4">📝 Checkout</h2>

    <?php if($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <a href="index.php" class="btn btn-primary">Back to Home</a>
    <?php else: ?>
        <!-- Display Cart Items -->
        <div class="mb-4">
            <h4>Your Order:</h4>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Cookie</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $total = 0;
                foreach($_SESSION['cart'] as $product_id => $qty):
                    $query = "SELECT * FROM products WHERE product_id=$product_id";
                    $result = mysqli_query($conn, $query);
                    $row = mysqli_fetch_assoc($result);
                    $subtotal = $row['price'] * $qty;
                    $total += $subtotal;
                ?>
                    <tr>
                        <td><?php echo $row['name']; ?></td>
                        <td>₱<?php echo number_format($row['price'],2); ?></td>
                        <td><?php echo $qty; ?></td>
                        <td>₱<?php echo number_format($subtotal,2); ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td><strong>₱<?php echo number_format($total,2); ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Checkout Form -->
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="customer_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes (optional)</label>
                <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Payment Method</label>
                <select name="payment_method" class="form-select" id="payment_method" required onchange="toggleProof()">
                    <option value="Cash">Cash</option>
                    <option value="GCash">GCash</option>
                </select>
            </div>

            <!-- GCash QR + proof upload -->
            <div class="mb-3" id="gcash_qr_div" style="display:none;">
                <p>Scan this QR to pay via GCash:</p>
                <img src="<?php echo $gcash_qr; ?>" class="img-fluid" alt="GCash QR" style="max-width:300px;">
                <label class="form-label mt-2">Upload your payment proof (optional)</label>
                <input type="file" name="proof_image" class="form-control" accept="image/*">
            </div>

            <button type="submit" name="place_order" class="btn btn-success">Place Order</button>
        </form>
    <?php endif; ?>
</div>

<script>
// Show/Hide QR div
function toggleProof() {
    var method = document.getElementById("payment_method").value;
    var div = document.getElementById("gcash_qr_div");
    div.style.display = (method === "GCash") ? "block" : "none";
}

// Show QR on page load if GCash selected
window.addEventListener('DOMContentLoaded', (event) => {
    toggleProof();
});
</script>
</body>
</html>

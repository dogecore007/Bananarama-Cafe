<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['remove_item'])) {
    $index_to_remove = intval($_GET['remove_item']);
    
    if (isset($_SESSION['cart'][$index_to_remove])) {
        unset($_SESSION['cart'][$index_to_remove]);
        
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        
        $_SESSION['cart_message'] = "Item successfully removed from cart.";
    } else {
        $_SESSION['cart_message'] = "Error: Item not found in cart.";
    }
    
    header('Location: cart.php'); 
    exit();
}


if (isset($_GET['id'], $_GET['name'], $_GET['price'])) {
    $item_id = intval($_GET['id']);
    $item_name = htmlspecialchars($_GET['name']);
    $item_price = floatval($_GET['price']);

    $new_item = [
        'id' => $item_id,
        'name' => $item_name,
        'price' => $item_price,
    ];

    $_SESSION['cart'][] = $new_item;

    $_SESSION['cart_message'] = htmlspecialchars($item_name) . " was added to your cart!";
    
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bananarama Café Cart</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5d4037;
            --secondary-color: #795548;
            --highlight-color: #FFEB3B;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.95);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);
            border-radius: 12px;
            border: 3px solid var(--primary-color);
        }

        h1 {
            font-family: 'IM Fell English SC', serif;
            color: var(--primary-color);
            font-size: 3.5em;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--secondary-color);
            color: white;
            font-size: 1.1em;
        }

        tfoot td {
            background-color: #f9f9f9;
            font-weight: bold;
            font-size: 1.2em;
            border-top: 2px solid var(--primary-color);
        }

        .action-link {
            color: #D32F2F;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.2s;
        }

        .action-link:hover {
            color: #F44336;
        }

        .checkout-button, .back-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 10px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.2s;
        }

        .checkout-button {
            background-color: var(--highlight-color);
            color: var(--primary-color);
            border: 2px solid var(--highlight-color);
        }

        .checkout-button:hover {
            background-color: #FDD835;
        }

        .back-button {
            background-color: var(--secondary-color);
            color: white;
        }

        .back-button:hover {
            background-color: #6d4c41;
        }

        .empty-cart-message {
            padding: 20px;
            font-size: 1.2em;
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛒 Your Bananarama Cart</h1>

        <?php if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
            <table>
                <thead>
                    <tr>
                        <th>Drink Name</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $total = 0; ?>
                    <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>₱<?php echo number_format($item['price'], 2); ?></td>
                            <td><a href="cart.php?remove_item=<?php echo $index; ?>" class="action-link">Remove</a></td>
                        </tr>
                        <?php $total += $item['price']; ?>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total:</td>
                        <td>₱<?php echo number_format($total, 2); ?></td>
                    </tr>
                </tfoot>
            </table>
            <a href="checkout.php" class="checkout-button">Proceed to Checkout</a>
        <?php else: ?>
            <p class="empty-cart-message">Your cart is currently empty. Time to get chill!</p>
        <?php endif; ?>

        <a href="index.php" class="back-button">Continue Shopping</a>
    </div>
</body>
</html>
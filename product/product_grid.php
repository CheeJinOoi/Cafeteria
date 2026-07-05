<?php foreach ($arr as $p): ?>
    <?php
    $cart = get_cart();
    $id   = $p->product_id;
    $unit = $cart[$id] ?? 0;
    ?>
    <div class="product">
        <?php if (!$_user): ?>
            <div class="login-prompt">
                <div>
                    🔒 Sign in to order<br>
                    <a href="/user/login.php">Login Now</a>
                </div>
            </div>
        <?php endif ?>
        
        <?php if ($p->status != 'Available'): ?>
            <div class="unavailable-overlay">
                <div class="unavailable-text">Unavailable</div>
            </div>
        <?php endif ?>
        
        <img src="/image/<?= $p->photo ?>" data-get="/product/detail.php?id=<?= $id ?>">
        
        <div class="product-info">
            <div class="product-name"><?= $p->product_name ?></div>
            <div class="product-price">RM <?= $p->price ?></div>
            
            <?php if ($_user && $_user->role == 'student'): ?>
                <form method="post" class="add-to-cart-form">
                    <?= html_hidden('id', $id) ?>
                    <div class="quantity-selector">
                        <button type="button" class="qty-btn qty-minus">−</button>
                        <select name="unit" class="qty-input">
                            <?php 
                            $max_qty = min(10, (int) $p->availability);
                            for ($i = 0; $i <= $max_qty; $i++): 
                            ?>
                                <option value="<?= $i ?>" <?= $unit == $i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor ?>
                        </select>
                        <button type="button" class="qty-btn qty-plus">+</button>
                    </div>
                    <button type="submit" class="add-to-cart-btn">🛒 ADD</button>
                </form>
            <?php endif ?>
        </div>
        
        <?php if ($_user && ($_user->role == 'admin' || $_user->role == 'staff')): ?>
            <form method="post" action="updatestatus.php" class="status-form">
                <?= html_hidden('id', $id) ?>
                <select name="status">
                    <option value="Available" <?= $p->status == 'Available' ? 'selected' : '' ?>>Available</option>
                    <option value="Unavailable" <?= $p->status == 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                </select>
            </form>
        <?php endif ?>
    </div>
<?php endforeach ?>

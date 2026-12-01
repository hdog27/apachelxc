<?php
// Update the price and Stripe Payment Link together when the guide is ready.
$SHOP_PRICE = '$9.99 USD';
$STRIPE_PAYMENT_LINK = 'https://buy.stripe.com/28E9AU3m30KS6aveXu8bS00';

require_once __DIR__ . '/includes/metadata.php';
$current_page = 'shop';
$page_title = 'Shop | hmax.space';
$page_description = 'The Homelab Build Guide from hmax.space.';
$page_css = 'content-wide.css';
$body_class = 'wide-content-page shop-page';
require __DIR__ . '/includes/header.php';
?>
<main class="card">
  <header class="page-credential-layout shop-heading">
    <div class="page-credential-copy">
      <h1>Shop</h1>
      <p class="shop-tagline">Everything you need to copy my build and make your own.</p>
    </div>
    <?php require __DIR__ . '/includes/csap-badge.php'; ?>
  </header>

  <section class="shop-product" aria-labelledby="product-title">
    <h2 id="product-title">Homelab Build Guide</h2>
    <p class="shop-description">Full parts list (cables/hardware/software), 3D print files, &amp; suggested substitutions.</p>
    <div class="shop-purchase">
      <p class="shop-price"><?= htmlspecialchars($SHOP_PRICE, ENT_QUOTES, 'UTF-8') ?></p>
      <?php if ($STRIPE_PAYMENT_LINK !== ''): ?>
        <a class="nav-btn shop-buy" href="<?= htmlspecialchars($STRIPE_PAYMENT_LINK, ENT_QUOTES, 'UTF-8') ?>">Buy the guide</a>
      <?php else: ?>
        <button class="nav-btn shop-buy" type="button" disabled>Coming soon</button>
      <?php endif; ?>
    </div>
    <p class="shop-questions">Questions about what’s included? <a href="/contact">Get in touch</a>.</p>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

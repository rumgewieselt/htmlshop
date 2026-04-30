<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cur = $order['currency'];
$statusOptions = ['pending_payment', 'paid', 'processing', 'shipped', 'complete', 'cancelled'];
?>
<div class="admin-page">
  <a href="/admin/orders" class="btn btn--ghost btn--sm">&larr; Back to orders</a>

  <h1 class="admin-page__title"><?= $e($order['order_number']) ?></h1>

  <?php if (!empty($flash['success'])): ?>
    <shop-alert type="success"><?= $e($flash['success']) ?></shop-alert>
  <?php endif; ?>
  <?php if (!empty($flash['error'])): ?>
    <shop-alert type="error"><?= $e($flash['error']) ?></shop-alert>
  <?php endif; ?>

  <div class="admin-order-layout">
    <div class="admin-order-main">

      <section class="admin-section">
        <h2>Order Items</h2>
        <table class="admin-table">
          <thead>
            <tr><th>Product</th><th>Variant</th><th>Qty</th><th>Unit price</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td><?= $e($item['product_slug']) ?></td>
                <td><?= $e($item['variant_key'] ?? '—') ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= $e(Product::formatPrice((float) $item['unit_gross'], $cur)) ?></td>
                <td><?= $e(Product::formatPrice((float) $item['unit_gross'] * (int) $item['quantity'], $cur)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="4">Subtotal (net)</td><td><?= $e(Product::formatPrice((float) $order['subtotal_net'], $cur)) ?></td></tr>
            <tr><td colspan="4">VAT</td><td><?= $e(Product::formatPrice((float) $order['vat_amount'], $cur)) ?></td></tr>
            <tr><td colspan="4">Shipping</td><td><?= $e(Product::formatPrice((float) $order['shipping_amount'], $cur)) ?></td></tr>
            <tr><td colspan="4"><strong>Total</strong></td><td><strong><?= $e(Product::formatPrice((float) $order['total_gross'], $cur)) ?></strong></td></tr>
          </tfoot>
        </table>
      </section>

      <section class="admin-section">
        <h2>Address</h2>
        <?php $addr = $order['billing_address']; ?>
        <?php if ($addr): ?>
          <address>
            <?= $e($addr['name']) ?><br>
            <?= $e($addr['line1']) ?><br>
            <?php if ($addr['line2']): ?><?= $e($addr['line2']) ?><br><?php endif; ?>
            <?= $e($addr['postcode']) ?> <?= $e($addr['city']) ?><br>
            <?= $e(strtoupper($addr['country'])) ?>
          </address>
        <?php else: ?><p>—</p><?php endif; ?>
      </section>

      <?php if ($order['notes']): ?>
        <section class="admin-section">
          <h2>Notes</h2>
          <p><?= nl2br($e($order['notes'])) ?></p>
        </section>
      <?php endif; ?>

    </div>

    <aside class="admin-order-sidebar">

      <!-- Update status -->
      <section class="admin-section">
        <h2>Status</h2>
        <form method="POST" action="/admin/orders/<?= (int) $order['id'] ?>">
          <input type="hidden" name="action" value="update_status">
          <?= Csrf::field() ?>
          <select name="status" class="input">
            <?php foreach ($statusOptions as $s): ?>
              <option value="<?= $e($s) ?>" <?= $order['status'] === $s ? 'selected' : '' ?>>
                <?= $e($s) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn--primary btn--sm">Update status</button>
        </form>
      </section>

      <!-- Add note -->
      <section class="admin-section">
        <h2>Add note</h2>
        <form method="POST" action="/admin/orders/<?= (int) $order['id'] ?>">
          <input type="hidden" name="action" value="add_note">
          <?= Csrf::field() ?>
          <textarea name="note" class="input" rows="3" placeholder="Internal note…"><?= $e($order['notes'] ?? '') ?></textarea>
          <button type="submit" class="btn btn--secondary btn--sm">Save note</button>
        </form>
      </section>

      <!-- Send shipping email -->
      <section class="admin-section">
        <h2>Send shipping email</h2>
        <form method="POST" action="/admin/orders/<?= (int) $order['id'] ?>">
          <input type="hidden" name="action" value="send_shipping_email">
          <?= Csrf::field() ?>
          <div class="field">
            <label class="field__label" for="tracking">Tracking reference (optional)</label>
            <input type="text" id="tracking" name="tracking" class="input" placeholder="123456789">
          </div>
          <button type="submit" class="btn btn--secondary btn--sm">Send &amp; mark shipped</button>
        </form>
      </section>

      <!-- Customer info -->
      <section class="admin-section">
        <h2>Customer</h2>
        <p><?= $e($order['email']) ?></p>
        <p><?= $e(strtoupper($order['country'])) ?> / <?= $e($order['language']) ?> / <?= $e($order['currency']) ?></p>
        <p>Ordered: <?= $e(date('d M Y H:i', strtotime($order['created_at']))) ?></p>
      </section>

    </aside>
  </div>
</div>

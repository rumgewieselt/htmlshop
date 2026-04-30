<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusOptions = ['', 'pending_payment', 'paid', 'processing', 'shipped', 'complete', 'cancelled'];
?>
<div class="admin-page">
  <h1 class="admin-page__title">Orders</h1>

  <form method="GET" action="/admin/orders" class="admin-filters">
    <label for="status-filter">Filter by status:</label>
    <select id="status-filter" name="status" class="input">
      <?php foreach ($statusOptions as $s): ?>
        <option value="<?= $e($s) ?>" <?= ($status ?? '') === $s ? 'selected' : '' ?>>
          <?= $s === '' ? 'All statuses' : $e($s) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn--secondary">Filter</button>
  </form>

  <?php if (empty($orders)): ?>
    <p>No orders found.</p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Order</th>
          <th>Email</th>
          <th>Country</th>
          <th>Status</th>
          <th>Total</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><a href="/admin/orders/<?= (int) $order['id'] ?>"><?= $e($order['order_number']) ?></a></td>
            <td><?= $e($order['email']) ?></td>
            <td><?= $e(strtoupper($order['country'])) ?></td>
            <td><span class="admin-status admin-status--<?= $e($order['status']) ?>"><?= $e($order['status']) ?></span></td>
            <td><?= $e(Product::formatPrice((float) $order['total_gross'], $order['currency'])) ?></td>
            <td><?= $e(date('d M Y', strtotime($order['created_at']))) ?></td>
            <td><a href="/admin/orders/<?= (int) $order['id'] ?>" class="btn btn--secondary btn--sm">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

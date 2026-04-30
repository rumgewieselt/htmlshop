<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="admin-page">
  <h1 class="admin-page__title">Dashboard</h1>

  <div class="admin-stats">
    <div class="admin-stat">
      <span class="admin-stat__value"><?= $totalOrders ?></span>
      <span class="admin-stat__label">Total orders</span>
    </div>
    <div class="admin-stat">
      <span class="admin-stat__value"><?= $pendingCount ?></span>
      <span class="admin-stat__label">Pending payment</span>
    </div>
    <div class="admin-stat">
      <span class="admin-stat__value"><?= $e(Product::formatPrice($totalRevenue, 'EUR')) ?></span>
      <span class="admin-stat__label">Total revenue</span>
    </div>
  </div>

  <h2>Recent Orders</h2>
  <?php if (empty($recentOrders)): ?>
    <p>No orders yet.</p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Order</th>
          <th>Email</th>
          <th>Status</th>
          <th>Total</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td><a href="/admin/orders/<?= (int) $order['id'] ?>"><?= $e($order['order_number']) ?></a></td>
            <td><?= $e($order['email']) ?></td>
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

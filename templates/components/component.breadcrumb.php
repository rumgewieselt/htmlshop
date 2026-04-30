<?php declare(strict_types=1);
// $breadcrumbs = [['label' => string, 'url' => string|null], ...]
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (empty($breadcrumbs)) { return; }
?>
<shop-breadcrumb>
  <nav aria-label="Breadcrumb">
    <ol class="breadcrumb__list" role="list">
      <?php foreach ($breadcrumbs as $i => $crumb): ?>
        <li class="breadcrumb__item">
          <?php if ($crumb['url'] !== null && $i < count($breadcrumbs) - 1): ?>
            <a href="<?= $e($crumb['url']) ?>" class="breadcrumb__link"><?= $e($crumb['label']) ?></a>
          <?php else: ?>
            <span class="breadcrumb__current" aria-current="page"><?= $e($crumb['label']) ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </nav>
</shop-breadcrumb>

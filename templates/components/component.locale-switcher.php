<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<details class="locale-switcher">
  <summary class="locale-switcher__trigger" aria-label="Change country or language">
    <span class="locale-switcher__current">
      <?= $e(strtoupper($country)) ?> / <?= $e(LANGUAGE_NAMES[$language] ?? $language) ?>
    </span>
    <span class="locale-switcher__arrow" aria-hidden="true">▾</span>
  </summary>
  <div class="locale-switcher__panel">
    <fieldset class="locale-switcher__group">
      <legend class="locale-switcher__group-label">Country</legend>
      <ul class="locale-switcher__list" role="list">
        <?php foreach (SUPPORTED_COUNTRIES as $c): ?>
          <li>
            <a href="<?= $e($router->url('', $c, $language)) ?>"
               class="locale-switcher__option <?= $c === $country ? 'locale-switcher__option--active' : '' ?>"
               <?= $c === $country ? 'aria-current="true"' : '' ?>>
              <?= $e(COUNTRY_NAMES[$c] ?? $c) ?>
              <span class="locale-switcher__currency"><?= $e(CURRENCY_MAP[$c]) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </fieldset>
    <fieldset class="locale-switcher__group">
      <legend class="locale-switcher__group-label">Language</legend>
      <ul class="locale-switcher__list" role="list">
        <?php foreach (SUPPORTED_LANGUAGES as $l): ?>
          <li>
            <a href="<?= $e($router->url('', $country, $l)) ?>"
               class="locale-switcher__option <?= $l === $language ? 'locale-switcher__option--active' : '' ?>"
               <?= $l === $language ? 'aria-current="true"' : '' ?>>
              <?= $e(LANGUAGE_NAMES[$l] ?? $l) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </fieldset>
  </div>
</details>

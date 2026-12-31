<?php $board = marketPrices(); ?>
<section class="wrap inner workspace prices">
    <div class="row-between page-title">
        <h1>Wholesale prices</h1>
        <a class="text-link" href="<?= MARKET_SOURCE ?>" target="_blank" rel="noopener">Kalimati Market Board <?= icon('external-link') ?></a>
    </div>
    <p class="board-date"><?= icon('chart-column-big') ?> Kathmandu · <?= escape($board['date']) ?></p>
    <p>Use Kalimati’s wholesale rates in rupees as a reference. Local prices can vary by district, grade and quantity.</p>
    <?php if ($board['cached']): ?>
        <div class="notice"><?= icon('clock-3') ?>The latest report was empty or unavailable. Showing the last saved report.</div>
    <?php endif ?>
    <div class="board-tools">
        <label><?= icon('search') ?><input type="search" id="commodity" placeholder="Search in English or Nepali" aria-label="Find a commodity"></label>
        <div class="board-switch" hidden>
            <button type="button" aria-pressed="true" data-display="table">Table</button>
            <button type="button" aria-pressed="false" data-display="chart"><?= icon('chart-column-big') ?> Compare averages</button>
        </div>
    </div>
    <div class="row-between board-count">
        <small id="matches" role="status"><?= count($board['prices']) ?> commodities</small>
        <label id="compare-unit" hidden>Compare per
            <select aria-label="Compare prices per unit">
                <?php foreach (array_unique(array_column($board['prices'], 2)) as $unit): ?>
                    <option value="<?= escape($unit) ?>"><?= escape($unit) ?></option>
                <?php endforeach ?>
            </select>
        </label>
    </div>
    <div class="list">
        <table>
            <thead><tr><th>Commodity</th><th>Unit</th><th>Min</th><th>Max</th><th>Average</th></tr></thead>
            <tbody>
                <?php foreach ($board['prices'] as [$name, $local, $unit, $low, $high, $average]): ?>
                    <tr data-unit="<?= escape($unit) ?>" data-average="<?= $average ?>">
                        <th scope="row"><?= escape($name) ?><small lang="ne"><?= escape($local) ?></small><small class="mobile-unit">per <?= escape($unit) ?></small></th>
                        <td><?= escape($unit) ?></td>
                        <td><?= number($low) ?></td><td><?= number($high) ?></td>
                        <td><div class="average"><meter min="0" max="<?= max(1, $average) ?>" value="<?= $average ?>" aria-hidden="true"></meter><span><?= number($average) ?></span></div></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <p class="empty" hidden>No matching commodities. Try a shorter name.</p>
    </div>
</section>

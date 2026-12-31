<dl class="farm-details">
    <div><dt>Farm location</dt><dd><?= escape($application['locality']) ?>, <?= escape($application['farm_district']) ?></dd></div>
    <div><dt>Farm products</dt><dd><?= escape($application['products']) ?></dd></div>
    <div><dt><?= escape(VERIFICATION_METHODS[$application['method']]) ?></dt><dd><?= escape($application['evidence']) ?></dd></div>
    <div><dt>Submitted</dt><dd><?= messageTime($application['submitted_at']) ?></dd></div>
</dl>

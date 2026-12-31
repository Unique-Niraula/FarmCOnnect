<?php
$kind = get('kind');
if (!in_array($kind, $target['kinds'], true)) {
    $kind = $target['kinds'][0];
}
?>
<section class="wrap narrow inner moderation-detail">
    <a class="back" href="<?= escape($target['back']) ?>"><?= icon('arrow-left') ?>Back</a>
    <div class="paper">
        <h1><?= CASE_TYPES[$kind] ?></h1>
        <p><?= escape($target['label']) ?></p>
        <?php if (count($target['kinds']) > 1): ?>
            <nav class="actions moderation-block" aria-label="Report type">
                <?php foreach ($target['kinds'] as $type): ?>
                    <a class="chip <?= $kind === $type ? 'selected' : '' ?>" <?= $kind === $type ? 'aria-current="page"' : '' ?>
                       href="?<?= escape(http_build_query(['page'=>'report','source'=>get('source'),'id'=>$id,'kind'=>$type])) ?>"><?= CASE_TYPES[$type] ?></a>
                <?php endforeach ?>
            </nav>
        <?php endif ?>
        <form class="stack moderation-block" method="post">
            <?= csrfField() ?><input type="hidden" name="action" value="report">
            <input type="hidden" name="kind" value="<?= $kind ?>">
            <label>Reason <select name="reason" required><option value="">Choose a reason</option><?= options(REPORT_REASONS[$kind], post('reason')) ?></select></label>
            <label>What happened? <textarea name="details" rows="5" maxlength="1000" required><?= escape(post('details')) ?></textarea></label>
            <small>FarmConnect staff review your report. You can follow its status in your moderation inbox. <a class="text-link" href="?page=guide#marketplace-rules">Marketplace rules</a></small>
            <button class="button">Send report</button>
        </form>
    </div>
</section>

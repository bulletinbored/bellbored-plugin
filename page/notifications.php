<?php
if (!function_exists('bellbored_render_notification')) {
    /**
     * Core notifications store their e-mail HTML body in the message column.
     * Render only safe inline formatting so the page never shows raw tags.
     * Messages that are already plain text are escaped normally.
     */
    function bellbored_render_notification(string $message): string
    {
        if (!preg_match('/<(?:p|br|div|strong|b|em|i|code|a|ul|ol|li|h[1-6]|blockquote)\b[^>]*>/i', $message)) {
            return escape($message);
        }

        $html = preg_replace(
            '#<\s*/?\s*(?:p|div|br|li|ul|ol|h[1-6]|blockquote|tr|td|th)\b[^>]*>#i',
            ' ',
            $message
        );
        $html = strip_tags($html, '<strong><b><em><i><code><s><del>');
        $html = preg_replace('/<(strong|b|em|i|code|s|del)\b[^>]*>/i', '<$1>', $html);

        return trim(preg_replace('/\s+/u', ' ', $html));
    }
}
include __DIR__.'/../../../views/header.php'; render_header(t('notifications')); ?>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('home') ?>"><?= t('all_discussions') ?></a></li>
            <li class="breadcrumb-item active"><?= t('notifications') ?></li>
        </ol>
    </nav>

    <h1 class="page-title mb-3"><i class="fas fa-bell me-2"></i><?= t('notifications') ?></h1>

    <?php if (!empty($notifications ?? [])): ?>
        <form method="POST" action="<?= url('notifications') ?>" class="text-end mb-3">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="do" value="mark_all_read">
            <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-check-double me-1"></i><?= escape(pt('bellbored', 'mark_all_read')) ?></button>
        </form>
    <?php endif; ?>

    <?php if (empty($notifications ?? [])): ?>
        <div class="card">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-bell-slash fa-2x mb-3"></i>
                <p class="mb-0"><?= escape(pt('bellbored', 'no_notifications_yet')) ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="list-group">
                <?php foreach ($notifications as $n):
                    $nDate = $n['created_at'] ?? '';
                    $nFormattedDate = $nDate ? date('M j, Y H:i', strtotime($nDate)) : '';
                    $nLabel = $n['title'] ?: notification_label($n);
                    if (preg_match('/^[a-z_]+$/', $nLabel) && t($nLabel) !== $nLabel) {
                        $nLabel = t($nLabel);
                    }
                    $nMessage = $n['message'] ?? '';
                    if (preg_match('/^[a-z_]+$/', $nMessage) && t($nMessage) !== $nMessage) {
                        $nMessage = t($nMessage);
                    }
                ?>
                    <div class="list-group-item <?= $n['is_read'] ? '' : 'list-group-item-warning' ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1"><?= escape($nLabel) ?></h6>
                                <?php if ($nMessage !== '' && $nMessage !== $nLabel): ?>
                                    <p class="mb-1 small text-muted"><?= bellbored_render_notification($nMessage) ?></p>
                                <?php endif; ?>
                            <small class="text-muted"><i class="fas fa-clock me-1"></i><?= escape($nFormattedDate) ?></small>
                        </div>
                        <div class="ms-3">
                            <?php if ($n['link']): ?>
                                <a href="<?= escape($n['link']) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt me-1"></i><?= escape(pt('bellbored', 'view')) ?></a>
                            <?php endif; ?>
                            <?php if (!$n['is_read']): ?>
                                <form method="POST" action="<?= url('notifications') ?>" class="d-inline" data-confirm="Mark as read?">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                    <input type="hidden" name="do" value="mark_read">
                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-check me-1"></i><?= escape(pt('bellbored', 'mark_read')) ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php render_footer();
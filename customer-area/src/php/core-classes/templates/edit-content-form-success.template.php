<?php /**
 * Template version: 3.0.1
 * Template zone: frontend
 *
 * -= 3.0.1 =-
 * - Escape displayed values (security hardening)
 *
 * -= 3.0.0 =-
 * - Initial version
 */ ?>

<?php /** @var string $title */ ?>
<?php /** @var string $message */ ?>
<?php /** @var array $actions */ ?>

<div class="panel panel-default">
    <div class="panel-heading">
        <span class="panel-title"><?php echo wp_kses_post($title); ?></span>
    </div>
    <div class="panel-menu">
        <?php foreach ($actions as $a) : ?>
            <a href="<?php echo esc_url($a['url']); ?>" type="button" class="btn btn-sm btn-default">
                <?php if (!empty($a['icon'])) : ?>
                    <span class="<?php echo esc_attr($a['icon']); ?> pr-sm"></span>&nbsp;
                <?php endif; ?>
                <?php echo wp_kses_post($a['title']); ?>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="panel-body">
        <?php echo wp_kses_post(wpautop($message)); ?>
    </div>
</div>



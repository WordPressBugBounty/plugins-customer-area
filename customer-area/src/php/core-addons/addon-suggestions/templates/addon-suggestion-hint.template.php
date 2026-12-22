<?php /** Template version: 1.0.0 */ ?>
<?php
if ( !defined('ABSPATH')) exit;

/**
 * @var string $hint           Hint id
 * @var array  $addon          Catalog entry of the suggested add-on
 * @var string $title          Plain text
 * @var string $text           Plain text
 * @var string $learn_more_url Escaped URL
 * @var string $dismiss_url    Escaped URL
 * @var bool   $is_notice      Printed among the admin notices
 */
?>
<div class="cuar-addon-hint<?php echo $is_notice ? ' notice' : ''; ?>" data-hint="<?php echo esc_attr($hint); ?>">
    <span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
    <div>
        <p><strong><?php echo esc_html($title); ?></strong> <?php echo esc_html($text); ?></p>
        <p class="cuar-addon-hint-actions">
            <a href="<?php echo esc_url($learn_more_url); ?>" target="_blank" rel="noopener"><?php
                /* translators: %s: add-on name */
                printf(esc_html__('Learn more about %s', 'cuar'), esc_html($addon['name'])); ?></a>
            <a href="<?php echo esc_url($dismiss_url); ?>" class="cuar-addon-hint-dismiss"><?php esc_html_e("Don't show again", 'cuar'); ?></a>
        </p>
    </div>
</div>

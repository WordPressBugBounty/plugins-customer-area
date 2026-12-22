<?php /** Template version: 2.0.0
 *
 * -=2.0.0=-
 * - Add-ons suggested from how the site uses WP Customer Area, bundle, page builder compatibility, catalog by family
 *
 */ ?>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var CUAR_AddonSuggestionsAddOn $cuar_suggestions */
$cuar_suggestions = cuar_addon( 'addon-suggestions' );
$cuar_all_addons_url = cuar_site_url( '/addons', false, array( 'utm_campaign' => 'a3-dashboard', 'utm_content' => 'catalog' ) );

if ( ! $cuar_suggestions || ! $cuar_suggestions->can_show() ) : ?>
	<p style="text-align: center;"><a href="<?php echo esc_url( $cuar_all_addons_url ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Click here to show all add-ons', 'cuar' ); ?></a></p>
	<?php
	return;
endif;

$cuar_suggestions->print_assets();
$cuar_recommendations = $cuar_suggestions->get_recommendations( 3 );
$cuar_bundle          = $cuar_suggestions->get_bundle_suggestion();
$cuar_builder         = $cuar_suggestions->get_builder_suggestion();
?>

<?php if ( ! empty( $cuar_recommendations ) ) : ?>
	<h2><?php esc_html_e( 'Recommended for your site', 'cuar' ); ?></h2>
	<p><?php esc_html_e( 'Based on how you use WP Customer Area. Computed on your site: nothing is sent to us.', 'cuar' ); ?></p>

	<div class="cuar-addon-cards">
		<?php foreach ( $cuar_recommendations as $cuar_addon_id => $cuar_rec ) : ?>
			<div class="cuar-addon-card">
				<span class="cuar-addon-reason"><?php echo esc_html( $cuar_rec['reason'] ); ?></span>
				<h3><?php echo esc_html( $cuar_rec['name'] ); ?></h3>
				<p><?php echo esc_html( $cuar_rec['pitch'] ); ?></p>
				<p><a href="<?php echo esc_url( $cuar_rec['url'] ); ?>" class="button button-primary" target="_blank" rel="noopener"><?php esc_html_e( 'See the add-on', 'cuar' ); ?></a></p>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( $cuar_bundle ) : ?>
	<div class="cuar-addon-banner">
		<div>
			<strong><?php
				/* translators: %d: number of add-ons of the bundle not installed yet */
				printf( esc_html__( 'You are missing %d of the 4 add-ons of the Client Portal Essentials bundle', 'cuar' ), (int) $cuar_bundle['missing'] ); ?></strong>
			<p><?php esc_html_e( 'Additional Owner Types, Enhanced Files, Notifications and Authentication Forms, for less than buying them one by one.', 'cuar' ); ?></p>
		</div>
		<a href="<?php echo esc_url( $cuar_bundle['url'] ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'See the bundle', 'cuar' ); ?></a>
	</div>
<?php endif; ?>

<?php if ( $cuar_builder ) : ?>
	<div class="cuar-addon-banner">
		<div>
			<strong><?php
				/* translators: %s: page builder name (Elementor, Divi) */
				printf( esc_html__( '%s detected on your site.', 'cuar' ), esc_html( $cuar_builder['builder'] ) ); ?></strong>
			<p><?php echo esc_html( $cuar_builder['pitch'] ); ?></p>
		</div>
		<a href="<?php echo esc_url( $cuar_builder['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $cuar_builder['name'] ); ?> &rarr;</a>
	</div>
<?php endif; ?>

<h2><?php esc_html_e( 'All add-ons', 'cuar' ); ?></h2>
<div class="cuar-addon-groups">
	<?php foreach ( $cuar_suggestions->get_catalog_groups() as $cuar_group => $cuar_names ) : ?>
		<div class="cuar-addon-group">
			<strong><?php echo esc_html( $cuar_group ); ?></strong>
			<ul>
				<?php foreach ( $cuar_names as $cuar_name ) : ?>
					<li><?php echo esc_html( $cuar_name ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</div>

<p style="text-align: center;"><a href="<?php echo esc_url( $cuar_all_addons_url ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Browse all add-ons and bundles on wp-customerarea.com', 'cuar' ); ?></a></p>

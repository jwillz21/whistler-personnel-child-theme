<?php
/**
 * Job listing in the loop.
 *
 * This template can be overridden by copying it to yourtheme/job_manager/content-job_listing.php.
 *
 * @see         https://wpjobmanager.com/document/template-overrides/
 * @author      Automattic
 * @package     wp-job-manager
 * @category    Template
 * @since       1.0.0
 * @version     1.34.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

global $post;

// Defense in depth: the listings query in get_job_listings() already excludes password-protected
// posts and the AJAX/RSS dispatchers gate on browse capability, but theme overrides of this
// template would bypass those checks. Re-assert here so any direct WP_Query consumer that picks
// up this template can't surface protected or capability-restricted listings.
if ( post_password_required( $post ) || ! job_manager_user_can_view_job_listing( $post->ID ) ) {
	return;
}
?>

<?php
/** get wage info */
$salary_min = get_post_meta( $post->ID, '_job_salary_min', true );
$salary_max = get_post_meta( $post->ID, '_job_salary_max', true );
$salary_unit = strtolower(get_post_meta( $post->ID, '_job_salary_unit', true ));

if ( $salary_min !== '' && $salary_max !== '' ) {
	$salary_display = "$" . number_format( (float) $salary_min ) . " - $" . number_format( (float) $salary_max ) . " per " . $salary_unit;
} elseif ( $salary_min !== '' ) {
	$salary_display = "$" . number_format( (float) $salary_min ) . " per " . $salary_unit;
} elseif ( $salary_max !== '' ) {
	$salary_display = "$" . number_format( (float) $salary_max ) . " per " . $salary_unit;
} else {
	$salary_display = "";
}
//else {
	//$salary_display = "Salary not specified";
//}

?>
<li <?php job_listing_class(); ?> data-longitude="<?php echo esc_attr( $post->geolocation_long ); ?>" data-latitude="<?php echo esc_attr( $post->geolocation_lat ); ?>">
	<a href="<?php the_job_permalink(); ?>">
		<?php the_company_logo(); ?>
		<div class="position">
			<h3><?php wpjm_the_job_title(); ?></h3>
			<div class="company">
				<p class="job-listing-wage" style="margin-bottom: 0px;font-size:16px;line-height:1.1;"><?php echo esc_html( $salary_display ); ?></p>
				<?php the_company_tagline( '<span class="tagline" style="margin-left: 0px;font-size:16px;margin-top: 0px; line-height:1.1;">', '</span>' ); ?>
			</div>
		</div>
		<div class="location">
			<?php the_job_location( false ); ?>
		</div>
		<ul class="meta">
			<?php do_action( 'job_listing_meta_start' ); ?>

			<?php if ( get_option( 'job_manager_enable_types' ) ) { ?>
				<?php $types = wpjm_get_the_job_types(); ?>
				<?php if ( ! empty( $types ) ) : foreach ( $types as $type ) : ?>
					<li class="job-type <?php echo esc_attr( sanitize_title( $type->slug ) ); ?>" style="font-size:16px;line-height:1.1;"><?php echo esc_html( $type->name ); ?></li>
				<?php endforeach; endif; ?>
			<?php } ?>

			<li class="date"><?php the_job_publish_date(); ?></li>

			<?php do_action( 'job_listing_meta_end' ); ?>
		</ul>
	</a>
</li>

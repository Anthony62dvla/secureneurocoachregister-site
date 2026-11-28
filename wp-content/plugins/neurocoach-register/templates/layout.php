<?php
/**
 * Full page layout for register pages. Copy to your-theme/neurocoach-register/layout.php to customise.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$ncr_s        = NCR_Settings::get();
$ncr_name     = $ncr_s['register_name'];
$ncr_current  = get_queried_object_id();
$ncr_footer   = array(
	__( 'Public verification', 'neurocoach-register' )        => array(
		array( __( 'Search the register', 'neurocoach-register' ), ncr_page_url( 'register_page' ) ),
		array( __( 'Verify a registration ID', 'neurocoach-register' ), ncr_page_url( 'register_page' ) . '#ncr-verify' ),
		array( __( 'For organisations & schools', 'neurocoach-register' ), ncr_page_url( 'landing_page' ) . '#organisations' ),
	),
	__( 'Practitioner standards', 'neurocoach-register' )     => array(
		array( __( 'Standards for registration', 'neurocoach-register' ), ncr_page_url( 'landing_page' ) . '#standards' ),
		array( __( 'Code of Practice', 'neurocoach-register' ), $ncr_s['code_url'] ),
		array( __( 'Apply to join', 'neurocoach-register' ), ncr_page_url( 'apply_page' ) ),
		array( __( 'Resources for registered coaches', 'neurocoach-register' ), ncr_page_url( 'landing_page' ) . '#resources' ),
	),
	__( 'Safeguarding & complaints', 'neurocoach-register' )  => array(
		array( __( 'Safeguarding and complaints policy', 'neurocoach-register' ), $ncr_s['complaints_url'] ),
		array( __( 'Raise a concern about a practitioner', 'neurocoach-register' ), $ncr_s['contact_email'] ? 'mailto:' . antispambot( $ncr_s['contact_email'] ) : $ncr_s['complaints_url'] ),
	),
	__( 'Your information', 'neurocoach-register' )           => array(
		array( __( 'UK GDPR privacy notice', 'neurocoach-register' ), $ncr_s['privacy_url'] ),
		array( __( 'Accessibility statement', 'neurocoach-register' ), $ncr_s['accessibility_url'] ),
	),
);
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="ncr ncr-site">
	<a class="ncr-skip" href="#ncr-main"><?php esc_html_e( 'Skip to main content', 'neurocoach-register' ); ?></a>

	<div class="ncr-govbar">
		<div class="ncr-container">
			<p><?php esc_html_e( 'Public register of qualified practitioners. Every practitioner is identity, qualification and Enhanced DBS checked before listing. Personal data is handled under UK GDPR.', 'neurocoach-register' ); ?></p>
		</div>
	</div>

	<header class="ncr-header">
		<div class="ncr-container ncr-header__inner">
			<a class="ncr-logo" href="<?php echo esc_url( ncr_page_url( 'landing_page' ) ); ?>">
				<?php echo NCR_Layout::logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="ncr-logo__text"><strong><?php echo esc_html( $ncr_name ); ?></strong><span><?php esc_html_e( 'UK public register', 'neurocoach-register' ); ?></span></span>
			</a>
			<nav class="ncr-nav" aria-label="<?php esc_attr_e( 'Register', 'neurocoach-register' ); ?>">
				<ul>
					<?php foreach ( NCR_Layout::nav() as $ncr_link ) : ?>
						<li><a href="<?php echo esc_url( $ncr_link[1] ); ?>"<?php echo ( $ncr_link[2] && (int) $ncr_s[ $ncr_link[2] ] === $ncr_current ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $ncr_link[0] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<a class="ncr-btn ncr-header__cta" href="<?php echo esc_url( ncr_page_url( 'register_page' ) . '#ncr-verify' ); ?>"><?php esc_html_e( 'Verify a registration ID', 'neurocoach-register' ); ?></a>
		</div>
	</header>

	<main id="ncr-main" class="ncr-main" tabindex="-1">
		<?php
		while ( have_posts() ) :
			the_post();
			if ( NCR_Layout::is_landing() ) {
				the_content();
			} elseif ( is_singular( NCR_CPT ) ) {
				echo '<div class="ncr-container">';
				the_content();
				echo '</div>';
			} else {
				?>
				<div class="ncr-pagehead">
					<div class="ncr-container">
						<nav class="ncr-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'neurocoach-register' ); ?>"><a href="<?php echo esc_url( ncr_page_url( 'landing_page' ) ); ?>"><?php esc_html_e( 'Home', 'neurocoach-register' ); ?></a> <span aria-hidden="true">›</span> <span aria-current="page"><?php the_title(); ?></span></nav>
						<h1><?php the_title(); ?></h1>
					</div>
				</div>
				<div class="ncr-container ncr-page"><?php the_content(); ?></div>
				<?php
			}
		endwhile;
		?>
	</main>

	<footer class="ncr-footer">
		<div class="ncr-container">
			<div class="ncr-footer__top">
				<div class="ncr-footer__brand">
					<span class="ncr-logo ncr-logo--light"><?php echo NCR_Layout::logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( $ncr_name ); ?></strong></span>
					<p><?php esc_html_e( 'An independent public register of qualified, DBS-checked NeuroCoaches working across the UK.', 'neurocoach-register' ); ?></p>
				</div>
				<?php foreach ( $ncr_footer as $ncr_heading => $ncr_links ) : ?>
					<div class="ncr-footer__col">
						<h2><?php echo esc_html( $ncr_heading ); ?></h2>
						<ul>
							<?php foreach ( $ncr_links as $ncr_link ) : ?>
								<?php if ( $ncr_link[1] ) : ?>
									<li><a href="<?php echo esc_url( $ncr_link[1] ); ?>"><?php echo esc_html( $ncr_link[0] ); ?></a></li>
								<?php else : ?>
									<li><span class="ncr-footer__todo"><?php echo esc_html( $ncr_link[0] ); ?></span></li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="ncr-footer__bottom">
				<p>© <?php echo esc_html( gmdate( 'Y' ) . ' ' . $ncr_name ); ?>. <?php esc_html_e( 'Register information is updated as practitioners are verified, renewed or removed.', 'neurocoach-register' ); ?></p>
			</div>
		</div>
	</footer>
</div>
<?php wp_footer(); ?>
</body>
</html>

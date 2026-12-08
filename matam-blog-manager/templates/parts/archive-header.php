<?php
/**
 * Header of a Matam archive page: what this list is (blog, category, tag, author, date, search).
 *
 * Variables: $ctx (array type, object), $design (array), $query (WP_Query).
 * Hide it with add_filter( 'matam_archive_header', '__return_empty_string' ).
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

$matam_eyebrow = '';
$matam_title   = '';
$matam_desc    = '';
$matam_extra   = '';

switch ( $ctx['type'] ) {
	case 'home':
		$matam_blog = (int) get_option( 'page_for_posts' );
		if ( $matam_blog && ! is_front_page() ) {
			$matam_title = get_the_title( $matam_blog );
			$matam_desc  = get_post_field( 'post_excerpt', $matam_blog );
		} else {
			$matam_title = get_bloginfo( 'name' );
			$matam_desc  = get_bloginfo( 'description' );
		}
		break;
	case 'category':
	case 'tag':
	case 'taxonomy':
		if ( $ctx['object'] instanceof WP_Term ) {
			$matam_tax     = get_taxonomy( $ctx['object']->taxonomy );
			$matam_eyebrow = $matam_tax ? $matam_tax->labels->singular_name : '';
			$matam_title   = $ctx['object']->name;
			$matam_desc    = term_description( $ctx['object'] );
		}
		break;
	case 'author':
		if ( $ctx['object'] instanceof WP_User ) {
			$matam_eyebrow = __( 'Author', 'matam-blog-manager' );
			$matam_title   = $ctx['object']->display_name;
			$matam_desc    = get_the_author_meta( 'description', $ctx['object']->ID );
			$matam_extra   = get_avatar( $ctx['object']->ID, 72, '', '', array( 'class' => 'matam-archive-head__avatar' ) );
		}
		break;
	case 'search':
		$matam_eyebrow = __( 'Search results', 'matam-blog-manager' );
		/* translators: %s: search words */
		$matam_title = sprintf( __( '“%s”', 'matam-blog-manager' ), get_search_query( false ) );
		/* translators: %s: number of results */
		$matam_desc = sprintf( _n( '%s article found', '%s articles found', (int) $query->found_posts, 'matam-blog-manager' ), number_format_i18n( (int) $query->found_posts ) );
		break;
	case 'post_type':
		$matam_eyebrow = '';
		$matam_title   = post_type_archive_title( '', false );
		$matam_obj     = get_post_type_object( (string) $ctx['object'] );
		$matam_desc    = $matam_obj ? $matam_obj->description : '';
		break;
	default:
		$matam_eyebrow = __( 'Archive', 'matam-blog-manager' );
		$matam_title   = wp_strip_all_tags( get_the_archive_title() );
		$matam_desc    = get_the_archive_description();
}

ob_start();
?>
<header class="matam-archive-head<?php echo '' !== $matam_extra ? ' has-avatar' : ''; ?>">
	<?php echo $matam_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?>
	<div class="matam-archive-head__text">
		<?php if ( '' !== $matam_eyebrow ) : ?>
			<p class="matam-archive-head__eyebrow"><?php echo esc_html( $matam_eyebrow ); ?></p>
		<?php endif; ?>
		<h1 class="matam-archive-head__title"><?php echo esc_html( $matam_title ); ?></h1>
		<?php if ( '' !== trim( wp_strip_all_tags( (string) $matam_desc ) ) ) : ?>
			<div class="matam-archive-head__desc"><?php echo wp_kses_post( wpautop( (string) $matam_desc ) ); ?></div>
		<?php endif; ?>
		<?php if ( 'search' === $ctx['type'] ) : ?>
			<form role="search" method="get" class="matam-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="matam-sr" for="matam-search-field"><?php esc_html_e( 'Search for:', 'matam-blog-manager' ); ?></label>
				<input id="matam-search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" />
				<button type="submit"><?php esc_html_e( 'Search', 'matam-blog-manager' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
</header>
<?php
/**
 * Header HTML of a Matam archive page ('' hides it).
 *
 * @param string $html Header.
 * @param array  $ctx  Context.
 */
echo apply_filters( 'matam_archive_header', (string) ob_get_clean(), $ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; filtered HTML.

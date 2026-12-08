<?php
/**
 * Header of a Lekhana archive page: what this list is (blog, category, tag, author, date, search).
 *
 * Variables: $ctx (array type, object), $design (array), $query (WP_Query).
 * Hide it with add_filter( 'lekhana_archive_header', '__return_empty_string' ).
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_eyebrow = '';
$lekhana_title   = '';
$lekhana_desc    = '';
$lekhana_extra   = '';

switch ( $ctx['type'] ) {
	case 'home':
		$lekhana_blog = (int) get_option( 'page_for_posts' );
		if ( $lekhana_blog && ! is_front_page() ) {
			$lekhana_title = get_the_title( $lekhana_blog );
			$lekhana_desc  = get_post_field( 'post_excerpt', $lekhana_blog );
		} else {
			$lekhana_title = get_bloginfo( 'name' );
			$lekhana_desc  = get_bloginfo( 'description' );
		}
		break;
	case 'category':
	case 'tag':
	case 'taxonomy':
		if ( $ctx['object'] instanceof WP_Term ) {
			$lekhana_tax     = get_taxonomy( $ctx['object']->taxonomy );
			$lekhana_eyebrow = $lekhana_tax ? $lekhana_tax->labels->singular_name : '';
			$lekhana_title   = $ctx['object']->name;
			$lekhana_desc    = term_description( $ctx['object'] );
		}
		break;
	case 'author':
		if ( $ctx['object'] instanceof WP_User ) {
			$lekhana_eyebrow = __( 'Author', 'lekhana-blog-manager' );
			$lekhana_title   = $ctx['object']->display_name;
			$lekhana_desc    = get_the_author_meta( 'description', $ctx['object']->ID );
			$lekhana_extra   = get_avatar( $ctx['object']->ID, 72, '', '', array( 'class' => 'lekhana-archive-head__avatar' ) );
		}
		break;
	case 'search':
		$lekhana_eyebrow = __( 'Search results', 'lekhana-blog-manager' );
		/* translators: %s: search words */
		$lekhana_title = sprintf( __( '“%s”', 'lekhana-blog-manager' ), get_search_query( false ) );
		/* translators: %s: number of results */
		$lekhana_desc = sprintf( _n( '%s article found', '%s articles found', (int) $query->found_posts, 'lekhana-blog-manager' ), number_format_i18n( (int) $query->found_posts ) );
		break;
	case 'post_type':
		$lekhana_eyebrow = '';
		$lekhana_title   = post_type_archive_title( '', false );
		$lekhana_obj     = get_post_type_object( (string) $ctx['object'] );
		$lekhana_desc    = $lekhana_obj ? $lekhana_obj->description : '';
		break;
	default:
		$lekhana_eyebrow = __( 'Archive', 'lekhana-blog-manager' );
		$lekhana_title   = wp_strip_all_tags( get_the_archive_title() );
		$lekhana_desc    = get_the_archive_description();
}

ob_start();
?>
<header class="lekhana-archive-head<?php echo '' !== $lekhana_extra ? ' has-avatar' : ''; ?>">
	<?php echo $lekhana_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?>
	<div class="lekhana-archive-head__text">
		<?php if ( '' !== $lekhana_eyebrow ) : ?>
			<p class="lekhana-archive-head__eyebrow"><?php echo esc_html( $lekhana_eyebrow ); ?></p>
		<?php endif; ?>
		<h1 class="lekhana-archive-head__title"><?php echo esc_html( $lekhana_title ); ?></h1>
		<?php if ( '' !== trim( wp_strip_all_tags( (string) $lekhana_desc ) ) ) : ?>
			<div class="lekhana-archive-head__desc"><?php echo wp_kses_post( wpautop( (string) $lekhana_desc ) ); ?></div>
		<?php endif; ?>
		<?php if ( 'search' === $ctx['type'] ) : ?>
			<form role="search" method="get" class="lekhana-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="lekhana-sr" for="lekhana-search-field"><?php esc_html_e( 'Search for:', 'lekhana-blog-manager' ); ?></label>
				<input id="lekhana-search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" />
				<button type="submit"><?php esc_html_e( 'Search', 'lekhana-blog-manager' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
</header>
<?php
/**
 * Header HTML of a Lekhana archive page ('' hides it).
 *
 * @param string $html Header.
 * @param array  $ctx  Context.
 */
echo apply_filters( 'lekhana_archive_header', (string) ob_get_clean(), $ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; filtered HTML.

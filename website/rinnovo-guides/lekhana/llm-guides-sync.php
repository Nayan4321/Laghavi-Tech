<?php
/**
 * Plugin Name: Laghavi guides sync (one-off)
 * Description: Creates or updates the Guide posts from guides.json (made by
 * website/rinnovo-guides/src/lekhana.py, read from one commit of the repository and checked by hash), then
 * removes itself. Existing Elementor guides are
 * switched to the block content (their Elementor data stays saved, so "Edit with Elementor" can bring it back).
 *
 * Put it in wp-content/mu-plugins/ and open any page of the site. Set $url and $sha for each new guides.json.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		// The guides file of one exact commit of the public repository, checked against its SHA-256.
		$url  = 'https://raw.githubusercontent.com/Nayan4321/Laghavi-Tech/93507275a8ab7aec26c6943b5b460e10a4d7fabb/website/rinnovo-guides/lekhana/guides.json';
		$sha  = 'fdc67c7c393d4503a7bfba9333a0f6ce7ac8b378a63ae8e3ed43779c022f1154';
		if ( ! class_exists( 'LLM_Guides' ) || get_option( 'llm_guides_sync_sha' ) === $sha || get_transient( 'llm_guides_sync_lock' ) ) {
			return;
		}
		set_transient( 'llm_guides_sync_lock', 1, 600 );
		$res  = wp_remote_get( $url, array( 'timeout' => 30 ) );
		$body = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
		if ( '' === $body || ! hash_equals( $sha, hash( 'sha256', $body ) ) ) {
			update_option( 'llm_guides_sync_log', array( 'download failed or hash mismatch' ), false );
			return;
		}
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) || empty( $data['guides'] ) ) {
			return;
		}
		kses_remove_filters();
		$log = array();
		$tax = LLM_Guides::TAX;

		$product = static function ( $slug ) {
			$ids = get_posts(
				array(
					'post_type'   => 'product',
					'post_status' => 'any',
					'numberposts' => 1,
					'orderby'     => 'ID',
					'order'       => 'ASC',
					'fields'      => 'ids',
					'meta_key'    => '_llm_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			$id = $ids ? (int) $ids[0] : 0;
			if ( ! $id ) {
				$p  = get_page_by_path( $slug, OBJECT, 'product' );
				$id = $p ? (int) $p->ID : 0;
			}
			return $id && class_exists( 'LLM_Product' ) ? (int) LLM_Product::source_id( $id ) : $id;
		};

		$term = static function ( $name, $slug, $parent = 0 ) use ( $tax ) {
			$t = get_term_by( 'slug', $slug, $tax );
			if ( ! $t ) {
				$r = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'parent' => $parent ) );
				if ( is_wp_error( $r ) ) {
					return 0;
				}
				update_term_meta( $r['term_id'], '_vacanam_lang', 'en' );
				return (int) $r['term_id'];
			}
			if ( (int) $t->parent !== (int) $parent && (int) $t->term_id !== (int) $parent ) {
				wp_update_term( $t->term_id, $tax, array( 'parent' => $parent ) );
			}
			return (int) $t->term_id;
		};

		$authors = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
		$author  = $authors ? (int) $authors[0] : 1;

		foreach ( $data['guides'] as $g ) {
			// Family (top) category: only groups guides, never locks them.
			$fam = $term( $g['family'], $g['family_slug'], 0 );
			delete_term_meta( $fam, LLM_Guides::META );
			delete_term_meta( $fam, LLM_Guides::FREE );
			// The guide's own category: free, or connected to its Pro product.
			$cat = $term( $g['cat'], $g['cat_slug'], $fam );
			if ( ! $cat ) {
				$log[] = 'no category: ' . $g['slug'];
				continue;
			}
			if ( $g['free'] ) {
				update_term_meta( $cat, LLM_Guides::FREE, 'yes' );
				delete_term_meta( $cat, LLM_Guides::META );
			} else {
				$ids = array_values( array_filter( array_map( $product, (array) $g['products'] ) ) );
				if ( count( $ids ) !== count( (array) $g['products'] ) ) {
					$log[] = 'product missing for ' . $g['slug'] . ': ' . implode( ',', (array) $g['products'] );
				}
				update_term_meta( $cat, LLM_Guides::META, $ids );
				delete_term_meta( $cat, LLM_Guides::FREE );
			}

			$found = get_posts( array( 'post_type' => LLM_Guides::TYPE, 'name' => $g['slug'], 'post_status' => 'any', 'numberposts' => 1 ) );
			$post  = array(
				'post_type'      => LLM_Guides::TYPE,
				'post_title'     => $g['title'],
				'post_name'      => $g['slug'],
				'post_excerpt'   => $g['excerpt'],
				'post_content'   => $g['content'],
				'post_status'    => 'publish',
				'menu_order'     => (int) $g['order'],
				'comment_status' => 'closed',
			);
			if ( $found ) {
				$post['ID'] = $found[0]->ID;
				$id         = wp_update_post( wp_slash( $post ), true );
				$what       = 'updated';
			} else {
				$post['post_author'] = $author;
				$id                  = wp_insert_post( wp_slash( $post ), true );
				$what                = 'created';
			}
			if ( is_wp_error( $id ) ) {
				$log[] = 'error ' . $g['slug'] . ': ' . $id->get_error_message();
				continue;
			}
			// Printed by Lekhana now; the Elementor design stays saved.
			delete_post_meta( $id, '_elementor_edit_mode' );
			update_post_meta( $id, '_wp_page_template', 'default' );
			update_post_meta( $id, '_yoast_wpseo_primary_guide_category', $cat );
			wp_set_object_terms( $id, array( $cat ), $tax, false );
			$log[] = $what . ' ' . $id . ' ' . $g['slug'];
		}

		kses_init_filters();
		delete_transient( 'llm_guide_terms' );
		if ( method_exists( 'LLM_Guides', 'purge_caches' ) ) {
			LLM_Guides::purge_caches();
		}
		update_option( 'llm_guides_sync_sha', $sha, false );
		update_option( 'llm_guides_sync_log', $log, false );
		delete_transient( 'llm_guides_sync_lock' );
		wp_delete_file( __FILE__ );
	},
	100
);

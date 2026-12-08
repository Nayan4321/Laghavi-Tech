<?php
/**
 * AI writing help with the site owner's own key (Anthropic Claude, OpenAI or Google Gemini).
 *
 * Both Lekhana Pro add-ons use the same "lekhana_ai" option, so a key entered once works for both.
 * Nothing is sent anywhere until a key is entered and a feature that uses AI is used.
 *
 * Use: LKDP_AI::ready(), LKDP_AI::text( $system, $user ), LKDP_AI::json( $system, $user, $schema ).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * AI client.
 */
class LKDP_AI {

	const OPTION = 'lekhana_ai';
	const ENC    = 'enc1:';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_settings_sections', array( __CLASS__, 'settings' ), 50 );
		add_filter( 'lekhana_save_settings', array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Services: id => label.
	 *
	 * @return array
	 */
	public static function providers() {
		return array(
			'anthropic' => 'Anthropic (Claude)',
			'openai'    => 'OpenAI (ChatGPT)',
			'google'    => 'Google (Gemini)',
		);
	}

	/**
	 * Models per service (the first is the default; any other model name can be typed).
	 *
	 * @param string $provider Service.
	 * @return string[]
	 */
	public static function models( $provider ) {
		$all = array(
			'anthropic' => array( 'claude-opus-5-5', 'claude-sonnet-5-5', 'claude-haiku-5-5' ),
			'openai'    => array( 'gpt-5-mini', 'gpt-5', 'gpt-4.1-mini' ),
			'google'    => array( 'gemini-2.5-flash', 'gemini-2.5-pro' ),
		);
		return isset( $all[ $provider ] ) ? $all[ $provider ] : array();
	}

	/**
	 * Saved values.
	 *
	 * @return array provider, model, keys (encrypted).
	 */
	public static function data() {
		$d = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $d ) ? $d : array(),
			array(
				'provider' => 'anthropic',
				'model'    => '',
				'keys'     => array(),
			)
		);
	}

	/**
	 * Encryption key from this site's salts.
	 *
	 * @return string
	 */
	private static function cipher_key() {
		return hash_hmac( 'sha256', 'lekhana|ai-keys', wp_salt( 'auth' ), true );
	}

	/**
	 * Encrypt a key for storage.
	 *
	 * @param string $plain Key.
	 * @return string
	 */
	public static function encrypt( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain || ! function_exists( 'openssl_encrypt' ) ) {
			return $plain;
		}
		$iv     = random_bytes( 12 );
		$tag    = '';
		$cipher = openssl_encrypt( $plain, 'aes-256-gcm', self::cipher_key(), OPENSSL_RAW_DATA, $iv, $tag );
		return false === $cipher ? $plain : self::ENC . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Storage encoding of encrypted bytes.
	}

	/**
	 * Decrypt a stored key.
	 *
	 * @param string $stored Stored value.
	 * @return string
	 */
	public static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( 0 !== strpos( $stored, self::ENC ) ) {
			return $stored;
		}
		$raw = base64_decode( substr( $stored, strlen( self::ENC ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Storage encoding of encrypted bytes.
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::cipher_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Chosen service and model.
	 *
	 * @return array provider, model, key.
	 */
	public static function chosen() {
		$d        = self::data();
		$provider = isset( self::providers()[ $d['provider'] ] ) ? $d['provider'] : 'anthropic';
		$model    = '' !== (string) $d['model'] ? (string) $d['model'] : (string) current( self::models( $provider ) );
		$keys     = (array) $d['keys'];
		return array(
			'provider' => $provider,
			'model'    => $model,
			'key'      => isset( $keys[ $provider ] ) ? trim( self::decrypt( $keys[ $provider ] ) ) : '',
		);
	}

	/**
	 * Is a key entered for the chosen service?
	 *
	 * @return bool
	 */
	public static function ready() {
		return '' !== self::chosen()['key'];
	}

	/**
	 * Ask for plain text.
	 *
	 * @param string $system     Instructions.
	 * @param string $user       The material.
	 * @param int    $max_tokens Longest answer.
	 * @return string|WP_Error
	 */
	public static function text( $system, $user, $max_tokens = 2000 ) {
		return self::ask( $system, $user, null, $max_tokens );
	}

	/**
	 * Ask for JSON matching a schema.
	 *
	 * @param string $system     Instructions.
	 * @param string $user       The material.
	 * @param array  $schema     JSON schema of an object (all properties required, additionalProperties false).
	 * @param int    $max_tokens Longest answer.
	 * @return array|WP_Error Decoded object.
	 */
	public static function json( $system, $user, $schema, $max_tokens = 4000 ) {
		$out = self::ask( $system, $user, $schema, $max_tokens );
		if ( is_wp_error( $out ) ) {
			return $out;
		}
		$data = json_decode( (string) $out, true );
		return is_array( $data ) ? $data : new WP_Error( 'lekhana_ai_json', __( 'The AI service sent an answer that could not be read.', 'lekhana-discussion-pro' ) );
	}

	/**
	 * Send the request.
	 *
	 * @param string     $system     Instructions.
	 * @param string     $user       Material.
	 * @param array|null $schema     JSON schema or null for text.
	 * @param int        $max_tokens Longest answer.
	 * @return string|WP_Error
	 */
	private static function ask( $system, $user, $schema, $max_tokens ) {
		$use = self::chosen();
		if ( '' === $use['key'] ) {
			return new WP_Error( 'lekhana_ai_key', __( 'Enter an AI key in Lekhana Blog › Settings first.', 'lekhana-discussion-pro' ) );
		}
		switch ( $use['provider'] ) {
			case 'openai':
				return self::openai( $system, $user, $schema, $use, $max_tokens );
			case 'google':
				return self::google( $system, $user, $schema, $use, $max_tokens );
			default:
				return self::anthropic( $system, $user, $schema, $use, $max_tokens );
		}
	}

	/**
	 * POST JSON and decode the reply.
	 *
	 * @param string $url     Address.
	 * @param array  $headers Headers.
	 * @param array  $body    Body.
	 * @param string $name    Service name for errors.
	 * @return array|WP_Error
	 */
	private static function post_json( $url, $headers, $body, $name ) {
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 120,
				'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
				'body'    => wp_json_encode( $body, JSON_UNESCAPED_UNICODE ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $data ) ) {
			$message = is_array( $data ) && isset( $data['error']['message'] ) ? $data['error']['message'] : '';
			/* translators: 1: service, 2: HTTP status, 3: message. */
			return new WP_Error( 'lekhana_ai_http', sprintf( __( '%1$s error %2$d: %3$s', 'lekhana-discussion-pro' ), $name, $code, '' !== $message ? $message : __( 'no details', 'lekhana-discussion-pro' ) ) );
		}
		return $data;
	}

	/**
	 * Anthropic Messages API.
	 *
	 * @param string     $system     Instructions.
	 * @param string     $user       Material.
	 * @param array|null $schema     Schema.
	 * @param array      $use        provider, model, key.
	 * @param int        $max_tokens Longest answer.
	 * @return string|WP_Error
	 */
	private static function anthropic( $system, $user, $schema, $use, $max_tokens ) {
		$headers = array(
			'x-api-key'         => $use['key'],
			'anthropic-version' => '2026-10-21',
		);
		$body    = array(
			'model'      => $use['model'],
			'max_tokens' => (int) $max_tokens,
			'system'     => $system,
			'messages'   => array(
				array(
					'role'    => 'user',
					'content' => $user,
				),
			),
		);
		if ( $schema ) {
			$body['output_config'] = array(
				'format' => array(
					'type'   => 'json_schema',
					'schema' => $schema,
				),
			);
		}
		$data = self::post_json( 'https://api.anthropic.com/v1/messages', $headers, $body, 'Anthropic' );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( isset( $data['stop_reason'] ) && 'refusal' === $data['stop_reason'] ) {
			return new WP_Error( 'lekhana_ai_refusal', __( 'The AI service declined this request.', 'lekhana-discussion-pro' ) );
		}
		$text = '';
		foreach ( isset( $data['content'] ) ? (array) $data['content'] : array() as $block ) {
			if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) {
				$text .= $block['text'];
			}
		}
		return $text;
	}

	/**
	 * OpenAI Chat Completions.
	 *
	 * @param string     $system     Instructions.
	 * @param string     $user       Material.
	 * @param array|null $schema     Schema.
	 * @param array      $use        provider, model, key.
	 * @param int        $max_tokens Longest answer.
	 * @return string|WP_Error
	 */
	private static function openai( $system, $user, $schema, $use, $max_tokens ) {
		$body = array(
			'model'                 => $use['model'],
			'max_completion_tokens' => (int) $max_tokens,
			'messages'              => array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => $user,
				),
			),
		);
		if ( $schema ) {
			$body['response_format'] = array(
				'type'        => 'json_schema',
				'json_schema' => array(
					'name'   => 'answer',
					'strict' => true,
					'schema' => $schema,
				),
			);
		}
		$data = self::post_json( 'https://api.openai.com/v1/chat/completions', array( 'Authorization' => 'Bearer ' . $use['key'] ), $body, 'OpenAI' );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( ! empty( $data['choices'][0]['message']['refusal'] ) ) {
			return new WP_Error( 'lekhana_ai_refusal', __( 'The AI service declined this request.', 'lekhana-discussion-pro' ) );
		}
		return isset( $data['choices'][0]['message']['content'] ) ? (string) $data['choices'][0]['message']['content'] : '';
	}

	/**
	 * Google Gemini.
	 *
	 * @param string     $system     Instructions.
	 * @param string     $user       Material.
	 * @param array|null $schema     Schema (sent as a JSON reply request).
	 * @param array      $use        provider, model, key.
	 * @param int        $max_tokens Longest answer.
	 * @return string|WP_Error
	 */
	private static function google( $system, $user, $schema, $use, $max_tokens ) {
		$config = array( 'maxOutputTokens' => (int) $max_tokens );
		if ( $schema ) {
			$config['responseMimeType']   = 'application/json';
			$config['responseJsonSchema'] = $schema;
		}
		$data = self::post_json(
			'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $use['model'] ) . ':generateContent',
			array( 'x-goog-api-key' => $use['key'] ),
			array(
				'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
				'contents'          => array(
					array(
						'role'  => 'user',
						'parts' => array( array( 'text' => $user ) ),
					),
				),
				'generationConfig'  => $config,
			),
			'Google'
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$text = '';
		foreach ( isset( $data['candidates'][0]['content']['parts'] ) ? (array) $data['candidates'][0]['content']['parts'] : array() as $part ) {
			$text .= isset( $part['text'] ) ? $part['text'] : '';
		}
		if ( '' === $text && isset( $data['candidates'][0]['finishReason'] ) && in_array( $data['candidates'][0]['finishReason'], array( 'SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST' ), true ) ) {
			return new WP_Error( 'lekhana_ai_refusal', __( 'The AI service declined this request.', 'lekhana-discussion-pro' ) );
		}
		return $text;
	}

	/**
	 * Settings card (printed once even when both Pro add-ons are active).
	 */
	public static function settings() {
		if ( defined( 'LEKHANA_AI_CARD' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		define( 'LEKHANA_AI_CARD', true );
		$d    = self::data();
		$keys = (array) $d['keys'];
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'AI help (optional)', 'lekhana-discussion-pro' ); ?></h2>
			<p class="lekhana-help"><?php esc_html_e( 'With your own key, Lekhana Pro can write excerpts, summarize discussions, find questions in comments and suggest replies. Your content is sent to the service you choose only when you use one of these features.', 'lekhana-discussion-pro' ); ?></p>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lekhana-ai-provider"><?php esc_html_e( 'Service', 'lekhana-discussion-pro' ); ?></label>
				<select id="lekhana-ai-provider" name="lekhana[ai_provider]">
					<?php foreach ( self::providers() as $id => $label ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $d['provider'], $id ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lekhana-ai-model"><?php esc_html_e( 'Model', 'lekhana-discussion-pro' ); ?></label>
				<input id="lekhana-ai-model" type="text" class="regular-text" name="lekhana[ai_model]" value="<?php echo esc_attr( $d['model'] ); ?>" placeholder="<?php echo esc_attr( current( self::models( $d['provider'] ) ) ); ?>" list="lekhana-ai-models" />
				<datalist id="lekhana-ai-models">
					<?php foreach ( self::providers() as $id => $label ) : ?>
						<?php foreach ( self::models( $id ) as $m ) : ?>
							<option value="<?php echo esc_attr( $m ); ?>"></option>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</datalist>
				<p class="lekhana-help"><?php esc_html_e( 'Leave empty for the service\'s default.', 'lekhana-discussion-pro' ); ?></p>
			</div>
			<?php foreach ( self::providers() as $id => $label ) : ?>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lekhana-ai-key-<?php echo esc_attr( $id ); ?>">
						<?php
						/* translators: %s: service name. */
						echo esc_html( sprintf( __( '%s key', 'lekhana-discussion-pro' ), $label ) );
						?>
					</label>
					<input id="lekhana-ai-key-<?php echo esc_attr( $id ); ?>" type="password" class="regular-text" autocomplete="off" name="lekhana[ai_key_<?php echo esc_attr( $id ); ?>]" value="" placeholder="<?php echo ! empty( $keys[ $id ] ) ? esc_attr__( 'Saved. Type a new key to replace it.', 'lekhana-discussion-pro' ) : ''; ?>" />
					<?php if ( ! empty( $keys[ $id ] ) ) : ?>
						<label><input type="checkbox" name="lekhana[ai_forget_<?php echo esc_attr( $id ); ?>]" value="1" /> <?php esc_html_e( 'Remove this key', 'lekhana-discussion-pro' ); ?></label>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Save the AI fields into their own option (they are not settings of the free plugin).
	 *
	 * @param array $values Clean settings.
	 * @param array $in     Submitted.
	 * @return array Unchanged settings.
	 */
	public static function save( $values, $in ) {
		if ( defined( 'LEKHANA_AI_SAVED' ) || ! isset( $in['ai_provider'] ) ) {
			return $values;
		}
		define( 'LEKHANA_AI_SAVED', true );
		$d             = self::data();
		$d['provider'] = isset( self::providers()[ $in['ai_provider'] ] ) ? $in['ai_provider'] : 'anthropic';
		$d['model']    = isset( $in['ai_model'] ) ? substr( preg_replace( '/[^a-zA-Z0-9.\-_:]/', '', (string) $in['ai_model'] ), 0, 80 ) : '';
		foreach ( array_keys( self::providers() ) as $id ) {
			if ( ! empty( $in[ 'ai_forget_' . $id ] ) ) {
				unset( $d['keys'][ $id ] );
			} elseif ( ! empty( $in[ 'ai_key_' . $id ] ) ) {
				$d['keys'][ $id ] = self::encrypt( trim( (string) $in[ 'ai_key_' . $id ] ) );
			}
		}
		update_option( self::OPTION, $d, false );
		return $values;
	}
}

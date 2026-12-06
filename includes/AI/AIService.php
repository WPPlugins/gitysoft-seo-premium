<?php
/**
 * Multi-Provider Direct LLM AI Service for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\AI
 */

namespace Gitysoft\SEO\AI;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AIService
 */
class AIService {

	/**
	 * Send prompt to the selected LLM provider.
	 *
	 * @param string      $system_prompt System instruction.
	 * @param string      $user_prompt User prompt.
	 * @param string|null $provider_override Optional provider override.
	 * @param string|null $action Action tag for usage logging.
	 * @return array Array with success, text, tokens, error.
	 */
	public static function generate( $system_prompt, $user_prompt, $provider_override = null, $action = 'general' ) {
		$ai_opts  = Options::get( 'ai' );
		$provider = $provider_override ? $provider_override : $ai_opts['default_provider'];

		// Support WordPress 7.0+ native AI Client when selected or as key-less fallback.
		if ( 'wordpress_core' === $provider || ( function_exists( 'wp_ai_client_prompt' ) && empty( $ai_opts[ $provider . '_api_key' ] ) && 'custom' !== $provider ) ) {
			if ( function_exists( 'wp_ai_client_prompt' ) ) {
				$builder = wp_ai_client_prompt( $user_prompt );
				if ( method_exists( $builder, 'using_system_instruction' ) ) {
					$builder = $builder->using_system_instruction( $system_prompt );
				}
				if ( method_exists( $builder, 'using_temperature' ) ) {
					$builder = $builder->using_temperature( (float) $ai_opts['temperature'] );
				}
				$wp_ai = method_exists( $builder, 'generate_text' ) ? $builder->generate_text() : '';

				if ( is_wp_error( $wp_ai ) ) {
					if ( 'wordpress_core' === $provider ) {
						return array( 'success' => false, 'error' => $wp_ai->get_error_message() );
					}
				} elseif ( is_string( $wp_ai ) && '' !== trim( $wp_ai ) ) {
					self::log_usage( 'wordpress_core', 'wp-ai-client', $action, 0 );
					return array(
						'success' => true,
						'text'    => trim( $wp_ai ),
						'tokens'  => 0,
						'model'   => 'wordpress-core-ai',
					);
				}
			} elseif ( 'wordpress_core' === $provider ) {
				return array(
					'success' => false,
					'error'   => __( 'WordPress Core AI Client requires WordPress 7.0+ or a custom API provider configured in AI Provider Settings.', 'gitysoft-seo-premium' ),
				);
			}
		}

		switch ( $provider ) {
			case 'openai':
				return self::call_openai( $system_prompt, $user_prompt, $ai_opts, $action );
			case 'gemini':
				return self::call_gemini( $system_prompt, $user_prompt, $ai_opts, $action );
			case 'claude':
				return self::call_claude( $system_prompt, $user_prompt, $ai_opts, $action );
			case 'deepseek':
				return self::call_deepseek( $system_prompt, $user_prompt, $ai_opts, $action );
			case 'mistral':
				return self::call_mistral( $system_prompt, $user_prompt, $ai_opts, $action );
			case 'custom':
				return self::call_custom( $system_prompt, $user_prompt, $ai_opts, $action );
			default:
				return array(
					'success' => false,
					/* translators: %s: AI provider name. */
					'error'   => sprintf( __( 'Unsupported AI provider: %s', 'gitysoft-seo-premium' ), esc_html( $provider ) ),
				);
		}
	}

	/**
	 * OpenAI API Client.
	 */
	private static function call_openai( $system, $user, $opts, $action ) {
		if ( empty( $opts['openai_api_key'] ) ) {
			return array( 'success' => false, 'error' => __( 'OpenAI API key is missing. Please configure it in AI Settings.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['openai_model'] ) ? $opts['openai_model'] : 'gpt-4o';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
		$endpoint = 'https://api.openai.com/v1/chat/completions';

		$body = array(
			'model'       => $model,
			'messages'    => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $user ),
			),
			'temperature' => (float) $opts['temperature'],
			'max_tokens'  => (int) $opts['max_tokens'],
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $opts['openai_api_key'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['error'] ) ) {
			return array( 'success' => false, 'error' => $data['error']['message'] );
		}

		$text   = isset( $data['choices'][0]['message']['content'] ) ? trim( $data['choices'][0]['message']['content'] ) : '';
		$tokens = isset( $data['usage']['total_tokens'] ) ? (int) $data['usage']['total_tokens'] : 0;

		self::log_usage( 'openai', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * Google Gemini API Client.
	 */
	private static function call_gemini( $system, $user, $opts, $action ) {
		if ( empty( $opts['gemini_api_key'] ) ) {
			return array( 'success' => false, 'error' => __( 'Google Gemini API key is missing. Please configure it in AI Settings.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['gemini_model'] ) ? $opts['gemini_model'] : 'gemini-2.0-flash';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
		$endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $opts['gemini_api_key'];

		$body = array(
			'system_instruction' => array(
				'parts' => array( array( 'text' => $system ) ),
			),
			'contents'           => array(
				array(
					'parts' => array( array( 'text' => $user ) ),
				),
			),
			'generationConfig'   => array(
				'temperature'     => (float) $opts['temperature'],
				'maxOutputTokens' => (int) $opts['max_tokens'],
			),
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['error'] ) ) {
			return array( 'success' => false, 'error' => $data['error']['message'] );
		}

		$text   = isset( $data['candidates'][0]['content']['parts'][0]['text'] ) ? trim( $data['candidates'][0]['content']['parts'][0]['text'] ) : '';
		$tokens = isset( $data['usageMetadata']['totalTokenCount'] ) ? (int) $data['usageMetadata']['totalTokenCount'] : 0;

		self::log_usage( 'gemini', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * Anthropic Claude API Client.
	 */
	private static function call_claude( $system, $user, $opts, $action ) {
		if ( empty( $opts['claude_api_key'] ) ) {
			return array( 'success' => false, 'error' => __( 'Anthropic Claude API key is missing. Please configure it in AI Settings.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['claude_model'] ) ? $opts['claude_model'] : 'claude-3-5-sonnet-20241022';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
		$endpoint = 'https://api.anthropic.com/v1/messages';

		$body = array(
			'model'      => $model,
			'system'     => $system,
			'messages'   => array(
				array( 'role' => 'user', 'content' => $user ),
			),
			'max_tokens' => (int) $opts['max_tokens'],
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array(
					'x-api-key'         => $opts['claude_api_key'],
					'anthropic-version' => '2023-06-01',
					'Content-Type'      => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['error'] ) ) {
			return array( 'success' => false, 'error' => $data['error']['message'] );
		}

		$text   = isset( $data['content'][0]['text'] ) ? trim( $data['content'][0]['text'] ) : '';
		$tokens = ( isset( $data['usage']['input_tokens'] ) ? $data['usage']['input_tokens'] : 0 ) + ( isset( $data['usage']['output_tokens'] ) ? $data['usage']['output_tokens'] : 0 );

		self::log_usage( 'claude', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * DeepSeek API Client.
	 */
	private static function call_deepseek( $system, $user, $opts, $action ) {
		if ( empty( $opts['deepseek_api_key'] ) ) {
			return array( 'success' => false, 'error' => __( 'DeepSeek API key is missing. Please configure it in AI Settings.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['deepseek_model'] ) ? $opts['deepseek_model'] : 'deepseek-chat';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
		$endpoint = 'https://api.deepseek.com/chat/completions';

		$body = array(
			'model'       => $model,
			'messages'    => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $user ),
			),
			'temperature' => (float) $opts['temperature'],
			'max_tokens'  => (int) $opts['max_tokens'],
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $opts['deepseek_api_key'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['error'] ) ) {
			return array( 'success' => false, 'error' => $data['error']['message'] );
		}

		$text   = isset( $data['choices'][0]['message']['content'] ) ? trim( $data['choices'][0]['message']['content'] ) : '';
		$tokens = isset( $data['usage']['total_tokens'] ) ? (int) $data['usage']['total_tokens'] : 0;

		self::log_usage( 'deepseek', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * Mistral API Client.
	 */
	private static function call_mistral( $system, $user, $opts, $action ) {
		if ( empty( $opts['mistral_api_key'] ) ) {
			return array( 'success' => false, 'error' => __( 'Mistral API key is missing. Please configure it in AI Settings.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['mistral_model'] ) ? $opts['mistral_model'] : 'mistral-large-latest';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
		$endpoint = 'https://api.mistral.ai/v1/chat/completions';

		$body = array(
			'model'       => $model,
			'messages'    => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $user ),
			),
			'temperature' => (float) $opts['temperature'],
			'max_tokens'  => (int) $opts['max_tokens'],
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $opts['mistral_api_key'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['error'] ) ) {
			return array( 'success' => false, 'error' => $data['error']['message'] );
		}

		$text   = isset( $data['choices'][0]['message']['content'] ) ? trim( $data['choices'][0]['message']['content'] ) : '';
		$tokens = isset( $data['usage']['total_tokens'] ) ? (int) $data['usage']['total_tokens'] : 0;

		self::log_usage( 'mistral', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * Custom OpenAI-Compatible API Client.
	 */
	private static function call_custom( $system, $user, $opts, $action ) {
		if ( empty( $opts['custom_api_url'] ) ) {
			return array( 'success' => false, 'error' => __( 'Custom API Endpoint URL is missing.', 'gitysoft-seo-premium' ) );
		}

		$model    = ! empty( $opts['custom_model'] ) ? $opts['custom_model'] : 'default';
		$endpoint = $opts['custom_api_url'];

		$body = array(
			'model'       => $model,
			'messages'    => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $user ),
			),
			'temperature' => (float) $opts['temperature'],
			'max_tokens'  => (int) $opts['max_tokens'],
		);

		$headers = array( 'Content-Type' => 'application/json' );
		if ( ! empty( $opts['custom_api_key'] ) ) {
			$headers['Authorization'] = 'Bearer ' . $opts['custom_api_key'];
		}

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		$text   = isset( $data['choices'][0]['message']['content'] ) ? trim( $data['choices'][0]['message']['content'] ) : '';
		$tokens = isset( $data['usage']['total_tokens'] ) ? (int) $data['usage']['total_tokens'] : 0;

		self::log_usage( 'custom', $model, $action, $tokens );

		return array(
			'success' => true,
			'text'    => $text,
			'tokens'  => $tokens,
			'model'   => $model,
		);
	}

	/**
	 * Log token usage to database.
	 */
	private static function log_usage( $provider, $model, $action, $total_tokens ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'gseo_ai_usage',
			array(
				'provider'     => $provider,
				'model'        => $model,
				'action'       => $action,
				'total_tokens' => $total_tokens,
				'user_id'      => get_current_user_id(),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s' )
		);
	}
}

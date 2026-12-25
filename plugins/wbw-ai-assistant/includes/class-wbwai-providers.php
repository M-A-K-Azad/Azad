<?php
/**
 * AI providers: Claude (Anthropic Messages API), OpenAI-compatible Chat Completions and Google Gemini.
 * Each runs its own tool loop over WBWAI_Tools. Keys are read on the server and never leave it.
 *
 * @package WBWAIAssistant
 */

defined( 'ABSPATH' ) || exit;

class WBWAI_Providers {

	const MAX_ROUNDS = 4;

	/**
	 * Answers the conversation.
	 *
	 * @param array  $history  [ [ role => user|assistant, text => string ] ], last item is the visitor's message.
	 * @param string $provider anthropic|openai|gemini.
	 * @return array { ok: bool, text: string, in: int, out: int, error: string, refused: bool }
	 */
	public static function answer( $history, $provider ) {
		$key = WBWAI_Core::api_key();
		if ( '' === $key ) {
			return self::fail( 'no_key', 'No API key is saved.' );
		}
		switch ( $provider ) {
			case 'anthropic':
				return self::anthropic( $history, $key );
			case 'openai':
				return self::openai( $history, $key );
			case 'gemini':
				return self::gemini( $history, $key );
		}
		return self::fail( 'provider', 'Unknown provider.' );
	}

	private static function fail( $code, $msg, $extra = array() ) {
		return array_merge(
			array(
				'ok'      => false,
				'text'    => '',
				'in'      => 0,
				'out'     => 0,
				'error'   => $code . ': ' . $msg,
				'refused' => false,
			),
			$extra
		);
	}

	private static function ok( $text, $in, $out, $extra = array() ) {
		return array_merge(
			array(
				'ok'      => true,
				'text'    => trim( (string) $text ),
				'in'      => (int) $in,
				'out'     => (int) $out,
				'error'   => '',
				'refused' => false,
			),
			$extra
		);
	}

	/**
	 * POSTs JSON. Retries once on rate limits, overload and server errors.
	 *
	 * @return array { code: int, body: object|null, raw: string, error: string }
	 */
	private static function post( $url, $headers, $body ) {
		$payload = wp_json_encode( $body );
		$tries   = 0;
		do {
			++$tries;
			$res = wp_remote_post(
				$url,
				array(
					'timeout' => (int) apply_filters( 'wbwai_http_timeout', 45 ),
					'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
					'body'    => $payload,
				)
			);
			if ( is_wp_error( $res ) ) {
				$out = array(
					'code'  => 0,
					'body'  => null,
					'raw'   => '',
					'error' => $res->get_error_message(),
				);
			} else {
				$raw = (string) wp_remote_retrieve_body( $res );
				$out = array(
					'code'  => (int) wp_remote_retrieve_response_code( $res ),
					'body'  => json_decode( $raw ), // Objects, so empty JSON objects survive being sent back.
					'raw'   => $raw,
					'error' => '',
				);
			}
			$retry = $tries < 2 && ( 0 === $out['code'] || 429 === $out['code'] || $out['code'] >= 500 );
			if ( $retry ) {
				$wait = is_wp_error( $res ) ? 1 : (int) wp_remote_retrieve_header( $res, 'retry-after' );
				sleep( max( 1, min( 3, $wait ) ) );
			}
		} while ( $retry );
		return $out;
	}

	/** Readable error text from a provider response, without echoing anything secret. */
	private static function http_error( $r ) {
		if ( $r['error'] ) {
			return self::fail( 'http', $r['error'] );
		}
		$msg = '';
		if ( is_object( $r['body'] ) && isset( $r['body']->error ) ) {
			$e   = $r['body']->error;
			$msg = is_object( $e ) ? trim( ( isset( $e->type ) ? $e->type . ' – ' : '' ) . ( $e->message ?? '' ) ) : (string) $e;
		}
		if ( '' === $msg ) {
			$msg = mb_substr( wp_strip_all_tags( $r['raw'] ), 0, 200 );
		}
		return self::fail( 'http_' . $r['code'], $msg );
	}

	/** Neutral tool result text. */
	private static function tool_json( $name, $input ) {
		return wp_json_encode( WBWAI_Tools::run( $name, $input ) );
	}

	/** Converts a decoded object (tool input) to an array. */
	private static function to_array( $v ) {
		return is_object( $v ) || is_array( $v ) ? json_decode( wp_json_encode( $v ), true ) : array();
	}

	/* ------------------------------------------------------------ Claude */

	private static function anthropic( $history, $key ) {
		$o     = WBWAI_Core::options();
		$model = trim( (string) $o['model'] ) ? trim( (string) $o['model'] ) : 'claude-opus-5-6';

		$messages = array();
		foreach ( $history as $m ) {
			$messages[] = array(
				'role'    => 'assistant' === $m['role'] ? 'assistant' : 'user',
				'content' => (string) $m['text'],
			);
		}
		$tools = array();
		foreach ( WBWAI_Tools::definitions() as $t ) {
			$tools[] = array(
				'name'         => $t['name'],
				'description'  => $t['description'],
				'input_schema' => $t['schema'],
			);
		}
		$body = array(
			'model'       => $model,
			'max_tokens'  => max( 256, (int) $o['max_tokens'] ),
			'system'      => array(
				array(
					'type'          => 'text',
					'text'          => WBWAI_Tools::system_prompt(),
					'cache_control' => array( 'type' => 'ephemeral' ),
				),
			),
			'tools'       => $tools,
			'tool_choice' => array( 'type' => 'auto' ),
		);
		// Effort controls depth and cost on current models; older ones reject it.
		if ( preg_match( '/^claude-(opus-(4-[5-9]|5)|sonnet-(4-6|5)|haiku-5|fable|mythos)/', $model ) && in_array( $o['effort'], array( 'low', 'medium', 'high' ), true ) ) {
			$body['output_config'] = array( 'effort' => $o['effort'] );
		}
		$headers = array(
			'x-api-key'         => $key,
			'anthropic-version' => '2026-10-21',
		);
		// If a safety check declines a request, let the API answer with a suitable fallback model.
		if ( preg_match( '/^claude-(fable-5|opus-5|sonnet-5-[56])/', $model ) ) {
			$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
			$body['fallbacks']         = 'default';
		}

		$in          = 0;
		$out         = 0;
		$schema_redo = false;
		for ( $round = 0; $round < self::MAX_ROUNDS; $round++ ) {
			$body['messages'] = $messages;
			$r                = self::post( 'https://api.anthropic.com/v1/messages', $headers, $body );
			if ( 200 !== $r['code'] || ! is_object( $r['body'] ) ) {
				return self::http_error( $r );
			}
			$res = $r['body'];
			if ( isset( $res->usage ) ) {
				$in  += (int) ( $res->usage->input_tokens ?? 0 ) + (int) ( $res->usage->cache_read_input_tokens ?? 0 ) + (int) ( $res->usage->cache_creation_input_tokens ?? 0 );
				$out += (int) ( $res->usage->output_tokens ?? 0 );
			}
			$stop = (string) ( $res->stop_reason ?? '' );
			if ( 'refusal' === $stop ) {
				return self::ok( '', $in, $out, array( 'refused' => true ) );
			}
			if ( 'schema_enforcement_failed' === $stop ) {
				// Discard this response, run none of its tool calls, and ask once more.
				if ( $schema_redo ) {
					return self::fail( 'schema', 'The model could not produce a valid tool call.' );
				}
				$schema_redo = true;
				--$round;
				continue;
			}
			$content = isset( $res->content ) && is_array( $res->content ) ? $res->content : array();
			$text    = '';
			$calls   = array();
			foreach ( $content as $block ) {
				if ( 'text' === ( $block->type ?? '' ) ) {
					$text .= $block->text;
				} elseif ( 'tool_use' === ( $block->type ?? '' ) ) {
					$calls[] = $block;
				}
			}
			if ( 'tool_use' !== $stop || ! $calls ) {
				return self::ok( $text, $in, $out );
			}
			// Send the assistant turn back unchanged (thinking blocks included), then all results in one user turn.
			$messages[] = array(
				'role'    => 'assistant',
				'content' => $content,
			);
			$results    = array();
			foreach ( $calls as $c ) {
				$results[] = array(
					'type'        => 'tool_result',
					'tool_use_id' => $c->id,
					'content'     => self::tool_json( $c->name, self::to_array( $c->input ) ),
				);
			}
			$messages[] = array(
				'role'    => 'user',
				'content' => $results,
			);
		}
		return self::fail( 'rounds', 'Too many tool rounds.', array( 'in' => $in, 'out' => $out ) );
	}

	/* ------------------------------------------------------------ OpenAI-compatible */

	private static function openai( $history, $key ) {
		$o     = WBWAI_Core::options();
		$model = trim( (string) $o['openai_model'] );
		if ( '' === $model ) {
			return self::fail( 'model', 'Enter a model name for the OpenAI-compatible provider.' );
		}
		$base     = untrailingslashit( esc_url_raw( $o['base_url'] ? $o['base_url'] : 'https://api.openai.com/v1' ) );
		$messages = array(
			array(
				'role'    => 'system',
				'content' => WBWAI_Tools::system_prompt(),
			),
		);
		foreach ( $history as $m ) {
			$messages[] = array(
				'role'    => 'assistant' === $m['role'] ? 'assistant' : 'user',
				'content' => (string) $m['text'],
			);
		}
		$tools = array();
		foreach ( WBWAI_Tools::definitions() as $t ) {
			$tools[] = array(
				'type'     => 'function',
				'function' => array(
					'name'        => $t['name'],
					'description' => $t['description'],
					'parameters'  => $t['schema'],
				),
			);
		}
		$body = array(
			'model'       => $model,
			'tools'       => $tools,
			'tool_choice' => 'auto',
		);
		$max  = max( 256, (int) $o['max_tokens'] );
		if ( false !== strpos( $base, 'api.openai.com' ) ) {
			$body['max_completion_tokens'] = $max;
		} else {
			$body['max_tokens'] = $max;
		}
		$headers = array( 'Authorization' => 'Bearer ' . $key );

		$in  = 0;
		$out = 0;
		for ( $round = 0; $round < self::MAX_ROUNDS; $round++ ) {
			$body['messages'] = $messages;
			$r                = self::post( $base . '/chat/completions', $headers, $body );
			if ( 200 !== $r['code'] || ! is_object( $r['body'] ) || empty( $r['body']->choices ) ) {
				return self::http_error( $r );
			}
			$res = $r['body'];
			if ( isset( $res->usage ) ) {
				$in  += (int) ( $res->usage->prompt_tokens ?? 0 );
				$out += (int) ( $res->usage->completion_tokens ?? 0 );
			}
			$choice = $res->choices[0];
			$msg    = $choice->message ?? null;
			if ( ! $msg ) {
				return self::fail( 'empty', 'Empty answer.' );
			}
			if ( 'content_filter' === ( $choice->finish_reason ?? '' ) || ! empty( $msg->refusal ) ) {
				return self::ok( '', $in, $out, array( 'refused' => true ) );
			}
			$calls = isset( $msg->tool_calls ) && is_array( $msg->tool_calls ) ? $msg->tool_calls : array();
			if ( ! $calls ) {
				return self::ok( is_string( $msg->content ?? null ) ? $msg->content : '', $in, $out );
			}
			$messages[] = $msg;
			foreach ( $calls as $c ) {
				$args       = json_decode( (string) ( $c->function->arguments ?? '' ), true );
				$messages[] = array(
					'role'         => 'tool',
					'tool_call_id' => $c->id,
					'content'      => is_array( $args ) ? self::tool_json( $c->function->name, $args ) : wp_json_encode( array( 'error' => 'Arguments were not valid JSON. Try again.' ) ),
				);
			}
		}
		return self::fail( 'rounds', 'Too many tool rounds.', array( 'in' => $in, 'out' => $out ) );
	}

	/* ------------------------------------------------------------ Gemini */

	private static function gemini( $history, $key ) {
		$o     = WBWAI_Core::options();
		$model = trim( (string) $o['gemini_model'] );
		if ( '' === $model || ! preg_match( '/^[a-zA-Z0-9._-]+$/', $model ) ) {
			return self::fail( 'model', 'Enter a valid Gemini model name.' );
		}
		$contents = array();
		foreach ( $history as $m ) {
			$contents[] = array(
				'role'  => 'assistant' === $m['role'] ? 'model' : 'user',
				'parts' => array( array( 'text' => (string) $m['text'] ) ),
			);
		}
		$decl = array();
		foreach ( WBWAI_Tools::definitions() as $t ) {
			$decl[] = array(
				'name'        => $t['name'],
				'description' => $t['description'],
				'parameters'  => $t['schema'],
			);
		}
		$body    = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => WBWAI_Tools::system_prompt() ) ) ),
			'tools'             => array( array( 'functionDeclarations' => $decl ) ),
			'generationConfig'  => array( 'maxOutputTokens' => max( 256, (int) $o['max_tokens'] ) ),
		);
		$url     = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';
		$headers = array( 'x-goog-api-key' => $key );

		$in  = 0;
		$out = 0;
		for ( $round = 0; $round < self::MAX_ROUNDS; $round++ ) {
			$body['contents'] = $contents;
			$r                = self::post( $url, $headers, $body );
			if ( 200 !== $r['code'] || ! is_object( $r['body'] ) ) {
				return self::http_error( $r );
			}
			$res = $r['body'];
			if ( isset( $res->usageMetadata ) ) {
				$in  += (int) ( $res->usageMetadata->promptTokenCount ?? 0 );
				$out += (int) ( $res->usageMetadata->candidatesTokenCount ?? 0 );
			}
			if ( empty( $res->candidates ) ) {
				return self::ok( '', $in, $out, array( 'refused' => true ) );
			}
			$cand = $res->candidates[0];
			if ( in_array( (string) ( $cand->finishReason ?? '' ), array( 'SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII' ), true ) ) {
				return self::ok( '', $in, $out, array( 'refused' => true ) );
			}
			$parts = isset( $cand->content->parts ) && is_array( $cand->content->parts ) ? $cand->content->parts : array();
			$text  = '';
			$calls = array();
			foreach ( $parts as $p ) {
				if ( isset( $p->functionCall ) ) {
					$calls[] = $p->functionCall;
				} elseif ( isset( $p->text ) && empty( $p->thought ) ) {
					$text .= $p->text;
				}
			}
			if ( ! $calls ) {
				return self::ok( $text, $in, $out );
			}
			$contents[] = $cand->content; // Unchanged, so thought signatures are kept.
			$resp       = array();
			foreach ( $calls as $c ) {
				$resp[] = array(
					'functionResponse' => array(
						'name'     => $c->name,
						'response' => array( 'result' => WBWAI_Tools::run( $c->name, self::to_array( $c->args ?? array() ) ) ),
					),
				);
			}
			$contents[] = array(
				'role'  => 'user',
				'parts' => $resp,
			);
		}
		return self::fail( 'rounds', 'Too many tool rounds.', array( 'in' => $in, 'out' => $out ) );
	}
}

<?php
/**
 * Web home of the Twin Agent (PHASE-0.90 S90-W2/W4, R-CONTACT-ID): who is the OWNER and who are the STAFF of this site's own
 * web channel (Ask Brain, `/gpt/`) when the site has no Zalo number to answer through.
 *
 * Roles come from server facts only (R-TAA-3): the owner is the site's primary administrator
 * (option `bizcity_twin_web_owner_user_id`, else the user of `admin_email`, else the first administrator); every other
 * user that holds ≥ 1 agent mode (agent-mode-access@1) is staff; everybody else is a customer. The same list is projected to
 * the cell as the web-home block (owner-agent-block@1.4, no Zalo UID) through the Hub `PUT zalo-hub/web-home`; the cell checks
 * a web owner against it (S90-A5), so the site's `role` is never the only proof.
 *
 * The push is lazy and cheap: the block is rebuilt at most once a minute (and when `bizcity_agent_modes_changed` fires), hashed,
 * and sent only when the hash changed. A failed push never blocks a turn: the cell keeps its previous block and fails closed
 * to customer for anyone it cannot prove.
 *
 * // @axis twin-agent-axis@1 seam SEAM-2
 *
 * @package BizCity_Twin_AI
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'BizCity_Twin_Web_Home', false ) ) {
	return;
}

final class BizCity_Twin_Web_Home {

	const OWNER_OPTION   = 'bizcity_twin_web_owner_user_id';
	const PUSHED_OPTION  = 'bizcity_twin_web_home_pushed';
	const STATE_OPTION   = 'bizcity_twin_web_home_state'; // [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q5 — {ok, code, at} of the last push: "Bước 1–2 xong" for the Kho
	const CHECK_KEY      = 'bizcity_twin_web_home_checked';
	const PEOPLE_KEY     = 'bizcity_twin_web_home_people';
	const CHECK_TTL      = 60;
	const STAFF_MAX      = 20; // cell MAX_STAFF_PRINCIPALS
	const PATH           = '/zalo-hub/web-home';
	const TOKEN_OPTION   = 'bizcity_twin_web_bridge_token';
	const FILTER         = 'bizcity_twin_web_home'; // false ⇒ the old behaviour (no number ⇒ PHP), the documented way back
	const CANDIDATE_ROLES = array( 'administrator', 'editor', 'shop_manager', 'author', 'contributor' );
	const KHO_STATE_OPTION = 'bizcity_twin_kho_nudge_state'; // [2026-12-07 11:10 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q7 — what the cell answered to the last "a file entered the Kho"
	const KHO_LOCK         = 'bizcity_twin_kho_nudge_lock';
	const KHO_LOCK_TTL     = 10; // several uploads in a row: one nudge (the cell sweeps the whole Kho, not one file)

	/**
	 * Test seams: option(name, default) · update_option(name, value) · people(): list<{user_id,user_hash,modes[]}> ·
	 * owner_user_id(): int · person(user_id): array (bundle_person shape) · push(body): bool · instance(): string · enabled(): bool
	 *
	 * @var array<string,callable>
	 */
	public static $readers = array();

	public static function enabled(): bool {
		if ( isset( self::$readers['enabled'] ) ) {
			return (bool) call_user_func( self::$readers['enabled'] );
		}
		return ! function_exists( 'apply_filters' ) || (bool) apply_filters( self::FILTER, true );
	}

	/** The site's web channel id (`channel_ref` of the `wp` contact): its installation id, shared with the Hub registration. */
	public static function channel_ref(): string {
		if ( isset( self::$readers['instance'] ) ) {
			return (string) call_user_func( self::$readers['instance'] );
		}
		return class_exists( 'BizCity_Contact_Identity' ) ? BizCity_Contact_Identity::site_instance() : '';
	}

	/** Candidate people (≥ 1 mode, hash known), owner first. @return list<array{user_id:int,user_hash:string,modes:string[]}> */
	public static function people(): array {
		if ( isset( self::$readers['people'] ) ) {
			return (array) call_user_func( self::$readers['people'] );
		}
		$cached = function_exists( 'get_transient' ) ? get_transient( self::PEOPLE_KEY ) : false;
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$out = array();
		if ( function_exists( 'get_users' ) && class_exists( 'BizCity_Agent_Mode_Access' ) ) {
			$users = (array) get_users( array( 'role__in' => self::CANDIDATE_ROLES, 'number' => self::STAFF_MAX + 5, 'fields' => 'ID', 'orderby' => 'ID' ) );
			foreach ( $users as $uid ) {
				$uid   = (int) $uid;
				$modes = BizCity_Agent_Mode_Access::modes_for_user( $uid );
				$hash  = BizCity_Agent_Mode_Access::user_hash( $uid );
				if ( $uid > 0 && $modes && '' !== $hash ) {
					$out[] = array( 'user_id' => $uid, 'user_hash' => $hash, 'modes' => array_values( $modes ) );
				}
			}
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( self::PEOPLE_KEY, $out, self::CHECK_TTL );
		}
		return $out;
	}

	/** The site's primary owner among `people()`: configured user, else admin_email's user, else the first administrator. */
	public static function owner_user_id( array $people = array() ): int {
		if ( isset( self::$readers['owner_user_id'] ) ) {
			return (int) call_user_func( self::$readers['owner_user_id'] );
		}
		$people = $people ? $people : self::people();
		$ids    = array_map( static function ( $p ) { return (int) $p['user_id']; }, $people );
		$cfg    = (int) self::option( self::OWNER_OPTION, 0 );
		if ( $cfg > 0 && in_array( $cfg, $ids, true ) ) {
			return $cfg;
		}
		if ( function_exists( 'get_option' ) && function_exists( 'get_user_by' ) ) {
			$u = get_user_by( 'email', (string) get_option( 'admin_email', '' ) );
			if ( $u && in_array( (int) $u->ID, $ids, true ) ) {
				return (int) $u->ID;
			}
		}
		foreach ( $people as $p ) {
			if ( class_exists( 'BizCity_Agent_Mode_Access' ) && BizCity_Agent_Mode_Access::is_site_admin( (int) $p['user_id'] ) ) {
				return (int) $p['user_id'];
			}
		}
		return 0;
	}

	/**
	 * Server-side role of a user on the web home.
	 *
	 * @return array{role:string,role_evidence:string,modes:string[],user_hash:string}
	 */
	public static function role_of( int $user_id ): array {
		$none = array( 'role' => 'customer', 'role_evidence' => 'default_customer', 'modes' => array(), 'user_hash' => '' );
		if ( $user_id <= 0 ) {
			return $none;
		}
		$people = self::people();
		$owner  = self::owner_user_id( $people );
		foreach ( $people as $p ) {
			if ( (int) $p['user_id'] !== $user_id ) {
				continue;
			}
			return array(
				'role'          => ( $owner === $user_id ) ? 'owner' : 'staff',
				'role_evidence' => 'wp_principal',
				'modes'         => array_values( $p['modes'] ),
				'user_hash'     => (string) $p['user_hash'],
			);
		}
		return $none;
	}

	/**
	 * Credential the Hub presents when it carries the cell's MCP calls to this site's web bridge (BizCity_Twin_Web_Bridge_REST).
	 * Random, created once, kept in an option (autoload off); only ever sent to the Hub over the site's 1API key.
	 */
	public static function bridge_token(): string {
		if ( isset( self::$readers['bridge_token'] ) ) {
			return (string) call_user_func( self::$readers['bridge_token'] );
		}
		$t = (string) self::option( self::TOKEN_OPTION, '' );
		if ( strlen( $t ) < 32 ) {
			$t = function_exists( 'wp_generate_password' ) ? wp_generate_password( 48, false, false ) : bin2hex( random_bytes( 24 ) );
			self::update_option( self::TOKEN_OPTION, $t );
		}
		return $t;
	}

	/** Public MCP URL of this site's web bridge ('' when the bridge class is not loaded) */
	public static function bridge_url(): string {
		if ( isset( self::$readers['bridge_url'] ) ) {
			return (string) call_user_func( self::$readers['bridge_url'] );
		}
		return class_exists( 'BizCity_Twin_Web_Bridge_REST' ) ? BizCity_Twin_Web_Bridge_REST::url() : '';
	}

	/**
	 * Active owner/staff of the web home with this user_hash, as a delegation principal {role, user_id, user_hash, modes}, or null.
	 * The ONLY way the web bridge learns who is calling (never from the request).
	 */
	public static function principal_by_hash( string $hash ): ?array {
		$hash = strtolower( trim( $hash ) );
		if ( 1 !== preg_match( '/^[0-9a-f]{64}$/', $hash ) ) {
			return null;
		}
		$people = self::people();
		$owner  = self::owner_user_id( $people );
		foreach ( $people as $p ) {
			if ( hash_equals( strtolower( (string) $p['user_hash'] ), $hash ) ) {
				return array(
					'role'      => ( (int) $p['user_id'] === $owner ) ? 'owner' : 'staff',
					'user_id'   => (int) $p['user_id'],
					'user_hash' => $hash,
					'modes'     => array_values( $p['modes'] ),
				);
			}
		}
		return null;
	}

	/** owner-agent-block@1.4 for the web home (no Zalo UID; the people are projected with their Identity Hub person). */
	public static function block(): array {
		$people = self::people();
		$owner  = self::owner_user_id( $people );
		$block  = array( 'enabled' => false, 'principal' => null, 'capture' => array( 'files' => false, 'remember' => false ), 'owner_knowledge_ref' => '', 'staff' => array() );
		foreach ( $people as $p ) {
			$uid    = (int) $p['user_id'];
			$person = isset( self::$readers['person'] ) ? (array) call_user_func( self::$readers['person'], $uid ) : ( class_exists( 'BizCity_Contact_Identity' ) ? BizCity_Contact_Identity::bundle_person( $uid ) : array() );
			if ( $uid === $owner ) {
				$block['enabled']   = true;
				$block['principal'] = array( 'user_hash' => $p['user_hash'], 'modes' => array_values( $p['modes'] ) ) + $person;
			} elseif ( count( $block['staff'] ) < self::STAFF_MAX ) {
				// the cell keys a staff entry by a uid string: there is no Zalo UID here, so a stable non-numeric id (never a Zalo sender)
				$block['staff'][] = array( 'uid' => 'web:' . $uid, 'user_hash' => $p['user_hash'], 'modes' => array_values( $p['modes'] ), 'capture' => array( 'files' => false, 'remember' => false ) ) + $person;
			}
		}
		// [2026-10-25 Johnny Chu - Chu Hoàng Anh] PHASE-0.136 D136-26 — owner-agent-block@1.7: the owner and staff of the web home talk to the Quản gia (customers / guests keep the default Guru)
		$owner_guru = isset( self::$readers['owner_guru'] ) ? (int) call_user_func( self::$readers['owner_guru'] ) : ( class_exists( 'BizCity_Guru_Seed' ) ? BizCity_Guru_Seed::owner_character_id() : 0 );
		if ( $owner_guru > 0 && $block['enabled'] ) {
			$block['guru_ref'] = 'guru:' . $owner_guru;
		}
		return $block;
	}

	/**
	 * Push the block to the cell when it changed since the last successful push. Cheap on the hot path: one transient read
	 * within a minute. Returns true when the cell has the current block (unchanged or just pushed).
	 */
	public static function ensure_pushed( bool $force = false ): bool {
		if ( ! $force && function_exists( 'get_transient' ) && get_transient( self::CHECK_KEY ) ) {
			return true;
		}
		$channel = self::channel_ref();
		if ( '' === $channel ) {
			return false;
		}
		$body = array( 'channel_ref' => $channel, 'owner_agent' => self::block() );
		$url  = self::bridge_url();
		if ( '' !== $url ) {
			// Hub keeps it encrypted and uses it to carry the cell's MCP calls to this site (R-CID-4: the channel belongs to this key)
			$body['callback'] = array( 'url' => $url, 'token' => self::bridge_token() );
		}
		$hash = hash( 'sha256', wp_json_encode( $body ) );
		$ok   = true;
		if ( (string) self::option( self::PUSHED_OPTION, '' ) !== $hash ) {
			$ok = self::push( $body );
			if ( $ok ) {
				self::update_option( self::PUSHED_OPTION, $hash );
			}
		}
		if ( $ok && function_exists( 'set_transient' ) ) {
			set_transient( self::CHECK_KEY, 1, self::CHECK_TTL );
		}
		return $ok;
	}

	/**
	 * [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q1 — push without waiting for a web turn (owner 07/12: "chỉ cần API key active"): the key was saved, a file entered the Kho, or the
	 * five-minute tick. A site with no Zalo number gets its web home on the cell, so the cell reads its Kho. Cheap: one transient read within a minute.
	 */
	public static function kick(): void {
		if ( ! self::enabled() || self::owner_user_id() <= 0 ) {
			return;
		}
		self::ensure_pushed();
	}

	/** [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q1 — the site key changed: the same block must go again, signed by the new key (the hash of the body did not change). */
	public static function on_key_changed(): void {
		self::invalidate();
		self::update_option( self::PUSHED_OPTION, '' );
		if ( function_exists( 'add_action' ) && function_exists( 'did_action' ) && ! did_action( 'shutdown' ) ) {
			add_action( 'shutdown', array( __CLASS__, 'kick' ) );
		}
	}

	/**
	 * [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q5 — did the cell take this site's web home? {ok, code, at}; code: '' | key_inactive (no key / the Hub refused it) | push_failed | never.
	 * A site that pushed before this field existed (hash saved) counts as ok.
	 */
	public static function push_state(): array {
		$s = self::option( self::STATE_OPTION, array() );
		if ( is_array( $s ) && isset( $s['ok'] ) ) {
			return array( 'ok' => (bool) $s['ok'], 'code' => (string) ( $s['code'] ?? '' ), 'at' => (int) ( $s['at'] ?? 0 ) );
		}
		return '' !== (string) self::option( self::PUSHED_OPTION, '' ) ? array( 'ok' => true, 'code' => '', 'at' => 0 ) : array( 'ok' => false, 'code' => 'never', 'at' => 0 );
	}

	private static function record( bool $ok, string $code ): bool {
		self::update_option( self::STATE_OPTION, array( 'ok' => $ok, 'code' => $ok ? '' : $code, 'at' => time() ) );
		return $ok;
	}

	/** Forget the caches (agent modes changed): the next turn rebuilds and re-pushes if the block differs. */
	public static function invalidate(): void {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( self::CHECK_KEY );
			delete_transient( self::PEOPLE_KEY );
		}
	}

	private static function push( array $body ): bool {
		// [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q5 — every attempt leaves its result (push_state) so the Kho can say "Bước 1–2 xong" or why not
		if ( isset( self::$readers['push'] ) ) {
			$ok = (bool) call_user_func( self::$readers['push'], $body );
			return self::record( $ok, 'push_failed' );
		}
		$r = self::send( $body, 8 );
		if ( 'no_client' === $r['code'] ) {
			return false;
		}
		return self::record( '' === $r['code'], $r['code'] );
	}

	/**
	 * [2026-12-07 11:10 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q7 — one PUT to the Hub's web-home door. {code: '' | key_inactive | push_failed | no_client, status, data}. Shared by push() and nudge_kho().
	 *
	 * @return array{code:string,status:int,data:array}
	 */
	private static function send( array $body, int $timeout ): array {
		if ( isset( self::$readers['send'] ) ) {
			return (array) call_user_func( self::$readers['send'], $body );
		}
		if ( ! class_exists( 'BizCity_Zalo_Personal_Hub_Client' ) || ! method_exists( 'BizCity_Zalo_Personal_Hub_Client', 'stream_target' ) || ! function_exists( 'wp_remote_request' ) ) {
			return array( 'code' => 'no_client', 'status' => 0, 'data' => array() );
		}
		$t = BizCity_Zalo_Personal_Hub_Client::instance()->stream_target( self::PATH );
		if ( ! is_array( $t ) || empty( $t['key'] ) ) {
			return array( 'code' => 'key_inactive', 'status' => 0, 'data' => array() );
		}
		$headers = array( 'Authorization' => 'Bearer ' . (string) $t['key'], 'Content-Type' => 'application/json', 'X-Site-URL' => function_exists( 'home_url' ) ? home_url() : '' );
		foreach ( (array) ( $t['headers'] ?? array() ) as $k => $v ) {
			$headers[ $k ] = $v;
		}
		$r = wp_remote_request( (string) $t['url'], array( 'method' => 'PUT', 'timeout' => $timeout, 'redirection' => 0, 'headers' => $headers, 'body' => wp_json_encode( $body ) ) );
		if ( is_wp_error( $r ) ) {
			return array( 'code' => 'push_failed', 'status' => 0, 'data' => array() );
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		$data = json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$data = is_array( $data ) ? $data : array();
		if ( in_array( $code, array( 401, 402, 403 ), true ) ) {
			return array( 'code' => 'key_inactive', 'status' => $code, 'data' => $data );
		}
		return array( 'code' => ( $code >= 200 && $code < 300 && ! empty( $data['ok'] ) ) ? '' : 'push_failed', 'status' => $code, 'data' => $data );
	}

	/**
	 * [2026-12-07 11:10 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q7 (owner 07/12: "nếu đẩy được về zalo-hub thì phải hiện luôn, sao lại chờ 5 phút?" · "không có trạng thái nào để theo dõi việc đã đẩy thành công về zalo-hub để chạy ocr")
	 * A file entered the Kho: tell the cell now (PUT web-home {channel_ref, kho_nudge} through the Hub, which also re-pins the web channel); the cell sweeps this tenant within
	 * seconds instead of at its 5-minute beat, and answers what it will do. The answer is kept (kho_state) and turned into one sentence for the person who uploaded (kho_text).
	 * At most one call per KHO_LOCK_TTL seconds (a batch of uploads shares it). Never throws.
	 *
	 * @return array{ok:bool,code:string,at:int,sweep:string,plan:string,owner:bool,via:string,owner_user_id:int,uploader:int,throttled?:bool}
	 */
	public static function nudge_kho( int $uploader = 0 ): array {
		if ( ! self::enabled() ) {
			return self::kho_record( false, 'off', array(), $uploader );
		}
		if ( function_exists( 'get_transient' ) && get_transient( self::KHO_LOCK ) ) {
			return array_merge( self::kho_state(), array( 'throttled' => true, 'uploader' => $uploader ) );
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( self::KHO_LOCK, 1, self::KHO_LOCK_TTL );
		}
		$channel = self::channel_ref();
		if ( '' === $channel ) {
			return self::kho_record( false, 'no_channel', array(), $uploader );
		}
		$r = self::send( array( 'channel_ref' => $channel, 'kho_nudge' => true ), 5 );
		if ( 'no_client' === $r['code'] ) {
			return self::kho_record( false, 'push_failed', array(), $uploader );
		}
		$kho = is_array( $r['data']['kho'] ?? null ) ? $r['data']['kho'] : array();
		return self::kho_record( '' === $r['code'], $r['code'], $kho, $uploader );
	}

	/** [2026-12-07 11:10 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q7 — the cell's last answer to a Kho nudge ({ok:false, code:'never'} before the first one). */
	public static function kho_state(): array {
		$s = self::option( self::KHO_STATE_OPTION, array() );
		return is_array( $s ) && isset( $s['ok'] ) ? $s : array( 'ok' => false, 'code' => 'never', 'at' => 0, 'sweep' => '', 'plan' => '', 'owner' => false, 'via' => '', 'owner_user_id' => 0, 'uploader' => 0 );
	}

	private static function kho_record( bool $ok, string $code, array $kho, int $uploader ): array {
		$last  = is_array( $kho['last_sweep'] ?? null ) ? $kho['last_sweep'] : array();
		$state = array(
			'ok'            => $ok,
			'code'          => $ok ? '' : $code,
			'at'            => time(),
			'sweep'         => (string) ( $kho['sweep'] ?? '' ),
			'plan'          => (string) ( $kho['plan'] ?? '' ),
			'owner'         => ! empty( $kho['owner'] ),
			'via'           => (string) ( $last['via'] ?? '' ),
			'owner_user_id' => self::owner_user_id(),
			'uploader'      => $uploader,
		);
		self::update_option( self::KHO_STATE_OPTION, $state );
		return $state;
	}

	/**
	 * [2026-12-07 11:10 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q7 — the cell's answer in one sentence for the person who uploaded ('' = all good: the file is being read now). Codes stay in brackets (R-ERR) so support can look them up.
	 */
	public static function kho_text( array $s ): string {
		$code = (string) ( $s['code'] ?? '' );
		if ( 'off' === $code ) {
			return '';
		}
		if ( 'key_inactive' === $code ) {
			return 'Máy đọc chưa nhận tệp: API key của site chưa có hoặc Hub không nhận (key_inactive). Vào Bước 1 kiểm tra key.';
		}
		if ( '' !== $code ) {
			return 'Chưa báo được máy đọc (' . $code . '). Tệp vẫn được đọc ở lượt quét kế tiếp (≤ 5 phút).';
		}
		$plan = (string) ( $s['plan'] ?? '' );
		if ( 'snapshot_missing' === $plan ) {
			return 'Máy đọc đã nhận tin nhưng chưa có quyền gói của key này (Hub chưa gửi — snapshot_missing). Tệp sẽ được đọc ngay khi quyền gói tới.';
		}
		if ( '' !== $plan ) {
			return 'Máy đọc đã nhận tin nhưng gói không cho đọc lúc này (' . $plan . ').';
		}
		if ( empty( $s['owner'] ) && 'number' !== (string) ( $s['via'] ?? '' ) ) {
			return 'Máy đọc chưa có chủ Kho của site này (chưa ai được giao chế độ trợ lý — web_home_no_owner).';
		}
		$owner    = (int) ( $s['owner_user_id'] ?? 0 );
		$uploader = (int) ( $s['uploader'] ?? 0 );
		if ( 'web_home' === (string) ( $s['via'] ?? '' ) && $uploader > 0 && $owner > 0 && $uploader !== $owner ) {
			return 'Site chưa có số Zalo nên máy đọc chỉ đọc Kho của chủ site (tài khoản #' . $owner . '); tệp trong Kho của bạn chưa được đọc (not_web_home_owner).';
		}
		return '';
	}

	private static function option( string $name, $default ) {
		if ( isset( self::$readers['option'] ) ) {
			return call_user_func( self::$readers['option'], $name, $default );
		}
		return function_exists( 'get_option' ) ? get_option( $name, $default ) : $default;
	}

	private static function update_option( string $name, $value ): void {
		if ( isset( self::$readers['update_option'] ) ) {
			call_user_func( self::$readers['update_option'], $name, $value );
			return;
		}
		if ( function_exists( 'update_option' ) ) {
			update_option( $name, $value, false );
		}
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'bizcity_agent_modes_changed', array( 'BizCity_Twin_Web_Home', 'invalidate' ) );
	// [2026-12-07 11:55 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.153 S153-Q1 — Bước 1 (key saved) is enough for the cell to read the Kho: push the web home right after, never wait for a web turn
	add_action( 'add_option_bizcity_llm_api_key', array( 'BizCity_Twin_Web_Home', 'on_key_changed' ) );
	add_action( 'update_option_bizcity_llm_api_key', array( 'BizCity_Twin_Web_Home', 'on_key_changed' ) );
}

<?php
/**
 * Bizcity Twin Brain — All Channel => One Brain
 * Bizcity Twin Brain — Personalized AI Companion Platform
 *
 * @package    Bizcity_Twin_Brain
 * @subpackage Core
 * @copyright  2024-2026 Bizcity — Made in Vietnam 🇻🇳
 * @license    GPL-2.0-or-later
 * @link       https://bizcity.vn
 *
 * This file is part of Bizcity Twin Brain.
 * Unauthorized copying, modification, or distribution is prohibited.
 * Sao chép, chỉnh sửa hoặc phân phối trái phép bị nghiêm cấm.
 *
 * Plugin Name:       Zalo Brain
 * Plugin URI:        https://bizcity.vn
 * Description:       Không gian làm việc Zalo cho từng người trong WordPress — nối công cụ của mình một lần theo một chuẩn, trợ lý làm việc trong quyền của bạn, mỗi việc có sổ ghi và tắt được ở một chỗ. Mở rộng bằng plugin (Zalo Brain CRM — quản lý đội quân cell twin, Automation). [2026-10-16 PHASE-0.116 S116-ZC3 — mô tả theo R-ZALO-BRAIN-CHARTER; "Zalo Brain" chỉ là tên plugin; slug, text domain and code names unchanged]
 * Version:           1.4.0
 * Author:            Johnny Chu (Chu Hoàng Anh)
 * Author URI:        https://bizcity.vn
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bizcity-twin-ai
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

// Guard: mu-plugin loader may have already required this file
if ( defined( 'BIZCITY_TWIN_AI_MAIN_LOADED' ) ) return;
define( 'BIZCITY_TWIN_AI_MAIN_LOADED', true );

// Constants — guarded because compat mu-plugin may have defined them early
if ( ! defined( 'BIZCITY_TWIN_AI_VERSION' ) ) {
    define( 'BIZCITY_TWIN_AI_VERSION', '1.4.0' ); // [2026-10-09] PHASE-0.96 — Zalo Brain: CRM spine in core, CRM plugin split out
}
if ( ! defined( 'BIZCITY_TWIN_AI_VERSION_SOURCE' ) ) {
    // [2026-08-11 Johnny Chu] PHASE-1.23-VERSION-AUTH - identify the main
    // entrypoint when it owns the canonical version definition.
    define( 'BIZCITY_TWIN_AI_VERSION_SOURCE', 'main_constant' );
}
if ( ! defined( 'BIZCITY_TWIN_AI_DIR' ) ) {
    define( 'BIZCITY_TWIN_AI_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'BIZCITY_TWIN_AI_URL' ) ) {
    define( 'BIZCITY_TWIN_AI_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'BIZCITY_DB_PREFIX' ) ) {
    define( 'BIZCITY_DB_PREFIX', 'bizcity_' );
}

// [2026-09-02 09:20 AM Johnny Chu - Chu Hoàng Anh] B2C-F8 — payment and confirmation pages must not boot optional Twin Brain helpers.
$_bizcity_woo_payment_surface = ! empty( $_SERVER['REQUEST_URI'] )
    && ( false !== strpos( (string) $_SERVER['REQUEST_URI'], '/order-pay/' )
        || false !== strpos( (string) $_SERVER['REQUEST_URI'], '/order-received/' )
        || ( isset( $_GET['pay_for_order'], $_GET['key'] ) && 'true' === (string) $_GET['pay_for_order'] && '' !== (string) $_GET['key'] )
        || ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) );
if ( $_bizcity_woo_payment_surface ) {
    return;
}
unset( $_bizcity_woo_payment_surface );

// [2026-08-07 Johnny Chu] R-PERF - the admin TwinChat wrapper only renders an iframe; defer runtime preloads to the iframe/REST request.
$_bizcity_twinchat_admin_shell_request = is_admin()
    && isset( $_GET['page'] )
    && sanitize_key( (string) $_GET['page'] ) === 'bizcity-twinchat';

// [2026-07-15 Johnny Chu] PHASE-KG-PDF-CHUNK — load optional Composer
// dependencies (FPDI/FPDF) used for physical PDF page-window splitting.
$bizcity_composer_autoload = __DIR__ . '/vendor/autoload.php';
// [2026-08-09 Johnny Chu] R-PERF-LOADER-COMPOSER - the TwinChat admin shell
// renders an iframe and does not parse PDF files; keep Composer off this path.
$bizcity_composer_context = ! $_bizcity_twinchat_admin_shell_request
    && (
        ( defined( 'DOING_CRON' ) && DOING_CRON )
        || ( defined( 'WP_CLI' ) && WP_CLI )
        || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
        || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
        || ( ! empty( $_SERVER['REQUEST_URI'] ) && (
            false !== strpos( (string) $_SERVER['REQUEST_URI'], '/wp-json/' )
            || false !== strpos( (string) $_SERVER['REQUEST_URI'], '/tool-' )
            || false !== strpos( (string) $_SERVER['REQUEST_URI'], '/doc/' )
            || false !== strpos( (string) $_SERVER['REQUEST_URI'], '/gpt/' )
            || false !== strpos( (string) $_SERVER['REQUEST_URI'], '/twin/' )
        ) )
    );
if ( $bizcity_composer_context && file_exists( $bizcity_composer_autoload ) ) {
    require_once $bizcity_composer_autoload;
}
unset( $bizcity_composer_autoload, $bizcity_composer_context );


// Feature flags — Twin Core (có thể override trong wp-config.php)
if ( ! defined( 'BIZCITY_TWIN_FOCUS_ENABLED' ) )    define( 'BIZCITY_TWIN_FOCUS_ENABLED', true );
if ( ! defined( 'BIZCITY_TWIN_RESOLVER_ENABLED' ) ) define( 'BIZCITY_TWIN_RESOLVER_ENABLED', true );
if ( ! defined( 'BIZCITY_TWIN_SNAPSHOT_ENABLED' ) )  define( 'BIZCITY_TWIN_SNAPSHOT_ENABLED', false );

// Phase 1.6 — Session Memory Spec (off by default, enable via wp-config.php)
if ( ! defined( 'BIZCITY_SESSION_SPEC_ENABLED' ) )  define( 'BIZCITY_SESSION_SPEC_ENABLED', true );

// Smart Gateway — offload Intent Engine + Twin Core to bizcity-llm-router server
if ( ! defined( 'BIZCITY_SMART_GATEWAY_ENABLED' ) )  define( 'BIZCITY_SMART_GATEWAY_ENABLED', true );

if ( ! defined( 'BIZCITY_INTENT_LOG_PROMPTS' ) )  define( 'BIZCITY_INTENT_LOG_PROMPTS', true );



// PHP 7.4 polyfills — str_starts_with, str_contains, str_ends_with, array_is_list
if ( ! function_exists( 'str_starts_with' ) ) {
    require_once __DIR__ . '/includes/compat-php74.php';
}

// [2026-06-09 Johnny Chu] R-CR — Central registries must load BEFORE any module bootstrap
// so ALL modules (including those loaded before core/runtime/bootstrap.php) can call
// ::register() at file-load time. core/runtime/bootstrap.php will call boot() later.
if ( ! class_exists( 'BizCity_Rewrite_Flush_Registry', false ) ) {
    require_once __DIR__ . '/core/runtime/class-rewrite-flush-registry.php';
}
if ( ! class_exists( 'BizCity_Schema_Registry', false ) ) {
    require_once __DIR__ . '/core/runtime/class-schema-registry.php';
}
// [2026-09-23 Claude] R-MSDB/R-DDV — single source of truth for the
// "manage_options || (is_super_admin() && manage_network)" check every
// channel-gateway/twin-llm/twin-crm REST permission_callback needs on the
// mapped multisite network; must load before any module registers routes.
if ( ! class_exists( 'BizCity_Network_Admin_Capability', false ) ) {
    require_once __DIR__ . '/core/runtime/class-network-admin-capability.php';
}
// [2026-09-23 Claude Sonnet 5] Must be called unconditionally here, NOT from
// inside class-network-admin-capability.php itself — PHP's compile-time early
// binding of that file's unconditional class declaration made a trailing
// self-bootstrap call in that file never actually execute. See the bootstrap()
// docblock there for the full diagnosis.
BizCity_Network_Admin_Capability::bootstrap();
// [2026-10-25 Johnny Chu - Chu Hoàng Anh] PHASE-0.138 S138-CL1 — R-CSB: is_dev_site() / is_hosted_site(), one owner for every lane.
if ( ! class_exists( 'BizCity_Site_Environment', false ) ) {
    require_once __DIR__ . '/core/runtime/class-site-environment.php';
}
// [2026-10-25 Johnny Chu - Chu Hoàng Anh] PHASE-0.138 S138-CL11 — R-CSB CSB-8: same-origin '/wp-json/' ⇒ rest_url() for subfolder installs / Plain permalinks (prints only when needed).
if ( ! class_exists( 'BizCity_REST_Root_Shim', false ) ) {
    require_once __DIR__ . '/core/runtime/class-rest-root-shim.php';
}
BizCity_REST_Root_Shim::init();

// Infrastructure
require_once __DIR__ . '/includes/helpers-table-cache.php';
require_once __DIR__ . '/includes/class-module-loader.php';
require_once __DIR__ . '/includes/class-connection-gate.php';
require_once __DIR__ . '/includes/class-admin-support-link.php';
// [2026-10-01 Claude Opus 5.5] CORE-REDUCTION WP-16 B-4 S3b — add-on locator loaded early: core/memory (and later loaders) resolve add-on parts through it.
require_once __DIR__ . '/includes/class-bizcity-addon-locator.php';
// [2026-10-11 10:28 AM Johnny Chu - Chu Hoàng Anh] CORE-REDUCTION WP-20 Z-6 SW-Z6-1 — admin menu (84 KB) only on admin requests (incl. admin-ajax);
// boot() already returned outside admin and every outside reference is class_exists( 'BizCity_Admin_Menu', false )-guarded (W20-Z6 loader map).
if ( is_admin() ) {
    require_once __DIR__ . '/includes/class-admin-menu.php';
}
require_once __DIR__ . '/includes/class-twin-ai.php';

// [2026-08-09 Johnny Chu] R-PERF-LOADER-QM - register only Query Monitor
// extension filters early; collector/output classes load only when QM requests them.
if ( file_exists( __DIR__ . '/core/diagnostics/includes/class-qm-loader-integration.php' ) ) {
    require_once __DIR__ . '/core/diagnostics/includes/class-qm-loader-integration.php';
}

// [2026-09-25 Claude Opus 5.5] CORE-REDUCTION WP-11 C1c — the mu-plugin compat loader is retired: this plugin loads
// everything it used to preload, so activating bizcity-twin-ai alone is enough. Remove a deployed copy left in
// mu-plugins/ (only our own file, recognised by its version marker). Replaces the R-AUTO-MU copy step.
add_action( 'plugins_loaded', [ 'BizCity_Twin_AI', 'sync_compat_loader' ], -100 );

// Ported from the retired compat loader: silence WP 6.7+ "translation loaded too early" notices for this text
// domain only (200+ early __() call sites; WordPress still JIT-loads the translation correctly).
add_filter( 'doing_it_wrong_trigger_error', static function ( $trigger, $function_name, $message ) {
    if ( '_load_textdomain_just_in_time' === $function_name && is_string( $message ) && false !== strpos( $message, 'bizcity-twin-ai' ) ) {
        return false;
    }
    return $trigger;
}, 10, 3 );

// Ported from the retired compat loader: bundled plugins under plugins/ are booted by this plugin, never activated
// on their own; drop stale activation entries (except the three manual-activation extensions) on admin requests.
if ( ! function_exists( 'bizcity_twin_cleanup_bundled_activation_entries' ) ) {
    function bizcity_twin_cleanup_bundled_activation_entries() {
        $slug            = defined( 'BIZCITY_TWIN_AI_SLUG' ) ? BIZCITY_TWIN_AI_SLUG : basename( __DIR__ );
        $prefix          = $slug . '/plugins/';
        $manual_prefixes = array( $prefix . 'bizcity-tool-content/', $prefix . 'bizcity-tool-image/', $prefix . 'bizcity-content-creator/' );
        $is_manual       = static function ( $plugin ) use ( $manual_prefixes ) {
            foreach ( $manual_prefixes as $manual_prefix ) {
                if ( is_string( $plugin ) && 0 === strpos( $plugin, $manual_prefix ) && is_file( WP_PLUGIN_DIR . '/' . $plugin ) ) {
                    return true;
                }
            }
            return false;
        };
        $active = (array) get_option( 'active_plugins', array() );
        $clean  = array();
        foreach ( $active as $plugin ) {
            if ( ! is_string( $plugin ) || 0 !== strpos( $plugin, $prefix ) || $is_manual( $plugin ) ) {
                $clean[] = $plugin;
            }
        }
        $clean = array_values( array_unique( $clean ) );
        if ( count( $clean ) !== count( $active ) ) {
            update_option( 'active_plugins', $clean );
        }
        if ( is_multisite() ) {
            $network = (array) get_site_option( 'active_sitewide_plugins', array() );
            $changed = false;
            foreach ( array_keys( $network ) as $plugin ) {
                if ( is_string( $plugin ) && 0 === strpos( $plugin, $prefix ) && ! $is_manual( $plugin ) ) {
                    unset( $network[ $plugin ] );
                    $changed = true;
                }
            }
            if ( $changed ) {
                update_site_option( 'active_sitewide_plugins', $network );
            }
        }
    }
}
add_action( 'admin_init', 'bizcity_twin_cleanup_bundled_activation_entries', 1 );

// PHASE-0.41 L3 — REST_Error trait must load BEFORE any controller that
// `use`s it (research/twinbrain/twinchat-sources). Diagnostics bootstrap
// (loaded later) re-requires it via require_once, so this is idempotent.
// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-13 B-5 — load the trait from its owner (core/helper) directly;
// the core/diagnostics copy is only a shim and Diagnostics does not ship to production (D-35).
if ( file_exists( __DIR__ . '/core/helper/includes/trait-rest-error.php' ) ) {
    require_once __DIR__ . '/core/helper/includes/trait-rest-error.php';
}

/**
 * Safe charset+collate for CREATE TABLE — fixes shard mismatch.
 *
 * On multisite shards $wpdb->get_charset_collate() may return an impossible
 * combination like "DEFAULT CHARACTER SET latin1 COLLATE utf8_general_ci"
 * because charset is inherited from the shard database default while collation
 * comes from the WP config. This helper detects the mismatch and corrects it.
 *
 * @since 1.3.3
 * @return string  e.g. "DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
 */
if ( ! function_exists( 'bizcity_get_charset_collate' ) ) {
    function bizcity_get_charset_collate(): string {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Detect charset/collation mismatch (e.g. latin1 + utf8_general_ci)
        if ( preg_match( '/CHARACTER\s+SET\s+(\S+)/i', $charset_collate, $cs )
            && preg_match( '/COLLATE\s+(\S+)/i', $charset_collate, $co )
        ) {
            $charset   = strtolower( $cs[1] );
            $collation = strtolower( $co[1] );
            // Mismatch: charset is latin1 but collation expects utf8/utf8mb3/utf8mb4
            if ( $charset === 'latin1' && strpos( $collation, 'utf8' ) !== false ) {
                $charset_collate = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
            }
        }

        return $charset_collate;
    }
}

// [2026-08-10 Johnny Chu] PHASE-1.23-CANONICAL-W2 - load the observe-only
// ownership registry before the first core feature claim.
$_bizcity_loader_registry_file = __DIR__ . '/core/runtime/class-loader-ownership-registry.php';
if ( file_exists( $_bizcity_loader_registry_file ) && ! class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
    require_once $_bizcity_loader_registry_file;
}
unset( $_bizcity_loader_registry_file );

// ── Core components — load at file scope (trước khi regular plugins load) ────
// Tool plugins extend BizCity_Intent_Provider ở file scope → class phải tồn tại sớm.
// Market đăng ký plugins_loaded @1 → phải load trước khi hook fires.
// Framework v1 contracts (Phase 0.99.2) — opt-in interfaces + module base class.
// [2026-11-14 09:51 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.151 W1 (D151-2, Q151-1) — core/twin-core moved whole to core/runtime/kernel/ (the kernel the channels, bizcity-llm and TwinShell stand on; class names unchanged).
// A shim stays at core/twin-core/includes/interface-twin-tool.php for the add-ons that require that path.
require_once __DIR__ . '/core/runtime/kernel/contracts/framework-contracts.php';
// [2026-07-29 Johnny Chu] PHASE-1.21-F — opt-in content contracts for new extensions.
require_once __DIR__ . '/core/runtime/kernel/contracts/content-contracts.php';
// [2026-08-12 Johnny Chu] PHASE-1.26-CONTRACT — opt-in navigation metadata registry; WordPress registration remains central.
require_once __DIR__ . '/core/runtime/kernel/contracts/class-admin-navigation-registry.php';
// Phase 0.99.3 — Module registry (implements `bizcity_register_module` filter).
require_once __DIR__ . '/core/runtime/kernel/contracts/class-module-registry.php';
// [2026-10-09 11:46 PM Johnny Chu - Chu Hoàng Anh] CORE-REDUCTION WP-20 Z-2b — load the Zalo Brain registry class (record-only,
// no side effects at load) before the Twin Plugin SDK and Setting Panel registry, so their D96-16 wrappers can mirror the
// items core modules register at file load (channel-gateway, twinshell, …). boot() + REST stay where they are below.
require_once __DIR__ . '/core/runtime/class-zalo-brain.php';
// [2026-08-29 Johnny Chu] PHASE-VIBE-SDK — expose the seven-verb facade before extension plugins load.
if ( file_exists( __DIR__ . '/core/runtime/kernel/contracts/class-twin-plugin-sdk.php' ) ) {
    require_once __DIR__ . '/core/runtime/kernel/contracts/class-twin-plugin-sdk.php';
}
// [2026-09-02 Johnny Chu] PHASE-0.41-CRM-ONE-BRAIN — load the lightweight manifest registry and bounded framework facade before extensions boot.
if ( ! class_exists( 'BizCity_Safe_Loader', false ) ) {
    $_bizcity_safe_loader = __DIR__ . '/core/helper/class-bizcity-safe-loader.php';
    if ( is_file( $_bizcity_safe_loader ) && is_readable( $_bizcity_safe_loader ) ) {
        require_once $_bizcity_safe_loader;
    }
    unset( $_bizcity_safe_loader );
}
$_bizcity_framework_contract_files = array(
    __DIR__ . '/core/runtime/kernel/contracts/class-framework-manifest-registry.php',
    __DIR__ . '/core/runtime/kernel/contracts/class-framework-sdk.php',
    __DIR__ . '/core/runtime/kernel/contracts/class-setting-panel-registry.php',
);
foreach ( $_bizcity_framework_contract_files as $_bizcity_framework_contract_file ) {
    if ( is_file( $_bizcity_framework_contract_file ) && is_readable( $_bizcity_framework_contract_file ) ) {
        if ( class_exists( 'BizCity_Safe_Loader', false ) ) {
            // [2026-09-13 09:35 PM Johnny Chu - Chu Hoàng Anh] PHASE-0-SETTING-PANEL-G3 — load metadata registry through the existing Safe Loader boundary.
            BizCity_Safe_Loader::require_file( $_bizcity_framework_contract_file, 'twin_core.framework_contract' );
        }
    }
}
unset( $_bizcity_framework_contract_files, $_bizcity_framework_contract_file );
// [2026-06-05 Johnny Chu] R-ERROR-UX — core/helper: BizCity_Error_Payload + shared helpers.
// Must load before channel-gateway, automation, agents — so every REST controller
// can call BizCity_Error_Payload::make() without a class_exists() guard.
if ( ! $_bizcity_twinchat_admin_shell_request ) {
    // [2026-09-02 07:45 AM Johnny Chu - Chu Hoàng Anh] R-SAFE-LOADER — prevent a partial helper deployment from turning checkout/REST requests into a fatal.
    $_bizcity_helper_bootstrap = __DIR__ . '/core/helper/bootstrap.php';
    if ( class_exists( 'BizCity_Safe_Loader', false ) && is_file( $_bizcity_helper_bootstrap ) && is_readable( $_bizcity_helper_bootstrap ) ) {
        BizCity_Safe_Loader::require_file( $_bizcity_helper_bootstrap, 'core.helper.bootstrap' );
    }
    unset( $_bizcity_helper_bootstrap );
    // [2026-09-24 Claude Opus 5.5] CORE-REDUCTION WP-11 C1a / R-INTENT-MIN R-IM-6 — the shared message store
    // (bizcity_webchat_* tables: TwinChat, Twin GPT, Channel Gateway, CRM, profile) has its own owner now that
    // modules/webchat is archived. Declarations + one gated schema check only; loaded on every surface (except the TwinChat admin shell, like helper) because
    // webhooks and public /gpt/ pages write messages too (the old webchat gate skipped /zalohook/ and /facehook/).
    $_bizcity_conversation_bootstrap = __DIR__ . '/core/conversation/bootstrap.php';
    if ( class_exists( 'BizCity_Safe_Loader', false ) && is_file( $_bizcity_conversation_bootstrap ) && is_readable( $_bizcity_conversation_bootstrap ) ) {
        BizCity_Safe_Loader::require_file( $_bizcity_conversation_bootstrap, 'core.conversation.bootstrap' );
    }
    unset( $_bizcity_conversation_bootstrap );
    // [2026-08-29 Johnny Chu] PHASE-VIBE-SDK — make taxonomy-gated event registration available before extension plugins boot.
    $bizcity_event_contract_dir = __DIR__ . '/core/runtime/kernel/event-stream';
    if ( class_exists( 'BizCity_Safe_Loader', false ) ) {
        $bizcity_event_taxonomy = $bizcity_event_contract_dir . '/class-twin-event-taxonomy.php';
        $bizcity_event_registry = $bizcity_event_contract_dir . '/class-twin-event-registry.php';
        if ( is_file( $bizcity_event_taxonomy ) && is_readable( $bizcity_event_taxonomy ) ) {
            BizCity_Safe_Loader::require_file( $bizcity_event_taxonomy, 'twin_core.event_taxonomy' );
        }
        if ( is_file( $bizcity_event_registry ) && is_readable( $bizcity_event_registry ) ) {
            BizCity_Safe_Loader::require_file( $bizcity_event_registry, 'twin_core.event_registry' );
        }
        unset( $bizcity_event_taxonomy, $bizcity_event_registry );
    }
    unset( $bizcity_event_contract_dir );
    // [2026-08-09 Johnny Chu] R-PERF — the LLM client is needed by backend/API and AI surfaces, not plain HTML.
    $bizcity_llm_bootstrap_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    $bizcity_llm_bootstrap_context = is_admin()
        || ( defined( 'DOING_CRON' ) && DOING_CRON )
        || ( defined( 'WP_CLI' ) && WP_CLI )
        || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/wp-json/' )
        // [2026-08-26 Johnny Chu] HOTFIX-FB-WEBHOOK — load the gateway client for the canonical central Facebook endpoint.
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/facehook/' )
        // [2026-08-13 Johnny Chu] HOTFIX-ZALO-LLM-LOADER — the Zalo Bot rewrite is /zalohook/, so load the gateway client before TwinBrain synthesis.
        // [2026-10-15 Johnny Chu - Chu Hoàng Anh] PHASE-0.109 S109-L28 — the Facebook webhooks of a site (?fbhook=1, /bizfbhook/, ?facehook=1) hand the page to the cell through the Hub: they need the gateway client too.
        // Without it `BizCity_FB_Hub_Client::is_ready()` was false in EVERY webhook request (log: hub_key_not_ready on blogs 418/1420/1518/1542) while the admin screen of the same site said "key OK".
        || false !== strpos( $bizcity_llm_bootstrap_uri, 'fbhook=1' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, 'facehook=1' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/bizfbhook' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/zalohook/' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/tool-' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/gpt' )
        || false !== strpos( $bizcity_llm_bootstrap_uri, '/twin' );
    if ( $bizcity_llm_bootstrap_context ) {
            if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
                BizCity_Loader_Ownership_Registry::claim( 'llm_client', 'main_plugin', __DIR__ . '/core/bizcity-llm/bootstrap.php', defined( 'BIZCITY_TWIN_AI_VERSION' ) ? BIZCITY_TWIN_AI_VERSION : '', 'early_loader', 'pre_plugins_loaded' );
            }
        require_once __DIR__ . '/core/bizcity-llm/bootstrap.php';
            if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
                BizCity_Loader_Ownership_Registry::transition( 'llm_client', BizCity_Loader_Ownership_Registry::STATE_CONTRACT_READY, 'main_plugin', 'pre_plugins_loaded' );
            }
    }
    unset( $bizcity_llm_bootstrap_uri, $bizcity_llm_bootstrap_context );
}
// [2026-08-01 Johnny Chu] PHASE-1.23-TABLE-ACTIVITY — lightweight query telemetry must load before context gates so frontend/REST/cron activity is observable.
if ( ! $_bizcity_twinchat_admin_shell_request && file_exists( __DIR__ . '/core/diagnostics/includes/class-diagnostics-table-activity.php' ) ) {
    require_once __DIR__ . '/core/diagnostics/includes/class-diagnostics-table-activity.php';
}

// [2026-10-16 03:36 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.116 CS3 (doc 87) — core/knowledge, core/persona, core/memory are now core/guru/{profile,runtime,memory,admin}; load conditions unchanged.
// [2026-06-29 Johnny Chu] HOTFIX — $_bizcity_admin_ctx MUST be defined BEFORE core/guru/profile/bootstrap.php
// because knowledge bootstrap uses it immediately (file-scope) to gate class-chat-gateway.php.
// Previously this was defined at line ~182 (AFTER knowledge loaded) → $__kg_admin_ctx fell back to
// the inline check which excluded /bizhook/ and /bizfbhook/ → BizCity_Chat_Gateway never loaded
// on Facebook webhook requests → CRM AI Replier couldn't apply character context → note=kg-rag-direct.
if ( ! isset( $_bizcity_admin_ctx ) ) {
	$_bizcity_admin_ctx =
		is_admin()
		|| ( defined( 'DOING_CRON' ) && DOING_CRON )
		|| ( defined( 'WP_CLI' ) && WP_CLI )
        || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
		|| (
			! empty( $_SERVER['REQUEST_URI'] )
			&& (
				false !== strpos( $_SERVER['REQUEST_URI'], '/wp-json/' )
                || false !== strpos( $_SERVER['REQUEST_URI'], '/zalohook/' )
                // [2026-08-26 Johnny Chu] HOTFIX-FB-WEBHOOK — keep the canonical /facehook/ request inside the backend gate.
                || false !== strpos( $_SERVER['REQUEST_URI'], '/facehook/' )
                || false !== strpos( $_SERVER['REQUEST_URI'], '/bizfbhook' )
				|| false !== strpos( $_SERVER['REQUEST_URI'], 'fbhook=1' )
				|| false !== strpos( $_SERVER['REQUEST_URI'], '/tool-' )
                // [2026-07-26 Johnny Chu] PHASE-0.46 W6 HOTFIX — public upload-link
                // requests must load the bundled Zalo Bot handler even though the
                // rest of the Zalo Bot plugin remains admin/webhook gated.
                || false !== strpos( $_SERVER['REQUEST_URI'], '/zalo-upload/' )
                // [2026-07-21 Johnny Chu] PHASE-2-TWIN-GPT-CHANNEL-AUTOMATION — public /flow/ iframe must load core/automation outside wp-admin.
                || preg_match( '#^/flow/?(\?|$)#', $_SERVER['REQUEST_URI'] )
				|| preg_match( '#^/doc/?(\?|$)#', $_SERVER['REQUEST_URI'] )
                // [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3a (R-LEAN-4, Q-W16-3) — /kling-video, /product-studio, /canva/ removed: their owners (video-kling, tool-image) are archived.
                || false !== strpos( $_SERVER['REQUEST_URI'], '/profile-studio/' )
                || false !== strpos( $_SERVER['REQUEST_URI'], '/qr-studio/' )
				|| false !== strpos( (string) ( $_SERVER['QUERY_STRING'] ?? '' ), 'biz_fb_oauth' )
				|| false !== strpos( (string) ( $_SERVER['QUERY_STRING'] ?? '' ), 'fb_callback=1' )
			)
		);
}
// [2026-09-25 Claude Opus 5.5] CORE-REDUCTION WP-11 C1c — ported from the retired mu-plugin compat loader (it defined
// $_bizcity_admin_ctx first, so this rule was in force): Zalo/CRM magic-link landings (?bzzalolink=, ?zid=, return cookie)
// are plain frontend GETs that still need knowledge + channel code to consume the token.
if ( ! empty( $_GET['bzzalolink'] ) || ! empty( $_GET['zid'] ) || ! empty( $_COOKIE['bizcity_crm_magic_link_return'] ) ) {
	$_bizcity_admin_ctx = true;
}

// [2026-08-09 Johnny Chu] R-PERF — Knowledge is needed by admin/REST/webhook runtime, not plain frontend HTML.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_shell_request ) {
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::claim( 'knowledge', 'main_plugin', __DIR__ . '/core/guru/profile/bootstrap.php', defined( 'BIZCITY_TWIN_AI_VERSION' ) ? BIZCITY_TWIN_AI_VERSION : '', 'early_loader', 'pre_plugins_loaded' );
    }
    require_once __DIR__ . '/core/guru/profile/bootstrap.php';
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::transition( 'knowledge', BizCity_Loader_Ownership_Registry::STATE_CONTRACT_READY, 'main_plugin', 'pre_plugins_loaded' );
    }
    // [2026-11-12 11:28 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.148 W1 (doc 60 D148-16/19) — the three core knowledge modules
    // core/journal ⇒ core/sheet ⇒ core/vault (server). core/kg-hub loads them at their old point (above, via core/guru/profile);
    // this is the same gate, so it is a no-op while kg-hub is there and keeps Vault + Journal alive without the notebook (W3).
    // [2026-11-13 07:32 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.148 W3 S148-N1 — core/guru/profile loads them itself now (before the notebook add-on's KG);
    // this stays for the one path where that bootstrap returns early (legacy mu-plugin already loaded the knowledge DB class).
    foreach ( array( 'core/journal/bootstrap.php' => 'BIZCITY_JOURNAL_LOADED', 'core/vault/includes/vault/bootstrap.php' => 'BIZCITY_VAULT_SERVER_LOADED' ) as $_bizcity_core_rel => $_bizcity_core_flag ) {
        if ( ! defined( $_bizcity_core_flag ) && is_file( __DIR__ . '/' . $_bizcity_core_rel ) ) {
            require_once __DIR__ . '/' . $_bizcity_core_rel;
        }
    }
    unset( $_bizcity_core_rel, $_bizcity_core_flag );
    // [2026-12-12 10:15 PM Johnny Chu - Chu Hoàng Anh] CORE-REDUCTION — core/sheet removed from the list above: not loaded any more.
}

// [2026-08-13 Johnny Chu] PHASE-1.26-MENU — load only the Knowledge admin-menu renderer on the TwinChat shell so the Characters link remains visible without preloading the full Knowledge runtime.
if ( $_bizcity_twinchat_admin_shell_request ) {
    $bizcity_knowledge_admin_menu_file = __DIR__ . '/core/guru/admin/includes/class-admin-menu.php';
    if ( file_exists( $bizcity_knowledge_admin_menu_file ) ) {
        require_once $bizcity_knowledge_admin_menu_file;
    }
    unset( $bizcity_knowledge_admin_menu_file );
}

// [2026-07-14 Johnny Chu] PHASE-0.43 — shared local-document search for TwinChat, TwinWeb and future surfaces.
// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R13b — the shared document-search engine now lives in core/kg-hub (same gate).
// [2026-11-13 07:32 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.148 W3 S148-N2 — it went with the KG to the notebook add-on (same gate; absent without it).
$_bizcity_twinsearch_core = BizCity_Addon_Locator::file( 'notebook/kg/includes/class-twinsearch-core.php' );
if ( ! $_bizcity_twinchat_admin_shell_request && '' !== $_bizcity_twinsearch_core ) {
    require_once $_bizcity_twinsearch_core;
}
unset( $_bizcity_twinsearch_core );

// [2026-06-11 Johnny Chu] PERF-CRON-FIX — Register ALL custom cron schedule NAMES
// unconditionally (every request, BEFORE the $_bizcity_admin_ctx gate below).
//
// ROOT CAUSE (incident 2026-06-10 19:30-19:36): PERF-1/PERF-2 moved the modules
// that register these interval names (core/automation, core/content-ops, core/cron,
// channel-gateway) BEHIND the $_bizcity_admin_ctx gate. But WP-Cron's
// wp_reschedule_event() runs on EVERY frontend request (the default spawner fires
// before DOING_CRON is set), where the gate is false → the module didn't load →
// the schedule name was missing from wp_get_schedules() → reschedule returned
// WP_Error('invalid_schedule') → the event stayed "due" and re-fired on every
// request → per-blog shard query storm → MySQL 800/800 → cascade.
//
// Defining schedule names is just array additions (cheap, no DB/Redis), so they
// MUST be registered unconditionally. The heavy runners/dispatchers stay gated.
// PHP 7.4 compat: no arrow-fn capture issues, plain array.
add_filter( 'cron_schedules', function ( $schedules ) {
	if ( ! is_array( $schedules ) ) {
		$schedules = array();
	}
	$bizcity_intervals = array(
		'bizcity_automation_minute'       => array( 'interval' => 60,  'display' => 'Every Minute (BizCity Automation)' ),
		'every_minute'                    => array( 'interval' => 60,  'display' => 'Every Minute' ),
		'bizcity_5min'                    => array( 'interval' => 300, 'display' => 'Every 5 Minutes (Scheduler)' ),
		'bizcity_kg_5min'                 => array( 'interval' => 300, 'display' => 'Every 5 Minutes (KG Filestore)' ),
		'bizcity_twinchat_learning_15min' => array( 'interval' => 900, 'display' => 'Every 15 minutes (TwinChat learning sweep)' ),
        // [2026-08-09 Johnny Chu] R-CRON-SCHEDULE-EARLY — names must exist before
        // WP-Cron reschedules events; handlers remain surface-gated elsewhere.
        'bizcity_twinweb_artifact_jobs_minute' => array( 'interval' => 60,  'display' => 'Every Minute (TwinWeb artifact jobs)' ),
        'bizcity_crm_3min'                 => array( 'interval' => 180, 'display' => 'Every 3 Minutes (BizCity CRM SLA)' ),
		// [2026-07-15 Johnny Chu] R-CRON-TIER — tier-based intervals (free 10' / pro 5' / premium 1').
		// Registered unconditionally here so wp_reschedule_event() never hits invalid_schedule
		// on frontend (core/cron is gated behind $_bizcity_admin_ctx). Covers the default minutes;
		// BizCity_Cron_Tier_Settings::register_schedules() adds custom values in admin/cron context.
		'bizcity_tier_1min'               => array( 'interval' => 60,  'display' => 'BizCity Tier — mỗi 1 phút' ),
		'bizcity_tier_5min'               => array( 'interval' => 300, 'display' => 'BizCity Tier — mỗi 5 phút' ),
		'bizcity_tier_10min'              => array( 'interval' => 600, 'display' => 'BizCity Tier — mỗi 10 phút' ),
	);
	foreach ( $bizcity_intervals as $name => $def ) {
		if ( ! isset( $schedules[ $name ] ) ) {
			$schedules[ $name ] = $def;
		}
	}
	return $schedules;
}, 1 );

// [2026-09-26 Claude Opus 5.5] CORE-REDUCTION WP-12 — the handlers of these events were archived with
// core/content-ops, core/tools and core/helper-legacy. Clear them once per blog so WP-Cron stops firing no-ops.
add_action( 'admin_init', static function () {
	if ( get_option( 'bizcity_wp12_retired_cron_cleared' ) ) {
		return;
	}
	foreach ( array( 'bizcity_content_scheduler_tick', 'bizcity_output_store_cleanup', 'twf_check_biztask_reminder' ) as $bizcity_retired_hook ) {
		wp_clear_scheduled_hook( $bizcity_retired_hook );
	}
	update_option( 'bizcity_wp12_retired_cron_cleared', 1, false );
} );

// [2026-06-09 Johnny Chu] PERF-1 — Define admin/REST/webhook context gate EARLY.
// Must be before core/intent/bootstrap.php because that fires bizcity_intent_register_providers
// at load time (not lazy), triggering provider callbacks like bzcc_get_intent_plans()
// which load 341 KB of template data from Redis on every request.
// PHP 7.4 compat: strpos() instead of str_contains(), no nullsafe.
$_bizcity_admin_ctx =
    is_admin()
    || ( defined( 'DOING_CRON' ) && DOING_CRON )
    || ( defined( 'WP_CLI' ) && WP_CLI )
    || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
    || (
        ! empty( $_SERVER['REQUEST_URI'] )
        && (
            false !== strpos( $_SERVER['REQUEST_URI'], '/wp-json/' )       // REST API
            // [2026-06-09 Johnny Chu] R-CG-FB-WEBHOOK — FB Messenger webhook arrives at ?fbhook=1
            // (legacy query-string) or /bizfbhook/ (pretty URL rewrite). Without these patterns
            // core/channel-gateway (and thus BizCity_CG_Debug_Logger) would NOT load during FB
            // webhook requests, making the referral → campaign dispatch flow unloggable.
            || false !== strpos( $_SERVER['REQUEST_URI'], '/zalohook/' ) 
            // [2026-08-26 Johnny Chu] HOTFIX-FB-WEBHOOK — canonical central Facebook webhook path.
            || false !== strpos( $_SERVER['REQUEST_URI'], '/facehook/' )
            || false !== strpos( $_SERVER['REQUEST_URI'], '/bizfbhook' )   // Facebook pretty webhook
            || false !== strpos( $_SERVER['REQUEST_URI'], 'fbhook=1' )     // Facebook legacy ?fbhook=1
            // [2026-06-09 Johnny Chu] PERF-2 — bizcity agent tool pages so tool plugins still
            // load when their URL is visited directly (rules stored in DB via add_rewrite_rule).
            // /tool-image/, /tool-doc/, /tool-google/ (redirect), /tool-pagebuilder/ (redirect), /tool-content-creator/, etc.
            || false !== strpos( $_SERVER['REQUEST_URI'], '/tool-' )
			// [2026-07-26 Johnny Chu] PHASE-0.46 W6 HOTFIX — public upload-link
			// route must pass the admin-context load gate for early_route().
			|| false !== strpos( $_SERVER['REQUEST_URI'], '/zalo-upload/' )
            // [2026-07-21 Johnny Chu] PHASE-2-TWIN-GPT-CHANNEL-AUTOMATION — public /flow/ iframe must load core/automation outside wp-admin.
            || preg_match( '#^/flow/?(\?|$)#', $_SERVER['REQUEST_URI'] )
            // [2026-06-22 Johnny Chu] PHASE-TWINWEB — /doc/ alias for Doc Studio (twinweb shortcut)
            || preg_match( '#^/doc/?(\?|$)#', $_SERVER['REQUEST_URI'] )
            // [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3a (R-LEAN-4, Q-W16-3) — /kling-video, /product-studio, /canva/ removed: video-kling and tool-image are archived.
            || false !== strpos( $_SERVER['REQUEST_URI'], '/profile-studio/' ) // tool-image profile studio
            || false !== strpos( $_SERVER['REQUEST_URI'], '/qr-studio/' )     // tool-image QR studio
            // [2026-07-28 Johnny Chu] PHASE-0.53-MCP-OAUTH — load MCP discovery and browser consent on normal frontend requests.
            || false !== strpos( $_SERVER['REQUEST_URI'], '/.well-known/oauth-' )
            || false !== strpos( $_SERVER['REQUEST_URI'], '/bizcity-mcp/v1/oauth/' )
            // [2026-06-12 Johnny Chu] HOTFIX — Facebook OAuth public landing (?biz_fb_oauth=user_start)
            // hits home_url (frontend), not wp-admin. bizcity-facebook-bot must load so
            // BizCity_Facebook_OAuth::handle_user_start() can wp_redirect to facebook.com.
            || false !== strpos( (string) ( $_SERVER['QUERY_STRING'] ?? '' ), 'biz_fb_oauth' )
            // [2026-06-12 Johnny Chu] HOTFIX — support legacy callback style ?fb_callback=1
            // so frontend callback requests still load channel-gateway/facebook handlers.
            || false !== strpos( (string) ( $_SERVER['QUERY_STRING'] ?? '' ), 'fb_callback=1' )
        )
    );

// [2026-08-22 Johnny Chu] PHASE-TBP-6.3 — Profile Care/Public editor needs the owner-scoped Zalo Personal mapping contract.
// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R13e — the standalone /profile* routes retired with plugins/bizcity-profile;
// the TwinWeb Profile Care/Public pages live under /gpt/ and still match.
$_bizcity_zalo_personal_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/gpt(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );

// [2026-08-07 Johnny Chu] R-PERF - the TwinChat admin shell does not need every backend/admin module in its HTML request.
$_bizcity_twinchat_admin_page = is_admin()
    && isset( $_GET['page'] )
    && in_array( sanitize_key( (string) $_GET['page'] ), array( 'bizcity-twinchat', 'bizcity-twinbrain' ), true );

// Intent engine fires do_action('bizcity_intent_register_providers') at load time.
// On unrelated frontend HTML and wp-admin pages this is wasted; only Intent-owned
// surfaces and backend dispatch contexts need the full graph.
// [2026-08-09 Johnny Chu] R-PERF-LOADER-INTENT - the TwinChat admin shell
// renders an iframe and must not preload the full Intent graph; its iframe/REST
// request loads Intent through the normal backend gate when required.
$_bizcity_intent_admin_page = is_admin()
    && isset( $_GET['page'] )
    && ( false !== strpos( sanitize_key( (string) $_GET['page'] ), 'bizcity-intent' )
        || false !== strpos( sanitize_key( (string) $_GET['page'] ), 'bizcity-tool' )
        || false !== strpos( sanitize_key( (string) $_GET['page'] ), 'bizcity-data-browser' )
        // [2026-09-02 09:35 PM Johnny Chu - Chu Hoàng Anh] R-DDV — load Intent registrations on Diagnostics so the unified tool registry can populate before focused probes run.
        || 'bizcity-diagnostics' === sanitize_key( (string) $_GET['page'] ) );
$_bizcity_intent_ajax_request = false;
if ( isset( $_REQUEST['action'] ) && is_scalar( $_REQUEST['action'] ) ) {
    $bizcity_intent_ajax_action = sanitize_key( (string) wp_unslash( $_REQUEST['action'] ) );
    $_bizcity_intent_ajax_request = 0 === strpos( $bizcity_intent_ajax_action, 'bizcity_intent' )
        // [2026-09-25 Claude Opus 5.5] WP-11 C2 — bizcity_chat* AJAX (Chat_Gateway send/stream/history) is path C.
        || ( defined( 'BIZCITY_LEGACY_PATH_C' ) && BIZCITY_LEGACY_PATH_C && 0 === strpos( $bizcity_intent_ajax_action, 'bizcity_chat' ) )
        // [2026-09-25 Claude Opus 5.5] WP-11 C1b — bizcity_webchat* / bizc_pipeline* / bizcity_project_move_conv were webchat-only (archived).
        || 0 === strpos( $bizcity_intent_ajax_action, 'bizcity_rolling_memory' );
    unset( $bizcity_intent_ajax_action );
}
// [2026-09-25 Claude Opus 5.5] CORE-REDUCTION WP-11 C2 — the public intent pages are path C; only with BIZCITY_LEGACY_PATH_C.
$_bizcity_intent_public_request = defined( 'BIZCITY_LEGACY_PATH_C' ) && BIZCITY_LEGACY_PATH_C
    && ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/(?:tools-map|tool-control-panel|tool-stats|tasks|chat-sessions)(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );
$_bizcity_intent_runtime_request = $_bizcity_intent_public_request
    || ( $_bizcity_admin_ctx && ( ! is_admin()
        || $_bizcity_intent_admin_page
        || $_bizcity_intent_ajax_request
        || ( defined( 'DOING_CRON' ) && DOING_CRON )
        || ( defined( 'WP_CLI' ) && WP_CLI ) ) );
if ( $_bizcity_intent_runtime_request && ! $_bizcity_twinchat_admin_shell_request ) {
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::claim( 'intent', 'main_plugin', __DIR__ . '/core/intent/bootstrap.php', defined( 'BIZCITY_TWIN_AI_VERSION' ) ? BIZCITY_TWIN_AI_VERSION : '', 'early_loader', 'pre_plugins_loaded' );
    }
    require_once __DIR__ . '/core/intent/bootstrap.php';
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::transition( 'intent', BizCity_Loader_Ownership_Registry::STATE_CONTRACT_READY, 'main_plugin', 'pre_plugins_loaded' );
    }
}
unset( $_bizcity_intent_admin_page, $_bizcity_intent_ajax_request, $_bizcity_intent_public_request, $_bizcity_intent_runtime_request );
// Phase 0.18 / Wave 0.18.0 — Persona Provider contract + registry.
// [2026-08-09 Johnny Chu] R-PERF — Guru runtime/bridge is not needed by unrelated frontend HTML.
$_bizcity_persona_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && ( preg_match( '#/gpt(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] )
        || preg_match( '#/twin(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] ) );
if ( ( $_bizcity_admin_ctx || $_bizcity_persona_public_request )
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/core/guru/runtime/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/guru/runtime/bootstrap.php';
}

// [2026-09-01 Johnny Chu] CB2.1 — load the side-effect-free Context Bank boundary only on its own surfaces.
$_bizcity_context_bank_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
$_bizcity_context_bank_admin_page = is_admin()
    && isset( $_GET['page'] )
    && 'bizcity-context-bank' === sanitize_key( (string) $_GET['page'] );
// [2026-10-28 Johnny Chu - Chu Hoàng Anh] PHASE-0.144 S144-CB0 — REST namespace + own admin page only load when the kill switch is on; the diagnostics paths are unchanged.
$_bizcity_context_bank_on = function_exists( 'bizcity_context_bank_enabled' ) && bizcity_context_bank_enabled();
$_bizcity_context_bank_runtime_request =
    ( $_bizcity_context_bank_on && $_bizcity_context_bank_admin_page )
    || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
    || ( is_admin() && isset( $_GET['page'] ) && 'bizcity-diagnostics' === sanitize_key( (string) $_GET['page'] ) )
    || ( $_bizcity_context_bank_on && false !== strpos( $_bizcity_context_bank_uri, '/wp-json/bizcity-context/' ) );
if ( $_bizcity_context_bank_runtime_request
    && ! $_bizcity_twinchat_admin_shell_request
    && class_exists( 'BizCity_Safe_Loader', false ) ) {
    $_bizcity_context_bank_bootstrap = __DIR__ . '/core/context-bank/bootstrap.php';
    if ( is_file( $_bizcity_context_bank_bootstrap ) && is_readable( $_bizcity_context_bank_bootstrap ) ) {
        BizCity_Safe_Loader::require_file( $_bizcity_context_bank_bootstrap, 'context_bank.bootstrap' );
    }
    unset( $_bizcity_context_bank_bootstrap );
}
unset( $_bizcity_context_bank_uri, $_bizcity_context_bank_admin_page, $_bizcity_context_bank_runtime_request, $_bizcity_context_bank_on );

// [2026-10-28 Johnny Chu - Chu Hoàng Anh] PHASE-0.144 S144-CB0 — the Commerce adapter lazy-load on woocommerce_init is removed (Context Bank OFF).
if ( function_exists( 'add_action' ) ) {
    // [2026-10-11 11:08 AM Johnny Chu - Chu Hoàng Anh] CORE-REDUCTION WP-20 Z-6 P0-4 — same pattern for the Woo hooks of gated owners
    // (core/mcp Woo pack cache, Channel Gateway ZNS): a classic ?wc-ajax=checkout / IPN is not $_bizcity_admin_ctx, so they never fired.
    // The listener only subscribes; it requires the owner when one of its hooks fires (no-op when the owner is already loaded).
    add_action( 'woocommerce_init', function () {
        $listeners = __DIR__ . '/core/runtime/class-woo-lazy-listeners.php';
        if ( ! class_exists( 'BizCity_Woo_Lazy_Listeners', false ) && class_exists( 'BizCity_Safe_Loader', false ) && is_file( $listeners ) ) {
            BizCity_Safe_Loader::require_file( $listeners, 'runtime.woo_lazy_listeners' );
        }
        if ( class_exists( 'BizCity_Woo_Lazy_Listeners', false ) ) {
            BizCity_Woo_Lazy_Listeners::boot();
        }
    }, 1 );
}
// [2026-08-09 Johnny Chu] R-PERF — defer Twin Core file graph and schema work off plain frontend HTML.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_shell_request && file_exists( __DIR__ . '/core/runtime/kernel/bootstrap.php' ) ) {
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::claim( 'twin_core', 'main_plugin', __DIR__ . '/core/runtime/kernel/bootstrap.php', defined( 'BIZCITY_TWIN_AI_VERSION' ) ? BIZCITY_TWIN_AI_VERSION : '', 'early_loader', 'pre_plugins_loaded' );
    }
    require_once __DIR__ . '/core/runtime/kernel/bootstrap.php';
    if ( class_exists( 'BizCity_Loader_Ownership_Registry', false ) ) {
        BizCity_Loader_Ownership_Registry::transition( 'twin_core', BizCity_Loader_Ownership_Registry::STATE_CONTRACT_READY, 'main_plugin', 'pre_plugins_loaded' );
    }
}
// [2026-10-02 Claude Sonnet 5] CORE-REDUCTION (owner: "Chợ AI Agent... hoàn toàn bỏ, ko cần thiết") — the
// BizCity Market module (plugin/app browse-and-install marketplace, hub commission, entitlements) is
// retired: it doesn't fit R-TWIN-AGENT-AXIS (one owner = one Twin Agent, not "browse a catalog of apps")
// or R-BIZTWIN-AXIS (sell the CRM/Twin AI platform directly, not through a reseller marketplace).
// Verified zero real external dependency: CRM's BizCity_CRM_Service_Templates::entitled() only consults
// BizCity_Market_Entitlements for templates with `premium => true`, and no template in the codebase sets
// that flag (bizcity_crm_service_templates filter has no subscriber either) -- so the class_exists() guard
// there was already permanently false in practice. core/bizcity-market/ archived whole to
// core/_archived/bizcity-market-20261002/; its 5 tables (market_plugins, market_plugin_votes, entitlements,
// market_hub_rollups, market_plugins_meta) quarantined, not dropped (had real rows -- see
// _notes/core-reduction-snapshot-20261002-bizcity-market.tar.gz for the pre-removal snapshot).
// [2026-06-12 Johnny Chu] HOTFIX — FB Chat Widget injector must fire on EVERY frontend request
// (wp_footer hook) even when the full channel-gateway is gated. Load the single lightweight
// class unconditionally here so the widget injects before </body> on all public pages.
$_bzc_widget_file = __DIR__ . '/core/channel-gateway/includes/class-fb-chat-widget.php';
if ( file_exists( $_bzc_widget_file ) && ! class_exists( 'BizCity_FB_Chat_Widget' ) ) {
    require_once $_bzc_widget_file;
}
unset( $_bzc_widget_file );

// [2026-06-30 Johnny Chu] HOTFIX — Tracking Codes injector (Meta Pixel, GA4, GTM, TikTok...)
// must fire on EVERY frontend request via wp_head/wp_footer even when channel-gateway is gated.
// Load the single lightweight class unconditionally; the class_exists guard prevents double-load
// when channel-gateway bootstrap already loaded it in admin/REST context.
$_bzc_tracking_file = __DIR__ . '/core/channel-gateway/includes/class-tracking-codes-rest.php';
if ( file_exists( $_bzc_tracking_file ) && ! class_exists( 'BizCity_Tracking_Codes_REST' ) ) {
    require_once $_bzc_tracking_file;
    BizCity_Tracking_Codes_REST::init();
}
unset( $_bzc_tracking_file );

// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R10 — /bizhook/ (Zalo Hotline webhook, retired in R8) removed from the backend, LLM and automation gates.
// [2026-06-09 Johnny Chu] PERF-2 — channel-gateway: webhook routing + channel admin UI.
// Not needed on plain frontend HTML renders — twinchat has its own REST routes.
// Still loads on: REST (/wp-json/), channel webhooks (/zalohook/, /facehook/, /bizfbhook/), wp-admin, cron, WP-CLI, /tool-* pages.
// [2026-10-11 11:08 AM Johnny Chu - Chu Hoàng Anh] CORE-REDUCTION WP-20 Z-6 P0-5 — + the public Bot Studio shell /gateway/: its owner
// BizCity_Public_Gateway_Page (rule ^gateway/?$ → bizcity_channel_gateway_public, query var + template_redirect) lives in this
// bootstrap, so without CG on its own URL WordPress dropped the unknown query var and the page could never render.
$_bizcity_gateway_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/gateway(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );
// [2026-10-20 Johnny Chu - Chu Hoàng Anh] PHASE-0.125 Q1 / PHASE-0.122 — the Bảng nhanh link the assistant sends over Zalo is `https://<site>/?bzpanel=<ticket>`: a PLAIN front-end request, so without this the gate
// (BizCity_Panel_Gate, template_redirect) was never loaded and the link showed the home page. Only the exact query var, only a short token-shaped value (open / go / pl1_…).
$_bizcity_panel_request = isset( $_GET['bzpanel'] ) && is_string( $_GET['bzpanel'] ) && 1 === preg_match( '/^(?:open|go|pl1_[A-Za-z0-9_-]{40,60})$/', (string) $_GET['bzpanel'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ( $_bizcity_admin_ctx || $_bizcity_zalo_personal_public_request || $_bizcity_gateway_public_request || $_bizcity_panel_request ) && ! $_bizcity_twinchat_admin_page ) {
    require_once __DIR__ . '/core/channel-gateway/bootstrap.php';
}
unset( $_bizcity_gateway_public_request, $_bizcity_panel_request );

// [2026-10-09 Johnny Chu - Chu Hoàng Anh] PHASE-0.96 S96-6.2 (D96-16) — Zalo Brain framework registry (zalo-brain-extension@1):
// 7 surfaces, extensions, features, standard feature_unavailable error. Loaded before core/crm so the spine can mirror into it.
require_once __DIR__ . '/core/runtime/class-zalo-brain.php';
BizCity_Zalo_Brain::boot();
add_action( 'rest_api_init', array( 'BizCity_Zalo_Brain', 'register_rest' ) );

// [2026-10-09 Johnny Chu - Chu Hoàng Anh] PHASE-0.96 S96-2.2 (D96-2) — core/crm = the CRM spine (contacts · inboxes · conversations ·
// messages · scope · ingest · outbound · magic links · spine REST + installer). Foundation of Zalo Brain: loaded on every
// request that may write or read the ledger (same contexts as channel-gateway plus the agent/public surfaces), never through
// a locator and never optional. The extension plugin bizcity-twin-crm (Open CRM, its own repository) boots on top at
// plugins_loaded@6. The old bundled copy under plugins/bizcity-twin-crm is gone (D96-10).
if ( ! $_bizcity_twinchat_admin_page && file_exists( __DIR__ . '/core/crm/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/crm/bootstrap.php'; // [2026-11-21 01:59 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.156 W6 HOTFIX — it also loads core/channel-gateway/includes/zalo-groups/
}

// [2026-07-27 Johnny Chu] PHASE-0.53-MCP Wave A — Twin Client Brain MCP gateway.
// REST-only (bizcity-mcp/v1/mcp); no frontend HTML footprint, safe to gate
// behind $_bizcity_admin_ctx same as channel-gateway (R-PERF).
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_page && file_exists( __DIR__ . '/core/mcp/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/mcp/bootstrap.php';
}

// [2026-06-09 Johnny Chu] PERF-1 — Admin/cron context gate.
// Modules below are NOT needed on regular frontend page renders (HTML, CSS, JS).
// They only need to load for:
//   a) wp-admin pages (is_admin())
//   b) REST API requests (REQUEST_URI contains /wp-json/)
//   c) WP-Cron execution (DOING_CRON)
//   d) WP-CLI (WP_CLI)
//   e) Channel webhooks (/zalohook/, /facehook/, /bizfbhook/)
// Skipping on frontend saves ~8-12 MB RAM + ~200-400ms startup per request.
// PHP 7.4 compat: no nullsafe, no union types, no str_contains.
// NOTE: $_bizcity_admin_ctx already defined above (early gate for intent bootstrap).

// Phase AUTOMATION S0 — visual workflow builder (own SPA, own bundle).
// Admin UI + cron runner + REST → gate; not needed on frontend HTML render.
// [2026-08-11 Johnny Chu] PHASE-1.23-AUTOMATION-SURFACE - resolve Automation
// by its own page/REST/public/webhook/cron surface instead of all admin pages.
$_bizcity_automation_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
$_bizcity_automation_page = is_admin()
    && isset( $_GET['page'] )
    && 'bizcity-automation' === sanitize_key( (string) $_GET['page'] );
// [2026-08-16 Johnny Chu] R-DDV — Diagnostics runs automation-dependent probes and must load the Automation contract before probe execution.
$_bizcity_automation_diagnostics_page = is_admin()
    && isset( $_GET['page'] )
    && 'bizcity-diagnostics' === sanitize_key( (string) $_GET['page'] );
// [2026-10-05 04:43 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.91-AX-0.2 — MCP / pack routes are deliberately NOT listed here: the MCP service loads the add-on lazily at its seam (BizCity_Automation_Action_MCP_Service::boot_addon()).
$_bizcity_automation_runtime_request =
    $_bizcity_automation_page
    || $_bizcity_automation_diagnostics_page
    || ( defined( 'DOING_CRON' ) && DOING_CRON )
    || ( defined( 'WP_CLI' ) && WP_CLI )
    || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
    || false !== strpos( $_bizcity_automation_uri, '/wp-json/bizcity-automation/' )
    || preg_match( '#^/flow(?:/|\?|$)#', $_bizcity_automation_uri )
    || false !== strpos( $_bizcity_automation_uri, '/bizfbhook' )
    // [2026-08-26 Johnny Chu] HOTFIX-FB-WEBHOOK — load automation dependencies for central Facebook dispatch.
    || false !== strpos( $_bizcity_automation_uri, '/facehook/' )
    || false !== strpos( $_bizcity_automation_uri, '/zalohook/' )
    || false !== strpos( (string) ( $_SERVER['QUERY_STRING'] ?? '' ), 'fbhook=1' );
// [2026-10-01 Claude Opus 5.5] CORE-REDUCTION WP-16 B-4 S2 (R-LEAN-4, Q-W16-1) — Automation lives in the add-on plugin bizcity-twin-brain-addon/automation/;
// same request gate as before, the locator only resolves where the files are (load mode BIZCITY_BRAIN_ADDON_LOAD, default auto).
// [2026-10-05 11:00 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.91-AX-LOC — superseded: Automation is the own sibling plugin bizcity-automation (flat, outside this plugin,
// CANON v1.138); 'automation/bootstrap.php' resolves to bizcity-automation/bootstrap.php, load mode BIZCITY_AUTOMATION_LOAD.
require_once __DIR__ . '/includes/class-bizcity-addon-locator.php';
$_bizcity_automation_bootstrap = BizCity_Addon_Locator::file( 'automation/bootstrap.php' );
if ( $_bizcity_automation_runtime_request
    && ! $_bizcity_twinchat_admin_page
    && '' !== $_bizcity_automation_bootstrap ) {
    require_once $_bizcity_automation_bootstrap;
}
unset( $_bizcity_automation_bootstrap );
unset( $_bizcity_automation_uri, $_bizcity_automation_page, $_bizcity_automation_diagnostics_page, $_bizcity_automation_runtime_request );
// [2026-09-26 Claude Opus 5.5] CORE-REDUCTION WP-12 — core/content-ops, core/tools, core/skills and core/helper-legacy
// are archived under core/_archived/ and are never loaded. What stayed live moved to its owner first:
// SMTP → core/smtp (it had been misplaced inside content-ops), Journal DB → core/kg-hub, recipe parser + slash
// matcher → core/automation, the four send functions → core/channel-gateway/legacy/legacy-send-functions.php.
// See core/knowledge/docs/CORE-REDUCTION-WP-12-ARCHIVE-CONTENT-TOOLS-SKILLS-LEGACY.md.
// [2026-10-11 Johnny Chu - Chu Hoàng Anh] PHASE-0.101 S101-L6 (D101-16 v2) — core/skills is back in its LEAN form only: the SKILL.md
// file library + editor SPA + BizCity_Skills_Service + five MCP tools skills.* + pack `skills`. The PHP prompt router, slash matcher,
// pipeline bridge, tool map, SQL registry and journal stay archived (R-BCB-1/2). Admin/REST/cron context only, like core/mcp.
// [2026-11-12 11:28 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.148 W1a (D148-15) — core/skills is renamed core/vault (📚 Kho tri thức);
// same gate, same constants BIZCITY_SKILLS_*, slug bizcity-skills, REST bizcity/skill/v1 (D148-18).
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_page && file_exists( __DIR__ . '/core/vault/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/vault/bootstrap.php';
}
// [2026-10-12 09:48 AM Johnny Chu - Chu Hoàng Anh] PHASE-0.100 S100-L3 — brain profiles (profile.json packages ⇒ Guru +
// knowledge + skills + schedule + policy). Same load profile as core/skills/core/mcp: admin/REST/cron context only.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_page && file_exists( __DIR__ . '/core/channel-gateway/includes/profile/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/channel-gateway/includes/profile/bootstrap.php';
}
// Phase 1 — Unified cron registry & observability (see core/cron/PHASE-CRON.md).
// [2026-06-09 Johnny Chu] PERF-2 — cron registry only needed on admin/REST/cron context.
// Always-load modules (twinchat, knowledge) use wp_schedule_event() directly without BizCity_Cron_Manager.
// WP cron fires via wp-cron.php which sets DOING_CRON=true → included in $_bizcity_admin_ctx.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_page && file_exists( __DIR__ . '/core/cron/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/cron/bootstrap.php';
}
// [2026-06-09 Johnny Chu] R-PERF — scheduler registers activity bar items → must load on all requests.
// [2026-08-09 Johnny Chu] R-PERF — scheduler runtime is needed for admin/REST/cron and its own public page only.
$_bizcity_scheduler_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/scheduler(?:/|\\?|$)#', (string) $_SERVER['REQUEST_URI'] );
if ( ( $_bizcity_admin_ctx || $_bizcity_scheduler_public_request )
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/core/scheduler/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/scheduler/bootstrap.php';
}
// Phase 0.35 — SMTP bridge (replaces legacy mu-plugin bizcity-smtp-gmail.php).
// No-ops unless BIZCITY_SMTP_* constants in wp-config.php OR option `bizcity_smtp_settings` is set.
// [2026-10-01 Claude Sonnet 5] moved core/smtp -> channel-gateway/integrations/smtp-bridge (R-LEAN-4 tidy-up,
// owner: "core/smtp đang dư, đưa vào channel-gateway/integrations cho gọn") — a connection integration belongs
// next to the other channel connection tools (google/, facebook.php, zalo.php), not as its own top-level core
// module. Class name BizCity_SMTP and every caller (CRM, CF7, admin-menu) are unchanged.
if ( ! $_bizcity_twinchat_admin_shell_request && file_exists( __DIR__ . '/core/channel-gateway/integrations/smtp-bridge/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/channel-gateway/integrations/smtp-bridge/bootstrap.php';
}
// Admin settings page — wp-admin/admin.php?page=bizcity-smtp-settings
if ( is_admin() && file_exists( __DIR__ . '/core/channel-gateway/integrations/smtp-bridge/admin.php' ) ) {
    require_once __DIR__ . '/core/channel-gateway/integrations/smtp-bridge/admin.php';
}
// [2026-08-09 Johnny Chu] R-PERF — memory services are backend/admin/REST/cron runtime, not ordinary frontend HTML.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_shell_request && file_exists( __DIR__ . '/core/guru/memory/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/guru/memory/bootstrap.php';
}
// [2026-06-04 Johnny Chu] PHASE-MEMBERSHIP M1 — client-side membership plans
// (Free/Pro/Plus). Self-written lean core; PayPal self-billing in later phases.
// [2026-10-09 Johnny Chu - Chu Hoàng Anh] PHASE-0.96 (owner 2026-10-09) — core/membership retired: Zalo Brain no longer manages
// memberships/plans/payments itself (licence = 1API master tier, PHASE-0.91 doc 120). Folder → core/_archived/membership-20261009/.
// Every caller already degrades through class_exists( 'BizCity_Membership_*' ) (census in PHASE-0.96 doc 00 §3.1 D96-23).
// Phase 0.13 / 0.15 — TwinShell Runtime (agents, runner, REST /run endpoint)
// [2026-08-09 Johnny Chu] R-PERF — agent runtime is needed by backend requests and the public TwinShell surface.
$_bizcity_agent_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/twin(?:/|\\?|$)#', (string) $_SERVER['REQUEST_URI'] );
// [2026-09-27 Claude Sonnet 5] CORE-REDUCTION WP-12 R13g — core/agents migrated into core/twinbrain
// (axis coupling: core/runtime's Twin Runner + REST controller, core/kg-hub, modules/twinweb and
// plugins/bizcity-twin-crm all consume BizCity_Twin_Agent_Registry / BizCity_Artifact_Source_Federation).
// [2026-10-01 Claude Opus 5.5] CORE-REDUCTION WP-16 B-4 S3a (R-LEAN-4, Q-W16-1) — the agent contracts stay in the main plugin, next to their runtime consumer: core/runtime/agents/
// (KG-Hub federation, CRM, TwinWeb also read them); the rest of TwinBrain moved to the add-on.
if ( ( $_bizcity_admin_ctx || $_bizcity_agent_public_request )
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/core/runtime/agents/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/runtime/agents/bootstrap.php';
}
// [2026-08-09 Johnny Chu] R-PERF — core runtime only serves backend/REST/cron execution.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_shell_request && file_exists( __DIR__ . '/core/runtime/bootstrap.php' ) ) {
    require_once __DIR__ . '/core/runtime/bootstrap.php';
}
// [2026-09-25 Claude Opus 5.5] CORE-REDUCTION WP-11 C3a — Intent Shell (shadow mode) retired (D-27); core/intent/shell/* renamed *_deleted.php.

// [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3c (R-LEAN-4, Q-W16-3) — Guru Research Studio (modules/twinsearch/research) archived with TwinSearch at
// modules/_archived/twinsearch-20260930/; its Tavily router lives on in core/twinbrain/tools/sheet/ for the sheet enricher.

// Diagnostics (PHASE-0.36) — multisite schema audit + repair + cron hygiene.
// WP-CLI `wp bizcity diag` — only load in admin/CLI context.
if ( ( is_admin()
    || ( defined( 'WP_CLI' ) && WP_CLI )
    || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI ) )
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/tools/class-diagnostics.php' ) ) {
    require_once __DIR__ . '/tools/class-diagnostics.php';
}

// Diagnostics Core (PHASE-0.40) — table inventory + soft-guard notices + 81 probe classes.
// Heaviest single module (957 KB / 101 files). Never needed on frontend HTML renders.
// [2026-08-09 Johnny Chu] R-PERF — do not load the full diagnostics probe graph on unrelated REST requests.
$_bizcity_diagnostics_ctx =
    is_admin()
    || ( defined( 'WP_CLI' ) && WP_CLI )
    || ( defined( 'BIZCITY_DIAGNOSTICS_CLI' ) && BIZCITY_DIAGNOSTICS_CLI )
    || ( ! empty( $_SERVER['REQUEST_URI'] ) && false !== strpos( (string) $_SERVER['REQUEST_URI'], '/bizcity-diagnostics/' ) );
// [2026-08-26 Johnny Chu] R-SAFE-LOADER — Diagnostics entrypoint must degrade safely when its optional bootstrap artifact is absent or unreadable.
if ( $_bizcity_diagnostics_ctx
    && ! $_bizcity_twinchat_admin_page
    && class_exists( 'BizCity_Safe_Loader', false )
    && is_file( __DIR__ . '/core/diagnostics/bootstrap.php' )
    && is_readable( __DIR__ . '/core/diagnostics/bootstrap.php' ) ) {
    BizCity_Safe_Loader::require_file( __DIR__ . '/core/diagnostics/bootstrap.php', 'diagnostics.bootstrap' );
}

// [2026-08-27 Johnny Chu] PHASE-1.31 — load the unified WP-CLI command family through Safe Loader.
if ( defined( 'WP_CLI' ) && WP_CLI
    && class_exists( 'BizCity_Safe_Loader', false )
    && is_file( __DIR__ . '/core/cli/class-bizcity-framework-cli.php' )
    && is_readable( __DIR__ . '/core/cli/class-bizcity-framework-cli.php' ) ) {
    BizCity_Safe_Loader::require_file( __DIR__ . '/core/cli/class-bizcity-framework-cli.php', 'cli.framework_commands' );
}

// Test pages — archived 2026-06-01, moved to tests/_archived/

// ── Modules — feature modules layered on top of core ─────────────────────────
// [2026-08-09 Johnny Chu] R-PERF — TwinChat has a public /twinchat/ route; do not load its full DB/studio/learning graph elsewhere.
$_bizcity_twinchat_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/twinchat(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );
// [2026-11-13 07:32 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.148 W3 S148-N3 — TwinChat is the notebook add-on's (twinchat/); same gate, same point.
$_bizcity_twinchat_bootstrap = BizCity_Addon_Locator::file( 'notebook/twinchat/bootstrap.php' );
if ( ( $_bizcity_admin_ctx || $_bizcity_twinchat_public_request ) && '' !== $_bizcity_twinchat_bootstrap ) {
    require_once $_bizcity_twinchat_bootstrap;
}
unset( $_bizcity_twinchat_bootstrap );
// [2026-06-17 Johnny Chu] PHASE-TWINWEB Wave 1 — Public user frontend (ChatGPT-like SPA).
// Always-load: serves /twin/ public page + bizcity-twinweb/v1 REST (needed for guests + WP REST).
// [2026-10-12 11:36 AM Johnny Chu - Chu Hoàng Anh] PHASE-0.102 ST102-L24 — the CORE half of TwinWeb (REST controller + the classes it calls, Ask Brain tools,
// artifact jobs, tables) is core/twinweb-axis and loads under the same gate, FIRST; modules/twinweb (the /gpt/ page, SPA, projects / CRM REST) follows and
// does nothing without the axis. From W2 (ST102-L17) the second require goes through BizCity_Addon_Locator::file( 'twinweb/bootstrap.php' ).
// [2026-10-24 Johnny Chu - Chu Hoàng Anh] PHASE-0.126 R126-T5 (owner: "move toàn bộ core/twinweb-axis ra addon") — the axis is the add-on's now
// (bizcity-twinweb-addon/axis/, required by its bootstrap.php below). The core serves its own routes under bizcity-channel/v1
// (BizCity_Channel_Core_REST) and keeps the "no /gpt/" placeholder in includes/class-bizcity-addon-locator.php.
// [2026-10-12 11:47 AM Johnny Chu - Chu Hoàng Anh] PHASE-0.102 ST102-L17 — the /gpt/ half comes from BizCity_Addon_Locator::file( 'twinweb/bootstrap.php' ): the add-on bizcity-twinweb-addon when it is installed and active (any folder name), otherwise nothing — Zalo Brain is complete without it.
$_bizcity_twinweb_bootstrap = BizCity_Addon_Locator::file( 'twinweb/bootstrap.php' );
if ( ! $_bizcity_twinchat_admin_shell_request && '' !== $_bizcity_twinweb_bootstrap ) {
    require_once $_bizcity_twinweb_bootstrap;
}
unset( $_bizcity_twinweb_bootstrap );
// [2026-09-24 Claude Opus 5] CORE-REDUCTION-WP-09 T2 — TwinKG owns the Knowledge Graph
// React surface that used to live inside core/knowledge/kg-hub/ui (rule R-KG-UI: core
// declares no React app). The module is four small PHP files; it must load for
//   • /twinkg/  — to register its query var and render the page, and
//   • /twin/    — so its ActivityBar entry exists when TwinShell builds the rail.
// The pattern `/twin(kg)?(/|?|$)` matches exactly those two and not /twinchat/.
$_bizcity_twinkg_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/twin(?:kg)?(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );
if ( ( $_bizcity_admin_ctx || $_bizcity_twinkg_public_request )
    && file_exists( __DIR__ . '/modules/twinkg/bootstrap.php' ) ) {
    require_once __DIR__ . '/modules/twinkg/bootstrap.php';
}
// Phase 0.11 — Twin Shell (universal /twin/ ActivityBar wrapper, iframe-based).
// [2026-08-09 Johnny Chu] R-PERF — TwinShell is required for /twin/ and backend requests, not ordinary public pages.
$_bizcity_twinshell_public_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#/twin(?:/|\?|$)#', (string) $_SERVER['REQUEST_URI'] );
if ( ( $_bizcity_admin_ctx || $_bizcity_twinshell_public_request )
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/modules/twinshell/bootstrap.php' ) ) {
    require_once __DIR__ . '/modules/twinshell/bootstrap.php';
}
// [2026-10-15 11:05 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.107 50 §6 — a site cloned by the small-win flow has no
// traditional homepage: blog option `bizcity_twin_home` = 'twin' (set by bizcity-web on create) sends a bare `/`
// to `/twin/`. Any query string is left alone (`?auth=sso`, OAuth `?code=`, previews, `?s=`). Other sites are
// untouched. Way back for one site: delete the option (or set it to '').
add_action( 'template_redirect', static function () {
    if ( 'twin' !== (string) apply_filters( 'bizcity_twin_home', (string) get_option( 'bizcity_twin_home', '' ) ) ) {
        return;
    }
    if ( ! empty( $_GET ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || is_admin() || wp_doing_ajax() || is_feed() ) {
        return;
    }
    $path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
    $home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
    if ( rtrim( $path, '/' ) !== rtrim( $home, '/' ) ) {
        return;
    }
    wp_safe_redirect( home_url( '/twin/' ), 302 );
    exit;
}, 1 );
// [2026-10-16 Johnny Chu - Chu Hoàng Anh] PHASE-0.107 50 §12 — the owner can switch later where WordPress users already look
// for "trang chủ": Settings → Reading. 'twin' = Trợ lý Twin, 'classic' = the theme homepage. No option yet (older sites)
// shows as 'classic' because that is what those sites really do; only newly created webs default to 'twin'.
add_action( 'admin_init', static function () {
    register_setting( 'reading', 'bizcity_twin_home', array(
        'type'              => 'string',
        'sanitize_callback' => static function ( $v ) {
            return 'twin' === $v ? 'twin' : 'classic';
        },
        'default'           => '',
    ) );
    add_settings_field( 'bizcity_twin_home', 'Trang chủ của bạn là', static function () {
        $cur = 'twin' === (string) get_option( 'bizcity_twin_home', '' ) ? 'twin' : 'classic';
        echo '<fieldset><label><input type="radio" name="bizcity_twin_home" value="twin"' . checked( 'twin', $cur, false ) . '> <strong>Trợ lý Twin</strong> — mở địa chỉ là vào ngay nơi làm việc với đội AI Agent</label><br>';
        echo '<label><input type="radio" name="bizcity_twin_home" value="classic"' . checked( 'classic', $cur, false ) . '> <strong>Website truyền thống</strong> — trang chủ theo giao diện WordPress</label></fieldset>';
        echo '<p class="description">Trợ lý Twin luôn mở được ở <a href="' . esc_url( home_url( '/twin/' ) ) . '" target="_blank" rel="noopener">' . esc_html( home_url( '/twin/' ) ) . '</a>, dù bạn chọn gì.</p>';
    }, 'reading' );
} );
// [2026-11-22 09:20 PM Johnny Chu - Chu Hoàng Anh] CG-HOME — the same switch on Channel Gateway › Tổng quan (owner asked:
// "Bật/tắt homepage là /twin hay index mặc định của WP"). GET for anyone who can open the gateway, POST manage_options only.
// Same option, same sanitize as Settings → Reading above; nothing else changes.
add_action( 'rest_api_init', static function () {
    $shape = static function () {
        return array(
            'mode'     => 'twin' === (string) get_option( 'bizcity_twin_home', '' ) ? 'twin' : 'classic',
            'home_url' => home_url( '/' ),
            'twin_url' => home_url( '/twin/' ),
        );
    };
    register_rest_route( 'bizcity-channel/v1', '/site/home', array(
        array(
            'methods'             => 'GET',
            'callback'            => static function () use ( $shape ) { return rest_ensure_response( $shape() ); },
            'permission_callback' => static function () { return is_user_logged_in(); },
        ),
        array(
            'methods'             => 'POST',
            'callback'            => static function ( WP_REST_Request $r ) use ( $shape ) {
                update_option( 'bizcity_twin_home', 'twin' === (string) $r->get_param( 'mode' ) ? 'twin' : 'classic' );
                return rest_ensure_response( $shape() );
            },
            'permission_callback' => static function () { return current_user_can( 'manage_options' ); },
            'args'                => array( 'mode' => array( 'type' => 'string', 'enum' => array( 'twin', 'classic' ), 'required' => true ) ),
        ),
    ) );
} );
// Phase 6.1 — Twinsource (standard source-management panel for all plugins).
// See PHASE-6.1-TWINSOURCE-STANDARD.md
// enqueue() is called explicitly by host pages (not via wp_enqueue_scripts hook)
// → safe to gate: only admin/REST callers need the REST routes.
if ( $_bizcity_admin_ctx
    && ! $_bizcity_twinchat_admin_shell_request
    && file_exists( __DIR__ . '/modules/twinsource/bootstrap.php' ) ) {
    require_once __DIR__ . '/modules/twinsource/bootstrap.php';
}
// [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3c (R-LEAN-4, Q-W16-3) — TwinSearch (Deep Research dialog, input gate, research REST) archived at
// modules/_archived/twinsearch-20260930/. Local KG document search + citations stay in core/kg-hub
// (BizCity_TwinSearch_Core); TwinChat / TwinWeb add URLs straight through the unified ingest (Hub → Tavily extract).

// Phase 0.36 v3 — TwinBrain (Não tổng / Central Brain Orchestrator).
// BE-only orchestrator; UI lives inside TwinChat (mode='brain'). Moved from
// modules/twinbrain/ → core/twinbrain/ on 2026-05-10 (no SPA = no module).
// See PHASE-0.36-TWINBRAIN-CENTRAL-BRAIN.md
// [2026-06-09 Johnny Chu] PERF-2 — TwinBrain is REST-only (37 files). TwinChat uses
// class_exists() guards for BizCity_TwinBrain_* — safe to skip on frontend HTML renders.
// [2026-10-01 Claude Opus 5.5] CORE-REDUCTION WP-16 B-4 S3a (R-LEAN-4, Q-W16-1) — TwinBrain moved to the add-on
// (bizcity-twin-brain-addon/twinbrain/).
// [2026-10-03 Claude Sonnet 5] CORE-REDUCTION REVERSAL (owner: "core twinbrain nên chuyển về, còn automation
// thì tách ra" — Ask Brain + vertical brain chat are core, required functionality, not something that may be
// legitimately absent) — TwinBrain moved back to core/twinbrain/. Automation stays split in the add-on.
// [2026-11-14 10:49 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.151 W3 (D151-1, owner 14/11) — core/twinbrain left core: its bootstrap is now
// bizcity-twin-notebook/twinbrain/entry.php (MPR + verticals entry, chat half, Retrieval_Facade). Same request gate as before. The two kernel
// classes it used to load (Vertical_Bridge_Registry, Guru_Policy — channel gateway, Guru, TwinWeb, Automation use them) are loaded here first,
// from core/runtime/kernel/includes/, so they do not depend on the notebook.
if ( $_bizcity_admin_ctx && ! $_bizcity_twinchat_admin_shell_request ) {
    foreach ( array( 'class-twinbrain-vertical-bridge-registry.php', 'class-twinbrain-guru-policy.php' ) as $_bizcity_tb_kernel ) {
        if ( is_readable( __DIR__ . '/core/runtime/kernel/includes/' . $_bizcity_tb_kernel ) ) {
            require_once __DIR__ . '/core/runtime/kernel/includes/' . $_bizcity_tb_kernel;
        }
    }
    unset( $_bizcity_tb_kernel );
    $_bizcity_twinbrain_entry = class_exists( 'BizCity_Addon_Locator', false ) ? BizCity_Addon_Locator::file( 'notebook/twinbrain/entry.php' ) : '';
    if ( '' !== $_bizcity_twinbrain_entry ) {
        require_once $_bizcity_twinbrain_entry;
    }
    unset( $_bizcity_twinbrain_entry );
}

// [2026-09-16 Johnny Chu - Chu Hoàng Anh] PHASE-0-SETTING-PANEL-G6-HOTFIX3 — the Twin CRM admin menu must
// exist on EVERY wp-admin page. It cannot live behind the `$_bizcity_admin_ctx && !$_bizcity_twinchat_admin_shell_request`
// gate above: when the operator opened `?page=bizcity-twinchat`, the TwinBrain bootstrap was skipped and the
// entire Twin Brain menu disappeared from wp-admin. This lightweight owner registers the menu only — it declares
// no REST route, schema or provider behaviour — so it is safe to load on any admin request.
// [2026-10-01 Claude Sonnet 5] Owner directive — kept in CORE on purpose (not routed through BizCity_Addon_Locator):
// the menu is pure navigation (every entry redirects into TwinShell or /gpt/), so it must render even when the
// bizcity-twin-brain-addon plugin folder hasn't been deployed to this server yet. Going through the add-on locator
// made the whole "Twin CRM" top-level entry silently vanish (no fatal, no notice) on any deploy that lagged the
// add-on split — see includes/class-twinbrain-admin-menu.php header for the full story.
require_once __DIR__ . '/includes/class-twinbrain-admin-menu.php';
if ( is_admin() && class_exists( 'BizCity_TwinBrain_Admin_Menu', false ) ) {
    BizCity_TwinBrain_Admin_Menu::register();
}

// ── Legacy send primitives ───────────────────────────────────────────────────
// [2026-09-26 Claude Opus 5.5] CORE-REDUCTION WP-12 R4 — core/helper-legacy is archived (flows, Telegram admin
// webhook, legacy CPTs, admin pages). Only biz_send_message(), twf_telegram_send_message(),
// twf_telegram_send_photo() and bizgpt_zalo_format() are still called (some callers unguarded, e.g. the
// bizcity-web mu-plugin; bizcity-zalo-bizcity until WP-12 R8 archived it), so they load here under the same gate as before.
if ( ! $_bizcity_twinchat_admin_shell_request ) {
    require_once __DIR__ . '/core/channel-gateway/legacy/legacy-send-functions.php';
}

// ── Framework/channel bundled runtimes ───────────────────────────────────────
// [2026-09-13 08:00 PM Johnny Chu - Chu Hoàng Anh] PHASE-1.29 — remove proprietary utility packages from the framework must-load contract.
// Only framework and channel owners are loaded here. Feature/proprietary
// utilities must be installed separately and degrade through their Pro gate.
// Guard bằng constant riêng của mỗi plugin để tránh load trùng khi đã activate bình thường.
$_bizcity_bundled_must_load = [
    // 'bizcity-admin-hook-zalo'  => 'BIZCITY_ADMIN_ZALO_DIR',     // [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R8 — Zalo Hotline (PA) admin channel retired (R-ONE-AXIS D-29); folder → plugins/_archived/bizcity-zalo-bizcity.
    'bizcity-facebook-bot'        => 'BIZCITY_FACEBOOK_BOT_VERSION', // Facebook Messenger + Page webhook (PHASE 0.31 Sprint 6 — moved from mu-plugins)
    // [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3b-G (R-LEAN-4, owner 2026-09-30) — bizgpt-tool-google is no longer a bundled plugin: the Google connection lives in
    // core/channel-gateway/integrations/google/ (loaded below the bundled loop); its tools are cut; folder → plugins/_archived/bizgpt-tool-google-20260930/.
    // 'bizcity-tool-facebook'       => 'BZTOOL_FB_VERSION',          // ARCHIVED 2026-05-24 → plugins/_archived/. Slug /tool-facebook/ now owned by core/channel-gateway (canonical /channel/).
    // [2026-11-15 08:40 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.152 S152-2.1 (Q152-3, owner: not used, channels go through the cell) — Zalo Bot (OA Bot API) archived → plugins/_archived/bizcity-zalo-bot-20261115/.
    // 'bizcity-zalo-bot'            => 'BIZCITY_ZALO_BOT_VERSION',   // Zalo Bot — CG channel sub-plugin
    // [2026-06-10 Johnny Chu] PHASE-0.39 — Zalo Personal & OA Gateway (ZP.x probes, R-ZONE-2 isolation).
    'bizcity-zalo-personal'       => 'BIZCITY_ZALO_PERSONAL_VERSION', // Zalo Personal + OA channel via zca-bridge sidecar (PHASE-0.39)
    // 'bizcity-companion-notebook'  => 'BCN_VERSION',                // DISABLED — Companion Notebook (gitignored, không load mặc định)
    // 'bizcity-automation'          => 'BIZCITY_AUTOMATION_VERSION', // ARCHIVED 2026-06-01 → plugins/_archived/bizcity-automation/. Replaced by core/automation/ (native xyflow runtime, BE-1..BE-5 shipped).
    // 'bizcity-code'                => 'BZCODE_VERSION',             // Code Builder — AI tạo web & landing page (ARCHIVED)
    // 'bizcity-tool-mindmap'        => 'BZTOOL_MINDMAP_VERSION',     // ARCHIVED 2026-06-01 → plugins/_archived/bizcity-tool-mindmap/. Mindmap functionality moved to bizcity-doc (Phase 6.3 PHASE-0.7-DOCGEN).
    // [2026-10-09 Johnny Chu - Chu Hoàng Anh] PHASE-0.96 — bizcity-twin-crm is no longer bundled: its spine is core/crm (loaded above),
    // the rest is the standalone plugin wp-content/plugins/bizcity-twin-crm (github.com/hoanganh8389/open-crm).
    // [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3a (R-LEAN-4, Q-W16-3) — the bundled copy of bizcity-video-kling (never loaded since 2026-08-19) is archived at
    // plugins/_archived/bizcity-video-kling-20260930/; client tools are cut (media runs in brain-core, R-PF-2).
    // [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3b (R-LEAN-4, Q-W16-3) — bizcity-pagebuilder archived at plugins/_archived/bizcity-pagebuilder-20260930/ (client tools are cut).
    // [2026-08-20 Johnny Chu] PHASE-PROFILE-QR — load the Profile module from its physical slug while preserving Personal identifiers.
    // 'bizcity-profile'          => 'BIZCITY_PERSONAL_VERSION',    // [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R13e — retired (owner: deactivated, not core); folder → plugins/_archived/bizcity-profile.
];
// [2026-06-09 Johnny Chu] PERF-2 — Admin-only bundled plugins (no public shortcodes, no
// public URL patterns outside /tool-* covered by $_bizcity_admin_ctx).
// [2026-09-07 05:00 PM Johnny Chu - Chu Hoàng Anh] PHASE-0.41B — keep standalone creative tools out of the bundled must-load contract.
// No proprietary utility is always-loaded here. bizcity-content-creator is
// standalone and is not bundled here. Doc/Image/Page Builder are loaded on their own public
// route, backend requests, or TwinShell only; they do not need full runtime on
// ordinary frontend HTML.
$_bizcity_admin_only_slugs = [
    'bizcity-facebook-bot',     // FB Messenger webhook + admin
    // 'bizcity-zalo-bot',         // Zalo Bot webhook + admin — archived (PHASE-0.152 S152-2.1)
    // [2026-06-10 Johnny Chu] PHASE-0.39 — no public shortcodes; REST at /wp-json/bizcity-channel/v1/zalo-bridge/* covered by admin_ctx gate.
    'bizcity-zalo-personal',    // Zalo Personal + OA gateway — admin + /wp-json/ only
];
// [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3b (R-LEAN-4, Q-W16-3) — the old Page Builder URL keeps working as a redirect to the CRM dashboard (R-ROUTE).
add_action( 'template_redirect', static function () {
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    if ( preg_match( '#^/tool-pagebuilder(?:/|\?|$)#', $uri ) ) {
        wp_safe_redirect( home_url( '/crm/' ), 301 );
        exit;
    }
}, 1 );
// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R8 — the Zalo Admin Hook surface gate (/bizhook/, zalo-* admin pages) is gone with the Hotline channel.
foreach ( $_bizcity_bundled_must_load as $_slug => $_guard_const ) {
    if ( defined( $_guard_const ) ) {
        continue; // Already loaded (activated as regular plugin or by mu-plugin)
    }
    if ( $_bizcity_twinchat_admin_shell_request ) {
        continue;
    }
    // [2026-06-09 Johnny Chu] PERF-2 — Skip admin-only plugins on plain frontend HTML renders.
    if ( ( ( ! $_bizcity_admin_ctx && ! $_bizcity_agent_public_request && !( 'bizcity-zalo-personal' === $_slug && $_bizcity_zalo_personal_public_request ) ) || $_bizcity_twinchat_admin_page )
        && in_array( $_slug, $_bizcity_admin_only_slugs, true ) ) {
        continue;
    }
    // Guard: only load if plugin folder exists — skip gracefully if not deployed
    $_bundled_dir  = __DIR__ . '/plugins/' . $_slug;
    $_bundled_file = $_bundled_dir . '/' . $_slug . '.php';
    // [2026-08-26 Johnny Chu] R-SAFE-LOADER — bundled feature artifacts are
    // optional/deployable and must not turn a partial checkout into a fatal.
    if ( is_dir( $_bundled_dir )
        && is_file( $_bundled_file )
        && is_readable( $_bundled_file )
        && class_exists( 'BizCity_Safe_Loader', false ) ) {
        BizCity_Safe_Loader::require_file( $_bundled_file, 'bundled.' . $_slug );
    }
}
// [2026-09-27 Claude Opus 5.5] CORE-REDUCTION WP-12 R13e — the /profile/, /profile-care/, /profile-public/ force-loader is gone with plugins/bizcity-profile.
// [2026-09-30 Claude Opus 5.5] CORE-REDUCTION WP-16 B-3b-G (R-LEAN-4, owner 2026-09-30) — Google connection (channel ⇒ CRM: Gmail IMAP channel, CRM Google bridge,
// Scheduler calendar sync, Google Hub). Same gate the bundled copy had, plus /google-auth/ — the OAuth
// connect/callback URL on the hub, which the old gate never covered (the callback found no handler).
$_bizcity_google_auth_request = ! empty( $_SERVER['REQUEST_URI'] )
    && preg_match( '#^/google-auth/#', (string) $_SERVER['REQUEST_URI'] );
if ( ! defined( 'BZGOOGLE_VERSION' )
    && ! $_bizcity_twinchat_admin_shell_request
    && ! $_bizcity_twinchat_admin_page
    && ( $_bizcity_admin_ctx || $_bizcity_agent_public_request || $_bizcity_google_auth_request )
    && is_file( __DIR__ . '/core/channel-gateway/integrations/google/bootstrap.php' )
    && class_exists( 'BizCity_Safe_Loader', false ) ) {
    BizCity_Safe_Loader::require_file( __DIR__ . '/core/channel-gateway/integrations/google/bootstrap.php', 'channel.integration.google' );
}
unset( $_bizcity_google_auth_request );
// Translations — load Vietnamese (and other) .po files from /languages/
add_action( 'init', function() {
    load_plugin_textdomain( 'bizcity-twin-ai', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    // [2026-10-25 Johnny Chu - Chu Hoàng Anh] PHASE-0.138 S138-OPS7 — WordPress's Vietnamese locale is `vi`, so only
    // bizcity-twin-ai-vi.mo (44 TwinChat strings) loaded; the main 634-string catalogue lives in -vi_VN.mo. Load both.
    $bizcity_locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
    $bizcity_mo     = __DIR__ . '/languages/bizcity-twin-ai-' . ( 'vi' === $bizcity_locale ? 'vi_VN' : 'vi' ) . '.mo';
    if ( in_array( $bizcity_locale, array( 'vi', 'vi_VN' ), true ) && is_readable( $bizcity_mo ) ) {
        load_textdomain( 'bizcity-twin-ai', $bizcity_mo );
    }
} );

BizCity_Admin_Support_Link::init();
if ( class_exists( 'BizCity_Admin_Menu', false ) ) { // SW-Z6-1 — loaded only under is_admin()
    BizCity_Admin_Menu::boot();
}

// Boot at plugins_loaded priority 0 — load modules + fire loaded action
if ( ! $_bizcity_twinchat_admin_shell_request ) {
    add_action( 'plugins_loaded', [ 'BizCity_Twin_AI', 'boot' ], 0 );
}

unset( $_bizcity_bundled_must_load, $_slug, $_guard_const, $_bundled_dir, $_bundled_file, $_bizcity_admin_ctx, $_bizcity_admin_only_slugs, $_bizcity_zalo_personal_public_request, $_bizcity_twinchat_admin_page, $_bizcity_twinchat_admin_shell_request, $_bizcity_diagnostics_ctx, $_bizcity_scheduler_public_request, $_bizcity_agent_public_request, $_bizcity_persona_public_request, $_bizcity_twinchat_public_request, $_bizcity_twinshell_public_request );

// Activation hook — install DB tables, set defaults
register_activation_hook( __FILE__, [ 'BizCity_Twin_AI', 'activate' ] );

// Phase 0.7 — deactivation: clear scheduled crons so they don't fire after
// disable (would emit "hook target missing" notices on next reactivation).
register_deactivation_hook( __FILE__, static function () {
    // [2026-08-27 Johnny Chu] PHASE-1.30-DEACTIVATE — remove only approved empty retired tables; ordinary deactivation remains fail-closed.
    if ( class_exists( 'BizCity_Legacy_Table_Policy' ) ) {
        BizCity_Legacy_Table_Policy::deactivate_retired_tables();
    }
	// Wave A learning sweep (per-blog, hourly).
	wp_clear_scheduled_hook( 'bizcity_kg_learning_sweep' );
	// Wave B cleanup engine (weekly Sunday 03:00).
	wp_clear_scheduled_hook( 'bizcity_kg_orphan_cleanup_weekly' );
} );

unset( $_bizcity_twinchat_admin_shell_request );

// ── Compat Loader retirement check ───────────────────────────────────────────
// [2026-09-25 Claude Opus 5.5] CORE-REDUCTION WP-11 C1c — mu-plugins/bizcity-twin-compat.php is retired; activating
// bizcity-twin-ai is enough. BizCity_Twin_AI::sync_compat_loader() deletes a leftover deployed copy on every boot;
// admins only see a notice when that delete failed (read-only mu-plugins/), with the manual fix.
add_action( 'admin_notices', 'bizcity_twin_ai_notice_compat_loader' );

// ── Changelog Dashboard — archived 2026-06-01, moved to changelog/_archived/ ─

function bizcity_twin_ai_notice_compat_loader(): void {
    if ( ! current_user_can( 'manage_options' ) || ! defined( 'WPMU_PLUGIN_DIR' ) ) {
        return;
    }
    $dest = rtrim( WPMU_PLUGIN_DIR, '/\\' ) . '/bizcity-twin-compat.php';
    if ( ! is_file( $dest ) ) {
        return;
    }
    echo '<div class="notice notice-warning"><p><strong>Bizcity Twin Brain:</strong> '
       . 'The early loader <code>mu-plugins/bizcity-twin-compat.php</code> is retired and could not be removed automatically '
       . '(the folder is not writable). Delete that file — the plugin works without it.'
       . '<br><small>File mu-plugin cũ không còn cần thiết nhưng không tự xóa được; hãy xóa thủ công.</small></p></div>';
}

// [2026-06-04 Johnny Chu] HOTFIX — removed temporary debug notice (was always visible for admins).

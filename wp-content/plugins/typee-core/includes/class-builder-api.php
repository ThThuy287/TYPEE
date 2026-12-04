<?php
/**
 * Class TYPEE_Builder_API
 * REST API (BT3) + thêm trọn bộ vào giỏ nguyên tử cho Custom Builder.
 */
class TYPEE_Builder_API {

    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);

        // Chặn thêm lẻ vào giỏ khi request đánh dấu is_typee_builder mà cấu hình sai
        add_filter('woocommerce_add_to_cart_validation', [__CLASS__, 'validate_add_to_cart'], 10, 3);

        // Thêm trọn bộ Kit + Switch + Keycap trong 1 request (all-or-nothing). Dùng ?wc-ajax= để giỏ hàng được nạp.
        add_action('wc_ajax_typee_add_bundle_to_cart', [__CLASS__, 'ajax_add_bundle']);
    }

    public static function register_routes() {
        foreach (['/validate', '/validate-bundle'] as $route) {
            register_rest_route('typee/v1', $route, [
                'methods'             => 'POST',
                'callback'            => [__CLASS__, 'handle_validation_request'],
                'permission_callback' => '__return_true',
            ]);
        }
        register_rest_route('typee/v1', '/compatible-switches', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_compatible_switches'],
            'permission_callback' => '__return_true',
        ]);
        register_rest_route('typee/v1', '/compatible-keycaps', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_compatible_keycaps'],
            'permission_callback' => '__return_true',
        ]);
        register_rest_route('typee/v1', '/hold-inventory', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_hold_inventory'],
            'permission_callback' => '__return_true',
        ]);
    }

    private static function extra_from($params) {
        return [
            'switch_variation_id' => isset($params['switch_variation_id']) ? intval($params['switch_variation_id']) : 0,
            'switches_per_pack'   => isset($params['switches_per_pack']) ? intval($params['switches_per_pack']) : 0,
            'kit_variation_id'    => isset($params['kit_variation_id']) ? intval($params['kit_variation_id']) : 0,
            'keycap_variation_id' => isset($params['keycap_variation_id']) ? intval($params['keycap_variation_id']) : 0,
        ];
    }

    public static function handle_validation_request(WP_REST_Request $request) {
        $params = $request->get_json_params();
        if (empty($params)) {
            $params = $request->get_params();
        }

        $kit_id    = isset($params['kit_id']) ? intval($params['kit_id']) : 0;
        $switch_id = isset($params['switch_id']) ? intval($params['switch_id']) : 0;
        $keycap_id = isset($params['keycap_id']) ? intval($params['keycap_id']) : 0;
        $pack_qty  = isset($params['switch_pack_qty']) ? intval($params['switch_pack_qty']) : 0;

        if (class_exists('TYPEE_Rule_Engine')) {
            $result = TYPEE_Rule_Engine::validate_configuration($kit_id, $switch_id, $keycap_id, $pack_qty, self::extra_from($params));
            return rest_ensure_response(['success' => true, 'data' => $result]);
        }

        return new WP_Error('missing_core', 'Hệ thống Core Logic chưa sẵn sàng.', ['status' => 500]);
    }

    private static function pin_blocked($kit_pcb, $pin) {
        $kit3 = (stripos($kit_pcb, '3-pin') !== false || stripos($kit_pcb, '3 pin') !== false);
        $p5   = (stripos($pin, '5-pin') !== false || stripos($pin, '5 pin') !== false);
        $p3   = (stripos($pin, '3-pin') !== false || stripos($pin, '3 pin') !== false);
        return $kit3 && $p5 && !$p3;
    }

    public static function handle_compatible_switches(WP_REST_Request $request) {
        $kit = wc_get_product(absint($request->get_param('kit_id')));
        if (!$kit) {
            return new WP_Error('typee_no_kit', 'Thiếu hoặc sai kit_id.', ['status' => 400]);
        }
        $layout = TYPEE_Rule_Engine::get_attribute_value($kit, ['layout', 'attribute_layout']);
        $pcb    = TYPEE_Rule_Engine::get_attribute_value($kit, ['pcb', 'attribute_pcb']);
        $min    = $layout ? TYPEE_Rule_Engine::get_min_switches_needed($layout) : 0;

        $out = [];
        foreach (wc_get_products(['status' => 'publish', 'limit' => -1, 'category' => ['switch']]) as $sw) {
            $parent_pin = TYPEE_Rule_Engine::get_attribute_value($sw, ['pin', 'attribute_pin']);
            $pins = [$parent_pin];
            $per_pack = TYPEE_Rule_Engine::get_switches_per_pack($sw);
            if ($sw->is_type('variable')) {
                $pins = [];
                foreach ($sw->get_children() as $vid) {
                    $v = wc_get_product($vid);
                    if ($v && $v->is_in_stock()) {
                        $pins[] = TYPEE_Rule_Engine::get_attribute_value($v, ['so-chan-pin', 'attribute_so-chan-pin', 'pin']) ?: $parent_pin;
                    }
                }
            } elseif (!$sw->is_in_stock()) {
                $pins = [];
            }
            $ok = false;
            foreach ($pins as $pin) {
                if (!self::pin_blocked($pcb, $pin)) {
                    $ok = true;
                    break;
                }
            }
            $reason = '';
            if (!$pins) {
                $reason = 'Hết hàng';
            } elseif (!$ok) {
                $reason = 'Kit mạch 3-pin không cắm vừa Switch 5-pin';
            }
            $out[] = [
                'id'                => $sw->get_id(),
                'name'              => $sw->get_name(),
                'compatible'        => $ok,
                'reason'            => $reason,
                'min_switches'      => $min,
                'switches_per_pack' => $per_pack,
                'recommended_packs' => $min ? max(1, (int) ceil($min / max(1, $per_pack))) : 1,
            ];
        }
        return rest_ensure_response(['success' => true, 'data' => $out]);
    }

    public static function handle_compatible_keycaps(WP_REST_Request $request) {
        $kit = wc_get_product(absint($request->get_param('kit_id')));
        if (!$kit) {
            return new WP_Error('typee_no_kit', 'Thiếu hoặc sai kit_id.', ['status' => 400]);
        }
        $kit_id = $kit->get_id();
        $out = [];
        foreach (wc_get_products(['status' => 'publish', 'limit' => -1, 'category' => ['keycap']]) as $kc) {
            $res  = TYPEE_Rule_Engine::validate_configuration($kit_id, 0, $kc->get_id(), 0);
            $keycap_errors = array_values(array_filter($res['errors'], function ($e) { return strpos($e, 'Kit "') !== 0; }));
            $out[] = [
                'id'         => $kc->get_id(),
                'name'       => $kc->get_name(),
                'compatible' => !$keycap_errors && $kc->is_in_stock(),
                'warning'    => $res['warnings'] ? $res['warnings'][0] : '',
                'reason'     => $keycap_errors ? $keycap_errors[0] : ($kc->is_in_stock() ? '' : 'Hết hàng'),
            ];
        }
        return rest_ensure_response(['success' => true, 'data' => $out]);
    }

    public static function handle_hold_inventory(WP_REST_Request $request) {
        $params = $request->get_json_params();
        $items  = [];
        foreach ((array) ($params['items'] ?? []) as $it) {
            if (!empty($it['product_id'])) {
                $items[absint($it['product_id'])] = absint($it['quantity'] ?? 1);
            }
        }
        $ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $key = 'u' . get_current_user_id() . '-' . substr(md5($ip . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 12);
        $res = TYPEE_Addon_DB::create_or_refresh_hold($items, 0, $key);
        if (is_wp_error($res)) {
            return new WP_Error($res->get_error_code(), $res->get_error_message(), ['status' => 409]);
        }
        return rest_ensure_response(['success' => true, 'data' => $res]);
    }

    /**
     * Thêm trọn bộ vào giỏ trong 1 request: validate → add 3 dòng cùng typee_bundle_id → rollback nếu thiếu 1 dòng.
     */
    public static function ajax_add_bundle() {
        $in = function ($k) { return isset($_POST[$k]) ? absint($_POST[$k]) : 0; }; // phpcs:ignore WordPress.Security.NonceVerification
        $kit_id = $in('kit_id'); $kit_var = $in('kit_variation_id');
        $sw_id = $in('switch_id'); $sw_var = $in('switch_variation_id');
        $kc_id = $in('keycap_id'); $kc_var = $in('keycap_variation_id');
        $packs = max(1, $in('switch_pack_qty')); $per_pack = $in('switches_per_pack');

        if (!$kit_id || !$sw_id || !$kc_id) {
            wp_send_json_error(['message' => 'Cần chọn đủ Kit, Switch và Keycap.'], 400);
        }
        $result = TYPEE_Rule_Engine::validate_configuration($kit_id, $sw_id, $kc_id, $packs, [
            'switch_variation_id' => $sw_var, 'switches_per_pack' => $per_pack,
            'kit_variation_id' => $kit_var, 'keycap_variation_id' => $kc_var,
        ]);
        if (!$result['is_valid']) {
            wp_send_json_error(['message' => implode(' ', $result['errors'])], 400);
        }

        $bundle_id = 'BND-' . strtoupper(wp_generate_password(6, false, false));
        $data = [
            'is_typee_builder' => 1, 'typee_bundle_id' => $bundle_id,
            'kit_id' => $kit_id, 'switch_id' => $sw_id, 'keycap_id' => $kc_id,
            'switch_pack_qty' => $packs, 'switch_variation_id' => $sw_var, 'switches_per_pack' => $per_pack,
        ];
        $lines = [[$kit_var ?: $kit_id, 1], [$sw_var ?: $sw_id, $packs], [$kc_var ?: $kc_id, 1]];

        // Tránh validate lại ở filter add_to_cart (đã validate cả bộ phía trên).
        remove_filter('woocommerce_add_to_cart_validation', [__CLASS__, 'validate_add_to_cart'], 10);
        $added = [];
        foreach ($lines as $line) {
            $p = wc_get_product($line[0]);
            $variation_id = 0; $attrs = []; $pid = $line[0];
            if ($p && $p->is_type('variation')) {
                $variation_id = $p->get_id(); $pid = $p->get_parent_id(); $attrs = $p->get_variation_attributes();
            }
            $key = WC()->cart->add_to_cart($pid, $line[1], $variation_id, $attrs, $data);
            if (!$key) {
                foreach ($added as $k) {
                    WC()->cart->remove_cart_item($k);
                }
                wp_send_json_error(['message' => 'Không thể thêm trọn bộ vào giỏ do một số linh kiện hết hàng hoặc thiếu phiên bản.'], 400);
            }
            $added[] = $key;
        }

        ob_start();
        woocommerce_mini_cart();
        $mini = ob_get_clean();
        $fragments = apply_filters('woocommerce_add_to_cart_fragments', ['div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>']);
        wp_send_json_success([
            'fragments' => $fragments,
            'cart_hash' => WC()->cart->get_cart_hash(),
            'bundle_id' => $bundle_id,
        ]);
    }

    /**
     * Chặn WooCommerce thêm vào giỏ hàng nếu request đánh dấu builder mà cấu hình bị lỗi
     */
    public static function validate_add_to_cart($passed, $product_id, $quantity) {
        $is_builder_request = isset($_POST['is_typee_builder']) ? sanitize_text_field($_POST['is_typee_builder']) : false; // phpcs:ignore WordPress.Security.NonceVerification

        if ($is_builder_request && class_exists('TYPEE_Rule_Engine')) {
            $kit_id    = isset($_POST['kit_id']) ? intval($_POST['kit_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification
            $switch_id = isset($_POST['switch_id']) ? intval($_POST['switch_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification
            $keycap_id = isset($_POST['keycap_id']) ? intval($_POST['keycap_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification
            $pack_qty  = isset($_POST['switch_pack_qty']) ? intval($_POST['switch_pack_qty']) : 0; // phpcs:ignore WordPress.Security.NonceVerification

            $result = TYPEE_Rule_Engine::validate_configuration($kit_id, $switch_id, $keycap_id, $pack_qty, self::extra_from($_POST)); // phpcs:ignore WordPress.Security.NonceVerification

            if (!$result['is_valid']) {
                wc_add_notice('Lỗi Cấu Hình: ' . implode('<br>', $result['errors']), 'error');
                return false;
            }
        }

        return $passed;
    }
}

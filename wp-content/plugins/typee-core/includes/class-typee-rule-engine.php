<?php
/**
 * Class TYPEE_Rule_Engine
 * Xử lý logic kiểm tra tương thích giữa Kit, Switch và Keycap cho Custom Builder.
 * Luật hệ thống (3 luật) bật/tắt & sửa thông báo từ WP-Admin → TYPEE Studio; luật IF-THEN tự tạo lấy từ DB.
 */
class TYPEE_Rule_Engine {

    /**
     * Kiểm tra tính hợp lệ của cấu hình Custom Builder
     *
     * @param int $kit_id
     * @param int $switch_id
     * @param int $keycap_id
     * @param int $switch_pack_qty Số lượng gói switch khách chọn
     * @param array $extra_params switch_variation_id, switches_per_pack, kit_variation_id, keycap_variation_id
     * @return array
     */
    public static function validate_configuration($kit_id, $switch_id, $keycap_id, $switch_pack_qty = 0, $extra_params = []) {
        $is_valid = true;
        $errors = [];
        $warnings = [];
        $total_price = 0;

        $switch_variation_id     = isset($extra_params['switch_variation_id']) ? intval($extra_params['switch_variation_id']) : 0;
        $switches_per_pack_param = isset($extra_params['switches_per_pack']) ? intval($extra_params['switches_per_pack']) : 0;
        $kit_variation_id        = isset($extra_params['kit_variation_id']) ? intval($extra_params['kit_variation_id']) : 0;
        $keycap_variation_id     = isset($extra_params['keycap_variation_id']) ? intval($extra_params['keycap_variation_id']) : 0;

        // 1. Cache key (kèm phiên bản: sửa sản phẩm hoặc luật trong Admin sẽ làm mới ngay)
        $ver = (int) wp_cache_get('ver', 'typee_builder') + (int) wp_cache_get('ver', 'typee');
        $cache_key = md5("typee_builder_v{$ver}_{$kit_id}_{$kit_variation_id}_{$switch_id}_{$keycap_id}_{$keycap_variation_id}_{$switch_pack_qty}_{$switch_variation_id}_{$switches_per_pack_param}");

        $cached_result = wp_cache_get($cache_key, 'typee_builder');
        if (false !== $cached_result) {
            return $cached_result;
        }

        $kit_product    = wc_get_product($kit_id);
        $switch_product = wc_get_product($switch_id);
        $keycap_product = wc_get_product($keycap_id);

        if (!$kit_product) {
            return [
                'is_valid'    => false,
                'total_price' => 0,
                'errors'      => ['Vui lòng chọn Kit bàn phím.'],
                'warnings'    => []
            ];
        }

        // Ưu tiên biến thể được chọn (giá / tồn kho theo biến thể)
        $actual_kit = $kit_product;
        if ($kit_variation_id > 0 && ($v = wc_get_product($kit_variation_id))) {
            $actual_kit = $v;
        }
        $actual_switch_product = $switch_product;
        if ($switch_variation_id > 0 && ($v = wc_get_product($switch_variation_id))) {
            $actual_switch_product = $v;
        }
        $actual_keycap = $keycap_product;
        if ($keycap_product && $keycap_variation_id > 0 && ($v = wc_get_product($keycap_variation_id))) {
            $actual_keycap = $v;
        }

        // Tổng giá
        $total_price += (float) $actual_kit->get_price();
        if ($actual_switch_product) {
            $total_price += ((float) $actual_switch_product->get_price() * $switch_pack_qty);
        }
        if ($actual_keycap) {
            $total_price += (float) $actual_keycap->get_price();
        }

        // Tồn kho (UC-CUST-01, ngoại lệ 1)
        foreach ([[$actual_kit, 'Kit'], [$actual_switch_product, 'Switch'], [$actual_keycap, 'Keycap']] as $pair) {
            if ($pair[0] && !$pair[0]->is_in_stock()) {
                $is_valid = false;
                $errors[] = "{$pair[1]} \"" . $pair[0]->get_name() . "\" hiện đang tạm hết hàng.";
            }
        }

        // 3. Thuộc tính (WC Attribute, postmeta, taxonomy)
        $kit_layout = self::get_attribute_value($kit_product, ['layout', 'attribute_layout', 'pa_layout']);
        $kit_pcb    = self::get_attribute_value($kit_product, ['pcb', 'attribute_pcb', 'tuy-chon-pcb', 'pa_pcb']);

        // --- RULE 1: CHÂN PIN SWITCH vs MẠCH KIT ---
        if ($actual_switch_product && TYPEE_Addon_DB::rule_enabled('RULE_PIN_3_VS_5')) {
            $switch_pin = self::get_attribute_value($actual_switch_product, ['pin', 'attribute_pin', 'so-chan-pin', 'attribute_so-chan-pin', 'pa_pin']);

            $kit_is_3pin    = (stripos($kit_pcb, '3-pin') !== false || stripos($kit_pcb, '3 pin') !== false);
            $switch_is_5pin = (stripos($switch_pin, '5-pin') !== false || stripos($switch_pin, '5 pin') !== false);
            $switch_is_3pin = (stripos($switch_pin, '3-pin') !== false || stripos($switch_pin, '3 pin') !== false);

            if ($kit_is_3pin && $switch_is_5pin && !$switch_is_3pin) {
                $is_valid = false;
                $errors[] = TYPEE_Addon_DB::rule_message('RULE_PIN_3_VS_5', 'Kit mạch 3-pin không cắm vừa Switch 5-pin. Vui lòng chọn Switch 3-pin hoặc Kit hỗ trợ mạch 5-pin.');
            }
        }

        // --- RULE 2: SỐ LƯỢNG SWITCH (GÓI 10 / 35 / 70 / 90) ---
        $switches_per_pack = 35;
        $total_switches = 0;
        $min_switches_needed = 0;

        if ($actual_switch_product && $kit_layout) {
            $min_switches_needed = self::get_min_switches_needed($kit_layout);
            $switches_per_pack   = self::get_switches_per_pack($actual_switch_product, $extra_params);
            $total_switches      = $switch_pack_qty * $switches_per_pack;

            if (TYPEE_Addon_DB::rule_enabled('RULE_MIN_SWITCH_QTY') && $total_switches < $min_switches_needed) {
                $is_valid = false;
                $errors[] = "Số lượng switch không đủ. Layout {$kit_layout} cần tối thiểu {$min_switches_needed} switch (Hiện có {$total_switches} switch: {$switch_pack_qty} gói x {$switches_per_pack} switch).";
            }
        }

        // --- RULE 3: LAYOUT KEYCAP ---
        if ($keycap_product && $kit_layout && TYPEE_Addon_DB::rule_enabled('RULE_KEYCAP_LAYOUT')) {
            $keycap_layout = self::get_attribute_value($keycap_product, ['supported_layout', 'attribute_supported_layout', 'supported-layout', 'pa_supported_layout']);

            if ($keycap_layout !== '') {
                $kl = strtolower($kit_layout);
                $kc = strtolower($keycap_layout);
                $needs_more   = in_array($kl, ['75%', 'tkl', '96%', '98%', 'fullsize', 'alice'], true);
                $has_compact  = (strpos($kc, '60%') !== false || strpos($kc, '65%') !== false);
                $covers_more  = false;
                foreach (['full', 'all', '130', '135', '140', 'tkl', '75%', '96%', '98%', '104', '108', $kl] as $needle) {
                    if ($needle !== '' && strpos($kc, $needle) !== false) {
                        $covers_more = true;
                        break;
                    }
                }

                if ($needs_more && $has_compact && !$covers_more) {
                    $is_valid = false;
                    $errors[] = "Bộ keycap ({$keycap_layout}) không đủ phím cho khung Kit layout {$kit_layout}.";
                } elseif (in_array($kl, ['65%', '75%', '96%', '98%', 'alice'], true) && strpos($kc, '104') !== false && strpos($kc, '130') === false && strpos($kc, 'full') === false) {
                    $warnings[] = "Cảnh báo: Bộ keycap này có thể thiếu nút Shift ngắn 1.75u hoặc phím Alt/Fn 1u cho layout {$kit_layout}.";
                }
            }
        }

        // --- LUẬT IF-THEN TỰ TẠO TRONG ADMIN ---
        $by_group = ['kit' => $kit_product, 'switch' => $actual_switch_product, 'keycap' => $keycap_product];
        $rules = TYPEE_Addon_DB::get_active_rules_map();
        foreach ($rules['custom'] as $rule) {
            if (empty($rule['conditions'])) {
                continue;
            }
            $match = true;
            foreach ($rule['conditions'] as $cond) {
                if (!self::condition_matches($cond, $by_group)) {
                    $match = false;
                    break;
                }
            }
            if (!$match) {
                continue;
            }
            if ($rule['severity'] === 'warning') {
                $warnings[] = $rule['error_message'];
            } else {
                $is_valid = false;
                $errors[] = $rule['error_message'];
            }
        }

        $result = [
            'is_valid'    => $is_valid,
            'total_price' => $total_price,
            'errors'      => $errors,
            'warnings'    => $warnings,
            'details'     => [
                'kit_layout'          => $kit_layout,
                'kit_pcb'             => $kit_pcb,
                'switches_per_pack'   => $switches_per_pack,
                'total_switches'      => $total_switches,
                'min_switches_needed' => $min_switches_needed
            ]
        ];

        wp_cache_set($cache_key, $result, 'typee_builder', HOUR_IN_SECONDS);

        return $result;
    }

    private static function condition_matches($cond, $by_group) {
        $prod = isset($by_group[$cond['source_group']]) ? $by_group[$cond['source_group']] : null;
        if (!$prod) {
            return false;
        }
        $code = $cond['attribute_code'];
        $val  = strtolower(self::get_attribute_value($prod, [$code, 'attribute_' . $code]));
        $cmp  = strtolower((string) $cond['compare_value']);
        switch ($cond['operator']) {
            case 'contains':     return $cmp !== '' && strpos($val, $cmp) !== false;
            case 'not_contains': return $cmp !== '' && strpos($val, $cmp) === false;
            case 'equals':       return $val === $cmp;
            case 'not_equals':   return $val !== $cmp;
        }
        return false;
    }

    /**
     * Lấy giá trị thuộc tính linh hoạt (hỗ trợ WC Attributes, Postmeta trực tiếp và Taxonomy)
     *
     * @param WC_Product|int $product_or_id
     * @param array|string $attr_names Danh sách các key có thể có
     * @return string
     */
    public static function get_attribute_value($product_or_id, $attr_names) {
        if (empty($product_or_id)) {
            return '';
        }

        $product = is_numeric($product_or_id) ? wc_get_product($product_or_id) : $product_or_id;
        if (!$product) {
            return '';
        }

        $product_id = $product->get_id();
        $attr_names = (array) $attr_names;

        // 1. Thử lấy qua WooCommerce get_attribute()
        foreach ($attr_names as $attr) {
            $clean_slug = str_replace(['attribute_', 'pa_'], '', $attr);
            $val = $product->get_attribute($clean_slug);
            if (!empty($val)) {
                return trim($val);
            }
        }

        // 2. Thử lấy qua postmeta trực tiếp (bảng wp_postmeta)
        foreach ($attr_names as $attr) {
            $meta_val = get_post_meta($product_id, $attr, true);
            if (!empty($meta_val)) {
                return is_array($meta_val) ? implode(', ', $meta_val) : trim($meta_val);
            }

            if (strpos($attr, 'attribute_') !== 0) {
                $meta_val = get_post_meta($product_id, 'attribute_' . $attr, true);
                if (!empty($meta_val)) {
                    return is_array($meta_val) ? implode(', ', $meta_val) : trim($meta_val);
                }
            }
        }

        // 3. Thử lấy qua taxonomy terms
        foreach ($attr_names as $attr) {
            $tax = (strpos($attr, 'pa_') === 0) ? $attr : 'pa_' . str_replace(['attribute_', '-'], ['', '_'], $attr);
            if (taxonomy_exists($tax)) {
                $terms = wp_get_post_terms($product_id, $tax, ['fields' => 'names']);
                if (!is_wp_error($terms) && !empty($terms)) {
                    return trim($terms[0]);
                }
            }
        }

        // 4. Variation → fallback lên sản phẩm cha
        if ($product->is_type('variation')) {
            $parent_id = $product->get_parent_id();
            if ($parent_id) {
                return self::get_attribute_value($parent_id, $attr_names);
            }
        }

        return '';
    }

    /**
     * Xác định số lượng switch trong 1 gói (hỗ trợ gói 10, 35, 70, 90)
     *
     * @param WC_Product $switch_product
     * @param array $extra_params
     * @return int
     */
    public static function get_switches_per_pack($switch_product, $extra_params = []) {
        if (!empty($extra_params['switches_per_pack'])) {
            return intval($extra_params['switches_per_pack']);
        }

        $qty_attr = self::get_attribute_value($switch_product, ['so-luong', 'attribute_so-luong', 'quantity', 'so_luong']);
        if (!empty($qty_attr) && preg_match('/(\d+)/', $qty_attr, $matches)) {
            return intval($matches[1]);
        }

        $product_name = $switch_product->get_name();
        if (preg_match('/(\d+)\s*(?:switch|phím|gói|pack)/i', $product_name, $matches)) {
            return intval($matches[1]);
        }

        if ($switch_product->is_type('variable')) {
            $default_attributes = $switch_product->get_default_attributes();
            if (!empty($default_attributes['so-luong']) && preg_match('/(\d+)/', $default_attributes['so-luong'], $matches)) {
                return intval($matches[1]);
            }
        }

        return 35;
    }

    /**
     * Số switch tối thiểu theo layout (khớp typee_min_switches_map() ở theme).
     */
    public static function get_min_switches_needed($layout) {
        $l = strtolower(trim((string) $layout));
        $map = ['alice' => 70, '60%' => 64, '65%' => 68, '75%' => 84, 'tkl' => 87, '96%' => 100, '98%' => 100, 'fullsize' => 108];
        if (isset($map[$l])) {
            return $map[$l];
        }
        return (strpos($l, '104') !== false || strpos($l, '108') !== false || strpos($l, 'full') !== false) ? 108 : 87;
    }
}

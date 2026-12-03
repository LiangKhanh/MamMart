-- ============================================================================
-- T3-KH Integration Data Patch for T3-LO (Recurring Eligible Flag)
-- Chọn database thử có tiền tố wp_ từ client. Trong cùng phiên, đặt
-- @mammart_kh_test_db bằng tên của database thử đã chọn. Xem Docs/T3-KH/RESTORE-LOCAL.md.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;

SET @demo_sku := 'MM-DEMO-KU-100';
SET @kh_lock := CONCAT('mammart-kh:', MD5(DATABASE()));
SET @kh_locked := IF(
    @mammart_kh_test_db IS NOT NULL AND BINARY @mammart_kh_test_db = BINARY DATABASE()
    AND DATABASE() <> 'mammart_db',
    GET_LOCK(@kh_lock, 5), 0
);

SELECT COUNT(DISTINCT p.`ID`),
       MIN(CASE WHEN p.`post_type` = 'product' THEN p.`ID` END)
INTO @existing_count, @existing_id
FROM `wp_postmeta` sku
JOIN `wp_posts` p ON p.`ID` = sku.`post_id`
WHERE sku.`meta_key` = '_sku' AND sku.`meta_value` = @demo_sku
  AND p.`post_type` IN ('product', 'product_variation');

SET @kh_apply := @kh_locked = 1 AND (@existing_count = 0 OR (@existing_count = 1 AND @existing_id IS NOT NULL));

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. TẮT CỜ _recurring_eligible TRÊN SKU KEM HĂM TÃ BỊ BẬT NHẦM (7321000000002)
-- ----------------------------------------------------------------------------
UPDATE `wp_postmeta` pm
INNER JOIN `wp_posts` p ON p.`ID` = pm.`post_id`
INNER JOIN `wp_postmeta` sku ON sku.`post_id` = p.`ID` AND sku.`meta_key` = '_sku' AND sku.`meta_value` = '7321000000002'
SET pm.`meta_value` = '0'
WHERE @kh_apply AND p.`post_type` = 'product' AND pm.`meta_key` = '_recurring_eligible' AND pm.`meta_value` = '1';

-- Gỡ tag 'Recurring' khỏi sản phẩm kem hăm tã 7321000000002 (nếu đang gắn nhầm)
DELETE tr
FROM `wp_term_relationships` tr
INNER JOIN `wp_term_taxonomy` tt ON tt.`term_taxonomy_id` = tr.`term_taxonomy_id` AND tt.`taxonomy` = 'product_tag'
INNER JOIN `wp_terms` t ON t.`term_id` = tt.`term_id` AND t.`slug` = 'recurring'
INNER JOIN `wp_postmeta` sku ON sku.`post_id` = tr.`object_id` AND sku.`meta_key` = '_sku' AND sku.`meta_value` = '7321000000002'
WHERE @kh_apply;

-- ----------------------------------------------------------------------------
-- 2. TẠO / BẬT _recurring_eligible = '1' CHO 1 SKU DEMO NHÓM KHĂN ƯỚT (MM-DEMO-KU-100)
--    (Vì danh mục 510 SP Tuần 2 chưa có SKU tã/khăn ướt nào phù hợp ngoài kem hăm tã)
-- ----------------------------------------------------------------------------
-- Nếu chưa có sản phẩm MM-DEMO-KU-100 thì chèn mới vào wp_posts
INSERT INTO `wp_posts` (
    `post_author`, `post_date`, `post_date_gmt`,
    `post_content`, `post_title`, `post_excerpt`,
    `post_status`, `comment_status`, `ping_status`, `post_password`, `post_name`,
    `to_ping`, `pinged`, `post_modified`, `post_modified_gmt`, `post_content_filtered`,
    `post_parent`, `guid`, `menu_order`, `post_type`, `post_mime_type`, `comment_count`
)
SELECT
    1, NOW(), UTC_TIMESTAMP(),
    '<p>Khăn ướt em bé không mùi, không cồn, an toàn cho da nhạy cảm của bé. Sản phẩm demo phục vụ kiểm thử luồng nhắc mua định kỳ T3-LO.</p>',
    'Khăn ướt em bé Mầm Mart Không Mùi 100 tờ (Demo T3-LO)',
    'Thương hiệu: Mầm Mart | Quy cách: Gói 100 tờ (SKU demo T3-LO mua định kỳ)',
    'publish', 'open', 'closed', '', 'khan-uot-em-be-mam-mart-khong-mui-100-to-demo-t3-lo',
    '', '', NOW(), UTC_TIMESTAMP(), '',
    0, '', 0, 'product', '', 0
FROM DUAL
WHERE @kh_apply AND @existing_count = 0;

SET @demo_id := IF(@kh_apply, COALESCE(@existing_id, LAST_INSERT_ID()), NULL);

UPDATE `wp_posts`
SET `guid` = CONCAT(RTRIM((SELECT `option_value` FROM `wp_options` WHERE `option_name` = 'home')), '/?post_type=product&p=', @demo_id)
WHERE `ID` = @demo_id AND (`guid` = '' OR `guid` IS NULL);

-- Chèn bộ postmeta chuẩn WooCommerce nếu là sản phẩm mới tạo
INSERT INTO `wp_postmeta` (`post_id`, `meta_key`, `meta_value`)
SELECT @demo_id, m.`k`, m.`v`
FROM (
    SELECT '_sku' AS `k`, 'MM-DEMO-KU-100' AS `v`
    UNION ALL SELECT '_regular_price', '45000'
    UNION ALL SELECT '_price', '45000'
    UNION ALL SELECT 'total_sales', '0'
    UNION ALL SELECT '_tax_status', 'taxable'
    UNION ALL SELECT '_tax_class', ''
    UNION ALL SELECT '_manage_stock', 'yes'
    UNION ALL SELECT '_backorders', 'no'
    UNION ALL SELECT '_sold_individually', 'no'
    UNION ALL SELECT '_virtual', 'no'
    UNION ALL SELECT '_downloadable', 'no'
    UNION ALL SELECT '_download_limit', '-1'
    UNION ALL SELECT '_download_expiry', '-1'
    UNION ALL SELECT '_stock', '100'
    UNION ALL SELECT '_stock_status', 'instock'
    UNION ALL SELECT '_wc_average_rating', '0'
    UNION ALL SELECT '_wc_review_count', '0'
    UNION ALL SELECT '_product_version', '11.2.1'
    UNION ALL SELECT '_recurring_eligible', '1'
    UNION ALL SELECT '_source_file', 'T3-KH_demo_recurring_seed'
) m
LEFT JOIN `wp_postmeta` existing
    ON existing.`post_id` = @demo_id AND existing.`meta_key` = m.`k`
WHERE @demo_id IS NOT NULL AND existing.`meta_id` IS NULL;

-- Đảm bảo chắc chắn _recurring_eligible = '1' nếu meta đã tồn tại trước đó
UPDATE `wp_postmeta`
SET `meta_value` = '1'
WHERE `post_id` = @demo_id AND `meta_key` = '_recurring_eligible';

-- Đồng bộ bảng lookup của WooCommerce để hiển thị và lọc giá/tồn kho chính xác
INSERT INTO `wp_wc_product_meta_lookup` (
    `product_id`, `sku`, `global_unique_id`, `virtual`, `downloadable`,
    `min_price`, `max_price`, `onsale`, `stock_quantity`, `stock_status`,
    `rating_count`, `average_rating`, `total_sales`, `tax_status`, `tax_class`
)
SELECT
    @demo_id, 'MM-DEMO-KU-100', '', 0, 0,
    45000.0000, 45000.0000, 0, 100, 'instock',
    0, 0.00, 0, 'taxable', ''
FROM DUAL
WHERE @demo_id IS NOT NULL AND NOT EXISTS (
    SELECT 1 FROM `wp_wc_product_meta_lookup` WHERE `product_id` = @demo_id
);

-- Gắn danh mục ('Bỉm', 'Tã & Khăn ướt') và tag ('Recurring') nếu đã có trong wp_terms
INSERT IGNORE INTO `wp_term_relationships` (`object_id`, `term_taxonomy_id`, `term_order`)
SELECT @demo_id, tt.`term_taxonomy_id`, 0
FROM `wp_term_taxonomy` tt
INNER JOIN `wp_terms` t ON t.`term_id` = tt.`term_id`
WHERE @demo_id IS NOT NULL
  AND ((tt.`taxonomy` = 'product_cat' AND t.`slug` IN ('bim', 'ta-khan-uot'))
   OR (tt.`taxonomy` = 'product_tag' AND t.`slug` = 'recurring'));

-- Cập nhật lại count cho các taxonomy liên quan
UPDATE `wp_term_taxonomy` tt
JOIN `wp_terms` t ON t.`term_id` = tt.`term_id`
SET tt.`count` = (
    SELECT COUNT(*) FROM `wp_term_relationships` tr WHERE tr.`term_taxonomy_id` = tt.`term_taxonomy_id`
)
WHERE @kh_apply AND ((tt.`taxonomy` = 'product_cat' AND t.`slug` IN ('bim', 'ta-khan-uot'))
   OR (tt.`taxonomy` = 'product_tag' AND t.`slug` = 'recurring'));

COMMIT;
DO IF(@kh_locked = 1, RELEASE_LOCK(@kh_lock), NULL);

-- ----------------------------------------------------------------------------
-- 3. KIỂM CHỨNG KẾT QUẢ SAU KHI CHẠY
-- ----------------------------------------------------------------------------
SELECT IF(@kh_apply, 'APPLIED', 'SKIPPED') AS `t3_kh_patch_status`;
SELECT
    p.`ID`,
    p.`post_title`,
    p.`post_status`,
    sku.`meta_value` AS `sku`,
    price.`meta_value` AS `price`,
    stock.`meta_value` AS `stock`,
    stock_st.`meta_value` AS `stock_status`,
    rec.`meta_value` AS `_recurring_eligible`
FROM `wp_posts` p
LEFT JOIN `wp_postmeta` sku ON sku.`post_id` = p.`ID` AND sku.`meta_key` = '_sku'
LEFT JOIN `wp_postmeta` price ON price.`post_id` = p.`ID` AND price.`meta_key` = '_price'
LEFT JOIN `wp_postmeta` stock ON stock.`post_id` = p.`ID` AND stock.`meta_key` = '_stock'
LEFT JOIN `wp_postmeta` stock_st ON stock_st.`post_id` = p.`ID` AND stock_st.`meta_key` = '_stock_status'
LEFT JOIN `wp_postmeta` rec ON rec.`post_id` = p.`ID` AND rec.`meta_key` = '_recurring_eligible'
WHERE sku.`meta_value` IN ('7321000000002', 'MM-DEMO-KU-100');

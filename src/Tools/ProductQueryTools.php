<?php
/**
 * DWC PrestaShop MCP - ProductQueryTools.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Tools;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

/**
 * Read-only product queries: search, filtered listing and detailed stock.
 */
class ProductQueryTools
{
    /**
     * Search products by name or reference (SKU). Returns price, stock and
     * active status for each match.
     *
     * @param string $query Text to match in the product name or reference.
     * @param int    $limit Maximum products to return (1-100). Defaults to 25.
     *
     * @return array<int, array<string, mixed>>
     */
    #[McpTool(
        name: 'dwc_search_products',
        title: 'Search products',
        description: 'Search products by name or reference (SKU); returns id, name, reference, price (tax excl.), stock and active status.',
        annotations: new ToolAnnotations(title: 'Search products', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function searchProducts(
        #[Schema(type: 'string', minLength: 1, maxLength: 128)]
        string $query,
        #[Schema(type: 'integer', minimum: 1, maximum: 100)]
        int $limit = 25
    ): array {
        $limit = min(100, max(1, $limit));
        [$idLang, $idShop] = self::ctx();
        $like = pSQL($query, true);

        $sql = 'SELECT p.id_product, pl.name, p.reference, ps.price, ps.active, COALESCE(sa.quantity, 0) AS quantity
                FROM `' . _DB_PREFIX_ . 'product` p
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                    ON ps.id_product = p.id_product AND ps.id_shop = ' . $idShop . '
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                    ON pl.id_product = p.id_product AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ' . $idShop . '
                LEFT JOIN `' . _DB_PREFIX_ . 'stock_available` sa
                    ON sa.id_product = p.id_product AND sa.id_product_attribute = 0 AND sa.id_shop = ' . $idShop . '
                WHERE pl.name LIKE \'%' . $like . '%\' OR p.reference LIKE \'%' . $like . '%\'
                ORDER BY pl.name ASC
                LIMIT ' . $limit;

        $rows = \Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_product' => (int) $r['id_product'],
                'name' => (string) $r['name'],
                'reference' => (string) $r['reference'],
                'price' => round((float) $r['price'], 2),
                'quantity' => (int) $r['quantity'],
                'active' => (bool) $r['active'],
            ];
        }

        return $out;
    }

    /**
     * List products matching several filters at once: text, category, brand,
     * active status, price range and stock. All filters are optional and
     * combined with AND.
     *
     * @param string|null $query                 Text to match in the name or reference. Null = any.
     * @param int|null    $id_category           Only products in this category (see dwc_list_categories). Null = any.
     * @param bool        $include_subcategories Also products of subcategories. Defaults to false.
     * @param int|null    $id_manufacturer       Only this brand (see dwc_list_brands). Null = any.
     * @param bool|null   $active                true = active only, false = disabled only, null = both.
     * @param float|null  $min_price             Minimum base price, tax excl.
     * @param float|null  $max_price             Maximum base price, tax excl.
     * @param string      $stock                 any | in_stock | out_of_stock. Defaults to any.
     * @param string      $sort                  name | price_asc | price_desc | stock_asc | stock_desc | newest. Defaults to name.
     * @param int         $limit                 Max products (1-100). Defaults to 50.
     * @param int         $offset                Products to skip, for paging. Defaults to 0.
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_filter_products',
        title: 'Filter products',
        description: 'Lists products matching optional filters combined with AND: text in name or reference, category (optionally with subcategories), brand, active or disabled, base price range (tax excl.) and stock (in stock / out of stock). Returns the total matches and, per product, id, name, reference, brand, price, stock and active status. Supports sorting and paging.',
        annotations: new ToolAnnotations(title: 'Filter products', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function filterProducts(
        #[Schema(type: 'string', maxLength: 128)]
        ?string $query = null,
        #[Schema(type: 'integer', minimum: 1)]
        ?int $id_category = null,
        bool $include_subcategories = false,
        #[Schema(type: 'integer', minimum: 1)]
        ?int $id_manufacturer = null,
        ?bool $active = null,
        #[Schema(type: 'number', minimum: 0)]
        ?float $min_price = null,
        #[Schema(type: 'number', minimum: 0)]
        ?float $max_price = null,
        #[Schema(type: 'string', enum: ['any', 'in_stock', 'out_of_stock'])]
        string $stock = 'any',
        #[Schema(type: 'string', enum: ['name', 'price_asc', 'price_desc', 'stock_asc', 'stock_desc', 'newest'])]
        string $sort = 'name',
        #[Schema(type: 'integer', minimum: 1, maximum: 100)]
        int $limit = 50,
        #[Schema(type: 'integer', minimum: 0)]
        int $offset = 0
    ): array {
        $limit = min(100, max(1, $limit));
        $offset = max(0, $offset);
        $orders = [
            'name' => 'pl.name ASC',
            'price_asc' => 'ps.price ASC, pl.name ASC',
            'price_desc' => 'ps.price DESC, pl.name ASC',
            'stock_asc' => 'quantity ASC, pl.name ASC',
            'stock_desc' => 'quantity DESC, pl.name ASC',
            'newest' => 'p.date_add DESC, p.id_product DESC',
        ];
        if (!isset($orders[$sort])) {
            return ['error' => 'Invalid sort. Use name, price_asc, price_desc, stock_asc, stock_desc or newest.'];
        }
        if ($min_price !== null && $max_price !== null && $min_price > $max_price) {
            return ['error' => 'min_price cannot be greater than max_price.'];
        }

        [$idLang, $idShop] = self::ctx();
        $db = \Db::getInstance();

        $where = ['1'];
        if ($query !== null && trim($query) !== '') {
            $like = pSQL(trim($query), true);
            $where[] = '(pl.name LIKE \'%' . $like . '%\' OR p.reference LIKE \'%' . $like . '%\')';
        }
        if ($id_category !== null) {
            $cond = self::categoryCondition($db, $id_category, $include_subcategories);
            if ($cond === null) {
                return ['error' => sprintf('Category %d not found.', $id_category)];
            }
            $where[] = $cond;
        }
        if ($id_manufacturer !== null) {
            $where[] = 'p.id_manufacturer = ' . (int) $id_manufacturer;
        }
        if ($active !== null) {
            $where[] = 'ps.active = ' . ($active ? 1 : 0);
        }
        if ($min_price !== null) {
            $where[] = 'ps.price >= ' . number_format($min_price, 6, '.', '');
        }
        if ($max_price !== null) {
            $where[] = 'ps.price <= ' . number_format($max_price, 6, '.', '');
        }
        if ($stock === 'in_stock') {
            $where[] = 'COALESCE(sa.quantity, 0) > 0';
        } elseif ($stock === 'out_of_stock') {
            $where[] = 'COALESCE(sa.quantity, 0) <= 0';
        } elseif ($stock !== 'any') {
            return ['error' => 'Invalid stock. Use any, in_stock or out_of_stock.'];
        }

        $from = ' FROM `' . _DB_PREFIX_ . 'product` p
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = p.id_product AND ps.id_shop = ' . $idShop . '
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                    ON pl.id_product = p.id_product AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ' . $idShop . '
                LEFT JOIN `' . _DB_PREFIX_ . 'stock_available` sa
                    ON sa.id_product = p.id_product AND sa.id_product_attribute = 0 AND sa.id_shop = ' . $idShop . '
                LEFT JOIN `' . _DB_PREFIX_ . 'manufacturer` m ON m.id_manufacturer = p.id_manufacturer
                WHERE ' . implode(' AND ', $where);

        $total = (int) $db->getValue('SELECT COUNT(*)' . $from);
        $rows = $db->executeS(
            'SELECT p.id_product, pl.name, p.reference, m.name AS brand, ps.price, ps.active, COALESCE(sa.quantity, 0) AS quantity'
            . $from . '
             ORDER BY ' . $orders[$sort] . '
             LIMIT ' . $offset . ', ' . $limit
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            $out[] = [
                'id_product' => (int) $r['id_product'],
                'name' => (string) $r['name'],
                'reference' => (string) $r['reference'],
                'brand' => $r['brand'] !== null ? (string) $r['brand'] : null,
                'price_tax_excl' => round((float) $r['price'], 2),
                'quantity' => (int) $r['quantity'],
                'active' => (bool) $r['active'],
            ];
        }

        return ['total' => $total, 'offset' => $offset, 'returned' => count($out), 'products' => $out];
    }

    /**
     * Detailed stock for a product, including per-combination (size/colour…)
     * quantities when the product has combinations.
     *
     * @param int $id_product The product ID.
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_get_product_stock',
        title: 'Get product stock',
        description: 'Returns the stock of a product, broken down by combination (size/colour) when it has any.',
        annotations: new ToolAnnotations(title: 'Get product stock', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function getProductStock(
        #[Schema(type: 'integer', minimum: 1)]
        int $id_product
    ): array {
        [$idLang, $idShop] = self::ctx();
        $db = \Db::getInstance();

        $rows = $db->executeS(
            'SELECT id_product_attribute, quantity
             FROM `' . _DB_PREFIX_ . 'stock_available`
             WHERE id_product = ' . (int) $id_product . ' AND id_shop = ' . $idShop . '
             ORDER BY id_product_attribute ASC'
        );
        if (!is_array($rows) || $rows === []) {
            return ['id_product' => (int) $id_product, 'found' => false, 'message' => 'No stock data for this product.'];
        }

        $hasCombinations = false;
        foreach ($rows as $r) {
            if ((int) $r['id_product_attribute'] > 0) {
                $hasCombinations = true;
                break;
            }
        }

        $total = 0;
        $breakdown = [];
        foreach ($rows as $r) {
            $idpa = (int) $r['id_product_attribute'];
            $qty = (int) $r['quantity'];
            if ($idpa === 0) {
                // PrestaShop stores the sum of all combinations in row 0; skip it when combinations exist to avoid double-counting.
                if ($hasCombinations) {
                    continue;
                }
                $total += $qty;
                $breakdown[] = ['id_product_attribute' => 0, 'combination' => 'Base', 'quantity' => $qty];
                continue;
            }
            $label = self::combinationLabel($db, $idpa, $idLang);
            $total += $qty;
            $breakdown[] = ['id_product_attribute' => $idpa, 'combination' => $label, 'quantity' => $qty];
        }

        return [
            'id_product' => (int) $id_product,
            'found' => true,
            'total_quantity' => $total,
            'breakdown' => $breakdown,
        ];
    }

    public static function combinationLabel(\Db $db, int $idProductAttribute, int $idLang): string
    {
        $rows = $db->executeS(
            'SELECT agl.name AS group_name, al.name AS attr_name
             FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
             INNER JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute
             INNER JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $idLang . '
             INNER JOIN `' . _DB_PREFIX_ . 'attribute_group_lang` agl ON agl.id_attribute_group = a.id_attribute_group AND agl.id_lang = ' . $idLang . '
             WHERE pac.id_product_attribute = ' . (int) $idProductAttribute
        );
        if (!is_array($rows) || $rows === []) {
            return 'Combination #' . $idProductAttribute;
        }
        $parts = [];
        foreach ($rows as $r) {
            $parts[] = (string) $r['group_name'] . ': ' . (string) $r['attr_name'];
        }

        return implode(', ', $parts);
    }

    /**
     * SQL condition "product p is in this category" (optionally with its
     * subcategories). Null when the category does not exist.
     */
    public static function categoryCondition(\Db $db, int $idCategory, bool $includeSubcategories): ?string
    {
        $cat = $db->executeS('SELECT nleft, nright FROM `' . _DB_PREFIX_ . 'category` WHERE id_category = ' . $idCategory);
        if (!is_array($cat) || $cat === []) {
            return null;
        }
        $catFilter = $includeSubcategories
            ? 'SELECT c.id_category FROM `' . _DB_PREFIX_ . 'category` c WHERE c.nleft >= ' . (int) $cat[0]['nleft'] . ' AND c.nright <= ' . (int) $cat[0]['nright']
            : (string) $idCategory;

        return 'EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'category_product` cp
                WHERE cp.id_product = p.id_product AND cp.id_category IN (' . $catFilter . '))';
    }

    /**
     * Resolve a language ISO code (e.g. "en") to an active language id.
     * Null/empty = the context (default) language. Returns null when the code
     * is unknown or the language is inactive.
     */
    public static function langId(?string $iso): ?int
    {
        if ($iso === null || trim($iso) === '') {
            return self::ctx()[0];
        }
        $id = (int) \Language::getIdByIso(strtolower(trim($iso)), true);

        return $id > 0 ? $id : null;
    }

    /**
     * @return array{0:int,1:int} [id_lang, id_shop]
     */
    public static function ctx(): array
    {
        $context = \Context::getContext();
        $idLang = ($context !== null && $context->language !== null) ? (int) $context->language->id : (int) \Configuration::get('PS_LANG_DEFAULT');
        $idShop = ($context !== null && $context->shop !== null) ? (int) $context->shop->id : (int) \Configuration::get('PS_SHOP_DEFAULT');

        return [$idLang, $idShop];
    }
}

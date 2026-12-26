<?php
/**
 * PHPStan bootstrap.
 *
 * Defines the minimal PrestaShop runtime surface used by this module so that
 * static analysis can run standalone (outside a PrestaShop installation).
 * These symbols are NEVER declared when the module runs inside PrestaShop,
 * because PrestaShop defines them first; the guards below make sure of that.
 */

if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '9.0.0');
}

if (!defined('__PS_BASE_URI__')) {
    define('__PS_BASE_URI__', '/');
}

if (!defined('_DB_PREFIX_')) {
    define('_DB_PREFIX_', 'ps_');
}

if (!defined('_PS_CACHE_DIR_')) {
    define('_PS_CACHE_DIR_', sys_get_temp_dir() . '/');
}

if (!function_exists('pSQL')) {
    function pSQL(string $string, bool $htmlOK = false, bool $bqSQL = false): string
    {
        return $string;
    }
}

if (!class_exists('Tools', false)) {
    class Tools
    {
        public static function getHttpHost(bool $http = false, bool $entities = false): string
        {
            return '';
        }

        public static function str2url(string $str): string
        {
            return $str;
        }

        public static function getShopDomainSsl(bool $http = false, bool $entities = false): string
        {
            return '';
        }

        public static function purifyHTML(string $html, mixed $uriUnescape = null, bool $allowStyle = false): string
        {
            return $html;
        }
    }
}

if (!class_exists('Configuration', false)) {
    class Configuration
    {
        /** @return mixed */
        public static function get(string $key)
        {
            return null;
        }

        public static function updateValue(string $key, mixed $values, bool $html = false, ?int $idShopGroup = null, ?int $idShop = null): bool
        {
            return true;
        }

        public static function updateGlobalValue(string $key, mixed $value): bool
        {
            return true;
        }

        public static function deleteByName(string $key): bool
        {
            return true;
        }
    }
}

if (!class_exists('Language', false)) {
    class Language
    {
        public int $id = 0;

        public string $iso_code = '';

        /**
         * @return array<int, array<string, mixed>>
         */
        public static function getLanguages(bool $active = true): array
        {
            return [];
        }

        /**
         * @return int|false
         */
        public static function getIdByIso(string $isoCode, bool $noCache = false)
        {
            return false;
        }

        /**
         * @return string|false
         */
        public static function getIsoById(int $idLang)
        {
            return false;
        }
    }
}

if (!class_exists('Validate', false)) {
    class Validate
    {
        public static function isLoadedObject(mixed $object): bool
        {
            return true;
        }

        public static function isCatalogName(string $name): bool
        {
            return true;
        }

        public static function isGenericName(string $name): bool
        {
            return true;
        }

        public static function isLinkRewrite(string $link): bool
        {
            return true;
        }

        public static function isEan13(string $ean13): bool
        {
            return true;
        }

        public static function isReference(string $reference): bool
        {
            return true;
        }

        public static function isUpc(string $upc): bool
        {
            return true;
        }

        public static function isIsbn(string $isbn): bool
        {
            return true;
        }

        public static function isMpn(string $mpn): bool
        {
            return true;
        }

        public static function isCleanHtml(string $html, bool $allowIframe = false): bool
        {
            return true;
        }
    }
}

if (!class_exists('Product', false)) {
    class Product
    {
        /** @var array<int, string> */
        public array $name = [];

        public float $price = 0.0;

        public int|bool $active = 0;

        public string $reference = '';

        public float $weight = 0.0;

        public int|bool $on_sale = 0;

        public string $ean13 = '';

        public string $upc = '';

        public string $isbn = '';

        public string $mpn = '';

        public string $visibility = 'both';

        public string $condition = 'new';

        public float $width = 0.0;

        public float $height = 0.0;

        public float $depth = 0.0;

        public int $id_tax_rules_group = 0;

        public int|bool $available_for_order = 1;

        public int|bool $show_price = 1;

        public int $minimal_quantity = 1;

        /** @var array<int, string> */
        public array $link_rewrite = [];

        /** @var array<int, string> */
        public array $available_now = [];

        /** @var array<int, string> */
        public array $available_later = [];

        public int $id_manufacturer = 0;

        public int $id_supplier = 0;

        public int $id_category_default = 0;

        public float $wholesale_price = 0.0;

        public string $date_add = '';

        public string $date_upd = '';

        /** @var array<int, string> */
        public array $description = [];

        /** @var array<int, string> */
        public array $description_short = [];

        /** @var array<int, string> */
        public array $meta_title = [];

        /** @var array<int, string> */
        public array $meta_description = [];

        public int|bool $cache_is_pack = 0;

        public int|bool $is_virtual = 0;

        public function deleteDefaultAttributes(): bool
        {
            return true;
        }

        public function setDefaultAttribute(int $idProductAttribute): bool
        {
            return true;
        }

        public function __construct(?int $id = null, bool $full = false, ?int $idLang = null, ?int $idShop = null)
        {
        }

        public function save(): bool
        {
            return true;
        }

        /**
         * @param mixed $specificPriceOutput
         */
        public static function getPriceStatic(
            int $idProduct,
            bool $usetax = true,
            ?int $idProductAttribute = null,
            int $decimals = 6,
            ?int $divisor = null,
            bool $onlyReduc = false,
            bool $usereduc = true,
            int $quantity = 1,
            bool $forceAssociatedTax = false,
            ?int $idCustomer = null,
            ?int $idCart = null,
            ?int $idAddress = null,
            &$specificPriceOutput = null,
            bool $withEcotax = true,
            bool $useGroupReduction = true
        ): float {
            return 0.0;
        }

        public function getTaxesRate(): float
        {
            return 0.0;
        }

        /**
         * @param int[] $categories
         */
        public function addToCategories(array $categories = []): bool
        {
            return true;
        }

        public function deleteCategory(int $idCategory, bool $cleanPositions = true): bool
        {
            return true;
        }

        /**
         * @return array<int, array<string, mixed>>
         */
        public static function getProductCategoriesFull(int $idProduct, ?int $idLang = null): array
        {
            return [];
        }

        /**
         * @return array<int, array<string, mixed>>
         */
        public static function getFrontFeaturesStatic(int $idLang, int $idProduct): array
        {
            return [];
        }
    }
}

if (!class_exists('SpecificPrice', false)) {
    class SpecificPrice
    {
        public ?int $id = null;

        public int $id_product = 0;

        public int $id_product_attribute = 0;

        public int $id_specific_price_rule = 0;

        public int $id_cart = 0;

        public int $id_shop = 0;

        public int $id_shop_group = 0;

        public int $id_currency = 0;

        public int $id_country = 0;

        public int $id_group = 0;

        public int $id_customer = 0;

        public float $price = -1;

        public int $from_quantity = 1;

        public float $reduction = 0.0;

        public int $reduction_tax = 1;

        public string $reduction_type = 'amount';

        public string $from = '';

        public string $to = '';

        public function __construct(?int $id = null, ?int $idLang = null, ?int $idShop = null)
        {
        }

        public function add(): bool
        {
            return true;
        }

        public function save(): bool
        {
            return true;
        }

        public function delete(): bool
        {
            return true;
        }
    }
}

if (!class_exists('Combination', false)) {
    class Combination
    {
        public ?int $id = null;

        public int $id_product = 0;

        public float $price = 0.0;

        public float $weight = 0.0;

        public string $reference = '';

        public string $ean13 = '';

        public int $minimal_quantity = 1;

        public ?bool $default_on = null;

        public function __construct(?int $id = null, ?int $idLang = null, ?int $idShop = null)
        {
        }

        public static function isFeatureActive(): bool
        {
            return true;
        }

        public function add(): bool
        {
            return true;
        }

        public function save(): bool
        {
            return true;
        }

        /**
         * @param int[] $idsAttribute
         */
        public function setAttributes(array $idsAttribute): bool
        {
            return true;
        }
    }
}

if (!class_exists('Image', false)) {
    class Image
    {
        /**
         * @return array<int, array<string, mixed>>
         */
        public static function getImages(int $idLang, int $idProduct): array
        {
            return [];
        }
    }
}

if (!class_exists('Manufacturer', false)) {
    class Manufacturer
    {
        public static function getNameById(int $id): string
        {
            return '';
        }
    }
}

if (!class_exists('Supplier', false)) {
    class Supplier
    {
        public static function getNameById(int $id): string
        {
            return '';
        }
    }
}

if (!class_exists('Link', false)) {
    class Link
    {
        public function getImageLink(string $name, string $ids): string
        {
            return '';
        }
    }
}

if (!class_exists('StockAvailable', false)) {
    class StockAvailable
    {
        public static function getQuantityAvailableByProduct(int $idProduct, int $idProductAttribute = 0, ?int $idShop = null): int
        {
            return 0;
        }

        public static function setQuantity(int $idProduct, int $idProductAttribute, int $quantity, ?int $idShop = null, bool $addMovement = true): void
        {
        }

        public static function setProductOutOfStock(int $idProduct, int|bool $outOfStock = false, ?int $idShop = null, int $idProductAttribute = 0): void
        {
        }
    }
}

if (!class_exists('TaxRulesGroup', false)) {
    class TaxRulesGroup
    {
        public int $id = 0;

        public function __construct(?int $id = null, ?int $idLang = null, ?int $idShop = null)
        {
        }
    }
}

if (!class_exists('Shop', false)) {
    class Shop
    {
        public int $id = 0;

        public function getBaseURL(bool $autoSecureMode = false, bool $addBaseUri = true): string
        {
            return '';
        }
    }
}

if (!class_exists('Db', false)) {
    class Db
    {
        public static function getInstance(): Db
        {
            return new self();
        }

        /**
         * @return array<int, array<string, string|null>>|false
         */
        public function executeS(string $sql)
        {
            return [];
        }

        /**
         * @return string|false
         */
        public function getValue(string $sql)
        {
            return false;
        }

        public function execute(string $sql): bool
        {
            return true;
        }

        /**
         * @return array<string, mixed>|false
         */
        public function getRow(string $sql)
        {
            return false;
        }

        /**
         * @param array<string, mixed> $data
         */
        public function insert(string $table, array $data): bool
        {
            return true;
        }

        /**
         * @param array<string, mixed> $data
         */
        public function update(string $table, array $data, string $where = ''): bool
        {
            return true;
        }

        public function delete(string $table, string $where = ''): bool
        {
            return true;
        }

        /**
         * @return int|string
         */
        public function Insert_ID()
        {
            return 0;
        }
    }
}

if (!class_exists('Tag', false)) {
    class Tag
    {
        /**
         * @param string[]|string $tagList
         */
        public static function addTags(int $idLang, int $idProduct, $tagList, string $separator = ','): bool
        {
            return true;
        }

        public static function deleteProductTagsInLang(int $productId, int $langId): bool
        {
            return true;
        }
    }
}

if (!class_exists('SpecificPriceRule', false)) {
    class SpecificPriceRule
    {
        /**
         * @param int[]|false $products
         */
        public static function applyAllRules($products = false): void
        {
        }
    }
}

if (!class_exists('Currency', false)) {
    class Currency
    {
        public string $iso_code = '';

        public function __construct(?int $id = null, ?int $idLang = null, ?int $idShop = null)
        {
        }
    }
}

if (!class_exists('Context', false)) {
    class Context
    {
        public ?Language $language = null;

        public ?Currency $currency = null;

        public ?Shop $shop = null;

        public ?Link $link = null;

        public static function getContext(): ?Context
        {
            return null;
        }
    }
}

if (!class_exists('Module', false)) {
    class Module
    {
        public string $displayName = '';

        public string $description = '';

        public string $author = '';

        public string $tab = '';

        /** @var array<string, string> */
        public array $ps_versions_compliancy = [];

        public static function isInstalled(string $name): bool
        {
            return false;
        }

        public static function isEnabled(string $name): bool
        {
            return false;
        }

        public static function getInstanceByName(string $name): Module|false
        {
            return false;
        }
    }
}

// Optional module: only the public, read-only export API is used.
if (!class_exists('Dwcgeoipsecurity', false)) {
    class Dwcgeoipsecurity extends Module
    {
        /** @return array<string, mixed> */
        public function getSecurityReport(int $shopId, int $days = 30, int $eventLimit = 40): array
        {
            return [];
        }
    }
}

if (!class_exists('DwcseoAiExport', false)) {
    class DwcseoAiExport
    {
        public function build(int $shopId): string
        {
            return '';
        }
    }
}

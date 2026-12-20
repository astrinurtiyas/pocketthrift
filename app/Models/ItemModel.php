<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemModel extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_BOOKED    = 'booked';
    public const STATUS_SOLD      = 'sold';

    public const STYLE_GIRLY         = 'girly';
    public const STYLE_Y2K           = 'y2k';
    public const STYLE_OVERSIZE      = 'oversize';
    public const STYLE_SPORTY_CASUAL = 'sporty_casual';

    public const STYLES = [
        self::STYLE_GIRLY         => 'Girly Coquette',
        self::STYLE_Y2K           => 'Y2K Cyber',
        self::STYLE_OVERSIZE      => 'Oversize',
        self::STYLE_SPORTY_CASUAL => 'Sporty Casual',
    ];

    public const GARMENT_TYPES = [
        'outerwear' => 'Outerwear & Shackets',
        'pants'     => 'Cargo & Pants',
        'tops'      => 'Tops & Boleros',
        'skirts'    => 'Parachute Skirts',
        'boots'     => 'Footwear & Boots',
        'bags'      => 'Bags & Accessories',
    ];

    public const GARMENT_TYPE_LABELS = [
        'tops'      => 'Baju & Atasan',
        'pants'     => 'Celana & Bawahan',
        'outerwear' => 'Outerwear & Jaket',
        'skirts'    => 'Rok & Dress',
        'bags'      => 'Tas & Aksesoris',
        'boots'     => 'Sepatu & Boots',
    ];

    public const DEPARTMENT_SLUGS = [
        'women',
        'men',
        'kids',
        'accessories-bags',
    ];

    public const SIZES = [
        'XS',
        'S',
        'M',
        'L',
        'XL',
        'One Size',
    ];

    public const PRICE_RANGES = [
        'under100' => 'Under Rp100k',
        '100-200'  => 'Rp100k - 200k',
        '200-350'  => 'Rp200k - 350k',
        'over350'  => 'Over Rp350k',
    ];

    public const CONDITION_PRISTINE = 'pristine';
    public const CONDITION_GREAT    = 'great';
    public const CONDITION_RAW      = 'raw';

    public const CONDITION_LABELS = [
        self::CONDITION_PRISTINE => 'Mulus 9.5 / 10',
        self::CONDITION_GREAT    => 'Sangat Baik 9 / 10',
        self::CONDITION_RAW      => 'Distressed / Raw',
    ];

    /**
     * Single source of truth for per-category product form & server validation rules.
     * Any category slug not listed here automatically falls back to GENERIC_CATEGORY_RULE.
     *
     * @var array<string, array{
     *   garment_types: list<string>,
     *   sizes: list<string>,
     *   allow_custom_size: bool,
     *   measurements: array<string, string>
     * }>
     */
    public const CATEGORY_RULES = [
        'women' => [
            'garment_types'     => [
                'Outerwear & Shackets',
                'Cargo & Pants',
                'Tops & Boleros',
                'Parachute Skirts',
                'Footwear & Boots',
            ],
            'sizes'             => ['XS', 'S', 'M', 'L', 'XL', 'One Size'],
            'allow_custom_size' => false,
            'measurements'      => [
                'chest'    => 'Lebar Dada (cm)',
                'length'   => 'Panjang Badan (cm)',
                'shoulder' => 'Lebar Bahu (cm)',
            ],
        ],
        'men' => [
            'garment_types'     => [
                'Outerwear & Shackets',
                'Cargo & Pants',
                'Tops & Boleros',
                'Footwear & Boots',
            ],
            'sizes'             => ['XS', 'S', 'M', 'L', 'XL', 'One Size'],
            'allow_custom_size' => false,
            'measurements'      => [
                'chest'    => 'Lebar Dada (cm)',
                'length'   => 'Panjang Badan (cm)',
                'shoulder' => 'Lebar Bahu (cm)',
            ],
        ],
        'kids' => [
            'garment_types'     => [
                'Outerwear & Shackets',
                'Cargo & Pants',
                'Tops & Boleros',
                'Parachute Skirts',
                'Footwear & Boots',
            ],
            'sizes'             => ['2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-12Y'],
            'allow_custom_size' => false,
            'measurements'      => [
                'chest'  => 'Lebar Dada (cm)',
                'length' => 'Panjang Badan (cm)',
            ],
        ],
        'accessories-bags' => [
            'garment_types'     => [
                'Bags & Accessories',
                'Footwear & Boots',
            ],
            'sizes'             => ['One Size'],
            'allow_custom_size' => true,
            'measurements'      => [
                'chest'  => 'Lebar (cm, opsional)',
                'length' => 'Panjang (cm, opsional)',
            ],
        ],
    ];

    public const GENERIC_CATEGORY_RULE = [
        'garment_types'     => [
            'Outerwear & Shackets',
            'Cargo & Pants',
            'Tops & Boleros',
            'Parachute Skirts',
            'Footwear & Boots',
            'Bags & Accessories',
        ],
        'sizes'             => ['One Size'],
        'allow_custom_size' => true,
        'measurements'      => [
            'chest'  => 'Lebar (cm, opsional)',
            'length' => 'Panjang (cm, opsional)',
        ],
    ];

    /**
     * Resolve the category-specific form/validation rule set, falling back to GENERIC_CATEGORY_RULE.
     *
     * @return array{garment_types: list<string>, sizes: list<string>, allow_custom_size: bool, measurements: array<string, string>}
     */
    public static function getCategoryRule(string $categorySlug): array
    {
        $slug = strtolower(trim($categorySlug));

        return self::CATEGORY_RULES[$slug] ?? self::GENERIC_CATEGORY_RULE;
    }

    /**
     * Build a map of category_id => rule array for frontend dynamic form adaptation.
     *
     * @param list<array<string, mixed>> $categories
     *
     * @return array<int, array<string, mixed>>
     */
    public static function buildCategoryRulesMap(array $categories): array
    {
        $map = [];
        foreach ($categories as $cat) {
            $id        = (int) ($cat['id'] ?? 0);
            $slug      = (string) ($cat['slug'] ?? '');
            $rule      = self::getCategoryRule($slug);
            $map[$id]  = array_merge($rule, [
                'id'   => $id,
                'name' => (string) ($cat['name'] ?? ''),
                'slug' => $slug,
            ]);
        }

        return $map;
    }

    public const SORTS = [
        'featured',
        'price-asc',
        'price-desc',
        'status-available',
    ];

    protected $table            = 'items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category_id',
        'sku',
        'slug',
        'name',
        'description',
        'style',
        'garment_type',
        'size',
        'price',
        'measure_chest_cm',
        'measure_length_cm',
        'measure_shoulder_cm',
        'condition_grade',
        'condition_note',
        'styling_tips',
        'image_front',
        'image_hover',
        'extra_images',
        'status',
        'booked_by',
        'booked_until',
        'sold_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'category_id'         => 'required|is_natural_no_zero',
        'sku'                 => 'required|max_length[32]',
        'slug'                => 'required|max_length[160]',
        'name'                => 'required|max_length[160]',
        'style'               => 'required|in_list[girly,y2k,oversize,sporty_casual]',
        'garment_type'        => 'required|max_length[60]',
        'size'                => 'required|max_length[30]',
        'price'               => 'required|integer|greater_than[0]',
        'measure_chest_cm'    => 'permit_empty|integer',
        'measure_length_cm'   => 'permit_empty|integer',
        'measure_shoulder_cm' => 'permit_empty|integer',
        'condition_grade'     => 'required|in_list[pristine,great,raw]',
        'condition_note'      => 'required',
        'image_front'         => 'required|max_length[255]',
        'image_hover'         => 'permit_empty|max_length[255]',
        'status'              => 'in_list[available,booked,sold]',
    ];

    public function findBySlug(string $slug): ?array
    {
        return $this->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->where('items.slug', $slug)
            ->first();
    }

    /**
     * Normalize and whitelist incoming query/filter inputs.
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, mixed>
     */
    public static function sanitizeFilters(array $raw): array
    {
        $categoryRaw = strtolower(trim((string) ($raw['category'] ?? $raw['cat'] ?? 'all')));
        $category    = 'all';
        if ($categoryRaw === 'adopted') {
            $category = 'adopted';
        } elseif (in_array($categoryRaw, self::DEPARTMENT_SLUGS, true)) {
            $category = $categoryRaw;
        } elseif (array_key_exists($categoryRaw, self::GARMENT_TYPES)) {
            $category = $categoryRaw;
        } else {
            foreach (self::GARMENT_TYPES as $slug => $label) {
                if (strtolower($label) === $categoryRaw) {
                    $category = $slug;
                    break;
                }
            }
        }

        $garmentRaw  = trim((string) ($raw['garment_type'] ?? $raw['type'] ?? 'all'));
        $garmentType = self::normalizeGarmentType($garmentRaw);

        $styleRaw = strtolower(trim((string) ($raw['style'] ?? 'all')));
        $styleMap = [
            'girly'         => self::STYLE_GIRLY,
            'y2k'           => self::STYLE_Y2K,
            'oversize'      => self::STYLE_OVERSIZE,
            'sporty'        => self::STYLE_SPORTY_CASUAL,
            'sporty_casual' => self::STYLE_SPORTY_CASUAL,
            'sporty casual' => self::STYLE_SPORTY_CASUAL,
        ];
        $style = $styleMap[$styleRaw] ?? 'all';

        $priceRaw = strtolower(trim((string) ($raw['price'] ?? 'all')));
        $priceMap = [
            'under100' => 'under100',
            '100-200'  => '100-200',
            '100to200' => '100-200',
            '200-350'  => '200-350',
            '200to350' => '200-350',
            'over350'  => 'over350',
        ];
        $price = $priceMap[$priceRaw] ?? 'all';

        $sizeRaw = trim((string) ($raw['size'] ?? 'all'));
        $size    = 'all';
        if (strcasecmp($sizeRaw, 'Unisex') === 0 || strcasecmp($sizeRaw, 'One Size') === 0) {
            $size = 'One Size';
        } elseif (in_array(strtoupper($sizeRaw), ['XS', 'S', 'M', 'L', 'XL'], true)) {
            $size = strtoupper($sizeRaw);
        }

        $condRaw = strtolower(trim((string) ($raw['condition'] ?? $raw['cond'] ?? 'all')));
        $condMap = [
            'pristine'   => self::CONDITION_PRISTINE,
            '9.5'        => self::CONDITION_PRISTINE,
            'great'      => self::CONDITION_GREAT,
            '9'          => self::CONDITION_GREAT,
            'raw'        => self::CONDITION_RAW,
            'distressed' => self::CONDITION_RAW,
        ];
        $condition = $condMap[$condRaw] ?? 'all';

        $availableOnly = ! empty($raw['available']) && (string) $raw['available'] === '1';
        if (! $availableOnly && ! empty($raw['availableOnly'])) {
            $availableOnly = true;
        }

        $sortRaw = strtolower(trim((string) ($raw['sort'] ?? 'featured')));
        $sort    = in_array($sortRaw, self::SORTS, true) ? $sortRaw : 'featured';

        $q = trim((string) ($raw['q'] ?? $raw['search'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $page = max(1, (int) ($raw['page'] ?? 1));

        return [
            'category'     => $category,
            'garment_type' => $garmentType,
            'style'        => $style,
            'price'        => $price,
            'size'         => $size,
            'condition'    => $condition,
            'available'    => $availableOnly ? '1' : '0',
            'sort'         => $sort,
            'q'            => $q,
            'page'         => $page,
        ];
    }

    /**
     * Build a parameterized filtered catalog query using whitelisted inputs.
     *
     * @param array<string, mixed> $filters
     */
    public function applyCatalogFilters(array $filters = []): self
    {
        $clean = self::sanitizeFilters($filters);

        $this->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left');

        if ($clean['category'] !== 'all') {
            if ($clean['category'] === 'adopted') {
                $this->where('items.status', self::STATUS_SOLD);
            } elseif (array_key_exists($clean['category'], self::GARMENT_TYPES)) {
                $this->where('items.garment_type', self::GARMENT_TYPES[$clean['category']]);
            } else {
                $this->where('categories.slug', $clean['category']);
            }
        }

        if ($clean['garment_type'] !== 'all') {
            $dbGarment = self::GARMENT_TYPES[$clean['garment_type']] ?? $clean['garment_type'];
            $this->where('items.garment_type', $dbGarment);
        }

        if ($clean['style'] !== 'all') {
            $this->where('items.style', $clean['style']);
        }

        if ($clean['price'] !== 'all') {
            match ($clean['price']) {
                'under100' => $this->where('items.price <', 100000),
                '100-200'  => $this->where('items.price >=', 100000)->where('items.price <=', 200000),
                '200-350'  => $this->where('items.price >', 200000)->where('items.price <=', 350000),
                'over350'  => $this->where('items.price >', 350000),
                default    => null,
            };
        }

        if ($clean['size'] !== 'all') {
            $this->where('items.size', $clean['size']);
        }

        if ($clean['condition'] !== 'all') {
            $this->where('items.condition_grade', $clean['condition']);
        }

        if ($clean['available'] === '1') {
            $this->where('items.status', self::STATUS_AVAILABLE);
        }

        if ($clean['q'] !== '') {
            $term = $clean['q'];
            $this->groupStart()
                ->like('items.name', $term)
                ->orLike('items.sku', $term)
                ->orLike('items.description', $term)
                ->orLike('items.garment_type', $term)
                ->groupEnd();
        }

        match ($clean['sort']) {
            'price-asc'        => $this->orderBy('items.price', 'ASC')->orderBy('items.id', 'DESC'),
            'price-desc'       => $this->orderBy('items.price', 'DESC')->orderBy('items.id', 'DESC'),
            'status-available' => $this->orderBy("CASE items.status WHEN 'available' THEN 0 WHEN 'booked' THEN 1 ELSE 2 END", 'ASC', false)
                ->orderBy('items.id', 'DESC'),
            default            => $this->orderBy('items.created_at', 'DESC')->orderBy('items.id', 'DESC'),
        };

        return $this;
    }

    /**
     * Return a paginated catalog slice along with total matched count and hasMore flag.
     *
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<array>, total: int, hasMore: bool, filters: array<string, mixed>}
     */
    public function getCatalogPage(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $clean  = self::sanitizeFilters(array_merge($filters, ['page' => $page]));
        $offset = ($clean['page'] - 1) * $perPage;

        $total = (clone $this)->applyCatalogFilters($clean)->countAllResults();
        $items = $this->applyCatalogFilters($clean)->findAll($perPage, $offset);

        return [
            'items'   => $items,
            'total'   => $total,
            'hasMore' => ($offset + count($items)) < $total,
            'filters' => $clean,
        ];
    }

    /**
     * Latest items ordered by created_at DESC for the homepage Fresh Drops section.
     */
    public function getFreshDrops(int $limit = 8): array
    {
        return $this->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->orderBy('items.created_at', 'DESC')
            ->orderBy('items.id', 'DESC')
            ->findAll($limit);
    }

    /**
     * Related items for product detail: same style or category first, available first, excluding current item.
     */
    public function getRecommendations(array $currentItem, int $limit = 4): array
    {
        $currentId  = (int) ($currentItem['id'] ?? 0);
        $style      = (string) ($currentItem['style'] ?? '');
        $categoryId = (int) ($currentItem['category_id'] ?? 0);

        $builder = $this->db->table($this->table)
            ->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->where('items.id !=', $currentId);

        $priorityExpr = sprintf(
            "CASE WHEN items.style = %s THEN 0 WHEN items.category_id = %d THEN 1 ELSE 2 END",
            $this->db->escape($style),
            $categoryId
        );

        return $builder
            ->orderBy("CASE items.status WHEN 'available' THEN 0 WHEN 'booked' THEN 1 ELSE 2 END", 'ASC', false)
            ->orderBy($priorityExpr, 'ASC', false)
            ->orderBy('items.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Return aggregate counts per stock status for catalog summaries.
     *
     * @return array{available: int, booked: int, sold: int, total: int}
     */
    public function getStatusCounts(): array
    {
        $rows = $this->select('status, COUNT(*) AS cnt')
            ->groupBy('status')
            ->findAll();

        $counts = [
            self::STATUS_AVAILABLE => 0,
            self::STATUS_BOOKED    => 0,
            self::STATUS_SOLD      => 0,
            'total'                => 0,
        ];

        foreach ($rows as $row) {
            $status          = $row['status'];
            $count           = (int) $row['cnt'];
            $counts[$status] = $count;
            $counts['total'] += $count;
        }

        return $counts;
    }

    /**
     * Return item counts per price tier for the Homepage Shop by Price cards.
     *
     * @return array{under100: int, '100-200': int, '200-350': int, over350: int}
     */
    public function getPriceTierCounts(): array
    {
        $row = $this->select("
            SUM(CASE WHEN price < 100000 THEN 1 ELSE 0 END) AS under100,
            SUM(CASE WHEN price >= 100000 AND price <= 200000 THEN 1 ELSE 0 END) AS mid100,
            SUM(CASE WHEN price > 200000 AND price <= 350000 THEN 1 ELSE 0 END) AS mid200,
            SUM(CASE WHEN price > 350000 THEN 1 ELSE 0 END) AS over350
        ", false)->first();

        return [
            'under100' => (int) ($row['under100'] ?? 0),
            '100-200'  => (int) ($row['mid100'] ?? 0),
            '200-350'  => (int) ($row['mid200'] ?? 0),
            'over350'  => (int) ($row['over350'] ?? 0),
        ];
    }

    public static function styleLabel(string $style): string
    {
        return self::STYLES[$style] ?? ucfirst(str_replace('_', ' ', $style));
    }

    public static function conditionLabel(string $grade): string
    {
        return self::CONDITION_LABELS[$grade] ?? ucfirst($grade);
    }

    /**
     * Normalize an incoming garment_type query parameter to a canonical key or safe DB garment_type.
     */
    public static function normalizeGarmentType(string $raw): string
    {
        $trimmed = trim($raw);
        $lower   = strtolower($trimmed);
        if ($lower === '' || $lower === 'all') {
            return 'all';
        }

        if (array_key_exists($lower, self::GARMENT_TYPES)) {
            return $lower;
        }

        foreach (self::GARMENT_TYPES as $slug => $dbLabel) {
            if (strtolower($dbLabel) === $lower) {
                return $slug;
            }
        }

        foreach (self::GARMENT_TYPE_LABELS as $slug => $idLabel) {
            if (strtolower($idLabel) === $lower) {
                return $slug;
            }
        }

        $aliasMap = [
            'baju'      => 'tops',
            'atasan'    => 'tops',
            'celana'    => 'pants',
            'bawahan'   => 'pants',
            'jaket'     => 'outerwear',
            'shacket'   => 'outerwear',
            'rok'       => 'skirts',
            'dress'     => 'skirts',
            'tas'       => 'bags',
            'aksesoris' => 'bags',
            'aksesori'  => 'bags',
            'sepatu'    => 'boots',
        ];
        if (isset($aliasMap[$lower])) {
            return $aliasMap[$lower];
        }

        return 'all';
    }

    /**
     * Build Indonesian dropdown options for garment types present in the items table.
     *
     * @return array<string, string>
     */
    public function getGarmentTypeOptions(): array
    {
        $rows = $this->db->table($this->table)
            ->select('DISTINCT(garment_type) AS garment_type', false)
            ->where('garment_type IS NOT NULL', null, false)
            ->where('garment_type !=', '')
            ->get()
            ->getResultArray();

        $presentSlugs  = [];
        $extraRawTypes = [];

        foreach ($rows as $row) {
            $val  = trim((string) ($row['garment_type'] ?? ''));
            if ($val === '') {
                continue;
            }
            $slug = self::normalizeGarmentType($val);
            if ($slug !== 'all') {
                $presentSlugs[$slug] = true;
            } else {
                $extraRawTypes[$val] = $val;
            }
        }

        $options = ['all' => 'Semua Kategori'];

        if ($presentSlugs === [] && $extraRawTypes === []) {
            foreach (self::GARMENT_TYPE_LABELS as $slug => $label) {
                $options[$slug] = $label;
            }
            return $options;
        }

        foreach (self::GARMENT_TYPE_LABELS as $slug => $label) {
            if (isset($presentSlugs[$slug])) {
                $options[$slug] = $label;
            }
        }

        foreach ($extraRawTypes as $rawVal) {
            $options[$rawVal] = $rawVal;
        }

        return $options;
    }
}

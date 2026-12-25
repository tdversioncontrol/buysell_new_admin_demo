<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CustomField;
use App\Models\CustomFieldCategory;
use App\Models\Item;
use App\Models\ItemCustomFieldValue;
use App\Models\ItemImages;
use App\Models\Language;
use App\Models\Module;
use App\Models\User;
use App\Services\Module\ModuleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dummy data is fully reversible: every seeded row carries is_dummy = 1 so it can
 * be removed at any time without touching real data. Everything is per module:
 * the category / custom field catalog is imported once per module (idempotent),
 * dummy items can be generated repeatedly, and delete only clears that module.
 */
class DummyDataService
{
    public const PLACEHOLDER_IMAGE = 'dummy/placeholder.png';

    /** Storage folder of the per-category images copied from a CSV catalog. */
    private const CATEGORY_IMAGE_DIR = 'dummy/categories/';

    /**
     * Modules with their own CSV catalog (public_path folder) instead of the generic SQL dump.
     * The folder holds main.csv, sub-cars.csv, sub-others.csv, children.csv (the category
     * bulk-upload format) and images/{slug}.png.
     */
    private const CSV_CATALOGS = [
        'cars-and-motors' => 'dummy-data/cars-and-motors',
    ];

    private const CSV_FILES = ['main.csv', 'sub-cars.csv', 'sub-others.csv', 'children.csv'];

    /**
     * The CSVs reference parents by the ID the rows had in the source database: the
     * files are numbered consecutively in the order above, starting here.
     */
    private const CSV_FIRST_ID = 674;

    private const LOCATIONS = [
        ['city' => 'New York', 'state' => 'New York', 'country' => 'United States', 'latitude' => 40.7128, 'longitude' => -74.0060],
        ['city' => 'Los Angeles', 'state' => 'California', 'country' => 'United States', 'latitude' => 34.0522, 'longitude' => -118.2437],
        ['city' => 'London', 'state' => 'England', 'country' => 'United Kingdom', 'latitude' => 51.5074, 'longitude' => -0.1278],
        ['city' => 'Dubai', 'state' => 'Dubai', 'country' => 'United Arab Emirates', 'latitude' => 25.2048, 'longitude' => 55.2708],
        ['city' => 'Mumbai', 'state' => 'Maharashtra', 'country' => 'India', 'latitude' => 19.0760, 'longitude' => 72.8777],
        ['city' => 'Ahmedabad', 'state' => 'Gujarat', 'country' => 'India', 'latitude' => 23.0225, 'longitude' => 72.5714],
        ['city' => 'Sydney', 'state' => 'New South Wales', 'country' => 'Australia', 'latitude' => -33.8688, 'longitude' => 151.2093],
        ['city' => 'Toronto', 'state' => 'Ontario', 'country' => 'Canada', 'latitude' => 43.6532, 'longitude' => -79.3832],
        ['city' => 'Singapore', 'state' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.3521, 'longitude' => 103.8198],
        ['city' => 'Berlin', 'state' => 'Berlin', 'country' => 'Germany', 'latitude' => 52.5200, 'longitude' => 13.4050],
    ];

    private const ADJECTIVES = [
        'Brand New', 'Barely Used', 'Premium', 'Stylish', 'Reliable', 'Affordable',
        'Top Quality', 'Well Maintained', 'Classic', 'Modern', 'Imported', 'Genuine',
    ];

    private const DESCRIPTION_LINES = [
        'In excellent condition and works perfectly.',
        'Used only for a few months, kept with great care.',
        'Selling because of relocation, price slightly negotiable.',
        'Comes with original packaging and accessories.',
        'No scratches or damage, looks as good as new.',
        'Perfect for daily use, very well maintained.',
        'First owner, all documents available.',
        'Urgent sale, serious buyers only.',
    ];

    private const TEXT_SAMPLES = ['Standard', 'Premium', 'Original', 'Universal', 'Classic', 'Custom'];

    /* ---------------------------------------------------------------------
     | Status
     * --------------------------------------------------------------------*/

    public function counts(int $moduleId): array
    {
        return [
            'categories'    => Category::where('is_dummy', 1)->forModule($moduleId)->count(),
            'custom_fields' => CustomField::where('is_dummy', 1)->forModule($moduleId)->count(),
            'items'         => $this->dummyItemsQuery($moduleId)->count(),
        ];
    }

    /**
     * Dummy items of the module — every dummy item in one of its categories,
     * including legacy dummy items placed under real categories.
     */
    private function dummyItemsQuery(int $moduleId)
    {
        // Not ModuleService::categoryIds(): its 5 minute cache can miss categories
        // imported moments ago.
        return Item::withTrashed()
            ->where('is_dummy', 1)
            ->whereIn('category_id', Category::where('module_id', $moduleId)->select('id'));
    }

    /* ---------------------------------------------------------------------
     | Populate
     * --------------------------------------------------------------------*/

    /**
     * Populate dummy data. Catalog (categories + custom fields) is imported only
     * once; items are added on every call ($itemCount per run).
     */
    public function populate(int $moduleId, int $itemCount = 20, ?int $ownerUserId = null): array
    {
        $catalogImported = $this->importCatalog($moduleId);
        $itemsCreated = $itemCount > 0 ? $this->generateItems($moduleId, $itemCount, $ownerUserId) : 0;

        return [
            'catalog_imported' => $catalogImported,
            'items_created'    => $itemsCreated,
            'counts'           => $this->counts($moduleId),
        ];
    }

    /**
     * Import dummy categories + custom fields from the bundled SQL dump without
     * touching existing rows: IDs are remapped to freshly generated ones and
     * slugs are de-duplicated against existing categories.
     *
     * @return bool true when imported, false when the module already has the dummy catalog
     */
    public function importCatalog(int $moduleId): bool
    {
        if (Category::where('is_dummy', 1)->forModule($moduleId)->exists()) {
            return false;
        }

        $csvFolder = self::CSV_CATALOGS[Module::whereKey($moduleId)->value('slug')] ?? null;
        if ($csvFolder !== null) {
            $this->ensurePlaceholderImage();
            DB::transaction(fn () => $this->importCsvCatalog($moduleId, public_path($csvFolder)));

            return true;
        }

        $sqlFilePath = public_path('categories_and_sub_custom_field_demo.sql');

        if (!file_exists($sqlFilePath)) {
            throw new \RuntimeException("Dummy data SQL file not found at: {$sqlFilePath}");
        }

        $sql = file_get_contents($sqlFilePath);
        $categoryRows = $this->parseInsertRows($sql, 'categories');
        $customFieldRows = $this->parseInsertRows($sql, 'custom_fields');
        $pivotRows = $this->parseInsertRows($sql, 'custom_field_categories');

        if (empty($categoryRows)) {
            throw new \RuntimeException('No category rows could be parsed from the dummy data SQL file.');
        }

        $this->ensurePlaceholderImage();

        DB::transaction(function () use ($moduleId, $categoryRows, $customFieldRows, $pivotRows) {
            $categoryIdMap = $this->insertCategories($moduleId, $categoryRows);
            $customFieldIdMap = $this->insertCustomFields($moduleId, $customFieldRows);
            $this->insertCustomFieldCategories($pivotRows, $categoryIdMap, $customFieldIdMap);
        });

        return true;
    }

    /**
     * Import a module's CSV catalog: categories with their translations, SEO details and
     * images. Rows are ordered parent-first, so parents always exist when a child is read.
     */
    private function importCsvCatalog(int $moduleId, string $folder): void
    {
        $languages = Language::where('code', '!=', 'en')->get();
        $idMap = [];
        $sequences = [];
        $oldId = self::CSV_FIRST_ID;

        foreach (self::CSV_FILES as $file) {
            foreach ($this->readCsv("{$folder}/{$file}") as $row) {
                $parentKey = $row['Parent Category ID'] !== '' ? (int) $row['Parent Category ID'] : 0;
                if ($parentKey !== 0 && !isset($idMap[$parentKey])) {
                    throw new \RuntimeException("Dummy data CSV {$file}: parent category {$parentKey} of \"{$row['Name']}\" was not found.");
                }

                $category = new Category();
                $category->forceFill([
                    'name'               => $row['Name'],
                    'module_id'          => $moduleId,
                    'parent_category_id' => $parentKey !== 0 ? $idMap[$parentKey] : null,
                    'sequence'           => $sequences[$parentKey] = ($sequences[$parentKey] ?? 0) + 1,
                    'image'              => $this->copyCategoryImage($folder, $row['Image']),
                    'status'             => (int) $row['Status'],
                    'slug'               => HelperService::generateUniqueSlug(new Category(), $row['Slug']),
                    'is_job_category'    => (int) $row['Job Category'],
                    'is_dummy'           => 1,
                ]);
                $category->save();
                $idMap[$oldId++] = $category->id;

                foreach ($languages as $language) {
                    $name = trim($row['Name_' . $language->code] ?? '');
                    if ($name !== '') {
                        HelperService::storeTranslations([[
                            'translatable_id'   => $category->id,
                            'translatable_type' => Category::class,
                            'key'               => 'name',
                            'value'             => $name,
                            'language_id'       => $language->id,
                        ]]);
                    }
                }

                $category->seoDetail()->create([
                    'meta_title'       => $row['Meta Title'] ?: null,
                    'meta_description' => $row['Meta Description'] ?: null,
                    'meta_keywords'    => $row['Meta Keywords'] ?: null,
                ]);
            }
        }
    }

    /** @return array<array<string, string>> rows keyed by the CSV header */
    private function readCsv(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException("Dummy data CSV not found at: {$path}");
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
        $rows = [];
        while (($values = fgetcsv($handle, escape: '')) !== false) {
            if ($values === [null]) {
                continue; // blank line
            }
            $rows[] = array_combine($header, array_pad($values, count($header), ''));
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Copy the bundled image a CSV row points at (matched by the slug part of its file
     * name) into the dummy storage folder; rows without one use the shared placeholder.
     */
    private function copyCategoryImage(string $folder, string $csvImage): string
    {
        $key = preg_replace('/-\d+$/', '', pathinfo($csvImage, PATHINFO_FILENAME));
        $source = "{$folder}/images/" . Str::slug($key) . '.png';
        if ($key === '' || !is_file($source)) {
            return self::PLACEHOLDER_IMAGE;
        }

        $target = self::CATEGORY_IMAGE_DIR . basename($source);
        if (!Storage::disk('public')->exists($target)) {
            Storage::disk('public')->put($target, file_get_contents($source));
        }

        return $target;
    }

    /**
     * No real image assets are bundled — every dummy record points at a single
     * placeholder copied into the dummy storage folder.
     */
    private function ensurePlaceholderImage(): void
    {
        if (Storage::disk('public')->exists(self::PLACEHOLDER_IMAGE)) {
            return;
        }

        $source = public_path('assets/images/logo/placeholder.png');
        if (!file_exists($source)) {
            throw new \RuntimeException("Placeholder image not found at: {$source}");
        }

        Storage::disk('public')->put(self::PLACEHOLDER_IMAGE, file_get_contents($source));
    }

    /**
     * Resolve the image path for a category row from the SQL dump.
     *
     * Stores the image path from the SQL file directly so it works correctly
     * on the live server where the images exist. Only falls back to the
     * placeholder when no image path is provided in the SQL file at all.
     */
    private function resolveCategoryImage(?string $sqlImage): string
    {
        if (! empty($sqlImage) && $sqlImage !== self::PLACEHOLDER_IMAGE) {
            return $sqlImage;
        }

        return self::PLACEHOLDER_IMAGE;
    }

    /**
     * Insert categories parent-first, remapping old IDs to new ones.
     *
     * @return array<int, int> old ID => new ID
     */
    private function insertCategories(int $moduleId, array $rows): array
    {
        $idMap = [];
        $pending = $rows;

        while (!empty($pending)) {
            $progressed = false;

            foreach ($pending as $key => $row) {
                $oldParentId = $row['parent_category_id'];
                if ($oldParentId !== null && !isset($idMap[(int) $oldParentId])) {
                    continue; // parent not inserted yet
                }

                $category = new Category();
                $category->forceFill([
                    'name'               => $row['name'],
                    'module_id'          => $moduleId,
                    'parent_category_id' => $oldParentId !== null ? $idMap[(int) $oldParentId] : null,
                    'sequence'           => $row['sequence'] !== null ? (int) $row['sequence'] : null,
                    'image'              => $this->resolveCategoryImage($row['image'] ?? null),
                    'description'        => $row['description'],
                    'status'             => (int) $row['status'],
                    'slug'               => HelperService::generateUniqueSlug(new Category(), (string) $row['slug']),
                    'is_job_category'    => (int) ($row['is_job_category'] ?? 0),
                    'is_dummy'           => 1,
                ]);
                $category->save();

                $idMap[(int) $row['id']] = $category->id;
                unset($pending[$key]);
                $progressed = true;
            }

            if (!$progressed) {
                // Orphan rows whose parent is missing from the dump — import as root.
                foreach ($pending as $key => $row) {
                    $pending[$key]['parent_category_id'] = null;
                }
                Log::warning('DummyDataService: ' . count($pending) . ' category rows had missing parents; importing as root categories.');
            }
        }

        return $idMap;
    }

    /**
     * @return array<int, int> old ID => new ID
     */
    private function insertCustomFields(int $moduleId, array $rows): array
    {
        $idMap = [];

        foreach ($rows as $row) {
            $customField = new CustomField();
            $customField->forceFill([
                'name'       => $row['name'],
                'module_id'  => $moduleId,
                'type'       => $row['type'],
                'image'      => self::PLACEHOLDER_IMAGE,
                'required'   => (int) ($row['required'] ?? 0),
                'values'     => $row['values'],
                'min_length' => $row['min_length'] !== null ? (int) $row['min_length'] : null,
                'max_length' => $row['max_length'] !== null ? (int) $row['max_length'] : null,
                'status'     => (int) $row['status'],
                'is_dummy'   => 1,
            ]);
            $customField->save();

            $idMap[(int) $row['id']] = $customField->id;
        }

        return $idMap;
    }

    private function insertCustomFieldCategories(array $rows, array $categoryIdMap, array $customFieldIdMap): void
    {
        $inserts = [];
        foreach ($rows as $row) {
            $categoryId = $categoryIdMap[(int) $row['category_id']] ?? null;
            $customFieldId = $customFieldIdMap[(int) $row['custom_field_id']] ?? null;
            if ($categoryId === null || $customFieldId === null) {
                continue;
            }
            $inserts[] = [
                'category_id'     => $categoryId,
                'custom_field_id' => $customFieldId,
                'created_at'      => now(),
                'updated_at'      => now(),
            ];
        }

        foreach (array_chunk($inserts, 100) as $chunk) {
            CustomFieldCategory::insert($chunk);
        }
    }

    /* ---------------------------------------------------------------------
     | Items
     * --------------------------------------------------------------------*/

    /**
     * Generate dummy items under dummy leaf categories. Safe to call repeatedly —
     * every run adds $count new items.
     */
    public function generateItems(int $moduleId, int $count, ?int $ownerUserId = null): int
    {
        $leafCategories = Category::where('is_dummy', 1)
            ->forModule($moduleId)
            ->where('status', 1)
            ->whereDoesntHave('subcategories')
            ->get();

        if ($leafCategories->isEmpty()) {
            throw new \RuntimeException('No dummy categories found. Import the dummy catalog first.');
        }

        $user = $this->ownerUser($ownerUserId);
        $pricingModes = ModuleService::setting($moduleId, 'pricing_modes') ?: ['fixed'];
        $created = 0;

        for ($i = 0; $i < $count; $i++) {
            /** @var Category $category */
            $category = $leafCategories->random();
            $categoryChainIds = $this->categoryChainIds($category);
            $location = self::LOCATIONS[array_rand(self::LOCATIONS)];
            $name = self::ADJECTIVES[array_rand(self::ADJECTIVES)] . ' ' . $category->getRawOriginal('name');

            $descriptionLines = (array) array_rand(array_flip(self::DESCRIPTION_LINES), 3);
            $pricing = $this->randomPricing($pricingModes);

            $item = new Item();
            $item->forceFill([
                'name'             => $name,
                'slug'             => HelperService::generateUniqueSlug(new Item(), $name . '-' . Str::lower(Str::random(6))),
                'description'      => implode(' ', $descriptionLines),
                'category_id'      => $category->id,
                'all_category_ids' => implode(',', $categoryChainIds),
                'user_id'          => $user->id,
                ...$pricing,
                'latitude'         => $location['latitude'],
                'longitude'        => $location['longitude'],
                'address'          => $location['city'] . ', ' . $location['state'] . ', ' . $location['country'],
                'city'             => $location['city'],
                'state'            => $location['state'],
                'country'          => $location['country'],
                'contact'          => '1234567890',
                'status'           => 'approved',
                'expiry_date'      => null,
                'created_at'       => now()->subDays(random_int(0, 45))->subMinutes(random_int(0, 1440)),
                'is_dummy'         => 1,
            ]);
            $item->save();

            ItemImages::insert([
                'item_id'    => $item->id,
                'image'      => self::PLACEHOLDER_IMAGE,
                'is_default' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->insertCustomFieldValues($item, $categoryChainIds);
            $created++;
        }

        return $created;
    }

    /**
     * A pricing mode the module allows, with the columns ItemModuleValidator
     * stores for it (range reuses min_salary / max_salary).
     *
     * @param array<string> $pricingModes
     */
    private function randomPricing(array $pricingModes): array
    {
        $mode = $pricingModes[array_rand($pricingModes)];

        return [
            'pricing_mode' => $mode,
            'price'        => match ($mode) {
                'fixed', 'negotiable' => random_int(10, 4999),
                'free'                => 0,
                default               => null,
            },
            'min_salary'   => $mode === 'range' ? random_int(2, 8) * 1000 : null,
            'max_salary'   => $mode === 'range' ? random_int(9, 20) * 1000 : null,
        ];
    }

    /**
     * Dummy items belong to an admin account — app users live in Firebase, so
     * no synthetic seller account is ever created.
     */
    private function ownerUser(?int $ownerUserId): User
    {
        if ($ownerUserId !== null) {
            $user = User::find($ownerUserId);
            if ($user) {
                return $user;
            }
        }

        $admin = User::role('Super Admin')->first();
        if (!$admin) {
            throw new \RuntimeException('No admin user found to own the dummy items.');
        }

        return $admin;
    }

    /** @return array<int> leaf-first chain of category IDs (leaf, parent, ..., root) */
    private function categoryChainIds(Category $category): array
    {
        $ids = [$category->id];
        $current = $category;
        while ($current->parent_category_id !== null) {
            $current = Category::find($current->parent_category_id);
            if ($current === null) {
                break;
            }
            $ids[] = $current->id;
        }

        return $ids;
    }

    /**
     * Custom fields are attached anywhere along the category chain (usually on
     * parents), so collect them for every category the item belongs to.
     *
     * @param array<int> $categoryChainIds
     */
    private function insertCustomFieldValues(Item $item, array $categoryChainIds): void
    {
        $customFields = CustomField::where('status', 1)
            ->whereHas('custom_field_category', static function ($q) use ($categoryChainIds) {
                $q->whereIn('category_id', $categoryChainIds);
            })
            ->get()
            ->unique('id');

        $inserts = [];

        foreach ($customFields as $customField) {
            $value = $this->randomCustomFieldValue($customField);
            if ($value === null) {
                continue;
            }
            $inserts[] = [
                'item_id'         => $item->id,
                'custom_field_id' => $customField->id,
                'language_id'     => 1,
                'value'           => json_encode($value),
                'created_at'      => now(),
                'updated_at'      => now(),
            ];
        }

        if (!empty($inserts)) {
            ItemCustomFieldValue::insert($inserts);
        }
    }

    private function randomCustomFieldValue(CustomField $customField): ?array
    {
        $options = json_decode($customField->getRawOriginal('values') ?? '', true);
        $options = is_array($options) ? array_values(array_filter($options, 'is_string')) : [];

        switch ($customField->type) {
            case 'dropdown':
            case 'radio':
                return !empty($options) ? [$options[array_rand($options)]] : null;
            case 'checkbox':
                if (empty($options)) {
                    return null;
                }
                $picked = (array) array_rand(array_flip($options), min(2, count($options)));
                return array_values($picked);
            case 'number':
                return [(string) random_int(1, 99)];
            case 'textbox':
            case 'textarea':
                return [self::TEXT_SAMPLES[array_rand(self::TEXT_SAMPLES)]];
            default: // fileinput and anything unknown
                return null;
        }
    }

    /* ---------------------------------------------------------------------
     | Delete
     * --------------------------------------------------------------------*/

    /**
     * Remove all dummy data while leaving real data untouched. Dummy categories
     * or custom fields that real records depend on are kept and reported.
     */
    public function delete(int $moduleId): array
    {
        $itemsDeleted = $this->deleteItems($moduleId);
        [$customFieldsDeleted, $customFieldsKept] = $this->deleteCustomFields($moduleId);
        [$categoriesDeleted, $categoriesKept] = $this->deleteCategories($moduleId);

        // The placeholder image is shared by every module's dummy data.
        $anyDummyLeft = Category::where('is_dummy', 1)->exists()
            || CustomField::where('is_dummy', 1)->exists()
            || Item::withTrashed()->where('is_dummy', 1)->exists();
        if (!$anyDummyLeft) {
            Storage::disk('public')->deleteDirectory('dummy');
        }

        return [
            'items_deleted'         => $itemsDeleted,
            'custom_fields_deleted' => $customFieldsDeleted,
            'custom_fields_kept'    => $customFieldsKept,
            'categories_deleted'    => $categoriesDeleted,
            'categories_kept'       => $categoriesKept,
            'counts'                => $this->counts($moduleId),
        ];
    }

    private function deleteItems(int $moduleId): int
    {
        $deleted = 0;

        $this->dummyItemsQuery($moduleId)->select('items.id')->chunkById(500, function ($items) use (&$deleted) {
            $ids = $items->pluck('id');

            // Items that own uploaded files or chats are removed through the model, so its
            // forceDeleting hook cleans those up. Generated dummy items have none of them,
            // so the rest go in bulk.
            $modelPathIds = Item::withTrashed()->whereIn('id', $ids)
                ->where(fn ($q) => $q->whereHas('item_offers')->orWhereHas('seoDetail')->orWhereHas('reel')->orWhereHas('itemVideo'))
                ->pluck('id')
                ->merge(ItemCustomFieldValue::whereIn('item_id', $ids)
                    ->whereHas('custom_field', fn ($q) => $q->where('type', 'fileinput'))
                    ->pluck('item_id'))
                ->unique();

            DB::table('translations')
                ->where('translatable_type', Item::class)
                ->whereIn('translatable_id', $ids)
                ->delete();

            foreach (Item::withTrashed()->whereIn('id', $modelPathIds)->get() as $item) {
                // forceDelete cascades item_images, item_custom_field_values,
                // favourites etc. via foreign keys and fires model events.
                $item->forceDelete();
                $deleted++;
            }

            $deleted += Item::withTrashed()->whereIn('id', $ids->diff($modelPathIds))->forceDelete();
        });

        return $deleted;
    }

    /** @return array{0: int, 1: int} [deleted, kept] */
    private function deleteCustomFields(int $moduleId): array
    {
        $dummyFieldIds = CustomField::where('is_dummy', 1)->forModule($moduleId)->pluck('id');
        if ($dummyFieldIds->isEmpty()) {
            return [0, 0];
        }

        // After dummy items are gone, any remaining value belongs to a real item.
        $inUseIds = ItemCustomFieldValue::whereIn('custom_field_id', $dummyFieldIds)
            ->distinct()
            ->pluck('custom_field_id');

        $deletableIds = $dummyFieldIds->diff($inUseIds);

        // custom_field_categories cascades.
        $deleted = CustomField::whereIn('id', $deletableIds)->delete();
        DB::table('translations')
            ->where('translatable_type', CustomField::class)
            ->whereIn('translatable_id', $deletableIds)
            ->delete();

        return [$deleted, $inUseIds->count()];
    }

    /** @return array{0: int, 1: int} [deleted, kept] */
    private function deleteCategories(int $moduleId): array
    {
        $rows = DB::table('categories')->where('is_dummy', 1)->where('module_id', $moduleId)->get(['id', 'parent_category_id', 'image']);
        if ($rows->isEmpty()) {
            return [0, 0];
        }
        $dummy = $rows->pluck('parent_category_id', 'id');

        // Kept: categories real items sit in, those with a real (non-dummy) subcategory,
        // and every ancestor of a kept one (a parent can't go before its child).
        $keep = DB::table('items')->whereIn('category_id', $dummy->keys())->distinct()->pluck('category_id')
            ->merge(Category::without('translations')->whereIn('parent_category_id', $dummy->keys())->where('is_dummy', 0)->distinct()->pluck('parent_category_id'))
            ->flip()
            ->all();
        foreach (array_keys($keep) as $id) {
            for ($parent = $dummy[$id] ?? null; $parent !== null && !isset($keep[$parent]); $parent = $dummy[$parent] ?? null) {
                $keep[$parent] = true;
            }
        }

        // Group by depth so children are deleted before their parents (parent_category_id is RESTRICT).
        $levels = [];
        foreach ($dummy->keys()->diff(array_keys($keep)) as $id) {
            $depth = 0;
            for ($parent = $dummy[$id]; $parent !== null && $dummy->has($parent); $parent = $dummy[$parent]) {
                $depth++;
            }
            $levels[$depth][] = $id;
        }
        krsort($levels);

        $deleted = 0;
        $removedIds = [];
        foreach ($levels as $ids) {
            try {
                $deleted += Category::whereIn('id', $ids)->delete();
                $removedIds = array_merge($removedIds, $ids);
            } catch (\Throwable $th) {
                // Something else (packages, sliders, ...) references one of them — go one by one and keep those.
                Log::info("DummyDataService: bulk category delete failed, retrying one by one ({$th->getMessage()})");
                foreach (Category::whereIn('id', $ids)->get() as $category) {
                    try {
                        $category->delete();
                        $removedIds[] = $category->id;
                        $deleted++;
                    } catch (\Throwable $th) {
                        Log::info("DummyDataService: keeping dummy category #{$category->id} ({$th->getMessage()})");
                    }
                }
            }
        }

        // Query-builder deletes skip the Category model's deleting hook (SEO details, category id cache).
        foreach (array_chunk($removedIds, 500) as $chunk) {
            DB::table('seo_details')->where('seoable_type', Category::class)->whereIn('seoable_id', $chunk)->delete();
            DB::table('translations')->where('translatable_type', Category::class)->whereIn('translatable_id', $chunk)->delete();
        }
        ModuleService::clearCategoryIds($moduleId);

        // Per-category images copied from a CSV catalog; the shared placeholder stays.
        $images = $rows->whereIn('id', $removedIds)->pluck('image')
            ->filter(fn ($image) => str_starts_with((string) $image, self::CATEGORY_IMAGE_DIR))
            ->all();
        Storage::disk('public')->delete($images);

        return [$deleted, $dummy->count() - $deleted];
    }

    /* ---------------------------------------------------------------------
     | SQL dump parsing
     * --------------------------------------------------------------------*/

    /**
     * Parse all INSERT statements for the given table from a MySQL dump and
     * return rows as column => value maps.
     */
    private function parseInsertRows(string $sql, string $table): array
    {
        $rows = [];
        $offset = 0;
        $pattern = '/INSERT INTO `' . preg_quote($table, '/') . '`\s*\(([^)]+)\)\s*VALUES/i';

        while (preg_match($pattern, $sql, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $columns = array_map(
                static fn ($column) => trim($column, " `\r\n\t"),
                explode(',', $match[1][0])
            );

            $position = $match[0][1] + strlen($match[0][0]);
            [$tuples, $position] = $this->parseValueTuples($sql, $position);

            foreach ($tuples as $tuple) {
                if (count($tuple) === count($columns)) {
                    $rows[] = array_combine($columns, $tuple);
                }
            }

            $offset = $position;
        }

        return $rows;
    }

    /**
     * Parse `(v, v, ...), (v, v, ...);` tuples starting at $position, honoring
     * quoted strings and escape sequences.
     *
     * @return array{0: array<array>, 1: int} [tuples, position after the statement]
     */
    private function parseValueTuples(string $sql, int $position): array
    {
        $tuples = [];
        $length = strlen($sql);

        while ($position < $length) {
            while ($position < $length && (ctype_space($sql[$position]) || $sql[$position] === ',')) {
                $position++;
            }
            if ($position >= $length || $sql[$position] !== '(') {
                if ($position < $length && $sql[$position] === ';') {
                    $position++;
                }
                break;
            }

            $position++; // consume '('
            $tuple = [];
            $buffer = '';
            $isQuoted = false;
            $inString = false;

            while ($position < $length) {
                $char = $sql[$position];

                if ($inString) {
                    if ($char === '\\' && $position + 1 < $length) {
                        $buffer .= $this->unescapeChar($sql[$position + 1]);
                        $position += 2;
                        continue;
                    }
                    if ($char === "'") {
                        if ($position + 1 < $length && $sql[$position + 1] === "'") {
                            $buffer .= "'";
                            $position += 2;
                            continue;
                        }
                        $inString = false;
                        $position++;
                        continue;
                    }
                    $buffer .= $char;
                    $position++;
                    continue;
                }

                if ($char === "'") {
                    $inString = true;
                    $isQuoted = true;
                    $position++;
                    continue;
                }

                if ($char === ',' || $char === ')') {
                    $tuple[] = $this->castSqlValue(trim($buffer), $isQuoted);
                    $buffer = '';
                    $isQuoted = false;
                    $position++;
                    if ($char === ')') {
                        break;
                    }
                    continue;
                }

                $buffer .= $char;
                $position++;
            }

            $tuples[] = $tuple;
        }

        return [$tuples, $position];
    }

    private function castSqlValue(string $raw, bool $isQuoted)
    {
        if ($isQuoted) {
            return $raw;
        }
        if (strcasecmp($raw, 'NULL') === 0 || $raw === '') {
            return null;
        }

        return $raw;
    }

    private function unescapeChar(string $char): string
    {
        return match ($char) {
            'n'     => "\n",
            'r'     => "\r",
            't'     => "\t",
            '0'     => "\0",
            'Z'     => "\x1a",
            default => $char, // covers \' \" \\ and any literal
        };
    }
}

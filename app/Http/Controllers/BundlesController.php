<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BundlesController extends Controller
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly AuditServiceInterface $audit,
    ) {}

    // -------------------------------------------------------------------------
    // Listing
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $bundles = Bundle::query()
            ->with('items.product')
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json($bundles->where('is_active', true)->values()->map(fn (Bundle $b) => $this->formatBundle($b)));
        }

        return view('bundles.index', ['bundles' => $bundles]);
    }

    // -------------------------------------------------------------------------
    // Create form
    // -------------------------------------------------------------------------

    public function create(): View
    {
        return view('bundles.create');
    }

    // -------------------------------------------------------------------------
    // POS search
    // -------------------------------------------------------------------------

    /**
     * GET /bundles/search?q=shower
     */
    public function search(Request $request): JsonResponse
    {
        $q     = trim((string) $request->string('q'));
        $limit = min($request->integer('limit', 20), 50);

        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $bundles = Bundle::query()
            ->with('items.product.inventoryItem')
            ->where('is_active', true)
            ->where(function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return response()->json($bundles->map(fn (Bundle $b) => $this->formatBundle($b)));
    }

    // -------------------------------------------------------------------------
    // Single bundle detail
    // -------------------------------------------------------------------------

    public function show(Bundle $bundle): JsonResponse
    {
        $bundle->load('items.product.inventoryItem');

        return response()->json($this->formatBundle($bundle));
    }

    // -------------------------------------------------------------------------
    // Store (admin/manager)
    // -------------------------------------------------------------------------

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name'                      => ['required', 'string', 'max:255'],
            'code'                      => ['required', 'string', 'max:64', 'unique:bundles,code'],
            'bundle_price'              => ['required', 'numeric', 'min:0'],
            'components'                => ['required', 'array', 'min:1'],
            'components.*.product_id'   => ['required', 'integer', 'exists:products,id'],
            'components.*.quantity'     => ['required', 'numeric', 'min:0.001'],
            'components.*.unit'         => ['required', 'string', 'max:20'],
        ]);

        $bundle = DB::transaction(function () use ($data, $request): Bundle {
            /** @var Bundle $bundle */
            $bundle = Bundle::query()->create([
                'code'         => $data['code'],
                'name'         => $data['name'],
                'bundle_price' => $data['bundle_price'],
                'is_active'    => true,
            ]);

            foreach ($data['components'] as $component) {
                BundleItem::query()->create([
                    'bundle_id'  => $bundle->id,
                    'product_id' => $component['product_id'],
                    'quantity'   => $component['quantity'],
                    'unit'       => $component['unit'],
                ]);
            }

            $this->audit->log('bundle.created', Bundle::class, $bundle->id, [
                'name'         => $bundle->name,
                'code'         => $bundle->code,
                'bundle_price' => $bundle->bundle_price,
                'components'   => count($data['components']),
            ], $request->user()?->id);

            return $bundle;
        });

        if ($request->expectsJson()) {
            return response()->json($this->formatBundle($bundle->load('items.product.inventoryItem')), 201);
        }

        return redirect()->route('bundles.index')->with('success', "Bundle \"{$bundle->name}\" created.");
    }

    // -------------------------------------------------------------------------
    // Update (admin/manager)
    // -------------------------------------------------------------------------

    public function update(Request $request, Bundle $bundle): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name'         => ['sometimes', 'string', 'max:255'],
            'bundle_price' => ['sometimes', 'numeric', 'min:0'],
            'is_active'    => ['sometimes', 'boolean'],
        ]);

        $bundle->update($data);

        $this->audit->log('bundle.updated', Bundle::class, $bundle->id, $data, $request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json($this->formatBundle($bundle->load('items.product.inventoryItem')));
        }

        return redirect()->route('bundles.index')->with('success', "Bundle \"{$bundle->name}\" updated.");
    }

    // -------------------------------------------------------------------------
    // Destroy / deactivate (admin only)
    // -------------------------------------------------------------------------

    public function destroy(Request $request, Bundle $bundle): RedirectResponse|JsonResponse
    {
        $bundle->update(['is_active' => false]);

        $this->audit->log('bundle.deactivated', Bundle::class, $bundle->id, ['name' => $bundle->name], $request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bundle deactivated.']);
        }

        return redirect()->route('bundles.index')->with('success', "Bundle \"{$bundle->name}\" deactivated.");
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Format a bundle into the shape the POS cart component expects.
     *
     * @return array<string, mixed>
     */
    private function formatBundle(Bundle $bundle): array
    {
        $availableSets = $this->inventory->availableBundleQuantity($bundle->id);

        /** @var \Illuminate\Database\Eloquent\Collection<int, BundleItem> $items */
        $items      = $bundle->items;
        $components = $items->map(function (BundleItem $item): array {
            /** @var \App\Models\Product $product */
            $product = $item->product;
            $stock   = $this->inventory->getStock($product->id);

            return [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'sku'          => $product->sku,
                'quantity'     => (float) $item->quantity,
                'unit'         => $item->unit,
                'stock'        => $stock,
                'sufficient'   => $stock >= (float) $item->quantity,
            ];
        })->values()->all();

        return [
            'id'             => $bundle->id,
            'code'           => $bundle->code,
            'name'           => $bundle->name,
            'bundle_price'   => (float) $bundle->bundle_price,
            'is_active'      => $bundle->is_active,
            'available_sets' => $availableSets,
            'out_of_stock'   => $availableSets <= 0,
            'components'     => $components,
        ];
    }
}

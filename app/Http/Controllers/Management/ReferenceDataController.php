<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\ReferenceDataUpsertRequest;
use App\Models\CampaignPlatform;
use App\Models\NumberingSequence;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceDataController extends Controller
{
    /**
     * @var array<string, array{label: string, model: class-string<Model>, search: array<int, string>, status: bool, defaults: array<string, mixed>}>
     */
    private const DEFINITIONS = [
        'numbering-sequences' => [
            'label' => 'Numbering Sequences',
            'model' => NumberingSequence::class,
            'search' => ['entity_type', 'prefix'],
            'status' => false,
            'defaults' => ['entity_type' => '', 'prefix' => '', 'next_number' => 1, 'padding' => 6],
        ],
        'payment-methods' => [
            'label' => 'Payment Methods',
            'model' => PaymentMethod::class,
            'search' => ['code', 'name', 'method_type'],
            'status' => true,
            'defaults' => ['code' => '', 'name' => '', 'method_type' => 'other', 'is_active' => true],
        ],
        'campaign-platforms' => [
            'label' => 'Campaign Platforms',
            'model' => CampaignPlatform::class,
            'search' => ['code', 'name'],
            'status' => true,
            'defaults' => ['code' => '', 'name' => '', 'is_active' => true],
        ],
    ];

    public function index(Request $request): Response
    {
        $resource = $request->string('resource')->toString();
        $resource = array_key_exists($resource, self::DEFINITIONS) ? $resource : 'numbering-sequences';

        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $definition = self::DEFINITIONS[$resource];
        $modelClass = $definition['model'];

        $query = $modelClass::query();

        if ($search !== '') {
            $query->where(function ($innerQuery) use ($definition, $search): void {
                foreach ($definition['search'] as $index => $column) {
                    if ($index === 0) {
                        $innerQuery->where($column, 'like', "%{$search}%");
                    } else {
                        $innerQuery->orWhere($column, 'like', "%{$search}%");
                    }
                }
            });
        }

        if ($definition['status'] === true) {
            if ($status === 'active') {
                $query->where('is_active', true);
            }

            if ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Model $model): array => $model->toArray());

        return Inertia::render('management/ReferenceData/Index', [
            'resource' => $resource,
            'resources' => collect(self::DEFINITIONS)->map(fn (array $def, string $key): array => [
                'key' => $key,
                'label' => $def['label'],
                'supports_status' => $def['status'],
                'defaults' => $def['defaults'],
            ])->values(),
            'records' => $records,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(ReferenceDataUpsertRequest $request, string $resource): RedirectResponse
    {
        $modelClass = $this->resolveModelClass($resource);
        $modelClass::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Record created.')]);

        return to_route('reference-data.index', ['resource' => $resource]);
    }

    public function update(ReferenceDataUpsertRequest $request, string $resource, int $record): RedirectResponse
    {
        $model = $this->resolveRecord($resource, $record);
        $model->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Record updated.')]);

        return to_route('reference-data.index', ['resource' => $resource]);
    }

    public function destroy(string $resource, int $record): RedirectResponse
    {
        $model = $this->resolveRecord($resource, $record);
        $model->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Record deleted.')]);

        return to_route('reference-data.index', ['resource' => $resource]);
    }

    /**
     * @return class-string<Model>
     */
    private function resolveModelClass(string $resource): string
    {
        if (! array_key_exists($resource, self::DEFINITIONS)) {
            throw new ModelNotFoundException;
        }

        return self::DEFINITIONS[$resource]['model'];
    }

    private function resolveRecord(string $resource, int $record): Model
    {
        $modelClass = $this->resolveModelClass($resource);

        return $modelClass::query()->findOrFail($record);
    }
}

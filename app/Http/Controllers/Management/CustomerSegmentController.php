<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\CustomerSegmentUpsertRequest;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\MarketingMessage;
use App\Services\CustomerSegmentService;
use App\Services\MarketingConsentService;
use App\Services\MarketingMessageService;
use App\Support\MarketingPayload;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Customer segments (MKT-005): rules in the shared form modal; live members and the messages sent to the segment
 * on the show page.
 */
class CustomerSegmentController extends Controller
{
    public function __construct(
        private readonly CustomerSegmentService $segments,
        private readonly MarketingMessageService $messages,
        private readonly MarketingConsentService $consents,
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $segments = CustomerSegment::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($innerQuery) => $innerQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (CustomerSegment $segment): array => [
                ...MarketingPayload::segment($segment, $this->segments),
                'member_count' => $this->segments->members($segment)->count(),
            ]);

        return Inertia::render('management/Marketing/Segments/Index', [
            'segments' => $segments,
            'filters' => ['search' => $search],
            'permissions' => MarketingPayload::permissions($request),
        ]);
    }

    public function show(Request $request, CustomerSegment $customerSegment): Response
    {
        $members = $this->segments->members($customerSegment)
            ->orderBy('name')
            ->paginate(Pagination::perPage($request, 25), pageName: 'members_page')
            ->withQueryString()
            ->through(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'country' => $customer->country,
                'type' => $customer->type,
                'has_account' => $customer->user_id !== null,
                'allows_marketing' => $this->consents->hasConsent($customer),
            ]);

        return Inertia::render('management/Marketing/Segments/Show', [
            'segment' => [
                ...MarketingPayload::segment($customerSegment, $this->segments),
                'member_count' => $members->total(),
                'reachable_count' => $this->messages->audienceSize($customerSegment),
                'messages' => $customerSegment->messages()
                    ->with(['campaign:id,name', 'sender:id,name'])
                    ->latest('id')
                    ->limit(20)
                    ->get()
                    ->map(fn (MarketingMessage $message): array => MarketingPayload::message($message))
                    ->values(),
            ],
            'members' => $members,
            'permissions' => MarketingPayload::permissions($request),
            ...MarketingPayload::messageFormProps($this->messages),
        ]);
    }

    public function store(CustomerSegmentUpsertRequest $request): RedirectResponse
    {
        $segment = CustomerSegment::query()->create([
            ...$request->safe()->only(['name', 'description']),
            'rules' => $this->segments->normalise((array) $request->validated('rules')),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment created.')]);

        return to_route('customer-segments.show', $segment);
    }

    public function update(CustomerSegmentUpsertRequest $request, CustomerSegment $customerSegment): RedirectResponse
    {
        $customerSegment->update([
            ...$request->safe()->only(['name', 'description']),
            'rules' => $this->segments->normalise((array) $request->validated('rules')),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment updated.')]);

        return back();
    }

    /**
     * Messages already sent to the segment are kept, with its name as their audience.
     */
    public function destroy(CustomerSegment $customerSegment): RedirectResponse
    {
        $customerSegment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment deleted.')]);

        return to_route('customer-segments.index');
    }
}

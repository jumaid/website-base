<?php

namespace App\Http\Controllers\Management;

use App\Enums\CampaignStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\CampaignMetricUpsertRequest;
use App\Http\Requests\Management\MarketingCampaignUpsertRequest;
use App\Models\CampaignMetric;
use App\Models\MarketingCampaign;
use App\Models\MarketingMessage;
use App\Services\MarketingCampaignService;
use App\Services\MarketingMessageService;
use App\Support\DateValueFormatter;
use App\Support\MarketingPayload;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Marketing campaigns (MKT-001 → MKT-004): core fields in the shared form modal; manual results and messages on
 * the show page.
 */
class MarketingCampaignController extends Controller
{
    public function __construct(
        private readonly MarketingCampaignService $campaigns,
        private readonly MarketingMessageService $messages,
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $platform = $request->integer('platform') ?: null;

        $campaigns = MarketingCampaign::query()
            ->with('platforms:id,name')
            ->when($search !== '', fn ($query) => $query->where(fn ($innerQuery) => $innerQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")))
            ->when(CampaignStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->when($platform !== null, fn ($query) => $query->whereHas('platforms', fn ($platforms) => $platforms->whereKey($platform)))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (MarketingCampaign $campaign): array => MarketingPayload::campaign($campaign));

        return Inertia::render('management/Marketing/Campaigns/Index', [
            'campaigns' => $campaigns,
            'filters' => ['search' => $search, 'status' => $status, 'platform' => $platform === null ? '' : (string) $platform],
            'permissions' => MarketingPayload::permissions($request),
            ...MarketingPayload::campaignFormProps(),
        ]);
    }

    public function show(Request $request, MarketingCampaign $marketingCampaign): Response
    {
        $campaign = $marketingCampaign->load([
            'platforms:id,name',
            'creator:id,name',
            'metrics' => fn ($query) => $query->with(['platform:id,name', 'recorder:id,name'])->orderByDesc('recorded_on')->orderByDesc('id'),
            'messages' => fn ($query) => $query->with(['segment:id,name', 'sender:id,name'])->latest('id')->limit(20),
        ]);

        return Inertia::render('management/Marketing/Campaigns/Show', [
            'campaign' => [
                ...MarketingPayload::campaign($campaign),
                'creator_name' => $campaign->creator?->name,
                'metrics' => $campaign->metrics->map(fn (CampaignMetric $metric): array => [
                    'id' => $metric->id,
                    'campaign_platform_id' => $metric->campaign_platform_id,
                    'platform_name' => $metric->platform?->name,
                    'recorded_on' => DateValueFormatter::toDateString($metric->recorded_on),
                    'impressions' => $metric->impressions,
                    'reach' => $metric->reach,
                    'clicks' => $metric->clicks,
                    'engagements' => $metric->engagements,
                    'orders' => $metric->orders,
                    'revenue' => $metric->revenue,
                    'notes' => $metric->notes,
                    'recorded_by_name' => $metric->recorder?->name,
                ])->values(),
                'messages' => $campaign->messages->map(fn (MarketingMessage $message): array => MarketingPayload::message($message))->values(),
            ],
            'performance' => $this->campaigns->performance($campaign),
            'permissions' => MarketingPayload::permissions($request),
            ...MarketingPayload::campaignFormProps(),
            ...MarketingPayload::messageFormProps($this->messages),
        ]);
    }

    public function store(MarketingCampaignUpsertRequest $request): RedirectResponse
    {
        $campaign = $this->campaigns->create($request->validated(), $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign created.')]);

        return to_route('marketing-campaigns.show', $campaign);
    }

    public function update(MarketingCampaignUpsertRequest $request, MarketingCampaign $marketingCampaign): RedirectResponse
    {
        $this->campaigns->update($marketingCampaign, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign updated.')]);

        return back();
    }

    /**
     * Deleting a campaign keeps the messages it sent.
     */
    public function destroy(MarketingCampaign $marketingCampaign): RedirectResponse
    {
        $marketingCampaign->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign deleted.')]);

        return to_route('marketing-campaigns.index');
    }

    public function storeMetric(CampaignMetricUpsertRequest $request, MarketingCampaign $marketingCampaign): RedirectResponse
    {
        $marketingCampaign->metrics()->create([
            ...$request->validated(),
            'recorded_by' => $request->user()?->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Results recorded.')]);

        return back();
    }

    public function updateMetric(CampaignMetricUpsertRequest $request, MarketingCampaign $marketingCampaign, CampaignMetric $campaignMetric): RedirectResponse
    {
        abort_unless($campaignMetric->marketing_campaign_id === $marketingCampaign->id, 404);

        $campaignMetric->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Results updated.')]);

        return back();
    }

    public function destroyMetric(MarketingCampaign $marketingCampaign, CampaignMetric $campaignMetric): RedirectResponse
    {
        abort_unless($campaignMetric->marketing_campaign_id === $marketingCampaign->id, 404);

        $campaignMetric->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Results deleted.')]);

        return back();
    }
}

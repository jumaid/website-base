<?php

namespace App\Http\Controllers\Management;

use App\Enums\MarketingMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Management\MarketingMessageStoreRequest;
use App\Models\MarketingMessage;
use App\Models\MarketingMessageRecipient;
use App\Services\MarketingMessageService;
use App\Support\MarketingPayload;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Promotional messages (MKT-008): the send log, each message's recipients, and sending a new one. Sent messages are
 * a record of what customers received, so they are read-only.
 */
class MarketingMessageController extends Controller
{
    public function __construct(private readonly MarketingMessageService $messages) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $messages = MarketingMessage::query()
            ->with(['campaign:id,name', 'segment:id,name', 'sender:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($innerQuery) => $innerQuery
                ->where('subject', 'like', "%{$search}%")
                ->orWhere('audience_label', 'like', "%{$search}%")))
            ->when(MarketingMessageStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString()
            ->through(fn (MarketingMessage $message): array => MarketingPayload::message($message));

        return Inertia::render('management/Marketing/Messages/Index', [
            'messages' => $messages,
            'filters' => ['search' => $search, 'status' => $status],
            'permissions' => MarketingPayload::permissions($request),
            ...MarketingPayload::messageFormProps($this->messages),
        ]);
    }

    public function show(Request $request, MarketingMessage $marketingMessage): Response
    {
        $marketingMessage->load(['campaign:id,name', 'segment:id,name', 'sender:id,name']);

        $recipients = $marketingMessage->recipients()
            ->with('customer:id,name')
            ->orderBy('id')
            ->paginate(Pagination::perPage($request, 25))
            ->withQueryString()
            ->through(fn (MarketingMessageRecipient $recipient): array => [
                'id' => $recipient->id,
                'customer' => $recipient->customer === null ? null : ['id' => $recipient->customer->id, 'name' => $recipient->customer->name],
                'email' => $recipient->email,
                'emailed' => $recipient->emailed,
                'pushed' => $recipient->pushed,
            ]);

        return Inertia::render('management/Marketing/Messages/Show', [
            'message' => MarketingPayload::message($marketingMessage),
            'recipients' => $recipients,
        ]);
    }

    public function store(MarketingMessageStoreRequest $request): RedirectResponse
    {
        /** @var array{marketing_campaign_id?: int|null, customer_segment_id?: int|null, subject: string, body: string, link_url?: string|null, channels: list<string>} $data */
        $data = $request->validated();

        $message = $this->messages->queue($data, $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Message queued for sending.')]);

        return to_route('marketing-messages.show', $message);
    }
}

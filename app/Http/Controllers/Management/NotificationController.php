<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Support\DateValueFormatter;
use App\Support\NotificationTypeRegistry;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The in-app notification centre (NTF-001): the signed-in user's own notifications, never anyone else's.
 */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() === 'unread' ? 'unread' : 'all';
        $type = $request->string('type')->toString();

        $notifications = $request->user()->notifications()
            ->when($status === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when(array_key_exists($type, NotificationTypeRegistry::all()), fn ($query) => $query->where('type', $type))
            ->paginate(Pagination::perPage($request, 20))
            ->withQueryString()
            ->through(fn (DatabaseNotification $notification): array => self::present($notification));

        return Inertia::render('management/Notifications/Index', [
            'notifications' => $notifications,
            'filters' => ['status' => $status, 'type' => $type],
            'types' => collect(NotificationTypeRegistry::keysFor(NotificationTypeRegistry::AUDIENCE_STAFF))
                ->map(fn (string $key): array => ['value' => $key, 'label' => NotificationTypeRegistry::definition($key)['name']])
                ->values(),
        ]);
    }

    /** Mark the notification read and go to the record it is about. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $model = $request->user()->notifications()->findOrFail($notification);
        $model->markAsRead();

        $url = (string) data_get($model->data, 'url', '');
        $isInternal = $url !== '' && parse_url($url, PHP_URL_HOST) === $request->getHost();

        return redirect()->to($isInternal ? $url : route('notifications.index'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('All notifications marked as read.')]);

        return back();
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification deleted.')]);

        return back();
    }

    /**
     * @return array{id: string, type: string, type_name: string, title: string, body: string, url: string|null, read_at: string|null, created_at: string|null}
     */
    public static function present(DatabaseNotification $notification): array
    {
        return [
            'id' => (string) $notification->id,
            'type' => (string) $notification->type,
            'type_name' => NotificationTypeRegistry::all()[$notification->type]['name'] ?? 'Notification',
            'title' => (string) data_get($notification->data, 'title', ''),
            'body' => (string) data_get($notification->data, 'body', ''),
            'url' => data_get($notification->data, 'url'),
            'read_at' => DateValueFormatter::toIso8601String($notification->read_at),
            'created_at' => DateValueFormatter::toIso8601String($notification->created_at),
        ];
    }
}

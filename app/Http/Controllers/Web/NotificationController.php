<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\NotificationFeedService;
use App\Services\UserNotificationWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationFeedService $feed): View
    {
        $validated = $request->validate(['filter' => ['nullable', 'in:all,warning,information,activity']]);
        $filter = $validated['filter'] ?? 'all';
        $user = $request->user();
        $storageAvailable = Schema::hasTable('notifications');
        $stored = $storageAvailable
            ? $user->notifications()->withValidSosReference()->latest('created_at')->limit(100)->get()
            : collect();
        $built = $feed->build($user, $stored);
        $items = array_values(array_filter($built['items'], static fn (array $item): bool => $filter === 'all' || $item['category'] === $filter));
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $paginator = new LengthAwarePaginator(
            array_slice($items, ($page - 1) * $perPage, $perPage),
            count($items),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('notifications.index', [
            'notifications' => $paginator,
            'filters' => NotificationFeedService::FILTERS,
            'activeFilter' => $filter,
            'unreadCount' => $storageAvailable
                ? $user->notifications()->withValidSosReference()->whereNull('read_at')->count()
                : 0,
            'storageAvailable' => $storageAvailable,
            'feedStates' => $built['feed_states'],
        ]);
    }

    public function recent(Request $request, NotificationFeedService $feed): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'notifications' => $feed->recentFor($user),
            'unread_count' => Schema::hasTable('notifications')
                ? $user->notifications()->withValidSosReference()->whereNull('read_at')->count()
                : 0,
        ]);
    }

    public function sendTest(Request $request, NotificationFeedService $feed, UserNotificationWriter $writer): JsonResponse
    {
        abort_unless(Schema::hasTable('notifications'), 503, 'Penyimpanan notifikasi belum tersedia.');

        $user = $request->user();
        $writer->create(
            $user,
            'information',
            'Notifikasi uji',
            'Notifikasi uji coba dibuat. Popup muncul di bawah lonceng.',
        );

        $notification = $user->notifications()->latest('created_at')->firstOrFail();

        return response()->json([
            'notification' => $feed->recentPayloadForNotification($user, $notification),
        ], 201);
    }

    public function markRead(Request $request, int $notification): RedirectResponse
    {
        abort_unless(Schema::hasTable('notifications'), 503, 'Penyimpanan notifikasi belum tersedia.');
        $record = $request->user()->notifications()
            ->withValidSosReference()
            ->findOrFail($notification);
        if ($record->read_at === null) {
            $record->forceFill(['read_at' => now()])->save();
        }

        return $this->returnToFilter($request);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('notifications'), 503, 'Penyimpanan notifikasi belum tersedia.');
        $request->user()->notifications()
            ->withValidSosReference()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->returnToFilter($request);
    }

    private function returnToFilter(Request $request): RedirectResponse
    {
        $filter = $request->validate(['filter' => ['nullable', 'in:all,warning,information,activity']])['filter'] ?? 'all';

        return redirect()->route('notifications.index', ['filter' => $filter]);
    }
}

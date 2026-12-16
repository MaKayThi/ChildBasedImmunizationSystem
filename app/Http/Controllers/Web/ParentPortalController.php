<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParentPortalRequest;
use App\Models\Child;
use App\Models\Notification;
use App\Services\ParentPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ParentPortalController extends Controller
{
    public function __construct(private ParentPortalService $parentPortalService)
    {
        parent::__construct($parentPortalService);
    }

    public function dashboard(ParentPortalRequest $request): RedirectResponse
    {
        return redirect()->route('home');
    }

    public function children(ParentPortalRequest $request): View
    {
        return view(
            'parent-portal.children',
            $this->parentPortalService->childrenForParent((int) $request->user()->getKey())
        );
    }

    public function showChild(ParentPortalRequest $request, Child $child): View
    {
        $this->authorize('parent-portal.view-child', $child);
        $child = $this->parentPortalService->findChildForParent(
            (int) $request->user()->getKey(),
            (int) $child->getKey()
        );
        abort_unless($child, 404);

        return view('parent-portal.child', [
            'child' => $child,
            'notificationCount' => $this->parentPortalService->notificationCount(
                (int) $request->user()->getKey()
            ),
        ]);
    }

    public function schedules(ParentPortalRequest $request): View
    {
        $parentId = (int) $request->user()->getKey();

        return view('parent-portal.schedules', [
            'schedules' => $this->parentPortalService->schedulesForParent($parentId),
            'notificationCount' => $this->parentPortalService->notificationCount($parentId),
        ]);
    }

    public function vaccinationSessions(ParentPortalRequest $request): View
    {
        $parentId = (int) $request->user()->getKey();
        $data = $this->parentPortalService->vaccinationSessionsForParent($parentId);

        return view('parent-portal.vaccination-sessions', [
            ...$data,
            'notificationCount' => $this->parentPortalService->notificationCount($parentId),
        ]);
    }

    public function history(ParentPortalRequest $request): View
    {
        $parentId = (int) $request->user()->getKey();

        return view('parent-portal.history', [
            'records' => $this->parentPortalService->historyForParent($parentId),
            'notificationCount' => $this->parentPortalService->notificationCount($parentId),
        ]);
    }

    public function notifications(ParentPortalRequest $request): View
    {
        $parentId = (int) $request->user()->getKey();
        $notifications = $this->parentPortalService->notificationsForParent(
            $parentId
        );

        return view('parent-portal.notifications', [
            'notifications' => $notifications,
            'notificationCount' => $this->parentPortalService->notificationCount($parentId),
        ]);
    }

    public function markNotificationAsRead(
        ParentPortalRequest $request,
        Notification $notification
    ): RedirectResponse {
        abort_unless(
            $this->parentPortalService->markNotificationAsRead(
                (int) $request->user()->getKey(),
                (int) $notification->getKey()
            ),
            404
        );

        return redirect()
            ->route('parent.notifications.index')
            ->with('success', 'Notification marked as read.');
    }
}

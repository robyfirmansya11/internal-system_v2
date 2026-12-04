<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Notifications\SubmissionInboxNotification;
class PortalNotificationController extends Controller
{
    public function index(Request $request) {
        $user=$request->user();
        $notifications=$user->notifications()->where('type',SubmissionInboxNotification::class)->latest()->paginate(20);
        return view('portal.notifications',compact('user','notifications'));
    }
    public function read(Request $request,string $id) {
        $notification=$request->user()->notifications()->where('type',SubmissionInboxNotification::class)->findOrFail($id);
        $notification->markAsRead();
        $url=$notification->data['url'] ?? route('portal.dashboard');
        abort_unless($url === route('portal.dashboard') || str_starts_with($url, rtrim(route('portal.dashboard'),'/').'/'),400);
        return redirect($url);
    }
    public function readAll(Request $request) {
        $request->user()->unreadNotifications()->where('type',SubmissionInboxNotification::class)->update(['read_at'=>now()]);
        return back();
    }
}

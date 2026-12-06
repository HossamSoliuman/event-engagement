<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrackPageView;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class EventPageController extends Controller
{
    public function index(string $slug)
    {
        $event = Event::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $sessionToken = request()->cookie("eb_session_{$event->id}");
        $guestSession = $sessionToken
            ? EventSession::where('session_token', $sessionToken)->where('event_id', $event->id)->first()
            : null;
        $privacyUrl = SiteSetting::privacyPolicyUrl();
        $visitorId = request()->cookie(TrackPageView::COOKIE);
        $surveyAnswered = $event->module_survey && $visitorId
            && $event->surveyResponses()->where('visitor_id', $visitorId)->exists();

        $myCartoons = $event->module_cartoon ? CartoonController::mine($event, $visitorId) : [];
        $cartoonsLeft = $event->module_cartoon ? CartoonController::cartoonsLeft($event, $visitorId) : 0;
        $cartoonLimit = $event->module_cartoon ? CartoonController::limitReason($event, $visitorId) : null;

        return view('guest.event', compact('event', 'guestSession', 'privacyUrl', 'surveyAnswered', 'myCartoons', 'cartoonsLeft', 'cartoonLimit'));
    }

    public function startSession(Request $request, string $slug)
    {
        $event = Event::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'guest_name' => 'required|string|max:100',
            'guest_phone' => 'nullable|string|max:30',
        ]);
        $session = EventSession::startSession($event, $data);

        return response()
            ->json(['token' => $session->session_token, 'success' => true])
            ->cookie("eb_session_{$event->id}", $session->session_token, 60 * 24 * 7);
    }
}

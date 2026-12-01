<?php

namespace App\Http\Controllers;

use App\ContactAudience;
use App\ContactStatus;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * Show the public contact page for technical support and restaurants.
     */
    public function create(Request $request): View
    {
        $selectedAudience = ContactAudience::tryFrom((string) $request->query('tema', ''))
            ?? ContactAudience::TechnicalSupport;

        return view('contact.public', [
            'audiences' => ContactAudience::options(),
            'selectedAudience' => $selectedAudience->value,
            'supportEmail' => config('services.support.email'),
            'restaurantsEmail' => config('services.support.restaurants_email'),
            'supportWhatsapp' => config('services.support.whatsapp'),
        ]);
    }

    /**
     * Store a public contact request.
     */
    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $ticket = $this->createTicket($request);

        return back()
            ->with('status', "Tu solicitud quedó registrada con el código {$ticket->ticket_number}. Te responderemos pronto.");
    }

    /**
     * Show the authenticated business support center.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $business = $user->business;

        $messages = ContactMessage::query()
            ->latest('id')
            ->paginate(10);

        return view('contact.panel', [
            'user' => $user,
            'business' => $business,
            'messages' => $messages,
            'audiences' => ContactAudience::options(),
            'supportEmail' => config('services.support.email'),
            'restaurantsEmail' => config('services.support.restaurants_email'),
            'supportWhatsapp' => config('services.support.whatsapp'),
        ]);
    }

    /**
     * Store a support or restaurant request from the authenticated panel.
     */
    public function storeFromPanel(StoreContactMessageRequest $request): RedirectResponse
    {
        $ticket = $this->createTicket($request);

        return redirect()
            ->route('support.index')
            ->with('status', "Solicitud {$ticket->ticket_number} enviada correctamente.");
    }

    private function createTicket(StoreContactMessageRequest $request): ContactMessage
    {
        $data = $request->validated();
        $user = $request->user();

        return ContactMessage::create([
            'business_id' => $user?->business_id,
            'user_id' => $user?->id,
            'ticket_number' => 'SOP-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'audience' => $data['audience'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'restaurant_name' => $data['restaurant_name'] ?? $user?->business?->name,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => ContactStatus::Open,
        ]);
    }
}

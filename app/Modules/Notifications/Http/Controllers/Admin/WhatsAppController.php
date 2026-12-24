<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Notifications\Contracts\WhatsAppLink;
use Florex\Notifications\Exceptions\WhatsAppFailedException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * The WhatsApp card in Settings > WhatsApp: the connection's state and QR code,
 * polled by public/admin/js/whatsapp-link.js, and disconnecting the number.
 */
final class WhatsAppController extends Controller
{
    public function status(WhatsAppLink $whatsapp): JsonResponse
    {
        // The QR signs a phone in to FLOREX's number: it must not be cached.
        return response()->json($whatsapp->status()->toArray())->header('Cache-Control', 'no-store');
    }

    public function disconnect(WhatsAppLink $whatsapp): RedirectResponse
    {
        try {
            $whatsapp->disconnect();
        } catch (WhatsAppFailedException $e) {
            return back()->withErrors(['whatsapp' => $e->getMessage()]);
        }

        return back()->with('status', 'WhatsApp is disconnected. Scan the new QR code to connect a number.');
    }
}

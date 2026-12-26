<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Actions\WebhookManager;
use App\Api\Domain\WebhookSigner;
use App\Api\Models\WebhookEndpoint;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

final class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookManager $webhookManager,
    ) {}

    public function index(Request $request): Response
    {
        $endpoints = WebhookEndpoint::all()->map(function ($endpoint) {
            return [
                'id' => $endpoint->id,
                'url' => $endpoint->url,
                'events' => $endpoint->events_json,
                'is_active' => $endpoint->is_active,
                'consecutive_failures' => $endpoint->consecutive_failures,
                'created_at' => $endpoint->created_at,
            ];
        });

        return response()->json(['data' => $endpoints]);
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array'],
            'events.*' => ['string'],
            'secret' => ['required', 'string', 'min:16'],
        ]);

        $endpoint = $this->webhookManager->register(
            url: $validated['url'],
            events: $validated['events'],
            secret: $validated['secret'],
        );

        return response()->json([
            'data' => [
                'id' => $endpoint->id,
                'url' => $endpoint->url,
                'events' => $endpoint->events_json,
            ],
        ], 201);
    }

    public function destroy(Request $request, WebhookEndpoint $webhook): Response
    {
        $webhook->delete();

        return response()->json(['message' => 'Webhook endpoint deleted.']);
    }

    /**
     * Test delivery: sign a payload and return it (for client-side verification).
     */
    public function test(Request $request, WebhookEndpoint $webhook): Response
    {
        $secret = Crypt::decryptString($webhook->secret_encrypted);
        $payload = json_encode([
            'event' => 'webhook.test',
            'data' => ['message' => 'test delivery'],
            'timestamp' => now()->timestamp,
        ], JSON_THROW_ON_ERROR);

        $timestamp = now()->timestamp;
        $signature = WebhookSigner::sign($payload, $secret, $timestamp);

        return response()->json([
            'payload' => $payload,
            'signature' => $signature,
            'timestamp' => $timestamp,
            'headers' => [
                'X-Webhook-Signature' => "t={$timestamp},v1={$signature}",
            ],
        ]);
    }
}

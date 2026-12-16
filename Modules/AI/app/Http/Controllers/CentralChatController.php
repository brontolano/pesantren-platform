<?php

namespace Modules\AI\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use LogicException;
use App\Services\CentralChatHandoffService;
use App\Support\CentralChatPublicAccess;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Services\CentralChatService;

class CentralChatController extends Controller
{
    public function session(Request $request, CentralChatService $service): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'session_token' => ['sometimes', 'nullable', 'string', 'min:32', 'max:128'],
            'consent' => ['sometimes', 'boolean'],
        ]);
        $sessionToken = array_key_exists('session_token', $data)
            ? $data['session_token']
            : $this->token($request);
        try {
            $resolved = $service->resolve(
                $sessionToken,
                CentralChatPublicAccess::eligibleUser($request),
                (bool) ($data['consent'] ?? false),
            );
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }
        $conversation = $resolved['conversation'];
        $unreadCount = $service->unreadCount($conversation);

        return response()->json([
            'session_token' => $resolved['sessionToken'],
            'status' => $conversation->status,
            'consented' => $conversation->consented_at !== null,
            'unread_count' => $unreadCount,
            'messages' => $service->messagesForGuest($conversation),
        ]);
    }

    public function status(Request $request, CentralChatService $service): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'session_token' => ['required', 'string', 'min:32', 'max:128'],
            'include_messages' => ['sometimes', 'boolean'],
        ]);
        $conversation = $this->conversation($service, $data['session_token'], $request);
        $unreadCount = $service->unreadCount($conversation);
        $includeMessages = (bool) ($data['include_messages'] ?? false);

        $payload = [
            'status' => $conversation->status,
            'unread_count' => $unreadCount,
        ];

        if ($includeMessages) {
            $payload['messages'] = $service->messagesForGuest($conversation);
            $payload['unread_count'] = 0;
        }

        return response()->json($payload);
    }

    public function issueHandoff(Request $request, CentralChatService $service, CentralChatHandoffService $handoffs): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'session_token' => ['required', 'string', 'min:32', 'max:128'],
            'destination_url' => ['required', 'url', 'max:2048'],
        ]);

        abort_unless(CentralChatPublicAccess::isAllowedDemoDestination($data['destination_url']), 422);

        $destination = parse_url($data['destination_url']);
        $conversation = $this->conversation($service, $data['session_token'], $request);
        $handoffToken = $handoffs->issue(
            $conversation,
            $data['session_token'],
            $request->getHost(),
            strtolower((string) $destination['host']),
        );

        return response()->json([
            'handoff_token' => $handoffToken,
            'expires_in' => max(1, (int) config('demo.chat_handoff_ttl_minutes', 5)) * 60,
        ]);
    }

    public function acceptHandoff(Request $request, CentralChatService $service, CentralChatHandoffService $handoffs): JsonResponse
    {
        $this->ensureEnabled();
        abort_unless((bool) config('demo.public_chat_handoff_enabled', false), 404);

        $data = $request->validate([
            'handoff_token' => ['required', 'string', 'min:32', 'max:128'],
        ]);

        $result = $handoffs->consume($data['handoff_token'], strtolower($request->getHost()));
        $conversation = $result['conversation'];
        $sessionToken = $result['session_token'];
        $resolved = $service->resolve($sessionToken, CentralChatPublicAccess::eligibleUser($request), false, false);

        return response()->json([
            'session_token' => $sessionToken,
            'status' => $resolved['conversation']->status,
            'consented' => $resolved['conversation']->consented_at !== null,
            'unread_count' => $service->unreadCount($conversation),
            'messages' => $service->messagesForGuest($conversation),
        ]);
    }

    public function message(Request $request, CentralChatService $service): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'session_token' => ['required', 'string', 'min:32', 'max:128'],
            'text' => ['required', 'string', 'max:2000'],
        ]);
        $conversation = $this->conversation($service, $data['session_token'], $request);
        try {
            $result = $service->send($conversation, $data['text'], CentralChatPublicAccess::eligibleUser($request)?->getAuthIdentifier());
        } catch (LogicException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json([
            'status' => $result['conversation']->status,
            'guest' => [
                'id' => $result['guest']->getKey(),
                'text' => $result['guest']->body_redacted,
            ],
            'reply' => $result['reply'] ? [
                'id' => $result['reply']->getKey(),
                'sender' => $result['reply']->sender,
                'text' => $result['reply']->body_redacted,
                'citations' => $service->publicCitations($result['reply']),
            ] : null,
        ]);
    }

    public function handoff(Request $request, CentralChatService $service): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate(['session_token' => ['required', 'string', 'min:32', 'max:128']]);
        $conversation = $this->conversation($service, $data['session_token'], $request);
        $conversation = $service->requestHuman($conversation, CentralChatPublicAccess::eligibleUser($request)?->getAuthIdentifier());

        return response()->json(['status' => $conversation->status]);
    }

    private function conversation(CentralChatService $service, string $token, Request $request): CentralChatConversation
    {
        $resolved = $service->resolve($token, CentralChatPublicAccess::eligibleUser($request), false, false);

        return $resolved['conversation'];
    }

    private function token(Request $request): ?string
    {
        return $request->input('session_token') ?: $request->header('X-Central-Chat-Session');
    }

    private function ensureEnabled(): void
    {
        abort_unless((bool) config('ai.central_chat.enabled', false), 404);
        abort_unless(CentralChatPublicAccess::allows(request()), 404);
    }
}

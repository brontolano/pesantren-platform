<?php

namespace App\Livewire;

use App\Support\CentralChatAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;
use Modules\AI\Models\CentralChatConversation;

class CentralChatTranscript extends Component
{
    public int $conversationId;

    public int $pageSize = 50;

    public int $olderPages = 0;

    public function mount(int $conversationId): void
    {
        $this->guardAccess();
        $this->conversationId = $conversationId;
        $this->conversation();
    }

    public function loadOlder(): void
    {
        $this->guardAccess();
        $this->olderPages++;
        $this->conversation();
    }

    /** @return array{messages: Collection, hasOlderMessages: bool} */
    public function transcript(): array
    {
        $this->guardAccess();
        $total = $this->conversation()->messages()->count();
        $offset = $this->olderPages * $this->pageSize;
        $messages = $this->conversation()->messages()
            ->latest('id')
            ->offset($offset)
            ->limit($this->pageSize)
            ->get()
            ->reverse()
            ->values();

        return [
            'messages' => $messages,
            'hasOlderMessages' => $offset + $messages->count() < $total,
        ];
    }

    public function render(): View
    {
        $transcript = $this->transcript();

        return view('livewire.central-chat-transcript', $transcript);
    }

    private function conversation(): CentralChatConversation
    {
        return CentralChatConversation::query()->findOrFail($this->conversationId);
    }

    private function guardAccess(): void
    {
        abort_unless(CentralChatAccess::can(auth()->user()), 403);
    }
}

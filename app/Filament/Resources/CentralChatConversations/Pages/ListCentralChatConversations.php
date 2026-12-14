<?php

namespace App\Filament\Resources\CentralChatConversations\Pages;

use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use Filament\Resources\Pages\ListRecords;

class ListCentralChatConversations extends ListRecords
{
    protected static string $resource = CentralChatConversationResource::class;
}

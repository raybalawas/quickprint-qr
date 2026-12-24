<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentReceived implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $shopUuid,
        public string $token,
        public string $documentType,
        public int $logId,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("shop.{$this->shopUuid}")];
    }

    public function broadcastAs(): string
    {
        return 'DocumentReceived';
    }

    public function broadcastWith(): array
    {
        return [
            'token' => $this->token,
            'document_type' => $this->documentType,
            'log_id' => $this->logId,
            'received_at' => now()->toIso8601String(),
            'download_url' => route('prints.download', ['token' => $this->token]),
        ];
    }
}

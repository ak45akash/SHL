<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public string $from) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (method_exists($notifiable, 'wantsMail') ? $notifiable->wantsMail('order') : true) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Order '.$this->order->number.' is '.$this->order->status)
            ->line($this->order->number.' moved from '.$this->from.' to '.$this->order->status.'.')
            ->line('Payment: '.$this->order->payment_status.'. Fulfilment: '.$this->order->fulfillment_status.'.')
            ->action('View order', url('/account/orders/'.$this->order->id));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'number' => $this->order->number,
            'from' => $this->from,
            'to' => $this->order->status,
        ];
    }
}

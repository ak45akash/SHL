<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlaced extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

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
            ->subject('Order '.$this->order->number)
            ->greeting('Thank you')
            ->line('We have received '.$this->order->number.'.')
            ->line('Payment status: '.$this->order->payment_status.'.')
            ->line('Total: '.$this->order->currency.' '.$this->order->total)
            ->action('View order', url('/account/orders/'.$this->order->id));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'number' => $this->order->number,
            'total' => $this->order->total,
            'payment_status' => $this->order->payment_status,
        ];
    }
}

<?php

namespace App\Notifications;

use App\Models\KittyInstallment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KittyInstallmentReminder extends Notification
{
    use Queueable;

    public function __construct(public KittyInstallment $installment) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = $this->installment->membership?->plan?->name ?? 'Kitty plan';

        return (new MailMessage)
            ->subject('Kitty installment due')
            ->line($plan.' installment '.$this->installment->sequence.' is due on '.$this->installment->due_on->toFormattedDateString().'.')
            ->line('Amount: '.$this->installment->amount)
            ->action('View plan', url('/account/kitty'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'installment_id' => $this->installment->id,
            'sequence' => $this->installment->sequence,
            'amount' => $this->installment->amount,
            'due_on' => $this->installment->due_on->toDateString(),
        ];
    }
}

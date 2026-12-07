<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// E-mail de convite para o administrador do time definir a senha (RN-C02)
class InvitationNotification extends Notification
{
    public function __construct(public string $url, public string $teamName) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Convite para administrar o {$this->teamName} no Meu Time")
            ->greeting(filled($notifiable->name ?? null) ? "Olá, {$notifiable->name}!" : 'Olá!')
            ->line("Você foi convidado para administrar o {$this->teamName} no Meu Time.")
            ->line('Clique no botão abaixo para criar a sua senha e começar.')
            ->action('Criar minha senha', $this->url)
            ->line('O link vale 7 dias. Se ele vencer, peça um novo convite ao suporte.')
            ->salutation('Até breve, equipe Meu Time');
    }
}

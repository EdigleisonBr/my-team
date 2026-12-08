<?php

namespace App\Support;

// Links wa.me: abrem o WhatsApp de quem clica, na conversa do número, com a mensagem já escrita
class WhatsApp
{
    public static function link(?string $phone, string $text): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', (string) $phone).'?text='.rawurlencode($text);
    }

    // Mensagem do convite: "Olá, João! / O *Nonô FC* já está no Meu Time. / ...". Sem emojis: o WhatsApp do computador os estraga no link wa.me
    public static function invitationText(string $name, string $teamName, string $url): string
    {
        return 'Olá, '.self::firstName($name)."!\nO *{$teamName}* já está no Meu Time.\nToque no link para criar sua senha:\n{$url}";
    }

    public static function newPasswordText(string $name, string $url): string
    {
        return 'Olá, '.self::firstName($name)."!\nAqui está o link para você criar uma nova senha no Meu Time:\n{$url}";
    }

    private static function firstName(string $name): string
    {
        return strtok(trim($name), ' ') ?: $name;
    }
}

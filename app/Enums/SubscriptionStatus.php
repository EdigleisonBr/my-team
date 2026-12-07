<?php

namespace App\Enums;

// Situação da assinatura do time cliente, calculada a cada requisição (RN-C04)
enum SubscriptionStatus: string
{
    case Active = 'active';
    case Expiring = 'expiring';
    case Expired = 'expired';
    case Suspended = 'suspended';

    // Dias antes do vencimento em que o cliente aparece como "Vence em breve"
    public const EXPIRING_DAYS = 15;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Expiring => 'Vence em breve',
            self::Expired => 'Vencido',
            self::Suspended => 'Suspenso',
        };
    }

    // Classe da etiqueta Sneat
    public function badge(): string
    {
        return match ($this) {
            self::Active => 'bg-label-success',
            self::Expiring => 'bg-label-warning',
            self::Expired => 'bg-label-danger',
            self::Suspended => 'bg-label-secondary',
        };
    }

    // "Vence em breve" ainda é assinatura ativa
    public function isActive(): bool
    {
        return $this === self::Active || $this === self::Expiring;
    }
}

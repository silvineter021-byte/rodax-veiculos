<?php
declare(strict_types=1);
namespace Rodax\Services;

final class ReportOptions {
    public const REASONS = [
        'fraud' => 'Fraude ou suspeita de golpe',
        'vehicle_missing' => 'Veículo inexistente ou indisponível',
        'misleading_price' => 'Preço enganoso',
        'inappropriate' => 'Conteúdo inadequado',
        'incorrect' => 'Informações incorretas',
        'duplicate' => 'Anúncio duplicado',
        'other' => 'Outro problema',
    ];

    public const LEGACY_REASONS = [
        'prohibited' => 'Conteúdo ou veículo proibido',
        'sold' => 'Veículo já vendido ou indisponível',
    ];

    public static function reasonLabel(string $reason): string {
        return self::REASONS[$reason] ?? self::LEGACY_REASONS[$reason] ?? 'Outro problema';
    }

    public const STATUSES = [
        'pending' => 'Pendente',
        'reviewing' => 'Em análise',
        'resolved' => 'Resolvida',
        'dismissed' => 'Descartada',
    ];
}

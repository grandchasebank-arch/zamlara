<?php

namespace App\Enums;

enum DepositMethod: string
{
    case BankTransfer = 'bank_transfer';
    case Usdt = 'usdt';
    case Bitcoin = 'bitcoin';
    case Paypal = 'paypal';

    /** @deprecated Kept so existing deposit rows still cast */
    case Crypto = 'crypto';

    /** @deprecated Kept so existing deposit rows still cast */
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return (string) (config("deposits.methods.{$this->value}.label") ?? match ($this) {
            self::Crypto => 'Cryptocurrency',
            self::MobileMoney => 'Mobile money',
            default => $this->value,
        });
    }

    public function referenceLabel(): string
    {
        return (string) (config("deposits.methods.{$this->value}.reference_label") ?? 'Reference');
    }

    public function referenceRequired(): bool
    {
        return (bool) (config("deposits.methods.{$this->value}.reference_required") ?? false);
    }

    public function instructions(): string
    {
        return (string) (config("deposits.methods.{$this->value}.instructions") ?? '');
    }

    public function icon(): string
    {
        return (string) (config("deposits.methods.{$this->value}.icon") ?? 'mdi:cash');
    }

    public function description(): string
    {
        return (string) (config("deposits.methods.{$this->value}.description") ?? '');
    }

    public function isSelectable(): bool
    {
        return is_array(config("deposits.methods.{$this->value}"))
            && (bool) (config("deposits.methods.{$this->value}.enabled", true));
    }

    /**
     * @return list<array{label: string, value: string, copyable: bool}>
     */
    public function payTo(): array
    {
        $rows = config("deposits.methods.{$this->value}.pay_to", []);

        if (! is_array($rows)) {
            return [];
        }

        $payTo = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            if ($label === '' || $value === '') {
                continue;
            }

            $payTo[] = [
                'label' => $label,
                'value' => $value,
                'copyable' => (bool) ($row['copyable'] ?? true),
            ];
        }

        return $payTo;
    }

    /**
     * @return array{value: string, label: string, icon: string, description: string, reference_label: string, reference_required: bool, instructions: string, pay_to: list<array{label: string, value: string, copyable: bool}>}
     */
    public function toPortalArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
            'icon' => $this->icon(),
            'description' => $this->description(),
            'reference_label' => $this->referenceLabel(),
            'reference_required' => $this->referenceRequired(),
            'instructions' => $this->instructions(),
            'pay_to' => $this->payTo(),
        ];
    }

    /**
     * @return list<self>
     */
    public static function selectable(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $method) => $method->isSelectable(),
        ));
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::selectable() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}

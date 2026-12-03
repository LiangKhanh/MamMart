<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use WC_Product;

final class WooProductEligibility
{
    /** @return array{_is_recurring_eligible: int} */
    public function read(WC_Product $product): array
    {
        $current = $this->readFlag($product, '_recurring_eligible');
        $legacy = $this->readFlag($product, '_is_recurring_eligible');
        if ($current !== null && $legacy !== null && $current !== $legacy) {
            throw new DomainException(
                'DECISION REQUIRED: _recurring_eligible and _is_recurring_eligible disagree for product ' . $product->get_id(),
            );
        }

        return ['_is_recurring_eligible' => $current ?? $legacy ?? 0];
    }

    private function readFlag(WC_Product $product, string $key): ?int
    {
        if (!$product->meta_exists($key)) {
            return null;
        }

        return match ($product->get_meta($key, true, 'edit')) {
            0, '0', false => 0,
            1, '1', true => 1,
            default => throw new DomainException(
                'DECISION REQUIRED: invalid ' . $key . ' value for product ' . $product->get_id(),
            ),
        };
    }
}

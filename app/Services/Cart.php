<?php

namespace App\Services;

use App\Models\Departure;
use App\Models\ParticipantCategory;
use InvalidArgumentException;

/**
 * Server session cart. Prices are always resolved again from the database;
 * nothing stored in the session is trusted as a price.
 */
final class Cart
{
    private const SESSION_KEY = 'cart.lines';

    public function add(int $departureId, array $participants, ?string $currency = null): void
    {
        $currency = $this->normalizeCurrency($currency);
        $departure = Departure::query()->findOrFail($departureId);
        $participants = $this->normalizeParticipants($departure, $participants);

        if ($participants === []) {
            throw new InvalidArgumentException('A cart line needs at least one participant.');
        }

        $lines = $this->rawLines();
        $index = null;

        foreach ($lines as $i => $line) {
            if ((int) ($line['departure_id'] ?? 0) === $departureId) {
                $index = $i;
                break;
            }
        }

        if ($index === null) {
            $lines[] = [
                'departure_id' => $departureId,
                'currency' => $currency,
                'participants' => $participants,
                'seen_unit_prices' => $this->unitPrices($departure, $participants, $currency),
            ];
        } else {
            $line = $lines[$index];
            $previousParticipants = is_array($line['participants'] ?? null) ? $line['participants'] : [];
            $seen = is_array($line['seen_unit_prices'] ?? null) ? $line['seen_unit_prices'] : [];

            if (($line['currency'] ?? null) !== $currency) {
                $line['currency'] = $currency;
                $seen = $this->unitPrices($departure, $previousParticipants, $currency);
            }

            $merged = $previousParticipants;

            foreach ($participants as $categoryId => $quantity) {
                $merged[$categoryId] = (int) ($merged[$categoryId] ?? 0) + $quantity;
            }

            $currentPrices = $this->unitPrices($departure, $merged, $currency);

            foreach ($merged as $categoryId => $quantity) {
                $seen[$categoryId] ??= $currentPrices[$categoryId] ?? 0;
            }

            $lines[$index] = [
                'departure_id' => $departureId,
                'currency' => $currency,
                'participants' => $merged,
                'seen_unit_prices' => $seen,
            ];
        }

        $this->save($lines);
    }

    public function update(int $departureId, array $participants): void
    {
        $departure = Departure::query()->find($departureId);
        $lines = $this->rawLines();
        $index = null;

        foreach ($lines as $i => $line) {
            if ((int) ($line['departure_id'] ?? 0) === $departureId) {
                $index = $i;
                break;
            }
        }

        if ($departure === null || $index === null) {
            return;
        }

        $currency = $this->normalizeCurrency($lines[$index]['currency'] ?? null);
        $participants = $this->normalizeParticipants($departure, $participants);

        if ($participants === []) {
            $this->remove($departureId);

            return;
        }

        $previousSeen = is_array($lines[$index]['seen_unit_prices'] ?? null)
            ? $lines[$index]['seen_unit_prices']
            : [];

        if (($lines[$index]['currency'] ?? null) !== $currency) {
            $previousParticipants = is_array($lines[$index]['participants'] ?? null)
                ? $lines[$index]['participants']
                : [];
            $previousSeen = $this->unitPrices($departure, $previousParticipants, $currency);
        }

        $currentPrices = $this->unitPrices($departure, $participants, $currency);
        $seen = [];

        foreach ($participants as $categoryId => $quantity) {
            $seen[$categoryId] = $previousSeen[$categoryId] ?? $currentPrices[$categoryId] ?? 0;
        }

        $lines[$index] = [
            'departure_id' => $departureId,
            'currency' => $currency,
            'participants' => $participants,
            'seen_unit_prices' => $seen,
        ];

        $this->save($lines);
    }

    public function remove(int $departureId): void
    {
        $lines = array_values(array_filter(
            $this->rawLines(),
            fn (array $line) => (int) ($line['departure_id'] ?? 0) !== $departureId
        ));

        $this->save($lines);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return count($this->rawLines());
    }

    public function switchCurrency(string $currency): void
    {
        $currency = $this->normalizeCurrency($currency);
        $lines = $this->rawLines();
        $changed = false;

        foreach ($lines as &$line) {
            if (($line['currency'] ?? null) === $currency) {
                continue;
            }

            $departure = Departure::query()->find((int) ($line['departure_id'] ?? 0));
            $participants = is_array($line['participants'] ?? null) ? $line['participants'] : [];

            $line['currency'] = $currency;
            $line['seen_unit_prices'] = $departure === null
                ? []
                : $this->unitPrices($departure, $participants, $currency);
            $changed = true;
        }

        unset($line);

        if ($changed) {
            $this->save($lines);
        }
    }

    /**
     * Recomputes every line and total from the database.
     *
     * @return array{
     *     currency: string,
     *     lines: array<int, array<string, mixed>>,
     *     total: int,
     *     count: int,
     *     blocked: bool,
     *     price_changed: bool
     * }
     */
    public function summary(?string $currency = null): array
    {
        $currency = $this->normalizeCurrency($currency);
        $this->switchCurrency($currency);

        $lines = [];
        $total = 0;
        $blocked = false;
        $priceChanged = false;

        foreach ($this->rawLines() as $rawLine) {
            $departure = Departure::query()
                ->with(['tour.translations', 'tour.categories.translations'])
                ->find((int) ($rawLine['departure_id'] ?? 0));

            if ($departure === null) {
                continue;
            }

            $participants = [];
            $participantsTotal = 0;
            $occupyingPeople = 0;
            $linePriceChanged = false;
            $seenPrices = is_array($rawLine['seen_unit_prices'] ?? null)
                ? $rawLine['seen_unit_prices']
                : [];
            $categories = $departure->tour->categories->keyBy('id');

            foreach ((array) ($rawLine['participants'] ?? []) as $categoryId => $quantity) {
                $category = $categories->get((int) $categoryId);

                if ($category === null) {
                    continue;
                }

                $quantity = (int) $quantity;
                $unitPrice = PriceResolver::unitPrice($category, $departure, $currency) ?? 0;
                $seenPrice = (int) ($seenPrices[$categoryId] ?? $unitPrice);
                $changed = $seenPrice !== $unitPrice;
                $subtotal = $unitPrice * $quantity;

                if ($category->occupies_capacity) {
                    $occupyingPeople += $quantity;
                }

                $participantsTotal += $subtotal;
                $linePriceChanged = $linePriceChanged || $changed;

                $participants[] = [
                    'category' => $category,
                    'name' => TourContent::categoryName($category),
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'seen_price' => $seenPrice,
                    'subtotal' => $subtotal,
                    'changed' => $changed,
                ];
            }

            $remaining = Availability::remaining($departure);
            $blockReason = null;

            if ($departure->estado_codigo !== 'abierta') {
                $blockReason = 'closed';
            } elseif ($departure->starts_at->lte(now()->addHours($departure->tour->booking_cutoff_hours))) {
                $blockReason = 'closed';
            } elseif ($occupyingPeople > $remaining) {
                $blockReason = 'capacity';
            }

            $lineBlocked = $blockReason !== null;
            $blocked = $blocked || $lineBlocked;
            $priceChanged = $priceChanged || $linePriceChanged;
            $total += $participantsTotal;

            $lines[] = [
                'departure' => $departure,
                'tour' => $departure->tour,
                'tour_name' => TourContent::field($departure->tour, 'name') ?? $departure->tour->slug,
                'date' => Format::date($departure->starts_at, $departure->tour->timezone),
                'time' => Format::time($departure->starts_at, $departure->tour->timezone),
                'participants' => $participants,
                'subtotal' => $participantsTotal,
                'remaining' => $remaining,
                'blocked' => $lineBlocked,
                'block_reason' => $blockReason,
                'price_changed' => $linePriceChanged,
            ];
        }

        return [
            'currency' => $currency,
            'lines' => $lines,
            'total' => $total,
            'count' => count($lines),
            'blocked' => $blocked,
            'price_changed' => $priceChanged,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function rawLines(): array
    {
        $lines = session()->get(self::SESSION_KEY, []);

        return is_array($lines) ? array_values($lines) : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function save(array $lines): void
    {
        session()->put(self::SESSION_KEY, array_values($lines));
    }

    /**
     * @return array<string, int>
     */
    private function unitPrices(Departure $departure, array $participants, string $currency): array
    {
        $categoryIds = array_map('intval', array_keys($participants));

        if ($categoryIds === []) {
            return [];
        }

        $categories = ParticipantCategory::query()
            ->where('tour_id', $departure->tour_id)
            ->whereIn('id', $categoryIds)
            ->get();

        $prices = [];

        foreach ($categories as $category) {
            $prices[(string) $category->id] = PriceResolver::unitPrice($category, $departure, $currency) ?? 0;
        }

        return $prices;
    }

    /**
     * @return array<string, int>
     */
    private function normalizeParticipants(Departure $departure, array $participants): array
    {
        $validIds = ParticipantCategory::query()
            ->where('tour_id', $departure->tour_id)
            ->where('active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $normalized = [];

        foreach ($participants as $categoryId => $quantity) {
            $categoryId = (int) $categoryId;
            $quantity = (int) $quantity;

            if ($quantity < 1) {
                continue;
            }

            if (! in_array($categoryId, $validIds, true)) {
                throw new InvalidArgumentException("Category {$categoryId} does not belong to this tour.");
            }

            $normalized[(string) $categoryId] = $quantity;
        }

        return $normalized;
    }

    private function normalizeCurrency(?string $currency): string
    {
        $currency = is_string($currency) ? strtoupper($currency) : null;

        if ($currency !== null && Currency::isValid($currency)) {
            return $currency;
        }

        return Currency::current();
    }
}

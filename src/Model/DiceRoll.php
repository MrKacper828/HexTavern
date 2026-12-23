<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use InvalidArgumentException;

final class DiceRoll
{
    /** @var list<int> */
    public const ALLOWED_SIDES = [4, 6, 8, 10, 12, 20, 100];
    public const MAX_DICE_PER_TYPE = 20;
    public const MIN_MODIFIER = -999;
    public const MAX_MODIFIER = 999;

    /**
     * @param list<array{type: string, sides: int, values: list<int>, sum: int, summary: string}> $groups
     */
    public function __construct(
        private readonly int $id,
        private readonly int $campaignId,
        private readonly string $rollerName,
        private readonly string $formula,
        private readonly array $groups,
        private readonly int $modifier,
        private readonly int $total,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function campaignId(): int
    {
        return $this->campaignId;
    }

    public function rollerName(): string
    {
        return $this->rollerName;
    }

    public function formula(): string
    {
        return $this->formula;
    }

    /**
     * @return list<array{type: string, sides: int, values: list<int>, sum: int, summary: string}>
     */
    public function groups(): array
    {
        return $this->groups;
    }

    public function modifier(): int
    {
        return $this->modifier;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public static function formatSignedModifier(int $modifier): string
    {
        if ($modifier > 0) {
            return '+ ' . $modifier;
        }

        if ($modifier < 0) {
            return '- ' . abs($modifier);
        }

        return '0';
    }

    public function formattedModifier(): string
    {
        return self::formatSignedModifier($this->modifier);
    }

    public function formattedTime(): string
    {
        return $this->createdAt->format('H:i');
    }

    /**
     * @return array{
     *     id: int,
     *     roller: string,
     *     formula: string,
     *     time: string,
     *     created_at: string,
     *     groups: list<array{type: string, sides: int, values: list<int>, sum: int, summary: string}>,
     *     modifier: int,
     *     formatted_modifier: string,
     *     total: int
     * }
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'roller' => $this->rollerName,
            'formula' => $this->formula,
            'time' => $this->formattedTime(),
            'created_at' => $this->createdAt->format(DATE_ATOM),
            'groups' => $this->groups,
            'modifier' => $this->modifier,
            'formatted_modifier' => $this->formattedModifier(),
            'total' => $this->total,
        ];
    }

    /**
     * @param array<int, mixed> $diceCountsBySides
     * @param (callable(int): int)|null $dieRoller
     * @return array{
     *     formula: string,
     *     groups: list<array{type: string, sides: int, values: list<int>, sum: int, summary: string}>,
     *     modifier: int,
     *     total: int
     * }
     */
    public static function roll(
        array $diceCountsBySides,
        int $modifier = 0,
        ?callable $dieRoller = null,
    ): array {
        if ($modifier < self::MIN_MODIFIER || $modifier > self::MAX_MODIFIER) {
            throw new InvalidArgumentException(sprintf(
                'Modifier must be between %d and %d.',
                self::MIN_MODIFIER,
                self::MAX_MODIFIER,
            ));
        }

        $normalizedCounts = [];
        foreach ($diceCountsBySides as $sides => $qty) {
            if (!is_int($sides) || !in_array($sides, self::ALLOWED_SIDES, true)) {
                throw new InvalidArgumentException('Unsupported die type.');
            }

            if (!is_int($qty) || $qty < 0 || $qty > self::MAX_DICE_PER_TYPE) {
                throw new InvalidArgumentException(sprintf(
                    'Die quantity must be an integer between 0 and %d.',
                    self::MAX_DICE_PER_TYPE,
                ));
            }

            $normalizedCounts[$sides] = $qty;
        }

        $groups = [];
        $formulaTerms = [];
        $diceSum = 0;

        foreach (self::ALLOWED_SIDES as $sides) {
            $qty = $normalizedCounts[$sides] ?? 0;
            if ($qty === 0) {
                continue;
            }

            $values = [];
            $groupSum = 0;

            for ($i = 0; $i < $qty; $i++) {
                $rolled = $dieRoller !== null
                    ? (int) $dieRoller($sides)
                    : random_int(1, $sides);

                if ($rolled < 1 || $rolled > $sides) {
                    throw new InvalidArgumentException(sprintf(
                        'Rolled value for d%d must be between 1 and %d.',
                        $sides,
                        $sides,
                    ));
                }

                $values[] = $rolled;
                $groupSum += $rolled;
            }

            $diceSum += $groupSum;
            $formulaTerms[] = sprintf('%dd%d', $qty, $sides);
            $groups[] = [
                'type' => 'D' . $sides,
                'sides' => $sides,
                'values' => $values,
                'sum' => $groupSum,
                'summary' => sprintf('%dd%d: %d', $qty, $sides, $groupSum),
            ];
        }

        if ($groups === []) {
            throw new InvalidArgumentException('Select at least one die to roll.');
        }

        $formula = implode(' + ', $formulaTerms);
        if ($modifier > 0) {
            $formula .= ' + ' . $modifier;
        } elseif ($modifier < 0) {
            $formula .= ' - ' . abs($modifier);
        }

        return [
            'formula' => $formula,
            'groups' => $groups,
            'modifier' => $modifier,
            'total' => $diceSum + $modifier,
        ];
    }
}

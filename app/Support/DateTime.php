<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use stdClass;

final class DateTime
{
    public const ZONE = 'Asia/Jakarta';

    public static function instant(DateTimeInterface|string $value): CarbonImmutable
    {
        if (is_string($value) && trim($value) === '') {
            throw new \InvalidArgumentException('Timestamp must not be empty.');
        }

        // Legacy offset-free database values were written in the application timezone.
        return CarbonImmutable::parse($value, config('app.timezone', self::ZONE));
    }

    public static function day(?DateTimeInterface $value = null): CarbonImmutable
    {
        return ($value ? CarbonImmutable::instance($value) : CarbonImmutable::now(self::ZONE))
            ->setTimezone(self::ZONE)->startOfDay();
    }

    public static function cutoff(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, self::ZONE)->endOfDay();
    }

    public static function display(DateTimeInterface|string $value): string
    {
        return self::instant($value)->setTimezone(self::ZONE)->format('d/m/Y H:i:s').' WIB';
    }

    public static function payload(mixed $value, string $key = ''): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return str_ends_with($key, '_date')
                ? $value->format('Y-m-d')
                : CarbonImmutable::instance($value)->utc()->toISOString();
        }
        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif ($value instanceof stdClass) {
            $value = (array) $value;
        }
        if (is_array($value)) {
            foreach ($value as $name => $item) {
                $value[$name] = self::payload($item, (string) $name);
            }
        } elseif (is_string($value) && (str_ends_with($key, '_at') || in_array($key, ['at', 'time', 'datetime'], true))
            && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}/', $value)) {
            try {
                return self::instant($value)->utc()->toISOString();
            } catch (\Throwable) {
                return $value;
            }
        }

        return $value;
    }
}

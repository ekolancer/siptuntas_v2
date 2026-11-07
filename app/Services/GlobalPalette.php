<?php

namespace App\Services;

class GlobalPalette
{
    public function __construct(private SettingsService $settings) {}

    /** @return array<string, string> */
    public function definitions(): array
    {
        $css = file_get_contents(resource_path('css/tokens.css'));
        if ($css === false) {
            throw new \RuntimeException('Global palette source is unavailable.');
        }
        preg_match_all('/(--palette-[\w-]+)\s*:\s*(#[0-9a-fA-F]{6}|var\(--palette-[\w-]+\))\s*;/', $css, $matches, PREG_SET_ORDER);
        $definitions = [];
        foreach ($matches as $match) {
            $definitions[$match[1]] = $match[2];
        }

        return $definitions;
    }

    public function key(string $token): string
    {
        return 'theme.'.str_replace('-', '_', substr($token, 2));
    }

    /** @return array<string, string> */
    public function overrides(): array
    {
        $saved = $this->settings->snapshot();
        $colors = [];
        foreach ($this->definitions() as $token => $default) {
            $value = $saved[$this->key($token)] ?? null;
            if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) {
                $colors[$token] = $value;
            }
        }

        return $colors;
    }

    /** @return array<string, string> */
    public function values(): array
    {
        $values = array_replace($this->definitions(), $this->overrides());
        foreach ($values as $token => $value) {
            if (preg_match('/^var\((--palette-[\w-]+)\)$/', $value, $match)) {
                $values[$token] = $values[$match[1]];
            }
        }

        return $values;
    }
}

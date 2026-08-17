<?php
// b2b/src/Grammar.php — The closed lexicon. Single source of truth for all valid parameters.

class Grammar {
    private array $data;

    public function __construct() {
        $raw = file_get_contents(__DIR__ . '/../grammar.json');
        $this->data = json_decode($raw, true);
    }

    public function params(): array {
        return $this->data['lexicon'];
    }

    public function archetypes(): array {
        return $this->data['archetypes'];
    }

    public function palettes(): array {
        return $this->data['palettes'];
    }

    public function tones(): array {
        return $this->data['tones'];
    }

    public function archetype(string $name): ?array {
        return $this->data['archetypes'][$name] ?? null;
    }

    public function palette(string $name): ?array {
        return $this->data['palettes'][$name] ?? null;
    }

    public function tone(string $name): ?array {
        return $this->data['tones'][$name] ?? null;
    }

    public function validate(array $params): array {
        $errors = [];
        foreach ($this->data['lexicon'] as $key => $schema) {
            if (!isset($params[$key])) continue;
            $val = $params[$key];
            $err = $this->validateParam($key, $val, $schema);
            if ($err) $errors[] = $err;
        }
        return $errors;
    }

    private function validateParam(string $key, $val, array $schema): ?string {
        switch ($schema['type']) {
            case 'string':
                $len = strlen((string)$val);
                if ($len === 0) return null;
                if (isset($schema['domain']['min']) && $len < $schema['domain']['min'])
                    return "$key: too short (min {$schema['domain']['min']})";
                if (isset($schema['domain']['max']) && $len > $schema['domain']['max'])
                    return "$key: too long (max {$schema['domain']['max']})";
                if (isset($schema['domain']['pattern']) && !preg_match("/{$schema['domain']['pattern']}/", $val))
                    return "$key: invalid format";
                return null;
            case 'enum':
                if (!in_array($val, $schema['domain']))
                    return "$key: '$val' not in [" . implode(', ', $schema['domain']) . "]";
                return null;
            case 'array':
                foreach ((array)$val as $item) {
                    if (!in_array($item, $schema['domain']))
                        return "$key: item '$item' not in [" . implode(', ', $schema['domain']) . "]";
                }
                return null;
            default:
                return null;
        }
    }

    public function applyDefaults(array $params, string $archetype): array {
        $arch = $this->archetype($archetype);
        if (!$arch) return $params;

        if (empty($params['sections']))
            $params['sections'] = $arch['default_sections'];
        if (empty($params['hero']))
            $params['hero'] = $arch['hero'];
        if (empty($params['tone']))
            $params['tone'] = $arch['tone'];
        if (empty($params['cta']))
            $params['cta'] = $arch['suggested_cta'];

        return $params;
    }
}

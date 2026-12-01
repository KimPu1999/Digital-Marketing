<?php
namespace App\Services\Website;

use RuntimeException;

class PageSchemaValidator
{
    private const TYPES = ['hero', 'text', 'button', 'image', 'form', 'columns', 'spacer'];

    public function validate(array $sections): array
    {
        if (count($sections) > 100) throw new RuntimeException('Page documents cannot contain more than 100 components.');
        foreach ($sections as $section) {
            if (! is_array($section) || ! in_array($section['type'] ?? '', self::TYPES, true)) throw new RuntimeException('The page contains an unknown or unauthorized component type.');
            $this->scan($section['configuration'] ?? [], 0);
        }
        return array_values($sections);
    }

    private function scan(mixed $value, int $depth): void
    {
        if ($depth > 8) throw new RuntimeException('Component nesting exceeds the supported depth.');
        if (is_string($value) && preg_match('/<script|javascript:|on[a-z]+\s*=/i', $value)) throw new RuntimeException('Executable markup is not allowed in page content.');
        if (is_array($value)) foreach ($value as $child) $this->scan($child, $depth + 1);
    }
}

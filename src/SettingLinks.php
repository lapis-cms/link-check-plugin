<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Settings\Field;
use Lapis\Settings\Settings;

use function is_array;
use function is_string;
use function Tempest\Intl\translate;
use function trim;

/**
 * The addresses in the link settings.
 *
 * @phpstan-import-type Place from LinkFinder
 */
final readonly class SettingLinks
{
    /** The global settings. */
    public function __construct(
        private Settings $settings,
    ) {}

    /**
     * The Url fields, and the Url fields of rows (a menu), each with the setting's name.
     *
     * @return list<array{0: string, 1: Place}>
     */
    public function all(): array
    {
        $values = $this->settings->all();
        $found = [];

        foreach ($this->settings->fields() as $key => $field) {
            $place = ['label' => translate($field->label), 'url' => ''];

            foreach (self::candidates($field, $values[$key] ?? null) as $url) {
                $found[] = [$url, $place];
            }
        }

        return $found;
    }

    /**
     * The addresses of one setting: its value when it is a Url field, the Url sub-fields of its rows.
     *
     * @return list<string>
     */
    private static function candidates(Field $field, mixed $value): array
    {
        $candidates = 'url' === $field->type ? [$value] : [];

        foreach ($field->fields as $sub => $subField) {
            if ('url' !== $subField->type) {
                continue;
            }

            /** @var mixed $row */
            foreach (is_array($value) ? $value : [] as $row) {
                $candidates[] = is_array($row) ? $row[$sub] ?? null : null;
            }
        }

        $urls = [];

        /** @var mixed $url */
        foreach ($candidates as $url) {
            if (! is_string($url) || '' === trim($url)) {
                continue;
            }

            $urls[] = trim($url);
        }

        return $urls;
    }
}

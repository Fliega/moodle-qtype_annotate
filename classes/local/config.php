<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Grading parameters of a question.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Grading parameters, stored as JSON in the gradingconfig column.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** @var string Wrong highlights cost nothing. */
    public const PENALTY_NONE = 'none';
    /** @var string Every wrong highlight costs the same. */
    public const PENALTY_LINEAR = 'linear';
    /** @var string The first wrong highlight is free, each further one costs more. */
    public const PENALTY_PROGRESSIVE = 'progressive';

    /** @var array Stored keys with their defaults. */
    public const DEFAULTS = [
        'min_iou' => 0.5,
        'tolerance_tokens' => 0,
        'target_k' => 1,
        'fp_penalty_mode' => self::PENALTY_LINEAR,
        'fp_penalty' => 0.25,
        'tag_multiplier' => 0.5,
        'fix_multiplier' => 0.5,
        'ignore_punctuation' => true,
        'use_variants' => false,
    ];

    /** @var float Overlap needed for a match. */
    public readonly float $miniou;
    /** @var int Units a boundary may be off without losing credit. */
    public readonly int $tolerance;
    /** @var int Flaws needed for full marks with the K of N method. */
    public readonly int $targetk;
    /** @var string How wrong highlights are penalised. */
    public readonly string $penaltymode;
    /** @var float Cost of a wrong highlight in weight points. */
    public readonly float $penalty;
    /** @var float Share of the credit for the right place with the wrong tag. */
    public readonly float $tagmultiplier;
    /** @var float Share of the credit for a wrong correction. */
    public readonly float $fixmultiplier;
    /** @var bool Whether trailing punctuation is ignored. */
    public readonly bool $ignorepunctuation;
    /** @var bool Whether {a | b} placeholders are expanded. */
    public readonly bool $usevariants;

    /**
     * Constructor.
     *
     * @param array $values Values by stored key; missing ones fall back to the defaults.
     */
    public function __construct(array $values = []) {
        $values = array_filter($values, 'is_scalar') + self::DEFAULTS;
        $modes = [self::PENALTY_NONE, self::PENALTY_LINEAR, self::PENALTY_PROGRESSIVE];
        $this->miniou = self::clamp($values['min_iou'], 0.01, 1);
        $this->tolerance = (int)self::clamp($values['tolerance_tokens'], 0, 2);
        $this->targetk = (int)self::clamp($values['target_k'], 1, 500);
        $this->penaltymode = in_array($values['fp_penalty_mode'], $modes, true)
            ? $values['fp_penalty_mode'] : self::PENALTY_LINEAR;
        $this->penalty = self::clamp($values['fp_penalty'], 0, 100);
        $this->tagmultiplier = self::clamp($values['tag_multiplier'], 0, 1);
        $this->fixmultiplier = self::clamp($values['fix_multiplier'], 0, 1);
        $this->ignorepunctuation = (bool)$values['ignore_punctuation'];
        $this->usevariants = (bool)$values['use_variants'];
    }

    /**
     * Reads the stored JSON.
     *
     * @param string|null $json Stored value.
     * @return self
     */
    public static function from_json(?string $json): self {
        $values = json_decode((string)$json, true);
        return new self(is_array($values) ? $values : []);
    }

    /**
     * Reads the fields of the editing form, which are named after the stored keys without underscores.
     *
     * @param \stdClass $form Submitted data.
     * @return self
     */
    public static function from_form(\stdClass $form): self {
        $values = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $field = self::field($key);
            if (isset($form->$field)) {
                $values[$key] = $form->$field;
            }
        }
        return new self($values);
    }

    /**
     * Form field name of a stored key.
     *
     * @param string $key Stored key.
     * @return string
     */
    public static function field(string $key): string {
        return str_replace('_', '', $key);
    }

    /**
     * Values by stored key.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'min_iou' => $this->miniou,
            'tolerance_tokens' => $this->tolerance,
            'target_k' => $this->targetk,
            'fp_penalty_mode' => $this->penaltymode,
            'fp_penalty' => $this->penalty,
            'tag_multiplier' => $this->tagmultiplier,
            'fix_multiplier' => $this->fixmultiplier,
            'ignore_punctuation' => $this->ignorepunctuation,
            'use_variants' => $this->usevariants,
        ];
    }

    /**
     * JSON to store.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode($this->to_array());
    }

    /**
     * Total deduction for a number of wrong highlights, in weight points.
     *
     * @param int $count Number of wrong highlights.
     * @return float
     */
    public function deduction(int $count): float {
        return match ($this->penaltymode) {
            self::PENALTY_NONE => 0.0,
            self::PENALTY_PROGRESSIVE => $this->penalty * $count * max(0, $count - 1) / 2,
            default => $this->penalty * $count,
        };
    }

    /**
     * Limits a number to a range.
     *
     * @param mixed $value Value.
     * @param float $min Smallest result.
     * @param float $max Largest result.
     * @return float
     */
    private static function clamp(mixed $value, float $min, float $max): float {
        return max($min, min($max, (float)$value));
    }
}

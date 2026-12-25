<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

use Florex\Catalog\Support\QuestionCopy;

/**
 * Why a customer reports something. The words are the owner's
 * (`questions.reason_*` in Settings).
 */
enum ReportReason: string
{
    case Spam = 'spam';
    case Offensive = 'offensive';
    case Wrong = 'wrong';
    case Other = 'other';

    public function label(): string
    {
        return QuestionCopy::get('reason_'.$this->value);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $reason) {
            $options[$reason->value] = $reason->label();
        }

        return $options;
    }
}

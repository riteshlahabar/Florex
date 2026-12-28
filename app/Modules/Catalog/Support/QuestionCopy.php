<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

/**
 * The words around product questions and the report form.
 *
 * The owner's wording (`questions.*` in Settings) wins; a missing or blank row
 * shows the shipped wording below, which the migration and the seeder load.
 */
final class QuestionCopy
{
    public const string SETTING_PREFIX = 'questions.';

    /** @var array<string, string> */
    public const array DEFAULTS = [
        'title' => 'Questions and answers',
        'intro' => 'Ask FLOREX about this flower',
        'empty' => 'No questions yet. Be the first to ask.',
        'answer_label' => 'Answer from FLOREX',
        'form_title' => 'Ask a question',
        'field_label' => 'Your question',
        'field_placeholder' => 'What would you like to know about these flowers?',
        'submit_button' => 'SEND QUESTION',
        'sign_in_link' => 'Sign in to ask a question',
        'thanks' => 'Thanks! Your question will appear after it is checked.',
        'report_link' => 'Report',
        'report_title' => 'Report this content',
        'report_intro' => 'Tell us what is wrong with it. Our team will check it.',
        'report_reason_label' => 'Reason',
        'report_reason_placeholder' => 'Choose a reason',
        'report_note_label' => 'More details',
        'report_button' => 'SEND REPORT',
        'report_thanks' => 'Thank you. Our team will check it.',
        'report_already' => 'You have already reported this.',
        'reason_spam' => 'Spam or advertising',
        'reason_offensive' => 'Offensive or abusive',
        'reason_wrong' => 'Wrong or misleading',
        'reason_other' => 'Something else',
    ];

    public static function get(string $key): string
    {
        return setting(self::SETTING_PREFIX.$key) ?: (self::DEFAULTS[$key] ?? '');
    }

    private function __construct() {}
}

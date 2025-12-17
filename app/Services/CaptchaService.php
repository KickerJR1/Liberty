<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for CaptchaService.
 */
namespace App\Services;

class CaptchaService
{
    public function renderWidget(int $formId): string
    {
        $a = random_int(1, 5);
        $b = random_int(1, 5);
        $_SESSION['form_captcha'][$formId] = $a + $b;

        return '
            <div class="mb-3">
                <label class="form-label" for="captcha_answer">Security Check</label>
                <div class="input-group">
                    <span class="input-group-text bg-light">' . $a . ' + ' . $b . ' = </span>
                    <input type="number" min="0" class="form-control" name="captcha_answer" id="captcha_answer" required>
                </div>
                <div class="form-text">Please solve the math question to submit.</div>
            </div>
            <div class="d-none">
                <label for="hp_token">Leave this field empty</label>
                <input type="text" name="hp_token" id="hp_token" autocomplete="off">
            </div>
        ';
    }

    public function validate(int $formId, array $input): bool
    {
        if (!empty($input['hp_token'])) {
            return false;
        }

        $expected = $_SESSION['form_captcha'][$formId] ?? null;
        if ($expected === null) {
            return false;
        }

        $provided = isset($input['captcha_answer']) ? (int)$input['captcha_answer'] : null;
        return $provided !== null && $provided === (int)$expected;
    }
}

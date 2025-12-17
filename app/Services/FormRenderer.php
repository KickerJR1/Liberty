<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for FormRenderer.
 */
namespace App\Services;

class FormRenderer
{
    public function render(array $pages, array $old = [], array $errors = [], bool $multiPage = false): string
    {
        $html = '';
        foreach ($pages as $page) {
            $pageNum = (int)$page['page_number'];
            $hiddenClass = $multiPage && $pageNum !== 1 ? ' d-none' : '';
            $html .= '<div class="form-page mb-4' . $hiddenClass . '" data-page="' . $pageNum . '">';
            if (!empty($page['title'])) {
                $html .= '<h4 class="mb-2">' . htmlspecialchars($page['title']) . '</h4>';
            }
            if (!empty($page['description'])) {
                $html .= '<p class="text-muted small">' . nl2br(htmlspecialchars($page['description'])) . '</p>';
            }

            $html .= '<div class="row g-3">';
            foreach ($page['fields'] ?? [] as $field) {
                $html .= $this->renderField($field, $old, $errors);
            }
            $html .= '</div>';

            $html .= '</div>';
        }

        return $html;
    }

    public function clientValidationConfig(array $fields): array
    {
        $config = [];
        foreach ($fields as $field) {
            $type = strtolower((string)($field['type'] ?? 'text'));
            if ($type === 'text_block') {
                continue;
            }
            $config[$field['field_name']] = [
                'required' => (bool)($field['is_required'] ?? false),
                'rules' => $field['validation_rules'] ?? [],
                'type' => $type ?: 'text',
            ];
        }

        return $config;
    }

    private function renderField(array $field, array $old, array $errors): string
    {
        $name = $field['field_name'];
        $type = strtolower((string)($field['type'] ?? 'text'));
        $label = $field['label'] ?? $name;
        $id = 'field_' . preg_replace('#[^a-z0-9\-_]#i', '_', $name);
        $value = $old[$name] ?? ($field['default'] ?? '');
        $required = !empty($field['is_required']);
        $fieldErrors = $errors[$name] ?? [];
        $errorHtml = '';
        if (!empty($fieldErrors)) {
            $errorHtml = '<div class="invalid-feedback d-block">' . implode('<br>', array_map('htmlspecialchars', (array)$fieldErrors)) . '</div>';
        }

        $help = $field['help_text'] ?? '';
        // Normalize layout classes to ensure col widths apply
        $layoutClass = trim((string)($field['css_class'] ?? ''));
        if ($layoutClass === '') {
            $layoutClass = 'col-12';
        } elseif (!preg_match('/col-[a-z]*-?\\d+/', $layoutClass)) {
            $layoutClass = 'col-12 ' . $layoutClass;
        }
        $class = 'mb-3 ' . $layoutClass;

        if ($type === 'text_block') {
            $content = '';
            if (!empty($field['content_html'])) {
                $content = $field['content_html'];
            } elseif (!empty($field['options']) && is_array($field['options']) && isset($field['options']['content_html'])) {
                $content = $field['options']['content_html'];
            }
            $block = '<div class="' . htmlspecialchars(trim($class)) . '">';
            if ($label) {
                $block .= '<div class="fw-semibold mb-1">' . htmlspecialchars($label) . '</div>';
            }
            $block .= '<div class="rich-text-block">' . ($content !== '' ? $content : '<div class="text-muted small">Text block</div>') . '</div>';
            $block .= '</div>';
            return $block;
        }

        switch ($type) {
            case 'repeatable_list':
                $opts = $this->normalizeRepeatableOptions($field['options'] ?? []);
                $items = is_array($value) ? array_values(array_filter($value, static fn($v) => $v !== '')) : [];
                if (empty($items)) {
                    $items = [''];
                }
                $input = '<div class="repeatable-field" data-repeatable="1" data-name="' . htmlspecialchars($name) . '" data-required="' . ($required ? '1' : '0') . '">';
                foreach ($items as $idx => $itemValue) {
                    $input .= '<div class="input-group mb-2 repeatable-row">';
                    $input .= '<input type="text" class="form-control ' . ($fieldErrors ? 'is-invalid' : '') . '" name="' . htmlspecialchars($name) . '[]" value="' . htmlspecialchars((string)$itemValue) . '" placeholder="' . htmlspecialchars($opts['item_placeholder']) . '" ' . ($required && $idx === 0 ? 'required' : '') . '>';
                    $input .= '<button type="button" class="btn btn-outline-danger repeatable-remove"' . ($idx === 0 ? ' disabled' : '') . '><i class="bi bi-dash"></i></button>';
                    $input .= '</div>';
                }
                $input .= '<button type="button" class="btn btn-outline-secondary btn-sm repeatable-add">' . htmlspecialchars($opts['add_button_label']) . '</button>';
                $input .= '</div>';
                break;
            case 'textarea':
                $input = sprintf(
                    '<textarea class="form-control %s" id="%s" name="%s" placeholder="%s" %s rows="4">%s</textarea>',
                    $fieldErrors ? 'is-invalid' : '',
                    htmlspecialchars($id),
                    htmlspecialchars($name),
                    htmlspecialchars($field['placeholder'] ?? ''),
                    $required ? 'required' : '',
                    htmlspecialchars((string)$value)
                );
                break;
            case 'select':
                $options = $this->normalizeOptions($field['options'] ?? []);
                $input = '<select class="form-select ' . ($fieldErrors ? 'is-invalid' : '') . '" id="' . htmlspecialchars($id) . '" name="' . htmlspecialchars($name) . '" ' . ($required ? 'required' : '') . '>';
                $input .= '<option value="">Please select</option>';
                foreach ($options as $optValue => $optLabel) {
                    if (is_array($optLabel) && isset($optLabel['value'], $optLabel['label'])) {
                        $optValue = $optLabel['value'];
                        $optLabel = $optLabel['label'];
                    }
                    $selected = ((string)$value === (string)$optValue) ? 'selected' : '';
                    $input .= '<option value="' . htmlspecialchars((string)$optValue) . "\" {$selected}>" . htmlspecialchars((string)$optLabel) . '</option>';
                }
                $input .= '</select>';
                break;
            case 'radio':
            case 'checkbox':
                $options = $this->normalizeOptions($field['options'] ?? []);
                if (empty($options)) {
                    $options = ['Option 1' => 'Option 1', 'Option 2' => 'Option 2'];
                }
                $input = '<div class="d-flex flex-column gap-2">';
                foreach ($options as $optValue => $optLabel) {
                    if (is_array($optLabel) && isset($optLabel['value'], $optLabel['label'])) {
                        $optValue = $optLabel['value'];
                        $optLabel = $optLabel['label'];
                    }
                    $checked = $type === 'checkbox'
                        ? (is_array($value) && in_array($optValue, $value, true) ? 'checked' : '')
                        : (((string)$value === (string)$optValue) ? 'checked' : '');
                    $input .= '<div class="form-check">';
                    $input .= '<input class="form-check-input ' . ($fieldErrors ? 'is-invalid' : '') . '" type="' . $type . '" name="' . htmlspecialchars($name) . ($type === 'checkbox' ? '[]' : '') . '" id="' . htmlspecialchars($id . '_' . $optValue) . '" value="' . htmlspecialchars((string)$optValue) . "\" {$checked} " . ($required ? 'required' : '') . '>';
                    $input .= '<label class="form-check-label" for="' . htmlspecialchars($id . '_' . $optValue) . '">' . htmlspecialchars((string)$optLabel) . '</label>';
                    $input .= '</div>';
                }
                $input .= '</div>';
                break;
            default:
                $inputType = $type === 'phone' ? 'tel' : $type;
                $input = sprintf(
                    '<input type="%s" class="form-control %s" id="%s" name="%s" value="%s" placeholder="%s" %s>',
                    htmlspecialchars($inputType),
                    $fieldErrors ? 'is-invalid' : '',
                    htmlspecialchars($id),
                    htmlspecialchars($name),
                    htmlspecialchars((string)$value),
                    htmlspecialchars($field['placeholder'] ?? ''),
                    $required ? 'required' : ''
                );
                break;
        }

        $html = '<div class="' . htmlspecialchars(trim($class)) . '">';
        $html .= '<label class="form-label" for="' . htmlspecialchars($id) . '">' . htmlspecialchars($label);
        if ($required) {
            $html .= ' <span class="text-danger">*</span>';
        }
        $html .= '</label>';
        $html .= $input;
        if ($help) {
            $html .= '<div class="form-text">' . htmlspecialchars($help) . '</div>';
        }
        $html .= $errorHtml;
        $html .= '</div>';

        return $html;
    }

    private function normalizeOptions($raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_string($raw)) {
            $raw = array_filter(array_map('trim', preg_split('/[,\\n]+/', $raw)));
        }
        if (!is_array($raw)) {
            return [];
        }
        $options = [];
        foreach ($raw as $key => $value) {
            if (is_array($value) && isset($value['value'], $value['label'])) {
                $options[$value['value']] = $value['label'];
                continue;
            }
            if (is_int($key)) {
                $options[$value] = $value;
            } else {
                $options[$key] = $value;
            }
        }
        return $options;
    }

    private function normalizeRepeatableOptions($raw): array
    {
        if (!is_array($raw)) {
            $raw = [];
        }
        return [
            'item_label' => $raw['item_label'] ?? 'Item',
            'item_placeholder' => $raw['item_placeholder'] ?? 'Enter item',
            'add_button_label' => $raw['add_button_label'] ?? 'Add item',
        ];
    }
}

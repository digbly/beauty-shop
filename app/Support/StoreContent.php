<?php

namespace App\Support;

/**
 * Editable storefront copy. A value saved in the customizer wins; otherwise the
 * translated default for the active language is used.
 */
class StoreContent
{
    /**
     * Theme settings holding copy, keyed by name, mapped to their control type.
     */
    public const TEXTS = [
        'announcement' => 'text',
        'hotline_label' => 'text',
        'hero_script_1' => 'text',
        'hero_title_1' => 'text',
        'hero_script_2' => 'text',
        'hero_title_2' => 'text',
        'hero_script_3' => 'text',
        'hero_title_3' => 'text',
        'hero_cta_label' => 'text',
        'policy_title_1' => 'text',
        'policy_text_1' => 'text',
        'policy_title_2' => 'text',
        'policy_text_2' => 'text',
        'policy_title_3' => 'text',
        'policy_text_3' => 'text',
        'policy_title_4' => 'text',
        'policy_text_4' => 'text',
        'view_more_label' => 'text',
        'address' => 'text',
        'contact_button' => 'text',
        'footer_note' => 'text',
    ];

    public static function text(string $key): string
    {
        $value = theme_setting($key);

        return is_string($value) && trim($value) !== ''
            ? $value
            : (string) __('frontend.default_'.$key);
    }

    /**
     * Turn a customizer link (path or absolute URL) into an href.
     */
    public static function link(string $key, string $fallback): string
    {
        $url = (string) (theme_setting($key) ?: $fallback);

        return preg_match('#^(https?:|mailto:|tel:)#i', $url) === 1 ? $url : home_url(ltrim($url, '/'));
    }
}

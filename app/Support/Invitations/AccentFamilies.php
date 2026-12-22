<?php

namespace App\Support\Invitations;

/**
 * For each template that follows the customer's accent colour: its own default accent, and the other colours in the
 * accent's family (the gold / pink tints and shades its CSS, JS and SVG use) that move with it. Generated once
 * from the template files; the CSS carries the original hex as the fallback of `var(--ac-xxxxxx)`, so with the
 * template's own colour nothing changes. See Accent::forTemplate().
 */
class AccentFamilies
{
    public const ALL = [
        'blossom-swing' => ['default' => '#d0668c', 'tints' => ['#d0668c']],
        'green-wedding' => ['default' => '#e2c27d', 'tints' => ['#b8913f', '#c99a45', '#d4a94f', '#e2c27d', '#f0d590', '#f6e2a6', '#ffe9a8']],
        'eternal-vows' => ['default' => '#b08d57', 'tints' => ['#6f5630', '#8a6a35', '#b08d57', '#c98a2a', '#e2cfa6', '#ffd98a']],
        'front-page' => ['default' => '#c2412d', 'tints' => []],
        'golden-hour' => ['default' => '#d4a76a', 'tints' => ['#d4a76a', '#f3c9a8']],
        'kbach-chhouk' => ['default' => '#2f7a5a', 'tints' => ['#2f7a5a']],
        'kbach-meas' => ['default' => '#c9a14a', 'tints' => ['#8a5a24', '#c99f5a', '#c9a14a', '#d8b474', '#e0b85c', '#e8dcc0', '#e9d29e', '#ecdcb9', '#f3dc95', '#ffe3a0']],
        'love-bubble' => ['default' => '#ff7eb6', 'tints' => ['#c0265e', '#ff7eb6']],
        'memory-hall' => ['default' => '#c9a24d', 'tints' => ['#7a5320', '#7a5a22', '#7a5a30', '#8a6527', '#8a6a36', '#8a6a3a', '#8a6a40', '#8b6526', '#9a7230', '#9a7434', '#9c7230', '#a07b45', '#a57b35', '#a77d34', '#a88a5c', '#b49572', '#b89c74', '#c9a24d', '#cbb99c', '#d9c39c', '#dcc7a2', '#e2b866', '#e4d0ad', '#e6c27a', '#e6d2ac', '#e8d6b4', '#f3d38f', '#f4d79a', '#f6d998', '#f6dfa6', '#ffb466', '#ffb86b', '#ffc27a', '#ffc98a', '#ffcf96', '#ffcf99', '#ffd08a', '#ffd38a', '#ffd9a0', '#ffd9a8', '#ffe4ad']],
        'paper-bloom' => ['default' => '#e58f8f', 'tints' => ['#b05b55', '#b4473b', '#e58f8f', '#f4b8b8']],
        'vellum-garden' => ['default' => '#b0654b', 'tints' => ['#b0654b', '#d6aba0']],
        'river-love' => ['default' => '#e8789a', 'tints' => ['#e8789a']],
        'rose-bloom' => ['default' => '#d65f7f', 'tints' => ['#7e1238', '#8a4b4a', '#a8405f', '#cf93a6', '#d65f7f', '#d94f78', '#e8708f', '#f39ab2', '#f590ab', '#ff9fb3']],
        'chrome-bow' => ['default' => '#ff4fa0', 'tints' => ['#d61f4f', '#ff4fa0', '#ff9ad5']],
        // Paper Christmas (christmas/starlight) mixes every tint of its gold from --accent in CSS (color-mix)
        'starlight' => ['default' => '#c9a35a', 'tints' => []],
    ];
}

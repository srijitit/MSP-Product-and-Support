<?php

namespace App\Services;

class QrCodeUrlBuilder
{
    /**
     * @param  array{source?: ?string, utm_source?: ?string, utm_medium?: ?string, utm_campaign?: ?string}  $tags
     */
    public function build(string $customerUrl, array $tags): string
    {
        $parts = parse_url($customerUrl);
        $query = [];

        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        foreach ([
            'src' => $tags['source'] ?? null,
            'utm_source' => $tags['utm_source'] ?? null,
            'utm_medium' => $tags['utm_medium'] ?? null,
            'utm_campaign' => $tags['utm_campaign'] ?? null,
        ] as $key => $value) {
            if (filled($value)) {
                $query[$key] = $value;
            }
        }

        $url = $parts['scheme'].'://'.$parts['host'];

        if (isset($parts['port'])) {
            $url .= ':'.$parts['port'];
        }

        $url .= $parts['path'] ?? '';

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        if (isset($parts['fragment'])) {
            $url .= '#'.$parts['fragment'];
        }

        return $url;
    }
}

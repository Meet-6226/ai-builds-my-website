<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use RuntimeException;

class PublicPageReader
{
    private const MAX_BYTES = 750_000;

    public static function link(?string $url): bool
    {
        if (! $url || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }

        $parts = parse_url($url);

        return $parts && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}$/iD', $parts['host'] ?? '')
            && (! isset($parts['port']) || $parts['port'] === (strtolower($parts['scheme']) === 'https' ? 443 : 80));
    }

    public function read(string $url): string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            [$status, $headers, $body] = $this->request($url);
            if (in_array($status, [301, 302, 303, 307, 308], true) && isset($headers['location'])) {
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($headers['location']));

                continue;
            }

            if ($status < 200 || $status >= 300) {
                throw new RuntimeException('The page declined the request. Paste its public business details as a note.');
            }

            $contentType = strtolower($headers['content-type'] ?? '');
            if (str_starts_with($contentType, 'text/plain')) {
                return $this->clean($body);
            }

            if (! str_starts_with($contentType, 'text/html')) {
                throw new RuntimeException('This link did not return a readable page. Upload the file or paste a note.');
            }

            return $this->html($body);
        }

        throw new RuntimeException('Too many redirects. Paste the full public URL or the business details.');
    }

    private function request(string $url): array
    {
        if (! self::link($url)) {
            throw new RuntimeException('Use a public HTTP or HTTPS URL.');
        }

        $host = parse_url($url, PHP_URL_HOST);
        $port = strtolower(parse_url($url, PHP_URL_SCHEME)) === 'https' ? 443 : 80;
        $addresses = array_column(dns_get_record($host, DNS_A) ?: [], 'ip');
        if ($addresses === []) {
            throw new RuntimeException('No public IPv4 address was found for that host.');
        }

        foreach ($addresses as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                throw new RuntimeException('Use a publicly reachable host.');
            }
        }

        $headers = [];
        $body = '';
        $limited = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => ["{$host}:{$port}:{$addresses[0]}"],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'WebsiteStudio/1.0 (source preview)',
            CURLOPT_HTTPHEADER => ['Accept: text/html, text/plain'],
            CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$headers): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $headers = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $headers[strtolower($name)] = trim($value);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body, &$limited): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    $limited = true;

                    return 0;
                }

                $body .= $chunk;

                return strlen($chunk);
            },
        ]);
        $success = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($success === false && ! $limited) {
            throw new RuntimeException('The link timed out or could not be reached. Paste the relevant details as a note.');
        }

        return [$status, $headers, $body];
    }

    private function html(string $html): string
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $metadata = [];
        foreach ($xpath->query('//title | //meta[@name="description" or @property="og:title" or @property="og:description"] | //script[@type="application/ld+json"]') as $node) {
            $metadata[] = $node->nodeName === 'meta' ? $node->getAttribute('content') : $node->textContent;
        }

        foreach ($xpath->query('//script | //style | //noscript | //template | //svg') as $node) {
            $node->parentNode->removeChild($node);
        }

        $readable = $xpath->query('//main | //body')->item(0);
        foreach ($xpath->query('//br | //p | //div | //li | //h1 | //h2 | //h3 | //section | //td | //tr') as $node) {
            $node->appendChild($document->createTextNode("\n"));
        }

        return $this->clean(implode("\n", $metadata)."\n".($readable?->textContent ?? ''));
    }

    public function clean(string $body): string
    {
        $body = mb_scrub($body, 'UTF-8');
        $body = preg_replace('/[^\P{C}\r\n\t]/u', ' ', $body);
        $body = preg_replace('/[\s\p{Z}]+/u', ' ', $body);

        return trim(mb_substr($body, 0, 14_000));
    }
}

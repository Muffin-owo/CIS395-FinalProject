<?php

function openai_api_key(): string
{
    return getenv('OPENAI_API_KEY') ?: '//input your OpenAPI key in here i will not show this in github';
}

function openai_model(): string
{
    $model = getenv('OPENAI_MODEL') ?: 'gpt-4o-mini';

    if ($model === 'gpt-4-mini' || $model === 'gpt-4 mini') {
        return 'gpt-4o-mini';
    }

    return $model;  
}

function openai_extract_output_text(array $response): string
{
    if (isset($response['output_text']) && is_string($response['output_text'])) {
        return $response['output_text'];
    }

    if (!isset($response['output']) || !is_array($response['output'])) {
        return '';
    }

    foreach ($response['output'] as $item) {
        if (!isset($item['content']) || !is_array($item['content'])) {
            continue;
        }

        foreach ($item['content'] as $content) {
            if (isset($content['text']) && is_string($content['text'])) {
                return $content['text'];
            }
        }
    }

    return '';
}

function openai_decode_json_text(string $text): ?array
{
    $text = trim($text);
    if ($text === '') {
        return null;
    }

    $json = json_decode($text, true);
    if (is_array($json)) {
        return $json;
    }

    if (preg_match('/```(?:json)?\s*(.*?)\s*```/is', $text, $matches)) {
        $json = json_decode(trim($matches[1]), true);
        if (is_array($json)) {
            return $json;
        }
    }

    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start !== false && $end !== false && $end > $start) {
        $json = json_decode(substr($text, $start, $end - $start + 1), true);
        if (is_array($json)) {
            return $json;
        }
    }

    return null;
}

function openai_json_response(string $instructions, string $input, array $schema): array
{
    $api_key = openai_api_key();
    if ($api_key === '') {
        return ['ok' => false, 'error' => 'OPENAI_API_KEY is not configured.'];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP cURL extension is not enabled.'];
    }

    $payload = [
        'model' => openai_model(),
        'instructions' => $instructions,
        'input' => $input,
        'max_output_tokens' => 1500,
        'text' => [
            'format' => [
                'type' => 'json_schema',
                'name' => $schema['name'],
                'strict' => true,
                'schema' => $schema['schema'],
            ],
        ],
    ];

    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $api_key,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
    ]);

    $body = curl_exec($ch);
    $curl_error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        if (stripos($curl_error, 'timed out') !== false) {
            return ['ok' => false, 'error' => 'OpenAI request timed out. Try again, or use a faster OPENAI_MODEL like gpt-5-mini.'];
        }

        return ['ok' => false, 'error' => $curl_error ?: 'OpenAI request failed.'];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'error' => 'OpenAI returned an invalid response.'];
    }

    if ($status < 200 || $status >= 300) {
        $message = $decoded['error']['message'] ?? 'OpenAI request failed.';
        return ['ok' => false, 'error' => $message];
    }

    if (($decoded['status'] ?? '') === 'incomplete') {
        $reason = $decoded['incomplete_details']['reason'] ?? 'unknown reason';
        return ['ok' => false, 'error' => 'OpenAI response was incomplete: ' . $reason . '. Try again with a shorter food name/search.'];
    }

    $text = openai_extract_output_text($decoded);
    $json = openai_decode_json_text($text);
    if (!is_array($json)) {
        $preview = trim(preg_replace('/\s+/', ' ', $text));
        if ($preview === '') {
            $preview = 'empty response text';
        }

        return ['ok' => false, 'error' => 'OpenAI did not return valid JSON. Response preview: ' . substr($preview, 0, 180)];
    }

    return ['ok' => true, 'data' => $json];
}

function ai_food_details(string $food_name, array $available_tags): array
{
    $tag_names = array_values(array_map(function ($tag) {
        return $tag['tag_name'];
    }, $available_tags));

    $schema = [
        'name' => 'food_details',
        'schema' => [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'estimated_market_price' => ['type' => ['number', 'null']],
                'suggested_selling_price' => ['type' => ['number', 'null']],
                'calories' => ['type' => ['number', 'null']],
                'protein' => ['type' => ['number', 'null']],
                'fat' => ['type' => ['number', 'null']],
                'carbohydrates' => ['type' => ['number', 'null']],
                'fiber' => ['type' => ['number', 'null']],
                'sugar' => ['type' => ['number', 'null']],
                'sodium' => ['type' => ['number', 'null']],
                'vitamin_a' => ['type' => ['number', 'null']],
                'vitamin_c' => ['type' => ['number', 'null']],
                'calcium' => ['type' => ['number', 'null']],
                'iron' => ['type' => ['number', 'null']],
                'tags' => [
                    'type' => 'array',
                    'items' => ['type' => 'string', 'enum' => $tag_names],
                ],
            ],
            'required' => [
                'estimated_market_price',
                'suggested_selling_price',
                'calories',
                'protein',
                'fat',
                'carbohydrates',
                'fiber',
                'sugar',
                'sodium',
                'vitamin_a',
                'vitamin_c',
                'calcium',
                'iron',
                'tags',
            ],
        ],
    ];

    $instructions = 'You help BMCC students list affordable food. Estimate values for one normal serving or one listed unit. For estimated_market_price, use a realistic normal retail/cafeteria price in USD near a NYC college campus, not a restaurant delivery price and not a luxury price. If the food name is too vague to price, use null. suggested_selling_price must be affordable: at most 70% of estimated_market_price, rounded to a common student-friendly price ending in .00, .25, .50, or .99. Choose only dietary tags that clearly match. Return conservative approximate nutrition values, and use null for nutrients that cannot be reasonably estimated.';
    $input = "Food name: {$food_name}\nLocation context: BMCC campus / lower Manhattan student food exchange\nAvailable tags: " . implode(', ', $tag_names);

    return openai_json_response($instructions, $input, $schema);
}

function ai_search_intent(string $query, array $available_tags): array
{
    $tag_names = array_values(array_map(function ($tag) {
        return $tag['tag_name'];
    }, $available_tags));

    $schema = [
        'name' => 'food_search_intent',
        'schema' => [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'keywords' => ['type' => 'array', 'items' => ['type' => 'string']],
                'tags' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $tag_names]],
                'max_price' => ['type' => ['number', 'null']],
                'min_price' => ['type' => ['number', 'null']],
                'min_protein' => ['type' => ['number', 'null']],
                'max_calories' => ['type' => ['number', 'null']],
                'expires_before' => ['type' => ['string', 'null']],
                'sort' => ['type' => 'string', 'enum' => ['newest', 'price_low', 'expires_soon']],
            ],
            'required' => [
                'keywords',
                'tags',
                'max_price',
                'min_price',
                'min_protein',
                'max_calories',
                'expires_before',
                'sort',
            ],
        ],
    ];

    $today = date('Y-m-d');
    $instructions = 'Convert a student food search into filters for the BMCC Food Market. Interpret phrases like cheap, under $8, high protein, vegan, halal, and expires today. Use YYYY-MM-DD for expires_before. If no sort is implied, use newest.';
    $input = "Today: {$today}\nAvailable tags: " . implode(', ', $tag_names) . "\nSearch: {$query}";

    return openai_json_response($instructions, $input, $schema);
}

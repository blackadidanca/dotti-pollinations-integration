<?php
/*
 * Dotti x Pollinations: the integration excerpt.
 *
 * This is the complete brain-call function from Dotti's production endpoint
 * (dotti-chat-api.php, live on dancamedia.danca.world), published verbatim
 * as verification evidence for the Pollinations app showcase submission
 * (pollinations/pollinations issue #21927).
 *
 * How it works:
 * - The browser widget talks only to our own server-side endpoint.
 * - The endpoint loads the Pollinations secret key from a private config
 *   file stored OUTSIDE the web root (domains/danca.world/private/), so
 *   the key is never sent to the browser and never appears in page source.
 * - The endpoint calls https://gen.pollinations.ai/v1/chat/completions
 *   with the model alias "openai" and the key as a Bearer header.
 * - The secrets file itself is not in this repo and contains no code,
 *   only the key values.
 */

// Shared brain call. Returns ['reply' => text] or ['fail' => code].
// Pass $sys to override the default Dotti system prompt (e.g. translation).
function dotti_brain($messages, $sys = null) {
    global $system;
    array_unshift($messages, ['role' => 'system', 'content' => $sys === null ? $system : $sys]);

    $payload = json_encode([
        'model' => 'openai',
        'messages' => $messages,
        'max_tokens' => 300,
    ]);

    // Optional API key from a server-side config file (never sent to the browser).
    $apiKey = '';
    $secretsFile = '/home/u839719725/domains/danca.world/private/dotti-secrets.php';
    if (is_file($secretsFile)) {
        $cfg = include $secretsFile;
        if (is_array($cfg) && isset($cfg['pollinations_key'])) {
            $apiKey = trim((string)$cfg['pollinations_key']);
        }
    }
    $headers = ['Content-Type: application/json'];
    if ($apiKey !== '') {
        $headers[] = 'Authorization: Bearer ' . $apiKey;
    }

    $resp = false; $code = 0;
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init('https://gen.pollinations.ai/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $resp) break;
        if ($attempt === 0) usleep(800000);
    }

    if ($code !== 200 || !$resp) {
        // Upstream failure: answer in her voice so it reads as her, not as a crash.
        // 402 means the pollen balance is empty (refills hourly: safe to say so).
        // 401/403 usually mean a bad or revoked key (never refills on its own:
        // do NOT promise an hourly refill there).
        if ($code === 402) {
            return ['reply' => "¿Qué xopá? Dotti's out of breath, no pollen left in the tank. Dame un momentito, the team refills me every hour."];
        }
        if ($code === 401 || $code === 403) {
            return ['reply' => "¿Qué xopá? Dotti's dizzy, my connection to the brain just cut out. Dame un momentito, the team is on it."];
        }
        return ['fail' => 502];
    }

    $j = json_decode($resp, true);
    $text = '';
    if (is_array($j) && isset($j['choices'][0]['message']['content'])) {
        $text = (string)$j['choices'][0]['message']['content'];
    }
    // Defensive: her law forbids em dashes, strip any the model sneaks in.
    $text = str_replace("\u{2014}", ',', $text);
    $text = str_replace("\u{2013}", '-', $text);

    return ['reply' => trim($text)];
}

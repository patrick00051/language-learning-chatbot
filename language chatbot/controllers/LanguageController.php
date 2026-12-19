<?php
// ===== LANGUAGES PAGE =====

// Get languages enabled in Admin Chatbot Settings.
function chatbotEnabledLanguageNames(): array {
    $settings = (new ChatbotSettings())->getSettings();
    $enabled = [];

    foreach (($settings["languages"] ?? []) as $language) {
        if (is_array($language) && !empty($language["on"])) {
            $enabled[] = strtolower(trim($language["name"] ?? ""));
        }
    }

    return $enabled;
}

// Get levels enabled in Admin Chatbot Settings.
function chatbotEnabledLevels(): array {
    $settings = (new ChatbotSettings())->getSettings();
    $enabled = [];

    foreach (($settings["levels"] ?? []) as $level) {
        if (is_array($level) && !empty($level["on"])) {
            $enabled[] = $level["name"] ?? "";
        }
    }

    return $enabled;
}


// GET /api/languages
function languageIndex() {
    requireRole(["student", "tutor"]);

    $enabledLanguages = chatbotEnabledLanguageNames();
    $enabledLevels = chatbotEnabledLevels();

    $list = [];

    foreach (getAllLanguages() as $l) {
        if (!in_array(strtolower(trim($l["name"])), $enabledLanguages, true)) {
            continue;
        }

        $list[] = [
            "code"   => $l["code"],
            "name"   => $l["name"],
            "native" => $l["native_name"],
            "rtl"    => (bool) $l["is_rtl"],
            "levels" => $enabledLevels
        ];
    }

    sendJson($list);
}


// GET /api/student/languages
function languageMine() {
    $user = requireRole(["student", "tutor"]);

    $current = null;
    $levels = [];

    foreach (getPathsByUser($user["id"]) as $p) {
        $levels[$p["code"]] = $p["level"];

        if ($p["is_current"]) {
            $current = $p["code"];
        }
    }

    sendJson([
        "current" => $current,
        "levels" => (object) $levels
    ]);
}


// PUT /api/student/languages/{code}
function languageSetLevel($code) {
    $user = requireRole(["student", "tutor"]);

    $body = readJsonBody();
    $level = $body["level"] ?? "";

    $enabledLevels = chatbotEnabledLevels();

    if (!in_array($level, $enabledLevels, true)) {
        sendJson(["error" => "This level is currently unavailable."], 400);
    }

    $language = getLanguageByCode($code);

    if (!$language) {
        sendJson(["error" => "Language not found."], 404);
    }

    $enabledLanguages = chatbotEnabledLanguageNames();

    if (!in_array(strtolower(trim($language["name"])), $enabledLanguages, true)) {
        sendJson(["error" => "This language is currently unavailable."], 403);
    }

    setPathLevel($user["id"], $language["id"], $level);

    sendJson([
        "saved" => true,
        "code" => $code,
        "level" => $level
    ]);
}


// PUT /api/student/current-language
function languageSetCurrent() {
    $user = requireRole(["student", "tutor"]);

    $body = readJsonBody();
    $code = $body["code"] ?? "";

    $language = getLanguageByCode($code);

    if (!$language) {
        sendJson(["error" => "Language not found."], 404);
    }

    $enabledLanguages = chatbotEnabledLanguageNames();

    if (!in_array(strtolower(trim($language["name"])), $enabledLanguages, true)) {
        sendJson(["error" => "This language is currently unavailable."], 403);
    }

    if (!setCurrentPath($user["id"], $language["id"])) {
        sendJson(["error" => "Could not save the language."], 500);
    }

    sendJson([
        "saved" => true,
        "current" => $code
    ]);
}

<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/comfyui-client.php';

$type = $_GET['type'] ?? 'image';

try {
    // 1) Fetch OpenRouter models
    $modality = ($type === 'video') ? 'video' : (($type === 'audio') ? 'audio' : 'image');
    
    $ch = curl_init(OPENROUTER_BASE_URL . '/models?output_modalities=' . $modality . '&order=pricing-low-to-high');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
        ],
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $openrouterModels = [];
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if (isset($result['data']) && is_array($result['data'])) {
            foreach ($result['data'] as $model) {
                $openrouterModels[] = [
                    'id' => $model['id'],
                    'name' => $model['name'] ?? $model['id'],
                    'pricing' => $model['pricing'] ?? null,
                    'provider' => 'openrouter',
                ];
            }
        }
    }

    // 2) Fetch ComfyUI local models and filter by requested type
    $comfyuiModels = [];
    if (defined('COMFYUI_BASE_URL')) {
        $modelsFromComfy = comfyuiGetModels();
        if (!empty($modelsFromComfy)) {
            // Filter by model_type: only show image models for image mode, video for video mode
            foreach ($modelsFromComfy as $m) {
                $mType = $m['model_type'] ?? 'image';
                if ($mType === $type) {
                    $comfyuiModels[] = $m;
                }
            }
        }
    }

    // 3) Fallback: if no OpenRouter models, use defaults
    if (empty($openrouterModels)) {
        $openrouterModels = getDefaultModels($type);
    }

    // 4) Merge both sources with ComfyUI first (local is faster)
    $allModels = array_merge($comfyuiModels, $openrouterModels);

    echo json_encode(['data' => $allModels, 'source' => 'merged', 'comfyui_count' => count($comfyuiModels)]);

} catch (Exception $e) {
    // On error, try ComfyUI only + fallback
    $comfyuiModels = [];
    if (defined('COMFYUI_BASE_URL')) {
        $allComfy = comfyuiGetModels();
        foreach ($allComfy as $m) {
            if (($m['model_type'] ?? 'image') === $type) {
                $comfyuiModels[] = $m;
            }
        }
    }
    $defaults = getDefaultModels($type);
    $allModels = array_merge($comfyuiModels, $defaults);
    echo json_encode(['data' => $allModels, 'source' => 'fallback']);
}

function getDefaultModels($type) {
    if ($type === 'video') {
        return [
            ['id' => 'google/veo-3.1-fast', 'name' => 'Google: Veo 3.1 Fast', 'provider' => 'openrouter'],
            ['id' => 'google/veo-3.1-lite', 'name' => 'Google: Veo 3.1 Lite', 'provider' => 'openrouter'],
            ['id' => 'google/veo-3.1', 'name' => 'Google: Veo 3.1', 'provider' => 'openrouter'],
            ['id' => 'kwaivgi/kling-v3.0-pro', 'name' => 'Kling: Video v3.0 Pro', 'provider' => 'openrouter'],
            ['id' => 'kwaivgi/kling-v3.0-std', 'name' => 'Kling: Video v3.0 Standard', 'provider' => 'openrouter'],
            ['id' => 'kwaivgi/kling-video-o1', 'name' => 'Kling: Video O1', 'provider' => 'openrouter'],
            ['id' => 'minimax/hailuo-2.3', 'name' => 'MiniMax: Hailuo 2.3', 'provider' => 'openrouter'],
            ['id' => 'bytedance/seedance-2.0', 'name' => 'ByteDance: Seedance 2.0', 'provider' => 'openrouter'],
            ['id' => 'bytedance/seedance-2.0-fast', 'name' => 'ByteDance: Seedance 2.0 Fast', 'provider' => 'openrouter'],
            ['id' => 'alibaba/wan-2.7', 'name' => 'Alibaba: Wan 2.7', 'provider' => 'openrouter'],
            ['id' => 'alibaba/wan-2.6', 'name' => 'Alibaba: Wan 2.6', 'provider' => 'openrouter'],
            ['id' => 'openai/sora-2-pro', 'name' => 'OpenAI: Sora 2 Pro', 'provider' => 'openrouter'],
        ];
    } elseif ($type === 'audio') {
        return [
            ['id' => 'google/lyria-3-clip-preview', 'name' => 'Google: Lyria 3 Clip Preview (30s clips)', 'provider' => 'openrouter'],
            ['id' => 'google/lyria-3-pro-preview', 'name' => 'Google: Lyria 3 Pro Preview (full songs)', 'provider' => 'openrouter'],
            ['id' => 'openai/gpt-audio-mini', 'name' => 'OpenAI: GPT Audio Mini (cost-efficient)', 'provider' => 'openrouter'],
            ['id' => 'openai/gpt-audio', 'name' => 'OpenAI: GPT Audio (full)', 'provider' => 'openrouter'],
            ['id' => 'openai/gpt-4o-audio-preview', 'name' => 'OpenAI: GPT-4o Audio Preview', 'provider' => 'openrouter'],
        ];
    } else {
        return [
            ['id' => 'openai/gpt-5-image', 'name' => 'OpenAI: GPT-5 Image', 'provider' => 'openrouter'],
            ['id' => 'openai/gpt-5.4-image-2', 'name' => 'OpenAI: GPT-5.4 Image 2', 'provider' => 'openrouter'],
            ['id' => 'openai/gpt-5-image-mini', 'name' => 'OpenAI: GPT-5 Image Mini', 'provider' => 'openrouter'],
            ['id' => 'google/gemini-2.5-flash-image', 'name' => 'Google: Nano Banana (Gemini 2.5 Flash Image)', 'provider' => 'openrouter'],
            ['id' => 'google/gemini-3.1-flash-image-preview', 'name' => 'Google: Nano Banana 2 (Gemini 3.1 Flash Image Preview)', 'provider' => 'openrouter'],
            ['id' => 'google/gemini-3-pro-image-preview', 'name' => 'Google: Nano Banana Pro (Gemini 3 Pro Image Preview)', 'provider' => 'openrouter'],
            ['id' => 'bytedance-seed/seedream-4.5', 'name' => 'ByteDance Seed: Seedream 4.5', 'provider' => 'openrouter'],
            ['id' => 'sourceful/riverflow-v2-fast', 'name' => 'Sourceful: Riverflow V2 Fast', 'provider' => 'openrouter'],
            ['id' => 'sourceful/riverflow-v2-pro', 'name' => 'Sourceful: Riverflow V2 Pro', 'provider' => 'openrouter'],
            ['id' => 'black-forest-labs/flux.2-pro', 'name' => 'Black Forest Labs: FLUX.2 Pro', 'provider' => 'openrouter'],
            ['id' => 'black-forest-labs/flux.2-klein-4b', 'name' => 'Black Forest Labs: FLUX.2 Klein 4B', 'provider' => 'openrouter'],
            ['id' => 'black-forest-labs/flux.2-max', 'name' => 'Black Forest Labs: FLUX.2 Max', 'provider' => 'openrouter'],
        ];
    }
}

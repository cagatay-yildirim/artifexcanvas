<?php
/**
 * ComfyUI API Client
 * Handles communication with a local ComfyUI instance.
 * Provides workflow builders for image, video, and audio generation.
 */

require_once __DIR__ . '/../config.php';

/**
 * Check if a model ID indicates a ComfyUI model.
 */
function isComfyUIModel($model) {
    return strpos($model, COMFYUI_MODEL_PREFIX) === 0;
}

/**
 * Extract the actual ComfyUI model name from a prefixed ID.
 * Handles both formats:
 *   "comfyui/checkpoint::flux1-schnell-fp8.safetensors" → "flux1-schnell-fp8.safetensors"
 *   "comfyui/unet::flux1-dev-fp8.safetensors" → "flux1-dev-fp8.safetensors"
 *   "
 *   "comfyui/sdxl-turbo" → "sdxl-turbo" (legacy)
 */
function comfyuiModelName($model) {
    // Remove prefix
    $name = preg_replace('#^' . preg_quote(COMFYUI_MODEL_PREFIX, '#') . '#', '', $model);
    // Strip the format:: prefix if present
    $name = preg_replace('/^(checkpoint|unet)::/', '', $name);
    return $name;
}

/**
 * Get model-specific workflow config overrides by matching the model filename
 * against keys in COMFYUI_MODEL_CONFIGS (partial, case-insensitive match).
 *
 * @param string $modelName Raw model filename (e.g. "z_image_turbo_bf16.safetensors")
 * @return array Associative array of overrides (empty if no match)
 */
function comfyuiGetModelConfig($modelName) {
    $configsJson = defined('COMFYUI_MODEL_CONFIGS') ? COMFYUI_MODEL_CONFIGS : '[]';
    $configs = json_decode($configsJson, true) ?: [];
    $lowerName = strtolower($modelName);

    // Try exact match first (strip extension)
    $baseName = preg_replace('/\.(safetensors|ckpt|pt)$/i', '', $lowerName);
    if (isset($configs[$baseName])) {
        return $configs[$baseName];
    }

    // Fall back to partial match — first key that appears in the filename wins
    foreach ($configs as $key => $cfg) {
        if (strpos($lowerName, strtolower($key)) !== false) {
            return $cfg;
        }
    }

    return [];
}

/**
 * Ping ComfyUI to check if it's running.
 * @return bool
 */
function comfyuiPing() {
    $ch = curl_init(COMFYUI_BASE_URL . '/system_stats');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $httpCode === 200;
}

/**
 * Get list of available ComfyUI models — checkpoints and diffusion models.
 * Uses standard ComfyUI /object_info/ endpoints to discover available models.
 * Auto-detects model type: 'image' for SD/FLUX, 'video' for LTX/AnimateDiff/SVD etc.
 *
 * Only keeps TWO model families:
 *   - CheckpointLoaderSimple → classic SD checkpoints (always image)
 *   - UNETLoader → diffusion models (FLUX, LTX Video, SD3 — auto-detects image/video)
 * @return array
 */
function comfyuiGetModels() {
    $models = [];

    // 1) Checkpoints (SD1.5, SDXL, FLUX Turbo, etc.) — always image
    $checkpoints = comfyuiFetchModelList('CheckpointLoaderSimple', 'ckpt_name', 'checkpoint', 'image');
    $checkpointRawNames = [];
    foreach ($checkpoints as $c) {
        $models[] = $c;
        // Extract raw filename from ID (after the last ::)
        $parts = explode('::', $c['id']);
        $checkpointRawNames[] = end($parts);
    }

    // 2) UNET / diffusion models — exclude any UNET whose checkpoint counterpart exists
    //    (checkpoint models bundle CLIP+VAE internally — you can't use UNET path for them)
    $unets = comfyuiFetchModelList('UNETLoader', 'unet_name', 'unet', null);
    foreach ($unets as $u) {
        $parts = explode('::', $u['id']);
        $unetRawName = end($parts);
        if (!in_array($unetRawName, $checkpointRawNames)) {
            $models[] = $u;
        }
    }

    return $models;
}

/**
 * Helper: fetch a list of model names from a ComfyUI object_info endpoint.
 *
 * @param string $nodeType The ComfyUI node class type (e.g. 'CheckpointLoaderSimple')
 * @param string $field   The input field that holds the model list (e.g. 'ckpt_name')
 * @param string $format  The model format tag ('checkpoint' or 'unet')
 * @param string|null $forcedType Force 'image' or 'video'; null = auto-detect from name
 * @return array
 */
function comfyuiFetchModelList($nodeType, $field, $format, $forcedType = null) {
    $ch = curl_init(COMFYUI_BASE_URL . '/object_info/' . $nodeType);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return [];

    $data = json_decode($response, true);
    if (!is_array($data)) return [];

    // Navigate to the field list — structure varies between ComfyUI versions
    $names = [];
    if (isset($data[$nodeType]['input']['required'][$field][0])) {
        $names = $data[$nodeType]['input']['required'][$field][0];
    } elseif (isset($data['input']['required'][$field][0])) {
        $names = $data['input']['required'][$field][0];
    }

    $results = [];
    foreach ($names as $name) {
        if (empty($name)) continue;
        $displayName = preg_replace('/\.(safetensors|ckpt|pt)$/i', '', basename($name));

        // Determine model type
        $modelType = $forcedType;
        if ($modelType === null) {
            $modelType = comfyuiDetectModelType($name);
        }

        $results[] = [
            'id' => COMFYUI_MODEL_PREFIX . $format . '::' . $name,
            'name' => $displayName,
            'provider' => 'comfyui',
            'format' => $format,
            'model_type' => $modelType,
        ];
    }
    return $results;
}

/**
 * Auto-detect model type from its filename.
 * Returns 'video' for known video models, 'image' otherwise.
 */
function comfyuiDetectModelType($name) {
    $lower = strtolower($name);

    // Video model keywords
    $videoKeywords = ['ltx', 'animatediff', 'svd', 'stable-video', 'video', 'frame', 'mochi',
                      'cogvideo', 'kling', 'veo', 'wan', 'veo', 'wan', 'hailuo', 'seedance'];

    foreach ($videoKeywords as $kw) {
        if (strpos($lower, $kw) !== false) {
            return 'video';
        }
    }

    return 'image';
}

/**
 * Detect whether a ComfyUI model ID uses UNET format (FLUX diffusers etc.).
 */
function comfyuiIsUnetModel($model) {
    return preg_match('#^' . preg_quote(COMFYUI_MODEL_PREFIX, '#') . 'unet::#', $model) === 1;
}

/**
 * Fetch available CLIP model names from ComfyUI's CLIPLoader or DualCLIPLoader node.
 * @param string $nodeType 'CLIPLoader' or 'DualCLIPLoader'
 * @return array List of CLIP model filenames
 */
function comfyuiGetClipModels($nodeType = 'CLIPLoader') {
    $ch = curl_init(COMFYUI_BASE_URL . '/object_info/' . $nodeType);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return [];

    $data = json_decode($response, true);
    if (!is_array($data)) return [];

    // DualCLIPLoader or DualCLIPLoader can have 'clip_name' or 'clip_name1'/'clip_name2' fields
    $names = [];
    if (isset($data[$nodeType]['input']['required']['clip_name'][0])) {
        $names = $data[$nodeType]['input']['required']['clip_name'][0];
    }
    // DualCLIPLoader has clip_name1 and clip_name2
    if (isset($data[$nodeType]['input']['required']['clip_name1'][0])) {
        $names = $data[$nodeType]['input']['required']['clip_name1'][0];
    }
    if (empty($names) && isset($data['input']['required']['clip_name'][0])) {
        $names = $data['input']['required']['clip_name'][0];
    }
    if (empty($names) && isset($data['input']['required']['clip_name1'][0])) {
        $names = $data['input']['required']['clip_name1'][0];
    }
    return $names;
}

/**
 * Pick the best CLIP model for a given workflow type.
 * For FLUX: prefers T5XXL-based models (3584-dim) from DualCLIPLoader.
 * For SD/SD3: prefers standard CLIP models from CLIPLoader.
 *
 * @param string $workflowType 'flux' or 'sd'
 * @return string CLIP model filename
 */
function comfyuiPickClipModel($workflowType) {
    $available = [];
    if ($workflowType === 'flux') {
        $available = comfyuiGetClipModels('DualCLIPLoader');
    } elseif ($workflowType === 'gemma3') {
        // Gemma-based text encoder — uses CLIPLoader with "lumina2" type
        $available = comfyuiGetClipModels('CLIPLoader');
    } elseif ($workflowType === 'qwen3') {
        $available = comfyuiGetClipModels('DualCLIPLoader');
        // Fall back to CLIPLoader if DualCLIPLoader node not available
        if (empty($available)) {
            $available = comfyuiGetClipModels('CLIPLoader');
        }
    } elseif ($workflowType === 'qwen_image') {
        // Qwen Image text encoder — uses CLIPLoader with "qwen_image" type
        $available = comfyuiGetClipModels('CLIPLoader');
    }
    if (empty($available)) {
        $available = comfyuiGetClipModels('CLIPLoader');
    }
    if (empty($available)) {
        // Fallback to config default
        return COMFYUI_CLIP_MODEL;
    }

    if ($workflowType === 'flux') {
        // FLUX needs T5XXL-based CLIP (3584-dim output)
        // Prefer models with "t5", "xxl", "flux", "flan" in name
        $fluxKeywords = ['t5', 'xxl', 'flux', 'flan'];
        foreach ($available as $name) {
            $lower = strtolower($name);
            foreach ($fluxKeywords as $kw) {
                if (strpos($lower, $kw) !== false) {
                    return $name;
                }
            }
        }
        // No T5 found — return the first available
        return $available[0];
    }

    if ($workflowType === 'gemma3') {
        // Gemma3: prefer models with "gemma" in name
        foreach ($available as $name) {
            if (strpos(strtolower($name), 'gemma') !== false) {
                return $name;
            }
        }
        return $available[0];
    }

    if ($workflowType === 'qwen3' || $workflowType === 'qwen_image') {
        // Qwen3: prefer models with "qwen" in name
        foreach ($available as $name) {
            if (strpos(strtolower($name), 'qwen') !== false) {
                return $name;
            }
        }
        return $available[0];
    }

    // For SD/SD3: prefer standard CLIP models, avoid T5XXL
    $sdKeywords = ['clip_l', 'clip_g', 'sd3', 'open_clip'];
    foreach ($available as $name) {
        $lower = strtolower($name);
        foreach ($sdKeywords as $kw) {
            if (strpos($lower, $kw) !== false) {
                return $name;
            }
        }
    }
    return $available[0];
}

/**
 * Queue a prompt on ComfyUI.
 * @param array $workflow The workflow node graph
 * @return string|false prompt_id on success, false on failure
 */
function comfyuiQueuePrompt($workflow) {
    set_time_limit(0); // Allow long-running ComfyUI operations
    $ch = curl_init(COMFYUI_BASE_URL . '/prompt');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['prompt' => $workflow]),
        CURLOPT_TIMEOUT => 300,
        CURLOPT_CONNECTTIMEOUT => 60,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200 || $curlError) {
        return false;
    }

    $result = json_decode($response, true);
    return $result['prompt_id'] ?? false;
}

/**
 * Get history for a prompt (status + output info).
 * @param string $promptId
 * @return array|null
 */
function comfyuiGetHistory($promptId) {
    $ch = curl_init(COMFYUI_BASE_URL . '/history/' . $promptId);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return null;

    $result = json_decode($response, true);
    return $result[$promptId] ?? null;
}

/**
 * Download an output file from ComfyUI.
 * @param string $filename
 * @param string $subfolder
 * @param string $type 'output' or 'temp'
 * @return string|false Binary data or false
 */
function comfyuiGetOutput($filename, $subfolder = '', $type = 'output') {
    $url = COMFYUI_BASE_URL . '/view?filename=' . urlencode($filename) . '&type=' . urlencode($type);
    if ($subfolder) {
        $url .= '&subfolder=' . urlencode($subfolder);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
    ]);
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200 && !empty($data)) ? $data : false;
}

/**
 * Build an image generation workflow for ComfyUI.
 * Adapts to model type (SDXL, FLUX, SD1.5, UNET) based on model name keywords.
 *
 * @param string $prompt The positive prompt
 * @param string $model Full model ID (e.g. "comfyui/checkpoint::sdxl-turbo" or "comfyui/unet::flux-dev.safetensors")
 * @param array $params Extra parameters
 * @return array ComfyUI workflow node graph
 */
function comfyuiBuildImageWorkflow($prompt, $model, $params = []) {
    $modelName = comfyuiModelName($model);
    $isUnet = comfyuiIsUnetModel($model);
    $negativePrompt = $params['negative_prompt'] ?? 'ugly, blurry, low quality, distorted, deformed';
    $width = intval($params['width'] ?? 1024);
    $height = intval($params['height'] ?? 1024);
    $seed = intval($params['seed'] ?? time());

    $modelLower = strtolower($modelName);

    // --- Load model-specific config overrides ---
    $modelCfg = comfyuiGetModelConfig($modelName);

    // Determine weight_dtype
    $weightDtype = $modelCfg['weight_dtype'] ?? 'default';

    // Determine steps (order: param > model config > default)
    $steps = intval($params['steps'] ?? ($modelCfg['steps'] ?? 20));

    // Determine cfg (order: param > model config > default)
    $cfg = floatval($params['cfg'] ?? ($modelCfg['cfg'] ?? 7.0));

    // Determine sampler (order: param > model config > default)
    $samplerName = $params['sampler'] ?? ($modelCfg['sampler'] ?? 'euler');

    // Determine scheduler (order: param > model config > default)
    $scheduler = $params['scheduler'] ?? ($modelCfg['scheduler'] ?? 'normal');

    // Clip settings from config
    $clipType = $modelCfg['clip_type'] ?? '';       // 'flux', 'gemma3', 'sdxl', etc.
    $clipModel = $modelCfg['clip_model'] ?? '';       // override CLIP model filename
    $vaeModel = $modelCfg['vae_model'] ?? '';         // override VAE model filename

    // Fallback detection for backwards compatibility
    $isFlux = (strpos($modelLower, 'flux') !== false);
    $isGemma = ($clipType === 'gemma3') || (strpos($modelLower, 'gemma') !== false) || (strpos($modelLower, 'lumina') !== false);
    $isQwen = ($clipType === 'qwen_image') || (strpos($modelLower, 'qwen') !== false) || (strpos($modelLower, 'anisee') !== false) || (strpos($modelLower, 'anima') !== false);
    $isSDXL = ($clipType === 'sdxl') || (!$isFlux && !$isGemma && !$isQwen && (strpos($modelLower, 'sdxl') !== false || strpos($modelLower, 'xl') !== false));

    // Allow model_format override in config — forces UNET path for models listed as
    // checkpoints but without bundled CLIP/VAE (e.g. anisee, Anima-based models)
    if (($modelCfg['model_format'] ?? '') === 'unet') {
        $isUnet = true;
    }
    
    // Flag: checkpoint model that needs separate CLIP/VAE nodes (no bundled CLIP/VAE)
    $checkpointNoClipVae = ($modelCfg['checkpoint_no_clip_vae'] ?? false) && !$isUnet;

    // === UNET-based models (FLUX diffusers, SD3, Lumina2, LTX Video, etc.) ===
    if ($isUnet) {
        $workflow = [];

        // KSampler
        $workflow["3"] = [
            "class_type" => "KSampler",
            "inputs" => [
                "seed" => $seed,
                "steps" => $steps,
                "cfg" => $cfg,
                "sampler_name" => $samplerName,
                "scheduler" => $scheduler,
                "denoise" => 1.0,
                "model" => ["10", 0],
                "positive" => ["6", 0],
                "negative" => ["7", 0],
                "latent_image" => ["5", 0],
            ],
        ];

        // UNETLoader with model-specific weight_dtype
        $workflow["10"] = [
            "class_type" => "UNETLoader",
            "inputs" => [
                "unet_name" => $modelName,
                "weight_dtype" => $weightDtype,
            ],
        ];

        // CLIP loader — model-specific
        if ($isGemma) {
            // Gemma2/3-based text encoder (for Lumina2 etc.)
            // Uses CLIPLoader with "lumina2" type
            $gemmaClip = $clipModel ?: comfyuiPickClipModel('gemma3');
            $workflow["4"] = [
                "class_type" => "CLIPLoader",
                "inputs" => [
                    "clip_name" => $gemmaClip,
                    "type" => "lumina2",
                ],
            ];
        } elseif ($isQwen) {
            // Qwen-based text encoder (for AniSee / Anima-based models)
            // Uses CLIPLoader with "qwen_image" type
            $qwenClip = $clipModel ?: comfyuiPickClipModel('qwen_image');
            $workflow["4"] = [
                "class_type" => "CLIPLoader",
                "inputs" => [
                    "clip_name" => $qwenClip,
                    "type" => "qwen_image",
                ],
            ];
        } elseif ($isFlux) {
            $fluxClip = $clipModel ?: comfyuiPickClipModel('flux');
            $workflow["4"] = [
                "class_type" => "DualCLIPLoader",
                "inputs" => [
                    "clip_name1" => $fluxClip,
                    "clip_name2" => $fluxClip,
                    "type" => "flux",
                ],
            ];
        } else {
            $sdClip = $clipModel ?: comfyuiPickClipModel('sd');
            $workflow["4"] = [
                "class_type" => "CLIPLoader",
                "inputs" => [
                    "clip_name" => $sdClip,
                    "type" => "stable_diffusion",
                ],
            ];
        }

        // Empty latent
        $workflow["5"] = [
            "class_type" => "EmptyLatentImage",
            "inputs" => [
                "width" => $width,
                "height" => $height,
                "batch_size" => 1,
            ],
        ];

        // Positive prompt
        $workflow["6"] = [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => $prompt,
                "clip" => ["4", 0],
            ],
        ];

        // Negative prompt
        $workflow["7"] = [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => $negativePrompt,
                "clip" => ["4", 0],
            ],
        ];

        // VAE Decode
        $effectiveVae = $vaeModel ?: (defined('COMFYUI_VAE_MODEL') ? COMFYUI_VAE_MODEL : '');
        if ($effectiveVae) {
            $workflow["11"] = [
                "class_type" => "VAELoader",
                "inputs" => ["vae_name" => $effectiveVae],
            ];
            $workflow["8"] = [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["3", 0],
                    "vae" => ["11", 0],
                ],
            ];
        } else {
            $workflow["8"] = [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["3", 0],
                    "vae" => ["4", 0],
                ],
            ];
        }

        // SaveImage
        $workflow["9"] = [
            "class_type" => "SaveImage",
            "inputs" => [
                "filename_prefix" => "ai_generated",
                "images" => ["8", 0],
            ],
        ];

        return $workflow;
    }

    // === Checkpoint-based models (SD1.5, SDXL, Turbo, FLUX ckpt, etc.) ===
    // (model config overrides for steps/cfg/sampler/scheduler already applied above)
    if ($isFlux) {
        // FLUX checkpoint workflow: uses recommended config from overrides or defaults
        // Handle models without bundled CLIP/VAE (checkpointNoClipVae)
        $fluxClipNodeId = $checkpointNoClipVae ? "12" : "4";
        $fluxClipSlot = $checkpointNoClipVae ? 0 : 1;
        $fluxVaeNodeId = $checkpointNoClipVae ? "13" : "4";
        $fluxVaeSlot = $checkpointNoClipVae ? 0 : 2;

        $workflow = [
            "3" => [
                "class_type" => "KSampler",
                "inputs" => [
                    "seed" => $seed,
                    "steps" => $steps,
                    "cfg" => $cfg,
                    "sampler_name" => $samplerName,
                    "scheduler" => $scheduler,
                    "denoise" => 1.0,
                    "model" => ["4", 0],
                    "positive" => ["6", 0],
                    "negative" => ["7", 0],
                    "latent_image" => ["5", 0],
                ],
            ],
            "4" => [
                "class_type" => "CheckpointLoaderSimple",
                "inputs" => ["ckpt_name" => $modelName],
            ],
            "5" => [
                "class_type" => "EmptyLatentImage",
                "inputs" => [
                    "width" => $width,
                    "height" => $height,
                    "batch_size" => 1,
                ],
            ],
            "6" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => $prompt,
                    "clip" => [$fluxClipNodeId, $fluxClipSlot],
                ],
            ],
            "7" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => $negativePrompt,
                    "clip" => [$fluxClipNodeId, $fluxClipSlot],
                ],
            ],
            "8" => [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["3", 0],
                    "vae" => [$fluxVaeNodeId, $fluxVaeSlot],
                ],
            ],
            "9" => [
                "class_type" => "SaveImage",
                "inputs" => [
                    "filename_prefix" => "ai_generated",
                    "images" => ["8", 0],
                ],
            ],
        ];

        // Add separate CLIPLoader + VAELoader for checkpoints without bundled CLIP/VAE
        if ($checkpointNoClipVae) {
            $workflow["12"] = [
                "class_type" => "CLIPLoader",
                "inputs" => [
                    "clip_name" => $clipModel ?: COMFYUI_CLIP_MODEL,
                    "type" => $clipType,
                ],
            ];
            $effectiveVae = $vaeModel ?: (defined('COMFYUI_VAE_MODEL') ? COMFYUI_VAE_MODEL : '');
            $workflow["13"] = [
                "class_type" => "VAELoader",
                "inputs" => ["vae_name" => $effectiveVae],
            ];
        }

        return $workflow;
    }

    // === Checkpoint-based models (SD1.5, SDXL, Turbo, FLUX ckpt, etc.) ===
    // Determine if this checkpoint needs separate CLIP/VAE (no bundled CLIP/VAE)
    $modelNodeId = "4";
    $clipNodeId = $checkpointNoClipVae ? "12" : $modelNodeId;
    $clipOutputSlot = $checkpointNoClipVae ? 0 : 1;
    $vaeNodeId = $checkpointNoClipVae ? "13" : $modelNodeId;
    $vaeOutputSlot = $checkpointNoClipVae ? 0 : 2;

    // Build base workflow
    $workflow = [
        "3" => [
            "class_type" => "KSampler",
            "inputs" => [
                "seed" => $seed,
                "steps" => $steps,
                "cfg" => $cfg,
                "sampler_name" => $samplerName,
                "scheduler" => $scheduler,
                "denoise" => 1.0,
                "model" => [$modelNodeId, 0],
                "positive" => ["6", 0],
                "negative" => ["7", 0],
                "latent_image" => ["5", 0],
            ],
        ],
        "4" => [
            "class_type" => "CheckpointLoaderSimple",
            "inputs" => ["ckpt_name" => $modelName],
        ],
        "5" => [
            "class_type" => "EmptyLatentImage",
            "inputs" => [
                "width" => $width,
                "height" => $height,
                "batch_size" => 1,
            ],
        ],
        "6" => [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => $prompt,
                "clip" => [$clipNodeId, $clipOutputSlot],
            ],
        ],
        "7" => [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => $negativePrompt,
                "clip" => [$clipNodeId, $clipOutputSlot],
            ],
        ],
        "8" => [
            "class_type" => "VAEDecode",
            "inputs" => [
                "samples" => ["3", 0],
                "vae" => [$vaeNodeId, $vaeOutputSlot],
            ],
        ],
        "9" => [
            "class_type" => "SaveImage",
            "inputs" => [
                "filename_prefix" => "ai_generated",
                "images" => ["8", 0],
            ],
        ],
    ];

    // Add separate CLIPLoader + VAELoader for models without bundled CLIP/VAE
    if ($checkpointNoClipVae) {
        $workflow["12"] = [
            "class_type" => "CLIPLoader",
            "inputs" => [
                "clip_name" => $clipModel ?: COMFYUI_CLIP_MODEL,
                "type" => $clipType,
            ],
        ];
        $effectiveVae = $vaeModel ?: (defined('COMFYUI_VAE_MODEL') ? COMFYUI_VAE_MODEL : '');
        $workflow["13"] = [
            "class_type" => "VAELoader",
            "inputs" => ["vae_name" => $effectiveVae],
        ];
    }

    return $workflow;
}

/**
 * Build a video generation workflow for ComfyUI (AnimateDiff-based).
 * Supports both checkpoint and UNET models.
 *
 * @param string $prompt
 * @param string $model Full model ID
 * @param array $params duration, resolution, etc.
 * @return array Workflow node graph
 */
function comfyuiBuildVideoWorkflow($prompt, $model, $params = []) {
    $modelName = comfyuiModelName($model);
    $isUnet = comfyuiIsUnetModel($model);
    $duration = intval($params['duration'] ?? 5);
    $frameRate = intval($params['frame_rate'] ?? 8);
    $width = intval($params['width'] ?? 512);
    $height = intval($params['height'] ?? 512);
    $totalFrames = $duration * $frameRate;

    if ($isUnet) {
        // UNET-based video workflow with config-driven CLIP/VAE
        $workflow = [
            "3" => [
                "class_type" => "KSampler",
                "inputs" => [
                    "seed" => time(),
                    "steps" => 20,
                    "cfg" => 7.0,
                    "sampler_name" => "euler",
                    "scheduler" => "normal",
                    "denoise" => 1.0,
                    "model" => ["10", 0],
                    "positive" => ["6", 0],
                    "negative" => ["7", 0],
                    "latent_image" => ["5", 0],
                ],
            ],
            "10" => [
                "class_type" => "UNETLoader",
                "inputs" => [
                    "unet_name" => $modelName,
                    "weight_dtype" => "default",
                ],
            ],
            "4" => [
                "class_type" => "CLIPLoader",
                "inputs" => [
                    "clip_name" => comfyuiPickClipModel('sd'),
                    "type" => "stable_diffusion",
                ],
            ],
            "5" => [
                "class_type" => "EmptyLatentImage",
                "inputs" => [
                    "width" => $width,
                    "height" => $height,
                    "batch_size" => $totalFrames,
                ],
            ],
            "6" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => $prompt,
                    "clip" => ["4", 0],
                ],
            ],
            "7" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => "ugly, blurry, low quality, distorted",
                    "clip" => ["4", 0],
                ],
            ],
        ];

        // VAE Decode — use VAELoader if configured
        if (defined('COMFYUI_VAE_MODEL') && COMFYUI_VAE_MODEL) {
            $workflow["11"] = [
                "class_type" => "VAELoader",
                "inputs" => ["vae_name" => COMFYUI_VAE_MODEL],
            ];
            $workflow["8"] = [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["3", 0],
                    "vae" => ["11", 0],
                ],
            ];
        } else {
            $workflow["8"] = [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["3", 0],
                    "vae" => ["4", 0],
                ],
            ];
        }

        $workflow["9"] = [
            "class_type" => "SaveImage",
            "inputs" => [
                "filename_prefix" => "ai_generated_video",
                "images" => ["8", 0],
            ],
        ];

        return $workflow;
    }

    // Checkpoint-based video workflow
    return [
        "3" => [
            "class_type" => "KSampler",
            "inputs" => [
                "seed" => time(),
                "steps" => 20,
                "cfg" => 7.0,
                "sampler_name" => "euler",
                "scheduler" => "normal",
                "denoise" => 1.0,
                "model" => ["4", 0],
                "positive" => ["6", 0],
                "negative" => ["7", 0],
                "latent_image" => ["5", 0],
            ],
        ],
        "4" => [
            "class_type" => "CheckpointLoaderSimple",
            "inputs" => ["ckpt_name" => $modelName],
        ],
        "5" => [
            "class_type" => "EmptyLatentImage",
            "inputs" => [
                "width" => $width,
                "height" => $height,
                "batch_size" => $totalFrames,
            ],
        ],
        "6" => [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => $prompt,
                "clip" => ["4", 1],
            ],
        ],
        "7" => [
            "class_type" => "CLIPTextEncode",
            "inputs" => [
                "text" => "ugly, blurry, low quality, distorted",
                "clip" => ["4", 1],
            ],
        ],
        "8" => [
            "class_type" => "VAEDecode",
            "inputs" => [
                "samples" => ["3", 0],
                "vae" => ["4", 2],
            ],
        ],
        "9" => [
            "class_type" => "SaveImage",
            "inputs" => [
                "filename_prefix" => "ai_generated_video",
                "images" => ["8", 0],
            ],
        ],
    ];
}

/**
 * Build an audio generation workflow for ComfyUI.
 * Note: Audio in ComfyUI requires custom nodes (e.g., MusicGen, AudioScheduler).
 * This provides a basic structure that can be customized.
 *
 * @param string $prompt
 * @param string $model Full model ID
 * @param array $params duration, genre, etc.
 * @return array Workflow node graph
 */
function comfyuiBuildAudioWorkflow($prompt, $model, $params = []) {
    $modelName = comfyuiModelName($model);
    $duration = intval($params['duration'] ?? 30);

    // Basic audio generation workflow placeholder
    // Real audio workflows require custom nodes like MusicGen or AudioScheduler
    return [
        "1" => [
            "class_type" => "Note",
            "inputs" => [
                "text" => "Audio generation via ComfyUI requires custom audio nodes (MusicGen, AudioScheduler, etc.).\nPrompt: $prompt\nDuration: {$duration}s\nModel: {$modelName}",
            ],
        ],
    ];
}

/**
 * Poll ComfyUI history until a prompt completes or fails.
 *
 * @param string $promptId
 * @param int $maxAttempts
 * @param int $interval Seconds between polls
 * @return array|null History data or null on failure
 */
function comfyuiPollHistory($promptId, $maxAttempts = 30, $interval = 2) {
    // Allow long-running ComfyUI jobs (FLUX, LTX video, etc.)
    set_time_limit(0);
    for ($i = 0; $i < $maxAttempts; $i++) {
        $history = comfyuiGetHistory($promptId);
        if ($history === null) {
            // Job might still be queued or running
            sleep($interval);
            continue;
        }

        // Check if all node outputs are ready
        $status = $history['status'] ?? 'running';
        if ($status === 'completed' || !empty($history['outputs'])) {
            return $history;
        }

        sleep($interval);
    }
    return null;
}

/**
 * Extract output filenames from ComfyUI history.
 *
 * @param array $history
 * @return array ['images' => [...], 'videos' => [...], 'audio' => [...]]
 */
function comfyuiExtractOutputs($history) {
    $outputs = ['images' => [], 'videos' => [], 'audio' => []];

    if (empty($history['outputs'])) return $outputs;

    foreach ($history['outputs'] as $nodeId => $nodeOutput) {
        // Images from SaveImage node
        if (!empty($nodeOutput['images'])) {
            foreach ($nodeOutput['images'] as $img) {
                $img['node_id'] = $nodeId;
                $outputs['images'][] = $img;
            }
        }
        // Videos from SaveAnimatedWEBP, SaveVideo, etc.
        if (!empty($nodeOutput['video'])) {
            $nodeOutput['video']['node_id'] = $nodeId;
            $outputs['videos'][] = $nodeOutput['video'];
        }
        // Audio from SaveAudio nodes
        if (!empty($nodeOutput['audio'])) {
            $nodeOutput['audio']['node_id'] = $nodeId;
            $outputs['audio'][] = $nodeOutput['audio'];
        }
        // Gifs from SaveAnimatedWEBP
        if (!empty($nodeOutput['gifs'])) {
            foreach ($nodeOutput['gifs'] as $gif) {
                $gif['node_id'] = $nodeId;
                $outputs['videos'][] = $gif;
            }
        }
    }

    return $outputs;
}

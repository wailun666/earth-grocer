<?php
require_once __DIR__ . '/../../helpers/HtmlHelper.php';
require_once __DIR__ . '/../../helpers/Icons.php';

// Config defaults
$title = $formConfig['title'] ?? 'Form';
$action = $formConfig['action'] ?? '';
$method = $formConfig['method'] ?? 'POST';
$enctype = isset($formConfig['enctype']) ? "enctype='{$formConfig['enctype']}'" : '';
$backUrl = $formConfig['back_url'] ?? '';
$submitText = $formConfig['submit_text'] ?? 'Submit';
$hiddenFields = $formConfig['hidden_fields'] ?? [];
$fields = $formConfig['fields'] ?? [];
$scripts = $formConfig['scripts'] ?? [];
$extraCss = $formConfig['extra_css'] ?? [];
$extraJs = $formConfig['extra_js'] ?? [];
$afterForm = $formConfig['after_form'] ?? '';
$formData = $formData ?? $_SESSION['old_input'] ?? [];

// Country codes for phone fields
$defaultCountryCodes = [
    '+60' => '🇲🇾 +60', '+65' => '🇸🇬 +65', '+62' => '🇮🇩 +62', '+63' => '🇵🇭 +63', '+66' => '🇹🇭 +66',
    '+84' => '🇻🇳 +84', '+95' => '🇲🇲 +95', '+673' => '🇧🇳 +673', '+855' => '🇰🇭 +855', '+856' => '🇱🇦 +856',
    '+81' => '🇯🇵 +81', '+82' => '🇰🇷 +82', '+86' => '🇨🇳 +86', '+852' => '🇭🇰 +852', '+853' => '🇲🇴 +853', '+886' => '🇹🇼 +886',
    '+91' => '🇮🇳 +91', '+92' => '🇵🇰 +92', '+977' => '🇳🇵 +977', '+94' => '🇱🇰 +94', '+880' => '🇧🇩 +880', '+960' => '🇲🇻 +960', '+975' => '🇧🇹 +975',
    '+98' => '🇮🇷 +98', '+964' => '🇮🇶 +964', '+962' => '🇯🇴 +962', '+961' => '🇱🇧 +961', '+965' => '🇰🇼 +965', '+966' => '🇸🇦 +966',
    '+971' => '🇦🇪 +971', '+974' => '🇶🇦 +974', '+968' => '🇴🇲 +968', '+973' => '🇧🇭 +973', '+972' => '🇮🇱 +972'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="/earth_grocer/public/css/cms.css">
    <?php foreach ((array)$extraCss as $css): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
    <style>
        .is-invalid { border-color: #d32f2f !important; }
        .error-message { color: #d32f2f; font-size: 12px; margin-top: 5px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .form-grid.single-column { grid-template-columns: 1fr; }
        .field-hint { display: block; margin-top: 6px; color: #689f38; font-size: 12px; }
        .file-preview { margin-bottom: 12px; padding: 12px; background: #e8f5e9; border-radius: 8px; display: inline-block; }
        .file-preview img { max-width: 100px; max-height: 100px; width: auto; height: auto; object-fit: contain; border-radius: 6px; border: 2px solid #c8e6c9; display: block; }
        .phone-input { display: flex; gap: 8px; }
        .phone-input select { width: 110px; flex-shrink: 0; }
        .phone-input input { flex: 1; }
    </style>
</head>
<body>
<div class="page-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="page-content">
        <div class="container">
            <div class="page-header">
                <h2><?= htmlspecialchars($title) ?></h2>
            </div>

            <?php flash_alert(); ?>

            <form action="<?= htmlspecialchars($action) ?>" method="<?= $method ?>" <?= $enctype ?>>
                
                <?php foreach ($hiddenFields as $name => $value): ?>
                    <input type="hidden" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
                <?php endforeach; ?>
                
                <?php foreach ($fields as $field): ?>
                    <?php
                    $type = $field['type'] ?? 'text';
                    $name = $field['name'] ?? '';
                    $label = $field['label'] ?? '';
                    $value = $formData[$name] ?? $field['value'] ?? '';
                    $attr = $field['attr'] ?? '';
                    $required = !empty($field['required']) ? 'required' : '';
                    $options = $field['options'] ?? [];
                    $hint = $field['hint'] ?? '';
                    $previewEnabled = array_key_exists('preview_enabled', $field) ? (bool)$field['preview_enabled'] : true;
                    // File inputs sometimes use names like "images[]"; sanitize for HTML id usage.
                    $safeId = $field['id'] ?? preg_replace('/[^A-Za-z0-9\-_:.]/', '_', (string)$name);
                    ?>
                    
                    <?php if ($type === 'custom'): ?>
                        <?= $field['html'] ?? '' ?>
                    
                    <?php elseif ($type === 'readonly'): ?>
                        <div class="input-group">
                            <?php if ($label): ?><label><?= htmlspecialchars($label) ?></label><?php endif; ?>
                            <input type="text" value="<?= htmlspecialchars($value) ?>" readonly style="background: #e8f5e9; cursor: not-allowed;" <?= $attr ?>>
                        </div>
                    
                    <?php elseif ($type === 'select'): ?>
                        <?php form_select($name, $label, $options, $value, $attr . ' ' . $required); ?>
                    
                    <?php elseif ($type === 'textarea'): ?>
                        <?php form_textarea($name, $label, $value, $attr . ' ' . $required); ?>
                    
                    <?php elseif ($type === 'file'): ?>
                        <div class="input-group">
                            <?php if ($label): ?><label for="<?= htmlspecialchars($safeId) ?>"> <?= htmlspecialchars($label) ?></label><?php endif; ?>

                            <?php if ($previewEnabled): ?>
                                <?php if (!empty($field['preview'])): ?>
                                    <div class="file-preview" id="preview-<?= htmlspecialchars($safeId) ?>" style="display: inline-block; margin-bottom: 10px;">
                                        <img src="<?= htmlspecialchars($field['preview']) ?>" alt="Preview" style="max-width: 100px; max-height: 100px; object-fit: contain;">
                                    </div>
                                <?php else: ?>
                                    <div class="file-preview" id="preview-<?= htmlspecialchars($safeId) ?>">
                                        <img src="" alt="Preview" style="max-width: 100px; max-height: 100px; object-fit: contain;">
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <input
                                type="file"
                                id="<?= htmlspecialchars($safeId) ?>"
                                class="<?= $previewEnabled ? 'input-preview' : '' ?>"
                                name="<?= htmlspecialchars($name) ?>"
                                <?= $attr ?>
                                <?= $previewEnabled ? ('onchange="previewImage(this, \'preview-' . htmlspecialchars($safeId) . '\')"') : '' ?>
                            >
                            <?php if ($hint): ?>
                                <small class="field-hint"><?= htmlspecialchars($hint) ?></small>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif ($type === 'phone'): ?>
                        <?php
                        $codes = $field['country_codes'] ?? $defaultCountryCodes;
                        $fullPhone = $value; // This may contain country code + number
                        $selectedCode = '+60'; // Default
                        $phoneOnly = $fullPhone;
                        
                        // If we have old_input country_code, use that
                        if (!empty($formData['country_code'])) {
                            $selectedCode = $formData['country_code'];
                            $phoneOnly = $value;
                        } else if (!empty($fullPhone)) {
                            // Parse country code from full phone number
                            // Sort by length descending so longer codes match first (e.g. +852 before +8)
                            $sortedCodes = array_keys($codes);
                            usort($sortedCodes, function($a, $b) {
                                return strlen($b) - strlen($a);
                            });
                            
                            $matched = false;
                            foreach ($sortedCodes as $code) {
                                // Try matching with + prefix first
                                if (strpos($fullPhone, $code) === 0) {
                                    $selectedCode = $code;
                                    $phoneOnly = substr($fullPhone, strlen($code));
                                    $matched = true;
                                    break;
                                }
                                // Try matching without + prefix (e.g., "60" matches "+60")
                                $codeWithoutPlus = ltrim($code, '+');
                                if (strpos($fullPhone, $codeWithoutPlus) === 0) {
                                    $selectedCode = $code;
                                    $phoneOnly = substr($fullPhone, strlen($codeWithoutPlus));
                                    $matched = true;
                                    break;
                                }
                            }
                        }
                        ?>
                        <div class="input-group">
                            <label for="<?= $name ?>">
                                <?= Icons::get('phone') ?> <?= htmlspecialchars($label) ?>
                            </label>
                            <div class="phone-input">
                                <select name="country_code">
                                    <?php foreach ($codes as $code => $display): ?>
                                        <option value="<?= htmlspecialchars($code) ?>" <?= $code === $selectedCode ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($display) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="tel" id="<?= $name ?>" name="<?= $name ?>" 
                                       value="<?= htmlspecialchars($phoneOnly) ?>" 
                                       placeholder="123456789"
                                       <?= $attr ?> <?= $required ?>>
                            </div>
                            <?php form_error($name); ?>
                        </div>
                    
                    <?php elseif ($type === 'radio'): ?>
                        <div class="input-group">
                            <?php if ($label): ?><label><?= htmlspecialchars($label) ?></label><?php endif; ?>
                            <div style="display: flex; gap: 24px; margin-top: 8px; flex-wrap: wrap;">
                                <?php foreach ($options as $optVal => $optLabel): ?>
                                    <label style="font-weight: normal; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                        <input type="radio" name="<?= $name ?>" value="<?= htmlspecialchars($optVal) ?>" 
                                               <?= $value == $optVal ? 'checked' : '' ?> <?= $attr ?>
                                               style="width: auto; accent-color: #4caf50;">
                                        <?= htmlspecialchars($optLabel) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php form_error($name); ?>
                        </div>
                    
                    <?php elseif ($type === 'checkbox'): ?>
                        <div class="input-group">
                            <label style="font-weight: normal; display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                <input type="checkbox" name="<?= $name ?>" value="1" <?= $value ? 'checked' : '' ?> <?= $attr ?>
                                       style="width: auto; accent-color: #4caf50; transform: scale(1.2);">
                                <?= htmlspecialchars($label) ?>
                            </label>
                            <?php form_error($name); ?>
                        </div>
                    
                    <?php else: ?>
                        <?php if (!empty($field['append_btn'])): ?>
                            <div class="input-group">
                                <?php if ($label): ?><label for="<?= $name ?>"><?= htmlspecialchars($label) ?></label><?php endif; ?>
                                <div style="display: flex; gap: 10px; align-items: start;">
                                    <div style="flex: 1;">
                                        <?php form_input($type, $name, '', $value, $attr . ' ' . $required . ' wrapper="false"'); ?>
                                    </div>
                                    <?= $field['append_btn'] ?>
                                </div>
                                <?php form_error($name); ?>
                            </div>
                        <?php else: ?>
                            <?php form_input($type, $name, $label, $value, $attr . ' ' . $required); ?>
                        <?php endif; ?>
                    
                    <?php endif; ?>
                <?php endforeach; ?>

                <div class="form-actions">
                    <?php if ($backUrl): ?>
                        <a href="<?= htmlspecialchars($backUrl) ?>" class="button secondary">
                            <?= Icons::get('arrow-left') ?> Back to list
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="button">
                        <?= Icons::get('save') ?> <?= htmlspecialchars($submitText) ?>
                    </button>
                </div>
            </form>
            <?= $afterForm ?>
        </div>
    </main>
</div>

<?php if (!empty($scripts)): ?>
<script src="/earth_grocer/public/js/form-validation.js"></script>
<script src="/earth_grocer/public/js/previewImage.js"></script>
<script>
    initInputFilters(<?= json_encode($scripts) ?>);
</script>
<?php endif; ?>
<?php foreach ((array)$extraJs as $js): ?>
<script src="<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>

</body>
</html>

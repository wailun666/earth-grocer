<?php

// Encode HTML special characters
function encode($value) {
    return htmlspecialchars($value ?? '');
}

function form_open($action = '', $method = 'POST', $attr = '')
{
    echo "<form action='$action' method='$method' $attr>";
}

function form_close()
{
    echo "</form>";
}

function form_input($type, $name, $label = '', $value = '', $attr = '')
{
    // Sticky Value
    $value = encode($_SESSION['old_input'][$name] ?? $value);
    
    // Error Handling
    $error = $_SESSION['errors'][$name] ?? '';
    $class = $error ? 'is-invalid' : '';
    
    // Append error class to existing class attribute if present
    if ($error && strpos($attr, 'class=') !== false) {
        $attr = str_replace('class="', 'class="is-invalid ', $attr);
        $attr = str_replace("class='", "class='is-invalid ", $attr);
    } elseif ($error) {
        $attr .= " class='is-invalid'";
    }

    $useWrapper = strpos($attr, 'wrapper="false"') === false;
    $attr = str_replace('wrapper="false"', '', $attr); // Remove custom attr

    if ($useWrapper) {
        echo '<div class="input-group">';
        if ($label) {
            echo "<label for='$name'>$label</label>";
        }
    }
    
    echo "<input type='$type' id='$name' name='$name' value='$value' $attr>";
    
    if ($useWrapper) {
        if ($error) {
            echo "<div class='error-message' style='color: #c62828; font-size: 12px; margin-top: 5px;'>$error</div>";
        }
        echo '</div>';
    } elseif ($error) {
         echo "<div class='error-message' style='color: #c62828; font-size: 12px; margin-top: 5px;'>$error</div>";
    }
}

function form_select($name, $label = '', $options = [], $selected = '', $attr = '')
{
    $selected = encode($_SESSION['old_input'][$name] ?? $selected);
    
    $error = $_SESSION['errors'][$name] ?? '';
    if ($error) {
        $attr .= " class='is-invalid'";
    }

    $useWrapper = strpos($attr, 'wrapper="false"') === false;
    $attr = str_replace('wrapper="false"', '', $attr);

    if ($useWrapper) {
        echo '<div class="input-group">';
        if ($label) {
            echo "<label for='$name'>$label</label>";
        }
    }
    
    echo "<select id='$name' name='$name' $attr>";
    
    foreach ($options as $val => $text) {
        $isSelected = (string)$val === (string)$selected ? 'selected' : '';
        echo "<option value='" . encode($val) . "' $isSelected>" . encode($text) . "</option>";
    }
    
    echo "</select>";
    
    if ($useWrapper) {
        if ($error) {
            echo "<div class='error-message' style='color: #c62828; font-size: 12px; margin-top: 5px;'>$error</div>";
        }
        echo '</div>';
    }
}

function form_textarea($name, $label = '', $value = '', $attr = '')
{
    $value = encode($_SESSION['old_input'][$name] ?? $value);
    
    $error = $_SESSION['errors'][$name] ?? '';
    if ($error) {
        $attr .= " class='is-invalid'";
    }

    echo '<div class="input-group">';
    if ($label) {
        echo "<label for='$name'>$label</label>";
    }
    
    echo "<textarea id='$name' name='$name' $attr>$value</textarea>";
    
    if ($error) {
        echo "<div class='error-message' style='color: #c62828; font-size: 12px; margin-top: 5px;'>$error</div>";
    }
    echo '</div>';
}

function form_submit($text, $attr = '')
{
    echo "<button type='submit' $attr>$text</button>";
}

function form_error($name)
{
    if (isset($_SESSION['errors'][$name])) {
        $error = $_SESSION['errors'][$name];
        echo "<div class='error-message' style='color: #c62828; font-size: 12px; margin-top: 5px;'>$error</div>";
    }
}

function flash_alert()
{
    $hasAlert = false;
    
    if (isset($_SESSION['errorMessage'])) {
        $message = encode($_SESSION['errorMessage']);
        echo "
            <div class='toast error' style='background: #ffebee; color: #c62828; padding: 12px 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #c62828; display: flex; align-items: center; gap: 10px; transition: opacity 0.5s ease;'>
                <span style='font-size: 20px;'>⚠</span>
                <span>$message</span>
            </div>
        ";
        unset($_SESSION['errorMessage']);
        $hasAlert = true;
    }

    if (isset($_SESSION['successMessage'])) {
        $message = encode($_SESSION['successMessage']);
        echo "
            <div class='toast success' style='background: #e8f5e9; color: #2e7d32; padding: 12px 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #4CAF50; display: flex; align-items: center; gap: 10px; transition: opacity 0.5s ease;'>
                <span style='font-size: 20px;'>✓</span>
                <span>$message</span>
            </div>
        ";
        unset($_SESSION['successMessage']);
        $hasAlert = true;
    }
    
    // Auto-dismiss alerts after 5 seconds
    if ($hasAlert) {
        echo "
        <script>
            setTimeout(function() {
                document.querySelectorAll('.toast').forEach(function(toast) {
                    toast.style.opacity = '0';
                    setTimeout(function() { toast.remove(); }, 500);
                });
            }, 5000);
        </script>
        ";
    }
}


function paginate($model, $filters = [], $perPage = 10) {
    $currentPage = max(1, (int)($_GET['page'] ?? 1));
    $totalRecords = $model->countAll($filters);
    $totalPages = max(1, ceil($totalRecords / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $data = $model->findAll($filters, $currentPage, $perPage);
    
    return [$data, $currentPage, $totalPages];
}

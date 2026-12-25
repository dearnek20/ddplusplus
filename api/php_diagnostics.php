<?php
/**
 * Small file-based diagnostics for DD++ PHP endpoints.
 *
 * The default log directory is outside the document root:
 *   Windows: %TEMP%\\ddplusplus-logs\\php-diagnostics.log
 *   Linux:   /tmp/ddplusplus-logs/php-diagnostics.log
 *
 * Override with DDPP_LOG_DIR when required. Never pass passwords, tickets,
 * cookies, session IDs, or authorization values to this logger.
 */

if (!function_exists('ddpp_diagnostics_request_id')) {
    function ddpp_diagnostics_request_id()
    {
        if (!isset($GLOBALS['ddpp_diagnostics_request_id'])) {
            try {
                $GLOBALS['ddpp_diagnostics_request_id'] = bin2hex(random_bytes(8));
            } catch (Throwable $exception) {
                $GLOBALS['ddpp_diagnostics_request_id'] = str_replace('.', '', uniqid('ddpp', true));
            }
        }

        return $GLOBALS['ddpp_diagnostics_request_id'];
    }
}

if (!function_exists('ddpp_diagnostics_safe_value')) {
    function ddpp_diagnostics_safe_value($key, $value)
    {
        if (preg_match('/password|passwd|ticket|cookie|authorization|secret|token|session|credential/i', (string)$key)) {
            return '[redacted]';
        }

        if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        if (is_array($value)) {
            $safe = array();
            $count = 0;
            foreach ($value as $childKey => $childValue) {
                if (++$count > 30) {
                    $safe['_truncated'] = true;
                    break;
                }
                $safe[(string)$childKey] = ddpp_diagnostics_safe_value((string)$childKey, $childValue);
            }
            return $safe;
        }

        if (!is_string($value)) {
            return is_object($value) ? get_class($value) : gettype($value);
        }

        $value = preg_replace('/[\x00-\x1F\x7F]/', ' ', $value);
        if (strlen($value) > 500) {
            $value = substr($value, 0, 500) . '...';
        }

        return $value;
    }
}

if (!function_exists('ddpp_diagnostics_log')) {
    function ddpp_diagnostics_log($event, array $context = array(), $level = 'INFO')
    {
        $safeContext = array();
        foreach ($context as $key => $value) {
            $safeContext[(string)$key] = ddpp_diagnostics_safe_value((string)$key, $value);
        }

        $record = array(
            'time_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => strtoupper((string)$level),
            'request_id' => ddpp_diagnostics_request_id(),
            'event' => (string)$event,
            'context' => $safeContext
        );

        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($line)) {
            $line = '{"level":"ERROR","event":"diagnostic_json_encode_failed"}';
        }
        $line .= PHP_EOL;

        $configuredDirectory = getenv('DDPP_LOG_DIR');
        $directory = is_string($configuredDirectory) && trim($configuredDirectory) !== ''
            ? trim($configuredDirectory)
            : rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'ddplusplus-logs';

        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            error_log('[DDPP_DIAGNOSTICS] ' . trim($line));
            return false;
        }

        $file = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'php-diagnostics.log';
        if (is_file($file) && @filesize($file) > 5242880) {
            @rename($file, $file . '.1');
        }

        $handle = @fopen($file, 'ab');
        if ($handle === false) {
            error_log('[DDPP_DIAGNOSTICS] ' . trim($line));
            return false;
        }

        @flock($handle, LOCK_EX);
        $written = fwrite($handle, $line);
        @flock($handle, LOCK_UN);
        fclose($handle);

        if (is_file($file)) {
            @chmod($file, 0600);
        }

        return $written !== false;
    }
}

if (!function_exists('ddpp_diagnostics_start')) {
    function ddpp_diagnostics_start($component)
    {
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
            : null;

        $requestId = ddpp_diagnostics_request_id();
        if (!headers_sent()) {
            header('X-DDPP-Request-ID: ' . $requestId);
        }

        ddpp_diagnostics_log($component . '.request', array(
            'method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'UNKNOWN',
            'path' => is_string($uri) ? $uri : '',
            'remote_addr' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
            'content_type' => isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : ''
        ));

        return $requestId;
    }
}

if (!function_exists('ddpp_diagnostics_exception')) {
    function ddpp_diagnostics_exception($component, Throwable $exception, array $context = array())
    {
        $context['exception_class'] = get_class($exception);
        $context['exception_code'] = (string)$exception->getCode();
        // Do not write exception messages: some drivers include SQL or supplied values.
        ddpp_diagnostics_log($component . '.exception', $context, 'ERROR');
    }
}

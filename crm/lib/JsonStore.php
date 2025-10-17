<?php
class JsonStore {
    private string $filePath;
    private array $defaultData;

    public function __construct(string $filePath, array $defaultData = []) {
        $this->filePath = $filePath;
        $this->defaultData = $defaultData;
        $this->ensureDirectoryExists();
        $this->initializeIfMissing();
    }

    private function ensureDirectoryExists(): void {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    private function initializeIfMissing(): void {
        if (!file_exists($this->filePath)) {
            $this->save($this->defaultData);
        }
    }

    public function load(): array {
        if (!file_exists($this->filePath)) {
            return $this->defaultData;
        }
        $json = @file_get_contents($this->filePath);
        if ($json === false || $json === '') {
            return $this->defaultData;
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return $this->defaultData;
        }
        return $data;
    }

    public function save(array $data): void {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        // Atomic write via temp file + rename
        $tmp = $this->filePath . '.tmp.' . getmypid() . '.' . uniqid('', true);
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new RuntimeException('Failed to write temp file for ' . $this->filePath);
        }
        if (!@rename($tmp, $this->filePath)) {
            @unlink($tmp);
            throw new RuntimeException('Failed to replace data file ' . $this->filePath);
        }
        @chmod($this->filePath, 0664);
    }
}

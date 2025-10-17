<?php
// Common bootstrap for CRM API
declare(strict_types=1);

const CRM_ROOT = __DIR__ . '/..';
const DATA_DIR = CRM_ROOT . '/data';

require_once CRM_ROOT . '/lib/JsonStore.php';

header('Expires: 0');
header('Cache-Control: no-store, no-cache, must-revalidate');

function json_response($payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok($data, int $code = 200): void {
    json_response(['ok' => true, 'data' => $data], $code);
}

function fail(string $message, int $code = 400, $extra = null): void {
    $payload = ['ok' => false, 'error' => $message];
    if ($extra !== null) {
        $payload['details'] = $extra;
    }
    json_response($payload, $code);
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function ensure_seed(JsonStore $stagesStore, JsonStore $leadsStore): void {
    $stages = $stagesStore->load();
    $leads = $leadsStore->load();

    $changed = false;
    if (!isset($stages['stages']) || !is_array($stages['stages']) || count($stages['stages']) === 0) {
        $stages['stages'] = [
            ['id' => 1, 'name' => 'Новые', 'order' => 1, 'color' => '#e7f0ff'],
            ['id' => 2, 'name' => 'Квалификация', 'order' => 2, 'color' => '#e8fff1'],
            ['id' => 3, 'name' => 'Предложение', 'order' => 3, 'color' => '#fff6e5'],
            ['id' => 4, 'name' => 'Сделка', 'order' => 4, 'color' => '#f0eaff'],
            ['id' => 5, 'name' => 'Закрыто', 'order' => 5, 'color' => '#f7f7f7'],
        ];
        $changed = true;
    }
    if (!isset($leads['leads']) || !is_array($leads['leads'])) {
        $leads['leads'] = [];
        $changed = true;
    }
    if (count($leads['leads']) === 0) {
        $leads['leads'] = [
            ['id' => 1, 'title' => 'ООО Ромашка', 'contact' => 'Иван Петров', 'value' => 50000, 'stageId' => 1, 'position' => 0],
            ['id' => 2, 'title' => 'ИП Смирнов', 'contact' => 'Сергей Смирнов', 'value' => 120000, 'stageId' => 2, 'position' => 0],
            ['id' => 3, 'title' => 'Acme Corp', 'contact' => 'Jane Doe', 'value' => 300000, 'stageId' => 1, 'position' => 1],
        ];
        $changed = true;
    }

    if ($changed) {
        $stagesStore->save($stages);
        $leadsStore->save($leads);
    }
}

function next_id(array $items): int {
    $max = 0;
    foreach ($items as $item) {
        if (isset($item['id']) && is_numeric($item['id'])) {
            $max = max($max, (int)$item['id']);
        }
    }
    return $max + 1;
}

function sort_by_order(array &$stages): void {
    usort($stages, function ($a, $b) {
        return ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
    });
}

function reindex_positions(array &$leads, int $stageId): void {
    $positions = [];
    foreach ($leads as $lead) {
        if (($lead['stageId'] ?? null) === $stageId) {
            $positions[] = $lead['id'];
        }
    }
    $pos = 0;
    foreach ($leads as &$lead) {
        if (($lead['stageId'] ?? null) === $stageId) {
            $lead['position'] = $pos++;
        }
    }
}

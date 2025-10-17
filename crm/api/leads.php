<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$stagesStore = new JsonStore(DATA_DIR . '/stages.json', ['stages' => []]);
$leadsStore  = new JsonStore(DATA_DIR . '/leads.json', ['leads' => []]);
ensure_seed($stagesStore, $leadsStore);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($method) {
    case 'GET':
        $data = $leadsStore->load();
        $leads = $data['leads'] ?? [];
        ok(['leads' => $leads]);
        break;

    case 'POST':
        $payload = read_json_body();
        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') { fail('Название сделки обязательно'); }
        $contact = trim((string)($payload['contact'] ?? ''));
        $value = (int)($payload['value'] ?? 0);

        $stagesData = $stagesStore->load();
        $stages = $stagesData['stages'] ?? [];
        if (count($stages) === 0) { fail('Нет этапов'); }
        usort($stages, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        $stageId = isset($payload['stageId']) ? (int)$payload['stageId'] : (int)$stages[0]['id'];

        $data = $leadsStore->load();
        $leads = $data['leads'] ?? [];
        $id = next_id($leads);
        // Determine next position in target stage
        $position = 0;
        foreach ($leads as $lead) {
            if ((int)$lead['stageId'] === $stageId) {
                $position = max($position, (int)($lead['position'] ?? 0) + 1);
            }
        }
        $newLead = [
            'id' => $id,
            'title' => $title,
            'contact' => $contact,
            'value' => $value,
            'stageId' => $stageId,
            'position' => $position,
        ];
        $leads[] = $newLead;
        $data['leads'] = $leads;
        $leadsStore->save($data);
        ok(['lead' => $newLead], 201);
        break;

    case 'PUT':
        $payload = read_json_body();
        $id = isset($payload['id']) ? (int)$payload['id'] : 0;
        if ($id <= 0) { fail('Не указан id сделки'); }

        $data = $leadsStore->load();
        $leads = $data['leads'] ?? [];
        $foundIndex = -1;
        foreach ($leads as $i => $lead) {
            if ((int)$lead['id'] === $id) { $foundIndex = $i; break; }
        }
        if ($foundIndex === -1) { fail('Сделка не найдена', 404); }

        $lead = $leads[$foundIndex];

        $oldStageId = (int)($lead['stageId'] ?? 0);
        $newStageId = isset($payload['stageId']) ? (int)$payload['stageId'] : $oldStageId;
        $hasMove = $newStageId !== $oldStageId || array_key_exists('position', $payload);

        // Update simple fields
        if (isset($payload['title'])) { $lead['title'] = trim((string)$payload['title']); }
        if (isset($payload['contact'])) { $lead['contact'] = trim((string)$payload['contact']); }
        if (isset($payload['value'])) { $lead['value'] = (int)$payload['value']; }

        if ($hasMove) {
            // Remove from old stage list
            $fromStageId = $oldStageId;
            $toStageId = $newStageId;
            // Remove from array
            array_splice($leads, $foundIndex, 1);
            // Reindex old stage positions
            reindex_positions($leads, $fromStageId);

            // Compute insert position in new stage
            $insertPos = null;
            if (isset($payload['position'])) {
                $insertPos = max(0, (int)$payload['position']);
            }
            // Collect new stage items sorted by position
            $newStageItems = array_values(array_filter($leads, fn($l) => (int)$l['stageId'] === $toStageId));
            usort($newStageItems, fn($a, $b) => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));
            if ($insertPos === null || $insertPos > count($newStageItems)) {
                $insertPos = count($newStageItems);
            }
            // Shift positions >= insertPos
            foreach ($leads as &$l) {
                if ((int)$l['stageId'] === $toStageId && (int)($l['position'] ?? 0) >= $insertPos) {
                    $l['position'] = (int)$l['position'] + 1;
                }
            }
            unset($l);
            $lead['stageId'] = $toStageId;
            $lead['position'] = $insertPos;
            $leads[] = $lead;
        } else {
            // No move: keep stage and position
            $leads[$foundIndex] = $lead;
        }

        $data['leads'] = $leads;
        $leadsStore->save($data);
        ok(['lead' => $lead]);
        break;

    case 'DELETE':
        parse_str($_SERVER['QUERY_STRING'] ?? '', $qs);
        $id = isset($qs['id']) ? (int)$qs['id'] : 0;
        if ($id <= 0) { fail('Не указан id сделки'); }
        $data = $leadsStore->load();
        $leads = $data['leads'] ?? [];
        $found = false;
        $stageId = null;
        foreach ($leads as $i => $lead) {
            if ((int)$lead['id'] === $id) {
                $stageId = (int)$lead['stageId'];
                array_splice($leads, $i, 1);
                $found = true;
                break;
            }
        }
        if (!$found) { fail('Сделка не найдена', 404); }
        if ($stageId !== null) {
            reindex_positions($leads, (int)$stageId);
        }
        $data['leads'] = $leads;
        $leadsStore->save($data);
        ok(['deleted' => $id]);
        break;

    default:
        fail('Метод не поддерживается', 405);
}

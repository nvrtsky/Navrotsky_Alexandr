<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$stagesStore = new JsonStore(DATA_DIR . '/stages.json', ['stages' => []]);
$leadsStore  = new JsonStore(DATA_DIR . '/leads.json', ['leads' => []]);
ensure_seed($stagesStore, $leadsStore);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($method) {
    case 'GET':
        $data = $stagesStore->load();
        $stages = $data['stages'] ?? [];
        sort_by_order($stages);
        ok(['stages' => $stages]);
        break;

    case 'POST':
        $payload = read_json_body();
        $name = trim((string)($payload['name'] ?? ''));
        $color = (string)($payload['color'] ?? '#f5f5f5');
        if ($name === '') {
            fail('Название этапа обязательно');
        }
        $data = $stagesStore->load();
        $stages = $data['stages'] ?? [];
        $id = next_id($stages);
        $order = count($stages) + 1;
        $stages[] = ['id' => $id, 'name' => $name, 'order' => $order, 'color' => $color];
        $data['stages'] = $stages;
        $stagesStore->save($data);
        ok(['stage' => ['id' => $id, 'name' => $name, 'order' => $order, 'color' => $color]], 201);
        break;

    case 'PUT':
        $payload = read_json_body();
        $data = $stagesStore->load();
        $stages = $data['stages'] ?? [];
        if (isset($payload['orders']) && is_array($payload['orders'])) {
            // payload.orders = [stageId1, stageId2, ...]
            $orderMap = [];
            $i = 1;
            foreach ($payload['orders'] as $sid) {
                $orderMap[(int)$sid] = $i++;
            }
            foreach ($stages as &$s) {
                $id = (int)$s['id'];
                if (isset($orderMap[$id])) {
                    $s['order'] = $orderMap[$id];
                }
            }
            $data['stages'] = $stages;
            $stagesStore->save($data);
            ok(['stages' => $stages]);
            break;
        }
        $id = isset($payload['id']) ? (int)$payload['id'] : 0;
        if ($id <= 0) {
            fail('Не указан id этапа');
        }
        $updated = false;
        foreach ($stages as &$s) {
            if ((int)$s['id'] === $id) {
                if (isset($payload['name'])) { $s['name'] = (string)$payload['name']; }
                if (isset($payload['color'])) { $s['color'] = (string)$payload['color']; }
                $updated = true;
                break;
            }
        }
        if (!$updated) {
            fail('Этап не найден', 404);
        }
        $data['stages'] = $stages;
        $stagesStore->save($data);
        ok(['stage' => array_values(array_filter($stages, fn($s) => (int)$s['id'] === $id))[0]]);
        break;

    case 'DELETE':
        parse_str($_SERVER['QUERY_STRING'] ?? '', $qs);
        $id = isset($qs['id']) ? (int)$qs['id'] : 0;
        if ($id <= 0) {
            fail('Не указан id этапа');
        }
        $data = $stagesStore->load();
        $stages = $data['stages'] ?? [];
        $found = false;
        $deletedStage = null;
        foreach ($stages as $idx => $s) {
            if ((int)$s['id'] === $id) {
                $deletedStage = $s;
                array_splice($stages, $idx, 1);
                $found = true;
                break;
            }
        }
        if (!$found) { fail('Этап не найден', 404); }
        // Reorder remaining stages
        sort_by_order($stages);
        $order = 1;
        foreach ($stages as &$s) { $s['order'] = $order++; }
        $data['stages'] = $stages;
        $stagesStore->save($data);

        // Move leads from deleted stage to the first stage (if any)
        $leadsData = $leadsStore->load();
        $leads = $leadsData['leads'] ?? [];
        if (count($stages) > 0 && $deletedStage !== null) {
            $targetStageId = (int)$stages[0]['id'];
            foreach ($leads as &$lead) {
                if ((int)$lead['stageId'] === (int)$deletedStage['id']) {
                    $lead['stageId'] = $targetStageId;
                }
            }
            // Reindex positions in target stage
            reindex_positions($leads, $targetStageId);
            $leadsData['leads'] = $leads;
            $leadsStore->save($leadsData);
        }

        ok(['stages' => $stages]);
        break;

    default:
        fail('Метод не поддерживается', 405);
}

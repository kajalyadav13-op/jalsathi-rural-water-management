<?php
$pageTitle = 'Village Water Sources';
$useLeaflet = true;
require_once __DIR__ . '/includes/header.php';

$pdo = Database::getConnection();
$search = trim($_GET['q'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$villageFilter = (int) ($_GET['village_id'] ?? 0);

$sources = [];
$villages = [];

if ($pdo) {
    try {
        $villages = $pdo->query('SELECT id, name, district FROM villages ORDER BY name')->fetchAll();

        $sql = 'SELECT ws.*, v.name AS village_name, v.state
                FROM water_sources ws
                JOIN villages v ON ws.village_id = v.id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (ws.name LIKE ? OR ws.source_code LIKE ? OR ws.landmark LIKE ? OR v.name LIKE ? OR ws.district LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($typeFilter !== '' && in_array($typeFilter, WATER_SOURCE_TYPES, true)) {
            $sql .= ' AND ws.source_type = ?';
            $params[] = $typeFilter;
        }
        if ($statusFilter !== '' && in_array($statusFilter, WATER_SOURCE_STATUSES, true)) {
            $sql .= ' AND ws.operational_status = ?';
            $params[] = $statusFilter;
        }
        if ($villageFilter > 0) {
            $sql .= ' AND ws.village_id = ?';
            $params[] = $villageFilter;
        }

        $sql .= ' ORDER BY ws.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $sources = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[JalSathi Water Sources] ' . $e->getMessage());
    }
}
?>

<section class="py-4 bg-white border-bottom">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="fw-bold mb-1">Village Water Sources</h1>
            <p class="text-muted mb-0">
                Search local water sources, check operational status, and explore locations on OpenStreetMap.
                <?php if (APP_ENV === 'local'): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border ms-1">Sample Records Labeled DEMO DATA</span>
                <?php endif; ?>
            </p>
        </div>
        <?php if (current_role() === 'admin'): ?>
            <a href="<?= e(url('admin/manage_sources.php')) ?>" class="btn btn-primary-blue">
                <i class="bi bi-plus-circle me-1"></i> Manage Water Sources
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <!-- Filters -->
        <form method="GET" class="card card-modern p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="q" class="form-control" placeholder="Source name, code, village, landmark..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Village</label>
                    <select name="village_id" class="form-select">
                        <option value="">All Villages</option>
                        <?php foreach ($villages as $v): ?>
                            <option value="<?= (int)$v['id'] ?>" <?= $villageFilter === (int)$v['id'] ? 'selected' : '' ?>>
                                <?= e($v['name']) ?> (<?= e($v['district']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Source Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach (WATER_SOURCE_TYPES as $t): ?>
                            <option value="<?= e($t) ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach (WATER_SOURCE_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary-blue">Filter</button>
                </div>
            </div>
        </form>

        <!-- Interactive Map -->
        <div class="card card-modern p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <h5 class="fw-bold mb-0"><i class="bi bi-map-fill text-primary-blue me-2"></i>Interactive Water Source Map</h5>
                <div class="small d-flex gap-3">
                    <span><span class="badge bg-success">&nbsp;</span> Working</span>
                    <span><span class="badge bg-warning">&nbsp;</span> Under Maintenance</span>
                    <span><span class="badge bg-danger">&nbsp;</span> Not Working</span>
                </div>
            </div>
            <div id="waterSourcesMap" class="leaflet-map-box"></div>
        </div>

        <!-- Sources Table / Cards -->
        <div class="card card-modern p-3 p-md-4">
            <h5 class="fw-bold mb-3">Registered Water Sources (<?= count($sources) ?>)</h5>
            <?php if (empty($sources)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-droplet fs-1 d-block mb-2"></i>
                    No water sources matched your filter criteria.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-modern">
                        <thead>
                            <tr>
                                <th>Source ID</th>
                                <th>Name & Landmark</th>
                                <th>Type</th>
                                <th>Village / District</th>
                                <th>Coordinates</th>
                                <th>Status</th>
                                <th>Last Inspection</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sources as $s): ?>
                            <tr>
                                <td>
                                    <code><?= e($s['source_code']) ?></code>
                                    <?php if ((int)$s['is_demo'] === 1): ?>
                                        <div><span class="badge bg-light text-muted border demo-badge">DEMO DATA</span></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($s['name']) ?></div>
                                    <div class="small text-muted"><?= e($s['landmark'] ?: $s['description']) ?></div>
                                </td>
                                <td><?= e($s['source_type']) ?></td>
                                <td><?= e($s['village_name']) ?><br><span class="small text-muted"><?= e($s['district']) ?></span></td>
                                <td class="small text-muted"><?= e($s['latitude']) ?>, <?= e($s['longitude']) ?></td>
                                <td><span class="badge <?= e(source_status_badge_class($s['operational_status'])) ?>"><?= e($s['operational_status']) ?></span></td>
                                <td class="small"><?= $s['last_inspection_date'] ? e(date('d M Y', strtotime($s['last_inspection_date']))) : '—' ?></td>
                                <td>
                                    <a href="<?= e(url('water_quality.php?source_id=' . (int)$s['id'])) ?>" class="btn btn-sm btn-outline-primary-blue">
                                        Quality Logs
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('waterSourcesMap');
    if (!mapEl || typeof L === 'undefined') return;

    const sources = <?= json_encode(array_map(function ($s) {
        return [
            'id' => (int) $s['id'],
            'code' => $s['source_code'],
            'name' => $s['name'],
            'type' => $s['source_type'],
            'village' => $s['village_name'],
            'district' => $s['district'],
            'lat' => (float) $s['latitude'],
            'lng' => (float) $s['longitude'],
            'status' => $s['operational_status'],
            'inspection' => $s['last_inspection_date'],
            'is_demo' => (int) $s['is_demo'],
        ];
    }, $sources)) ?>;

    const defaultCenter = sources.length > 0 ? [sources[0].lat, sources[0].lng] : [18.5204, 73.8567];
    const map = L.map('waterSourcesMap').setView(defaultCenter, sources.length > 0 ? 9 : 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const bounds = [];
    sources.forEach((s) => {
        const color = s.status === 'Working' ? '#2E7D32' : (s.status === 'Not Working' ? '#D32F2F' : '#ED6C02');
        const marker = L.circleMarker([s.lat, s.lng], {
            radius: 10,
            fillColor: color,
            color: '#FFFFFF',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.9
        }).addTo(map);

        const demoTag = s.is_demo ? '<span style="background:#eee;padding:1px 5px;border-radius:4px;font-size:11px;">DEMO DATA</span><br>' : '';
        marker.bindPopup(`
            <div style="min-width:200px">
                ${demoTag}
                <strong>${s.name}</strong><br>
                <small>Code: ${s.code} | ${s.type}</small><br>
                <small>Village: ${s.village}, ${s.district}</small><br>
                <strong>Status:</strong> ${s.status}<br>
                <small>Last Inspection: ${s.inspection || 'N/A'}</small>
            </div>
        `);
        bounds.push([s.lat, s.lng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [35, 35] });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

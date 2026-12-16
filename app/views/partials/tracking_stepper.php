<?php
$statusRaw  = trim((string)($statusText ?? 'Sedang Dibuat'));
$statusLow  = strtolower($statusRaw);
$estimasi   = trim((string)($estimasiText ?? 'Barista sedang meracik pesananmu'));
$waktuOrder = (string)($waktuOrder ?? date('H.i'));

$stepMap = [
    'pesanan diterima' => 1,
    'sedang dibuat'    => 2,
    'siap diambil'     => 3,
    'selesai'          => 4,
];
$activeStep  = $stepMap[$statusLow] ?? 2;
$isCancelled = ($statusLow === 'dibatalkan');
$isFinished  = ($activeStep === 4 && !$isCancelled);

$steps = [
    [
        'num'   => 1,
        'title' => 'Pesanan Diterima',
        'desc'  => $isCancelled ? $estimasi : $waktuOrder,
    ],
    [
        'num'   => 2,
        'title' => 'Sedang Dibuat',
        'desc'  => ($activeStep === 2 && !$isCancelled) ? $estimasi : ($activeStep > 2 ? 'Selesai diracik' : '&mdash;'),
        'raw'   => ($activeStep === 2 && !$isCancelled),
    ],
    [
        'num'   => 3,
        'title' => 'Siap Diambil',
        'desc'  => ($activeStep === 3 && !$isCancelled) ? $estimasi : ($activeStep > 3 ? 'Siap di konter' : '&mdash;'),
        'raw'   => ($activeStep === 3 && !$isCancelled),
    ],
    [
        'num'   => 4,
        'title' => 'Selesai',
        'desc'  => $isFinished ? $estimasi : '&mdash;',
        'raw'   => $isFinished,
    ],
];
?>
<ul class="tracking-stepper">
    <?php foreach ($steps as $st): ?>
        <?php
            $num = $st['num'];
            if ($isCancelled) {
                $cls = ($num === 1) ? 'active' : 'pending';
            } elseif ($isFinished || $num < $activeStep) {
                $cls = 'done';
            } elseif ($num === $activeStep) {
                $cls = 'active';
            } else {
                $cls = 'pending';
            }
            $descHtml = !empty($st['raw']) || $num === 1
                ? htmlspecialchars((string)$st['desc'])
                : $st['desc'];
        ?>
        <li class="tracking-step <?= $cls ?>">
            <div class="step-circle">
                <?= $cls === 'done' ? '<i class="bi bi-check-lg"></i>' : (int)$num ?>
            </div>
            <div>
                <p class="step-title"><?= htmlspecialchars($st['title']) ?></p>
                <p class="step-desc"><?= $descHtml ?></p>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

<?php
$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$monthStart = DateTimeImmutable::createFromFormat('Y-m-d', $calendarMonth . '-01');
if ($monthStart === false) {
    $monthStart = new DateTimeImmutable('first day of this month');
    $calendarMonth = $monthStart->format('Y-m');
}

$daysInMonth = (int) $monthStart->format('t');
$startWeekday = (int) $monthStart->format('N');
$prevMonth = $monthStart->modify('-1 month')->format('Y-m');
$nextMonth = $monthStart->modify('+1 month')->format('Y-m');
$monthLabel = $monthNames[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y');
$today = date('Y-m-d');
$isClickable = $calendarClickable ?? false;
$eventLabel = $calendarEventLabel ?? 'Ada aktivitas';
$selectedDate = $selectedDate ?? null;
$prevUrl = url('dashboard' . query_string(['kalender' => $prevMonth]));
$nextUrl = url('dashboard' . query_string(['kalender' => $nextMonth]));
?>
<section class="dash-card calendar-card">
    <div class="dash-card-head">
        <div>
            <h2>Kalender</h2>
            <p><?= e($monthLabel) ?></p>
        </div>
        <div class="calendar-nav">
            <a href="<?= e($prevUrl) ?>" aria-label="Bulan sebelumnya"><?= icon('chevron-left', 15) ?></a>
            <a href="<?= e($nextUrl) ?>" aria-label="Bulan berikutnya"><?= icon('chevron-right', 15) ?></a>
        </div>
    </div>

    <div class="calendar-grid">
        <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName): ?>
            <span class="cal-dow"><?= e($dayName) ?></span>
        <?php endforeach; ?>

        <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
            <span class="cal-day is-empty"></span>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++):
            $date = $calendarMonth . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $events = (int) ($calendarDays[$date] ?? 0);
            $classes = ['cal-day'];
            if ($events > 0) {
                $classes[] = 'has-event';
            }
            if ($date === $today) {
                $classes[] = 'is-today';
            }
            if ($selectedDate !== null && $date === $selectedDate) {
                $classes[] = 'is-selected';
            }
            $title = $events > 0 ? $events . ' ' . strtolower($eventLabel) : '';
            $href = $isClickable
                ? url('dashboard' . query_string(['tanggal' => $date, 'kalender' => $calendarMonth]))
                : null;
            ?>
            <?php if ($href !== null): ?>
                <a class="<?= e(implode(' ', $classes)) ?>" href="<?= e($href) ?>" title="<?= e($title) ?>"><?= $day ?></a>
            <?php else: ?>
                <span class="<?= e(implode(' ', $classes)) ?>" title="<?= e($title) ?>"><?= $day ?></span>
            <?php endif; ?>
        <?php endfor; ?>
    </div>

    <div class="calendar-foot">
        <span class="cal-legend"><i class="dot-today"></i> Hari ini</span>
        <span class="cal-legend"><i class="dot-event"></i> <?= e($eventLabel) ?></span>
    </div>
</section>
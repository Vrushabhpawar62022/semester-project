<?php
// We will replace the table based list with the graphical weekly calendar.
$start_hour = 8;
$end_hour = 18;
$total_minutes = ($end_hour - $start_hour) * 60;
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Group records by day
$grouped_timetable = [];
foreach($days as $d) $grouped_timetable[$d] = [];
foreach($timetable_records as $r) {
    if (isset($grouped_timetable[$r['day_of_week']])) {
        $grouped_timetable[$r['day_of_week']][] = $r;
    }
}
?>
<style>
.timetable-wrapper {
    position: relative;
}
.timetable-container {
    display: flex;
    overflow-x: auto;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    min-width: 800px;
    border-radius: 5px;
}
.time-col {
    width: 70px;
    flex-shrink: 0;
    border-right: 1px solid #dee2e6;
    background: #fff;
}
.time-col .day-header {
    background: #fff;
}
.day-col {
    flex: 1;
    min-width: 140px;
    border-right: 1px solid #dee2e6;
    background: #fff;
}
.day-col:last-child {
    border-right: none;
}
.day-header {
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    border-bottom: 2px solid #dee2e6;
    background: #f1f3f5;
}
.day-body {
    position: relative;
    height: 600px; /* 10 hours * 60px */
    background-image: linear-gradient(to bottom, transparent 59px, #eee 60px);
    background-size: 100% 60px;
}
.time-slot {
    height: 60px;
    position: relative;
}
.time-slot span {
    position: absolute;
    top: -10px;
    right: 8px;
    font-size: 12px;
    color: #6c757d;
    font-weight: bold;
}
.lecture-card {
    position: absolute;
    left: 4px;
    right: 4px;
    border-radius: 4px;
    padding: 6px;
    font-size: 11px;
    line-height: 1.3;
    overflow: hidden;
    color: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    cursor: pointer;
    border-left: 3px solid rgba(0,0,0,0.2);
    transition: all 0.2s;
}
.lecture-card:hover {
    transform: scale(1.02);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    z-index: 10;
}
.lecture-Theory { background: #0d6efd; }
.lecture-Practical { background: #198754; }
.lecture-Tutorial { background: #fd7e14; }
.lecture-Laboratory { background: #6f42c1; }

.lecture-card .title { font-weight: bold; margin-bottom: 2px; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.lecture-card .details { font-size: 10.5px; opacity: 0.9; }
.lecture-card .draft-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    font-size: 9px;
    background: #ffc107;
    color: #000;
    padding: 1px 4px;
    border-radius: 3px;
}
</style>

<div class="timetable-wrapper">
    <div class="timetable-container shadow-sm">
        <div class="time-col">
            <div class="day-header">Time</div>
            <div class="day-body">
                <?php for($h = $start_hour; $h < $end_hour; $h++): ?>
                    <div class="time-slot">
                        <span><?= date('h A', strtotime("$h:00")) ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        
        <?php foreach($days as $day): ?>
            <div class="day-col">
                <div class="day-header"><?= $day ?></div>
                <div class="day-body">
                    <?php 
                    if(isset($grouped_timetable[$day])) {
                        foreach($grouped_timetable[$day] as $class) {
                            $st = strtotime($class['start_time']);
                            $et = strtotime($class['end_time']);
                            $start_mins = (date('H', $st) * 60 + date('i', $st)) - ($start_hour * 60);
                            $duration = ($et - $st) / 60;
                            
                            $top = ($start_mins / $total_minutes) * 100;
                            $height = ($duration / $total_minutes) * 100;
                            
                            $type_class = 'lecture-' . $class['lecture_type'];
                            
                            $modal_attr = "";
                            if (isset($is_admin) && $is_admin) {
                                $target = "#editTimetableModal" . $class['id'];
                                $modal_attr = "data-bs-toggle='modal' data-bs-target='{$target}'";
                            }
                            
                            echo "<div class='lecture-card {$type_class}' style='top: {$top}%; height: {$height}%;' {$modal_attr}>";
                            if($class['status'] == 'draft') echo "<span class='draft-badge'>Draft</span>";
                            echo "<div class='title'>" . htmlspecialchars($class['subject']) . "</div>";
                            echo "<div class='details'>";
                            echo "<div><i class='bi bi-person'></i> " . htmlspecialchars($class['faculty_name'] ?? 'TBA') . "</div>";
                            echo "<div><i class='bi bi-geo-alt'></i> " . htmlspecialchars($class['classroom']) . "</div>";
                            echo "<div><i class='bi bi-people'></i> Sem {$class['semester']} " . htmlspecialchars($class['division']) . "</div>";
                            echo "</div>";
                            echo "</div>";
                        }
                    }
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

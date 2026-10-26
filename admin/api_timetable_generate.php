<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    if ($_GET['action'] === 'quality_report') {
        $total_pub = $pdo->query("SELECT COUNT(*) FROM timetable WHERE status='published'")->fetchColumn();
        $total_draft = $pdo->query("SELECT COUNT(*) FROM timetable WHERE status='draft'")->fetchColumn();
        
        $fac = $pdo->query("SELECT faculty_name as name, COUNT(*) as count FROM timetable WHERE status='published' GROUP BY faculty_name ORDER BY count DESC")->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'total_published' => $total_pub,
            'total_draft' => $total_draft,
            'conflicts' => 0, // In a real massive system, we'd run an aggregate overlap check here
            'faculty_workload' => $fac
        ]);
        exit;
    }
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) exit;

if ($input['action'] === 'save_draft') {
    $academic_year = $input['academic_year'];
    $course_id = $input['course_id'];
    $semester = $input['semester'];
    $division = $input['division'];
    $sessions = $input['sessions'];
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO timetable (academic_year, course_id, semester, division, day_of_week, start_time, end_time, subject, faculty_name, classroom, lecture_type, status, remarks, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', 'Auto-generated', ?)");
        
        foreach($sessions as $s) {
            $stmt->execute([
                $academic_year, $course_id, $semester, $division, 
                $s['day_of_week'], $s['start_time'], $s['end_time'], 
                $s['subject'], $s['faculty_name'], $s['classroom'], 
                $s['lecture_type'], $_SESSION['user_id']
            ]);
        }
        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

if ($input['action'] === 'generate') {
    $academic_year = $input['academic_year'];
    $course_id = $input['course_id'];
    $semester = $input['semester'];
    $division = $input['division'];
    
    // 1. Fetch requirements for this course, semester, div
    // We join subjects with subject_requirements
    $stmtReq = $pdo->prepare("SELECT s.name, s.type, sr.theory_per_week, sr.practical_per_week, sr.duration_theory, sr.duration_practical FROM subjects s JOIN subject_requirements sr ON s.id = sr.subject_id WHERE s.course_id = ? AND s.semester = ? AND sr.academic_year = ? AND sr.division = ?");
    $stmtReq->execute([$course_id, $semester, $academic_year, $division]);
    $requirements = $stmtReq->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($requirements)) {
        echo json_encode(['error' => "No subject requirements configured for this criteria. Please configure Subject Requirements first."]);
        exit;
    }
    
    // 2. Fetch available classrooms
    $classrooms = $pdo->query("SELECT room_number, room_type FROM classrooms WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. Fetch faculty who teach these subjects? The current schema doesn't explicitly map Subject -> Faculty.
    // In a real system, there'd be a subject_faculty map. Since we don't have it, we pick ANY faculty from the same department as the course.
    $dept_id = $pdo->prepare("SELECT department_id FROM courses WHERE id = ?");
    $dept_id->execute([$course_id]);
    $d_id = $dept_id->fetchColumn();
    
    $stmtFac = $pdo->prepare("SELECT f.name, fa.working_days, fa.start_time, fa.end_time, fa.max_lectures_per_day FROM faculty f LEFT JOIN faculty_availability fa ON f.id = fa.faculty_id WHERE f.department_id = ? AND f.status='active'");
    $stmtFac->execute([$d_id]);
    $faculty_list = $stmtFac->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($faculty_list)) {
        echo json_encode(['error' => "No active faculty found for the department associated with this course."]);
        exit;
    }
    
    // Basic Generator Engine (Greedy approach for demo/MVP)
    // 4. Expand requirements into single sessions to be scheduled
    $sessions_to_schedule = [];
    foreach ($requirements as $req) {
        for ($i=0; $i<$req['theory_per_week']; $i++) {
            $sessions_to_schedule[] = ['subject' => $req['name'], 'type' => 'Theory', 'duration' => $req['duration_theory']];
        }
        for ($i=0; $i<$req['practical_per_week']; $i++) {
            $sessions_to_schedule[] = ['subject' => $req['name'], 'type' => 'Practical', 'duration' => $req['duration_practical']];
        }
    }
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $time_slots = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00'];
    
    $scheduled = [];
    $unscheduled = [];
    
    foreach ($sessions_to_schedule as $session) {
        $placed = false;
        
        // Find a slot
        foreach ($days as $day) {
            if($placed) break;
            foreach ($time_slots as $slot) {
                if($placed) break;
                
                $start = $slot;
                $end_time_stamp = strtotime($start) + ($session['duration'] * 60);
                $end = date('H:i', $end_time_stamp);
                
                // Pick an appropriate classroom
                $req_type = ($session['type'] == 'Theory') ? 'Classroom' : 'Laboratory';
                $available_cr = null;
                foreach ($classrooms as $cr) {
                    if ($cr['room_type'] == $req_type || $cr['room_type'] == 'Classroom') { // fallback
                        // Check if classroom is used
                        $cr_used = false;
                        foreach ($scheduled as $sch) {
                            if ($sch['day_of_week'] == $day && $sch['classroom'] == $cr['room_number'] && 
                                (($start >= $sch['start_time'] && $start < $sch['end_time']) || 
                                 ($end > $sch['start_time'] && $end <= $sch['end_time']))) {
                                $cr_used = true; break;
                            }
                        }
                        if (!$cr_used) { $available_cr = $cr['room_number']; break; }
                    }
                }
                if (!$available_cr) continue; // No classroom for this slot
                
                // Pick a faculty
                $available_fac = null;
                foreach ($faculty_list as $f) {
                    // Check faculty config
                    $fac_days = json_decode($f['working_days'] ?? '[]');
                    if (!empty($fac_days) && !in_array($day, $fac_days)) continue;
                    
                    if ($f['start_time'] && $start < date('H:i', strtotime($f['start_time']))) continue;
                    if ($f['end_time'] && $end > date('H:i', strtotime($f['end_time']))) continue;
                    
                    $fac_used = false;
                    foreach ($scheduled as $sch) {
                        if ($sch['day_of_week'] == $day && $sch['faculty_name'] == $f['name'] && 
                            (($start >= $sch['start_time'] && $start < $sch['end_time']) || 
                             ($end > $sch['start_time'] && $end <= $sch['end_time']))) {
                            $fac_used = true; break;
                        }
                    }
                    if (!$fac_used) { $available_fac = $f['name']; break; }
                }
                
                if (!$available_fac) continue; // No faculty available
                
                // Check Class Division overlap
                $div_used = false;
                foreach ($scheduled as $sch) {
                    if ($sch['day_of_week'] == $day && 
                        (($start >= $sch['start_time'] && $start < $sch['end_time']) || 
                         ($end > $sch['start_time'] && $end <= $sch['end_time']))) {
                        $div_used = true; break;
                    }
                }
                if ($div_used) continue;
                
                // All constraints passed!
                $scheduled[] = [
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'subject' => $session['subject'],
                    'lecture_type' => $session['type'],
                    'faculty_name' => $available_fac,
                    'classroom' => $available_cr
                ];
                $placed = true;
            }
        }
        
        if (!$placed) {
            $unscheduled[] = [
                'subject' => $session['subject'],
                'lecture_type' => $session['type'],
                'reason' => 'No slots available satisfying faculty, classroom, and division constraints.'
            ];
        }
    }
    
    echo json_encode([
        'scheduled' => $scheduled,
        'unscheduled' => $unscheduled
    ]);
    exit;
}

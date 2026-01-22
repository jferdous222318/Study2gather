<?php
/**
 * Teacher Dashboard
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Teacher Dashboard';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$sectionsColl = $db->selectCollection('sections');
$coursesColl = $db->selectCollection('courses');
$ctsColl = $db->selectCollection('class_tests');

// Get teacher_id safely
$teacher_id = $_SESSION['user']['teacher_id'] ?? null;

if (!$teacher_id) {
    // Fallback: fetch from database
    $teacherDoc = $db->selectCollection('teachers')->findOne(['_id' => new MongoDB\BSON\ObjectId($_SESSION['user_id'])]);
    $teacher_id = $teacherDoc['teacher_id'] ?? null;
    
    // Update session
    if ($teacher_id) {
        $_SESSION['user']['teacher_id'] = $teacher_id;
    }
}

// Get all sections assigned to this teacher using teacher_id
$sectionsCursor = $sectionsColl->find([
    'teacher_id' => $teacher_id
]);
$sections = iterator_to_array($sectionsCursor);

// Group sections by course using course_code
$courseData = [];
foreach ($sections as $section) {
    $course_code = $section['course_code'] ?? null;
    if (!$course_code) continue;

    // Find course by code
    $course = $coursesColl->findOne(['code' => $course_code]);
    if (!$course) {
        // If course doesn't exist in courses collection, create from section data
        $course = [
            'name' => $section['course_name'] ?? $course_code,
            'code' => $course_code,
            '_id' => $course_code
        ];
    }

    $courseKey = $course_code;
    if (!isset($courseData[$courseKey])) {
        $courseData[$courseKey] = [
            'course' => $course,
            'sections' => []
        ];
    }
    $courseData[$courseKey]['sections'][] = $section;
}

// Get upcoming CTs (next 7 days)
$upcomingDate = new DateTime();
$upcomingDate->add(new DateInterval('P7D'));
$upcomingCts = [];
$ctsCursor = $ctsColl->find([
    'teacher_id' => $teacher_id,
    'scheduled_date' => ['$gte' => new DateTime(), '$lte' => $upcomingDate],
    'status' => 'published'
]);
foreach ($ctsCursor as $ct) {
    $upcomingCts[] = $ct;
}
usort($upcomingCts, function($a, $b) {
    return $a['scheduled_date']->__toString() <=> $b['scheduled_date']->__toString();
});
?>

<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }

    .course-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
        text-decoration: none;
        display: block;
    }

    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .course-card h3 {
        margin: 0 0 10px 0;
        font-size: 1.5em;
    }

    .course-card .code {
        opacity: 0.9;
        font-size: 0.9em;
        margin-bottom: 15px;
    }

    .sections-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .section-badge {
        background: rgba(255,255,255,0.3);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 500;
    }

    .calendar-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        padding: 20px;
    }

    .calendar {
        width: 100%;
    }

    .calendar table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    .calendar th {
        background: #667eea;
        color: white;
        padding: 10px;
        text-align: center;
        font-size: 0.9em;
    }

    .calendar td {
        padding: 8px;
        text-align: center;
        border: 1px solid #eee;
        font-size: 0.85em;
        position: relative;
    }

    .calendar td.clickable {
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .calendar td.clickable:hover {
        background: #e7f3ff !important;
        transform: scale(1.1);
    }

    .calendar .empty {
        background: #f8f9fa;
    }

    .calendar .today {
        background: #fff3cd;
        font-weight: bold;
    }

    .calendar .has-event {
        background: #d4edda;
        color: #155724;
        font-weight: bold;
    }

    .calendar-day-link {
        display: block;
        width: 100%;
        height: 100%;
        text-decoration: none;
        color: inherit;
    }

    .upcoming-ct-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .ct-item {
        background: #f8f9fa;
        padding: 12px;
        margin-bottom: 10px;
        border-left: 4px solid #667eea;
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .ct-item:hover {
        background: #e9ecef;
        border-left-color: #764ba2;
    }

    .ct-item .title {
        font-weight: 600;
        color: #333;
        margin-bottom: 4px;
    }

    .ct-item .meta {
        font-size: 0.85em;
        color: #666;
    }

    .btn-create-ct {
        background: #28a745;
        color: white;
        padding: 10px 15px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 500;
        text-decoration: none;
        display: inline-block;
        transition: background 0.3s ease;
    }

    .btn-create-ct:hover {
        background: #218838;
    }

    .stats-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-bottom: 30px;
    }

    .stat-box {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        text-align: center;
    }

    .stat-box .number {
        font-size: 2.5em;
        font-weight: bold;
        color: #667eea;
        margin: 10px 0;
    }

    .stat-box .label {
        color: #666;
        font-size: 0.9em;
    }
</style>

<div class="stats-row">
    <div class="stat-box">
        <div class="label">Total Courses</div>
        <div class="number"><?php echo count($courseData); ?></div>
    </div>
    <div class="stat-box">
        <div class="label">Total Sections</div>
        <div class="number"><?php echo count($sections); ?></div>
    </div>
    <div class="stat-box">
        <div class="label">Upcoming CTs</div>
        <div class="number"><?php echo count($upcomingCts); ?></div>
    </div>
</div>

<div class="dashboard-grid">
    <div>
        <h2 style="margin-bottom: 20px;">My Courses & Sections</h2>
        
        <?php if (empty($courseData)): ?>
            <p style="color: #666;">No courses assigned yet.</p>
        <?php else: ?>
            <?php foreach ($courseData as $courseKey => $data): 
                $course = $data['course'];
                $secs = $data['sections'];
            ?>
                <a href="course_section.php?course_code=<?php echo urlencode($courseKey); ?>" class="course-card" style="margin-bottom: 15px;">
                    <h3><?php echo htmlspecialchars($course['name'] ?? ''); ?></h3>
                    <div class="code"><?php echo htmlspecialchars($course['code'] ?? ''); ?></div>
                    <div class="sections-list">
                        <?php foreach ($secs as $sec): ?>
                            <span class="section-badge">Section <?php echo htmlspecialchars($sec['section_name'] ?? $sec['name'] ?? ''); ?></span>
                        <?php endforeach; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div>
        <h2 style="margin-bottom: 20px;">Mini Calendar</h2>
        <div class="calendar-card">
            <div class="calendar">
                <?php
                $now = new DateTime();
                $month = (int)$now->format('m');
                $year = (int)$now->format('Y');
                $firstDay = new DateTime("$year-$month-01");
                $lastDay = clone $firstDay;
                $lastDay->modify('last day of this month');
                
                $dayOfWeekStart = (int)$firstDay->format('w'); // 0 = Sunday
                $daysInMonth = (int)$lastDay->format('d');
                
                // Get CTs with dates in this month
                $monthStart = clone $firstDay;
                $monthEnd = clone $lastDay;
                $monthEnd->setTime(23, 59, 59);
                $monthCts = [];
                $ctsCursor = $ctsColl->find([
                    'teacher_id' => $teacher_id,
                    'scheduled_date' => ['$gte' => $monthStart, '$lte' => $monthEnd]
                ]);
                foreach ($ctsCursor as $ct) {
                    $d = (int)$ct['scheduled_date']->format('d');
                    if (!isset($monthCts[$d])) $monthCts[$d] = 0;
                    $monthCts[$d]++;
                }
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php for ($i = 0; $i < $dayOfWeekStart; $i++): ?>
                                <td class="empty"></td>
                            <?php endfor; ?>
                            
                            <?php 
                            $cellCount = $dayOfWeekStart;
                            for ($day = 1; $day <= $daysInMonth; $day++):
                                $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $day);
                                $isToday = $dateStr === $now->format('Y-m-d');
                                $hasEvent = isset($monthCts[$day]);
                                $isPast = strtotime($dateStr) < strtotime($now->format('Y-m-d'));
                                $class = $isToday ? 'today' : ($hasEvent ? 'has-event' : '');
                                if (!$isPast) $class .= ' clickable';
                            ?>
                                <td class="<?php echo $class; ?>" title="<?php echo $hasEvent ? $monthCts[$day] . ' CT(s)' : 'Click to schedule CT'; ?>" <?php if (!$isPast): ?>onclick="openCreateCTModal('<?php echo $dateStr; ?>')"<?php endif; ?>>
                                    <?php echo $day; ?>
                                </td>
                                <?php
                                $cellCount++;
                                if ($cellCount % 7 === 0 && $day < $daysInMonth):
                                ?>
                            </tr><tr>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php while ($cellCount % 7 !== 0): ?>
                                <td class="empty"></td>
                                <?php $cellCount++; ?>
                            <?php endwhile; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p style="margin-top: 15px; font-size: 0.85em; color: #666;">
                <span style="background: #d4edda; padding: 2px 8px; border-radius: 3px;">Green</span> = Has CT(s) | 
                <span style="color: #667eea;">Click on future dates</span> to schedule a CT
            </p>
            <button onclick="openCreateCTModal('')" class="btn-create-ct" style="margin-top: 10px; width: 100%;">+ Quick Schedule CT</button>
        </div>
    </div>
</div>

<!-- Modal for Creating CT from Calendar -->
<div id="createCTModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 30px; border-radius: 10px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
        <h2 style="margin-top: 0;">📅 Schedule Class Test</h2>
        <form id="quickCTForm" action="create_ct.php" method="GET">
            <input type="hidden" name="from_calendar" value="1">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Date *</label>
                <input type="date" name="date" id="modal_date" required style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 5px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Time *</label>
                <input type="time" name="time" id="modal_time" required style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 5px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Course & Section *</label>
                <select name="section_id" id="modal_section" required style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 5px;">
                    <option value="">Select Course & Section</option>
                    <?php foreach ($courseData as $courseKey => $data): 
                        $course = $data['course'];
                        $secs = $data['sections'];
                        foreach ($secs as $sec):
                    ?>
                        <option value="<?php echo (string)$sec['_id']; ?>">
                            <?php echo htmlspecialchars($course['name']); ?> (<?php echo htmlspecialchars($course['code']); ?>) - Section <?php echo htmlspecialchars($sec['section_name'] ?? $sec['name'] ?? ''); ?>
                        </option>
                    <?php endforeach; endforeach; ?>
                </select>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">CT Title *</label>
                <input type="text" name="title" placeholder="e.g., Midterm Exam" required style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 5px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Description</label>
                <textarea name="description" placeholder="Short description..." style="width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 5px; min-height: 80px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="closeCreateCTModal()" style="flex: 1; padding: 12px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600;">Cancel</button>
                <button type="submit" style="flex: 1; padding: 12px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600;">Continue to Create CT</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateCTModal(date) {
    const modal = document.getElementById('createCTModal');
    const dateInput = document.getElementById('modal_date');
    const timeInput = document.getElementById('modal_time');
    
    if (date) {
        dateInput.value = date;
    } else {
        const today = new Date().toISOString().split('T')[0];
        dateInput.value = today;
    }
    
    // Set default time to next hour
    const now = new Date();
    now.setHours(now.getHours() + 1);
    timeInput.value = now.toTimeString().slice(0, 5);
    
    modal.style.display = 'flex';
}

function closeCreateCTModal() {
    document.getElementById('createCTModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('createCTModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreateCTModal();
    }
});
</script>

<h2 style="margin-bottom: 20px; margin-top: 30px;">Upcoming Class Tests (Next 7 Days)</h2>
<?php if (empty($upcomingCts)): ?>
    <div class="card" style="text-align: center; padding: 40px;">
        <p style="color: #999; font-size: 1.1em;">No upcoming CTs scheduled</p>
        <a href="create_ct.php" class="btn-create-ct" style="margin-top: 15px;">+ Schedule a CT</a>
    </div>
<?php else: ?>
    <div class="upcoming-ct-list">
        <?php foreach ($upcomingCts as $ct): 
            $section = $sectionsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['section_id'] ?? '')]);
            $course_code = $section['course_code'] ?? '';
            $course = $coursesColl->findOne(['code' => $course_code]);
            $dateStr = $ct['scheduled_date']->format('M d, Y h:i A');
        ?>
            <div class="ct-item">
                <div class="title"><?php echo htmlspecialchars($ct['title'] ?? ''); ?></div>
                <div class="meta">
                    📅 <?php echo $dateStr; ?> | 
                    📚 <?php echo htmlspecialchars($course['name'] ?? $section['course_name'] ?? 'N/A'); ?> - Section <?php echo htmlspecialchars($section['section_name'] ?? $section['name'] ?? ''); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
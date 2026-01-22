<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'Practice';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$student_id = $_SESSION['user_id'];

// Get student's enrolled courses for practice topics
$students_coll = $db->selectCollection('students');
$student = $students_coll->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);
$enrolled_course_ids = $student['enrolled_courses'] ?? [];

$courses_coll = $db->selectCollection('courses');
$enrolled_courses = [];

foreach ($enrolled_course_ids as $course_id) {
    $course = $courses_coll->findOne(['_id' => $course_id]);
    if ($course) {
        $enrolled_courses[] = $course;
    }
}
?>

<style>
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 20px;
    }

    .practice-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px;
        border-radius: 12px;
        margin-bottom: 30px;
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
    }

    .practice-header h1 {
        margin: 0 0 10px 0;
        font-size: 2.2em;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .practice-header p {
        margin: 0;
        opacity: 0.95;
        font-size: 1.1em;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }

    .feature-card {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
        border-color: #667eea;
    }

    .feature-icon {
        font-size: 3em;
        margin-bottom: 15px;
        display: block;
    }

    .feature-card h3 {
        color: #333;
        margin: 0 0 10px 0;
        font-size: 1.3em;
    }

    .feature-card p {
        color: #666;
        line-height: 1.6;
        margin: 0;
    }

    .ai-section {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 40px;
        border-radius: 12px;
        margin-bottom: 30px;
        box-shadow: 0 8px 20px rgba(245, 87, 108, 0.3);
    }

    .ai-section h2 {
        margin: 0 0 20px 0;
        font-size: 2em;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ai-features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 25px;
    }

    .ai-feature-item {
        background: rgba(255,255,255,0.2);
        padding: 20px;
        border-radius: 10px;
        backdrop-filter: blur(10px);
    }

    .ai-feature-item h4 {
        margin: 0 0 10px 0;
        font-size: 1.1em;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ai-feature-item p {
        margin: 0;
        opacity: 0.95;
        line-height: 1.5;
    }

    .courses-section {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .courses-section h2 {
        margin: 0 0 20px 0;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
        border-bottom: 2px solid #e0e0e0;
        padding-bottom: 15px;
    }

    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }

    .course-practice-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        border-radius: 10px;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .course-practice-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    }

    .course-practice-card h3 {
        margin: 0 0 10px 0;
        font-size: 1.2em;
    }

    .course-practice-card p {
        margin: 0 0 15px 0;
        opacity: 0.9;
    }

    .practice-btn {
        background: white;
        color: #667eea;
        padding: 10px 20px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .practice-btn:hover {
        background: #f8f9ff;
        transform: scale(1.05);
    }

    .coming-soon-badge {
        background: #ffc107;
        color: #333;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
        margin-top: 20px;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.7;
        }
    }

    .info-banner {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 30px;
        color: #856404;
    }

    .info-banner h3 {
        margin: 0 0 10px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
    }

    .empty-state-icon {
        font-size: 4em;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    @media (max-width: 768px) {
        .practice-header {
            padding: 25px;
        }

        .practice-header h1 {
            font-size: 1.5em;
        }

        .features-grid, .ai-features, .courses-grid {
            grid-template-columns: 1fr;
        }

        .ai-section {
            padding: 25px;
        }
    }
</style>

<div class="container">
    <div class="practice-header">
        <h1>
            <span>🎯</span>
            <span>AI-Powered Practice</span>
        </h1>
        <p>Improve your skills with personalized practice based on your performance</p>
    </div>

    <div class="info-banner">
        <h3>
            <span>💡</span>
            <span>How It Works</span>
        </h3>
        <p>Our AI system analyzes your class test performance and generates customized practice questions targeting your weak areas. The more you practice, the smarter it gets!</p>
    </div>

    <div class="features-grid">
        <div class="feature-card">
            <span class="feature-icon">🤖</span>
            <h3>Personalized Learning</h3>
            <p>Get practice questions tailored to your learning needs based on your CT performance and weak topics.</p>
        </div>

        <div class="feature-card">
            <span class="feature-icon">📊</span>
            <h3>Smart Analytics</h3>
            <p>Track your progress with detailed analytics showing improvement over time and topic mastery.</p>
        </div>

        <div class="feature-card">
            <span class="feature-icon">⚡</span>
            <h3>Instant Feedback</h3>
            <p>Receive immediate feedback on your answers with detailed explanations and hints for improvement.</p>
        </div>

        <div class="feature-card">
            <span class="feature-icon">🎓</span>
            <h3>Adaptive Difficulty</h3>
            <p>Questions automatically adjust to your skill level, ensuring optimal challenge and learning pace.</p>
        </div>
    </div>

    <div class="ai-section">
        <h2>
            <span>🧠</span>
            <span>AI-Based Personalized Practice Features</span>
        </h2>
        <p style="margin-bottom: 20px;">This advanced feature uses machine learning to enhance your learning experience:</p>
        
        <div class="ai-features">
            <div class="ai-feature-item">
                <h4>
                    <span>📝</span>
                    <span>Generate Personalized Quizzes</span>
                </h4>
                <p>AI creates custom quizzes focusing on topics where you need more practice</p>
            </div>

            <div class="ai-feature-item">
                <h4>
                    <span>🎯</span>
                    <span>Target Weak Topics</span>
                </h4>
                <p>Automatically identifies and generates questions for your weak areas from CT mistakes</p>
            </div>

            <div class="ai-feature-item">
                <h4>
                    <span>📈</span>
                    <span>Adjust Difficulty Level</span>
                </h4>
                <p>Questions become easier or harder based on your performance automatically</p>
            </div>

            <div class="ai-feature-item">
                <h4>
                    <span>💬</span>
                    <span>Instant Feedback</span>
                </h4>
                <p>Get detailed explanations and learning resources for each answer</p>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <span class="coming-soon-badge">🚀 Coming Soon...</span>
        </div>
    </div>

    <?php if (!empty($enrolled_courses)): ?>
        <div class="courses-section">
            <h2>
                <span>📚</span>
                <span>Practice by Course</span>
            </h2>
            <div class="courses-grid">
                <?php foreach ($enrolled_courses as $course): ?>
                    <div class="course-practice-card">
                        <h3><?php echo htmlspecialchars($course['name'] ?? 'Unknown Course'); ?></h3>
                        <p><?php echo htmlspecialchars($course['code'] ?? 'N/A'); ?></p>
                        <a href="#" class="practice-btn" onclick="alert('This feature will be available soon!'); return false;">
                            Start Practice →
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📚</div>
            <h3>No Enrolled Courses</h3>
            <p>You need to be enrolled in courses to start practicing.</p>
            <p>Contact your administrator to get enrolled.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
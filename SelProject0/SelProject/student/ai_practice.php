<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/ml_service.php';

Auth::requireRole('student');

$page_title = 'AI Practice';
require_once '../includes/header.php';

$ml_service = new MLService();
$student_id = $_SESSION['user_id'];

// Get ML-powered insights
$weak_topics = $ml_service->detectWeakTopics($student_id);
$study_times = $ml_service->getOptimalStudyTimes($student_id);
?>

<div class="container">
    <h1>🤖 AI-Powered Practice</h1>
    
    <!-- Weak Topics -->
    <div class="card">
        <h2>📊 Your Weak Topics</h2>
        <?php if (isset($weak_topics['weak_topics']) && !empty($weak_topics['weak_topics'])): ?>
            <?php foreach ($weak_topics['weak_topics'] as $topic): ?>
                <div class="topic-card">
                    <h3><?php echo htmlspecialchars($topic['topic']); ?></h3>
                    <p>Accuracy: <?php echo number_format($topic['accuracy'], 1); ?>%</p>
                    <p>Confidence: <?php echo number_format($topic['confidence'] * 100, 1); ?>%</p>
                    <p><strong><?php echo $topic['recommendation']; ?></strong></p>
                    <button onclick="generateQuiz('<?php echo $topic['topic']; ?>')">
                        Practice This Topic
                    </button>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Complete more CTs to get personalized insights!</p>
        <?php endif; ?>
    </div>
    
    <!-- Optimal Study Times -->
    <div class="card">
        <h2>⏰ Your Best Study Times</h2>
        <?php if (isset($study_times['best_hours'])): ?>
            <ul>
                <?php foreach ($study_times['best_hours'] as $hour): ?>
                    <li>
                        <strong><?php echo $hour['time']; ?></strong> - 
                        <?php echo $hour['recommendation']; ?>
                        (Avg: <?php echo number_format($hour['avg_performance'], 1); ?>%)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <?php if (isset($study_times['insights'])): ?>
            <h3>💡 Insights:</h3>
            <ul>
                <?php foreach ($study_times['insights'] as $insight): ?>
                    <li><?php echo $insight; ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    
    <button onclick="generatePersonalizedQuiz()" class="btn-primary">
        🎯 Generate AI Personalized Quiz
    </button>
</div>

<script>
function generatePersonalizedQuiz() {
    window.location.href = 'personalized_quiz.php';
}

function generateQuiz(topic) {
    window.location.href = `personalized_quiz.php?topic=${topic}`;
}
</script>

<?php require_once '../includes/footer.php'; ?>
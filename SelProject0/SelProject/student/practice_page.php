<?php
/**
 * Student Practice Page with AI Features
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'AI Practice';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$student_id = $_SESSION['user_id'];
?>

<style>
    .ai-feature-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    
    .ai-feature-card:hover {
        transform: translateY(-5px);
    }
    
    .mood-selector {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin: 20px 0;
    }
    
    .mood-btn {
        font-size: 3em;
        cursor: pointer;
        transition: transform 0.2s;
        border: none;
        background: none;
        padding: 10px;
        border-radius: 50%;
    }
    
    .mood-btn:hover {
        transform: scale(1.2);
    }
    
    .mood-btn.selected {
        background: #e3f2fd;
        transform: scale(1.3);
    }
    
    .routine-input {
        width: 100%;
        padding: 15px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        margin: 10px 0;
        font-size: 1em;
    }
    
    .ai-suggestion-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 10px;
        margin-top: 20px;
    }
    
    .practice-section {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin: 15px 0;
    }
</style>

<div class="container">
    <!-- Mood Tracker -->
    <div class="ai-feature-card">
        <h2>😊 How are you feeling today?</h2>
        <div class="mood-selector">
            <button class="mood-btn" onclick="selectMood('happy', '😊')">😊</button>
            <button class="mood-btn" onclick="selectMood('neutral', '😐')">😐</button>
            <button class="mood-btn" onclick="selectMood('sad', '😢')">😢</button>
            <button class="mood-btn" onclick="selectMood('stressed', '😰')">😰</button>
            <button class="mood-btn" onclick="selectMood('excited', '🤩')">🤩</button>
        </div>
        <div id="moodFeedback" style="display: none; text-align: center; margin-top: 15px;"></div>
    </div>

    <!-- Daily Routine Input -->
    <div class="ai-feature-card">
        <h2>📅 Share Your Daily Routine</h2>
        <p style="color: #666;">Tell us about your typical day, and AI will suggest the best study times for you!</p>
        
        <form id="routineForm">
            <label style="display: block; margin: 15px 0 5px; font-weight: 600;">Wake up time:</label>
            <input type="time" name="wake_time" class="routine-input" required>
            
            <label style="display: block; margin: 15px 0 5px; font-weight: 600;">Sleep time:</label>
            <input type="time" name="sleep_time" class="routine-input" required>
            
            <label style="display: block; margin: 15px 0 5px; font-weight: 600;">Most productive time:</label>
            <select name="productive_time" class="routine-input" required>
                <option value="">Select...</option>
                <option value="morning">Morning (6 AM - 12 PM)</option>
                <option value="afternoon">Afternoon (12 PM - 5 PM)</option>
                <option value="evening">Evening (5 PM - 9 PM)</option>
                <option value="night">Night (9 PM - 12 AM)</option>
            </select>
            
            <label style="display: block; margin: 15px 0 5px; font-weight: 600;">Current energy level:</label>
            <select name="energy_level" class="routine-input" required>
                <option value="">Select...</option>
                <option value="high">High - I feel energetic!</option>
                <option value="medium">Medium - I'm okay</option>
                <option value="low">Low - I'm tired</option>
            </select>
            
            <label style="display: block; margin: 15px 0 5px; font-weight: 600;">Study goals for this week:</label>
            <textarea name="study_goals" class="routine-input" rows="3" placeholder="E.g., Complete 3 CTs, Review Chapter 5..."></textarea>
            
            <button type="submit" style="width: 100%; padding: 15px; background: #667eea; color: white; border: none; border-radius: 8px; font-size: 1.1em; cursor: pointer; margin-top: 15px;">
                🤖 Get AI Suggestions
            </button>
        </form>
        
        <div id="aiSuggestions" style="display: none;"></div>
    </div>

    <!-- Personalized Practice Features -->
    <div class="ai-feature-card">
        <h2>🎯 AI-Based Personalized Practice</h2>
        <p style="color: #666;">Coming soon with AI/ML capabilities:</p>
        
        <div class="practice-section">
            <h3>✅ Features Being Developed:</h3>
            <ul style="line-height: 2em;">
                <li>📊 Generate personalized quizzes based on weak topics</li>
                <li>🎯 Select questions based on CT mistakes</li>
                <li>⚡ Adjust difficulty level automatically</li>
                <li>💬 Provide instant AI feedback</li>
                <li>📈 Track progress and suggest improvements</li>
            </ul>
        </div>
        
        <button onclick="alert('This feature will be available soon!')" style="padding: 12px 25px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
            🔔 Notify Me When Ready
        </button>
    </div>
</div>

<script>
let selectedMood = null;

function selectMood(mood, emoji) {
    selectedMood = mood;
    
    // Remove previous selection
    document.querySelectorAll('.mood-btn').forEach(btn => {
        btn.classList.remove('selected');
    });
    
    // Select current
    event.target.classList.add('selected');
    
    // Save mood
    saveMood(mood, emoji);
}

function saveMood(mood, emoji) {
    fetch('api/save_mood.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({mood: mood, emoji: emoji})
    })
    .then(response => response.json())
    .then(data => {
        const feedback = document.getElementById('moodFeedback');
        feedback.style.display = 'block';
        
        if (mood === 'happy' || mood === 'excited') {
            feedback.innerHTML = `<p style="color: #28a745; font-weight: 600;">Great! Let's make today productive! 🚀</p>`;
        } else if (mood === 'stressed' || mood === 'sad') {
            feedback.innerHTML = `<p style="color: #ff9800; font-weight: 600;">It's okay to take breaks. Consider a 10-minute relaxation before studying. 🧘</p>`;
        } else {
            feedback.innerHTML = `<p style="color: #2196F3; font-weight: 600;">Let's start with something easy to build momentum! 💪</p>`;
        }
    });
}

document.getElementById('routineForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Generate AI suggestions
    const suggestions = generateAISuggestions(data);
    
    document.getElementById('aiSuggestions').innerHTML = suggestions;
    document.getElementById('aiSuggestions').style.display = 'block';
    
    // Save routine to database
    fetch('api/save_routine.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    });
});

function generateAISuggestions(data) {
    let suggestions = '<div class="ai-suggestion-box">';
    suggestions += '<h3>🤖 AI-Generated Study Schedule</h3>';
    
    // Parse times
    const wakeTime = parseInt(data.wake_time.split(':')[0]);
    const sleepTime = parseInt(data.sleep_time.split(':')[0]);
    
    // Generate suggestions based on productive time
    if (data.productive_time === 'morning') {
        suggestions += `<p>✨ <strong>Peak Study Time:</strong> ${data.wake_time} - ${(wakeTime + 3)}:00 AM</p>`;
        suggestions += `<p>📚 <strong>Recommended:</strong> Tackle difficult subjects in the morning when your mind is fresh!</p>`;
    } else if (data.productive_time === 'night') {
        suggestions += `<p>✨ <strong>Peak Study Time:</strong> 8:00 PM - ${sleepTime}:00 PM</p>`;
        suggestions += `<p>📚 <strong>Recommended:</strong> Night owl? Use this time for deep concentration tasks!</p>`;
    } else if (data.productive_time === 'afternoon') {
        suggestions += `<p>✨ <strong>Peak Study Time:</strong> 2:00 PM - 5:00 PM</p>`;
        suggestions += `<p>📚 <strong>Recommended:</strong> Perfect for practice tests and revision!</p>`;
    } else {
        suggestions += `<p>✨ <strong>Peak Study Time:</strong> 5:00 PM - 8:00 PM</p>`;
        suggestions += `<p>📚 <strong>Recommended:</strong> Great for group study and problem-solving!</p>`;
    }
    
    // Energy-based suggestions
    if (data.energy_level === 'low') {
        suggestions += `<p>⚡ <strong>Energy Tip:</strong> Start with light revision. Take breaks every 25 minutes (Pomodoro technique).</p>`;
        suggestions += `<p>💤 <strong>Rest Time:</strong> Consider a 20-minute power nap before studying.</p>`;
    } else if (data.energy_level === 'high') {
        suggestions += `<p>⚡ <strong>Energy Tip:</strong> Great! You can tackle 2-3 hours of focused study now.</p>`;
        suggestions += `<p>🎯 <strong>Challenge:</strong> Try completing a difficult CT today!</p>`;
    } else {
        suggestions += `<p>⚡ <strong>Energy Tip:</strong> Moderate pace. Study for 45 minutes, rest for 15 minutes.</p>`;
    }
    
    // Goals-based suggestions
    if (data.study_goals.trim()) {
        suggestions += `<p>🎯 <strong>Your Goals:</strong> ${data.study_goals}</p>`;
        suggestions += `<p>📋 <strong>Action Plan:</strong> Break this into daily tasks and track progress!</p>`;
    }
    
    suggestions += '<hr style="margin: 15px 0; opacity: 0.3;">';
    suggestions += '<p><strong>🌟 Personalized Schedule for Today:</strong></p>';
    suggestions += '<ul style="line-height: 2em; margin-top: 10px;">';
    suggestions += `<li>☀️ Morning: Light warm-up exercises or review notes</li>`;
    suggestions += `<li>🎯 Peak Time: Focus on your weak subjects</li>`;
    suggestions += `<li>🍽️ After meals: 30-minute break, then practice problems</li>`;
    suggestions += `<li>🌙 Evening: Complete pending tasks or attempt a CT</li>`;
    suggestions += `<li>😴 Before bed: 15-minute relaxation/meditation</li>`;
    suggestions += '</ul>';
    suggestions += '</div>';
    
    return suggestions;
}
</script>

<?php require_once '../includes/footer.php'; ?>
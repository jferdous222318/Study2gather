"""
Flask API Server for ML Models
Exposes ML functionality to PHP application
"""

from flask import Flask, request, jsonify
from flask_cors import CORS
from weak_topic_detector import WeakTopicDetector
from difficulty_predictor import DifficultyPredictor
from quiz_generator import PersonalizedQuizGenerator
from study_time_optimizer import StudyTimeOptimizer
import os

app = Flask(__name__)
CORS(app)  # Enable CORS for PHP requests

# Initialize models
weak_detector = WeakTopicDetector()
difficulty_predictor = DifficultyPredictor()
quiz_generator = PersonalizedQuizGenerator()
time_optimizer = StudyTimeOptimizer()

@app.route('/health', methods=['GET'])
def health_check():
    return jsonify({'status': 'healthy', 'message': 'ML API is running'})

@app.route('/api/train_weak_topics', methods=['POST'])
def train_weak_topics():
    """Train weak topic detector for a student"""
    data = request.json
    student_id = data.get('student_id')
    
    if not student_id:
        return jsonify({'error': 'student_id required'}), 400
    
    success = weak_detector.train(student_id)
    
    return jsonify({
        'success': success,
        'message': 'Model trained successfully' if success else 'Not enough data'
    })

@app.route('/api/detect_weak_topics', methods=['POST'])
def detect_weak_topics():
    """Detect weak topics for a student"""
    data = request.json
    student_id = data.get('student_id')
    
    if not student_id:
        return jsonify({'error': 'student_id required'}), 400
    
    weak_topics = weak_detector.predict_weak_topics(student_id)
    
    return jsonify({
        'student_id': student_id,
        'weak_topics': weak_topics,
        'count': len(weak_topics)
    })

@app.route('/api/train_difficulty', methods=['POST'])
def train_difficulty():
    """Train difficulty predictor"""
    success = difficulty_predictor.train()
    
    return jsonify({
        'success': success,
        'message': 'Difficulty model trained successfully'
    })

@app.route('/api/predict_difficulty', methods=['POST'])
def predict_difficulty():
    """Predict question difficulty"""
    data = request.json
    success_rate = data.get('success_rate', 0.5)
    avg_time = data.get('avg_time', 60)
    attempt_count = data.get('attempt_count', 10)
    
    result = difficulty_predictor.predict_difficulty(success_rate, avg_time, attempt_count)
    
    return jsonify(result)

@app.route('/api/generate_quiz', methods=['POST'])
def generate_quiz():
    """Generate personalized quiz"""
    data = request.json
    student_id = data.get('student_id')
    num_questions = data.get('num_questions', 10)
    
    if not student_id:
        return jsonify({'error': 'student_id required'}), 400
    
    quiz = quiz_generator.generate_quiz(student_id, num_questions)
    
    # Convert ObjectId to string for JSON serialization
    for question in quiz.get('questions', []):
        if '_id' in question:
            question['_id'] = str(question['_id'])
    
    return jsonify(quiz)

@app.route('/api/optimize_study_time', methods=['POST'])
def optimize_study_time():
    """Get optimal study time suggestions"""
    data = request.json
    student_id = data.get('student_id')
    
    if not student_id:
        return jsonify({'error': 'student_id required'}), 400
    
    suggestions = time_optimizer.suggest_optimal_times(student_id)
    
    return jsonify(suggestions)

@app.route('/api/instant_feedback', methods=['POST'])
def instant_feedback():
    """Provide instant feedback on answer"""
    data = request.json
    question_id = data.get('question_id')
    student_answer = data.get('answer')
    correct_answer = data.get('correct_answer')
    topic = data.get('topic', 'general')
    
    is_correct = str(student_answer).strip().lower() == str(correct_answer).strip().lower()
    
    feedback = {
        'is_correct': is_correct,
        'explanation': '',
        'hint': '',
        'related_concepts': []
    }
    
    if is_correct:
        feedback['explanation'] = "✅ Correct! Well done!"
        feedback['hint'] = "Try similar questions to strengthen this concept"
    else:
        feedback['explanation'] = f"❌ Incorrect. The correct answer is: {correct_answer}"
        feedback['hint'] = f"Review {topic} concepts and try again"
        feedback['related_concepts'] = [
            f"Study more about {topic}",
            "Watch tutorial videos",
            "Practice similar problems"
        ]
    
    return jsonify(feedback)

if __name__ == '__main__':
    # Create models directory if it doesn't exist
    os.makedirs('models', exist_ok=True)
    
    print("🚀 Starting ML API Server...")
    print("📍 Server running on http://localhost:5000")
    app.run(debug=True, host='0.0.0.0', port=5000)
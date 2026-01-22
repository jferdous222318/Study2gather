"""
Train all ML models with initial data
"""

from weak_topic_detector import WeakTopicDetector
from difficulty_predictor import DifficultyPredictor
from pymongo import MongoClient

def train_all_models():
    print("🎓 Training all ML models...")
    
    # Connect to database
    client = MongoClient('mongodb://localhost:27017/')
    db = client['ct_management_system']
    
    # Train difficulty predictor (global model)
    print("\n1️⃣ Training Difficulty Predictor...")
    difficulty_predictor = DifficultyPredictor()
    difficulty_predictor.train()
    
    # Train weak topic detector for each student
    print("\n2️⃣ Training Weak Topic Detectors...")
    students = db['students']
    student_list = list(students.find())
    
    weak_detector = WeakTopicDetector()
    
    for student in student_list:
        student_id = str(student['_id'])
        print(f"   Training for student: {student.get('name', student_id)}")
        weak_detector.train(student_id)
    
    print("\n✅ All models trained successfully!")

if __name__ == "__main__":
    train_all_models()